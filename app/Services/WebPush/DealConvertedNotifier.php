<?php

namespace App\Services\WebPush;

use App\Jobs\SendLeadAssignmentWebPush;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\DealConvertedAlertNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Sends the Deal Converted OS Web Push alert to the configured users (all branches)
 * and to holders of the receive-deal-converted-alert permission (own branch only).
 * Never throws — conversion must succeed even if the alert fails.
 */
class DealConvertedNotifier
{
    /** Own-branch recipients: see branchRecipients(). */
    public const BRANCH_PERMISSION = 'receive-deal-converted-alert';

    public function __construct(
        private readonly DealConvertedPayloadBuilder $payloadBuilder,
    ) {
    }

    public function notifyAfterFirstConversion(Lead $lead, ?Deal $deal = null): void
    {
        try {
            if (! $this->isEnabled()) {
                return;
            }

            $leadId = (int) $lead->id;
            if ($leadId < 1) {
                return;
            }

            // Idempotent across retries / double submits for the same lead.
            if (! Cache::add($this->cacheKey($leadId), 1, now()->addYear())) {
                return;
            }

            $recipients = $this->resolveRecipients($lead);
            if ($recipients->isEmpty()) {
                Cache::forget($this->cacheKey($leadId));

                return;
            }

            $payload = $this->payloadBuilder->build($lead, $deal);

            foreach ($recipients as $recipient) {
                try {
                    $recipient->notify(new DealConvertedAlertNotification($payload));
                } catch (\Throwable $e) {
                    Log::warning('deal_converted.notification_failed', [
                        'lead_id' => $leadId,
                        'user_id' => (int) $recipient->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                try {
                    SendLeadAssignmentWebPush::dispatchSync(
                        (int) $recipient->id,
                        $leadId,
                        (string) $payload['title'],
                        (string) $payload['body'],
                        'deal_converted',
                        is_array($payload['card'] ?? null) ? $payload['card'] : null
                    );
                } catch (\Throwable $e) {
                    Log::warning('deal_converted.web_push_dispatch_failed', [
                        'lead_id' => $leadId,
                        'user_id' => (int) $recipient->id,
                        'error' => $e::class,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('deal_converted.notification_failed', [
                'lead_id' => (int) $lead->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function isEnabled(): bool
    {
        return (bool) config('services.deal_converted_alert.enabled', true);
    }

    /**
     * Configured recipient IDs (unique, positive integers).
     *
     * @return list<int>
     */
    public function configuredUserIds(): array
    {
        $raw = config('services.deal_converted_alert.user_ids', []);

        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        if (! is_array($raw)) {
            $legacy = (int) config('services.deal_converted_alert.user_id', 0);

            return $legacy > 0 ? [$legacy] : [];
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = (int) $value;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * Recipients, unique by user:
     *  - configured user IDs (DEAL_CONVERTED_ALERT_USER_IDS): every branch, any role;
     *  - active users with the BRANCH_PERMISSION: only when the lead's responsible
     *    agent is in the same branch as them (User::getBranchNode()).
     *
     * @return Collection<int, User>
     */
    public function resolveRecipients(?Lead $lead = null): Collection
    {
        $accepted = collect();

        $userIds = $this->configuredUserIds();
        if ($userIds !== []) {
            $users = User::query()
                ->whereIn('id', $userIds)
                ->where('status', 'active')
                ->get()
                ->keyBy('id');

            foreach ($userIds as $userId) {
                $user = $users->get($userId);
                if (! $user) {
                    Log::warning('deal_converted.recipient_rejected', [
                        'user_id' => $userId,
                        'reason' => 'missing_or_inactive',
                    ]);

                    continue;
                }

                $accepted->put($user->id, $user);
            }
        }

        foreach ($this->branchRecipients($lead) as $user) {
            if (! $accepted->has($user->id)) {
                $accepted->put($user->id, $user);
            }
        }

        return $accepted->values();
    }

    /**
     * Active users holding BRANCH_PERMISSION (directly or via a role) whose branch
     * matches the branch of the lead's responsible agent.
     *
     * @return Collection<int, User>
     */
    public function branchRecipients(?Lead $lead): Collection
    {
        $agent = $lead?->responsiblePerson;
        $leadBranchId = $agent?->getBranchNode()?->id;
        if (! $leadBranchId) {
            return collect();
        }

        try {
            $candidates = User::permission(self::BRANCH_PERMISSION)
                ->where('status', 'active')
                ->get();
        } catch (\Throwable) {
            // Permission row not migrated yet → nobody has it.
            return collect();
        }

        return $candidates
            ->filter(fn (User $u) => $u->getBranchNode()?->id === $leadBranchId)
            ->values();
    }

    public function cacheKey(int $leadId): string
    {
        return 'deal_converted_alert:'.$leadId;
    }
}

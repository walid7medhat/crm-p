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
 * Sends the Deal Converted OS Web Push alert to configured Super Admins.
 * Never throws — conversion must succeed even if the alert fails.
 */
class DealConvertedNotifier
{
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

            $recipients = $this->resolveRecipients();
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
     * Active Super Admins matching the configured user IDs only.
     *
     * @return Collection<int, User>
     */
    public function resolveRecipients(): Collection
    {
        $userIds = $this->configuredUserIds();
        if ($userIds === []) {
            return collect();
        }

        $users = User::query()
            ->whereIn('id', $userIds)
            ->where('status', 'active')
            ->get()
            ->keyBy('id');

        $accepted = collect();
        foreach ($userIds as $userId) {
            $user = $users->get($userId);
            if (! $user || ! $user->hasRole('super_admin')) {
                Log::warning('deal_converted.recipient_rejected', [
                    'user_id' => $userId,
                    'exists' => (bool) $user,
                    'status' => $user?->status,
                    'has_super_admin' => $user?->hasRole('super_admin'),
                ]);

                continue;
            }

            $accepted->push($user);
        }

        return $accepted;
    }

    public function cacheKey(int $leadId): string
    {
        return 'deal_converted_alert:'.$leadId;
    }
}

<?php

namespace App\Services\WebPush;

use App\Jobs\SendLeadAssignmentWebPush;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\DealConvertedAlertNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Sends the premium Deal Converted alert to ONE configured Super Admin.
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

            $recipient = $this->resolveRecipient();
            if (! $recipient) {
                Cache::forget($this->cacheKey($leadId));

                return;
            }

            $payload = $this->payloadBuilder->build($lead, $deal);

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

    public function configuredUserId(): int
    {
        return (int) config('services.deal_converted_alert.user_id', 0);
    }

    /**
     * Active Super Admin matching the configured user ID only.
     */
    public function resolveRecipient(): ?User
    {
        $userId = $this->configuredUserId();
        if ($userId < 1) {
            return null;
        }

        $user = User::query()
            ->whereKey($userId)
            ->where('status', 'active')
            ->first();

        if (! $user || ! $user->hasRole('super_admin')) {
            Log::warning('deal_converted.recipient_rejected', [
                'user_id' => $userId,
                'exists' => (bool) $user,
                'status' => $user?->status,
                'has_super_admin' => $user?->hasRole('super_admin'),
            ]);

            return null;
        }

        return $user;
    }

    public function cacheKey(int $leadId): string
    {
        return 'deal_converted_alert:'.$leadId;
    }
}

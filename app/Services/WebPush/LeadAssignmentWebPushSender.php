<?php

namespace App\Services\WebPush;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class LeadAssignmentWebPushSender
{
    /**
     * @param  array{type?: string, title?: string, body?: string, url?: string}  $overrides
     */
    public function sendToUser(int $userId, int $leadId, array $overrides = []): void
    {
        if (! $this->isEligibleUser($userId)) {
            return;
        }

        $publicKey = (string) config('services.web_push.public_key');
        $privateKey = (string) config('services.web_push.private_key');
        if ($publicKey === '' || $privateKey === '') {
            Log::warning('lead_assignment.test_web_push_unconfigured', [
                'user_id' => $userId,
            ]);

            return;
        }

        $subscriptions = PushSubscription::query()->where('user_id', $userId)->get();
        if ($subscriptions->isEmpty()) {
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => (string) config('services.web_push.subject'),
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ],
        ]);
        $webPush->setReuseVAPIDHeaders(true);

        $payload = json_encode($this->payload($leadId, $overrides), JSON_THROW_ON_ERROR);
        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding ?: 'aes128gcm',
                ]),
                $payload
            );
        }

        foreach ($webPush->flush() as $report) {
            $this->handleReport($subscriptions, $report);
        }
    }

    /**
     * Assignment pushes stay routing-only. Deal-converted may attach a compact card
     * payload so the in-app premium UI can open from the OS notification tap.
     *
     * @param  array{type?: string, title?: string, body?: string, url?: string, card?: array<string, mixed>}  $overrides
     * @return array{type: string, title: string, body: string, lead_id?: int, url?: string, card?: array<string, mixed>}
     */
    public function payload(int $leadId, array $overrides = []): array
    {
        $payload = [
            'type' => 'lead_assignment',
            'title' => 'New Lead Assigned',
            'body' => 'A new lead has been assigned to you.',
        ];

        if ($leadId > 0) {
            $payload['lead_id'] = $leadId;
            $payload['url'] = $this->leadViewUrl($leadId);
        }

        foreach (['type', 'title', 'body', 'url'] as $key) {
            if (isset($overrides[$key]) && is_string($overrides[$key]) && $overrides[$key] !== '') {
                $payload[$key] = $overrides[$key];
            }
        }

        if (($payload['type'] ?? '') === 'deal_converted' && isset($overrides['card']) && is_array($overrides['card'])) {
            $card = $this->sanitizeDealConvertedCard($overrides['card'], $leadId);
            if ($card !== []) {
                $payload['card'] = $card;
            }
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $card
     * @return array<string, mixed>
     */
    private function sanitizeDealConvertedCard(array $card, int $leadId): array
    {
        $allowed = [
            'lead_id', 'deal_id', 'url', 'headline', 'client_name', 'flag', 'nationality',
            'location', 'bedrooms', 'amount', 'campaign', 'agent_name', 'branch', 'action_type',
        ];
        $clean = [];
        foreach ($allowed as $key) {
            if (! array_key_exists($key, $card) || $card[$key] === null || $card[$key] === '') {
                continue;
            }
            if (is_scalar($card[$key])) {
                $clean[$key] = is_string($card[$key]) ? trim((string) $card[$key]) : $card[$key];
            }
        }
        $clean['lead_id'] = $leadId > 0 ? $leadId : (int) ($clean['lead_id'] ?? 0);
        $clean['action_type'] = 'deal_converted';
        if ($clean['lead_id'] > 0 && empty($clean['url'])) {
            $clean['url'] = $this->leadViewUrl($clean['lead_id']);
        }

        return $clean;
    }

    public function leadViewUrl(int $leadId): string
    {
        return '/?lead='.$leadId;
    }

    /**
     * Any active CRM account. Role is not checked. The old test-user flag is ignored.
     */
    public function isEligibleUser(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }

        return User::query()->whereKey($userId)->where('status', 'active')->exists();
    }

    /**
     * @param  Collection<int, PushSubscription>  $subscriptions
     */
    public function handleReport(Collection $subscriptions, MessageSentReport $report): void
    {
        $endpoint = $report->getEndpoint();
        $match = $subscriptions->first(fn (PushSubscription $subscription) => $subscription->endpoint === $endpoint);

        if ($report->isSubscriptionExpired()) {
            $match?->delete();
            Log::info('lead_assignment.test_web_push_subscription_removed', [
                'subscription_id' => $match?->id,
            ]);

            return;
        }

        if (! $report->isSuccess()) {
            Log::warning('lead_assignment.test_web_push_failed', [
                'subscription_id' => $match?->id,
                'status' => $report->getResponse()?->getStatusCode(),
            ]);
        }
    }
}

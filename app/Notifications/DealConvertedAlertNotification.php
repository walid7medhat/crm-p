<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Deal Converted alert — recipients resolved by DealConvertedNotifier.
 *
 * Database history only — the user-visible alert is Web Push (OS banner).
 * Broadcast is intentionally disabled so Echo cannot show a second in-app card.
 */
class DealConvertedAlertNotification extends Notification
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public array $payload)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->cardData();
    }

    /**
     * @return array<string, mixed>
     */
    private function cardData(): array
    {
        $p = $this->payload;

        return [
            'lead_id' => (int) ($p['lead_id'] ?? 0),
            'deal_id' => isset($p['deal_id']) ? (int) $p['deal_id'] : null,
            'title' => (string) ($p['title'] ?? 'ALT CRM · Deal Converted'),
            'headline' => (string) ($p['headline'] ?? 'New Lead Converted!'),
            'message' => (string) ($p['message'] ?? $p['body'] ?? 'New Lead Converted!'),
            'body' => (string) ($p['body'] ?? ''),
            'url' => (string) ($p['url'] ?? ''),
            'client_name' => $p['client_name'] ?? null,
            'flag' => $p['flag'] ?? '',
            'nationality' => $p['nationality'] ?? null,
            'location' => $p['location'] ?? null,
            'bedrooms' => $p['bedrooms'] ?? null,
            'amount' => $p['amount'] ?? null,
            'campaign' => $p['campaign'] ?? null,
            'agent_name' => $p['agent_name'] ?? null,
            'branch' => $p['branch'] ?? null,
            'action_type' => 'deal_converted',
            'timestamp' => now()->toISOString(),
        ];
    }
}

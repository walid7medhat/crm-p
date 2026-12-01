<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Pushed when the global UAE National Day state changes so open sessions
 * update without polling. Private previews are never included.
 */
class UaeNationalDayUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param  array{global_active: bool, revision: ?string, settings: ?array}  $payload
     */
    public function __construct(public array $payload)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('crm-campaigns')];
    }

    public function broadcastAs(): string
    {
        return 'uae-national-day.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'global_active' => (bool) ($this->payload['global_active'] ?? false),
            'revision' => $this->payload['revision'] ?? null,
            'settings' => $this->payload['settings'] ?? null,
        ];
    }
}

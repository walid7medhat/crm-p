<?php

namespace App\Services\OwnerPulse;

use Carbon\Carbon;

class UserCursor
{
    /**
     * @param  list<int>|null  $scopeUserIds  only leads whose responsible person is in this list
     *                                        (branch viewers); null = every lead.
     */
    public function __construct(
        public Carbon $snapshot,
        public ?Carbon $acknowledgedAt,
        public int $acknowledgedEventId = 0,
        public int $throughEventId = 0,
        public ?array $scopeUserIds = null,
    ) {
    }
}

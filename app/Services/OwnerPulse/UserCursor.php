<?php

namespace App\Services\OwnerPulse;

use Carbon\Carbon;

class UserCursor
{
    public function __construct(
        public Carbon $snapshot,
        public ?Carbon $acknowledgedAt,
        public int $acknowledgedEventId = 0,
        public int $throughEventId = 0,
    ) {
    }
}

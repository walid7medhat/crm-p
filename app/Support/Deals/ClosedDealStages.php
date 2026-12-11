<?php

namespace App\Support\Deals;

use App\Models\Stage;

/**
 * Which deal stages mean the deal is closed, for every report that counts closed deals
 * (the owner financial report and Ask ALT): the "Deal Won" stage of each pipeline.
 */
class ClosedDealStages
{
    /** @return list<int> */
    public static function ids(): array
    {
        return Stage::query()
            ->where('stage_type', 'deal')
            ->whereRaw('LOWER(name) LIKE ?', ['%won%'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public static function isClosed(?int $stageId): bool
    {
        return $stageId !== null && in_array($stageId, self::ids(), true);
    }
}

<?php

namespace App\Services\AiIntelligence;

use App\Models\AiAnalysisRun;
use App\Models\Lead;
use App\Support\Branch\BranchView;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class AnalysisLeadQuery
{
    public function query(AiAnalysisRun $run): Builder
    {
        $query = Lead::query()->withoutGlobalScope('branchView');

        if ($run->stage_id) {
            $query->where('leads.stage_id', $run->stage_id);
        } else {
            $query->whereHas('stage', fn ($stage) => $stage->where('stage_type', 'lead'));
        }

        $from = Carbon::parse($run->date_from)->startOfDay();
        $to = Carbon::parse($run->date_to)->endOfDay();
        $query->whereBetween('leads.created_at', [$from, $to]);

        $branch = $run->branch_key;
        if ($branch && $branch !== 'all' && isset(BranchView::BRANCHES[$branch])) {
            $previous = BranchView::current();
            BranchView::set($branch);
            try {
                BranchView::constrain($query, 'leads');
            } finally {
                BranchView::set($previous);
            }
        }

        return $query;
    }

    public function countEligible(AiAnalysisRun $run): int
    {
        return (int) $this->query($run)->count();
    }
}

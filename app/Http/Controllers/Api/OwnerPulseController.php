<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\OwnerPulse\OwnerPulseBriefing;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OwnerPulseController extends Controller
{
    public function __construct(private OwnerPulseBriefing $briefing)
    {
    }

    public function pending(): JsonResponse
    {
        $this->briefing->syncCurrentPipeline();
        $cursor = $this->briefing->cursorFor((int) auth()->id());

        return ApiResponse::success([
            'count' => $this->briefing->pendingCount($cursor),
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $this->briefing->syncCurrentPipeline();
        $only = $this->category($request->query('category'));
        $cursor = $this->briefing->cursorFor(
            (int) auth()->id(),
            $this->snapshot($request),
            $this->throughId($request)
        );

        return ApiResponse::success($this->briefing->briefing($cursor, $only));
    }

    public function events(Request $request): JsonResponse
    {
        $category = $this->category($request->query('category'));
        if (! $category) {
            return ApiResponse::error('A stage is required', 422);
        }

        $beforeId = (int) $request->query('before_id');
        if ($beforeId <= 0) {
            return ApiResponse::error('A cursor is required', 422);
        }

        $cursor = $this->briefing->cursorFor(
            (int) auth()->id(),
            $this->snapshot($request),
            $this->throughId($request)
        );
        $page = $this->briefing->more($cursor, $category, $beforeId);

        return ApiResponse::success($page);
    }

    public function acknowledge(Request $request): JsonResponse
    {
        $data = $request->validate([
            'snapshot_at' => ['required', 'date'],
            'through_event_id' => ['required', 'integer', 'min:0'],
        ]);

        $snapshot = $this->briefing->acknowledge(
            (int) auth()->id(),
            Carbon::parse($data['snapshot_at']),
            (int) $data['through_event_id']
        );

        $cursor = $this->briefing->cursorFor((int) auth()->id());

        return ApiResponse::success([
            'acknowledged_at' => $snapshot->toIso8601String(),
            'count' => $this->briefing->pendingCount($cursor),
        ]);
    }

    public function lead(int $lead): JsonResponse
    {
        $model = $this->visibleLead($lead);
        if (! $model) {
            return ApiResponse::error('Lead not found', 404);
        }

        return ApiResponse::success($this->briefing->leadDetail($model));
    }

    public function comments(Request $request, int $lead): JsonResponse
    {
        $model = $this->visibleLead($lead);
        if (! $model) {
            return ApiResponse::error('Lead not found', 404);
        }

        $beforeId = (int) $request->query('before_id');

        return ApiResponse::success(
            $this->briefing->comments($model, $beforeId > 0 ? $beforeId : null)
        );
    }

    /** Branch viewers only open leads of their own branch; super_admin / owner open any. */
    private function visibleLead(int $id): ?Lead
    {
        $lead = Lead::query()->find($id);
        if (! $lead) {
            return null;
        }

        $scope = $this->briefing->scopeFor((int) auth()->id());

        return $this->briefing->leadInScope($lead, $scope) ? $lead : null;
    }

    private function category(mixed $value): ?string
    {
        $value = is_string($value) ? $value : '';

        return in_array($value, OwnerPulseBriefing::CATEGORIES, true) ? $value : null;
    }

    private function throughId(Request $request): ?int
    {
        $raw = $request->query('through_event_id');
        if ($raw === null || $raw === '') {
            return null;
        }

        return max(0, (int) $raw);
    }

    private function snapshot(Request $request): ?Carbon
    {
        $raw = $request->query('snapshot_at');
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }
}

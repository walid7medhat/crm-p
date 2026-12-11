<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\AiIntelligence\StoreAiAnalysisRequest;
use App\Jobs\AiIntelligence\ProcessAiAnalysisBatchJob;
use App\Models\AiAnalysisRun;
use App\Models\AiLeadInsight;
use App\Models\Stage;
use App\Services\AiIntelligence\AnalysisLeadQuery;
use App\Support\AiIntelligence\SectionCatalog;
use App\Support\Brand\BrandIsolation;
use App\Support\Branch\BranchView;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiIntelligenceController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $key = (string) (config('ai_intelligence.api_key') ?: config('services.openai.api_key'));

        return ApiResponse::success([
            'enabled' => (bool) config('ai_intelligence.enabled'),
            'configured' => $key !== '',
            'model' => (string) (config('ai_intelligence.model') ?: 'gpt-4o-mini'),
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $stages = Stage::query()
            ->where('stage_type', 'lead')
            ->orderBy('order')
            ->get(['id', 'name'])
            ->map(fn (Stage $stage) => [
                'id' => $stage->id,
                'name' => $stage->name,
            ])
            ->values();

        $branches = [['key' => 'all', 'label' => 'All']];
        foreach (BranchView::BRANCHES as $key => $branch) {
            $branches[] = ['key' => $key, 'label' => $branch['label']];
        }

        return ApiResponse::success([
            'stages' => $stages,
            'branches' => $branches,
            'analysis_types' => SectionCatalog::typeOptions(),
            'sections' => SectionCatalog::sectionOptions(),
            'model' => (string) (config('ai_intelligence.model') ?: 'gpt-4o-mini'),
            'prompt_version' => (string) config('ai_intelligence.prompt_version'),
            'max_leads' => (int) config('ai_intelligence.max_leads'),
            'max_span_days' => (int) config('ai_intelligence.max_span_days'),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $runs = $this->scoped($request)
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (AiAnalysisRun $run) => $run->toSummaryArray())
            ->values();

        return ApiResponse::success(['runs' => $runs]);
    }

    public function store(StoreAiAnalysisRequest $request, AnalysisLeadQuery $leads): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        try {
            $sections = SectionCatalog::normalize($request->input('sections'));
            $instruction = SectionCatalog::instructionFor(
                (string) $request->input('analysis_type'),
                $request->input('instruction')
            );
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::error($exception->getMessage(), 422);
        }

        $from = Carbon::parse($request->input('date_from'))->startOfDay();
        $to = Carbon::parse($request->input('date_to'))->endOfDay();
        $span = $from->diffInDays($to);
        if ($span > (int) config('ai_intelligence.max_span_days', 366)) {
            return ApiResponse::error('Date range is too long.', 422);
        }

        $stageId = $request->input('stage_id');
        $stage = $stageId ? Stage::query()->where('stage_type', 'lead')->find($stageId) : null;
        if ($stageId && ! $stage) {
            return ApiResponse::error('Choose a lead stage.', 422);
        }

        $model = (string) (config('ai_intelligence.model') ?: config('services.openai.model') ?: 'gpt-4o-mini');
        $prompt = (string) config('ai_intelligence.prompt_version', 'v1');
        $hash = hash('sha256', json_encode([
            'sections' => $sections,
            'instruction' => $instruction,
            'type' => $request->input('analysis_type'),
            'model' => $model,
            'prompt' => $prompt,
            'stage' => $stage?->id,
            'branch' => $request->input('branch_key'),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ], JSON_UNESCAPED_UNICODE) ?: '');

        $run = new AiAnalysisRun([
            'created_by' => $request->user()->id,
            'analysis_type' => $request->input('analysis_type'),
            'stage_id' => $stage?->id,
            'stage_label' => $stage?->name ?: 'All stages',
            'branch_key' => $request->input('branch_key'),
            'date_from' => $from->toDateString(),
            'date_to' => $to->toDateString(),
            'sections' => $sections,
            'instruction' => $instruction,
            'model' => $model,
            'prompt_version' => $prompt,
            'config_hash' => $hash,
            'status' => 'queued',
            'open_dedupe_key' => BrandIsolation::trustedKey().':'.$hash,
        ]);
        try {
            $run->save();
        } catch (UniqueConstraintViolationException) {
            return ApiResponse::error('An identical analysis is already running.', 409);
        }

        $eligible = $leads->countEligible($run);
        $max = (int) config('ai_intelligence.max_leads', 1500);
        $run->forceFill([
            'total_eligible' => min($eligible, $max),
            'truncated' => $eligible > $max,
        ])->save();

        Log::info('ai_intelligence.requested', [
            'run_id' => $run->id,
            'user_id' => $request->user()->id,
            'eligible' => $eligible,
            'type' => $run->analysis_type,
        ]);

        if ($run->total_eligible === 0) {
            $run->forceFill([
                'status' => 'completed',
                'open_dedupe_key' => null,
                'progress_percent' => 100,
                'started_at' => now(),
                'finished_at' => now(),
                'summary' => [
                    'classification' => ['match' => 0, 'no_match' => 0, 'review' => 0],
                    'keywords' => [],
                    'match_reasons' => [],
                    'branches' => [],
                    'stages' => [],
                ],
            ])->save();

            return ApiResponse::success($this->detail($run), 'No leads in this scope.', 201);
        }

        ProcessAiAnalysisBatchJob::dispatch($run->id);

        return ApiResponse::success($this->detail($run->fresh()), 'Analysis queued.', 202);
    }

    public function show(Request $request, int $run): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $model = $this->findRun($request, $run);
        if (! $model) {
            return ApiResponse::error('Analysis not found.', 404);
        }

        return ApiResponse::success($this->detail($model, $request));
    }

    public function cancel(Request $request, int $run): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $model = $this->findRun($request, $run);
        if (! $model) {
            return ApiResponse::error('Analysis not found.', 404);
        }
        if (! $model->isOpen()) {
            return ApiResponse::error('This analysis is already finished.', 409);
        }

        $model->forceFill([
            'status' => 'cancelled',
            'open_dedupe_key' => null,
            'finished_at' => now(),
        ])->save();

        Log::info('ai_intelligence.cancelled', ['run_id' => $model->id, 'user_id' => $request->user()->id]);

        return ApiResponse::success($model->fresh()->toSummaryArray(), 'Analysis cancelled.');
    }

    public function retry(Request $request, int $run): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $model = $this->findRun($request, $run);
        if (! $model) {
            return ApiResponse::error('Analysis not found.', 404);
        }
        if (! in_array($model->status, ['failed', 'cancelled'], true)) {
            return ApiResponse::error('Only a failed or cancelled analysis can be retried.', 409);
        }

        try {
            $model->forceFill([
                'status' => 'queued',
                'open_dedupe_key' => $model->brand_key.':'.$model->config_hash,
                'error_message' => null,
                'finished_at' => null,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            return ApiResponse::error('An identical analysis is already running.', 409);
        }

        ProcessAiAnalysisBatchJob::dispatch($model->id);

        return ApiResponse::success($model->fresh()->toSummaryArray(), 'Analysis queued.', 202);
    }

    public function export(Request $request, int $run): StreamedResponse|JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $model = $this->findRun($request, $run);
        if (! $model) {
            return ApiResponse::error('Analysis not found.', 404);
        }

        $classification = $this->classificationFilter($request);
        $filename = 'ai-intelligence-'.$model->id.'.csv';

        return response()->streamDownload(function () use ($model, $classification) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Lead ID', 'Lead Name', 'Classification', 'Confidence', 'Reason', 'Evidence', 'Lead URL']);

            $query = $model->insights()->orderBy('id');
            if ($classification) {
                $query->where('classification', $classification);
            }

            $query->chunkById(200, function ($rows) use ($handle) {
                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row->lead_id,
                        $row->lead_name,
                        $row->classification,
                        $row->confidence,
                        $row->reason,
                        $this->evidenceText($row),
                        '/?lead='.$row->lead_id,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function denied(Request $request): ?JsonResponse
    {
        if ($request->user()?->hasRole('super_admin')) {
            return null;
        }

        return ApiResponse::error('Forbidden.', 403);
    }

    private function scoped(Request $request)
    {
        return AiAnalysisRun::query()->where('brand_key', BrandIsolation::trustedKey());
    }

    private function findRun(Request $request, int $id): ?AiAnalysisRun
    {
        return $this->scoped($request)->whereKey($id)->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(AiAnalysisRun $run, ?Request $request = null): array
    {
        $summary = $run->toSummaryArray();
        $summary['instruction'] = $run->instruction;
        $summary['sections'] = $run->sections;
        $summary['summary'] = $run->summary;
        $summary['created_by'] = $run->created_by;

        if ($request === null) {
            $summary['results'] = [];
            $summary['results_meta'] = ['current_page' => 1, 'last_page' => 1, 'total' => 0];

            return $summary;
        }

        $query = $run->insights()->orderByDesc('confidence')->orderBy('id');
        $classification = $this->classificationFilter($request);
        if ($classification) {
            $query->where('classification', $classification);
        }
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($inner) use ($search) {
                $inner->where('lead_name', 'like', '%'.$search.'%')
                    ->orWhere('lead_number', 'like', '%'.$search.'%');
                if (ctype_digit($search)) {
                    $inner->orWhere('lead_id', (int) $search);
                }
            });
        }

        $page = $query->paginate(min(100, max(10, (int) $request->query('per_page', 25))));
        $summary['results'] = collect($page->items())->map(fn (AiLeadInsight $row) => $row->toResultArray())->values();
        $summary['results_meta'] = [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];

        return $summary;
    }

    private function classificationFilter(Request $request): ?string
    {
        $value = (string) $request->query('classification', '');

        return in_array($value, ['match', 'no_match', 'review'], true) ? $value : null;
    }

    private function evidenceText(AiLeadInsight $row): string
    {
        $parts = [];
        foreach ((array) $row->evidence as $item) {
            if (! is_array($item)) {
                continue;
            }
            if (($item['kind'] ?? '') !== 'confirmed' || trim((string) ($item['quote'] ?? '')) === '') {
                continue;
            }
            $parts[] = trim((string) ($item['source'] ?? '')).': '.trim((string) $item['quote']).' (exact quote)';
        }

        return implode(' | ', $parts);
    }
}

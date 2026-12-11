<?php

namespace App\Services\AiIntelligence;

use App\Models\AiAnalysisRun;
use App\Models\AiLeadInsight;
use App\Models\Area;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadComment;
use App\Models\LeadHistory;
use App\Models\Project;
use App\Models\PropertyType;
use App\Models\Stage;
use App\Models\User;
use App\Support\AiIntelligence\LeadPayloadBuilder;
use App\Support\AiIntelligence\OpenAiResponsesClient;
use App\Support\AiIntelligence\SectionCatalog;
use App\Support\Branch\BranchView;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class AnalysisBatchProcessor
{
    public function __construct(
        private AnalysisLeadQuery $leads,
        private LeadPayloadBuilder $payloads,
        private OpenAiResponsesClient $openai,
    ) {
    }

    /**
     * Process one model batch. Returns true when another batch should be queued.
     */
    public function process(AiAnalysisRun $run): bool
    {
        $run->refresh();
        if (! $run->isOpen()) {
            return false;
        }

        if (! config('ai_intelligence.enabled')) {
            $this->fail($run, 'AI Intelligence is disabled.');

            return false;
        }

        $sections = is_array($run->sections) ? $run->sections : [];
        $batchSize = max(1, (int) config('ai_intelligence.batch_size', 8));
        $remaining = max(0, (int) $run->total_eligible - (int) $run->processed_count);
        if ($remaining === 0) {
            $this->finish($run);

            return false;
        }

        $columns = $this->leadColumns($sections);

        $models = $this->leads->query($run)
            ->where('leads.id', '>', (int) $run->cursor_lead_id)
            ->orderBy('leads.id')
            ->limit(min($batchSize, $remaining))
            ->get($columns);

        if ($models->isEmpty()) {
            $this->finish($run);

            return false;
        }

        if ($run->started_at === null) {
            $run->forceFill([
                'status' => 'running',
                'started_at' => now(),
            ])->save();
        } elseif ($run->status === 'queued') {
            $run->forceFill(['status' => 'running'])->save();
        }

        $ids = $models->pluck('id')->map(fn ($id) => (int) $id)->all();
        $already = array_flip(
            AiLeadInsight::query()
                ->where('ai_analysis_run_id', $run->id)
                ->whereIn('lead_id', $ids)
                ->pluck('lead_id')
                ->all()
        );
        $context = $this->related($models, $sections, $ids);
        $pending = [];

        foreach ($models as $lead) {
            if (isset($already[(int) $lead->id])) {
                continue;
            }
            $payload = $this->payloads->build($sections, $context[$lead->id] ?? ['lead_id' => $lead->id]);
            $fingerprint = $this->payloads->fingerprint(
                $sections,
                $payload,
                (string) $run->instruction,
                (string) $run->analysis_type,
                (string) $run->model,
                (string) $run->prompt_version,
            );

            $reused = $this->reuse($run, $fingerprint);
            if ($reused) {
                $this->store($run, $lead, $context[$lead->id] ?? [], $reused, $fingerprint, true);
                continue;
            }

            $pending[] = [
                'lead' => $lead,
                'payload' => $payload,
                'fingerprint' => $fingerprint,
            ];
        }

        if ($pending !== []) {
            try {
                $classified = $this->openai->classify(
                    (string) $run->instruction,
                    array_map(fn ($row) => $row['payload'], $pending),
                );
                $results = $classified['results'];
                $this->recordUsage($run, $classified['usage']);
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 429 || (int) $exception->getCode() >= 500) {
                    throw $exception;
                }
                $this->fail($run, $exception->getMessage());

                return false;
            }

            $byId = [];
            foreach ($results as $row) {
                if (is_array($row) && isset($row['lead_id'])) {
                    $byId[(int) $row['lead_id']] = $row;
                }
            }

            foreach ($pending as $row) {
                $lead = $row['lead'];
                $parsed = $byId[(int) $lead->id] ?? null;
                if (! is_array($parsed)) {
                    $parsed = [
                        'classification' => 'review',
                        'confidence' => 0,
                        'reason' => 'The model did not return a classification for this lead.',
                        'evidence' => [],
                        'keywords' => [],
                        'match_reasons' => [],
                    ];
                }
                $parsed['evidence'] = $this->payloads->groundEvidence(
                    is_array($parsed['evidence'] ?? null) ? $parsed['evidence'] : [],
                    $row['payload'],
                );
                $this->store($run, $lead, $context[$lead->id] ?? [], $parsed, $row['fingerprint'], false);
            }
        }

        $run->refresh();
        if ($run->status === 'cancelled') {
            return false;
        }

        $cursor = (int) $models->max('id');
        $processed = (int) $run->insights()->count();
        $eligible = max((int) $run->total_eligible, $processed);
        $percent = $eligible > 0 ? (int) min(99, floor(($processed / $eligible) * 100)) : 0;

        $run->forceFill([
            'cursor_lead_id' => $cursor,
            'processed_count' => $processed,
            'total_scanned' => $processed,
            'progress_percent' => $percent,
            'status' => 'running',
        ])->save();

        $reachedCap = $processed >= (int) $run->total_eligible && (int) $run->total_eligible > 0;
        $more = ! $reachedCap && $this->leads->query($run)->where('leads.id', '>', $cursor)->exists();

        if (! $more) {
            $this->finish($run);

            return false;
        }

        return true;
    }

    public function finish(AiAnalysisRun $run): void
    {
        $counts = $run->insights()
            ->select('classification', DB::raw('count(*) as aggregate'))
            ->groupBy('classification')
            ->pluck('aggregate', 'classification');

        $matched = (int) ($counts['match'] ?? 0);
        $unmatched = (int) ($counts['no_match'] ?? 0);
        $review = (int) ($counts['review'] ?? 0);
        $scanned = $matched + $unmatched + $review;
        $summary = $this->summary($run, $matched, $unmatched, $review);

        $run->forceFill([
            'status' => 'completed',
            'open_dedupe_key' => null,
            'total_scanned' => $scanned,
            'processed_count' => $scanned,
            'total_matched' => $matched,
            'total_unmatched' => $unmatched,
            'total_review' => $review,
            'progress_percent' => 100,
            'summary' => $summary,
            'finished_at' => now(),
            'error_message' => null,
        ])->save();
    }

    public function fail(AiAnalysisRun $run, string $message): void
    {
        $run->forceFill([
            'status' => 'failed',
            'open_dedupe_key' => null,
            'error_message' => mb_substr($message, 0, 500),
            'finished_at' => now(),
        ])->save();
    }

    /**
     * @param  array{input_tokens: ?int, output_tokens: ?int}  $usage
     */
    private function recordUsage(AiAnalysisRun $run, array $usage): void
    {
        $current = AiAnalysisRun::query()->whereKey($run->id)->first();
        if (! $current) {
            return;
        }

        $complete = (bool) $current->usage_complete
            && $usage['input_tokens'] !== null
            && $usage['output_tokens'] !== null;

        $input = $current->input_tokens;
        $output = $current->output_tokens;
        if ($usage['input_tokens'] !== null) {
            $input = (int) $input + $usage['input_tokens'];
        }
        if ($usage['output_tokens'] !== null) {
            $output = (int) $output + $usage['output_tokens'];
        }

        $current->forceFill([
            'request_count' => (int) $current->request_count + 1,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'usage_complete' => $complete,
        ])->save();
    }

    /**
     * @param  array<string, list<string>>  $sections
     * @return list<string>
     */
    private function leadColumns(array $sections): array
    {
        $wanted = [
            'id', 'lead_name', 'lead_number', 'first_name', 'last_name', 'salutation',
            'stage_id', 'responsible_person_id', 'created_at', 'updated_at', 'lead_branch_source', 'branch',
            'lead_source', 'status_lead',
        ];

        $map = [
            'phones' => ['work_phone', 'work_phone_2', 'whatsapp_number'],
            'emails' => ['email', 'secondary_email'],
            'lead_type' => ['lead_type'],
            'property_status' => ['property_status'],
            'property_type' => ['property_type_id'],
            'location' => ['area_id'],
            'project' => ['project_id'],
            'budget' => ['budget_from', 'budget_to'],
            'bedrooms' => ['bedrooms'],
            'purpose' => ['purpose_buying'],
            'interested_in' => ['interested_in'],
            'extra_requirements' => ['extra_client_requirements'],
            'source_information' => ['source_information'],
            'more_information' => ['more_information'],
            'legacy_comment' => ['comment'],
            'company' => ['company_name', 'position'],
            'nationality' => ['nationality'],
            'address' => ['address'],
            'questions' => ['field_mappings_data', 'facebook_questions_answers'],
            'whatsapp_qualification' => ['whatsapp_qualification'],
        ];

        foreach ($sections as $fields) {
            foreach ($fields as $field) {
                foreach ($map[$field] ?? [] as $column) {
                    $wanted[] = $column;
                }
            }
        }

        return array_values(array_filter(array_unique($wanted), fn ($column) => Schema::hasColumn('leads', $column)));
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Lead>  $models
     * @param  array<string, list<string>>  $sections
     * @param  list<int>  $ids
     * @return array<int, array<string, mixed>>
     */
    private function related($models, array $sections, array $ids): array
    {
        $stageNames = Stage::query()->whereIn('id', $models->pluck('stage_id')->filter()->unique())->pluck('name', 'id');
        $agentNames = User::query()->whereIn('id', $models->pluck('responsible_person_id')->filter()->unique())->pluck('name', 'id');

        $areaNames = SectionCatalog::has($sections, 'client_requirement', 'location')
            ? $this->labels(Area::class, $models->pluck('area_id')->filter()->unique()->all())
            : [];
        $typeNames = SectionCatalog::has($sections, 'client_requirement', 'property_type')
            ? $this->labels(PropertyType::class, $models->pluck('property_type_id')->filter()->unique()->all())
            : [];
        $projectNames = SectionCatalog::has($sections, 'client_requirement', 'project')
            ? $this->labels(Project::class, $models->pluck('project_id')->filter()->unique()->all())
            : [];

        $comments = SectionCatalog::has($sections, 'comments', 'comment')
            ? $this->groupedText(LeadComment::query()->whereIn('lead_id', $ids)->whereNull('deleted_at')->orderByDesc('id')->get(['id', 'lead_id', 'comment']), 'comment', (int) config('ai_intelligence.comment_limit', 12))
            : [];

        $activities = SectionCatalog::has($sections, 'activities', 'activity')
            ? $this->activityLines($ids)
            : [];

        $histories = SectionCatalog::has($sections, 'activities', 'history')
            ? $this->historyLines($ids)
            : [];

        $dubai = BranchView::memberIds('dubai');
        $abu = BranchView::memberIds('abu_dhabi');
        $bag = [];

        foreach ($models as $lead) {
            $owner = (int) ($lead->responsible_person_id ?? 0);
            $branch = in_array($owner, $dubai, true)
                ? 'Dubai'
                : (in_array($owner, $abu, true) ? 'Abu Dhabi' : $this->text($lead->lead_branch_source ?? null));
            if ($branch === null || $branch === '') {
                $branch = 'Unassigned';
            }
            $sharedBranch = $this->text($lead->branch ?? null);
            if ($sharedBranch && strcasecmp($sharedBranch, $branch) !== 0) {
                $branch = $branch.' / '.$sharedBranch;
            }

            $name = $this->text($lead->lead_name ?? null);
            if ($name === null) {
                $name = trim((string) ($lead->first_name ?? '').' '.(string) ($lead->last_name ?? ''));
            }

            $budget = null;
            if ($lead->budget_from !== null || $lead->budget_to !== null) {
                $budget = trim((string) ($lead->budget_from ?? '').' - '.(string) ($lead->budget_to ?? '')).' AED';
            }

            $bag[(int) $lead->id] = [
                'lead_id' => (int) $lead->id,
                'name' => $name !== '' ? $name : null,
                'lead_number' => $this->text($lead->lead_number ?? null),
                'lead_source' => $this->text($lead->lead_source ?? null),
                'status' => $this->text($lead->status_lead ?? null),
                'created_at' => optional($lead->created_at)->toDateString(),
                'agent' => $agentNames[$owner] ?? null,
                'stage' => $stageNames[$lead->stage_id] ?? null,
                'branch' => $branch,
                'phones' => array_values(array_filter([
                    $this->text($lead->work_phone ?? null),
                    $this->text($lead->work_phone_2 ?? null),
                    $this->text($lead->whatsapp_number ?? null),
                ])),
                'emails' => array_values(array_filter([
                    $this->text($lead->email ?? null),
                    $this->text($lead->secondary_email ?? null),
                ])),
                'lead_type' => $this->text($lead->lead_type ?? null),
                'property_status' => $this->text($lead->property_status ?? null),
                'property_type' => $typeNames[(int) ($lead->property_type_id ?? 0)] ?? null,
                'location' => $areaNames[(int) ($lead->area_id ?? 0)] ?? null,
                'project' => $projectNames[(int) ($lead->project_id ?? 0)] ?? null,
                'budget' => $budget,
                'bedrooms' => $lead->bedrooms !== null ? (string) $lead->bedrooms : null,
                'purpose' => $this->text($lead->purpose_buying ?? null),
                'interested_in' => $this->text($lead->interested_in ?? null),
                'extra_requirements' => $this->extraRequirements($lead->extra_client_requirements ?? null),
                'source_information' => $this->text($lead->source_information ?? null),
                'more_information' => $this->text($lead->more_information ?? null),
                'legacy_comment' => $this->text($lead->comment ?? null),
                'company' => trim((string) ($lead->company_name ?? '').' '.(string) ($lead->position ?? '')) ?: null,
                'nationality' => $this->text($lead->nationality ?? null),
                'address' => $this->text($lead->address ?? null),
                'questions' => $this->questions($lead),
                'whatsapp_qualification' => $this->compactJson($lead->whatsapp_qualification ?? null),
                'comments' => $comments[(int) $lead->id] ?? [],
                'activities' => $activities[(int) $lead->id] ?? [],
                'histories' => $histories[(int) $lead->id] ?? [],
            ];
        }

        return $bag;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private function labels(string $model, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $model::query()->whereIn('id', $ids)->get();
        $labels = [];
        foreach ($rows as $row) {
            $label = $this->text($row->name ?? null)
                ?? $this->text($row->title ?? null)
                ?? $this->text($row->area_title ?? null);
            if ($label !== null) {
                $labels[(int) $row->id] = $label;
            }
        }

        return $labels;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, mixed>  $rows
     * @return array<int, list<string>>
     */
    private function groupedText($rows, string $attribute, int $limit): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $leadId = (int) $row->lead_id;
            if (count($grouped[$leadId] ?? []) >= $limit) {
                continue;
            }
            $text = $this->text($row->{$attribute} ?? null);
            if ($text !== null) {
                $grouped[$leadId][] = $text;
            }
        }

        return $grouped;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, list<string>>
     */
    private function activityLines(array $ids): array
    {
        if (! Schema::hasTable('lead_activities')) {
            return [];
        }

        $columns = array_values(array_filter(
            ['id', 'lead_id', 'title', 'is_completed', 'reminder_date'],
            fn ($column) => Schema::hasColumn('lead_activities', $column)
        ));

        $rows = LeadActivity::query()
            ->whereIn('lead_id', $ids)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->get($columns);

        $grouped = [];
        $limit = (int) config('ai_intelligence.activity_limit', 8);
        foreach ($rows as $row) {
            $leadId = (int) $row->lead_id;
            if (count($grouped[$leadId] ?? []) >= $limit) {
                continue;
            }
            $state = ! empty($row->is_completed) ? 'completed' : 'open';
            $when = $row->reminder_date ? (string) $row->reminder_date : '';
            $grouped[$leadId][] = trim($state.' | '.(string) ($row->title ?? '').($when !== '' ? ' | '.$when : ''));
        }

        return $grouped;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, list<string>>
     */
    private function historyLines(array $ids): array
    {
        if (! Schema::hasTable('lead_histories')) {
            return [];
        }

        $rows = LeadHistory::query()
            ->whereIn('lead_id', $ids)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->get(['id', 'lead_id', 'changes']);

        $grouped = [];
        $limit = (int) config('ai_intelligence.history_limit', 12);
        foreach ($rows as $row) {
            $leadId = (int) $row->lead_id;
            if (count($grouped[$leadId] ?? []) >= $limit) {
                continue;
            }
            $line = $this->historyLine($row->changes);
            if ($line !== null) {
                $grouped[$leadId][] = $line;
            }
        }

        return $grouped;
    }

    private function historyLine(mixed $changes): ?string
    {
        if (! is_array($changes)) {
            return $this->text(is_string($changes) ? $changes : null);
        }

        $keep = [];
        foreach (['action', 'note', 'notes', 'comment', 'result', 'from', 'to', 'old_stage', 'new_stage', 'stage', 'status'] as $key) {
            if (! array_key_exists($key, $changes)) {
                continue;
            }
            $value = $changes[$key];
            if (is_scalar($value) && trim((string) $value) !== '') {
                $keep[] = $key.': '.trim((string) $value);
            }
        }

        return $keep === [] ? null : implode('; ', $keep);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extraRequirements(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];
        foreach (array_slice($value, 0, 5) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $row = [];
            foreach (['lead_type', 'property_status', 'property_type_label', 'area_label', 'bedrooms', 'budget_from', 'budget_to', 'purpose_buying'] as $key) {
                if (isset($item[$key]) && is_scalar($item[$key]) && trim((string) $item[$key]) !== '') {
                    $row[$key] = trim((string) $item[$key]);
                }
            }
            if ($row !== []) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private function questions(Lead $lead): ?string
    {
        $chunks = [];
        foreach (['field_mappings_data', 'facebook_questions_answers'] as $attribute) {
            $value = $lead->getAttribute($attribute);
            $text = $this->flattenQuestions($value);
            if ($text !== null) {
                $chunks[] = $text;
            }
        }

        return $chunks === [] ? null : implode(' | ', $chunks);
    }

    private function flattenQuestions(mixed $value, int $depth = 0): ?string
    {
        if ($depth > 3 || $value === null) {
            return null;
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $this->flattenQuestions($decoded, $depth + 1);
            }

            return $this->text($value);
        }
        if (! is_array($value)) {
            return null;
        }

        $parts = [];
        foreach ($value as $key => $item) {
            if (is_array($item) && isset($item['name'], $item['values'])) {
                $answer = is_array($item['values']) ? implode(', ', array_map('strval', $item['values'])) : (string) $item['values'];
                $parts[] = trim((string) $item['name']).': '.trim($answer);
                continue;
            }
            if (is_scalar($item)) {
                $parts[] = (is_string($key) ? $key.': ' : '').trim((string) $item);
            }
        }

        $text = trim(implode(' | ', array_filter($parts)));

        return $text === '' ? null : mb_substr($text, 0, 800);
    }

    private function compactJson(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }
        if (is_string($value)) {
            return $this->text($value);
        }
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);

        return is_string($encoded) ? mb_substr($encoded, 0, 800) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function reuse(AiAnalysisRun $run, string $fingerprint): ?array
    {
        $existing = AiLeadInsight::query()
            ->where('fingerprint', $fingerprint)
            ->where('reused', false)
            ->whereHas('run', function ($query) use ($run) {
                $query->where('brand_key', $run->brand_key)
                    ->where('status', 'completed')
                    ->where('id', '!=', $run->id);
            })
            ->latest('id')
            ->first();

        if (! $existing) {
            return null;
        }

        return [
            'classification' => $existing->classification,
            'confidence' => (int) $existing->confidence,
            'reason' => $existing->reason,
            'evidence' => $existing->evidence ?? [],
            'keywords' => $existing->keywords ?? [],
            'match_reasons' => $existing->match_reasons ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $parsed
     */
    private function store(AiAnalysisRun $run, Lead $lead, array $context, array $parsed, string $fingerprint, bool $reused): void
    {
        $classification = (string) ($parsed['classification'] ?? 'review');
        if (! in_array($classification, ['match', 'no_match', 'review'], true)) {
            $classification = 'review';
        }

        $keywords = array_values(array_filter(array_map(
            fn ($word) => is_scalar($word) ? mb_substr(trim((string) $word), 0, 80) : '',
            array_slice((array) ($parsed['keywords'] ?? []), 0, 8)
        )));
        $reasons = array_values(array_filter(array_map(
            fn ($word) => is_scalar($word) ? mb_substr(trim((string) $word), 0, 160) : '',
            array_slice((array) ($parsed['match_reasons'] ?? []), 0, 5)
        )));

        AiLeadInsight::query()->updateOrCreate(
            [
                'ai_analysis_run_id' => $run->id,
                'lead_id' => (int) $lead->id,
            ],
            [
                'lead_name' => $context['name'] ?? $lead->lead_name,
                'lead_number' => $context['lead_number'] ?? $lead->lead_number,
                'stage_name' => $context['stage'] ?? null,
                'branch_label' => $context['branch'] ?? null,
                'classification' => $classification,
                'confidence' => max(0, min(100, (int) ($parsed['confidence'] ?? 0))),
                'reason' => mb_substr(trim((string) ($parsed['reason'] ?? '')), 0, 1000),
                'evidence' => is_array($parsed['evidence'] ?? null) ? $parsed['evidence'] : [],
                'keywords' => $keywords,
                'match_reasons' => $reasons,
                'fingerprint' => $fingerprint,
                'reused' => $reused,
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(AiAnalysisRun $run, int $matched, int $unmatched, int $review): array
    {
        $keywords = [];
        $reasons = [];
        $branches = [];
        $stages = [];

        $run->insights()->orderBy('id')->select([
            'id', 'classification', 'keywords', 'match_reasons', 'branch_label', 'stage_name',
        ])->chunkById(200, function ($rows) use (&$keywords, &$reasons, &$branches, &$stages) {
            foreach ($rows as $row) {
                $branches[$row->branch_label ?: 'Unassigned'] = ($branches[$row->branch_label ?: 'Unassigned'] ?? 0) + 1;
                $stages[$row->stage_name ?: 'Unknown'] = ($stages[$row->stage_name ?: 'Unknown'] ?? 0) + 1;
                if ($row->classification !== 'match') {
                    continue;
                }
                foreach ((array) $row->keywords as $word) {
                    $word = trim((string) $word);
                    if ($word !== '') {
                        $keywords[$word] = ($keywords[$word] ?? 0) + 1;
                    }
                }
                foreach ((array) $row->match_reasons as $reason) {
                    $reason = trim((string) $reason);
                    if ($reason !== '') {
                        $reasons[$reason] = ($reasons[$reason] ?? 0) + 1;
                    }
                }
            }
        });

        arsort($keywords);
        arsort($reasons);

        return [
            'classification' => [
                'match' => $matched,
                'no_match' => $unmatched,
                'review' => $review,
            ],
            'keywords' => $this->top($keywords),
            'match_reasons' => $this->top($reasons),
            'branches' => $branches,
            'stages' => $stages,
        ];
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array{label: string, count: int}>
     */
    private function top(array $counts): array
    {
        $rows = [];
        foreach (array_slice($counts, 0, 8, true) as $label => $count) {
            $rows[] = ['label' => (string) $label, 'count' => (int) $count];
        }

        return $rows;
    }

    private function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}

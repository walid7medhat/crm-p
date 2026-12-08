<?php

namespace App\Services\OwnerPulse;

use App\Models\Deal;
use App\Models\Lead;
use App\Models\LeadComment;
use App\Models\OwnerPulseAcknowledgement;
use App\Models\OwnerPulseEvent;
use App\Models\User;
use App\Support\OwnerPulse\OwnerPulseAccess;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class OwnerPulseBriefing
{
    public const CATEGORIES = ['new', 'contacted', 'qualified', 'converted'];

    private const LABELS = [
        'new' => 'New Leads',
        'contacted' => 'Contacted',
        'qualified' => 'Qualified',
        'converted' => 'Converted',
    ];

    public function __construct(private OwnerPulseRecorder $recorder)
    {
    }

    public function syncCurrentPipeline(): void
    {
        $this->recorder->syncCurrentPipeline();
    }

    public function pendingCount(UserCursor $cursor): int
    {
        return $this->window($cursor)->count();
    }

    /**
     * @return array<string, mixed>
     */
    public function briefing(UserCursor $cursor, ?string $only = null): array
    {
        $base = $this->window($cursor);
        $counts = $this->counts($base);
        $total = array_sum($counts);

        $sections = [];
        foreach (self::CATEGORIES as $category) {
            if ($only && $only !== $category) {
                continue;
            }
            if (($counts[$category] ?? 0) === 0) {
                continue;
            }
            $page = $this->page(clone $base, $category, null);
            $sections[] = [
                'key' => $category,
                'label' => self::LABELS[$category],
                'count' => $counts[$category],
                'items' => $page['items'],
                'has_more' => $page['has_more'],
            ];
        }

        return [
            'snapshot_at' => $cursor->snapshot->toIso8601String(),
            'acknowledged_at' => $cursor->acknowledgedAt?->toIso8601String(),
            'through_event_id' => $cursor->throughEventId,
            'period_label' => $cursor->acknowledgedAt ? 'Since your last briefing' : 'Since this update started',
            'pending_count' => $total,
            'counts' => $counts,
            'sections' => $sections,
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, has_more: bool}
     */
    public function more(UserCursor $cursor, string $category, int $beforeId): array
    {
        $before = OwnerPulseEvent::query()->find($beforeId);

        return $this->page($this->window($cursor), $category, $before);
    }

    /**
     * @return array<string, mixed>
     */
    public function leadDetail(Lead $lead): array
    {
        $lead->loadMissing([
            'stage:id,name',
            'responsiblePerson:id,name',
            'area:id,name',
            'propertyType:id,name',
            'convertedToDeal:id,deal_number,deal_total_amount,currency,created_at',
        ]);

        $comments = $this->commentPage($lead, null);
        $activity = $lead->activities()->reorder()->latest('id')->first(['id', 'title', 'created_at']);

        $requirements = $this->requirements($lead);

        return [
            'lead_id' => (int) $lead->id,
            'client_name' => $this->clientName($lead),
            'phone' => $this->filled($lead->work_phone),
            'stage' => $this->filled($lead->stage?->name),
            'agent' => $this->filled($lead->responsiblePerson?->name),
            'branch' => $this->branch($lead),
            'source' => $this->filled($lead->lead_source),
            'budget' => $this->budgetLabel($lead),
            'requirements' => $requirements,
            'requirement_text' => $this->requirementText($requirements),
            'latest_activity' => $activity ? [
                'title' => $this->filled($activity->title),
                'at' => $activity->created_at?->toIso8601String(),
            ] : null,
            'comments' => $comments['items'],
            'comments_has_more' => $comments['has_more'],
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, has_more: bool}
     */
    public function comments(Lead $lead, ?int $beforeId): array
    {
        return $this->commentPage($lead, $beforeId);
    }

    public function cursorFor(?int $userId, ?Carbon $snapshot = null, ?int $throughEventId = null): UserCursor
    {
        $snapshot = $snapshot && $snapshot->lessThanOrEqualTo(now()->addMinute())
            ? $snapshot->copy()->min(now())
            : now();

        $ackAt = null;
        $ackedId = 0;
        $scope = null;
        if ($userId) {
            $row = OwnerPulseAcknowledgement::query()->where('user_id', $userId)->first();
            $ackAt = $row?->acknowledged_at;
            $ackedId = (int) ($row->through_event_id ?? 0);
            $scope = $this->scopeFor($userId);
        }

        $through = $throughEventId ?? (int) OwnerPulseEvent::query()
            ->where('occurred_at', '<=', $snapshot)
            ->max('id');

        return new UserCursor($snapshot, $ackAt, $ackedId, max($through, $ackedId), $scope);
    }

    /**
     * Branch viewers (OwnerPulseAccess::BRANCH_PERMISSION): responsible-person ids of their
     * branch. super_admin / owner: null (every lead).
     *
     * @return list<int>|null
     */
    public function scopeFor(int $userId): ?array
    {
        $user = User::query()->find($userId);

        return $user ? OwnerPulseAccess::branchUserIds($user) : null;
    }

    /** May this viewer open this lead's details in Activity Update? */
    public function leadInScope(Lead $lead, ?array $scopeUserIds): bool
    {
        return $scopeUserIds === null
            || in_array((int) $lead->responsible_person_id, $scopeUserIds, true);
    }

    public function acknowledge(int $userId, Carbon $snapshot, int $throughEventId): Carbon
    {
        $snapshot = $snapshot->greaterThan(now()) ? now() : $snapshot;
        $cap = (int) OwnerPulseEvent::query()->where('occurred_at', '<=', $snapshot)->max('id');
        $throughEventId = max(0, min($throughEventId, $cap));

        $row = OwnerPulseAcknowledgement::query()->firstOrNew(['user_id' => $userId]);
        $currentAt = $row->acknowledged_at;
        $currentId = (int) ($row->through_event_id ?? 0);

        if (! $currentAt || $snapshot->greaterThan($currentAt)) {
            $row->acknowledged_at = $snapshot;
        }
        if ($throughEventId > $currentId) {
            $row->through_event_id = $throughEventId;
        }
        $row->save();

        return $row->acknowledged_at ?? $snapshot;
    }

    private function window(UserCursor $cursor): Builder
    {
        $scope = $cursor->scopeUserIds;

        return OwnerPulseEvent::query()
            ->where('id', '>', $cursor->acknowledgedEventId)
            ->where('id', '<=', $cursor->throughEventId)
            // Branch viewers: only leads owned by someone in their branch.
            ->whereHas('lead', fn ($q) => $scope === null ? $q : $q->whereIn('responsible_person_id', $scope));
    }

    /**
     * @return array<string, int>
     */
    private function counts(Builder $base): array
    {
        $raw = (clone $base)
            ->reorder()
            ->select('category')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('category')
            ->pluck('aggregate', 'category');

        $counts = [];
        foreach (self::CATEGORIES as $category) {
            $counts[$category] = (int) ($raw[$category] ?? 0);
        }

        return $counts;
    }

    /**
     * @return array{items: list<array<string, mixed>>, has_more: bool}
     */
    private function page(Builder $base, string $category, ?OwnerPulseEvent $before): array
    {
        $size = max(1, (int) config('owner_pulse.page_size', 25));
        $query = (clone $base)
            ->where('category', $category)
            ->with([
                'lead' => function ($q) {
                    $q->select([
                        'id', 'lead_name', 'first_name', 'last_name', 'stage_id',
                        'responsible_person_id', 'branch', 'lead_branch_source',
                        'budget', 'budget_from', 'budget_to', 'currency', 'bedrooms',
                        'property_status', 'lead_type', 'purpose_buying', 'area_id',
                        'property_type_id', 'lead_source', 'interaction_result',
                        'converted_to_deal_id', 'work_phone', 'extra_client_requirements',
                    ]);
                },
                'lead.stage:id,name',
                'lead.responsiblePerson:id,name',
                'lead.area:id,name',
                'lead.propertyType:id,name',
                'lead.convertedToDeal:id,deal_number,deal_total_amount,currency,created_at',
            ])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if ($before) {
            $query->where(function ($q) use ($before) {
                $q->where('occurred_at', '<', $before->occurred_at)
                    ->orWhere(function ($q) use ($before) {
                        $q->where('occurred_at', $before->occurred_at)
                            ->where('id', '<', $before->id);
                    });
            });
        }

        $rows = $query->limit($size + 1)->get();
        $hasMore = $rows->count() > $size;
        $items = $rows->take($size)
            ->map(fn (OwnerPulseEvent $event) => $this->present($event))
            ->filter()
            ->values()
            ->all();

        return ['items' => $items, 'has_more' => $hasMore];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function present(OwnerPulseEvent $event): ?array
    {
        $lead = $event->lead;
        if (! $lead) {
            return null;
        }

        $deal = $this->dealFor($event, $lead);
        $requirements = $event->category === 'qualified' || $event->category === 'converted'
            ? $this->requirements($lead)
            : [];

        $outcome = $event->category === 'contacted'
            ? ($event->contact_outcome ?: $this->recorder->outcomeLabel($lead->interaction_result))
            : null;

        return [
            'id' => (int) $event->id,
            'category' => $event->category,
            'occurred_at' => $event->occurred_at?->toIso8601String(),
            'lead_id' => (int) $lead->id,
            'client_name' => $this->clientName($lead),
            'stage' => $this->filled($lead->stage?->name),
            'agent' => $this->filled($lead->responsiblePerson?->name),
            'branch' => $this->branch($lead),
            'contact_outcome' => $outcome,
            'budget' => $this->budgetLabel($lead),
            'requirement_summary' => $this->requirementSummary($requirements),
            'deal_number' => $deal ? $this->filled($deal->deal_number) : null,
            'deal_value' => $deal ? $this->money($deal->deal_total_amount, $deal->currency) : null,
        ];
    }

    private function dealFor(OwnerPulseEvent $event, Lead $lead): ?Deal
    {
        if ($event->category !== 'converted') {
            return null;
        }

        if ($lead->relationLoaded('convertedToDeal') && $lead->convertedToDeal) {
            return $lead->convertedToDeal;
        }

        if ($event->deal_id) {
            return Deal::query()->select(['id', 'deal_number', 'deal_total_amount', 'currency', 'created_at'])->find($event->deal_id);
        }

        return null;
    }

    /**
     * @return array{items: list<array<string, mixed>>, has_more: bool}
     */
    private function commentPage(Lead $lead, ?int $beforeId): array
    {
        $query = $lead->comments()
            ->whereNull('parent_id')
            ->with('user:id,name')
            ->reorder()
            ->orderByDesc('id');

        if ($beforeId) {
            $query->where('id', '<', $beforeId);
        }

        $rows = $query->limit(4)->get();
        $hasMore = $rows->count() > 3;

        $items = $rows->take(3)->map(function (LeadComment $comment) {
            return [
                'id' => (int) $comment->id,
                'body' => (string) $comment->comment,
                'author' => $this->filled($comment->user?->name),
                'at' => $comment->created_at?->toIso8601String(),
            ];
        })->values()->all();

        return ['items' => $items, 'has_more' => $hasMore];
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function requirements(Lead $lead): array
    {
        $lines = [];
        $push = function (string $label, mixed $value) use (&$lines) {
            $text = trim((string) ($value ?? ''));
            if ($text === '') {
                return;
            }
            foreach ($lines as $line) {
                if ($line['label'] === $label && strcasecmp($line['value'], $text) === 0) {
                    return;
                }
            }
            $lines[] = ['label' => $label, 'value' => $text];
        };

        $push('Property type', $lead->propertyType?->name);
        $push('Location', $lead->area?->name);
        $push('Bedrooms', $lead->bedrooms);
        $push('Budget', $this->budgetLabel($lead));
        $push('Ready / Off-plan', $this->propertyStatus($lead->property_status));
        $push('Purpose', $this->human($lead->purpose_buying));
        $push('Lead type', $this->human($lead->lead_type));

        $extras = is_array($lead->extra_client_requirements) ? $lead->extra_client_requirements : [];
        foreach ($extras as $row) {
            if (! is_array($row) || ($row['_kind'] ?? '') === 'qualification_meta') {
                continue;
            }
            $push('Property type', $row['property_type_label'] ?? null);
            $push('Location', $row['area_label'] ?? null);
            $push('Bedrooms', $row['bedrooms'] ?? null);
            $push('Ready / Off-plan', $this->propertyStatus($row['property_status'] ?? null));
            $push('Purpose', $this->human($row['purpose_buying'] ?? null));
            $push('Payment plan', $row['payment_plan'] ?? $row['preferred_payment_plan'] ?? null);
        }

        return $lines;
    }

    /**
     * @param  list<array{label: string, value: string}>  $requirements
     */
    private function requirementSummary(array $requirements): ?string
    {
        $parts = [];
        foreach ($requirements as $line) {
            if ($line['label'] === 'Budget') {
                continue;
            }
            $parts[] = $line['value'];
            if (count($parts) === 3) {
                break;
            }
        }

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * @param  list<array{label: string, value: string}>  $requirements
     */
    private function requirementText(array $requirements): ?string
    {
        if ($requirements === []) {
            return null;
        }

        return implode("\n", array_map(
            fn (array $line) => $line['label'].': '.$line['value'],
            $requirements
        ));
    }

    private function clientName(Lead $lead): string
    {
        $name = trim((string) $lead->lead_name);
        if ($name !== '') {
            return $name;
        }

        $name = trim(trim((string) $lead->first_name).' '.trim((string) $lead->last_name));

        return $name !== '' ? $name : 'Lead #'.$lead->id;
    }

    private function branch(Lead $lead): ?string
    {
        return $this->filled($lead->branch) ?: $this->filled($lead->lead_branch_source);
    }

    private function budgetLabel(Lead $lead): ?string
    {
        $currency = $lead->currency ?: 'AED';
        $from = $this->money($lead->budget_from, $currency);
        $to = $this->money($lead->budget_to, $currency);
        if ($from && $to && $from !== $to) {
            return $from.' – '.$to;
        }

        return $to ?: $from ?: $this->money($lead->budget, $currency);
    }

    private function money(mixed $amount, ?string $currency): ?string
    {
        if ($amount === null || $amount === '' || ! is_numeric($amount) || (float) $amount <= 0) {
            return null;
        }

        $value = (float) $amount;
        $formatted = number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
        $code = trim((string) ($currency ?: 'AED'));

        return trim($code.' '.$formatted);
    }

    private function propertyStatus(mixed $value): ?string
    {
        $key = strtolower(trim((string) $value));
        if ($key === '') {
            return null;
        }

        return match ($key) {
            'ready' => 'Ready',
            'off_plan', 'off-plan', 'offplan' => 'Off-plan',
            default => $this->human($value),
        };
    }

    private function human(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));
        if ($text === '') {
            return null;
        }

        return ucwords(str_replace(['_', '-'], ' ', $text));
    }

    private function filled(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text !== '' ? $text : null;
    }
}

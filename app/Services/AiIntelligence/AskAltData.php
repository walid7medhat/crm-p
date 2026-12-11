<?php

namespace App\Services\AiIntelligence;

use App\Models\Lead;
use App\Models\LeadComment;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only lead data for Ask ALT tools: lists, counts and one lead's story.
 * Nothing here writes. Phones are masked before text leaves this class.
 */
class AskAltData
{
    /** @var array<string, bool> */
    private array $columns = [];

    /** Whose permissions every query follows. Without one, nothing is returned. */
    private ?User $viewer = null;

    public function forViewer(?User $viewer): static
    {
        $this->viewer = $viewer;

        return $this;
    }

    /**
     * Leads this viewer may see, the same as the CRM lead list.
     */
    public function visibleLeads(): Builder
    {
        $query = Lead::query()->withoutGlobalScope('branchView');
        if (! $this->viewer) {
            return $query->whereRaw('1 = 0');
        }
        $this->viewer->applyVisibleLeadsScope($query);

        return $query;
    }

    /**
     * @return list<int>|null null = may look up everyone
     */
    public function visiblePeopleIds(): ?array
    {
        return $this->viewer ? $this->viewer->visiblePeopleIds() : [];
    }

    /** How far this viewer sees, in words the model can repeat. */
    public function viewerScope(): string
    {
        if (! $this->viewer) {
            return 'nothing';
        }
        if ($this->viewer->seesAllLeads()) {
            return 'the whole company';
        }

        return count($this->viewer->visiblePeopleIds() ?? []) > 1
            ? 'only their own team or branch'
            : 'only their own leads and their own profile';
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: int, leads: list<array<string, mixed>>}
     */
    public function listLeads(array $filters, int $limit = 12): array
    {
        $query = $this->filtered($filters);
        $total = (clone $query)->count();
        $leads = $query->with(['stage:id,name', 'responsiblePerson:id,name'])
            ->orderByDesc('id')
            ->limit(max(1, min(20, $limit)))
            ->get()
            ->map(fn (Lead $lead) => $this->facts($lead))
            ->values()
            ->all();

        return ['total' => $total, 'leads' => $leads];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: int, group_by: string, groups: list<array{key: string, count: int}>}
     */
    public function countLeads(array $filters, string $groupBy): array
    {
        $query = $this->filtered($filters);
        $total = (clone $query)->count();
        $expressions = [
            'agent' => 'responsible_person_id',
            'stage' => 'stage_id',
            'source' => 'lead_source',
            'type' => 'lead_type',
            'day' => 'SUBSTR(created_at, 1, 10)',
            'month' => 'SUBSTR(created_at, 1, 7)',
        ];
        if (! isset($expressions[$groupBy])) {
            return ['total' => $total, 'group_by' => 'none', 'groups' => []];
        }

        $expression = $expressions[$groupBy];
        $dated = in_array($groupBy, ['day', 'month'], true);
        $rows = $query->toBase()
            ->reorder()
            ->selectRaw($expression.' as group_key, COUNT(*) as group_count')
            ->groupByRaw($expression)
            ->orderByRaw($dated ? 'group_key desc' : 'group_count desc')
            ->limit($dated ? 31 : 25)
            ->get();

        $labels = [];
        if ($groupBy === 'agent') {
            $labels = User::query()->whereIn('id', $rows->pluck('group_key')->filter()->all())->pluck('name', 'id')->all();
        } elseif ($groupBy === 'stage') {
            $labels = Stage::query()->whereIn('id', $rows->pluck('group_key')->filter()->all())->pluck('name', 'id')->all();
        }

        $groups = $rows->map(function ($row) use ($labels) {
            $key = $row->group_key;
            $label = $labels[$key] ?? (($key === null || $key === '') ? 'Not set' : (string) $key);

            return ['key' => (string) $label, 'count' => (int) $row->group_count];
        })->values()->all();
        if ($dated) {
            $groups = array_reverse($groups);
        }

        return ['total' => $total, 'group_by' => $groupBy, 'groups' => $groups];
    }

    /**
     * @return array<string, mixed>
     */
    public function leadStory(int $leadId): array
    {
        $lead = $this->visibleLeads()
            ->with(['stage:id,name', 'responsiblePerson:id,name'])
            ->find($leadId);
        if (! $lead) {
            return ['error' => 'No lead with that id that this user may see.'];
        }

        $comments = LeadComment::query()
            ->where('lead_id', $lead->id)
            ->with('user:id,name')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->reverse()
            ->map(fn (LeadComment $comment) => [
                'date' => $comment->created_at?->toDateString() ?? '',
                'by' => (string) ($comment->user->name ?? ''),
                'text' => mb_substr($this->mask((string) $comment->comment), 0, 300),
            ])
            ->values()
            ->all();

        $requirements = [];
        foreach (['interested_in', 'purpose_buying', 'more_information', 'address', 'nationality', 'company_name', 'priority'] as $column) {
            $value = trim((string) ($lead->{$column} ?? ''));
            if ($value !== '') {
                $requirements[$column] = mb_substr($this->mask($value), 0, 300);
            }
        }

        return $this->facts($lead) + [
            'requirements' => $requirements,
            'comments_oldest_first' => $comments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function facts(Lead $lead): array
    {
        return [
            'lead_id' => (int) $lead->id,
            'name' => (string) ($lead->lead_name ?: $lead->first_name ?: $lead->name ?: 'Lead'),
            'stage' => (string) ($lead->stage->name ?? ''),
            'source' => (string) ($lead->lead_source ?: ''),
            'type' => (string) ($lead->lead_type ?? ''),
            'budget' => $lead->budget ? (string) $lead->budget : '',
            'agent' => (string) ($lead->responsiblePerson->name ?? ''),
            'created' => $lead->created_at?->toDateString() ?? '',
            'last_activity' => $lead->bitrix24_last_activity_at?->toDateString() ?? '',
            'notes' => mb_substr($this->mask(trim(implode(' | ', array_filter([
                (string) $lead->comment,
                (string) $lead->interested_in,
                (string) $lead->purpose_buying,
            ])))), 0, 220),
        ];
    }

    /**
     * @param  Lead  $lead
     * @return array{id: int, name: string, stage: string, source: string, reason: string}
     */
    public function card(Lead $lead, string $reason): array
    {
        return [
            'id' => (int) $lead->id,
            'name' => (string) ($lead->lead_name ?: $lead->first_name ?: $lead->name ?: 'Lead'),
            'stage' => (string) ($lead->stage->name ?? ''),
            'source' => (string) ($lead->lead_source ?: ''),
            'reason' => mb_substr($reason, 0, 240),
        ];
    }

    public function mask(string $text): string
    {
        return preg_replace('/\+?\d[\d\s\-()]{6,}\d/', '[phone]', $text) ?? $text;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filtered(array $filters): Builder
    {
        $query = $this->visibleLeads();

        $agent = $filters['agent_id'] ?? null;
        if (is_numeric($agent) && (int) $agent > 0) {
            $query->where('responsible_person_id', (int) $agent);
        }

        $stage = trim((string) ($filters['stage'] ?? ''));
        if ($stage !== '') {
            $exact = Stage::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($stage)])->pluck('id')->all();
            $exact !== []
                ? $query->whereIn('stage_id', $exact)
                : $query->whereHas('stage', fn ($inner) => $inner->where('name', 'like', '%'.addcslashes($stage, '%_\\').'%'));
        }

        $type = (string) ($filters['lead_type'] ?? 'any');
        if (in_array($type, ['sale', 'rent'], true)) {
            $query->whereIn('lead_type', [$type, 'both']);
        }

        $source = trim((string) ($filters['source'] ?? ''));
        if ($source !== '') {
            $query->where('lead_source', 'like', '%'.addcslashes($source, '%_\\').'%');
        }

        if ($from = $this->date($filters['created_from'] ?? null)) {
            $query->where('created_at', '>=', $from->startOfDay());
        }
        if ($to = $this->date($filters['created_to'] ?? null)) {
            $query->where('created_at', '<=', $to->endOfDay());
        }

        $inactive = $filters['inactive_days'] ?? null;
        if (is_numeric($inactive) && (int) $inactive > 0) {
            $column = $this->hasColumn('bitrix24_last_activity_at') ? 'bitrix24_last_activity_at' : 'updated_at';
            $query->where($column, '<', now()->subDays((int) $inactive));
        }

        $text = trim((string) ($filters['text'] ?? ''));
        if ($text !== '') {
            $like = '%'.addcslashes($text, '%_\\').'%';
            $columns = array_values(array_filter(
                ['lead_name', 'first_name', 'last_name', 'comment', 'more_information', 'interested_in', 'purpose_buying', 'address', 'company_name'],
                fn (string $column) => $this->hasColumn($column),
            ));
            $query->where(function ($inner) use ($columns, $like) {
                foreach ($columns as $column) {
                    $inner->orWhere($column, 'like', $like);
                }
                $inner->orWhereHas('comments', fn ($comment) => $comment->where('comment', 'like', $like));
            });
        }

        return $query;
    }

    private function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function hasColumn(string $column): bool
    {
        return $this->columns[$column] ??= Schema::hasColumn('leads', $column);
    }
}

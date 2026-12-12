<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use App\Helpers\LeadHistoryHelper;
use App\Events\LeadUpdated;
use App\Models\KanbanSetting;
use App\Jobs\ProcessLeadAutoAssignmentJob;
use App\Jobs\ProcessLeadIntelligenceJob;
use App\Services\LeadKanbanHeatCache;
use App\Services\WebPush\DubaiNewLeadNotifier;
use App\Services\WebPush\LeadAssignmentTestNotifier;
use App\Services\Zapier\ZapierLeadWebhook;
use App\Models\LeadScoringSetting;
use App\Traits\AltCRMLeadTrait;
use App\Support\Brand\Concerns\BrandOwned;
use DB;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\Branch\BranchFiltered;
class Lead extends Model
{
    // 
    use HasFactory; use AltCRMLeadTrait; use SoftDeletes; use BrandOwned; use BranchFiltered;
    protected $guarded=[];

    /**
     * source_relation prefix for a Referral lead referred by an existing client:
     * "existing_client:<referrer lead id>" (or just "existing_client" when the id is unknown).
     */
    public const EXISTING_CLIENT_RELATION = 'existing_client';

    /** @var array<int, string|null> referrer lead id => its lead_source (per request) */
    protected static array $referrerSourceCache = [];

    public static function existingClientRelation(?int $referrerLeadId): string
    {
        return $referrerLeadId
            ? self::EXISTING_CLIENT_RELATION.':'.$referrerLeadId
            : self::EXISTING_CLIENT_RELATION;
    }

    public static function isExistingClientRelation(?string $relation): bool
    {
        $relation = (string) $relation;

        return $relation === self::EXISTING_CLIENT_RELATION
            || str_starts_with($relation, self::EXISTING_CLIENT_RELATION.':');
    }

    public static function referrerLeadIdFromRelation(?string $relation): ?int
    {
        if (! self::isExistingClientRelation($relation)) {
            return null;
        }
        $id = (int) substr((string) $relation, strlen(self::EXISTING_CLIENT_RELATION) + 1);

        return $id > 0 ? $id : null;
    }

    /** lead_source of the existing client who referred this lead (null when unknown). */
    public static function referrerLeadSource(?string $relation): ?string
    {
        $id = self::referrerLeadIdFromRelation($relation);
        if (! $id) {
            return null;
        }
        if (! array_key_exists($id, static::$referrerSourceCache)) {
            static::$referrerSourceCache[$id] = static::withoutGlobalScopes()
                ->whereKey($id)
                ->value('lead_source');
        }

        return static::$referrerSourceCache[$id];
    }

    public const INTELLIGENCE_FIELDS = [
        'score',
        'priority',
        'intent',
        'next_action',
        'last_scored_at',
        'score_breakdown',
    ];
      protected $casts = [
        'date_of_birth' => 'date',
        'available_to_everyone' => 'boolean',
        'last_stage_change_at' => 'datetime',
        'first_contacted_at' => 'datetime',
        'last_sla_escalation_at' => 'datetime',
        'assignment_hold' => 'boolean',
        'revert'=>'datetime',
        'converted_at'=>'datetime',
        'last_scored_at' => 'datetime',
        // Serialised as ISO UTC like updated_at/created_at — as a bare "Y-m-d H:i:s" string the
        // board mixed formats when sorting cards by activity (Safari can't even parse it).
        'bitrix24_last_activity_at' => 'datetime',
        'score_breakdown' => 'array',
        'extra_client_requirements' => 'array',
         'whatsapp_qualification' => 'array', 
           'notification_times_sent' => 'array', 
         'archived_at' => 'datetime',
        'no_answer_count' => 'integer',
        'lead_pool_visits' => 'integer',
        'is_broker' => 'boolean',
        'broker_override' => 'boolean',

    ];
    /** أعمدة تغييرها لا يُعتبر "تفاعل" من اليوزر */
protected const NON_ENGAGEMENT_FIELDS = [
    'last_engagement_at',
    'notification_times_sent',
    'notified_revert',
    'revert',
    'updated_at',
    'stage_id',
    'last_stage_change_at',
    'score',
    'priority',
    'intent',
    'next_action',
    'last_scored_at',
    'score_breakdown',
    'bitrix24_last_activity_at',
    'bitrix24_data',
    'field_mappings_data',
    'raw_meta_data',
    'is_broker',
    'broker_override',
    'broker_match',
];
    /**
     * Leads received from outside (website form, Meta / Facebook, Property Finder): when
     * the incoming responsible person is #25 (Abu Dhabi branch user), give it to #1690
     * instead. Falls back to the original id if #1690 doesn't exist, so a lead is never
     * saved with an owner that isn't there.
     */
    public const EXTERNAL_RESPONSIBLE_REMAP = [25 => 1690];

    /** Lead Pool entries allowed: 5. Entering the pool for the 6th time archives the lead. */
    public const POOL_VISITS_ARCHIVE_AT = 6;

    /**
     * The lead just entered the Lead Pool: count it (lead_pool_visits, atomic, no events) and,
     * on the 6th entry, archive it right after the current save commits (ArchiveRepeatPoolLeadJob).
     */
    public function recordPoolEntry(): int
    {
        DB::table('leads')->where('id', $this->id)->increment('lead_pool_visits');
        $visits = (int) DB::table('leads')->where('id', $this->id)->value('lead_pool_visits');

        $this->lead_pool_visits = $visits;
        $this->syncOriginalAttribute('lead_pool_visits');

        if ($visits >= self::POOL_VISITS_ARCHIVE_AT) {
            \App\Jobs\ArchiveRepeatPoolLeadJob::dispatch((int) $this->id)->afterCommit();
        }

        return $visits;
    }

    /** Branch source for API output — each word capitalised ("abu dhabi" → "Abu Dhabi"). */
    public static function branchLabel($branch): ?string
    {
        $branch = trim((string) $branch);

        return $branch === '' ? null : ucwords($branch);
    }

    public static function externalResponsibleId($responsibleId): int
    {
        $id = (int) ($responsibleId ?: 1);
        $mapped = self::EXTERNAL_RESPONSIBLE_REMAP[$id] ?? null;
        if ($mapped && User::whereKey($mapped)->exists()) {
            return $mapped;
        }

        return $id;
    }

    /**
     * Save every lead date in UAE time (the app timezone, Asia/Dubai).
     *
     * Eloquent writes a Carbon / DateTime using ITS OWN clock time, no conversion — so a
     * UTC value (e.g. Meta's created_time "21:30+00:00") was stored as 21:30 and read back
     * as UAE time: 4 hours early, and leads from 00:00–04:00 UAE landed on the previous
     * day. Convert to the app timezone first. Plain strings are left as they are (they
     * are already app-timezone wall-clock times).
     */
    public function fromDateTime($value)
    {
        if ($value instanceof \DateTimeInterface) {
            $value = Carbon::instance($value)->setTimezone(config('app.timezone'));
        }

        return parent::fromDateTime($value);
    }

    protected static function booted()
    {
            // Lead Pool "Broker" flag: checked once on save, read from an indexed column.
            static::saving(function ($lead) {
                app(\App\Services\Leads\BrokerDetector::class)->applyToModel($lead);
            });

            static::creating(function ($lead) {
                if ($lead->responsible_person_id && !$lead->initial_responsible_person_id) {
                    $lead->initial_responsible_person_id = $lead->responsible_person_id;
                }
                $lead->bitrix24_last_activity_at ??= $lead->created_at ?? now();
            });
            static::created(function ($lead) {
                $settings = LeadScoringSetting::resolved();
                $automation = $settings['automation_flags'] ?? [];
                if (($automation['on_create'] ?? true) === true) {
                    ProcessLeadIntelligenceJob::dispatch($lead->id);
                }

                ProcessLeadAutoAssignmentJob::dispatch($lead->id)->afterCommit();
                app(LeadAssignmentTestNotifier::class)->notifyIfChanged(
                    null,
                    $lead->responsible_person_id,
                    (int) $lead->id
                );
                app(DubaiNewLeadNotifier::class)->notifyIfEligible($lead);
                ZapierLeadWebhook::queueIfEligible($lead);
                LeadKanbanHeatCache::bump();
                // Created straight into the Lead Pool = pool entry #1.
                if ((int) $lead->stage_id === \App\Services\Leads\BrokerDetector::POOL_STAGE_ID) {
                    $lead->recordPoolEntry();
                }
            //       if ($lead->shouldSyncToAltCRM()) {
            //     $lead->sendToAltCRM();
            // }
            });
            static::updated(function ($lead) {
                $intelligenceOnlyKeys = array_merge(self::INTELLIGENCE_FIELDS, ['updated_at']);

                $changedKeys = array_keys($lead->getChanges());
                $nonIntelligenceChanges = array_diff($changedKeys, $intelligenceOnlyKeys);

                $settings = LeadScoringSetting::resolved();
                $automation = $settings['automation_flags'] ?? [];
                if (!empty($nonIntelligenceChanges) && (($automation['on_update'] ?? true) === true)) {
                    ProcessLeadIntelligenceJob::dispatch($lead->id);
                }
                $touched = array_diff(array_keys($lead->getChanges()), self::NON_ENGAGEMENT_FIELDS);

                if (!empty($touched)) {
                    // كتابة مباشرة على الـ DB — بعيد تماماً عن دورة الحفظ الحالية
                    static::withoutEvents(function () use ($lead) {
                        DB::table('leads')
                            ->where('id', $lead->id)
                            ->update([
                                'last_engagement_at'      => now(),
                                'notification_times_sent' => json_encode([]),
                                'notified_revert'         => 0,
                            ]);
                    });

                    $lead->setAttribute('last_engagement_at', now());
                }

                if ($lead->wasChanged('responsible_person_id')) {
                    app(LeadAssignmentTestNotifier::class)->notifyIfChanged(
                        $lead->getOriginal('responsible_person_id'),
                        $lead->responsible_person_id,
                        (int) $lead->id
                    );
                }

                if ($lead->wasChanged(['stage_id', 'branch', 'lead_branch_source', 'responsible_person_id'])) {
                    app(DubaiNewLeadNotifier::class)->notifyIfEligible($lead, onlyIfNewlyEligible: true);
                }

                if ($lead->wasChanged('stage_id')) {
                    ZapierLeadWebhook::queueIfEligible($lead);

                    // Moved into the Lead Pool (change-stage, edits): count it; 6th entry → archive.
                    $poolStageId = \App\Services\Leads\BrokerDetector::POOL_STAGE_ID;
                    if ((int) $lead->stage_id === $poolStageId && (int) $lead->getOriginal('stage_id') !== $poolStageId) {
                        $lead->recordPoolEntry();
                    }
                }

                if ($lead->wasChanged(['status_lead', 'stage_id', 'interaction_result', 'responsible_person_id', 'revert'])) {
                    LeadKanbanHeatCache::bump();
                }

            });
            static::deleted(function () {
                LeadKanbanHeatCache::bump();
            });
            static::restored(function () {
                LeadKanbanHeatCache::bump();
            });
            static::updating(function ($lead) {
                    if (! $lead->isDirty('interaction_result')) {
                        return;
                    }

                    if ($lead->interaction_result === 'no_answer') {
                        $lead->no_answer_count = (int) $lead->getOriginal('no_answer_count') + 1;
                    } elseif ($lead->interaction_result === 'answered') {
                        $lead->no_answer_count = 0;
                    }
                });
        // static::updating(function ($lead) {
        //     if (
        //         $lead->isDirty('responsible_person_id') &&
        //         !$lead->initial_responsible_person_id
        //     ) {
        //         $lead->initial_responsible_person_id = $lead->getOriginal('responsible_person_id');
        //     }
        // });
        static::addGlobalScope('notMerged', function ($q) {
            $q->whereNull($q->getModel()->getTable().'.merged_into_lead_id');
        });
    }
        /**
         * Leads automatic assignment may hand to an agent: never Lead Pool "Broker" leads
         * (leads.is_broker). They stay where they are for an admin to handle by hand.
         */
        public function scopeNotBroker($query)
        {
            if (\App\Services\Leads\BrokerDetector::enabled()) {
                $query->where($query->getModel()->getTable().'.is_broker', false);
            }

            return $query;
        }

        /**
         * Leads board columns: broker leads in Lost / Unqualified are not shown in their stage —
         * they are listed in the Lead Pool "Broker" tab instead (they keep their stage).
         */
        public function scopeHideParkedBrokers($query)
        {
            if (\App\Services\Leads\BrokerDetector::enabled()) {
                $table = $query->getModel()->getTable();
                $parked = \App\Services\Leads\BrokerDetector::parkedStageIds();
                $query->where(fn ($q) => $q->whereNotIn("{$table}.stage_id", $parked)
                    ->orWhere("{$table}.is_broker", false));
            }

            return $query;
        }

        /**
         * True when automatic assignment of a New Lead must skip this lead (it is a broker).
         * Only checked for New Lead: brokers in Assigned etc. carry the label only, so the
         * SLA / stuck reassignment still runs for them.
         */
        public function skipsAutoAssignment(): bool
        {
            return \App\Services\Leads\BrokerDetector::enabled() && (bool) $this->is_broker;
        }

        public function scopeSelectedLeadType($query, string $type)
        {
            if (! in_array($type, ['rent', 'sale'], true)) {
                return $query;
            }

            // Option A (no migration): JSON_SEARCH version from my last message
            $x       = 'leads.extra_client_requirements';
            $meta    = "JSON_UNQUOTE(JSON_SEARCH($x,'one','qualification_meta',NULL,'\$[*]._kind'))";
            $source  = "JSON_UNQUOTE(JSON_EXTRACT($x, REPLACE($meta,'._kind','.source')))";
            $idPath  = "JSON_UNQUOTE(JSON_SEARCH($x,'one',$source,NULL,'\$[*].id'))";
            $extra   = "JSON_UNQUOTE(JSON_EXTRACT($x, REPLACE($idPath,'.id','.lead_type')))";

            return $query->whereRaw(
                "(CASE WHEN $source IS NULL OR $source = 'primary'
                    THEN NULLIF(leads.lead_type,'')
                    ELSE $extra END) IN (?, 'both')",
                [$type]
            );

            // Option B (if you add the stored column instead), replace everything above with:
            // return $query->whereIn('leads.selected_lead_type', [$type, 'both']);
        }
        public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
          public function last_activity_user()
    {
        return $this->belongsTo(User::class, 'bitrix24_last_activity_by_id');
    }
    

    public function histories()
    {
        if (auth()->check() && auth()->user()->hasAnyRole(['admin', 'super_admin', 'branch_admin'])) {
            return $this->hasMany(LeadHistory::class)->withTrashed()->latest();
        }
        return $this->hasMany(LeadHistory::class)->latest();
    }
    public function createdHistory()
    {
        return $this->hasOne(LeadHistory::class)
            ->where('changes->action', 'created')
            ->oldest(); 
    }

      public function integration()
    {
        return $this->belongsTo(Integration::class, 'integration_id');
    }
  

    public function stage()
    {
        return $this->belongsTo(Stage::class);
    }

    public function responsiblePerson()
    {
        return $this->belongsTo(User::class, 'responsible_person_id');
    }
    public function initialResponsiblePerson()
{
    return $this->belongsTo(User::class, 'initial_responsible_person_id');
}


 
    public function participants()
    {
        return $this->hasMany(LeadParticipant::class);
    }

     public function observers()
    {
        return $this->hasMany(LeadObserver::class);
    }

    public function observingUsers()
    {
        return $this->belongsToMany(User::class, 'lead_observers')
                    ->withTimestamps();
    }
 public function comments()
{
    return $this->visibleEngagement(LeadComment::class);
}

public function activities()
{
    return $this->visibleEngagement(LeadActivity::class);
}

protected static array $subordinateIdsCache = [];

/** id اليوزر + كل اللي تحته في الـ parent_id chain */
public static function subordinateIds(User $user): array
{
    if (isset(static::$subordinateIdsCache[$user->id])) {
        return static::$subordinateIdsCache[$user->id];
    }

    $ids = [$user->id];
    $frontier = [$user->id];

    while (! empty($frontier)) {
        $frontier = User::whereIn('parent_id', $frontier)
            ->pluck('id')
            ->diff($ids)
            ->values()
            ->all();
        $ids = array_merge($ids, $frontier);
    }

    return static::$subordinateIdsCache[$user->id] = $ids;
}

/** هل اليوزر ده مانجر للمسؤول الحالي (ومش هو المسؤول نفسه)؟ */
public function isManagedBy(User $user): bool
{
    return $this->responsible_person_id
        && (int) $this->responsible_person_id !== (int) $user->id
        && in_array((int) $this->responsible_person_id, static::subordinateIds($user), true);
}

public function visibleEngagement(string $model, string $ownerColumn = 'user_id')
{
    $relation = $this->hasMany($model);
    $user     = auth()->user();

    if (!$user) {
        return $relation->whereRaw('1 = 0');
    }

    if ($user->hasAnyRole(['admin', 'super_admin'])) {
        return $relation->withTrashed()->latest();
    }

    // branch_admin / show-branch-leads have no useful subordinates of their own, so
    // static::subordinateIds() below would return just themselves — use the same
    // whole-branch scope as everywhere else (still branch-scoped, not company-wide).
    $allowed = $user->seesBranchLeads()
        ? array_values(array_unique(array_map('intval', $user->leadScopeUserIds())))
        : array_values(array_unique(array_map(
            'intval',
            static::subordinateIds($user)
        )));

    if (empty($allowed)) {
        return $relation->whereRaw('1 = 0');
    }

    $table = $relation->getRelated()->getTable();       // lead_comments / lead_activities
    $ids   = implode(',', $allowed);

    // Single-lead relation: constant-fold lead_id + current owner so MySQL can use
    // lead_histories (lead_id, created_at) without a per-row leads lookup.
    // Semantics unchanged vs the prior correlated form:
    //  - old_person_id of the first "assigned" history after the engagement row
    //  - else current responsible_person_id
    // Raw history SQL intentionally omits deleted_at (same as before SoftDeletes existed on the subquery).
    $leadId = (int) $this->id;
    $currentOwner = (int) ($this->responsible_person_id ?? 0);

    $ownerAtCommentTime = sprintf(
        "coalesce(
            nullif(
                (
                    select json_unquote(json_extract(h.changes, '$.old_person_id'))
                      from lead_histories h
                     where h.lead_id = %d
                       and json_unquote(json_extract(h.changes, '$.action')) = 'assigned'
                       and h.created_at > %s.created_at
                     order by h.created_at asc, h.id asc
                     limit 1
                ),
                'null'
            ),
            %d
        )",
        $leadId,
        $table,
        $currentOwner
    );

    return $relation
        ->where(function ($q) use ($table, $allowed, $ownerColumn, $ownerAtCommentTime, $ids) {
            // 1) اللي كتبه هو أو حد من تحته — يفضل معاه حتى لو الليد اتاخد منه
            $q->whereIn("{$table}.{$ownerColumn}", $allowed);

            // 2) أي حد كتبه (أدمن / بارنت) والليد كان في إيده وقتها
            $q->orWhereRaw("{$ownerAtCommentTime} in ({$ids})");
        })
        ->latest();
}


    public function commentsWithTrashed()
{
    return $this->hasMany(LeadComment::class)->withTrashed();
}

public function activitiesWithTrashed()
{
    return $this->hasMany(LeadActivity::class)->withTrashed();
}

    public function pendingActivities()
    {
        return $this->hasMany(LeadActivity::class)->pending();
    }
  // Auto revert logic
    public function shouldRevertToStageOne(): bool
    {
        if ($this->stage && $this->stage->order == 2 && $this->last_stage_change_at) {
           $revertHours = KanbanSetting::getRevertHours();
        
            $revertTime = Carbon::now()->subHours($revertHours);
            return $this->last_stage_change_at->lessThanOrEqualTo($revertTime);
        }

        return false;
    }

         public function revertToStageOne(): void
        {
            $stageOne = Stage::where('order', 1)->first();
            $response = $this->initial_responsible_person_id;
            $responseName = $this->initialResponsiblePerson?->name;
        
            $oldPerson = $this->responsiblePerson;
            $oldStage  = $this->stage;
        
            if (!$response) {
                $response = $this->responsiblePerson?->admin_parent?->id;
                $responseName=$this->responsiblePerson?->admin_parent?->name;
            }
        
            if ($stageOne) {
        
                $this->updateQuietly([
                    'stage_id' => $stageOne->id,
                    'last_stage_change_at' => now(),
                    // 'responsible_person_id' => $response,
                    'revert'=>now(),
                ]);
        
                $this->refresh();
        
                LeadHistoryHelper::log(
                    $this->id,
                    [
                        'action' => 'revert',
                        'old_person_id' => $oldPerson?->id,
                        'old_person' => $oldPerson?->name,
                        // 'new_person' => $responseName,
                        'old_stage'  => $oldStage?->name,
                        'new_stage'  => $this->stage?->name
                    ]
                );
        
                $changes = [
                    'old_stage'  => $oldStage?->name,
                    'new_stage'  => $this->stage?->name,
                    'old_person_id' => $oldPerson?->id,
                    // 'new_person' =>$responseName,
                ];
        
                broadcast(new LeadUpdated($this, 'revert', null, $changes));
            }
        }


    public function scopeNeedsRevert($query)
    {
          $revertHours = KanbanSetting::getRevertHours();
        
        return $query->whereHas('stage', function($q) {
            $q->where('order', 2);
        })->where('last_stage_change_at', '<=', Carbon::now()->subHours($revertHours));
    }
     
    /**
     * Phone with formatting stripped — must match the work_phone_digits generated column
     * (see migration add_work_phone_digits_to_leads_table): +, spaces, -, (, ), ., /.
     */
    public static function phoneDigits(?string $phone): string
    {
        // mb_substr(…, 64) mirrors the column's LEFT(…, 64) cap.
        return mb_substr(str_replace(['+', ' ', '-', '(', ')', '.', '/'], '', (string) $phone), 0, 64);
    }

    /**
     * "Blacklisted" card label: true when another (non-merged) lead with the same phone digits or
     * email has status_lead = blacklist. Converted leads never get the label. All branches.
     *
     * @param  iterable<int, Lead>  $leads
     * @return array<int, bool> keyed by lead id
     */
    public static function blacklistDuplicateFlags(iterable $leads): array
    {
        $keys = [];
        $selfBlacklisted = [];
        foreach ($leads as $lead) {
            $keys[(int) $lead->id] = [
                'digits' => static::phoneDigits($lead->work_phone),
                'email' => static::normalizeEmail($lead->email),
            ];
            if ($lead->status_lead === 'blacklist') {
                $selfBlacklisted[(int) $lead->id] = true;
            }
        }
        if ($keys === []) {
            return [];
        }

        $digitsList = array_values(array_unique(array_filter(array_column($keys, 'digits'))));
        $emailList = array_values(array_unique(array_filter(array_column($keys, 'email'))));
        if ($digitsList === [] && $emailList === []) {
            return array_map(fn ($id) => isset($selfBlacklisted[$id]), array_combine(array_keys($keys), array_keys($keys)));
        }

        $blacklistByDigits = [];
        $blacklistByEmail = [];
        $rows = static::query()
            ->where('status_lead', 'blacklist')
            ->where(function ($q) use ($digitsList, $emailList) {
                if ($digitsList !== []) {
                    $q->orWhereIn('work_phone_digits', $digitsList);
                }
                if ($emailList !== []) {
                    $q->orWhereIn('email', $emailList);
                }
            })
            ->get(['id', 'work_phone_digits', 'email']);
        foreach ($rows as $row) {
            if ((string) $row->work_phone_digits !== '') {
                $blacklistByDigits[(string) $row->work_phone_digits][] = (int) $row->id;
            }
            if (($email = static::normalizeEmail($row->email)) !== '') {
                $blacklistByEmail[$email][] = (int) $row->id;
            }
        }

        $converted = static::withoutGlobalScopes()
            ->whereIn('id', array_keys($keys))
            ->where(fn ($q) => static::whereConverted($q))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $flags = [];
        foreach ($keys as $id => $key) {
            $others = array_merge(
                $key['digits'] !== '' ? ($blacklistByDigits[$key['digits']] ?? []) : [],
                $key['email'] !== '' ? ($blacklistByEmail[$key['email']] ?? []) : []
            );
            // The blacklisted lead itself is labelled too (its status is the reason).
            $flags[$id] = isset($selfBlacklisted[$id]) || (! isset($converted[$id])
                && array_filter($others, fn ($otherId) => $otherId !== $id) !== []);
        }

        return $flags;
    }

    /**
     * Email key for duplicate matching: trimmed + lowercased; '' when missing, not an email,
     * or listed in lead_merge.ignored_duplicate_emails (shared placeholders).
     */
    public static function normalizeEmail(?string $email): string
    {
        $email = mb_strtolower(trim((string) $email));
        if ($email === '' || ! str_contains($email, '@')) {
            return '';
        }

        $ignored = array_map(
            static fn ($value) => mb_strtolower(trim((string) $value)),
            (array) config('lead_merge.ignored_duplicate_emails', [])
        );

        return in_array($email, $ignored, true) ? '' : $email;
    }

    /**
     * Ids of leads with the same primary phone digits OR the same email.
     * Two single-index lookups merged in PHP; one OR query would scan the table.
     *
     * @return int[]
     */
    public static function matchingContactIds(string $digits, string $email, ?int $limit = null): array
    {
        $ids = collect();
        if ($digits !== '') {
            $ids = $ids->merge(static::query()->where('work_phone_digits', $digits)
                ->when($limit, fn ($q) => $q->orderBy('id')->limit($limit))->pluck('id'));
        }
        if ($email !== '') {
            // Column collation is case-insensitive, so this also matches mixed-case stored emails.
            $ids = $ids->merge(static::query()->where('email', $email)
                ->when($limit, fn ($q) => $q->orderBy('id')->limit($limit))->pluck('id'));
        }

        $ids = $ids->map(fn ($id) => (int) $id)->unique()->sort()->values();

        return ($limit ? $ids->take($limit) : $ids)->all();
    }

    /**
     * leadId => ids of other leads sharing its phone or email, for a whole page in two queries.
     *
     * @param  iterable<int, Lead>  $leads
     * @return array<int, int[]>
     */
    public static function duplicateIdsMap($leads, int $limit = 200, ?bool $crossBranch = null): array
    {
        $crossBranch ??= static::seesCrossBranchDuplicates();
        $leads = collect($leads);
        $digitsList = $leads->map(fn ($l) => static::phoneDigits($l->work_phone))->filter()->unique()->values()->all();
        $emailList = $leads->map(fn ($l) => static::normalizeEmail($l->email))->filter()->unique()->values()->all();

        $byDigits = [];
        if ($digitsList !== []) {
            foreach (static::query()->whereIn('work_phone_digits', $digitsList)->get(['id', 'work_phone_digits']) as $row) {
                $byDigits[(string) $row->work_phone_digits][] = (int) $row->id;
            }
        }

        $byEmail = [];
        if ($emailList !== []) {
            foreach (static::query()->whereIn('email', $emailList)->get(['id', 'email']) as $row) {
                $key = static::normalizeEmail($row->email);
                if ($key !== '') {
                    $byEmail[$key][] = (int) $row->id;
                }
            }
        }

        $map = [];
        foreach ($leads as $lead) {
            $id = (int) $lead->id;
            $digits = static::phoneDigits($lead->work_phone);
            $email = static::normalizeEmail($lead->email);

            $ids = array_merge(
                $digits !== '' ? ($byDigits[$digits] ?? []) : [],
                $email !== '' ? ($byEmail[$email] ?? []) : []
            );
            $ids = array_values(array_diff(array_unique($ids), [$id]));
            if ($ids !== []) {
                $map[$id] = $ids;
            }
        }

        if (! $crossBranch && $map !== []) {
            $keys = static::branchKeysForIds(array_merge(array_keys($map), ...array_values($map)));
            foreach ($map as $id => $ids) {
                $own = $keys[$id] ?? '';
                $ids = array_values(array_filter($ids, fn ($other) => ($keys[$other] ?? '') === $own));
                if ($ids === []) {
                    unset($map[$id]);
                } else {
                    $map[$id] = $ids;
                }
            }
        }

        return array_map(fn ($ids) => array_slice($ids, 0, $limit), $map);
    }

    /**
     * Leads that have at least one other unmerged lead with the same phone digits or email
     * (any branch). Uses grouped key sets + WHERE IN (index-friendly) instead of
     * correlated EXISTS, which was multi-second on large boards for the Duplicates toggle.
     */
    public function scopeHasDuplicates($query)
    {
        $table = $query->getModel()->getTable();
        $ignored = array_values(array_filter(array_map(
            static fn ($value) => mb_strtolower(trim((string) $value)),
            (array) config('lead_merge.ignored_duplicate_emails', [])
        )));

        $duplicatePhoneDigits = DB::table($table)
            ->select('work_phone_digits')
            ->whereNotNull('work_phone_digits')
            ->where('work_phone_digits', '!=', '')
            ->whereNull('merged_into_lead_id')
            ->whereNull('deleted_at')
            ->groupBy('work_phone_digits')
            ->havingRaw('COUNT(*) > 1');

        $duplicateEmails = DB::table($table)
            ->select('email')
            ->whereNotNull('email')
            ->where('email', 'like', '%@%')
            ->when($ignored !== [], fn ($q) => $q->whereNotIn('email', $ignored))
            ->whereNull('merged_into_lead_id')
            ->whereNull('deleted_at')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1');

        return $query->where(function ($w) use ($table, $duplicatePhoneDigits, $duplicateEmails) {
            $w->whereIn("{$table}.work_phone_digits", $duplicatePhoneDigits)
                ->orWhereIn("{$table}.email", $duplicateEmails);
        });
    }

    /**
     * "Converted" for the Blacklisted label: has a deal, converted_at / status converted, or sits in
     * a Converted lead stage (some leads are there without a deal). Same stage rule as the dashboard.
     */
    protected static function whereConverted($query)
    {
        $convertedStageIds = static::convertedStageIds();

        return $query->whereNotNull('converted_to_deal_id')
            ->orWhereNotNull('converted_at')
            ->orWhere('status_lead', 'converted')
            ->when($convertedStageIds !== [], fn ($q) => $q->orWhereIn('stage_id', $convertedStageIds));
    }

    /** Leads sitting in a Converted lead stage only — the accountant role's lead scope. */
    public function scopeInConvertedStage($query)
    {
        $stageIds = static::convertedStageIds();

        return $stageIds === []
            ? $query->whereRaw('1 = 0')
            : $query->whereIn('stage_id', $stageIds);
    }

    /** Instance version of scopeInConvertedStage(). */
    public function isInConvertedStage(): bool
    {
        return in_array((int) $this->stage_id, static::convertedStageIds(), true);
    }

    /** Lead stages named "…Converted…" (dashboard rule), once per request. @return int[] */
    public static function convertedStageIds(): array
    {
        return once(fn () => Stage::query()
            ->where('stage_type', 'lead')
            ->whereRaw('LOWER(name) LIKE ?', ['%converted%'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all());
    }

    /**
     * Leads that get the "Blacklisted" label (same rule as blacklistDuplicateFlags): the lead is
     * blacklisted itself, or another unmerged lead with the same phone digits or email is
     * (converted leads excluded there). Any branch.
     *
     * Phone / email are matched against the blacklisted leads' phones / emails, read once,
     * instead of a correlated EXISTS per row (phone OR email, email not indexed), which was
     * too slow for the full Lead Pool tab counts. Same result: a lead matching only itself is
     * blacklisted itself, which the first branch already covers.
     */
    public function scopeHasBlacklistDuplicate($query)
    {
        $table = $query->getModel()->getTable();
        $ignored = array_values(array_filter(array_map(
            static fn ($value) => mb_strtolower(trim((string) $value)),
            (array) config('lead_merge.ignored_duplicate_emails', [])
        )));

        // NOT converted, written out (a plain NOT(...) would drop NULL status_lead / stage_id rows).
        $convertedStageIds = static::convertedStageIds();

        // Blacklisted phones / emails, read once (blacklisted leads are few; status_lead is indexed).
        $blacklisted = fn () => \Illuminate\Support\Facades\DB::table('leads')
            ->where('status_lead', 'blacklist')
            ->whereNull('merged_into_lead_id')
            ->whereNull('deleted_at');
        $phoneQuery = $blacklisted()->whereNotNull('work_phone_digits')->where('work_phone_digits', '!=', '')
            ->distinct()->select('work_phone_digits');
        $emailQuery = $blacklisted()->where('email', 'like', '%@%')
            ->when($ignored !== [], fn ($q) => $q->whereNotIn('email', $ignored))
            ->distinct()->select('email');
        // Literal lists (fast lookups); above 5,000 values use the subqueries (bind-limit safe).
        $phones = (clone $phoneQuery)->limit(5001)->pluck('work_phone_digits')->all();
        $emails = (clone $emailQuery)->limit(5001)->pluck('email')->all();
        if (count($phones) > 5000) {
            $phones = $phoneQuery;
        }
        if (count($emails) > 5000) {
            $emails = $emailQuery;
        }

        // Not converted, and a blacklisted lead shares the phone digits or email.
        // whereNotNull on both sides keeps every branch TRUE/FALSE (never NULL) for whereNot().
        $duplicateOfBlacklisted = fn ($dup) => $dup
            ->whereNull("{$table}.converted_to_deal_id")
            ->whereNull("{$table}.converted_at")
            ->where(fn ($q) => $q->whereNull("{$table}.status_lead")->orWhere("{$table}.status_lead", '!=', 'converted'))
            ->when($convertedStageIds !== [], fn ($q) => $q->where(fn ($s) => $s
                ->whereNull("{$table}.stage_id")
                ->orWhereNotIn("{$table}.stage_id", $convertedStageIds)))
            ->where(function ($m) use ($table, $phones, $emails) {
                $m->where(fn ($p) => $p
                    ->whereNotNull("{$table}.work_phone_digits")
                    ->whereIn("{$table}.work_phone_digits", $phones))
                ->orWhere(fn ($e) => $e
                    ->whereNotNull("{$table}.email")
                    ->whereIn("{$table}.email", $emails));
            });

        // whereNotNull keeps it NULL-safe, so whereNot(hasBlacklistDuplicate) (Lead Pool "Pool"
        // tab) still returns leads whose status_lead is NULL.
        return $query->where(fn ($q) => $q
            ->where(fn ($s) => $s->whereNotNull("{$table}.status_lead")->where("{$table}.status_lead", 'blacklist'))
            ->orWhere($duplicateOfBlacklisted));
    }

    /**
     * Super admin and the users in lead_merge.cross_branch_duplicate_user_ids see duplicates
     * in other branches; everyone else (and broadcasts / console, no user) only their branch.
     */
    public static function seesCrossBranchDuplicates($user = null): bool
    {
        $user ??= auth()->user();
        if (! $user) {
            return false;
        }

        $allowed = array_map('intval', (array) config('lead_merge.cross_branch_duplicate_user_ids', []));

        return in_array((int) $user->id, $allowed, true) || $user->hasRole('super_admin');
    }

    /**
     * id => branchKey() for many leads in one query (owners' branch, else lead_branch_source).
     *
     * @param  int[]  $ids
     * @return array<int, string>
     */
    public static function branchKeysForIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }

        return static::withoutGlobalScope('notMerged')
            ->with(['responsiblePerson', 'addedBy'])
            ->whereIn('id', $ids)
            ->get(['id', 'responsible_person_id', 'added_by', 'lead_branch_source'])
            ->mapWithKeys(fn (Lead $lead) => [(int) $lead->id => $lead->branchKey()])
            ->all();
    }

    /**
     * Which contact details this lead shares with $other.
     *
     * @return string[] subset of ['phone', 'email']
     */
    public function matchReasonsWith(Lead $other): array
    {
        $reasons = [];

        $digits = static::phoneDigits($this->work_phone);
        if ($digits !== '' && $digits === static::phoneDigits($other->work_phone)) {
            $reasons[] = 'phone';
        }

        $email = static::normalizeEmail($this->email);
        if ($email !== '' && $email === static::normalizeEmail($other->email)) {
            $reasons[] = 'email';
        }

        return $reasons;
    }

    /** True when both leads share the primary phone digits or the email. */
    public function sharesContactWith(Lead $other): bool
    {
        return $this->matchReasonsWith($other) !== [];
    }

    /** Duplicates = other leads with the same phone (ignoring formatting) or the same email. */
    public function getDuplicateLeadsAttribute()
    {
        return $this->duplicateLeadsFor();
    }

    /** Duplicates visible to the current viewer; $crossBranch=false forces same-branch only (broadcasts). */
    public function duplicateLeadsFor(?bool $crossBranch = null)
    {
        $crossBranch ??= static::seesCrossBranchDuplicates();
        $ids = array_values(array_diff(
            static::matchingContactIds(static::phoneDigits($this->work_phone), static::normalizeEmail($this->email)),
            [(int) $this->id]
        ));

        if ($ids !== [] && ! $crossBranch) {
            $keys = static::branchKeysForIds(array_merge($ids, [(int) $this->id]));
            $own = $keys[(int) $this->id] ?? '';
            $ids = array_values(array_filter($ids, fn ($id) => ($keys[$id] ?? '') === $own));
        }

        return $ids === [] ? new \Illuminate\Database\Eloquent\Collection() : Lead::query()->whereIn('id', $ids)->orderBy('id')->get();
    }

        public function convertedToDeal()
        {
            return $this->belongsTo(Deal::class, 'converted_to_deal_id');
        }
        
        public function isConverted()
        {
            return !is_null($this->converted_to_deal_id);
        }
        
        public function getDealAttribute()
        {
            return $this->convertedToDeal;
        }
    public function assignmentLogs()
    {
        return $this->hasMany(LeadAssignmentLog::class);
    }

    public function getComputedAssignmentScoreAttribute(): float
    {
        if ($this->score !== null) {
            return (float) min(100, max(0, (int) $this->score));
        }

        $budget = (float) ($this->budget ?? 0);
        $budgetPart = $budget > 0 ? min(45, log(1 + ($budget / 50000)) * 12) : 0.0;
        $sourcePart = $this->lead_source ? 22.0 : 0.0;
        $priority = strtolower((string) ($this->priority ?? ''));
        $priorityPart = match (true) {
            str_contains($priority, 'hot') => 28.0,
            str_contains($priority, 'warm') => 16.0,
            $priority !== '' => 10.0,
            default => 6.0,
        };

        return round(min(100, $budgetPart + $sourcePart + $priorityPart), 1);
    }

        public function area()
        {
            return $this->belongsTo(Area::class);
        }
        
        public function propertyType()
        {
            return $this->belongsTo(PropertyType::class);
        }

         /** الليد وصلت للحد الأقصى من زيارات Lead Pool → أرشيف */
public function shouldArchive(): bool
{
    return (int) $this->lead_pool_visits >= 3 && $this->hitNoAnswerLimit();
}

/** 3 محاولات no_answer في Contacted */
public function hitNoAnswerLimit(): bool
{
    return (int) ($this->stage?->order ?? 0) === 3
        && $this->interaction_result === 'no_answer'
        && (int) $this->no_answer_count >= 3;
}

public function getRevertTargetStage()
{
    // Contacted + 3 محاولات no_answer → Lead Pool
    if ($this->hitNoAnswerLimit()) {
        // إلا لو راح Lead Pool 3 مرات قبل كده → أرشيف (بيتعامل في revertToPreviousStage)
        return Stage::where('stage_type', 'lead')->where('order', 9)->first();
    }

    $configured = $this->stage?->revertToStage;
    if (
        $configured
        && (int) $configured->order < (int) ($this->stage?->order ?? 0)
    ) {
        return $configured;
    }

    return $this->getPreviousStage();
}

   public function shouldAutoRevert(): bool
{
    $due = $this->revertDueAt();
    return $due !== null && $due->lessThanOrEqualTo(now());
}

public function shouldSendRevertNotificationAt($minutesBefore): bool
{
    $due = $this->revertDueAt();
    if (!$due) return false;

    if (in_array($minutesBefore, $this->notification_times_sent ?? [], false)) {
        return false;
    }

    return now()->greaterThanOrEqualTo($due->copy()->subMinutes($minutesBefore));
}

    /**
     * الحصول على المرحلة السابقة
     */
    public function getPreviousStage()
    {
        if (!$this->stage) {
            return null;
        }

        $type = $this->stage->stage_type ?: 'lead';
        $candidates = \App\Models\Stage::where('stage_type', $type)
            ->where('order', '<', $this->stage->order)
            ->orderByDesc('order')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $previousOrder = $candidates->first()->order;
        $sameOrder = $candidates->where('order', $previousOrder);

        if ($sameOrder->count() === 1) {
            return $sameOrder->first();
        }

        $currentId = (int) $this->stage->id;

        return $sameOrder
            ->sortBy(fn ($stage) => abs((int) $stage->id - $currentId))
            ->first();
    }

    /**
     * الرجوع إلى المرحلة المستهدفة
     */
    public function revertToPreviousStage(): void
    {
       if ($this->shouldArchive()) {
                $this->archiveLead();
                return;
            }

            $targetStage = $this->getRevertTargetStage();
            if (!$targetStage) return;

            if ($targetStage->order == 1) {
                $this->revertToStageOne();
                return;
            }

            $oldStage   = $this->stage;
            $oldPerson  = $this->responsiblePerson;
            $isLeadPool = (int) $targetStage->order === 9;

            $this->updateQuietly([
                'stage_id'                => $targetStage->id,
                'last_stage_change_at'    => now(),
                'last_engagement_at'      => null,
                'revert'                  => now(),
                'notified_revert'         => false,
                'notification_times_sent' => [],
            ]);

        // Pool entry (counts lead_pool_visits; 6th entry → archived after this save).
        if ($isLeadPool) {
            $this->recordPoolEntry();
        }

        $this->refresh();

        LeadHistoryHelper::log(
            $this->id,
            [
                'action' => 'revert',
                'old_stage' => $oldStage?->name,
                'new_stage' => $this->stage?->name,
                'old_person_id' => $oldPerson?->id,
                'target_stage_id' => $targetStage->id,
            ]
        );

        $changes = [
            'old_stage' => $oldStage?->name,
            'new_stage' => $this->stage?->name,
            'old_person_id' => $oldPerson?->id,
        ];

        broadcast(new LeadUpdated($this, 'revert', null, $changes));
    }

    /** @param  string|null  $reason  e.g. 'pool_visits_limit' (6th Lead Pool entry) */
    public function archiveLead(?string $reason = null): void
    {
        $oldStage = $this->stage;

        $this->updateQuietly(['archived_at' => now()]);

        LeadHistoryHelper::log($this->id, array_filter([
            'action'           => 'archived',
            'reason'           => $reason,
            'old_stage'        => $oldStage?->name,
            'lead_pool_visits' => (int) $this->lead_pool_visits,
            'no_answer_count'  => (int) $this->no_answer_count,
        ], fn ($v) => $v !== null));

        broadcast(new LeadUpdated($this, 'deleted', null, ['reason' => 'archived']));

        $this->delete();
    }
    /**
     * تسجيل إرسال إشعار
     */
    public function markNotificationSent($minutesBefore): void
    {
        $sentTimes = $this->notification_times_sent ?? [];
        if (!in_array($minutesBefore, $sentTimes)) {
            $sentTimes[] = $minutesBefore;
            $this->updateQuietly([
                'notification_times_sent' => $sentTimes
            ]);
        }
    }

    /**
     * التحقق من وجود إشعارات متبقية
     */
    public function hasPendingNotifications(): bool
    {
        if (!$this->stage || !$this->stage->auto_revert) {
            return false;
        }

        $notificationTimes = $this->stage->notification_times ?? [30, 15, 5];
        $sentTimes = $this->notification_times_sent ?? [];

        foreach ($notificationTimes as $time) {
            if (!in_array($time, $sentTimes)) {
                $revertTime = $this->last_stage_change_at->copy()->addHours($this->stage->revert_after_hours ?? 0);
                $notifyTime = $revertTime->copy()->subMinutes($time);
                
                // إذا كان وقت الإشعار لم يمر بعد
                if ($notifyTime->greaterThan(now())) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * الحصول على الرسالة المخصصة للإشعار
     */
    public function getRevertNotificationMessage(): ?string
    {
        if ($this->stage && $this->stage->revert_notification_message) {
            return $this->stage->revert_notification_message;
        }

        return null;
    }

    /** ساعات الريفرت للّيد ده، أو null لو مفيش ريفرت */
public function revertHours(): ?int
{
    if ($this->added_by && (int) $this->added_by === (int) $this->responsible_person_id) {
        return null;
    }

    $stage = $this->stage;
    if (!$stage || !$stage->auto_revert) {
        return null;
    }

    $rules = $stage->status_revert_rules;
    if (is_array($rules) && $rules) {
        $rule = $rules[strtolower(trim((string) $this->status_lead))] ?? null;
        return $rule ? (int) $rule['hours'] : null;
    }

    return (int) $stage->revert_after_hours ?: null;
}

public function revertAnchorAt(): ?Carbon
{
    $dates = collect([$this->last_stage_change_at, $this->last_engagement_at])
        ->filter()
        ->map(fn ($d) => $d instanceof Carbon ? $d : Carbon::parse($d));

    return $dates->isEmpty() ? null : $dates->max();
}
public function revertDueAt(): ?Carbon
{
    $hours  = $this->revertHours();
    $anchor = $this->revertAnchorAt();

    return ($hours && $anchor) ? $anchor->copy()->addHours($hours) : null;
}

public function revertNotifyMinutes(): array
{
    $stage = $this->stage;

    // Qualified: مواعيد محسوبة من every_hours
    $rules = $stage?->status_revert_rules;
    if (is_array($rules) && $rules) {
        $rule = $rules[strtolower(trim((string) $this->status_lead))] ?? null;
        if (!$rule) return [];

        $total = (int) $rule['hours'];
        $step  = (int) ($rule['every_hours'] ?: $total);
        $out   = [];

        for ($h = $step; $h < $total; $h += $step) {
            $out[] = ($total - $h) * 60;
        }
        return $out;
    }

    // باقي المراحل: من notification_times زي ما هي
    $times = $stage?->notification_times;
    return is_array($times) && $times ? $times : [30];
}

public function revertCountdownLabel(int $minutes): string
{
    if ($minutes >= 1440) return (int) floor($minutes / 1440) . ' day(s)';
    if ($minutes >= 60)   return (int) floor($minutes / 60) . ' hour(s)';
    return $minutes . ' minute(s)';
}

public function touchEngagement(): void
{
    $this->updateQuietly([
        'last_engagement_at'      => now(),
        'notification_times_sent' => [],
        'notified_revert'         => false,
    ]);
}


public function mergedInto()
{
    return $this->belongsTo(Lead::class, 'merged_into_lead_id')->withoutGlobalScope('notMerged');
}
public function mergedLeads()
{
    return $this->hasMany(Lead::class, 'merged_into_lead_id')->withoutGlobalScope('notMerged');
}
/** Branch key: lead_branch_source, otherwise the responsible/adding user's branch. */
public function branchKey(): string
{
    $owner  = $this->responsiblePerson ?? $this->addedBy;
    $branch = $owner?->admin_parent?->name ?: $this->lead_branch_source;

    return mb_strtolower(trim((string) $branch));
}

/**
 * Same branch only. A lead with no branch (e.g. owned by super admin, or from Meta with no
 * branch) used to match every branch, which let it be merged into another branch's lead —
 * now it only groups with other branch-less leads. Used by auto-merge, manual merge and
 * the duplicates popup.
 */
public function sameBranchAs(Lead $other): bool
{
    return $this->branchKey() === $other->branchKey();
}
}

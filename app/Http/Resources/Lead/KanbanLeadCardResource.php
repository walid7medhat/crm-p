<?php

namespace App\Http\Resources\Lead;

use App\Http\Resources\Lead\Concerns\ResolvesLeadLastActivity;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use App\Models\Integration;
use App\Models\Lead;
use App\Models\LeadHistory;
use App\Models\User;
use App\Services\Bitrix24\Bitrix24FieldLabels;

/**
 * Lightweight lead payload for Kanban board cards (avoids per-lead history/duplicate queries).
 */
class KanbanLeadCardResource extends JsonResource
{
    use ResolvesLeadLastActivity;

    /**
     * Lead columns this card reads. raw_meta_data stays because api_first_question
     * is derived from it. The response shape does not include the raw column.
     *
     * @return list<string>
     */
    public static function cardSelect(): array
    {
        return [
            'leads.id',
            'leads.added_by',
            'leads.lead_name',
            'leads.lead_number',
            'leads.stage_id',
            'leads.salutation',
            'leads.first_name',
            'leads.second_name',
            'leads.last_name',
            'leads.whatsapp_number',
            'leads.work_phone',
            'leads.work_phone_2',
            'leads.email',
            'leads.lead_source',
            'leads.source_client_name',
            'leads.source_relation',
            'leads.lead_branch_source',
            'leads.source_information',
            'leads.status_lead',
            'leads.interaction_result',
            'leads.bedrooms',
            'leads.purpose_buying',
            'leads.extra_client_requirements',
            'leads.responsible_person_id',
            'leads.budget',
            'leads.budget_from',
            'leads.budget_to',
            'leads.property_status',
            'leads.lead_type',
            'leads.property_type_id',
            'leads.area_id',
            'leads.created_at',
            'leads.updated_at',
            'leads.revert',
            'leads.bitrix24_last_activity_at',
            'leads.bitrix24_last_activity_by_id',
            'leads.raw_meta_data',
            'leads.score',
            'leads.priority',
            'leads.intent',
            'leads.next_action',
            'leads.converted_to_deal_id',
            // Broker badge (sent only to viewers who may see brokers — see viewerSeesBrokers()).
            ...(\App\Services\Leads\BrokerDetector::enabled()
                ? ['leads.is_broker', 'leads.broker_override', 'leads.broker_match']
                : []),
        ];
    }

    /**
     * lead id => deals made from it ([id, deal_number, deal_type], newest first), for the
     * "Deal #…" label on Converted cards. Null = not primed (falls back to one query per
     * converted lead).
     *
     * @var array<int, list<array{id: int, deal_number: string|null, deal_type: string|null}>>|null
     */
    protected static ?array $dealsByLeadId = null;

    /**
     * Deals for a whole page of cards in ONE query. Same rule as the lead modal's
     * "Deals" list (LeadConversionController::canConvert): deals.lead_id, plus the older
     * leads.converted_to_deal_id link.
     *
     * @param  iterable<int, mixed>  $leads
     * @return array<int, list<array{id: int, deal_number: string|null, deal_type: string|null}>>
     */
    public static function dealsForLeads(iterable $leads): array
    {
        $leadIds = [];
        $legacyDealToLead = [];
        foreach ($leads as $lead) {
            $leadId = (int) (is_object($lead) ? ($lead->id ?? 0) : 0);
            if ($leadId <= 0) {
                continue;
            }
            $leadIds[] = $leadId;
            if (! empty($lead->converted_to_deal_id)) {
                $legacyDealToLead[(int) $lead->converted_to_deal_id] = $leadId;
            }
        }

        $map = array_fill_keys($leadIds, []);
        if ($leadIds === []) {
            return $map;
        }

        $deals = \App\Models\Deal::query()
            ->where(function ($q) use ($leadIds, $legacyDealToLead) {
                $q->whereIn('lead_id', $leadIds);
                if ($legacyDealToLead !== []) {
                    $q->orWhereIn('id', array_keys($legacyDealToLead));
                }
            })
            ->orderByDesc('id')
            ->get(['id', 'lead_id', 'deal_number', 'deal_type']);

        foreach ($deals as $deal) {
            $leadId = isset($map[(int) $deal->lead_id])
                ? (int) $deal->lead_id
                : ($legacyDealToLead[(int) $deal->id] ?? null);
            if ($leadId === null) {
                continue;
            }
            $map[$leadId][] = [
                'id' => (int) $deal->id,
                'deal_number' => $deal->deal_number,
                'deal_type' => $deal->deal_type,
            ];
        }

        return $map;
    }

    /** @param  array<int, list<array{id: int, deal_number: string|null, deal_type: string|null}>>  $map */
    public static function setDealsByLeadId(array $map): void
    {
        static::$dealsByLeadId = $map;
    }

    /** @return list<array{id: int, deal_number: string|null, deal_type: string|null}> */
    protected function cardDeals(): array
    {
        $leadId = (int) $this->id;

        if (is_array(static::$dealsByLeadId)) {
            return static::$dealsByLeadId[$leadId] ?? [];
        }

        // Not primed: only converted leads (the first deal always sets converted_to_deal_id)
        // can have deals, so skip the query for everyone else.
        if (empty($this->converted_to_deal_id)) {
            return [];
        }

        return static::dealsForLeads([$this->resource])[$leadId] ?? [];
    }

    /** @var array<string, int> */
    protected static array $duplicateCountsByPhone = [];

    /** @var array<int, bool> */
    protected static array $serviceDuplicateByLeadId = [];

    /** @var array<int, array<int>> */
    protected static array $duplicateIdsByLeadId = [];

    /**
     * Lead id => duplicate count, when the caller already counted in one grouped query
     * and did not load every duplicate id (Lead Pool page).
     *
     * @var array<int, int>|null
     */
    protected static ?array $duplicateNoByLeadId = null;

    /** @var bool */
    protected static bool $collectionPrimed = false;

    /**
     * lead id => last comment/activity author. Null means primed and nobody commented
     * or logged an activity, so the card must not show a person.
     *
     * @var array<int, User|null>|null
     */
    protected static ?array $engagementUsersByLeadId = null;

    /**
     * @param array<string, int> $duplicateCountsByPhone
     * @param array<int, bool> $serviceDuplicateByLeadId
     * @param array<int, array<int>> $duplicateIdsByLeadId  leadId => [duplicate lead ids]
     */
    public static function setKanbanMeta(
        array $duplicateCountsByPhone,
        array $serviceDuplicateByLeadId,
        array $duplicateIdsByLeadId = []
    ): void {
        static::$duplicateCountsByPhone = $duplicateCountsByPhone;
        static::$serviceDuplicateByLeadId = $serviceDuplicateByLeadId;
        static::$duplicateIdsByLeadId = $duplicateIdsByLeadId;
        static::$collectionPrimed = true;
    }

    /**
     * @param  array<int, int>  $map
     */
    public static function setDuplicateNoByLeadId(array $map): void
    {
        static::$duplicateNoByLeadId = $map;
    }

    /**
     * leadId => [ids of other leads with the same work_phone] for a whole page in ONE
     * query — pass as setKanbanMeta()'s 3rd argument. Same exact-phone rule as
     * Lead::getDuplicateLeadsAttribute(), which the duplicates modal lists, so the badge
     * count always matches the modal.
     *
     * @param  iterable<int, \App\Models\Lead>  $leads
     * @return array<int, array<int>>
     */
    public static function duplicateIdsByLeadId($leads): array
    {
        return Lead::duplicateIdsMap($leads);
    }

    public static function clearKanbanMeta(): void
    {
        static::$duplicateCountsByPhone = [];
        static::$serviceDuplicateByLeadId = [];
        static::$duplicateIdsByLeadId = [];
        static::$duplicateNoByLeadId = null;
        static::$dealsByLeadId = null;
        static::$collectionPrimed = false;
    }

    /**
     * @param  array<int, User|null>  $map
     */
    public static function setEngagementUsersByLeadId(array $map): void
    {
        static::$engagementUsersByLeadId = $map;
    }

    public static function clearEngagementUsers(): void
    {
        static::$engagementUsersByLeadId = null;
    }

    /**
     * Last person who commented or logged an activity on each lead.
     * Every requested lead id is present; the value is null when neither exists.
     *
     * @param  iterable<int, mixed>  $leads
     * @return array<int, User|null>
     */
    public static function engagementUsersForLeads(iterable $leads): array
    {
        $leadIds = collect($leads)
            ->map(static fn ($lead) => (int) (is_object($lead) ? ($lead->id ?? 0) : 0))
            ->filter(static fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $map = array_fill_keys($leadIds, null);
        if ($leadIds === []) {
            return $map;
        }

        $comments = DB::table('lead_comments')
            ->selectRaw('id, lead_id, user_id, COALESCE(updated_at, created_at) as acted_at')
            ->whereIn('lead_id', $leadIds)
            ->whereNull('deleted_at')
            ->whereNotNull('user_id');

        $activities = DB::table('lead_activities')
            ->selectRaw('id, lead_id, user_id, COALESCE(updated_at, created_at) as acted_at')
            ->whereIn('lead_id', $leadIds)
            ->whereNull('deleted_at')
            ->whereNotNull('user_id');

        $ranked = DB::query()
            ->fromSub($comments->unionAll($activities), 'engagement')
            ->selectRaw('lead_id, user_id, ROW_NUMBER() OVER (PARTITION BY lead_id ORDER BY acted_at DESC, id DESC) as rn');

        $rows = DB::query()
            ->fromSub($ranked, 'ranked')
            ->where('rn', 1)
            ->get(['lead_id', 'user_id']);

        if ($rows->isEmpty()) {
            return $map;
        }

        $users = User::query()
            ->whereIn('id', $rows->pluck('user_id')->map(static fn ($id) => (int) $id)->unique()->all())
            ->with([
                'parent:id,name,display_name,avatar',
                'roles:id,name',
                'employeeProfile.companyBranch:id,name',
                'employeeProfile.designation:id,name',
            ])
            ->get(['id', 'bitrix24_id', 'name', 'display_name', 'avatar', 'email', 'parent_id', 'status'])
            ->keyBy('id');

        foreach ($rows as $row) {
            $map[(int) $row->lead_id] = $users->get((int) $row->user_id);
        }

        return $map;
    }

    /**
     * Card-shaped activity person for a set of leads (Pusher replaces the whole card).
     *
     * @param  iterable<int, mixed>  $leads
     * @return array<int, array<string, mixed>|null>
     */
    public static function activityUserPayloadsForLeads(iterable $leads): array
    {
        $presenter = new static(new Lead);
        $payloads = [];
        foreach (static::engagementUsersForLeads($leads) as $leadId => $user) {
            $payloads[$leadId] = $presenter->formatActivityUser($user);
        }

        return $payloads;
    }

    /** Last comment or activity author. Null hides the avatar on the card. */
    protected function cardActivityUser(): ?User
    {
        $leadId = (int) $this->id;

        if (is_array(static::$engagementUsersByLeadId)) {
            return static::$engagementUsersByLeadId[$leadId] ?? null;
        }

        return static::engagementUsersForLeads([$this->resource])[$leadId] ?? null;
    }

    /** @var array<int, bool> viewer id => may see the Broker flag (one role check per request) */
    protected static array $brokerViewerCache = [];

    protected static function viewerSeesBrokers(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return static::$brokerViewerCache[(int) $user->id]
            ??= method_exists($user, 'canSeeBrokerLeads') && $user->canSeeBrokerLeads();
    }

    public function toArray($request): array
    {
        $duplicateIds = $this->resolveDuplicateIds();
        $duplicateNo = is_array(static::$duplicateNoByLeadId)
            ? (int) (static::$duplicateNoByLeadId[(int) $this->id] ?? 0)
            : count($duplicateIds);

        $lastActivityAt = $this->bitrix24_last_activity_at ?? $this->updated_at;
        $lastActivityUser = $this->cardActivityUser();

        return [
            'id' => $this->id,
            'added_by' => $this->added_by,
            'lead_name' => $this->lead_name,
            'lead_number' => $this->lead_number,
            'stage_id' => $this->stage_id,
            'salutation' => $this->salutation,
            'first_name' => $this->first_name,
            'second_name' => $this->second_name,
            'last_name' => $this->last_name,
            'whatsapp_number' => $this->whatsapp_number,
            'whatsapp_username' => $this->whatsapp_username,
            'work_phone' => $this->work_phone,
            'work_phone_2' => $this->work_phone_2,
            'email' => $this->email,
            'lead_source' => $this->lead_source,
            // Referral from an existing client: card shows a single-person icon, and under it
            // the icon of that client's own lead source.
            'source_client_name' => $this->source_client_name,
            'is_existing_client_referral' => Lead::isExistingClientRelation($this->source_relation),
            'referrer_lead_source' => Lead::referrerLeadSource($this->source_relation),
            'lead_branch_source' => Lead::branchLabel($this->lead_branch_source),
            'source_information' => $this->source_information,
            'status_lead' => $this->status_lead,
            'interaction_result' => $this->interaction_result,
            'bedrooms' => $this->bedrooms === 0 || $this->bedrooms === '0' ? 'studio' : $this->bedrooms,
            'purpose_buying' => $this->purpose_buying,
            'extra_client_requirements' => $this->extra_client_requirements ?? [],
            'responsible_person_id' => $this->responsible_person_id,
            'budget' => (int) $this->budget,
            'budget_from' => (int) $this->budget_from,
            'budget_to' => (int) $this->budget_to,
            'property_status' => $this->property_status,
            'lead_type' => $this->lead_type,
            'property_type_id' => $this->property_type_id,
            'area_id' => $this->area_id,
            'property_type' => $this->propertyType?->name,
            'area' => $this->area?->name ?? $this->area?->title,
            'created_at' => $this->created_at?->setTimezone(config('app.timezone')),
            'updated_at' => $this->updated_at,
            'duplicate_no' => $duplicateNo,
            'duplicate_ids' => $duplicateIds,
            'is_reverted' => ! is_null($this->revert),
            'added_by_user' => $this->whenLoaded('addedBy', function () {
                $formatted = $this->formatCreatorUser($this->addedBy);
                if ($formatted) {
                    return $formatted;
                }
                // Brand isolation can hide the full user payload; still send a name for the card.
                if ($this->addedBy) {
                    return [
                        'id' => $this->addedBy->id,
                        'name' => \App\Models\User::resolveDisplayName($this->addedBy),
                        'display_name' => $this->addedBy->display_name,
                        'status' => $this->addedBy->status,
                    ];
                }

                return null;
            }),
             'responsible_person' => $this->formatLeadPoolUser($this->responsiblePerson),
            'parent' => $this->whenLoaded('addedBy', fn () => $this->formatLeadPoolUser($this->addedBy)),
            'assigned_at' => $this->created_at,
            'last_activity_at' => $lastActivityAt,
            'last_activity_user' => $this->formatActivityUser($lastActivityUser),
            'bitrix24_last_activity_at' => $this->bitrix24_last_activity_at,
            'bitrix24_last_activity_by_id' => $this->bitrix24_last_activity_by_id,
            // "More Information" line on the card — first extra Facebook/Bitrix answer.
            // Pure PHP over raw_meta_data (already loaded), no extra query.
            'api_first_question' => $this->getFirstApiQuestion(),
            'has_service_duplicate' => $this->hasServiceDuplicate(),
            // Lead Pool "Broker" badge — super_admin / admin only.
            $this->mergeWhen(static::viewerSeesBrokers(), fn () => [
                'is_broker' => (bool) $this->is_broker,
                'broker_override' => $this->broker_override === null ? null : (bool) $this->broker_override,
                'broker_match' => $this->broker_match,
            ]),
            'score' => $this->score,
            'priority' => $this->priority,
            'intent' => $this->intent,
            'next_action' => $this->next_action,
            'merged_count' => $this->whenCounted('merged', fn () => (int) $this->merged_count, 0),
            // Converted cards show a "Deal #…" label (newest first). converted_to_deal_id is
            // deliberately NOT sent: leads.vue viewLead() opens the deal instead of the lead
            // when a card carries it.
            'deals' => $this->cardDeals(),
        ];
    }

    /** @var array<int, array{admin_parent_id: int|null, admin_parent_name: string|null, office_name: string|null}> */
    protected static array $hierarchyCache = [];

    protected function resolveHierarchy($user): array
    {
        if (! array_key_exists($user->id, static::$hierarchyCache)) {
            $adminParent = $user->admin_parent;
            $office = $user->office;

            static::$hierarchyCache[$user->id] = [
                'admin_parent_id' => $adminParent?->id,
                'admin_parent_name' => \App\Models\User::resolveDisplayName($adminParent),
                'office_name' => \App\Models\User::resolveDisplayName($office),
            ];
        }

        return static::$hierarchyCache[$user->id];
    }
    /**
     * Creator payload for the card. Inactive creators also carry their branch
     * (taken from the user hierarchy), because the card shows the branch instead of the name.
     */
    protected function formatCreatorUser($user): ?array
    {
        $payload = $this->formatLeadPoolUser($user);
        if (! $payload) {
            return null;
        }

        if ($user->status !== 'active') {
            $hierarchy = $this->resolveHierarchy($user);

            $payload['branch_name'] = $hierarchy['admin_parent_name']
                ?? \App\Models\User::resolveDisplayName($user->getBranchNode());
            $payload['office_name'] = $hierarchy['office_name'];
            $payload['admin_parent_name'] = $hierarchy['admin_parent_name'];
        }

        return $payload;
    }
    protected function formatLeadPoolUser($user, bool $withHierarchy = false): ?array
    {
        if (! $user) {
            return null;
        }

        if (! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
            return null;
        }

        $payload = [
            'id' => $user->id,
            'name' => \App\Models\User::resolveDisplayName($user),
            'display_name' => $user->display_name,
            'email' => $user->email,
            'avatar' => $user->avatar ? asset('storage/'.$user->avatar) : null,
            'status' => $user->status,
        
        ];

        if ($withHierarchy) {
            $payload['parent_id'] = $user->parent_id;
            $payload['parent_name'] = \App\Models\User::resolveDisplayName($user->parent);

            $hierarchy = $this->resolveHierarchy($user);
            $payload['admin_parent_id'] = $hierarchy['admin_parent_id'];
            $payload['admin_parent_name'] = $hierarchy['admin_parent_name'];
            $payload['office_name'] = $hierarchy['office_name'];
            
        }

        return $payload;
    }

    /**
     * First non-basic Facebook / Bitrix form answer ("Question : Answer") — same logic as
     * LeadResource::getFirstApiQuestion(), shown as "More Information" on the card.
     */
    protected function getFirstApiQuestion(): ?string
    {
        $rawMetaData = is_string($this->raw_meta_data)
            ? json_decode($this->raw_meta_data, true)
            : $this->raw_meta_data;

        if (empty($rawMetaData['field_data']) || ! is_array($rawMetaData['field_data'])) {
            return null;
        }

        $basicFields = ['email', 'phone', 'full_name', 'name', 'work_phone', 'work_phone_number', 'phone_number', 'full name', 'first_name', 'last_name', 'Date', 'Time', 'inbox_url', 'Page_Name', 'form_name', 'form_id', 'No_Label_name', 'No_Label_email', 'No_Label_phone'];

        foreach ($rawMetaData['field_data'] as $field) {
            if (! isset($field['name']) || ! isset($field['values'][0])) {
                continue;
            }
            if (in_array($field['name'], $basicFields, true)) {
                continue;
            }
            if (Bitrix24FieldLabels::isHiddenAnswer($field['name'], $field['values'][0])) {
                continue;
            }
            $label = Bitrix24FieldLabels::resolveCached($field['name']) ?? $field['name'];

            return $label.' : '.$field['values'][0];
        }

        return null;
    }

    /**
     * @return array<int>
     */
    protected function resolveDuplicateIds(): array
    {
        $leadId = (int) $this->id;

        if (static::$collectionPrimed) {
            return static::$duplicateIdsByLeadId[$leadId] ?? [];
        }

        // Fallback: no bulk meta was set (e.g. resource used outside the kanban board),
        // so fall back to a per-lead lookup (indexed phone digits / email).
        return Lead::duplicateIdsMap([$this->resource])[$leadId] ?? [];
    }

    protected function hasServiceDuplicate(): bool
    {
        $leadId = (int) $this->id;

        if (static::$collectionPrimed) {
            return static::$serviceDuplicateByLeadId[$leadId] ?? false;
        }

        return Lead::blacklistDuplicateFlags([$this->resource])[$leadId] ?? false;
    }
}
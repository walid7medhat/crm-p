<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Support\Brand\Concerns\BrandStampOnly;

class User extends Authenticatable implements JWTSubject, CanResetPasswordContract
{

 use HasFactory;
   use LogsActivity;
   use BrandStampOnly;

    public function getActivitylogOptions(): LogOptions
    {
        // use $listing->activities
        return LogOptions::defaults()
            ->logOnlyDirty() 
            ->logAll()       
            ->useLogName('user');
    }
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use CanResetPassword;
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $guarded=[];
   protected $guard_name = 'api'; 
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'on_vacation' => 'boolean',
            'last_lead_assigned_at' => 'datetime',
            'lead_assign_count_date' => 'date',
            'lead_assign_daily_count' => 'integer',
            'commission_percentage' => 'decimal:2',
            'last_login_at' => 'datetime',
            'last_login_lat' => 'float',
            'last_login_lng' => 'float',
            'last_login_accuracy' => 'integer',
            'last_login_location_at' => 'datetime',
            'receive_absent_email' => 'boolean',
            'lead_pool_enabled' => 'boolean',
            'lead_pool_daily_limit' => 'integer',
            'lead_pool_hourly_limit' => 'integer',
        ];
    }
    /**
     * Trim a user's name down to its first two words (e.g. first + last name).
     * Returns null when the name is empty.
     */
    public static function shortName(?string $name): ?string
{
    if ($name === null || trim($name) === '') {
        return null;
    }

    // normalize spaces
    $clean = trim(preg_replace('/\s+/', ' ', $name));

    $parts = explode(' ', $clean);

    if (count($parts) === 1) {
        return $parts[0]; // اسم واحد بس
    }

    // first + last
    return $parts[0] . ' ' . end($parts);
}

    /**
     * Resolve the name to display for a user: the custom display_name when set,
     * otherwise the two-word short version of the real name.
     * Note: display_name must be loaded on the model (include it in partial selects).
     */
    public static function resolveDisplayName(?User $user): ?string
    {
        if (! $user instanceof self) {
            return null;
        }

         $name= filled($user->display_name)
            ? $user->display_name
            : static::shortName($user->name);
        return $name === null ? null : \Illuminate\Support\Str::title($name);

    }

    /**
     * Instance helper: this user's display name (display_name ?: short name).
     */
    public function displayName(): ?string
    {
        return static::resolveDisplayName($this);
    }

    /**
     * Active staff whose birth_date month/day match the given date (defaults to today).
     * Shared by birthday celebration emails/notifications and the in-app celebration layer.
     */
    public function scopeActiveBirthdayOn($query, $date = null)
    {
        $date = $date ? \Carbon\Carbon::parse($date) : now();

        return $query->where('status', 'active')
            ->whereNotNull('birth_date')
            ->whereMonth('birth_date', $date->month)
            ->whereDay('birth_date', $date->day);
    }

    protected static function booted(): void
    {
        // Made inactive / blocked → log out any open session right away. Fired here so
        // every path that changes status (status toggle, edit user form, ...) is covered.
        static::updated(function (User $user) {
            if ($user->wasChanged('status') && $user->status !== 'active') {
                try {
                    event(new \App\Events\UserDeactivated((int) $user->id, (string) $user->status));
                } catch (\Throwable $e) {
                    // Broadcasting down must not block the status change; JwtAuthMiddleware
                    // still rejects the account's next request.
                    \Illuminate\Support\Facades\Log::warning('UserDeactivated broadcast failed', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
    public function getAvatarAttribute($value)
{
    if (!$value) {
        return 'users/user.png';
    }

    return $value;
}


    public function background()
    {
        return $this->belongsTo(Background::class, 'background_id');
    }

    /**
     * Resolve the background to actually show this user: their chosen one if it is
     * still set and active, otherwise the system default, otherwise null (no override).
     */
    public function getBackgroundUrlAttribute(): ?string
    {
        $chosen = $this->background;

        if ($chosen && $chosen->is_active) {
            return $chosen->url;
        }

        return Background::default()?->url;
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    public function locationHistories()
    {
        return $this->hasMany(UserLocationHistory::class, 'user_id');
    }

 public function attendances()
    {
        return $this->hasMany(Attendance::class, 'user_id');
    }

    public function descendants()
    {
        return $this->children()->with('descendants');
    }

    /**
     * Lead Search "Team" filter: responsible person ids that count as this leader's team.
     *  - admin with direct sales under them → the admin + those direct sales only
     *  - anyone else                         → the leader + everyone under them (any depth)
     *
     * @return list<int>
     */
    public function teamFilterMemberIds(): array
    {
        if ($this->hasRole('admin')) {
            $directSalesIds = static::query()
                ->where('parent_id', $this->id)
                ->role('sales')
                ->pluck('id')
                ->map(static fn ($id) => (int) $id)
                ->all();

            if ($directSalesIds !== []) {
                return array_values(array_unique([(int) $this->id, ...$directSalesIds]));
            }
        }

        return array_values(array_unique(array_map(
            'intval',
            array_merge($this->getAllSubordinatesIds(), [$this->id])
        )));
    }

    /**
     * Team filter members for several team ids (unknown ids are skipped).
     *
     * $alwaysInclude: the search's chosen Responsible Person(s). Picking a person fills in
     * their manager as Team; when that manager is an admin, the admin rule above counts only
     * direct sales, which would drop a team lead / manager reporting straight to the admin
     * and return none of their leads. A person searched by name always counts as in the team.
     *
     * @param  iterable<int|string>  $teamIds
     * @param  iterable<int|string>  $alwaysInclude
     * @return list<int>
     */
    public static function teamFilterMemberIdsFor(iterable $teamIds, iterable $alwaysInclude = []): array
    {
        $memberIds = [];
        foreach ($alwaysInclude as $id) {
            if ((int) $id > 0) {
                $memberIds[] = (int) $id;
            }
        }
        foreach ($teamIds as $teamId) {
            $leader = static::find($teamId);
            if ($leader) {
                $memberIds = array_merge($memberIds, $leader->teamFilterMemberIds());
            }
        }

        return array_values(array_unique($memberIds));
    }

    public function getAllSubordinatesIds()
    {
        // Level-by-level batch query instead of one query per user in the tree —
        // the previous recursive version walked `children` node-by-node, which
        // triggered a lazy-loaded query for every single subordinate (huge N+1
        // on any manager/team_lead with a deep or wide team).
        // Shared cross-company user (#30) on the Luxvant host: their team is all of Luxvant,
        // the same way they oversee all of OIA on the OIA host.
        if (\App\Support\Brand\BrandResolver::isSharedUserId((int) $this->id)
            && app(\App\Support\Brand\BrandContext::class)->key() === 'luxvant') {
            return array_values(array_unique(array_merge(
                [(int) $this->id],
                \App\Support\Brand\BrandCrmScope::luxvantMemberIds()
            )));
        }

        $ids = [$this->id];
        $visited = [$this->id => true];
        $queue = [$this->id];

        while (!empty($queue)) {
            $children = static::whereIn('parent_id', $queue)->pluck('id')->all();

            // Only follow ids we haven't seen yet — a cycle in parent_id (e.g. two
            // users pointing at each other, or a parent_id set to a descendant)
            // would otherwise re-queue the same ids forever, growing $ids without
            // bound until memory is exhausted.
            $newIds = [];
            foreach ($children as $childId) {
                if (!isset($visited[$childId])) {
                    $visited[$childId] = true;
                    $newIds[] = $childId;
                }
            }

            if (empty($newIds)) {
                break;
            }

            $ids = array_merge($ids, $newIds);
            $queue = $newIds;
        }

        return $ids;
    }

    /**
     * Load parent chains for a set of users in one query per level, with roles,
     * so admin_parent and office can walk in memory.
     *
     * @param  iterable<int, mixed>  $roots
     */
    public static function warmHierarchy(iterable $roots): void
    {
        $known = [];
        $frontier = [];
        foreach ($roots as $user) {
            if (! $user instanceof self) {
                continue;
            }
            $known[$user->id] = $user;
            $frontier[$user->id] = $user;
        }

        for ($depth = 0; $depth < 12 && $frontier !== []; $depth++) {
            $missingParentIds = [];
            foreach ($frontier as $user) {
                if (! $user->parent_id) {
                    continue;
                }
                if ($user->relationLoaded('parent') && $user->parent) {
                    $known[$user->parent->id] = $user->parent;
                    continue;
                }
                if (isset($known[$user->parent_id])) {
                    $user->setRelation('parent', $known[$user->parent_id]);
                    continue;
                }
                $missingParentIds[] = (int) $user->parent_id;
            }

            $missingParentIds = array_values(array_unique($missingParentIds));
            if ($missingParentIds !== []) {
                $parents = static::query()
                    ->whereIn('id', $missingParentIds)
                    ->with('roles:id,name')
                    ->get(['id', 'name', 'display_name', 'avatar', 'email', 'parent_id', 'status', 'background_id', 'bitrix24_id']);
                foreach ($parents as $parent) {
                    $known[$parent->id] = $parent;
                }
                foreach ($frontier as $user) {
                    if ($user->parent_id && isset($known[$user->parent_id]) && ! $user->relationLoaded('parent')) {
                        $user->setRelation('parent', $known[$user->parent_id]);
                    }
                }
            }

            $frontier = [];
            foreach ($known as $user) {
                $parent = $user->relationLoaded('parent') ? $user->parent : null;
                if ($parent && $parent->parent_id && ! $parent->relationLoaded('parent')) {
                    $frontier[$parent->id] = $parent;
                }
            }
        }
    }


    /**
     * branch_admin is placed as a regular team member INSIDE an office (not above it,
     * unlike admin/manager/team_lead) — they typically have no subordinates of their
     * own. Their DEAL scope (deals board, opening, stage changes, reassigning, lead →
     * deal conversion) is everyone in their whole BRANCH, all offices — same as their
     * lead scope (getBranchUserIds). Was only their own office before.
     */
    public function getBranchAdminSubordinateIds(): array
    {
        return $this->getBranchUserIds();
    }

    /**
     * `show-branch-leads`: see every lead in the user's whole BRANCH (Abu Dhabi /
     * Dubai — the admin right under super_admin, i.e. admin_parent), across all of
     * its offices. Wider than branch_admin, which only sees their own office.
     */
    public function hasBranchLeadsPermission(): bool
    {
        // checkPermissionTo (not hasPermissionTo): returns false instead of throwing
        // when the permission row doesn't exist yet.
        return $this->checkPermissionTo('show-branch-leads');
    }

    /**
     * The user's branch, by position in the tree only (no role check):
     *   super_admin → parent_id = null
     *   branch      → parent->parent_id = null   (e.g. Abu Dhabi #25, Dubai #59)
     * Returns null for super_admin itself (no branch above them).
     */
    public function getBranchNode(): ?self
    {
        $current = $this;
        $visited = [];

        while ($current && $current->parent_id !== null) {
            if (isset($visited[$current->id])) {
                return null; // parent_id cycle
            }
            $visited[$current->id] = true;

            $parent = $current->parent;
            if (! $parent) {
                return null;
            }
            if ($parent->parent_id === null) {
                return $current; // parent is super_admin → current is the branch
            }
            $current = $parent;
        }

        return null;
    }

    /** Every user under this user's branch, all offices included. */
    public function getBranchUserIds(): array
    {
        $branch = $this->getBranchNode();

        return $branch ? $branch->getAllSubordinatesIds() : [$this->id];
    }

    /** User id that may use the "Duplicates" / "Blacklisted" lead filters besides super_admin. */
    public const DUPLICATE_FILTER_EXTRA_USER_ID = 30;

    /** Navbar "Duplicates" / "Blacklisted" toggles (has_duplicate / has_blacklist): super_admin + user #30. */
    public function canUseDuplicateFilters(): bool
    {
        return $this->hasRole('super_admin') || (int) $this->id === self::DUPLICATE_FILTER_EXTRA_USER_ID;
    }

    /** Permission that lets other users (e.g. branch admins) see and mark Lead Pool broker leads. */
    public const VIEW_BROKER_LEADS_PERMISSION = 'view-broker-leads';

    /**
     * Lead Pool "Broker" leads, badge, filter and manual mark: super_admin + admin, or anyone
     * with the view-broker-leads permission. Everyone else never sees them in the pool.
     */
    public function canSeeBrokerLeads(): bool
    {
        return $this->hasRole(['super_admin', 'admin']) || $this->can(self::VIEW_BROKER_LEADS_PERMISSION);
    }

    /** Department name that unlocks the Lead Pool "Rent" chip ("Sales/Leasing"). */
    public const LEASING_DEPARTMENT_MATCH = 'leasing';

    /**
     * Lead Pool "Rent" chip: super_admin / admin / branch_admin, or a salesperson whose own
     * department is Sales/Leasing, or whose team lead (parent in the team tree) is in it.
     */
    public function canSeeRentLeads(): bool
    {
        if ($this->hasRole(['super_admin', 'admin', 'branch_admin'])) {
            return true;
        }

        try {
            $leasingIds = \Illuminate\Support\Facades\Cache::remember('departments.leasing_ids.v1', 600, fn () =>
                \Illuminate\Support\Facades\DB::table('departments')
                    ->whereRaw('LOWER(name) LIKE ?', ['%'.self::LEASING_DEPARTMENT_MATCH.'%'])
                    ->pluck('id')->map(fn ($id) => (int) $id)->all());
            if ($leasingIds === []) {
                return false;
            }

            // Own department, or the team lead's (direct parent in the team tree).
            $userIds = array_values(array_filter([(int) $this->id, (int) $this->parent_id]));

            return \Illuminate\Support\Facades\DB::table('employee_profiles')
                ->whereIn('user_id', $userIds)
                ->whereIn('department_id', $leasingIds)
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** User id that may "Switch account" into sales users (besides super_admin, who may switch into anyone). */
    public const SALES_SWITCHER_USER_ID = 30;

    /**
     * "Switch account" (AuthController::impersonate): super_admin → any user;
     * user #30 → sales users only (not into super_admin accounts). While #30 is switched
     * in, chat is blocked (see BlockChatForSalesSwitcher).
     */
    public function canSwitchInto(self $target): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return (int) $this->id === self::SALES_SWITCHER_USER_ID
            && $target->hasRole('sales')
            && ! $target->hasRole('super_admin');
    }

    /**
     * accountant: works on the money side of closed business only.
     *  - Deals: every deal in their whole BRANCH (all offices), and may edit them.
     *  - Leads: read-only, and only CONVERTED leads of their branch (no Lead Pool).
     * Place the accountant user anywhere inside the branch in the parent_id tree.
     */
    public function isAccountant(): bool
    {
        return $this->hasRole('accountant');
    }

    /** Sees every lead in their whole branch: branch_admin, accountant (converted only), or show-branch-leads. */
    public function seesBranchLeads(): bool
    {
        return $this->hasRole('branch_admin') || $this->isAccountant() || $this->hasBranchLeadsPermission();
    }

    /**
     * User ids whose leads this user sees:
     *  - branch_admin / show-branch-leads → whole branch (all its offices)
     *  - otherwise                        → their own hierarchy
     * (Deals use the same whole-branch scope for branch_admin — getBranchAdminSubordinateIds().)
     */
    public function leadScopeUserIds(): array
    {
        return $this->seesBranchLeads()
            ? $this->getBranchUserIds()
            : $this->getAllSubordinatesIds();
    }

    /**
     * May hand a lead to anyone in the whole branch: whoever sees the branch's leads, or
     * the `assign-branch-leads` permission (assign branch-wide, but see only own leads).
     */
    public function canAssignInWholeBranch(): bool
    {
        return $this->seesBranchLeads() || $this->checkPermissionTo('assign-branch-leads');
    }

    /**
     * May set / change a lead's source to any value (full /sources list), not just the
     * sales shortlist: super_admin / admin / branch_admin, or assign-branch-leads.
     */
    public function canEditLeadSource(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'branch_admin'])
            || $this->checkPermissionTo('assign-branch-leads');
    }

    /**
     * User ids this user may set as a lead's responsible person (below admin):
     * whole branch when canAssignInWholeBranch(), otherwise their lead scope — plus self.
     * Visibility (leadScopeUserIds) is NOT widened by this.
     */
    public function leadAssignableUserIds(): array
    {
        $ids = $this->canAssignInWholeBranch()
            ? $this->getBranchUserIds()
            : $this->leadScopeUserIds();
        $ids[] = (int) $this->id;

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * branch_admin also sees New Lead (first lead stage) leads whose responsible person is
     * #1 (super admin = not handed out yet), on top of their branch's leads. Returns that
     * stage id, or null when the extra doesn't apply to this user.
     */
    public function unassignedNewLeadStageId(): ?int
    {
        if (! $this->hasRole('branch_admin')) {
            return null;
        }

        static $newLeadStageId = false;
        if ($newLeadStageId === false) {
            $newLeadStageId = Stage::where('stage_type', 'lead')->orderBy('order')->value('id');
        }

        return $newLeadStageId ? (int) $newLeadStageId : null;
    }

    /** "Shared Leads" stage: a lead of one branch shared with another (leads.branch = the other branch). */
    public const SHARED_LEADS_STAGE_ID = 9;

    /**
     * admin / branch_admin also see Shared Leads-stage leads shared WITH their branch
     * (e.g. owned by Dubai, leads.branch = "Abu Dhabi" → Abu Dhabi admins see it too).
     * Returns their branch name as stored in leads.branch (lower-case), or null.
     */
    public function sharedLeadsBranchName(): ?string
    {
        if ($this->sharedLeadsBranchMemo !== false) {
            return $this->sharedLeadsBranchMemo;
        }

        $name = null;
        if ($this->hasAnyRole(['admin', 'branch_admin']) && ($node = $this->getBranchNode())) {
            // Branch nodes: #25 "abu dhabi", #59 "Dubai" (same ids as LeadAssignmentService).
            $name = match ((int) $node->id) {
                25 => 'abu dhabi',
                59 => 'dubai',
                default => strtolower(trim((string) $node->name)),
            } ?: null;
        }

        return $this->sharedLeadsBranchMemo = $name;
    }

    /** Per-request memo for sharedLeadsBranchName() (false = not computed yet). */
    protected string|null|false $sharedLeadsBranchMemo = false;

    /** Lead is in Shared Leads and shared with this admin's / branch admin's branch. */
    public function seesSharedLead(Lead $lead): bool
    {
        $branch = $this->sharedLeadsBranchName();

        return $branch !== null
            && (int) $lead->stage_id === self::SHARED_LEADS_STAGE_ID
            && strtolower(trim((string) $lead->branch)) === $branch;
    }

    /**
     * Lead visibility by responsible person ($scopeIds), plus the branch_admin extra above
     * and Shared Leads shared with the viewer's branch (sharedLeadsBranchName()).
     * Use instead of a plain whereIn('responsible_person_id', $scopeIds).
     */
    public function applyLeadResponsibleScope($leadsQuery, array $scopeIds): void
    {
        if ($this->isAccountant()) {
            $leadsQuery->whereIn('responsible_person_id', $scopeIds)
                ->inConvertedStage();

            return;
        }

        $newLeadStageId = $this->unassignedNewLeadStageId();
        $sharedBranch = $this->sharedLeadsBranchName();
        // branch_admin: leads they added for an agent in another branch stay visible to them.
        $addedById = $this->hasRole('branch_admin') ? (int) $this->id : null;
        if (! $newLeadStageId && ! $sharedBranch && ! $addedById) {
            $leadsQuery->whereIn('responsible_person_id', $scopeIds);

            return;
        }

        $leadsQuery->where(function ($q) use ($scopeIds, $newLeadStageId, $sharedBranch, $addedById) {
            $q->whereIn('responsible_person_id', $scopeIds);
            if ($addedById) {
                $q->orWhere('added_by', $addedById);
            }
            if ($newLeadStageId) {
                $q->orWhere(function ($q) use ($newLeadStageId) {
                    $q->where('responsible_person_id', 1)
                        ->where('stage_id', $newLeadStageId);
                });
            }
            if ($sharedBranch) {
                $q->orWhere(function ($q) use ($sharedBranch) {
                    $q->where('stage_id', self::SHARED_LEADS_STAGE_ID)
                        ->whereRaw('LOWER(TRIM(branch)) = ?', [$sharedBranch]);
                });
            }
        });
    }

    /** Sees every lead and every employee (within the host brand). */
    public function seesAllLeads(): bool
    {
        return $this->hasRole('super_admin') || (int) $this->id === 30 || (int) $this->id === 33;
    }

    /**
     * Limit a leads query to the leads this user may see in the lead list:
     * everyone for super admin, team / branch for managers, own leads for sales.
     * Always keeps the host brand's lead scope.
     */
    public function applyVisibleLeadsScope($query): void
    {
        if (! $this->seesAllLeads()) {
            if ($this->isAccountant()) {
                $this->applyLeadResponsibleScope($query, $this->getBranchUserIds());
            } elseif ($this->hasAnyRole(['manager', 'team_lead', 'admin', 'branch_admin']) || $this->seesBranchLeads()) {
                $this->applyLeadResponsibleScope($query, array_merge($this->leadScopeUserIds(), [$this->id]));
            } else {
                $query->where('responsible_person_id', $this->id);
            }
        }

        \App\Support\Brand\BrandCrmScope::constrainLeads($query);
    }

    /**
     * Employees this user may look up (profile, attendance, their leads):
     * null = everyone; otherwise themselves plus their team or branch.
     *
     * @return list<int>|null
     */
    public function visiblePeopleIds(): ?array
    {
        if ($this->seesAllLeads()) {
            return null;
        }

        $ids = $this->hasAnyRole(['manager', 'team_lead', 'admin', 'branch_admin']) || $this->seesBranchLeads()
            ? $this->leadScopeUserIds()
            : [];
        $ids[] = (int) $this->id;

        return array_values(array_unique(array_map('intval', $ids)));
    }

    public function canViewLead(Lead $lead): bool
    {
        // Luxvant host: never open OIA-branch leads (even for super_admin).
        if (! \App\Support\Brand\BrandCrmScope::leadAllowed($lead)) {
            return false;
        }

        if ($this->hasRole('super_admin') || $this->id == 30 || $this->id == 33) {
            return true;
        }

        // accountant: leads in the Converted stage of their branch only (never the Lead Pool).
        if ($this->isAccountant()) {
            return $lead->isInConvertedStage()
                && in_array((int) $lead->responsible_person_id, array_map('intval', $this->getBranchUserIds()), true);
        }

        if ((int) $lead->stage_id === 10) {
            // Lead Pool: same rules as LeadController::index() — a lead already assigned to
            // this user is hidden from their pool entirely (it belongs in their own
            // kanban/leads view), and everything else must belong to their branch. Without
            // the branch check, any authenticated user could open any pool lead by id.
            if ($lead->responsible_person_id === $this->id) {
                return false;
            }

            $branchAdmin = $this->admin_parent;
            $userBranch = $branchAdmin?->name;
            if (! $userBranch) {
                return false;
            }

            if ($lead->lead_branch_source === $userBranch) {
                return true;
            }

            if ($lead->lead_branch_source === null) {
                $branchUserIds = $branchAdmin->getAllSubordinatesIds();

                if ($lead->responsible_person_id !== null) {
                    return in_array($lead->responsible_person_id, $branchUserIds);
                }

                return in_array($lead->added_by, $branchUserIds);
            }

            return false;
        }

        if ($this->hasRole('sales') && ! $this->seesBranchLeads()) {
            // Current responsible person only — matches LeadController::index()'s
            // "reassigned leads no longer belong to whoever merely added them" rule.
            return $lead->responsible_person_id === $this->id;
        }
        // Shared Leads shared with this admin's / branch admin's branch.
        if ($this->seesSharedLead($lead)) {
            return true;
        }

        if ($this->hasRole('admin')) {
            $branchAdmin = $this->admin_parent;

            if (! $branchAdmin) {
                return false;
            }

            $branchUserIds = $branchAdmin->getAllSubordinatesIds();
            $branchUserIds[] = (int) $branchAdmin->id;

            return in_array(
                (int) $lead->responsible_person_id,
                array_map('intval', $branchUserIds),
                true
            );
        }
        // branch_admin: also unassigned (#1) New Lead leads (applyLeadResponsibleScope()).
        $newLeadStageId = $this->unassignedNewLeadStageId();
        if ($newLeadStageId && (int) $lead->responsible_person_id === 1 && (int) $lead->stage_id === $newLeadStageId) {
            return true;
        }

        // branch_admin: leads they added for an agent in another branch (applyLeadResponsibleScope()).
        if ($this->hasRole('branch_admin') && (int) $lead->added_by === (int) $this->id) {
            return true;
        }

        // branch_admin / show-branch-leads: whole branch (see getBranchAdminSubordinateIds()).
        return in_array($lead->responsible_person_id, $this->leadScopeUserIds());
    }

    /** Deal equivalent of canViewLead() — matches DealController::authorizeAccess(). */
    public function canViewDeal(Deal $deal): bool
    {
        // Luxvant host: deals must belong to Admin Luxvant tree agents.
        if (\App\Support\Brand\BrandCrmScope::active()
            && ! \App\Support\Brand\BrandCrmScope::userAllowed((int) $deal->responsible_person_id)) {
            return false;
        }

        if ($this->hasRole('super_admin') || $this->id == 30 || $this->id == 33) {
            return true;
        }

        // accountant: every deal in their whole branch (view + edit).
        if ($this->isAccountant()) {
            return in_array((int) $deal->responsible_person_id, array_map('intval', $this->getBranchUserIds()), true);
        }

        if ($this->hasAnyRole(['manager', 'team_lead', 'admin', 'branch_admin'])) {
            $subordinatesIds = $this->hasRole('branch_admin')
                ? $this->getBranchAdminSubordinateIds()
                : $this->getAllSubordinatesIds();
            if (in_array($deal->responsible_person_id, array_merge($subordinatesIds, [$this->id]))) {
                return true;
            }
            // Branch admin: deals they created for another branch's agent (see Deal::scopeVisibleFor).
            if ($this->hasRole('branch_admin') && (int) $deal->created_by === (int) $this->id) {
                return true;
            }
        } elseif ((int) $deal->responsible_person_id === (int) $this->id) {
            return true;
        }

        // The person who can open the source lead can open the deal created from it,
        // even when the deal itself was assigned outside their team.
        $lead = $deal->relationLoaded('lead') ? $deal->lead : $deal->lead()->first();
        if ($lead && $this->canViewLead($lead)) {
            return true;
        }

        return false;
    }

    public function isManagerOrTeamLead(): bool
    {
        return $this->hasRole(['manager', 'team_lead']);
    }
    public function listingComments()
{
    return $this->hasMany(ListingComment::class);
}
  // Check if user is manager
    public function isManager()
    {
        return $this->hasRole('manager');
    }

    // Check if user is team lead
    public function isTeamLead()
    {
        return $this->hasRole('team_lead');
    }

    // Check if user is sales
    public function isSales()
    {
        return $this->hasRole('sales');
    }

public function listings()
{
    return $this->hasMany(Listing::class, 'agent_id');
}

public function approvedRequests()
{
    return $this->hasMany(ListingAccessRequest::class, 'requested_by')
                ->where('status', 'approved');
}


public function agents()
{
    return $this->hasMany(User::class, 'parent_id');
}

    public function salesPerformance()
    {
        return $this->hasOne(SalesPerformance::class, 'sales_id');
    }

    public function assignmentSkills()
    {
        return $this->hasMany(UserSkill::class, 'user_id');
    }
    // Per-request memoization for the ancestor-chain walks below. Without this, mapping
    // a large list of users through ->admin_parent/->office re-walks and re-lazy-loads
    // the same shared ancestors (siblings under the same team/branch — most rows) over
    // and over, which is what made large-team responses slow. Any node visited by any
    // walk caches its final result, so a sibling's walk that reaches the same node
    // short-circuits immediately instead of repeating the climb.
    protected static array $adminParentCache = [];
    protected static array $officeCache = [];

function getAdminParentAttribute()
{
    if (array_key_exists($this->id, static::$adminParentCache)) {
        return static::$adminParentCache[$this->id];
    }

    $visited = [$this->id];
    $current = $this;
    $result = null;

    while ($current->parent_id) {
        if (array_key_exists($current->id, static::$adminParentCache)) {
            $result = static::$adminParentCache[$current->id];
            break;
        }

        // for not branch get parent
        if(!($current && $current->hasRole('admin') && $current->parent && $current->parent->parent_id==null )){
        $current = $current->parent;
        $visited[] = $current->id;
        }

        if ($current && $current->hasRole('admin') && $current->parent && $current->parent->parent_id==null ) {
            $result = $current;
            break;
        }
    }

    foreach ($visited as $id) {
        static::$adminParentCache[$id] = $result;
    }

    return $result;
}
function getOfficeAttribute()
{
    if (array_key_exists($this->id, static::$officeCache)) {
        return static::$officeCache[$this->id];
    }

    $visited = [$this->id];
    $current = $this;
    $result = null;

    while ($current->parent_id) {
        if (array_key_exists($current->id, static::$officeCache)) {
            $result = static::$officeCache[$current->id];
            break;
        }

        // for not branch get parent
        if(!($current && $current->hasRole('admin') && $current->parent && $current->parent->parent && $current->parent->parent->parent_id==null )){
        $current = $current->parent;
        $visited[] = $current->id;
        }

        if ($current && $current->hasRole('admin') && $current->parent && $current->parent->parent && $current->parent->parent->parent_id==null ) {
            $result = $current;
            break;
        }
    }

    foreach ($visited as $id) {
        static::$officeCache[$id] = $result;
    }

    return $result;
}
 public function getManagerAttribute()
    {
        $current = $this;

        while ($current->parent_id) {
            $current = $current->parent; 

            if ($current && $current->hasRole('manager')) {
                return $current; 
            }
        }

        return null; 
    }

    /**
     * Check if user is in listing team
     */
    public function getIsListingTeamAttribute(): bool
    {
        // Check the user's own flag first — a manager with no parent_id (a top-level
        // manager, nobody above them) never entered the while loop below, so their own
        // listing_team=1 was silently ignored and this always returned false for them.
        if ($this->listing_team == 1) {
            return true;
        }

        $current = $this;

        while ($current->parent_id) {
            $current = $current->parent;

            if ($current && $current->hasRole('manager')) {
                return $current->listing_team == 1;
            }
        }

        return false;
    }

    /**
     * Check if user can approve/reject/convert access requests
     */
    public function canManageAccessRequests(): bool
    {
        // Super Admin and Admin can always manage
        if ($this->hasRole('super_admin') || $this->hasRole('admin')) {
            return true;
        }
        
        // Manager can only manage if in listing team
        if ($this->hasRole('manager')) {
            return $this->listing_team == 1;
        }elseif ($this->hasRole('team_lead')) {
            $manager = $this->getManagerAttribute();
            return $manager && $manager->listing_team == 1;
        }else{
            $manager = $this->getManagerAttribute();
            return $manager && $manager->listing_team != 1 ;
        }

        // Team Lead can always manage
        // if ($this->hasRole('team_lead')) {
        //     return true;
        // }

        // Regular Agent can manage only if their manager is in listing team
        // if ($this->hasRole('agent')) {
        //     $manager = $this->getManagerAttribute();
        //     return $manager && $manager->listing_team != 1;
        // }
         

        return false;
    }


    /**
     * Show the Delete button for a listing — same rule as ListingController::destroy:
     * super_admin, or the `listings-delete` permission plus owner / agent / canEditListings
     * (e.g. a listing-team manager).
     */
    public function canDeleteListing($listing): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }
        if (! $listing || ! $this->checkPermissionTo('listings-delete')) {
            return false;
        }

        return (int) $listing->added_by === (int) $this->id
            || ($listing->agent_id && (int) $listing->agent_id === (int) $this->id)
            || $this->canEditListings($listing->agent_id);
    }

    public function canEditListings($agent): bool
    {      $canAssignAgent=false;
          if ($this->hasAnyRole(['super_admin','admin'])) {
                return true;
            } else {
              $allowedAgentIds = $this->getAllSubordinatesIds();

                if ($agent && in_array($agent, $allowedAgentIds)) {
                    $canAssignAgent = true;
                }
            }
        // Super Admin and Admin can always manage
        if ($this->hasRole('super_admin') || $this->hasRole('admin')) {
            return true;
        }
        
        // Manager can only manage if in listing team shourouq can edit all listings
        if ($this->hasRole('manager')) {
            return $this->listing_team == 1 ;
        }elseif ($this->hasRole('team_lead')) {
            $manager = $this->getManagerAttribute();
            return $manager && $manager->listing_team == 1 && $canAssignAgent;
        }else{
        //   check if owner
            // $manager = $this->getManagerAttribute();
            // return $manager && $manager->listing_team == 1 && $canAssignAgent ;
        }

        // Team Lead can always manage
        // if ($this->hasRole('team_lead')) {
        //     return true;
        // }

        // Regular Agent can manage only if their manager is in listing team
        // if ($this->hasRole('agent')) {
        //     $manager = $this->getManagerAttribute();
        //     return $manager && $manager->listing_team != 1;
        // }
         

        return false;
    }

    /**
     * Check if user can respond to a specific access request
     */
    public function canRespondToAccessRequest(ListingAccessRequest $request): bool
    {
            // A user can never approve/reject their own request.
            if ($this->id === $request->requested_by) {
                return false;
            }

            $subordinatesIds = $this->getAllSubordinatesIds();

    $canAccessHierarchy =
        in_array($request->listing->agent_id, $subordinatesIds) ||
        in_array($request->handled_by, $subordinatesIds);
        
        if($request->request_type=='viewing' && ($request->status == 'pending' || $request->status == 'in_progress')){
             return $this->canManageAccessRequests() || $request->listing->isOwner($this) ||  $this->id == $request->handled_by;
        }
        // First check general permission
        if (!$this->canManageAccessRequests()) {
            return false;
        }

        // Check if user owns the listing
        return $request->listing->isOwnedBy($this) ||  $this->id == $request->handled_by  || $canAccessHierarchy;
    }

    /**
     * Check if user can convert a specific access request
     */
    public function canConvertAccessRequest($request): bool
    {
        if($request->request_type=='viewing' && ($request->status === 'pending'  || $request->status == 'in_progress')){
             return $request->listing->isOwner($this);
        }
        // First check general permission
        if (!$this->canManageAccessRequests()) {
            return false;
        }

        // User can convert if:
        // 1. Request is approved, OR
        // 2. Request is pending AND user owns the listing
        if ($request->status === 'approved') {
            return true;
        }

        if ($request->status === 'pending') {
            return $this->canManageAccessRequests();
        }

        return false;
    }
public function activeAgent()
{
    if ($this->on_vacation && $this->delegate_agent_id) {
        return User::find($this->delegate_agent_id);
    }

    return $this;
}
public function getAvatarUrlAttribute(){
     return $this->avatar ?  asset('storage/'. $this->avatar) : asset('storage/users/user.png');
}

 public function assignedLeads()
    {
        return $this->hasMany(Lead::class, 'responsible_person_id');
    }
      public function createdLeads()
    {
        return $this->hasMany(Lead::class, 'added_by');
    }
    public function employeeProfile()
{
    return $this->hasOne(EmployeeProfile::class);
}

public function isEmployee()
{
    return $this->employeeProfile()->exists();
}

public function getEmployeeDocumentsAttribute()
{
    return $this->employeeProfile?->documents;
}

    public function agentMetric()
    {
        return $this->hasOne(AgentMetric::class);
    }

    public function agentScores()
    {
        return $this->hasMany(AgentScore::class);
    }
    
        public function documentRequests()
    {
        return $this->hasMany(DocumentRequest::class, 'user_id');
    }
    
    public function handledDocumentRequests()
    {
        return $this->hasMany(DocumentRequest::class, 'hr_user_id');
    }

    /**
     * Echo / Pusher private channel (matches `Echo.private('user.{id}')` in the frontend).
     */
    public function receivesBroadcastNotificationsOn($notification = null): string
    {
        return 'user.'.$this->getKey();
    }

    public function scopeUnassignedPool($query)
    {
        return $query->whereNull('parent_id')
            ->whereDoesntHave('roles', fn ($r) => $r->whereIn(
                'name', ['super_admin', 'admin', 'branch_admin', 'manager', 'team_lead']
            ))->where('id', '!=', 1);
    }
}

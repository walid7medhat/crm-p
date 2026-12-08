<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use App\Http\Requests\User\UserRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use App\Notifications\UserStatusUpdated;
use App\Services\NewAgentJoinedNotifier;
use Illuminate\Support\Facades\Mail;
use App\Mail\AccountActivatedMail;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:users-create', ['only' => ['store']]);
        // $this->middleware('permission:users-edit', ['only' => ['update']]);
        $this->middleware('permission:users-delete', ['only' => ['destroy']]);
    }

    /**
     * Get all users with hierarchical structure
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $isPaginated = $request->has('page') || $request->has('per_page');

            // UserResource reads $user->admin_parent / $user->office, which walk the
            // manager chain via $current->parent in a loop (see getAdminParentAttribute()/
            // getOfficeAttribute() in User.php) — without preloading several levels up
            // front, each step lazy-loads its own parent + roles query, turning this into
            // an N+1 across every row on every search (same issue show() already fixes).
            $ancestorChain = [];
            $path = 'parent';
            for ($i = 0; $i < 8; $i++) {
                $ancestorChain[] = "{$path}.roles";
                $path .= '.parent';
            }

            // Start the query
            $query = User::with(array_merge([
                'roles',
                'permissions',
                'addedBy',
                'employeeProfile.companyBranch',
                'employeeProfile.designation',
                'employeeProfile.department',
            ], $ancestorChain))
            // UserResource recursively rebuilds a full nested resource for every entry in
            // `children` — eager-loading it here is what the paginated table doesn't need
            // (it never reads `children`), so skip it there to avoid that blow-up; the
            // legacy full-list consumers (team tree, manager drill-down) still get it.
            ->when(!$isPaginated, fn ($q) => $q->with('children'));
            if(!$request->has('agents') && !$request->has('chat')){

                    // Apply hierarchical filtering based on user role
                 // users-code holders (biometric code managers) need the full list.
                 if (!$user->hasAnyRole(['super_admin','hr']) && $user->id != 30 && !$user->can('users-code')) {

                        // User #33: sees every user in their whole branch, not just their
                        // own subordinates.
                        $ids = $user->id == 33 || $user->hasRole('branch_admin') || $user->hasRole('admin')? $user->getBranchUserIds() : $user->getAllSubordinatesIds();

                            $query->where(function ($q) use ($ids, $user) {
                                $q->whereIn('id', $ids);

                                if ($user->hasRole('branch_admin')) {
                                    $q->orWhereNull('parent_id');
                                }
                            });
                    }
                }

            // Luxvant host: Agents list = Admin Luxvant tree only (no-op on OIA).
            // Applies even for super_admin / hr / users-code, which otherwise see everyone.
            \App\Support\Brand\BrandCrmScope::constrainUsers($query);

            $query->where('id', '!=', auth()->id());

            $directoryStats = null;
            if ($isPaginated) {
                $statsQuery = clone $query;
                $statsQuery->where('id', '!=', 1);
                $directoryStats = $this->directoryAgentStats($statsQuery);
            }

           if ($request->filled('parent_id')) {

                $parent = User::with('children')->find($request->parent_id);

                if ($parent) {
                    $ids = $parent->getAllSubordinatesIds();

                    $query->whereIn('id', $ids);
                }
            }
            // Super Admin can see all users automatically

            // Search filter
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('display_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                       ->orWhereHas('parent', function ($des) use ($search) {
                                   $des->where('name', 'like', "%{$search}%")
                                   ->orWhere('display_name', 'like', "%{$search}%");
                               })
                      ->orWhereHas('employeeProfile', function ($sub) use ($search) {
                          $sub->where('employee_code', 'like', "%{$search}%")
                               ->orWhere('emirates_id_number', 'like', "%{$search}%")
                               ->orWhere('employee_name', 'like', "%{$search}%")
                               ->orWhereHas('department', function ($dept) use ($search) {
                                   $dept->where('name', 'like', "%{$search}%");
                               })
                               ->orWhereHas('designation', function ($des) use ($search) {
                                   $des->where('name', 'like', "%{$search}%");
                               })->orWhereHas('companyBranch', function ($des) use ($search) {
                                   $des->where('name', 'like', "%{$search}%");
                               });
                      });
                });
            }

            // Filter by status
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('employment_status')) {
                $query->whereHas('employeeProfile', function ($profile) use ($request) {
                    $profile->where('employment_status', $request->employment_status);
                });
            }

            if ($request->boolean('exclude_on_leave') || $request->boolean('inactive')) {
                $query->where(function ($q) {
                    $q->whereDoesntHave('employeeProfile')
                        ->orWhereHas('employeeProfile', function ($profile) {
                            $profile->where(function ($status) {
                                $status->whereNull('employment_status')
                                    ->orWhere('employment_status', '!=', 'on_leave');
                            });
                        });
                });
            }

            if ($request->boolean('inactive')) {
                $query->where('status', '!=', 'active');
            }

            if ($request->boolean('online')) {
                $query->whereNotNull('last_login_at')
                    ->where('last_login_at', '>=', now()->subMinutes(15));
            }

            // Filter by role
            if ($request->has('role')) {
                $query->whereHas('roles', function($q) use ($request) {
                    $q->where('name', $request->role);
                });
            }

            if($request->has('agents')){
                  $query->whereHas('listings',function($q){
                            // $q->where('is_active',true)->whereNotIn('status',['converted','draft'])->where('is_archived',false);
                  });
            }

            $query->where('id', '!=', auth()->user()->id);

            $allowedSorts = ['id', 'name', 'last_login_at', 'created_at'];
            $sortBy = in_array($request->get('sort_by'), $allowedSorts, true) ? $request->get('sort_by') : 'created_at';
            $sortDir = strtolower($request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
            $query->orderBy($sortBy, $sortDir);

            // Pagination is opt-in (only when the caller sends page/per_page) so existing
            // consumers that expect the full list back (team tree, activity log filters,
            // manager drill-down) keep working unchanged.
            if ($isPaginated) {
                // The users table (management list) always hides the seed super_admin
                // account — only meaningful once we're actually paginating that list.
                $query->where('id', '!=', 1);

                $perPage = max(1, (int) $request->get('per_page', 10));
                $page = max(1, (int) $request->get('page', 1));
                $paginated = $query->paginate($perPage, ['*'], 'page', $page);

                return ApiResponse::success(
                    UserResource::collection($paginated->items()),
                    'Users retrieved successfully',
                    200,
                    [
                        'current_page' => $paginated->currentPage(),
                        'per_page' => $paginated->perPage(),
                        'total' => $paginated->total(),
                        'last_page' => $paginated->lastPage(),
                        'stats' => $directoryStats,
                    ]
                );
            }

            $users = $query->get();

            return ApiResponse::success(
                UserResource::collection($users),
                'Users retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve users: ' . $e->getMessage());
        }
    }

    /**
     * Unfiltered directory counts for the agents list cards.
     * On leave is counted first so the four numbers still add up to the total.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return array{total: int, active: int, on_leave: int, inactive: int}
     */
    private function directoryAgentStats($query): array
    {
        $notOnLeave = function ($q) {
            $q->whereDoesntHave('employeeProfile')
                ->orWhereHas('employeeProfile', function ($profile) {
                    $profile->where(function ($status) {
                        $status->whereNull('employment_status')
                            ->orWhere('employment_status', '!=', 'on_leave');
                    });
                });
        };

        $total = (clone $query)->count();
        $onLeave = (clone $query)->whereHas('employeeProfile', function ($profile) {
            $profile->where('employment_status', 'on_leave');
        })->count();
        $active = (clone $query)->where('status', 'active')->where($notOnLeave)->count();

        return [
            'total' => $total,
            'active' => $active,
            'on_leave' => $onLeave,
            'inactive' => max(0, $total - $active - $onLeave),
        ];
    }

    public function permissions(User $user): JsonResponse
{
    try {
        \App\Support\Brand\BrandIsolation::ensureUserBelongsOrNotFound($user);
        $permissions = $user->getAllPermissions(); // من spatie/permission

        // is_direct: granted to this user directly (revocable) rather than through a role.
        $directIds = $user->getDirectPermissions()->pluck('id');
        $permissions->each(fn ($permission) => $permission->setAttribute('is_direct', $directIds->contains($permission->id)));

        return ApiResponse::success(
            $permissions,
            'User permissions retrieved successfully'
        );
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to retrieve user permissions: ' . $e->getMessage());
    }
}

    /**
     * Grant extra permissions directly to a user, on top of whatever their
     * role already gives them. Super admin only, additive (never revokes an
     * existing direct or role-inherited permission) — the frontend only
     * offers permissions the user doesn't already effectively have.
     */
    public function assignPermissions(Request $request, User $user): JsonResponse
    {
        try {
            \App\Support\Brand\BrandIsolation::ensureUserBelongsOrNotFound($user);
            if (! Auth::user()?->hasRole('super_admin') && Auth::id() != 33) {
                return ApiResponse::error('Only super admins can assign permissions directly to a user', 403);
            }

            $validated = $request->validate([
                'permissions' => 'required|array|min:1',
                'permissions.*' => 'string|exists:permissions,name',
            ]);

            $user->givePermissionTo($validated['permissions']);

            return ApiResponse::success(
                new UserResource($user->load('roles', 'permissions')),
                'Permissions assigned successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to assign permissions: ' . $e->getMessage());
        }
    }

    /**
     * Remove a permission granted directly to a user. Super admin only. Permissions
     * that come from a role can't be removed per user, only through the role itself.
     */
    public function revokePermission(User $user, string $permission): JsonResponse
    {
        try {
            \App\Support\Brand\BrandIsolation::ensureUserBelongsOrNotFound($user);
            if (! Auth::user()?->hasRole('super_admin')) {
                return ApiResponse::error('Only super admins can remove permissions from a user', 403);
            }

            if (! $user->getDirectPermissions()->contains('name', $permission)) {
                return ApiResponse::error('This permission was not added directly to this user', 422);
            }

            $user->revokePermissionTo($permission);

            return ApiResponse::success(null, 'Permission removed successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to remove permission: ' . $e->getMessage());
        }
    }

    /**
     * Bulk actions on the users list — super admin only. Each user is handled on
     * its own; users that can't be changed are returned in `skipped` (with a
     * reason) instead of failing the whole batch.
     *
     *   POST /api/users/bulk-action
     *   { user_ids: int[], action: assign_role|assign_permissions|activate|deactivate,
     *     role_id?: int, permissions?: string[] }
     */
    public function bulkAction(Request $request): JsonResponse
    {
        if (! Auth::user()?->hasRole('super_admin')) {
            return ApiResponse::error('Only super admins can run bulk actions on users', 403);
        }

        $validated = $request->validate([
            'user_ids' => 'required|array|min:1|max:500',
            'user_ids.*' => 'integer',
            'action' => 'required|in:assign_role,assign_permissions,activate,deactivate',
            'role_id' => 'required_if:action,assign_role|nullable|integer|exists:roles,id',
            'permissions' => 'required_if:action,assign_permissions|nullable|array|min:1',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $action = $validated['action'];
        $role = $action === 'assign_role' ? Role::find($validated['role_id']) : null;

        $users = User::whereIn('id', array_unique($validated['user_ids']))->get();
        $done = [];
        $skipped = [];
        $skip = function (User $u, string $reason) use (&$skipped) {
            $skipped[] = ['id' => $u->id, 'name' => $u->name, 'reason' => $reason];
        };

        foreach ($users as $user) {
            try {
                if ((int) $user->id === 1) {
                    $skip($user, 'Main super admin account cannot be changed');
                    continue;
                }

                switch ($action) {
                    case 'assign_role':
                        // Same as the edit form: the chosen role replaces the current one.
                        $user->syncRoles([$role->name]);
                        break;

                    case 'assign_permissions':
                        $user->givePermissionTo($validated['permissions']);
                        break;

                    case 'activate':
                    case 'deactivate':
                        $newStatus = $action === 'activate' ? 'active' : 'in_active';
                        if ($user->status === $newStatus) {
                            $skip($user, 'Already ' . ($newStatus === 'active' ? 'active' : 'inactive'));
                            continue 2;
                        }
                        $user->status = $newStatus;
                        $user->save();
                        if ($newStatus === 'active') {
                            Mail::to($user->email)->queue(new AccountActivatedMail($user->email, $user->name, $user));
                        }
                        break;
                }

                $done[] = $user->id;
            } catch (\Throwable $e) {
                $skip($user, $e->getMessage());
            }
        }

        foreach (array_diff(array_map('intval', $validated['user_ids']), $users->pluck('id')->all()) as $missingId) {
            $skipped[] = ['id' => $missingId, 'name' => null, 'reason' => 'User not found'];
        }

        return ApiResponse::success([
            'done' => $done,
            'skipped' => $skipped,
        ], count($done) . ' user(s) updated' . ($skipped ? ', ' . count($skipped) . ' skipped' : ''));
    }


 public function getUsersWithChildren(Request $request)
    {
        try {
            $users = User::with([
                'roles',
                'permissions',
                'parent' => function($query) {
                    $query->select('id', 'name', 'email');
                },
                'children' => function($query) {
                    $query->withCount('children')
                          ->with('roles');
                }
            ])
            ->withCount('children')
            // ->where('status', 'active')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar' => $user->avatar ? asset('storage/'. $user->avatar) : null,
                    'status' => $user->status,
                    'parent_id' => $user->parent_id,
                    'parent_name' => $user->parent?->name,
                    'role_name' => $user->roles->first()?->name,
                    'role_id' => $user->roles->first()?->id,
                    'team_members_count' => $user->children_count,
                    'last_login_at' => $user->last_login_at,
                    'created_at' => $user->created_at,
                    'children' => $user->children->map(function ($child) {
                        return [
                            'id' => $child->id,
                            'name' => $child->name,
                            'email' => $child->email,
                            'role_name' => $child->roles->first()?->name,
                            'avatar' => $child->avatar ? asset('storage/'. $child->avatar) : null,
                            'status' => $child->status,
                            'team_members_count' => $child->children_count,
                            'last_login_at' => $child->last_login_at,
                        ];
                    })
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $users,
                'message' => 'Users with children retrieved successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Users with Children Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve users with children'
            ], 500);
        }
    }

    /**
     * Create a new user
     */
    public function store(UserRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            // Handle avatar upload
            if ($request->hasFile('avatar')) {
                $avatar = $request->file('avatar');
                $avatarPath = \App\Support\Brand\BrandIsolation::storeInDirectory($avatar, "users/avatars");
                $data['avatar'] = $avatarPath;
            }

            // Hash password
            if (isset($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            }

            // Set parent_id and created_by
            $data['parent_id'] = $data['parent_id'] ?? Auth::id();
            $data['added_by'] = Auth::id();

            // إزالة role_id من البيانات علشان مايتحطش في الداتابيز
            unset($data['role_id']);

            // Create user
            $user = User::create($data);

            // Assign role if provided
            if ($request->has('role_id')) {
                $role = Role::find($request->role_id);
                if ($role) {
                    $user->assignRole($role);
                }
            }

            // Default Leads/Deals visibility: everyone gets it unless they land under a
            // listing_team=1 manager's org (User::is_listing_team walks the parent chain).
            // Never blocks user creation if this fails for any reason.
            if (! $user->is_listing_team) {
                try {
                    $user->givePermissionTo('show-leads');
                } catch (\Throwable $e) {
                    \Log::warning('Failed to grant show-leads permission to new user', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $user->load(['roles', 'parent']);

            // "<name> joined the CRM" for super admins, their admins and branch admins
            NewAgentJoinedNotifier::notify($user, Auth::id());

            return ApiResponse::success(
                new UserResource($user),
                'User created successfully',
                201
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to create user: ' . $e->getMessage());
        }
    }


    /**
     * Get a single user with hierarchical access control
     */
public function show(User $user): JsonResponse
{
    try {
        if (! Auth::check()) {
            return ApiResponse::error('Unauthenticated', 401);
        }

        // Company membership: Luxvant must not load OIA-only user metadata by ID.
        // Auth itself is unaffected (User has no global BrandOwned read scope).
        if (! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
            return ApiResponse::error('User not found', 404);
        }

        // getOfficeAttribute()/getAdminParentAttribute() (used by UserResource) walk the
        // manager chain via $current->parent in a loop — without preloading several levels
        // up front, each step lazy-loads its own parent + roles query, turning a single
        // request into 10-20+ sequential queries for a deep hierarchy. Preload the chain.
        $ancestorChain = [];
        $path = 'parent';
        for ($i = 0; $i < 8; $i++) {
            $ancestorChain[] = "{$path}.roles";
            $path .= '.parent';
        }

        $user->load(array_merge([
            'roles',
            'addedBy',
            'employeeProfile.companyBranch',
            'employeeProfile.designation',
            'employeeProfile.department',
        ], $ancestorChain));

        // Profile popups: "Reports To" = direct parent, "Manager" = nearest user above
        // with the manager role (walks the chain preloaded above — no extra queries).
        // Only here, not in UserResource, which is also used for long user lists.
        $manager = null;
        $current = $user->parent;
        for ($i = 0; $current && $i < 8; $i++) {
            if ($current->roles->contains('name', 'manager')) {
                $manager = $current;
                break;
            }
            $current = $current->parent;
        }
        $parent = $user->parent;

        return ApiResponse::success(
            array_merge((new UserResource($user))->resolve(request()), [
                'reports_to' => $parent ? [
                    'id' => $parent->id,
                    'name' => User::resolveDisplayName($parent),
                    'role' => UserResource::formatRoleLabel($parent->roles->first()?->name),
                    'avatar' => $parent->avatar ? asset('storage/' . $parent->avatar) : null,
                ] : null,
                'manager' => $manager ? [
                    'id' => $manager->id,
                    'name' => User::resolveDisplayName($manager),
                    'role' => UserResource::formatRoleLabel($manager->roles->first()?->name),
                    'avatar' => $manager->avatar ? asset('storage/' . $manager->avatar) : null,
                ] : null,
            ]),
            'User retrieved successfully'
        );
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to retrieve user: ' . $e->getMessage());
    }
}


    /**
     * Update a user with hierarchical access control
     */
    public function update(UserRequest $request, User $user): JsonResponse
    {
        try {
            if (! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
                return ApiResponse::error('User not found', 404);
            }

            $currentUser = Auth::user();

            // Check hierarchical access
            if (!$this->canAccessUser($currentUser, $user)) {
                return ApiResponse::error('Access denied', 403);
            }

            $data = $request->validated();
                if (!$currentUser->hasRole(['super_admin', 'admin'])) {
                        unset($data['status']);

                }

            // On update, the submitted name is stored as the display name only;
            // the real `name` column is never changed here.
            if (array_key_exists('name', $data)) {
                $data['display_name'] = $data['name'];
                unset($data['name']);
            }
            // Handle avatar upload
            if ($request->hasFile('avatar')) {
                // Delete old avatar
                if ( $user->getRawOriginal('avatar') &&     $user->getRawOriginal('avatar') !== 'users/user.png' &&     \App\Support\Brand\BrandStorage::diskHolding($user->avatar) !== null) {
                    \App\Support\Brand\BrandIsolation::deletePublicPath($user->avatar);
                }

                // Store new avatar
                $avatar = $request->file('avatar');
                $avatarPath = \App\Support\Brand\BrandIsolation::storeInDirectory($avatar, "users/avatars");
                $data['avatar'] = $avatarPath;
            }

            // Hash password if provided
            if (isset($data['password']) && $data['password']) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            unset($data['role_id']);

            // Update role if provided and user has permission
            if ($request->has('role_id') && $currentUser->can('roles-assign')) {
                $role = Role::where('id',$request->role_id)->first();
                if ($role) {

                    // استبدال الدور القديم بالجديد (هذا ما يبدو أنك تريده)
                    $user->syncRoles([$role->name]);

                    // أو إذا كنت تريد الاحتفاظ بالأدوار القديمة وإضافة الجديد
                    // $user->assignRole($role->name);
                }
            }
            $user->update($data);
            $user->load(['roles', 'parent']);

            return ApiResponse::success(
                new UserResource($user),
                'User updated successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to update user: ' . $e->getMessage());
        }
    }

    /**
     * Delete a user with hierarchical access control
     */
    public function destroy(User $user): JsonResponse
    {
        try {
            if (! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
                return ApiResponse::error('User not found', 404);
            }

            $currentUser = Auth::user();

            // Check hierarchical access
            if (!$this->canAccessUser($currentUser, $user)) {
                return ApiResponse::error('Access denied', 403);
            }

            // Prevent users from deleting themselves
            if ($user->id === $currentUser->id) {
                return ApiResponse::error('You cannot delete your own account', 422);
            }

            // Prevent deletion of users with team members
            if ($user->children()->exists()) {
                return ApiResponse::error('Cannot delete user with team members. Please reassign team members first.', 422);
            }

            // Delete avatar if exists
            if ( $user->getRawOriginal('avatar') &&     $user->getRawOriginal('avatar') !== 'users/user.png' &&     \App\Support\Brand\BrandStorage::diskHolding($user->avatar) !== null) {
                \App\Support\Brand\BrandIsolation::deletePublicPath($user->avatar);
            }

            $user->delete();

            return ApiResponse::success(null, 'User deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete user: ' . $e->getMessage());
        }
    }

    /**
     * Get available managers for hierarchical structure
     */
    public function getAvailableManagers(): JsonResponse
    {
        try {
            $user = Auth::user();

            $query = User::whereHas('roles', function($q) {
                $q->whereIn('name', ['super_admin','admin', 'manager', 'team_lead', 'hr','branch_admin']);
            })->where('status', 'active');

            // Apply hierarchical filtering
            if ($user->hasRole('manager')) {
                $query->where(function($q) use ($user) {
                    $q->where('id', $user->id)
                      ->orWhere('parent_id', $user->id);
                });
            } elseif ($user->hasRole('team_lead')) {
                $query->where('id', $user->id);
            }
            // Super Admin can see all managers

            $managers = $query->get(['id', 'name', 'email']);

            return ApiResponse::success(
                $managers,
                'Available managers retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve managers: ' . $e->getMessage());
        }
    }

    /**
     * Get user statistics with hierarchical filtering
     */
    public function getStatistics(): JsonResponse
    {
        try {
            $user = Auth::user();

            $query = User::query();

            // Apply hierarchical filtering
            if ($user->hasRole('sales')) {
                $query->where('id', $user->id);
            } elseif ($user->hasRole('team_lead')) {
                $query->where(function($q) use ($user) {
                    $q->where('id', $user->id)
                      ->orWhere('parent_id', $user->id);
                });
            } elseif ($user->hasRole('manager')) {
                $query->where(function($q) use ($user) {
                    $q->where('id', $user->id)
                      ->orWhere('parent_id', $user->id)
                      ->orWhereHas('parent', function($parentQuery) use ($user) {
                          $parentQuery->where('parent_id', $user->id);
                      });
                });
            }

            $totalUsers = $query->count();
            $activeUsers = $query->where('status', 'active')->count();
            $inactiveUsers = $query->where('status', 'in_active')->count();
            $blockedUsers = $query->where('status', 'blocked')->count();

            $stats = [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'inactive_users' => $inactiveUsers,
                'blocked_users' => $blockedUsers,
                'active_percentage' => $totalUsers > 0 ? round(($activeUsers / $totalUsers) * 100, 2) : 0,
            ];

            return ApiResponse::success(
                $stats,
                'Users statistics retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve users statistics: ' . $e->getMessage());
        }
    }

    /**
     * Get team members for a user (direct children only)
     */
    public function getTeamMembers(User $user): JsonResponse
    {
        try {
            if (! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
                return ApiResponse::error('User not found', 404);
            }

            $currentUser = Auth::user();

            // Check hierarchical access
            if (!$this->canAccessUser($currentUser, $user)) {
                return ApiResponse::error('Access denied', 403);
            }

            $teamMembers = $user->children()
                ->with([
                    'roles',
                    'parent.roles',
                    'addedBy',
                    'employeeProfile.companyBranch',
                    'employeeProfile.designation',
                    'employeeProfile.department',
                ])
                ->orderBy('created_at', 'desc')
                ->get();

            return ApiResponse::success(
                UserResource::collection($teamMembers),
                'Team members retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve team members: ' . $e->getMessage());
        }
    }

    /**
     * Get ALL team members under a user (full hierarchy: team leads + sales + etc.)
     * Returns a flat list of every user who reports to this user, at any level.
     */
    public function getTeamMembersRecursive(Request $request, User $user): JsonResponse
    {
        try {
            if (! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
                return ApiResponse::error('User not found', 404);
            }

            $currentUser = Auth::user();

            if (!$this->canAccessUser($currentUser, $user)) {
                return ApiResponse::error('Access denied', 403);
            }

            // $descendantIds = ($user->hasRole('super_admin') || $user->hasRole('admin'))
            //     ? User::where('id', '!=', $user->id)->orderBy('created_at', 'desc')->pluck('id')->toArray()
            //     : $this->collectDescendantIds($user->id);
             if (!$currentUser->hasRole('super_admin') && $currentUser->id != 30) {

                    if ($currentUser->id == 33 || $currentUser->hasRole('branch_admin') || $currentUser->hasRole('admin')) {
                        $descendantIds = $currentUser->getBranchUserIds();

                        // branch_admin also sees users with no parent (orphans), e.g. imported users
                        if ($currentUser->hasRole('branch_admin')) {
                            $orphanIds = User::query()
                                ->whereDoesntHave('parent')
                                ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'super_admin'))
                                ->orderBy('created_at', 'desc')
                                ->pluck('id')
                                ->toArray();

                            $descendantIds = array_values(array_unique(array_merge($descendantIds, $orphanIds)));
                        }
                    } else {
                        $descendantIds = $currentUser->getAllSubordinatesIds();
                    }
                } else {
                    $descendantIds = User::where('id', '!=', $currentUser->id)->orderBy('created_at', 'desc')->pluck('id')->toArray();
                }
            $total = count($descendantIds);

            if ($total === 0) {
                return ApiResponse::success([], 'Team members retrieved successfully', 200, [
                    'total' => 0,
                    'per_page' => 0,
                    'current_page' => 1,
                    'has_more' => false,
                ]);
            }

            $perPage = max(1, (int) $request->query('per_page', 6));
            $page = max(1, (int) $request->query('page', 1));
            $pageIds = array_slice($descendantIds, ($page - 1) * $perPage, $perPage);

            $teamMembers = User::whereIn('id', $pageIds)
                ->with([
                    'roles',
                    'parent.roles',
                    'addedBy',
                    'employeeProfile.companyBranch',
                    'employeeProfile.designation',
                    'employeeProfile.department',
                ])
                ->get()
                ->sortBy(function ($u) use ($pageIds) {
                    $pos = array_search($u->id, $pageIds);
                    return $pos !== false ? $pos : 9999;
                })
                ->values();

            return ApiResponse::success(
                UserResource::collection($teamMembers),
                'Team members retrieved successfully',
                200,
                [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $page,
                    'has_more' => ($page * $perPage) < $total,
                ]
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve team members: ' . $e->getMessage());
        }
    }

    /**
     * Collect all descendant user IDs (everyone under this user, any depth).
     */
    private function collectDescendantIds(int $parentId): array
    {
        $ids = [];
        $queue = User::where('parent_id', $parentId)->pluck('id')->toArray();
        while (!empty($queue)) {
            $ids = array_merge($ids, $queue);
            $queue = User::whereIn('parent_id', $queue)->pluck('id')->toArray();
        }
        return $ids;
    }

    /**
     * Check if current user can access target user based on hierarchy
     */
    private function canAccessUser(User $currentUser, User $targetUser): bool
    {
        // Cross-brand: never treat another company's user as accessible (no existence leak via 403).
        if (! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($targetUser)) {
            return false;
        }

        // Super Admin can access all users
        if ($currentUser->hasRole('hr') || $currentUser->hasRole('admin') || $currentUser->hasRole('super_admin') ||$currentUser->hasRole('branch_admin')) {
            return true;
        }

        // Users can always access themselves
        if ($currentUser->id === $targetUser->id) {
            return true;
        }

        // Check hierarchical access based on roles
        if ($currentUser->hasRole('manager')) {
            // Sales Manager can access their direct reports and their reports
            return $this->isInUserHierarchy($currentUser, $targetUser);
        } elseif ($currentUser->hasRole('team_lead')) {
            // Team Leader can access their direct reports
            return $targetUser->parent_id === $currentUser->id;
        } elseif ($currentUser->hasRole('sales')) {
            // Sales agents can only access themselves
            return false;
        }

        return false;
    }

    /**
     * Check if target user is in current user's hierarchy
     */
    private function isInUserHierarchy(User $currentUser, User $targetUser): bool
        {
            return User::where(function($q) use ($currentUser) {
                $q->where('id', $currentUser->id)
                ->orWhere('parent_id', $currentUser->id)
                ->orWhereHas('parent', function($parentQuery) use ($currentUser) {
                    $parentQuery->where('parent_id', $currentUser->id);
                });
            })->where('id', $targetUser->id)->exists();
        }
     public function getOnlineUsers(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            // Start the query
            $query = User::with(['roles', 'parent'])
                ->where('status', 'active')
                ->whereNotNull('last_login_at')
                ->where('last_login_at', '>=', Carbon::now()->subMinutes(15));

            // Apply hierarchical filtering based on user role
            if ($user->hasRole('sales')) {
                $query->where('id', $user->id);
            } elseif ($user->hasRole('team_lead')) {
                $query->where(function($q) use ($user) {
                    $q->where('id', $user->id)
                      ->orWhere('parent_id', $user->id);
                });
            } elseif ($user->hasRole('manager')) {
                $query->where(function($q) use ($user) {
                    $q->where('id', $user->id)
                      ->orWhere('parent_id', $user->id)
                      ->orWhereHas('parent', function($parentQuery) use ($user) {
                          $parentQuery->where('parent_id', $user->id);
                      });
                });
            }
            // Super Admin can see all online users

            $onlineUsers = $query->orderBy('last_login_at', 'desc')->get();

            return ApiResponse::success(
                UserResource::collection($onlineUsers),
                'Online users retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve online users: ' . $e->getMessage());
        }
    }

    /**
     * Get users login activity (last 24 hours, 7 days, etc.)
     */
    public function getLoginActivity(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $timeRange = $request->get('range', '24h'); // 24h, 7d, 30d

            $startDate = match($timeRange) {
                '7d' => Carbon::now()->subDays(7),
                '30d' => Carbon::now()->subDays(30),
                default => Carbon::now()->subHours(24),
            };

            $query = User::with(['roles', 'parent'])
                ->where('status', 'active')
                ->whereNotNull('last_login_at')
                ->where('last_login_at', '>=', $startDate);

            // Apply hierarchical filtering
            if ($user->hasRole('sales')) {
                $query->where('id', $user->id);
            } elseif ($user->hasRole('team_lead')) {
                $query->where(function($q) use ($user) {
                    $q->where('id', $user->id)
                      ->orWhere('parent_id', $user->id);
                });
            } elseif ($user->hasRole('manager')) {
                $query->where(function($q) use ($user) {
                    $q->where('id', $user->id)
                      ->orWhere('parent_id', $user->id)
                      ->orWhereHas('parent', function($parentQuery) use ($user) {
                          $parentQuery->where('parent_id', $user->id);
                      });
                });
            }

            $loginActivity = $query->orderBy('last_login_at', 'desc')->get();

            $stats = [
                'total_logins' => $loginActivity->count(),
                'time_range' => $timeRange,
                'start_date' => $startDate,
                'users' => UserResource::collection($loginActivity)
            ];

            return ApiResponse::success(
                $stats,
                'Login activity retrieved successfully'
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve login activity: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:active,in_active,blocked',
            ]);

            $user = User::find($id);

            if (!$user || ! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                ], 404);
            }

            if ($user->id == 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot update super admin status',
                ], 403);
            }

            $currentUser = Auth::user();

            if (!$currentUser ||
                !$currentUser->hasRole([
                    'super_admin',
                    'admin',
                    'branch_admin',
                ])) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update user status',
                ], 403);
            }

            // Remember the previous status.
            $wasActive = $user->status === 'active';
            $newStatus = $validated['status'];

            // Update the database first.
            $user->status = $newStatus;
            $user->save();

            // Send the email only when the user transitions to active.
            if ($newStatus === 'active' && !$wasActive) {
                Mail::to($user->email)->queue(
                    new AccountActivatedMail(
                        $user->email,
                        $user->name,
                        $user
                    )
                );
            }

            $user->load(['roles', 'parent']);

            return response()->json([
                'success' => true,
                'message' => 'User status updated successfully',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => $user->status,
                    'role_name' => $user->roles->first()?->name
                        ?? 'Unknown Role',
                    'parent_name' => $user->parent?->name,
                ],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Throwable $e) {
            \Log::error('Error updating user status', [
                'user_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update user status',
                'error' => config('app.debug')
                    ? $e->getMessage()
                    : 'Internal server error',
            ], 500);
        }
    }

 public function getByRole($role, Request $request): JsonResponse
{
    try {
        $validRoles = ['manager', 'team_lead', 'sales'];

        if (!in_array($role, $validRoles)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid role'
            ], 400);
        }

        $users = User::role($role)
            ->where('status', 'active')
            ->select('id', 'name', 'email', 'parent_id')
            ->orderBy('name')
            ->get()
            ->map(function ($user) use ($role) {
                $userData = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role
                ];

                // للـ Team Leads نضيف manager_id
                if ($role === 'team_lead') {
                    $userData['manager_id'] = $user->parent_id;
                }

                return $userData;
            });

        return response()->json([
            'success' => true,
            'message' => 'Users retrieved successfully',
            'data' => $users
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to retrieve users: ' . $e->getMessage()
        ], 500);
    }
}

public function updateBiometricCode(Request $request, $id)
{
    $request->validate([
        'biometric_code' => [
            'nullable',
            'string',
            'max:50',
            Rule::unique('users', 'biometric_code')->ignore($id),
        ]
    ]);

    $user = User::find($id);
    if (!$user || ! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
        return response()->json(['message' => 'User not found'], 404);
    }

    if (!auth()->user()->can('users-code')) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    $user->biometric_code = $request->biometric_code;
    $user->save();

    return response()->json([
        'message' => 'Biometric code updated',
        'data' => $user
    ]);
}

/**
 * Data-hygiene report: every user whose email is NOT on the @oiaproperties.com
 * domain, flagged when another user (on any domain) shares the same name —
 * with each side's listings/leads counts so it's obvious which account is the
 * "real" one to keep. Admin/super_admin only (enforced in routes/api.php).
 */
public function nonOiaDuplicateReport(Request $request): JsonResponse
{
    $users = User::select('id', 'name', 'display_name', 'email', 'status', 'created_at')
        ->orderBy('name')
        ->get();

    $normalize = function (?string $name): string {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($name ?? '')));
    };

    // Group by first+last name token instead of the exact full string — a shortened
    // name ("Pasant onsy") and the full legal name ("Pasant Yousry Mohamed Onsy")
    // never match on exact string equality, but share the same first/last token.
    $nameKey = function (?string $name) use ($normalize): ?string {
        $tokens = array_values(array_filter(explode(' ', $normalize($name)), fn ($t) => $t !== ''));
        if (empty($tokens)) return null;
        return $tokens[0] . '|' . $tokens[count($tokens) - 1];
    };

    $listingCounts = \DB::table('listings')
        ->select('agent_id', \DB::raw('COUNT(*) as c'))
        ->whereNotNull('agent_id')
        ->groupBy('agent_id')
        ->pluck('c', 'agent_id');

    $leadResponsibleCounts = \DB::table('leads')
        ->select('responsible_person_id', \DB::raw('COUNT(*) as c'))
        ->whereNotNull('responsible_person_id')
        ->groupBy('responsible_person_id')
        ->pluck('c', 'responsible_person_id');

    $leadAddedCounts = \DB::table('leads')
        ->select('added_by', \DB::raw('COUNT(*) as c'))
        ->whereNotNull('added_by')
        ->groupBy('added_by')
        ->pluck('c', 'added_by');

    $summarize = function ($user) use ($listingCounts, $leadResponsibleCounts, $leadAddedCounts) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'status' => $user->status,
            'listings_count' => (int) ($listingCounts[$user->id] ?? 0),
            'leads_responsible_count' => (int) ($leadResponsibleCounts[$user->id] ?? 0),
            'leads_added_count' => (int) ($leadAddedCounts[$user->id] ?? 0),
            'created_at' => optional($user->created_at)->toDateTimeString(),
        ];
    };

    // Group ALL users by first+last name token so a non-oia user's duplicate can be
    // found even when the "real" counterpart is on @oiaproperties.com and/or uses a
    // shortened version of the full name.
    $byName = [];
    foreach ($users as $user) {
        $key = $nameKey($user->name);
        if ($key === null) continue;
        $byName[$key][] = $user;
    }

    $rows = [];
    foreach ($users as $user) {
        $email = mb_strtolower($user->email ?? '');
        if ($email === '' || str_ends_with($email, '@'.(\App\Rules\BrandEmailDomain::domain() ?? 'oiaproperties.com'))) {
            continue;
        }

        $key = $nameKey($user->name);
        $group = $key !== null ? ($byName[$key] ?? [$user]) : [$user];
        $isDuplicate = count($group) > 1;
        $duplicateMatches = $isDuplicate
            ? array_values(array_map($summarize, array_filter($group, fn ($u) => $u->id !== $user->id)))
            : [];

        $rows[] = array_merge($summarize($user), [
            'is_duplicate' => $isDuplicate,
            'duplicate_matches' => $duplicateMatches,
        ]);
    }

    return response()->json([
        'success' => true,
        'data' => [
            'total_users' => $users->count(),
            'non_oia_count' => count($rows),
            'duplicate_count' => count(array_filter($rows, fn ($r) => $r['is_duplicate'])),
            'rows' => $rows,
        ],
    ]);
}
public function updateAbsentEmail(Request $request, $id): JsonResponse
{
    if (!auth()->user()->can('users-absent-email')) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $validated = $request->validate([
        'receive_absent_email' => 'required|boolean',
    ]);

    $user = User::find($id);
    if (!$user || ! \App\Support\Brand\BrandIsolation::userBelongsToCurrentBrand($user)) {
        return response()->json(['success' => false, 'message' => 'User not found'], 404);
    }
    $user->receive_absent_email = $validated['receive_absent_email'];
    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Absence email setting updated',
        'data' => [
            'id' => $user->id,
            'receive_absent_email' => $user->receive_absent_email,
        ],
    ]);
}
}
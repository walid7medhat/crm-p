<?php

namespace App\Http\Resources\User;

use App\Models\User;
use App\Services\Auth\LoginLocationUpdate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public static function formatRoleLabel(?string $role): ?string
    {
        if ($role === null || $role === '') {
            return null;
        }

        return ucwords(str_replace('_', ' ', $role));
    }

    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'name'       => User::resolveDisplayName($this->resource),
            'display_name' => $this->display_name,
            'email'      => $this->email,
            'phone'      => $this->phone ?? null,
            'commission_percentage' => $this->commission_percentage !== null ? (float) $this->commission_percentage : null,
            'avatar' => $this->avatar ?  asset('storage/'. $this->avatar) : null,
            'background_id' => $this->background_id,
            'background_url' => $this->background_url,
              'status' => $this->status,
            'employment_status' => $this->employeeProfile?->employment_status,
             'parent_id' => $this->parent_id,
            'parent_name' => User::resolveDisplayName($this->parent),
            'parent_role' => static::formatRoleLabel($this->parent?->roles->first()?->name),
             'parent_avatar' => $this->parent && $this->parent->avatar ?  asset('storage/'. $this->parent->avatar) : null,
            'admin_parent_name' => static::formatRoleLabel($this->admin_parent?->name),
            'office_name' => static::formatRoleLabel($this->office?->name),
            'admin_parent_id'=>$this->admin_parent?->id,
            'added_by' => $this->added_by,
            'added_by_name' => User::resolveDisplayName($this->addedBy),
            'role_name' => static::formatRoleLabel($this->roles->first()?->name),
           'role_id' => $this->roles->first()?->id,
            'roles' => $this->whenLoaded('roles', function () {
                return $this->roles->pluck('name');
            }),
            'permissions' => $this->whenLoaded('permissions', function () {
                return $this->getAllPermissions()->pluck('name');
            }),
            'created_at' => $this->created_at?->format('Y-m-d H:i'),
            'last_login_at' => $this->last_login_at,
            ...$this->locationFieldsForViewer(),
              // Hierarchical data
            'team_members_count' => $this->relationLoaded('children')
                ? $this->children->count()
                : (int) ($this->children_count ?? 0),
            'can_login' => $this->status === 'active',
            
            // Relationships
            'parent' => new UserResource($this->whenLoaded('parent')),
            'children' => UserResource::collection($this->whenLoaded('children')),
            'addedBy' => new UserResource($this->whenLoaded('addedBy')),
            'is_listing_team'=>($this->is_listing_team ) || (auth()->check() &&(auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('admin'))),
            // Dubai branch_admin approves Dubai listings → menus show "Need Approval Listings".
            // On Luxvant: its admins / branch admins approve all Luxvant listings.
            'is_dubai_listing_approver' => ($this->roles->contains('name', 'branch_admin')
                    && app(\App\Services\Listing\ListingApprovalPolicy::class)->isDubaiApprover($this->resource))
                || (! $this->roles->contains('name', 'super_admin')
                    && app(\App\Services\Listing\ListingApprovalPolicy::class)->isLuxvantAdminApprover($this->resource)),
            'biometric_code'=>$this->biometric_code,
            'branch' => $this->employeeProfile?->companyBranch?->name
                ?: User::resolveDisplayName($this->admin_parent),
            // Employee-profile designation, falling back to the role label.
            'position' => $this->employeeProfile?->designation?->name
                ?: static::formatRoleLabel($this->roles->first()?->name),
            'department' => $this->employeeProfile?->department?->name
                ?: User::resolveDisplayName($this->office),
            'joining_date' => $this->employeeProfile?->joining_date,
            'receive_absent_email' => (bool) $this->receive_absent_email,
            ...$this->leadPoolFieldsForSelf(),
            'can_owner_pulse' => $this->ownerPulseForSelf(),
        ];
    }

    /**
     * True for every super admin and the configured activity-update user.
     * Null on other users' records so directory payloads stay unchanged.
     */
    private function ownerPulseForSelf(): ?bool
    {
        $viewerId = auth()->id();
        if ($viewerId !== null && (int) $viewerId !== (int) $this->id) {
            return null;
        }

        return \App\Support\OwnerPulse\OwnerPulseAccess::allows($this->resource);
    }

    /**
     * Lead Pool Settings flags (may this user see the Lead Pool / manage others' access).
     * Only for the user's own record (login, /me) — skipped in user lists, so they don't
     * run a permission check per row. The frontend treats null as "unknown".
     *
     * @return array<string, bool|null>
     */
    private function leadPoolFieldsForSelf(): array
    {
        $viewerId = auth()->id();
        if ($viewerId !== null && (int) $viewerId !== (int) $this->id) {
            return ['lead_pool_enabled' => null, 'can_manage_lead_pool' => null];
        }

        $service = app(\App\Services\LeadPoolAssignmentService::class);

        return [
            'lead_pool_enabled' => $service->isEnabledFor($this->resource),
            'can_manage_lead_pool' => $service->canManageSettings($this->resource),
        ];
    }

    /**
     * Device location is Super Admin only (UI and API). Other roles receive nulls.
     *
     * @return array<string, mixed>
     */
    private function locationFieldsForViewer(): array
    {
        $viewer = auth()->user();
        $allowed = $viewer && $viewer->hasRole('super_admin');

        if (! $allowed) {
            return [
                'last_login_location' => null,
                'last_login_lat' => null,
                'last_login_lng' => null,
                'last_login_accuracy' => null,
                'last_login_location_at' => null,
                'last_login_location_source' => null,
                'last_login_location_precise' => false,
                'last_login_ip' => null,
            ];
        }

        return [
            'last_login_location' => $this->last_login_location,
            'last_login_lat' => $this->last_login_lat !== null ? (float) $this->last_login_lat : null,
            'last_login_lng' => $this->last_login_lng !== null ? (float) $this->last_login_lng : null,
            'last_login_accuracy' => $this->last_login_accuracy !== null ? (int) $this->last_login_accuracy : null,
            'last_login_location_at' => $this->last_login_location_at?->toIso8601String(),
            'last_login_location_source' => LoginLocationUpdate::source($this->resource),
            'last_login_location_precise' => LoginLocationUpdate::isPrecise($this->last_login_accuracy),
            'last_login_ip' => $this->last_login_ip,
        ];
    }
}

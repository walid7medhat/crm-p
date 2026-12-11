<?php

namespace App\Http\Controllers\Api\Listing;

use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use App\Helpers\ImageHelper;
use App\Http\Requests\Listing\ListingRequest;
use App\Http\Resources\Listing\ListingResource;
use App\Http\Resources\Listing\ListingGridResource;
use App\Models\Listing;
use App\Models\Owner;
use App\Http\Controllers\Api\Listing\OwnerController;
use App\Models\ListingAdditionalDocument;
use App\Models\FloorPlan;
use App\Models\Area;
use App\Models\User;
use App\Models\GalleryImage;
use App\Notifications\PropertyAssignedNotification;
use App\Notifications\PropertyUnassignedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;
use App\Models\SearchAlert;
use App\Models\Project;
use App\Models\PropertyType;
use App\Jobs\CheckSearchAlerts;
use App\Models\DealProperty;
use App\Models\PropertyOffer;
use App\Traits\HotDealNotifiable;
use App\Models\HotDealRequest;
use App\Services\ListingMapCoordinateResolver;
use App\Services\VoiceSearchService;
use App\Services\Listing\ListingApprovalPolicy;
use App\Support\Listing\ListingSellerParty;
use Illuminate\Support\Facades\Log;
use App\Notifications\ListingApproved;
use App\Notifications\ListingRejected;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManagerStatic as Image;

use Illuminate\Support\Str;
class ListingController extends Controller
{
    use HotDealNotifiable;
    // Cache constants
    const CACHE_TTL = 1800;
    const CACHE_PREFIX = 'listings_';
    const CACHE_TAG = 'listings';
    const PAGINATION_CACHE_TTL = 900;

    public function __construct()
    {
        $this->middleware('permission:listings-list', ['only' => [ 'show']]);
        $this->middleware('permission:listings-create', ['only' => ['store']]);
        $this->middleware('permission:listings-edit', ['only' => ['update']]);
        $this->middleware('permission:listings-delete', ['only' => ['destroy']]);
    }

    
  public function index(Request $request): JsonResponse
{
    // accountant: no Listings (show() is already blocked — no listings-list permission).
    if (auth()->user()?->isAccountant()) {
        return ApiResponse::error('You are not authorized to view listings', 403);
    }

    try {
        // 1) cache key — per-user version is bumped on writes so file/database
        // drivers (no tag support) still invalidate correctly.
        $filtersHash = md5(serialize($request->all()));
        $userId      = (int) Auth::id();
        $version     = self::getUserCacheVersion($userId);
        // Global epoch: a write by one user must invalidate every user's grid
        // (the file driver has no tags, so the per-user version alone leaves others stale).
        $epoch       = self::getIndexCacheEpoch();

        // Cache resolved grid JSON (not raw models) so cache hits skip resource N+1 work.
        $cacheKey = $request->boolean('my_listings')
            ? self::CACHE_PREFIX . 'my_json_' . \App\Support\Brand\BrandIsolation::trustedKey() . \App\Support\Branch\BranchView::cacheSuffix() . '_' . $userId . '_v' . $version . '_e' . $epoch . '_' . $filtersHash
            : self::CACHE_PREFIX . 'index_json_' . \App\Support\Brand\BrandIsolation::trustedKey() . \App\Support\Branch\BranchView::cacheSuffix() . '_' . $userId . '_v' . $version . '_e' . $epoch . '_' . $filtersHash;

        $resolver = function () use ($request) {
            ListingGridResource::resetRequestCaches();
            $data = $this->getListingsData($request);

            return [
                'listings' => ListingGridResource::collection($data['listings'])->resolve(),
                'pagination' => $data['pagination'],
            ];
        };

        if (method_exists(Cache::getStore(), 'tags')) {
            $result = Cache::tags([self::CACHE_TAG])->remember(
                $cacheKey,
                self::CACHE_TTL,
                $resolver
            );
        } else {
            $result = Cache::remember(
                $cacheKey,
                self::CACHE_TTL,
                $resolver
            );
        }

        return ApiResponse::success(
            $result['listings'],
            'Listings retrieved successfully',
            200,
            $result['pagination']
        );

    } catch (\Exception $e) {
        Log::error('Listing index failed: '.$e->getMessage(), [
            'exception' => $e,
        ]);
        return $this->fallbackIndex($request, $e);
    }
}

    /**
     * Voice search (Admin / Super Admin only).
     * Parses transcript → structured filters, then reuses getListingsData().
     *
     * POST /api/listings/voice-search
     * Body: { "transcript": "...", "existing_filters": {}, "per_page": 12 }
     */
    public function voiceSearch(Request $request, VoiceSearchService $voiceSearch): JsonResponse
    {
        $validated = $request->validate([
            'transcript' => 'required|string|min:1|max:2000',
            'existing_filters' => 'nullable|array',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
            'my_listings' => 'nullable|boolean',
        ]);

        $parsed = $voiceSearch->parse(
            (string) $validated['transcript'],
            is_array($validated['existing_filters'] ?? null) ? $validated['existing_filters'] : []
        );

        // Reuse existing listing filter/query path — no duplicate search engine.
        $searchRequest = Request::create('/api/listings/properties', 'GET', array_merge(
            $parsed['query_params'],
            [
                'page' => $validated['page'] ?? 1,
                'per_page' => $validated['per_page'] ?? 12,
                'my_listings' => $request->boolean('my_listings'),
            ]
        ));
        $searchRequest->setUserResolver(fn () => $request->user());

        $result = $this->getListingsData($searchRequest);
        $paginator = $result['listings'];

        return ApiResponse::success([
            'filters' => $parsed['filters'],
            'query_params' => $parsed['query_params'],
            'matched_areas' => $parsed['matched_areas'] ?? [],
            'language' => $parsed['language'],
            'transcript' => $parsed['transcript'],
            'normalized_transcript' => $parsed['normalized_transcript'] ?? null,
            'results' => ListingGridResource::collection($paginator)->resolve(),
            'count' => (int) ($result['pagination']['total'] ?? $paginator->total()),
        ], 'Voice search completed successfully', 200, $result['pagination']);
    }

public function permissions(User $user): JsonResponse
{
    try {
        \App\Support\Brand\BrandIsolation::ensureUserBelongsOrNotFound($user);
        $permissions = $user->getAllPermissions(); 

        return ApiResponse::success(
            $permissions,
            'User permissions retrieved successfully'
        );
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to retrieve user permissions: ' . $e->getMessage());
    }
}

/**
 * Property map: LEFT JOIN listing area + parent/grandparent areas + project area; resolve lat/lng with geocode/default fallback.
 * Pins use the listing area’s coordinates when set; otherwise the parent area’s, then grandparent’s, then config mapping / project / cache.
 * Does not filter by map bounds — the client loads all pins for the current filters (paginated).
 *
 * Example item:
 * {
 *   "id": 1,
 *   "title": "Unit 12",
 *   "latitude": 24.49,
 *   "longitude": 54.61,
 *   "coordinate_source": "listing_parent_area",
 *   "map_area_id": 120,
 *   "area_join_name": "Yas Island",
 *   "area": { "id": 120, "name": "Yas Island", "latitude": 24.49, "longitude": 54.61 },
 *   ...
 * }
 */
public function map(Request $request, ListingMapCoordinateResolver $coordinateResolver): JsonResponse
{
    try {
        $validated = $request->validate([
            'min_lat' => 'nullable|numeric|between:-90,90',
            'max_lat' => 'nullable|numeric|between:-90,90',
            'min_lng' => 'nullable|numeric|between:-180,180',
            'max_lng' => 'nullable|numeric|between:-180,180',
            'area_id' => 'nullable|integer|exists:areas,id',
            'property_type_id' => 'nullable|integer|exists:property_types,id',
            'listing_status' => 'nullable|string|max:50',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'per_page' => 'nullable|integer|min:1|max:1000',
        ]);

        $maxGeocode = (int) config('services.nominatim.map_max_geocode_fallback_per_request', 40);

        $query = Listing::query()
            ->leftJoin('areas as listing_area', 'listings.area_id', '=', 'listing_area.id')
            ->leftJoin('areas as listing_parent_area', 'listing_area.parent_id', '=', 'listing_parent_area.id')
            ->leftJoin('areas as listing_grandparent_area', 'listing_parent_area.parent_id', '=', 'listing_grandparent_area.id')
            ->leftJoin('projects', 'listings.project_id', '=', 'projects.id')
            ->leftJoin('areas as project_area', 'projects.area_id', '=', 'project_area.id')
            ->select('listings.*')
            ->addSelect([
                'listing_area.id as listing_area_id',
                'listing_area.name as listing_area_name',
                'listing_area.latitude as listing_area_latitude',
                'listing_area.longitude as listing_area_longitude',
                'listing_parent_area.id as listing_parent_area_id',
                'listing_parent_area.name as listing_parent_area_name',
                'listing_parent_area.latitude as listing_parent_area_latitude',
                'listing_parent_area.longitude as listing_parent_area_longitude',
                'listing_grandparent_area.id as listing_grandparent_area_id',
                'listing_grandparent_area.name as listing_grandparent_area_name',
                'listing_grandparent_area.latitude as listing_grandparent_area_latitude',
                'listing_grandparent_area.longitude as listing_grandparent_area_longitude',
                'project_area.id as project_area_id',
                'project_area.name as project_area_name',
                'project_area.latitude as project_area_latitude',
                'project_area.longitude as project_area_longitude',
                'projects.title as project_join_title',
            ])
            ->where(function ($q) {
                $q->where('listings.is_active', true)
                    ->orWhereNull('listings.is_active');
            })
            ->where('listings.status', '!=', 'draft')
            ->where(function ($q) {
                $q->where('listings.is_archived', false)
                    ->orWhereNull('listings.is_archived');
            });

        if (isset($validated['property_type_id'])) {
            $query->where('listings.property_type_id', $validated['property_type_id']);
        }

        if (isset($validated['listing_status'])) {
            $query->where('listings.listing_status', $validated['listing_status']);
        }

        if (isset($validated['min_price'])) {
            $query->where('listings.price', '>=', $validated['min_price']);
        }

        if (isset($validated['max_price'])) {
            $query->where('listings.price', '<=', $validated['max_price']);
        }

        if (isset($validated['area_id'])) {
            $area = Area::find($validated['area_id']);
            if ($area) {
                $childAreaIds = $area->getChildIdsAttribute();
                $allAreaIds = array_values(array_unique(array_merge([(int) $area->id], $childAreaIds)));

                $query->where(function ($q) use ($allAreaIds) {
                    $q->whereIn('listings.area_id', $allAreaIds)
                        ->orWhereIn('projects.area_id', $allAreaIds);
                });
            }
        }

        // Bbox: only when all four bounds are present and ordered.
        // Matches ListingMapCoordinateResolver DB hierarchy steps 1–3
        // (listing_area → parent → grandparent), requiring lat+lng on the same level.
        // Rows with no hierarchy lat/lng pair are kept (mapping / project / geocode / default)
        // so coordinate semantics stay unchanged; they are not approximated via listings.lat/lng.
        $minLat = $validated['min_lat'] ?? null;
        $maxLat = $validated['max_lat'] ?? null;
        $minLng = $validated['min_lng'] ?? null;
        $maxLng = $validated['max_lng'] ?? null;
        $hasBbox = $minLat !== null && $maxLat !== null && $minLng !== null && $maxLng !== null
            && (float) $minLat <= (float) $maxLat
            && (float) $minLng <= (float) $maxLng;

        if ($hasBbox) {
            $minLat = (float) $minLat;
            $maxLat = (float) $maxLat;
            $minLng = (float) $minLng;
            $maxLng = (float) $maxLng;

            $hierarchyLatSql = <<<'SQL'
(
  CASE
    WHEN listing_area.latitude IS NOT NULL AND listing_area.longitude IS NOT NULL
      THEN listing_area.latitude
    WHEN listing_parent_area.latitude IS NOT NULL AND listing_parent_area.longitude IS NOT NULL
      THEN listing_parent_area.latitude
    WHEN listing_grandparent_area.latitude IS NOT NULL AND listing_grandparent_area.longitude IS NOT NULL
      THEN listing_grandparent_area.latitude
    ELSE NULL
  END
)
SQL;
            $hierarchyLngSql = <<<'SQL'
(
  CASE
    WHEN listing_area.latitude IS NOT NULL AND listing_area.longitude IS NOT NULL
      THEN listing_area.longitude
    WHEN listing_parent_area.latitude IS NOT NULL AND listing_parent_area.longitude IS NOT NULL
      THEN listing_parent_area.longitude
    WHEN listing_grandparent_area.latitude IS NOT NULL AND listing_grandparent_area.longitude IS NOT NULL
      THEN listing_grandparent_area.longitude
    ELSE NULL
  END
)
SQL;

            $query->where(function ($q) use ($hierarchyLatSql, $hierarchyLngSql, $minLat, $maxLat, $minLng, $maxLng) {
                $q->where(function ($qIn) use ($hierarchyLatSql, $hierarchyLngSql, $minLat, $maxLat, $minLng, $maxLng) {
                    $qIn->whereRaw("{$hierarchyLatSql} BETWEEN ? AND ?", [$minLat, $maxLat])
                        ->whereRaw("{$hierarchyLngSql} BETWEEN ? AND ?", [$minLng, $maxLng]);
                })->orWhere(function ($qFallthrough) {
                    // No listing/parent/grandparent lat+lng pair → resolver continues to
                    // area_mapping / project_area / geocode / default. Keep these rows.
                    $qFallthrough
                        ->where(function ($qLevel) {
                            $qLevel->whereNull('listing_area.latitude')
                                ->orWhereNull('listing_area.longitude');
                        })
                        ->where(function ($qLevel) {
                            $qLevel->whereNull('listing_parent_area.latitude')
                                ->orWhereNull('listing_parent_area.longitude');
                        })
                        ->where(function ($qLevel) {
                            $qLevel->whereNull('listing_grandparent_area.latitude')
                                ->orWhereNull('listing_grandparent_area.longitude');
                        });
                });
            });
        }

        // Cap map pins to keep first paint and pan/zoom payloads bounded.
        // Clients should pass bbox after the map viewport is ready.
        $perPage = (int) ($validated['per_page'] ?? 500);
        $paginator = $query->with([
            'propertyType:id,name',
            'project:id,title,area_id',
        ])
            ->orderBy('listings.id')
            ->paginate($perPage);

        $payload = $paginator->getCollection()->map(function (Listing $listing) use ($coordinateResolver, $maxGeocode) {
            $resolved = $coordinateResolver->resolve($listing, $maxGeocode);

            $lat = $resolved['latitude'];
            $lng = $resolved['longitude'];
            $resolvedAreaId = $resolved['map_area_id'];
            $resolvedName = $resolved['area_join_name'];

            $fallbackTitle = $listing->project_join_title ?? $listing->project?->title;
            if ($fallbackTitle === null || $fallbackTitle === '') {
                $fallbackTitle = ($resolvedName !== '') ? $resolvedName : 'Property';
            }

            return [
                'id' => $listing->id,
                'title' => $listing->title ?: $fallbackTitle,
                /** Raw unit title (empty when API falls back title to project/area). */
                'listing_title' => $listing->title,
                'latitude' => $lat,
                'longitude' => $lng,
                'coordinate_source' => $resolved['coordinate_source'],
                'map_area_id' => $resolvedAreaId,
                'area_join_name' => $resolvedName,
                'area' => [
                    'id' => $resolvedAreaId,
                    'name' => $resolvedName,
                    'latitude' => $lat,
                    'longitude' => $lng,
                ],
                'price' => $listing->price,
                'type' => $listing->propertyType?->name,
                'listing_status' => $listing->listing_status,
                'project_name' => $listing->project_join_title ?? $listing->project?->title,
                'area_name' => $resolvedName,
                'number_of_bedrooms' => $listing->number_of_bedrooms,
                'number_of_bathrooms' => $listing->number_of_bathrooms,
                'size_sqft' => $listing->size_sqft,
                'size_sqmt' => $listing->size_sqmt,
                'hero_image' => $listing->hero_image_path ? asset('storage/' . $listing->hero_image_path) : null,
            ];
        });

        // Fallthrough pins (no hierarchy DB coords) are loaded so resolver semantics stay intact;
        // drop any whose resolved coordinates land outside the requested viewport.
        if ($hasBbox) {
            $payload = $payload->filter(static function (array $row) use ($minLat, $maxLat, $minLng, $maxLng) {
                $lat = $row['latitude'] ?? null;
                $lng = $row['longitude'] ?? null;
                if ($lat === null || $lng === null) {
                    return false;
                }
                $lat = (float) $lat;
                $lng = (float) $lng;

                return $lat >= $minLat && $lat <= $maxLat
                    && $lng >= $minLng && $lng <= $maxLng;
            })->values();
        }

        return ApiResponse::success($payload, 'Property map data retrieved successfully', 200, [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'map_geocode_fallback_limit' => $maxGeocode,
        ]);
    } catch (\Throwable $e) {
        Log::error('ListingController::map failed', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        return ApiResponse::error('Failed to retrieve property map data: ' . $e->getMessage(), 422);
    }
}

    
    public function getListingsData(Request $request): array
    {
        $user = Auth::user();
        $userId = (int) ($user?->id ?? 0);
        $query = Listing::query()
            ->with([
                'propertyType:id,name',
                'area:id,name,parent_id,type',
                'area.parent:id,name,parent_id,type',
                'area.parent.parent:id,name,parent_id,type',
                'old_area:id,name',
                'agent:id,name,display_name,email',
                'rejectedBy:id,name,display_name',
                'project:id,title,about,area_id,developer_id',
                'project.developer:id,name,avatar_path,noc_fees_ready,noc_fees_off_plan,dubai_noc_fees_ready,dubai_noc_fees_off_plan',
                'firstGalleryImage:id,imageable_id,imageable_type,image_path,order',
                'accessRequests' => function ($q) use ($userId) {
                    $q->where('requested_by', $userId)
                        ->where('status', 'approved')
                        ->select('id', 'listing_id', 'requested_by', 'status', 'request_type');
                },
            ])
            ->withCount('galleryImages');
 $isManagerWithListingTeam = $user->hasRole('manager') && $user->listing_team;

        // Sold / Rented tabs: super_admin and admin see every converted/rented listing;
        // branch_admin sees those whose agent is in their branch (same scope as their
        // leads/deals — getBranchUserIds()). Other roles keep the rules below.
        $wantsClosedListings = $request->has('converted') || $request->has('rented')
            || in_array($request->input('status'), ['converted', 'rented'], true);
        $closedSeeAll = $wantsClosedListings && $user->hasAnyRole(['super_admin', 'admin']);
        $closedBranchOnly = $wantsClosedListings && ! $closedSeeAll && $user->hasRole('branch_admin');
        if ($closedBranchOnly) {
            $query->whereIn('agent_id', $user->getBranchUserIds());
        }


          // Luxvant admins add listings themselves: their "My Listing" = listings they
          // added or are the agent of (not the whole team under them).
          $luxvantAdminOwn = $request->boolean('my_listings') && ! $closedSeeAll && ! $closedBranchOnly
              && ! $user->hasRole('super_admin')
              && $user->hasAnyRole(['admin', 'branch_admin'])
              && app(\App\Support\Brand\BrandContext::class)->key() === 'luxvant';
          if ($luxvantAdminOwn) {
              $query->where(fn ($q) => $q->where('agent_id', $user->id)->orWhere('added_by', $user->id));
          } elseif (!($user->hasRole('super_admin') || $isManagerWithListingTeam || $closedSeeAll || $closedBranchOnly) && $request->boolean('my_listings')) {
                    $currentUser = $user;
                    $allIds = User::where(function($q) use ($currentUser) {
                        $q->where('id', $currentUser->id)
                        ->orWhere('parent_id', $currentUser->id)
                        ->orWhereHas('parent', function($parentQuery) use ($currentUser) {
                            $parentQuery->where('parent_id', $currentUser->id);
                        });
                    })->pluck('id');
                    
                    $query->where(function($q) use ($allIds) {
                        $q->whereIn('agent_id', $allIds);
                    });
                   
                }

        // "All Listings" (not my_listings) must show the exact same active+approved
        // pool to every viewer — team_lead included — so counts match across roles.
        // Team lead's extra pending/draft visibility within their own hierarchy is
        // only surfaced via "Need Approval Listings" (getPendingApprovals()) and the
        // listing detail page (getListingData()), never mixed into this shared grid.
        if(!$request->boolean('my_listings') && !$request->sold_by_agent_id &&  !($user->hasRole('super_admin') ) && $user->id!=30 && $user->id!=33 && ! $closedSeeAll && ! $closedBranchOnly){
            $query->activeUnit();
        }

        if($request->has('active') ){
              $query->activeUnit();
        }
         if ($request->has('area_id')) {
                    $areaId = $request->area_id;
                    $area = Area::find($areaId);
                
                    if ($area) {
                        $childAreaIds = $area->getChildIdsAttribute();
                        $allAreaIds = array_merge([$areaId], $childAreaIds);
                
                        $query->where(function ($q) use ($allAreaIds) {
                            $q->whereIn('area_id', $allAreaIds)
                              ->orWhereHas('project', function ($projectQuery) use ($allAreaIds) {
                                  $projectQuery->whereIn('area_id', $allAreaIds);
                              });
                        });
                    }
                }
  if ($request->has('area_ids')) {
        $areaIds = $request->area_ids;
        
        if (!is_array($areaIds)) {
            $areaIds = explode(',', $areaIds);
        }
        
        $areaIds = array_filter($areaIds); 
        
        if (!empty($areaIds)) {
            $allAreaIds = [];
            foreach ($areaIds as $areaId) {
                $area = Area::find($areaId);
                if ($area) {
                    $childAreaIds = $area->getChildIdsAttribute();
                    $allAreaIds = array_merge($allAreaIds, [$areaId], $childAreaIds);
                } else {
                    $allAreaIds[] = $areaId;
                }
            }
            $allAreaIds = array_unique($allAreaIds);
            
            $query->where(function ($q) use ($allAreaIds) {
                $q->whereIn('area_id', $allAreaIds)
                  ->orWhereHas('project', function ($projectQuery) use ($allAreaIds) {
                      $projectQuery->whereIn('area_id', $allAreaIds);
                  });
            });
        }
    } 
        // City tabs on All Listings (admin / super admin / branch admin): ?city=abu_dhabi|dubai.
        // By the listing's own area — the same rule that sends Dubai listings to the Dubai branch admin.
        $cityNames = ['abu_dhabi' => 'abu dhabi', 'dubai' => 'dubai'];
        if (isset($cityNames[$request->input('city')])
            && $user && ($user->hasAnyRole(['super_admin', 'admin', 'branch_admin']))) {
            $query->whereIn('listings.area_id', Area::cityAreaIds($cityNames[$request->input('city')]) ?: [0]);
        }

        if($request->has('is_archived')) {
            $query->where('is_archived', $request->boolean('is_archived'));
        }

        if($request->has('converted')) {
            $query->where('status', 'converted');
        }

        // Rejected listings (reject() sets approved=false, a reason, status=draft). Editing
        // and re-publishing one resubmits it for approval (see update()). Rejected listings
        // the agent has set inactive are left out.
        if ($request->boolean('rejected')) {
            $query->where('approved', false)
                ->whereNotNull('rejection_reason')
                ->where('rejection_reason', '!=', '')
                ->where('status', 'draft')
                ->where('is_active', true);
        }

        if($request->has('status') && $request->status != 'All') {
            $query->where('status', $request->status);
        }
            if($request->has('completion_status')) {
                $completionStatus = $request->completion_status;
                $query->where('completion_status', $completionStatus);
            }
            if ($request->filled('occupancy_status')) {
                $query->where('occupancy_status', $request->occupancy_status);
            }

        if($request->has('is_active')) {
            if($request->boolean('is_active')){
                // Must match the frontend's "Active" definition exactly (it also
                // requires approved) — otherwise the page returns N items per page
                // but the frontend silently drops the unapproved ones, so fewer than
                // per_page end up on screen despite pagination saying otherwise.
                $query->activeUnit();
            }else{
            $query->where('is_active', $request->boolean('is_active'));
            }
        }

        // Compare always uses the Active pool, including for super admins who
        // otherwise see drafts and closed units in the unfiltered grid.
        if ($request->boolean('for_compare')) {
            $query->activeUnit();
        }
        
        if ($request->has('additional_features')) {
            $this->applyAdditionalFeaturesFilter($query, $request->additional_features);
        }
           if($request->has('agent_id')) {
                $query->where('agent_id', $request->agent_id);
            }
             if($request->has('owner_id')) {
                $query->where('owner_id', $request->owner_id);
            }
              if($request->has('project_id')) {
                $query->where('project_id', $request->project_id);
            }
            if ($request->filled('search')) {
                $search = trim($request->search);
                $viewer = auth()->user();
                $query->where(function ($q) use ($search, $viewer) {
                    \App\Support\Listing\OwnerVisibility::whereTitleMatch($q, $viewer, $search);
                    $q
                    ->orWhere('reference_number', 'like', "%{$search}%");
                    // Unit number / owner name only match listings the viewer may see them on.
                    \App\Support\Listing\OwnerVisibility::orWhereSensitive($q, $viewer, function ($s) use ($search) {
                        $s->where('unit_number', 'like', "%{$search}%")
                          ->orWhereHas('owner', function ($o) use ($search) {
                              $o->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
                          });
                    });
                    $q
                    // Area name or any ancestor area name (handles "Dubai Marina" → its sub-communities, etc.)
                    ->orWhereHas('area', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                          ->orWhereHas('parent', function ($p) use ($search) {
                              $p->where('name', 'like', "%{$search}%")
                                ->orWhereHas('parent', function ($pp) use ($search) {
                                    $pp->where('name', 'like', "%{$search}%");
                                });
                          });
                    })
                    // Also match by project / development title.
                    ->orWhereHas('project', function ($q) use ($search) {
                        $q->where('title', 'like', "%{$search}%");
                    });
                });
            }
          if ($request->has('reference_number') && $request->reference_number != '') {
                $query->where('reference_number', 'like', '%' . $request->reference_number . '%');
            }
             


            $basicFilters = [
                'property_type_id',
                'developer_id', 
                'listing_status',
                'ownership_type',
                'furnished_status',
                'responsiblePerson'
            ];

            foreach ($basicFilters as $filter) {
                if ($request->filled($filter) && $request->$filter != 'All') {
                    $query->where($filter, $request->$filter);
                }
            }
            if ($request->filled('property_type_ids')) {
                $typeIds = $request->property_type_ids;
                if (is_string($typeIds)) {
                    $typeIds = explode(',', $typeIds);
                }
                if (is_array($typeIds)) {
                    $typeIds = array_values(array_filter(array_map('intval', $typeIds)));
                    if (!empty($typeIds)) {
                        $query->whereIn('property_type_id', $typeIds);
                    }
                }
            }

            if ($request->has('number_of_bedrooms')) {
                $bedrooms = $request->number_of_bedrooms;
                $bedrooms == 'Stبudio'  || 'studio' ? 0 : $bedrooms;
                if($bedrooms == 10){
                        $query->where('number_of_bedrooms','>=',$bedrooms );
                }else{
                    $query->where('number_of_bedrooms',$bedrooms );
                }
            }
            if ($request->has('number_of_bathrooms')) {
                $bathrooms = $request->number_of_bathrooms;
                if($bathrooms == 6){
                        $query->where('number_of_bathrooms','>=',$bathrooms );
                }else{
                    $query->where('number_of_bathrooms',$bathrooms );
                }
            }
            if ($request->filled('number_of_bedrooms_in')) {
                $beds = $request->number_of_bedrooms_in;
                if (is_string($beds)) {
                    $beds = explode(',', $beds);
                }
                if (is_array($beds)) {
                    $beds = array_values(array_filter($beds, fn($v) => $v !== null && $v !== ''));
                    if (!empty($beds)) {
                        $query->where(function ($q) use ($beds) {
                            foreach ($beds as $bed) {
                                $value = strtolower(trim((string) $bed));
                                if ($value === 'studio') {
                                    $q->orWhere('number_of_bedrooms', 0);
                                    continue;
                                }
                                if (str_ends_with($value, '+')) {
                                    $base = (int) rtrim($value, '+');
                                    if ($base > 0) {
                                        $q->orWhere('number_of_bedrooms', '>=', $base);
                                    }
                                    continue;
                                }
                                if (is_numeric($value)) {
                                    $q->orWhere('number_of_bedrooms', (int) $value);
                                }
                            }
                        });
                    }
                }
            }
            if ($request->filled('number_of_bathrooms_in')) {
                $baths = $request->number_of_bathrooms_in;
                if (is_string($baths)) {
                    $baths = explode(',', $baths);
                }
                if (is_array($baths)) {
                    $baths = array_values(array_filter($baths, fn($v) => $v !== null && $v !== ''));
                    if (!empty($baths)) {
                        $query->where(function ($q) use ($baths) {
                            foreach ($baths as $bath) {
                                $value = strtolower(trim((string) $bath));
                                if (str_ends_with($value, '+')) {
                                    $base = (int) rtrim($value, '+');
                                    if ($base > 0) {
                                        $q->orWhere('number_of_bathrooms', '>=', $base);
                                    }
                                    continue;
                                }
                                if (is_numeric($value)) {
                                    $q->orWhere('number_of_bathrooms', (int) $value);
                                }
                            }
                        });
                    }
                }
            }

            if ($request->has('min_price')) {
                $query->where('price', '>=', $request->min_price);
            }
            if ($request->has('max_price')) {
                $query->where('price', '<=', $request->max_price);
            }
             if ($request->has('min_size')) {
                $query->where('size_sqft', '>=', $request->min_size);
            }
            if ($request->has('max_size')) {
                $query->where('size_sqft', '<=', $request->max_size);
            }
            if($request->has('rented')) {
                    $query->where('status', 'rented');
             }
            if ($request->has('sold_by_agent_id')) {
                $agentId = $request->sold_by_agent_id;
                $query->with('owner');
                $query->where(function($q) use ($agentId) {
                    $q->where(function($sub) use ($agentId) {
                        $sub->whereIn('sold_by', ['another_agent','me'])
                            ->where('sold_by_agent_id', $agentId);
                    })
                    ->orWhere(function($sub) use ($agentId) {
                        $sub->whereIn('rented_by', ['another_agent','me'])
                            ->where('rented_by_agent_id', $agentId);
                    });
                });
            }

            // Used by the deal Select-Unit picker. When sent, restricts results to listings
            // sold/rented by anyone in the current user's hierarchy (self + descendants).
            // Super-admin / admin pass `sold_by_team=true` without effect (they already see all).
            if ($request->boolean('sold_by_team')) {
                $current = Auth::user();
                if ($current && !($current->hasRole('super_admin') || $current->hasRole('admin'))) {
                    $teamIds = User::where(function ($q) use ($current) {
                        $q->where('id', $current->id)
                            ->orWhere('parent_id', $current->id)
                            ->orWhereHas('parent', function ($pq) use ($current) {
                                $pq->where('parent_id', $current->id);
                            });
                    })->pluck('id');

                    $query->where(function ($q) use ($teamIds) {
                        $q->where(function ($sub) use ($teamIds) {
                            $sub->whereIn('sold_by', ['another_agent', 'me'])
                                ->whereIn('sold_by_agent_id', $teamIds);
                        })
                        ->orWhere(function ($sub) use ($teamIds) {
                            $sub->whereIn('rented_by', ['another_agent', 'me'])
                                ->whereIn('rented_by_agent_id', $teamIds);
                        });
                    });
                }
            }

            // Used by the deal Select-Unit picker to hide listings that are already attached
            // to a deal so the same sold unit can't be picked twice. `keep_listing_id` lets the
            // property being edited keep its own already-assigned unit in the list — otherwise,
            // since that unit is attached to this very deal, it would filter itself out.
            if ($request->boolean('not_in_deals')) {
                $usedListingIds = DealProperty::whereNotNull('listing_id')->pluck('listing_id');
                if ($request->filled('keep_listing_id')) {
                    $usedListingIds = $usedListingIds->reject(fn ($id) => (string) $id === (string) $request->keep_listing_id);
                }
                if ($usedListingIds->count() > 0) {
                    $query->whereNotIn('id', $usedListingIds);
                }
            }

            //    if ($request->has('status_in')) {
            //             $statuses = $request->status_in;
                        
            //             if (is_string($statuses)) {
            //                 $statuses = explode(',', $statuses);
            //             }
                        
            //             if (is_array($statuses) && !empty($statuses)) {
            //                 $query->whereIn('status', $statuses);
            //             }
            //         }
            $sort = $request->get('sort', 'created_at_desc');
            switch ($sort) {
                case 'price_asc': $query->orderBy('price', 'asc'); break;
                case 'price_desc': $query->orderBy('price', 'desc'); break;
                case 'size_asc': $query->orderBy('size_sqft', 'asc'); break;
                case 'size_desc': $query->orderBy('size_sqft', 'desc'); break;
                case 'off_plan': $query->orderBy('completion_status', 'asc'); break;
                case 'hot_deal': 
                        $query->orderByRaw("
                            (is_hot_deal = 'Yes' 
                            AND hot_deal_approved_by IS NOT NULL 
                            AND hot_deal_approved_at IS NOT NULL) DESC
                        ")
                        ->orderBy('created_at', 'desc');
                        break;
                 case 'created_at_asc':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'created_at_desc':
                default: $query->orderBy('created_at', 'desc'); break;
            }
            $perPage = $request->get('per_page', 12);
            $listings = $query->paginate($perPage);

            return [
                'listings' => $listings,
                
                'pagination' => [
                    'current_page' => $listings->currentPage(),
                    'last_page' => $listings->lastPage(),
                    'per_page' => $listings->perPage(),
                    'total' => $listings->total(),
                ]
            ];
    }


public function getMatchingListings(Request $request)
{
    $baseQuery = Listing::with([
        'propertyType:id,name', 
        'area:id,name,parent_id',
        'agent:id,name',
        'galleryImages',
    ])->where('is_active', true)
      ->where('status', '!=', 'draft')
      ->where('status', '!=', 'converted')
      ->where('status', '!=', 'rented')
      ->where('is_archived', false)->where('approved',true);

    $projectId = $request->project_id;
    $areaId    = $request->area_id;
    
    $typeId    = $request->property_type_id;
    $bedrooms  = $request->number_of_bedrooms;
    $minPrice  = $request->min_price;
    $maxPrice  = $request->max_price;
    $listingStatus = $request->input('listing_status');

    // -----------------------------
    // 🏷️ SALE / RENT (hard filter — never relaxed)
    // -----------------------------
    if (!empty($listingStatus)) {
        $needle = str_contains(strtolower($listingStatus), 'rent') ? 'rent' : 'sale';
        $baseQuery->where('listing_status', 'like', "%{$needle}%");
    }
    // -----------------------------
    // 🗺️ LOCATION (Priority)
    // -----------------------------
    if ($areaId) {
        $area = Area::find($areaId);

        if ($area) {
            $childIds = $area->getChildIdsAttribute();
            $allAreaIds = array_merge([$areaId], $childIds);

            $areaQuery = clone $baseQuery;

            $areaQuery->where(function ($q) use ($allAreaIds) {
                $q->whereIn('area_id', $allAreaIds)
                  ->orWhereHas('project', function ($q2) use ($allAreaIds) {
                      $q2->whereIn('area_id', $allAreaIds);
                  });
            });

            // لو مفيش نتائج بالـ area → fallback للـ project
            if ($areaQuery->exists()) {
                $baseQuery = $areaQuery;
            } elseif ($projectId) {
                $baseQuery->where('project_id', $projectId);
            }
        }
    } elseif ($projectId) {
        $baseQuery->where('project_id', $projectId);
    }

    // -----------------------------
    // 💰 PRICE EXPANSION (Smart)
    // -----------------------------
    if ($minPrice && $maxPrice) {
        $priceRanges = [
            [$minPrice, $maxPrice],
            [$minPrice * 0.8, $maxPrice * 1.2],
            [$minPrice * 0.6, $maxPrice * 1.4],
        ];

        foreach ($priceRanges as [$min, $max]) {
            $priceQuery = clone $baseQuery;

            if ($typeId) {
                $priceQuery->where('property_type_id', $typeId);
            }

            if ($bedrooms !== null && $bedrooms !== '') {
                $bed = strtolower($bedrooms) === 'studio' ? 0 : $bedrooms;
                $priceQuery->where('number_of_bedrooms', $bed);
            }

            $priceQuery->whereBetween('price', [$min, $max]);

            if ($priceQuery->exists()) {
                $listings = $priceQuery->orderBy('created_at', 'desc')->limit(24)->get();

                return ApiResponse::success(
                    ListingGridResource::collection($listings),
                    'Listings (price expanded)',
                    200,
                    null
                );
            }
        }
    }

    // -----------------------------
    // 🎯 RELAXATION PIPELINE
    // -----------------------------
    $queries = [];

    // 1. Full filters
    $queries[] = function ($q) use ($typeId, $bedrooms, $minPrice, $maxPrice) {
        if ($typeId) $q->where('property_type_id', $typeId);

        if ($bedrooms !== null && $bedrooms !== '') {
            $bed = strtolower($bedrooms) === 'studio' ? 0 : $bedrooms;
            $q->where('number_of_bedrooms', $bed);
        }

        if ($minPrice) $q->where('price', '>=', $minPrice);
        if ($maxPrice) $q->where('price', '<=', $maxPrice);
    };

    // 2. بدون price
    $queries[] = function ($q) use ($typeId, $bedrooms) {
        if ($typeId) $q->where('property_type_id', $typeId);

        if ($bedrooms !== null && $bedrooms !== '') {
            $bed = strtolower($bedrooms) === 'studio' ? 0 : $bedrooms;
            $q->where('number_of_bedrooms', $bed);
        }
    };

    // 3. بدون bedrooms + price
    $queries[] = function ($q) use ($typeId) {
        if ($typeId) $q->where('property_type_id', $typeId);
    };

    // 4. location فقط
    $queries[] = function ($q) {
        // no filters
    };

    $finalQuery = null;

    foreach ($queries as $callback) {
        $testQuery = clone $baseQuery;
        $callback($testQuery);

        if ($testQuery->exists()) {
            $finalQuery = $testQuery;
            break;
        }
    }

    // fallback أخير (مستحيل تقريبًا يوصل هنا)
    if (!$finalQuery) {
        $finalQuery = $baseQuery;
    }

    // -----------------------------
    // 📦 FINAL RESULTstore
    // -----------------------------
    $listings = $finalQuery
        ->orderBy('created_at', 'desc')
        ->limit(24)
        ->get();
    return ApiResponse::success(
        ListingGridResource::collection($listings),
        'Smart matching listings retrieved',
        200,
        null
    );
}
    /**
     * Handle hot deal status change in store and update methods
     */
    private function handleHotDealStatus(Listing $listing, $newHotDealStatus, $oldHotDealStatus = 'No')
    {
        // If No change or Not requesting hot deal, return
        if ($newHotDealStatus == $oldHotDealStatus) {
            return;
        }
        $user = Auth::user();
                        \Log::info('Creating listing with data', [$newHotDealStatus,$oldHotDealStatus,$user->hasRole('sales') && $user->isListingTeam]);
        // If trying to mark as hot deal
        if ($newHotDealStatus == 'Yes' ) {
            if ($user->hasRole(['super_admin', 'admin']) || ($user->hasRole(['manager', 'team_lead']) && $user->isListingTeam)) {
               
                $listing->update([
                    'is_hot_deal' => 'Yes',
                    'hot_deal_approved_by' => $user->id,
                    'hot_deal_approved_at' => Now()
                ]);
            }
            // Check if user is sales agent under listing team
            else  {
                // Check if there's already a pending request
                if ($listing->hasPendingHotDealRequest() && $oldHotDealStatus=='No') {
                    throw new \Exception('There is already a pending hot deal request for this property.');
                }
                
                // Create a pending request
                HotDealRequest::create([
                    'listing_id' => $listing->id,
                    'requested_by' => $user->id,
                    'status' => 'pending'
                ]);
                
                // Notify managers and team leads
                $this->NotifyApprovers($listing, $user);
                
                // Don't set as hot deal yet - wait for approval
                $listing->update(['is_hot_deal' => 'No',
                     'hot_deal_approved_by' => null,
                    'hot_deal_approved_at' => null]);
                 return ApiResponse::success($listing,'Hot deal request has been sent for approval. You will be notified once it\'s reviewed.');
                     
                     
                throw new \Exception('Hot deal request has been sent for approval. You will be Notified once it\'s reviewed.', 422);
            }
           
            // Otherwise, Not allowed
            // else {
            //     throw new \Exception('You are Not authorized to mark properties as hot deals.');
            // }
        } 
        // If unmarking as hot deal
        else {

            $listing->update(['is_hot_deal' => 'No',  'hot_deal_approved_by' => null,
                    'hot_deal_approved_at' => null]);
            
            // Optionally cancel any pending requests
            $pendingRequests = $listing->hotDealRequests()->where('status', 'pending')->get();
            foreach ($pendingRequests as $request) {
                $request->update(['status' => 'rejected']);
            }
            // dd($listing->is_hot_deal);
        }
    } 
     public function store(ListingRequest $request): JsonResponse
        {

            \Log::info('Starting property creation', ['action' => $request->input('action')]);
            
            try {
                ini_set('memory_limit', '1024M'); 

                DB::beginTransaction();

                $data = $request->validated();
                $data['approved']=false;
                \Log::info('Validated data', array_keys($data));

                $listingStatus = 'draft';
                if ($request->has('action')) {
                    if ($request->action === 'publish') {
                        $listingStatus = 'published';
                    } elseif ($request->action === 'preview') {
                        $listingStatus = 'draft';
                    }
                }

                \Log::info('Listing status determined', ['status' => $listingStatus]);

                // Remove files from data array before creating listing
                unset($data['floor_plans']);
                unset($data['project_floor_plan_ids']);
                unset($data['floor_plans_source']);
                unset($data['floor_plan_names']);
                unset($data['gallery']);
                unset($data['hero_image']);
                unset($data['additional_documents']);

                \Log::info('Files removed from data array');

                // Handle hero image upload with compression
                $heroImagePath = null;
                if ($request->hasFile('hero_image')) {
                    \Log::info('Processing hero image');
                    $heroImageFile = $request->file('hero_image');
                   $compressionResult = ImageHelper::compressAndConvertToWebP(
                            $heroImageFile,
                            "listings/hero",
                            [
                                'quality' => 90,
                                'max_width' => 1920,
                                'watermark' => [
                                    'enabled'  => false,
                                    'path'     => \App\Support\Brand\BrandIsolation::watermarkPublicRelativePath(),
                                    'position' => 'center',
                                    'opacity'  => 90
                                ]
                            ]
                        );

                    $heroImagePath = $compressionResult['path'];
                    \Log::info('Hero image processed', ['path' => $heroImagePath]);
                }

                // Handle document uploads
                $documentFields = [
                    'spa_document' => 'spa_document_path',
                    'desk_document' => 'desk_document_path', 
                    'other_document' => 'other_document_path'
                ];
                
                foreach ($documentFields as $field => $pathField) {
                    if ($request->hasFile($field)) {
                        \Log::info('Processing document', ['field' => $field]);
                        $file = $request->file($field);
                        $path = \App\Support\Brand\BrandIsolation::storePublic($file, 'listings', 'documents');
                        $data[$pathField] = $path;
                    }
                    unset($data[$field]);
                }

                \Log::info('Creating listing with data', $data);
               if ($request->has('floor_plans_source')) {
                    $data['floor_plans_source'] = json_encode($request->floor_plans_source);
                }
                
                // Create listing
                $listing = Listing::create(array_merge($data, [
                    'added_by' => auth()->id(),
                    'status' => $listingStatus,
                    'hero_image_path' => $heroImagePath,
                    'is_hot_deal' => 'No'
                ]));
                \Log::info('hot_deal',[ $request->has('is_hot_deal')  , $request->is_hot_deal=='Yes',$request->has('is_hot_deal')  && $request->is_hot_deal=='Yes']);
// Handle hot deal if requested
            if ($request->has('is_hot_deal')  && $request->is_hot_deal=='Yes') {
                try {
                    $this->handleHotDealStatus($listing, 'Yes', 'No');
                } catch (\Exception $e) {
                // dd($e);
                    // If approval is required, don't throw error, just set is_hot_deal to false
                    if (strpos($e->getMessage(), 'approval') !== 'No') {
                        // Already handled in handleHotDealStatus
                    } else {
                        throw $e;
                    }
                }
            }
                \Log::info('Listing created', ['id' => $listing->id]);

                // Handle floor plans upload with compression
                if ($request->hasFile('floor_plans')) {
                    \Log::info('Processing floor plans', ['count' => count($request->file('floor_plans'))]);
                    $floorPlanNames = $request->floor_plan_names ?? [];
                    
                    foreach ($request->file('floor_plans') as $index => $floorPlanFile) {
                        // $compressionResult = ImageHelper::compressAndConvertToWebP(
                        //     $floorPlanFile, 
                        //     "listings/floor_plans",
                        //     ['quality' => 85, 'max_width' => 1600]
                        // );
                        $compressionResult = ImageHelper::compressAndConvertToWebP(
                                $floorPlanFile,
                                "listings/floor_plans",
                                [
                                    'quality' => 85,
                                    'max_width' => 1600,
                                    'watermark' => [
                                        'enabled'  => false,
                                        'path'     => \App\Support\Brand\BrandIsolation::watermarkPublicRelativePath(),
                                        'position' => 'center',
                                        'opacity'  => 90
                                    ]
                                ]
                            );

                        
                        $floorPlanName = $floorPlanNames[$index] ?? $floorPlanFile->getClientOriginalName();
                        
                        $listing->floorPlans()->create([
                            'name' => $floorPlanName,
                            'image_path' => $compressionResult['path'],
                            'order' => $index
                        ]);
                    }
                    \Log::info('Floor plans processed');
                }
                if ($request->has('project_floor_plan_ids') && is_array($request->project_floor_plan_ids)) {
                    foreach ($request->project_floor_plan_ids as $projectFloorPlanId) {
                        $projectFloorPlan = \App\Models\FloorPlanImage::find($projectFloorPlanId);
                        if ($projectFloorPlan) {
                            $listing->floorPlans()->create([
                                'name' => $projectFloorPlan->name,
                                'image_path' => $projectFloorPlan->image_path,
                                'order' => $projectFloorPlan->sort_order,
                                'is_from_project' => true,
                                'project_floor_plan_id' => $projectFloorPlanId
                            ]);
                        }
                    }
                }

                // Handle gallery images upload with compression.
                // The frontend can pass `new_gallery_order[i]` parallel to `gallery[i]`
                // to control the display order; falls back to file index otherwise.
                if ($request->hasFile('gallery')) {
                    \Log::info('Processing gallery images', ['count' => count($request->file('gallery'))]);
                    $newOrder = $request->input('new_gallery_order', []);
                    if (!is_array($newOrder)) {
                        $newOrder = [];
                    }
                    foreach ($request->file('gallery') as $index => $galleryFile) {

                         $compressionResult = ImageHelper::compressAndConvertToWebP(
                                $galleryFile,
                                "listings/gallery",
                                [
                                    'quality' => 85,
                                    'max_width' => 1920,
                                    'watermark' => [
                                        'enabled'  => false,
                                        'path'     => \App\Support\Brand\BrandIsolation::watermarkPublicRelativePath(),
                                        'position' => 'center',
                                        'opacity'  => 90
                                    ]
                                ]
                            );

                        $listing->galleryImages()->create([
                            'name' => $galleryFile->getClientOriginalName(),
                            'image_path' => $compressionResult['path'],
                            'order' => isset($newOrder[$index]) ? (int) $newOrder[$index] : $index,
                        ]);
                    }
                    \Log::info('Gallery images processed');
                }
                  // Handle additional documents (PDF/images, No compression)
            if ($request->hasFile('additional_documents') && Schema::hasTable('listing_additional_documents')) {
                foreach ($request->file('additional_documents') as $index => $file) {
                    if (!$file->isValid()) continue;
                    $path = \App\Support\Brand\BrandIsolation::storePublic($file, 'listings', 'additional_documents');
                    $listing->additionalDocuments()->create([
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'order' => $index
                    ]);
                }
            }
            if( $listingStatus == 'published'){
                // Dubai listings → Dubai branch admins; others → listing-team managers + agent's team lead.
                app(ListingApprovalPolicy::class)->notifyApprovers($listing);
                dispatch(new CheckSearchAlerts());
            }
                DB::commit();

                $listing->load(['propertyType', 'area', 'agent', 'owner', 'developer', 'addedBy', 'floorPlans', 'galleryImages','additionalDocuments']);

                $this->clearCache();

                \Log::info('Property creation completed successfully');

                return ApiResponse::success(
                    new ListingResource($listing),
                    $listingStatus === 'draft' ? 'Listing saved as draft successfully' : 'Listing published successfully', 
                    201
                );
            } catch (\Exception $e) {
                // dd($e->getMessage());
                DB::rollBack();
                
                return ApiResponse::error('Failed to create listing: ' . $e->getMessage());
            }
        }
   
    public function show(Request $request, $listing): JsonResponse
    {
        try {
            if ($request->boolean('for_compare') && ! Listing::query()->activeUnit()->whereKey($listing)->exists()) {
                return ApiResponse::error('This listing is not available to compare.', 404);
            }

            // User-scoped: cached payload includes can_edit/can_delete for the warmer.
            $cacheKey = self::listingShowCacheKey($listing, Auth::id());
            
            if (method_exists(Cache::getStore(), 'tags')) {
                $result = Cache::tags([self::CACHE_TAG])->remember($cacheKey, self::CACHE_TTL, function () use ($listing) {
                    return $this->getListingData($listing);
                });
            } else {
                $result = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($listing) {
                    return $this->getListingData($listing);
                });
            }
            
            return ApiResponse::success(
                new ListingResource($result['listing']),
                'Listing retrieved successfully',
                200,
                $result['permissions']
            );
        } catch (\Exception $e) {
            Log::error('Listing show failed; attempting fallback', [
                'listing_id' => $listing,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);
            return $this->fallbackShow($listing, $e);
        }
    }

    private function getListingData($listingId): array
    {
        $user = Auth::user();
        $listing = Listing::with([
            'propertyType', 
            'agent', 
            'owner', 
            'developer', 
            'addedBy', 
            'floorPlans', 
            'galleryImages',
            'project',
             'additionalDocuments',
            'area' => function($query) {
                $query->with(['parent.parent.parent', 'child']);
            }
        ])->find($listingId);
        
        if (!$listing) {
            throw new \Exception('Listing Not found');
        }

        // Published, converted (sold), or rented — all still approved — are open to
        // everyone. Anything else (draft, pending approval, etc.) is private to its
        // owner, same exception list as the browse grid (getListingsData()) so a
        // listing that's already hidden from the list can't be opened anyway just by
        // knowing/guessing its URL.
        $isPubliclyVisible = in_array($listing->status, ['published', 'converted', 'rented'], true)
            && (bool) $listing->approved;
        if (!$isPubliclyVisible) {
            $isOwner = $user && ((int) $user->id === (int) $listing->agent_id || (int) $user->id === (int) $listing->added_by);
            $isPrivileged = $user && ($user->hasRole('super_admin') || $user->hasRole('admin') || $user->hasRole('branch_admin') || ($user->hasRole('manager') && $user->listing_team == 1));

            // Team lead with is_listing_team is scoped to their own hierarchy only
            // (self + direct reports + reports-of-reports) — not org-wide like manager.
            $isTeamLeadOverTheirTeam = false;
            if (!$isOwner && !$isPrivileged && $user && $user->hasRole('team_lead') && $user->is_listing_team) {
                $teamIds = User::where(function ($q) use ($user) {
                    $q->where('id', $user->id)
                        ->orWhere('parent_id', $user->id)
                        ->orWhereHas('parent', function ($parentQuery) use ($user) {
                            $parentQuery->where('parent_id', $user->id);
                        });
                })->pluck('id')->toArray();
                $isTeamLeadOverTheirTeam = in_array((int) $listing->agent_id, $teamIds, true);
            }

            if (!$isOwner && !$isPrivileged && !$isTeamLeadOverTheirTeam) {
                throw new \Exception('Listing Not found');
            }
        }

        $listing->load(['area.parentRecursive'],'area');

        $canEdit = $user ? $user->can('update', $listing) : false;
        $canDelete = $user ? $user->canDeleteListing($listing) : false;
        
        $listing->user_permissions = [
            'can_edit' => $canEdit,
            'can_delete' => $canDelete,
        ];
        
        return [
            'listing' => $listing,
            'permissions' => [
                'can_edit' => $canEdit,
                'can_delete' => $canDelete,
            ]
        ];
    }

// public function update(ListingRequest $request, $listingId): JsonResponse
// {
//     try {
//         ini_set('memory_limit', '1024M');

        

//         DB::beginTransaction();

//         $user = Auth::user();
//         $listing = Listing::find($listingId);
        
//         if (!$listing) {
//             return ApiResponse::error('Listing Not found', 404);
//         }

//         // Check if user has permission to update this listing
//         if ($listing->added_by !== $user->id && $listing->agent_id !== $user->id && ! $user->hasRole('super_admin') && !$user->canEditListings($listing->agent_id)) {
//             return ApiResponse::error('You are Not authorized to update this listing', 403);
//         }
  
//             $oldHotDealStatus =$listing->is_hot_deal =='Yes' && $listing->hot_deal_approved_by && $listing->hot_deal_approved_at ? $listing->is_hot_deal :'No';
//             $newHotDealStatus = $request->has('is_hot_deal') ? $request->is_hot_deal : $oldHotDealStatus;
//             // dd($newHotDealStatus !== $oldHotDealStatus,$newHotDealStatus);
//             // Handle hot deal status change first
//             if ($newHotDealStatus !== $oldHotDealStatus) {
//                 $this->handleHotDealStatus($listing, $newHotDealStatus, $oldHotDealStatus);

//             }
//         $data = $request->validated();
//         unset($data['agent_id']);


//         // Handle listing status based on action
//         if ($request->has('action')) {
//             if ($request->action === 'publish') {
//                 $data['status'] = 'published';
//             } elseif ($request->action === 'draft') {
//                 $data['status'] = 'draft';
//             } elseif ($request->action === 'preview') {
//                 $data['status'] = 'draft';
//             }
//         }
         

//         // Remove files from data array before updating listing
//          unset($data['is_hot_deal']);
//         unset($data['floor_plans']);
//         unset($data['floor_plan_names']);
//         unset($data['gallery']);
//         unset($data['hero_image']);
//          unset($data['additional_documents']);
//   if($listing->completion_status=='Completed'){
//             $data['payment_plan']=null;
//         }
//         $heroImageProcessed = false;
        
//         if ($request->hasFile('hero_image')) {
//             // \Log::info('Processing new hero image upload');
            
//             // Delete old hero image if exists
//             if ($listing->hero_image_path) {
//                 ImageHelper::deleteImage($listing->hero_image_path);
//                 // \Log::info('Deleted old hero image', ['path' => $listing->hero_image_path]);
//             }
            
//             $heroImageFile = $request->file('hero_image');
//             // $compressionResult = ImageHelper::compressAndConvertToWebP(
//             //     $heroImageFile, 
//             //     "listings/hero",
//             //     ['quality' => 90, 'max_width' => 1920]
//             // );
//              $compressionResult = ImageHelper::compressAndConvertToWebP(
//                                 $heroImageFile,
//                                 "listings/hero",
//                                 [
//                                     'quality' => 85,
//                                     'max_width' => 1920,
//                                     'watermark' => [
//                                         'enabled'  => false,
//                                         'path'     => 'storage/Setting/1745128256Oia Watermark.png',
//                                         'position' => 'center',
//                                         'opacity'  => 90
//                                     ]
//                                 ]
//                             );
//             $data['hero_image_path'] = $compressionResult['path'];
//             $heroImageProcessed = true;
//             // \Log::info('New hero image uploaded', ['path' => $compressionResult['path']]);
//         }

//         // Handle document uploads
//         $documentFields = [
//             'spa_document' => 'spa_document_path',
//             'desk_document' => 'desk_document_path',
//             'other_document' => 'other_document_path'
//         ];
        
//         foreach ($documentFields as $field => $pathField) {
//             if ($request->hasFile($field)) {

//                 // Delete old document if exists
//                 if ($listing->$pathField) {
//                     \App\Support\Brand\BrandIsolation::deletePublicPath($listing->$pathField);
//                 }
                
//                 $file = $request->file($field);
//                 $path = \App\Support\Brand\BrandIsolation::storePublic($file, 'listings', 'documents');
//                 $data[$pathField] = $path;
//             }
//             unset($data[$field]);
//         }

//         // For draft updates, set default values for null required fields
//         if ($request->input('action') === 'draft') {

//             $defaultValues = [
//                 'unit_number' => $data['unit_number'] ?? 'DRAFT-' . uniqid(),
//                 'ownership_type' => $data['ownership_type'] ?? 'freehold',
//                 'completion_status' => $data['completion_status'] ?? 'Completed',
//             ];

//             $data = array_merge($defaultValues, $data);
//         }

//         // Update listing
//         $listing->update($data);

//         // dd($data,$listing);

//         // Handle floor plans upload with compression
//         if ($request->hasFile('floor_plans') ) {
//             $floorPlanNames = $request->floor_plan_names ?? [];
            
//             // Get current max order to continue from there
//             $maxOrder = $listing->floorPlans()->max('order') ?? -1;
            
//             foreach ($request->file('floor_plans') as $index => $floorPlanFile) {
               
//                  $compressionResult = ImageHelper::compressAndConvertToWebP(
//                                 $floorPlanFile,
//                                 "listings/floor_plans",
//                                 [
//                                     'quality' => 85,
//                                     'max_width' => 1600,
//                                     'watermark' => [
//                                         'enabled'  => false,
//                                         'path'     => 'storage/Setting/1745128256Oia Watermark.png',
//                                         'position' => 'center',
//                                         'opacity'  => 90
//                                     ]
//                                 ]
//                             );
                
//                 $floorPlanName = $floorPlanNames[$index] ?? $floorPlanFile->getClientOriginalName();
                
//                 $listing->floorPlans()->create([
//                     'name' => $floorPlanName,
//                     'image_path' => $compressionResult['path'],
//                     'order' => $maxOrder + $index + 1
//                 ]);
//             }
//         }
     

//         if ($request->hasFile('gallery')) {

//             // Get current max order to continue from there
//             $maxOrder = $listing->galleryImages()->max('order') ?? -1;
            
//             $setFirstAsHero = $request->has('hero_image_from_gallery') && $request->input('hero_image_from_gallery') === 'first_new_image';
            
//             foreach ($request->file('gallery') as $index => $galleryFile) {
               
//                  $compressionResult = ImageHelper::compressAndConvertToWebP(
//                                 $galleryFile,
//                                 "listings/gallery",
//                                 [
//                                     'quality' => 85,
//                                     'max_width' => 1920,
//                                     'watermark' => [
//                                         'enabled'  => false,
//                                         'path'     => 'storage/Setting/1745128256Oia Watermark.png',
//                                         'position' => 'center',
//                                         'opacity'  => 90
//                                     ]
//                                 ]
//                             );
//                 $galleryImage = $listing->galleryImages()->create([
//                     'name' => $galleryFile->getClientOriginalName(),
//                     'image_path' => $compressionResult['path'],
//                     'order' => $maxOrder + $index + 1
//                 ]);
                
//                 if ($setFirstAsHero && $index === 0 && !$heroImageProcessed) {
//                     // \Log::info('Setting first new gallery image as hero image', [
//                     //     'gallery_image_id' => $galleryImage->id,
//                     //     'path' => $compressionResult['path']
//                     // ]);
                    
//                     $listing->update([
//                         'hero_image_path' => $compressionResult['path']
//                     ]);
//                     $heroImageProcessed = true;
//                 }
//             }
//             // \Log::info('Gallery images added successfully');
//         }

//         if (!$heroImageProcessed && $request->has('hero_image_from_gallery') && is_numeric($request->input('hero_image_from_gallery'))) {
//             $heroGalleryImageId = $request->input('hero_image_from_gallery');
//             $heroGalleryImage = $listing->galleryImages()->find($heroGalleryImageId);
            
//             if ($heroGalleryImage) {
//                 // \Log::info('Setting existing gallery image as hero image', [
//                 //     'gallery_image_id' => $heroGalleryImageId,
//                 //     'path' => $heroGalleryImage->image_path
//                 // ]);
                
//                 $listing->update([
//                     'hero_image_path' => $heroGalleryImage->image_path
//                 ]);
//                 $heroImageProcessed = true;
                
//                 // \Log::info('Hero image updated from gallery successfully');
//             } else {
//                 // \Log::warning('Gallery image Not found for hero image', [
//                 //     'gallery_image_id' => $heroGalleryImageId
//                 // ]);
//             }
//         }
//          if ($request->has('imported_floor_plans')) {
//             foreach ($request->imported_floor_plans as $importedPlanData) {
//               $projectFloorPlan = \App\Models\FloorPlanImage::find($importedPlanData['project_floor_plan_id']);
//                         if ($projectFloorPlan) {
//                             $listing->floorPlans()->create([
//                                 'name' => $importedPlanData['name']??$projectFloorPlan->name,
//                                 'image_path' => $projectFloorPlan->image_path,
//                                 'order' => $projectFloorPlan->sort_order,
//                                 'is_from_project' => true,
//                                 'project_floor_plan_id' => $importedPlanData['project_floor_plan_id']
//                             ]);
//                         }
//             }
//         }
//  // Append additional documents (new uploads only; existing kept)
//         if ($request->hasFile('additional_documents') && Schema::hasTable('listing_additional_documents')) {
//             $maxOrder = $listing->additionalDocuments()->max('order') ?? -1;
//             foreach ($request->file('additional_documents') as $index => $file) {
//                 if (!$file->isValid()) continue;
//                 $path = \App\Support\Brand\BrandIsolation::storePublic($file, 'listings', 'additional_documents');
//                 $listing->additionalDocuments()->create([
//                     'path' => $path,
//                     'original_name' => $file->getClientOriginalName(),
//                     'order' => $maxOrder + $index + 1
//                 ]);
//             }
//         }

//         DB::commit();

//         // Reload relationships
//         $listing->load(['propertyType', 'area', 'agent', 'owner', 'developer', 'addedBy', 'floorPlans', 'galleryImages','additionalDocuments']);

//         $this->clearCache();
//         $this->clearSpecificCache($listing->id);

//         // \Log::info('Property update completed successfully');

//         // Determine success message based on action
//         $successMessage = 'Listing updated successfully';
//         if ($request->has('action')) {
//             if ($request->action === 'publish') {
//                 $successMessage = 'Listing published successfully';
//             } elseif ($request->action === 'draft') {
//                 $successMessage = 'Listing saved as draft successfully';
//             } elseif ($request->action === 'preview') {
//                 $successMessage = 'Listing updated for preview successfully';
//             }
//         }

//         return ApiResponse::success(
//             new ListingResource($listing),
//             $successMessage
//         );
//     } catch (\Exception $e) {
//         DB::rollBack();
//         \Log::error('Failed to update listing', [
//             'listing_id' => $listingId,
//             'message' => $e->getMessage(),
//             'file' => $e->getFile(),
//             'line' => $e->getLine(),
//             'trace' => $e->getTraceAsString()
//         ]);
        
//         return ApiResponse::error('Failed to update listing: ' . $e->getMessage());
//     }
// }
public function update(ListingRequest $request, $listingId): JsonResponse
{
    try {
        ini_set('memory_limit', '1024M');

        DB::beginTransaction();

        $user = Auth::user();
        $listing = Listing::find($listingId);
        
        if (!$listing) {
            return ApiResponse::error('Listing Not found', 404);
        }

        // Check if user has permission to update this listing
        // (owner/agent, super_admin, listing-team hierarchy, or the Dubai branch admin on a Dubai listing)
        if (! $this->canEditListing($user, $listing)) {
            DB::rollBack();
            return ApiResponse::error('You are Not authorized to update this listing', 403);
        }

        // A converted (sold) or rented listing is a closed deal — only super_admin may
        // still edit it, regardless of ownership/hierarchy. Mirrors ListingResource's
        // user_permissions.can_edit so the API rejects what the UI already hides.
        if (in_array($listing->status, ['converted', 'rented'], true) && ! $user->hasRole('super_admin')) {
            DB::rollBack();
            return ApiResponse::error('This listing has been converted or rented and can no longer be edited.', 403);
        }

        // ========== تتبع الحالة قبل التحديث ==========
        $oldStatus = $listing->status;
        $wasRejected = !is_null($listing->rejection_reason) && $listing->approved == false;
        
        $oldHotDealStatus = $listing->is_hot_deal == 'Yes' && $listing->hot_deal_approved_by && $listing->hot_deal_approved_at ? $listing->is_hot_deal : 'No';
        $newHotDealStatus = $request->has('is_hot_deal') ? $request->is_hot_deal : $oldHotDealStatus;
        
        // Handle hot deal status change first
        if ($newHotDealStatus !== $oldHotDealStatus) {
            $this->handleHotDealStatus($listing, $newHotDealStatus, $oldHotDealStatus);
        }
        
        $data = $request->validated();
        unset($data['agent_id']);

        // Handle listing status based on action
        $newStatus = null;
        if ($request->has('action')) {
            if ($request->action === 'publish') {
                $newStatus = 'published';
                $data['status'] = 'published';
            } elseif ($request->action === 'draft') {
                $newStatus = 'draft';
                $data['status'] = 'draft';
            } elseif ($request->action === 'preview') {
                $newStatus = 'draft';
                $data['status'] = 'draft';
            }
        }
         
        // Remove files from data array before updating listing
        unset($data['is_hot_deal']);
        unset($data['floor_plans']);
        unset($data['floor_plan_names']);
        unset($data['gallery']);
        unset($data['hero_image']);
        unset($data['additional_documents']);
        
        if($listing->completion_status == 'Completed'){
            $data['payment_plan'] = null;
        }
        
        $heroImageProcessed = false;
        
        if ($request->hasFile('hero_image')) {
            if ($listing->hero_image_path) {
                ImageHelper::deleteImage($listing->hero_image_path);
            }
            
            $heroImageFile = $request->file('hero_image');
            $compressionResult = ImageHelper::compressAndConvertToWebP(
                $heroImageFile,
                "listings/hero",
                [
                    'quality' => 85,
                    'max_width' => 1920,
                    'watermark' => [
                        'enabled'  => false,
                        'path'     => \App\Support\Brand\BrandIsolation::watermarkPublicRelativePath(),
                        'position' => 'center',
                        'opacity'  => 90
                    ]
                ]
            );
            $data['hero_image_path'] = $compressionResult['path'];
            $heroImageProcessed = true;
        }

        // Handle document uploads
        $documentFields = [
            'spa_document' => 'spa_document_path',
            'desk_document' => 'desk_document_path',
            'other_document' => 'other_document_path'
        ];
        
        foreach ($documentFields as $field => $pathField) {
            if ($request->hasFile($field)) {
                if ($listing->$pathField) {
                    \App\Support\Brand\BrandIsolation::deletePublicPath($listing->$pathField);
                }
                
                $file = $request->file($field);
                $path = \App\Support\Brand\BrandIsolation::storePublic($file, 'listings', 'documents');
                $data[$pathField] = $path;
            }
            unset($data[$field]);
        }

        // For draft updates, set default values for null required fields
        if ($request->input('action') === 'draft') {
            $defaultValues = [
                'unit_number' => $data['unit_number'] ?? 'DRAFT-' . uniqid(),
                'ownership_type' => $data['ownership_type'] ?? 'freehold',
                'completion_status' => $data['completion_status'] ?? 'Completed',
            ];
            $data = array_merge($defaultValues, $data);
        }

        // ========== التحقق من أن القائمة كانت مرفوضة ويتم إعادة نشرها ==========
        $isResubmitting = ($wasRejected && $newStatus === 'published');

        // Editing an approved listing sends it back for approval — unless the editor
        // is an approver themselves (they could just approve it again anyway).
        // Judge against the area the listing will have after this save (moving it into
        // Dubai hands approval to the Dubai branch admin).
        $approvalProbe = (clone $listing)->forceFill(['area_id' => $data['area_id'] ?? $listing->area_id]);
        $needsReapproval = $listing->approved && ! $this->canApproveListings($user, $approvalProbe);
        if ($needsReapproval) {
            $data['approved'] = false;
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }
        
        // if ($isResubmitting) {
        //     $data['rejection_reason'] = null;
        //     $data['rejected_by'] = null;
        //     $data['rejected_at'] = null;
           
        // }

        // Update listing
        $listing->update($data);

        // Handle floor plans upload with compression
        if ($request->hasFile('floor_plans')) {
            $floorPlanNames = $request->floor_plan_names ?? [];
            $maxOrder = $listing->floorPlans()->max('order') ?? -1;
            
            foreach ($request->file('floor_plans') as $index => $floorPlanFile) {
                $compressionResult = ImageHelper::compressAndConvertToWebP(
                    $floorPlanFile,
                    "listings/floor_plans",
                    [
                        'quality' => 85,
                        'max_width' => 1600,
                        'watermark' => [
                            'enabled'  => false,
                            'path'     => \App\Support\Brand\BrandIsolation::watermarkPublicRelativePath(),
                            'position' => 'center',
                            'opacity'  => 90
                        ]
                    ]
                );
                
                $floorPlanName = $floorPlanNames[$index] ?? $floorPlanFile->getClientOriginalName();
                
                $listing->floorPlans()->create([
                    'name' => $floorPlanName,
                    'image_path' => $compressionResult['path'],
                    'order' => $maxOrder + $index + 1
                ]);
            }
        }
     
        // Apply the user's chosen order to existing gallery rows before adding new ones.
        // Frontend sends `gallery_orders[ID]=N` for each kept existing image.
        if ($request->has('gallery_orders')) {
            $galleryOrders = $request->input('gallery_orders', []);
            if (is_array($galleryOrders)) {
                foreach ($galleryOrders as $galleryId => $orderValue) {
                    $listing->galleryImages()
                        ->where('id', (int) $galleryId)
                        ->update(['order' => (int) $orderValue]);
                }
            }
        }

        if ($request->hasFile('gallery')) {
            $maxOrder = $listing->galleryImages()->max('order') ?? -1;
            $setFirstAsHero = $request->has('hero_image_from_gallery') && $request->input('hero_image_from_gallery') === 'first_new_image';

            // `new_gallery_order[i]` (parallel to `gallery[i]`) carries the final
            // sort position for each newly-uploaded file. Falls back to append order.
            $newOrder = $request->input('new_gallery_order', []);
            if (!is_array($newOrder)) {
                $newOrder = [];
            }

            foreach ($request->file('gallery') as $index => $galleryFile) {
                $compressionResult = ImageHelper::compressAndConvertToWebP(
                    $galleryFile,
                    "listings/gallery",
                    [
                        'quality' => 85,
                        'max_width' => 1920,
                        'watermark' => [
                            'enabled'  => false,
                            'path'     => \App\Support\Brand\BrandIsolation::watermarkPublicRelativePath(),
                            'position' => 'center',
                            'opacity'  => 90
                        ]
                    ]
                );
                $galleryImage = $listing->galleryImages()->create([
                    'name' => $galleryFile->getClientOriginalName(),
                    'image_path' => $compressionResult['path'],
                    'order' => isset($newOrder[$index]) ? (int) $newOrder[$index] : $maxOrder + $index + 1,
                ]);

                if ($setFirstAsHero && $index === 0 && !$heroImageProcessed) {
                    $listing->update([
                        'hero_image_path' => $compressionResult['path']
                    ]);
                    $heroImageProcessed = true;
                }
            }
        }

        if (!$heroImageProcessed && $request->has('hero_image_from_gallery') && is_numeric($request->input('hero_image_from_gallery'))) {
            $heroGalleryImageId = $request->input('hero_image_from_gallery');
            $heroGalleryImage = $listing->galleryImages()->find($heroGalleryImageId);
            
            if ($heroGalleryImage) {
                $listing->update([
                    'hero_image_path' => $heroGalleryImage->image_path
                ]);
                $heroImageProcessed = true;
            }
        }
        // Make sure the hero still points to something that exists in the gallery.
            if (!$heroImageProcessed) {
                $listing->refresh();
                $galleryPaths = $listing->galleryImages()->orderBy('order')->pluck('image_path');
                $hero = $listing->hero_image_path;

                $heroInvalid = !$hero
                    || !\App\Support\Brand\BrandStorage::publicExists($hero)
                    || ($galleryPaths->isNotEmpty() && !$galleryPaths->contains($hero));

                if ($heroInvalid) {
                    $listing->update(['hero_image_path' => $galleryPaths->first()]); // null if no gallery
                }
            }
        
        if ($request->has('imported_floor_plans')) {
            foreach ($request->imported_floor_plans as $importedPlanData) {
                $projectFloorPlan = \App\Models\FloorPlanImage::find($importedPlanData['project_floor_plan_id']);
                if ($projectFloorPlan) {
                    $listing->floorPlans()->create([
                        'name' => $importedPlanData['name'] ?? $projectFloorPlan->name,
                        'image_path' => $projectFloorPlan->image_path,
                        'order' => $projectFloorPlan->sort_order,
                        'is_from_project' => true,
                        'project_floor_plan_id' => $importedPlanData['project_floor_plan_id']
                    ]);
                }
            }
        }
        
        // Append additional documents
        if ($request->hasFile('additional_documents') && Schema::hasTable('listing_additional_documents')) {
            $maxOrder = $listing->additionalDocuments()->max('order') ?? -1;
            foreach ($request->file('additional_documents') as $index => $file) {
                if (!$file->isValid()) continue;
                $path = \App\Support\Brand\BrandIsolation::storePublic($file, 'listings', 'additional_documents');
                $listing->additionalDocuments()->create([
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'order' => $maxOrder + $index + 1
                ]);
            }
        }

        DB::commit();

        // ========== إرسال إشعار إذا تم إعادة إرسال القائمة بعد الرفض ==========
        if ($isResubmitting || ($needsReapproval && $listing->status === 'published')) {
            $this->sendResubmissionNotification($listing, $user);
        }

        // Reload relationships
        $listing->load(['propertyType', 'area', 'agent', 'owner', 'developer', 'addedBy', 'floorPlans', 'galleryImages', 'additionalDocuments']);

        $this->clearCache();
        $this->clearSpecificCache($listing->id);

        $successMessage = 'Listing updated successfully';
        if ($request->has('action')) {
            if ($request->action === 'publish') {
                $successMessage = ($isResubmitting || $needsReapproval)
                    ? 'Listing has been resubmitted for approval successfully.'
                    : 'Listing published successfully';
            } elseif ($request->action === 'draft') {
                $successMessage = 'Listing saved as draft successfully';
            } elseif ($request->action === 'preview') {
                $successMessage = 'Listing updated for preview successfully';
            }
        }

        return ApiResponse::success(
            new ListingResource($listing),
            $successMessage
        );
        
    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Failed to update listing', [
            'listing_id' => $listingId,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return ApiResponse::error('Failed to update listing: ' . $e->getMessage());
    }
}

/**
 * Same rule update() uses to decide who may edit a listing.
 */
private function canEditListing($user, Listing $listing): bool
{
    return (int) $listing->added_by === (int) $user->id
        || (int) $listing->agent_id === (int) $user->id
        || $user->hasRole('super_admin')
        || $user->canEditListings($listing->agent_id)
        || app(ListingApprovalPolicy::class)->canEditAsDubaiApprover($user, $listing);
}

/**
 * Same rule approve()/reject() use to decide who may approve listings.
 */
private function canApproveListings($user, Listing $listing): bool
{
    return app(ListingApprovalPolicy::class)->canApprove($user, $listing);
}

/**
 * Send notification to managers when a rejected listing is resubmitted
 */
private function sendResubmissionNotification($listing, $user)
{
    try {
        // Dubai listings → Dubai branch admins; others → listing-team managers + agent's team lead.
        $notifiedIds = app(ListingApprovalPolicy::class)->notifyApprovers($listing);

        \Log::info('Resubmission notification sent', [
            'listing_id' => $listing->id,
            'resubmitted_by' => $user->id,
            'notified_managers' => $notifiedIds,
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Failed to send resubmission notification: ' . $e->getMessage());
    }
}
    public function destroy($listing): JsonResponse
    {
        try {
            $user = Auth::user();
            $listing = Listing::find($listing);
            
            if (!$listing) {
                return ApiResponse::error('Listing Not found', 404);
            }

            // Same ownership/hierarchy rules as update()
            if ($listing->added_by !== $user->id && $listing->agent_id !== $user->id && ! $user->hasRole('super_admin') && !$user->canEditListings($listing->agent_id)) {
                return ApiResponse::error('You are Not authorized to delete this listing', 403);
            }
            
            // Delete documents
            $documentPaths = [
                $listing->spa_document_path,
                $listing->desk_document_path,
                $listing->other_document_path
            ];
            
            foreach ($documentPaths as $path) {
                if ($path) {
                    ImageHelper::deleteImage($path);
                }
            }
            
            // Delete floor plans
            foreach ($listing->floorPlans->whereNull('project_floor_plan_id') as $floorPlan) {
                if ($floorPlan->image_path) {
                    ImageHelper::deleteImage($floorPlan->image_path);
                }
                $floorPlan->delete();
            }

            // Delete gallery images
            foreach ($listing->galleryImages as $galleryImage) {
                if ($galleryImage->image_path) {
                    ImageHelper::deleteImage($galleryImage->image_path);
                }
                $galleryImage->delete();
            }
            foreach ($listing->additionalDocuments as $galleryImage) {
                if ($galleryImage->path) {
                    ImageHelper::deleteImage($galleryImage->path);
                }
                $galleryImage->delete();
            }
            
            $listingId = $listing->id;
            $listing->delete();

            $this->clearCache();
            $this->clearSpecificCache($listingId);

            return ApiResponse::success(null, 'Listing deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete listing: ' . $e->getMessage());
        }
    }

    
    public function getStatistics(Request $request): JsonResponse
    {
        try {
            $cacheKey = self::listingStatsCacheKey($request);
            
            if (method_exists(Cache::getStore(), 'tags')) {
                $stats = Cache::tags([self::CACHE_TAG])->remember($cacheKey, 900, function () use ($request) {
                    return $this->getStatisticsData($request);
                });
            } else {
                $stats = Cache::remember($cacheKey, 900, function () use ($request) {
                    return $this->getStatisticsData($request);
                });
            }
            
            return ApiResponse::success(
                $stats,
                'Listings statistics retrieved successfully'
            );
        } catch (\Exception $e) {
            // Fallback بدون cache
            return ApiResponse::error('Failed to retrieve listings statistics: ' . $e->getMessage());
        }
    }

   
    private function getStatisticsData(Request $request): array
    {
        $user = Auth::user();
        $myListings = $request->has('my_listings') && $request->boolean('my_listings');
        
        if ($user->hasRole('sales') || $myListings) {
            $baseQuery = Listing::where('added_by', $user->id);
            $totalListings = $baseQuery->count();
            $draftListings = $baseQuery->clone()->where('listing_status', 'draft')->count();
            $submittedListings = $baseQuery->clone()->where('listing_status', 'submitted')->count();
            $approvedListings = $baseQuery->clone()->where('listing_status', 'approved')->count();
        } else {
            $totalListings = Listing::count();
            $draftListings = Listing::where('listing_status', 'draft')->count();
            $submittedListings = Listing::where('listing_status', 'submitted')->count();
            $approvedListings = Listing::where('listing_status', 'approved')->count();
        }

        return [
            'total_listings' => $totalListings,
            'draft_listings' => $draftListings,
            'submitted_listings' => $submittedListings,
            'approved_listings' => $approvedListings,
            'draft_percentage' => $totalListings > 0 ? round(($draftListings / $totalListings) * 100, 2) : 0,
            'submitted_percentage' => $totalListings > 0 ? round(($submittedListings / $totalListings) * 100, 2) : 0,
            'approved_percentage' => $totalListings > 0 ? round(($approvedListings / $totalListings) * 100, 2) : 0,
            'is_my_listings' => $myListings,
        ];
    }

    
    private function clearCache(): void
    {
        try {
            // Epoch/version bumps invalidate hashed file-driver keys without Cache::flush().
            if (Auth::check()) {
                self::bumpUserCacheVersion((int) Auth::id());
            }
            self::bumpIndexCacheEpoch();
            self::bumpShowCacheEpoch();
            self::bumpStatsCacheEpoch();

            if (method_exists(Cache::getStore(), 'tags')) {
                Cache::tags([self::CACHE_TAG])->flush();
                \Log::info('Listings cache cleared using tags');
            } else {
                $this->clearCacheWithoutTags();
            }
        } catch (\Exception $e) {
            \Log::warning('Listings cache clear error: ' . $e->getMessage());
            // Never fall through to Cache::flush() — protect Bitrix/SI/mobile keys.
            if (Auth::check()) {
                self::bumpUserCacheVersion((int) Auth::id());
            }
            self::bumpIndexCacheEpoch();
            self::bumpShowCacheEpoch();
            self::bumpStatsCacheEpoch();
        }
    }

    /** Cache key suffix bumped on writes; safe across drivers without tag support. */
    public static function getUserCacheVersion(int $userId): string
    {
        return (string) Cache::get(self::CACHE_PREFIX . 'ver_user_' . $userId, '0');
    }

    public static function bumpUserCacheVersion(int $userId): void
    {
        Cache::put(
            self::CACHE_PREFIX . 'ver_user_' . $userId,
            (string) (microtime(true) * 1000),
            86400 * 30
        );
    }

    public static function getIndexCacheEpoch(): string
    {
        return (string) Cache::get(self::CACHE_PREFIX . 'index_epoch', '0');
    }

    public static function bumpIndexCacheEpoch(): void
    {
        Cache::put(
            self::CACHE_PREFIX . 'index_epoch',
            (string) (microtime(true) * 1000),
            86400 * 30
        );
    }

    public static function getShowCacheEpoch(): string
    {
        return (string) Cache::get(self::CACHE_PREFIX . 'show_epoch', '0');
    }

    public static function bumpShowCacheEpoch(): void
    {
        Cache::put(
            self::CACHE_PREFIX . 'show_epoch',
            (string) (microtime(true) * 1000),
            86400 * 30
        );
    }

    public static function getStatsCacheEpoch(): string
    {
        return (string) Cache::get(self::CACHE_PREFIX . 'stats_epoch', '0');
    }

    public static function bumpStatsCacheEpoch(): void
    {
        Cache::put(
            self::CACHE_PREFIX . 'stats_epoch',
            (string) (microtime(true) * 1000),
            86400 * 30
        );
    }

    /**
     * @param  int|string  $listingId
     */
    public static function listingShowCacheKey($listingId, $userId): string
    {
        $uid = $userId !== null && $userId !== '' ? (int) $userId : 0;

        return self::CACHE_PREFIX . 'show_' . \App\Support\Brand\BrandIsolation::trustedKey() . '_' . $listingId . '_u' . $uid . '_e' . self::getShowCacheEpoch();
    }

    public static function listingStatsCacheKey(Request $request): string
    {
        $user = Auth::user();
        $myListings = $request->boolean('my_listings');
        // Match getStatisticsData(): sales and my_listings queries are per-user.
        $userScoped = $user && ($user->hasRole('sales') || $myListings);
        $scope = $userScoped ? ('u' . (int) $user->id) : 'global';

        return self::CACHE_PREFIX . 'stats_' . \App\Support\Brand\BrandIsolation::trustedKey() . \App\Support\Branch\BranchView::cacheSuffix() . '_' . $scope . '_e' . self::getStatsCacheEpoch() . '_' . md5(serialize($request->all()));
    }

    /**
     * Public, static cache invalidator usable from other controllers
     * (e.g. ListingAccessRequestController after a bulk agent reassignment).
     * Bumps the per-user version (works on every driver) AND flushes the
     * shared tag if the cache store supports it.
     */
    public static function clearListingsCacheFor(?int $userId = null): void
    {
        try {
            if ($userId) {
                self::bumpUserCacheVersion($userId);
            }
            self::bumpIndexCacheEpoch();
            self::bumpShowCacheEpoch();
            self::bumpStatsCacheEpoch();
            if (method_exists(Cache::getStore(), 'tags')) {
                Cache::tags([self::CACHE_TAG])->flush();
            }
        } catch (\Exception $e) {
            \Log::warning('Listings cache clear (static) error: ' . $e->getMessage());
            if ($userId) {
                self::bumpUserCacheVersion($userId);
            }
            self::bumpIndexCacheEpoch();
            self::bumpShowCacheEpoch();
            self::bumpStatsCacheEpoch();
        }
    }

   
    private function clearCacheWithoutTags(): void
    {
        try {
            $cacheDriver = config('cache.default');
            
            if ($cacheDriver === 'redis') {
                $this->clearRedisCache();
            } 
            elseif ($cacheDriver === 'file') {
                // Hashed file keys cannot be prefix-scanned reliably; epochs already bumped.
                \Log::info('Listings file cache invalidated via version/epoch bumps');
            }
            else {
                \Log::info('Listings cache invalidated via version/epoch bumps for driver: ' . $cacheDriver);
            }
            
            \Log::info('Listings cache cleared without tags for driver: ' . $cacheDriver);
        } catch (\Exception $e) {
            \Log::warning('Listings cache clear without tags error: ' . $e->getMessage());
            // Do not rethrow into a global flush path.
        }
    }

   
    private function clearRedisCache(): void
    {
        $redis = Cache::getRedis();
        $iterator = null;
        $patterns = [
            self::CACHE_PREFIX . 'index_*',
            self::CACHE_PREFIX . 'index_json_*',
            self::CACHE_PREFIX . 'my_*',
            self::CACHE_PREFIX . 'my_json_*',
            self::CACHE_PREFIX . 'show_*',
            self::CACHE_PREFIX . 'stats_*'
        ];
        
        $totalDeleted = 0;
        
        foreach ($patterns as $pattern) {
            $iterator = null;
            do {
                $keys = $redis->scan($iterator, $pattern, 100);
                if (!empty($keys)) {
                    $redis->del($keys);
                    $totalDeleted += count($keys);
                }
            } while ($iterator > 0);
        }
        
        \Log::info("Deleted {$totalDeleted} Redis cache keys for listings");
    }

    
    private function clearFileCache(): void
    {
        $storage = Storage::disk('framework_cache');
        $files = $storage->files();
        $deletedCount = 0;
        
        $patterns = [
            self::CACHE_PREFIX . 'index_',
            self::CACHE_PREFIX . 'index_json_',
            self::CACHE_PREFIX . 'my_',
            self::CACHE_PREFIX . 'my_json_',
            self::CACHE_PREFIX . 'show_',
            self::CACHE_PREFIX . 'stats_'
        ];
        
        foreach ($files as $file) {
            foreach ($patterns as $pattern) {
                if (str_contains($file, $pattern)) {
                    $storage->delete($file);
                    $deletedCount++;
                    break;
                }
            }
        }
        
        \Log::info("Deleted {$deletedCount} file cache keys for listings");
    }

   
    private function clearSpecificCache(int $listingId): void
    {
        try {
            // Invalidate all user-scoped show entries for this listing (and others) via epoch.
            self::bumpShowCacheEpoch();
            // Legacy unscoped key (pre-6A) + current caller's key if still warm.
            Cache::forget(self::CACHE_PREFIX . 'show_' . \App\Support\Brand\BrandIsolation::trustedKey() . '_' . $listingId);
            Cache::forget(self::listingShowCacheKey($listingId, Auth::id()));
            \Log::info('Cleared specific cache for listing: ' . $listingId);
        } catch (\Exception $e) {
            \Log::warning('Listing cache clear error: ' . $e->getMessage());
            self::bumpShowCacheEpoch();
        }
    }

    private function fallbackIndex(Request $request, \Exception $e = null): JsonResponse
    {
        try {
            $result = $this->getListingsData($request);
            return ApiResponse::success(
                ListingGridResource::collection($result['listings']),
                'Listings retrieved successfully (cache fallback)',
                200,
                $result['pagination']
            );
        } catch (\Exception $fallbackError) {
            \Log::error('Listings fallback error: ' . $fallbackError->getMessage());
            return ApiResponse::error('Failed to retrieve listings');
        }
    }

   
    private function fallbackShow($listing, \Exception $e = null): JsonResponse
    {
        try {
            $result = $this->getListingData($listing);
            return ApiResponse::success(
                new ListingResource($result['listing']),
                'Listing retrieved successfully (cache fallback)',
                200,
                $result['permissions']
            );
        } catch (\Exception $fallbackError) {
            \Log::error('Listing fallback error: ' . $fallbackError->getMessage());
            return ApiResponse::error('Failed to retrieve listing');
        }
    }

   
    public function clearCacheManual(): JsonResponse
    {
        try {
            $this->clearCache();
            return ApiResponse::success(null, 'Listings cache cleared successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to clear cache: ' . $e->getMessage());
        }
    }

    
    public function checkCacheStatus(): JsonResponse
    {
        try {
            $cacheDriver = config('cache.default');
            $status = [
                'driver' => $cacheDriver,
                'supports_tags' => method_exists(Cache::getStore(), 'tags'),
                'cache_prefix' => self::CACHE_PREFIX,
                'cache_tag' => self::CACHE_TAG,
            ];
            
            return ApiResponse::success($status, 'Listings cache status retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to check cache status: ' . $e->getMessage());
        }
    }

    
    public function deleteFloorPlan($listing, $floorPlan): JsonResponse
    {
        try {
            $user = Auth::user();
            $listing = Listing::find($listing);
            $floorPlan = FloorPlan::find($floorPlan);
            
            if (!$listing || !$floorPlan) {
                return ApiResponse::error('Listing or floor plan Not found', 404);
            }

            // Same rule as update(): whoever may edit the listing may remove its floor plans.
            // (Was "sales must be the listing agent" with a strict !==, which rejected agents
            // who created the listing for someone else, and int-vs-string ids.)
            if (! $this->canEditListing($user, $listing)) {
                return ApiResponse::error('You are not authorized to edit this listing', 403);
            }

            // Check if floor plan belongs to listing
            if ((int) $floorPlan->floor_planable_id !== (int) $listing->id || $floorPlan->floor_planable_type !== Listing::class) {
                return ApiResponse::error('Floor plan Not found for this listing', 404);
            }
            
            if ($floorPlan->image_path && $floorPlan->is_from_project==0) {
                ImageHelper::deleteImage($floorPlan->image_path);
            }
            
            $floorPlan->delete();

            // show() is cached — without this the deleted plan comes back on refresh.
            $this->clearCache();
            $this->clearSpecificCache($listing->id);

            return ApiResponse::success(null, 'Floor plan deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete floor plan: ' . $e->getMessage());
        }
    }

    
    public function deleteGalleryImage($listing, $galleryImage): JsonResponse
    {
        try {
            $user = Auth::user();
            $listing = Listing::find($listing);
            $galleryImage = GalleryImage::find($galleryImage);
            
            if (!$listing || !$galleryImage) {
                return ApiResponse::error('Listing or gallery image Not found', 404);
            }
            
            if ($user->hasRole('sales') && (int) $listing->agent_id !== (int) $user->id) {
                return ApiResponse::error('Access denied', 403);
            }

            // Check if gallery image belongs to listing
            if ((int) $galleryImage->imageable_id !== (int) $listing->id || $galleryImage->imageable_type !== Listing::class) {
                return ApiResponse::error('Gallery image Not found for this listing', 404);
            }

            if ($galleryImage->image_path) {
                ImageHelper::deleteImage($galleryImage->image_path);
            }

            $wasHero = $listing->hero_image_path  && $listing->hero_image_path === $galleryImage->image_path;

                if ($galleryImage->image_path) {
                    ImageHelper::deleteImage($galleryImage->image_path);
                }

                $galleryImage->delete();

                if ($wasHero) {
                    $next = $listing->galleryImages()->orderBy('order')->first();
                    $listing->update(['hero_image_path' => $next?->image_path]); // null if none left
                }

            $this->clearCache();
            $this->clearSpecificCache($listing->id);

            return ApiResponse::success(null, 'Gallery image deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete gallery image: ' . $e->getMessage());
        }
    }

    /**
     * Update floor plan order
     */
    public function updateFloorPlaNorder(Request $request, $listing): JsonResponse
    {
        try {
            $user = Auth::user();
            $listing = Listing::find($listing);
            
            if (!$listing) {
                return ApiResponse::error('Listing Not found', 404);
            }
            
            if ($user->hasRole('sales') && $listing->agent_id !== $user->id) {
                return ApiResponse::error('Access denied', 403);
            }
            
            $request->validate([
                'floor_plans' => 'required|array',
                'floor_plans.*.id' => 'required|exists:floor_plans,id',
                'floor_plans.*.order' => 'required|integer'
            ]);
            
            foreach ($request->floor_plans as $item) {
                $floorPlan = FloorPlan::find($item['id']);
                
                // Verify floor plan belongs to listing
                if ($floorPlan && $floorPlan->floor_planable_id === $listing->id && $floorPlan->floor_planable_type === Listing::class) {
                    $floorPlan->update(['order' => $item['order']]);
                }
            }
            
            return ApiResponse::success(null, 'Floor plan order updated successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to update floor plan order: ' . $e->getMessage());
        }
    }
public function toggleArchive($id)
{
    try {
        $property = Listing::findOrFail($id);
        
        // التحقق من الصلاحيات
        if (Auth::user()->hasRole('sales') && $property->agent_id !== Auth::id()) {
            return ApiResponse::error('Access denied', 403);
        }

        $property->update([
            'is_archived' => !$property->is_archived
        ]);

        $this->clearCache();

        return ApiResponse::success(
            new ListingResource($property->fresh()),
            'Property archive status updated successfully'
        );

    } catch (\Exception $e) {
        return ApiResponse::error('Failed to update archive status: ' . $e->getMessage());
    }
}

public function updatePaymentBreakdown(Request $request, $id): JsonResponse
{
    try {
        $listing = Listing::findOrFail($id);
        $user = Auth::user();

        if (! $user) {
            return ApiResponse::error('Access denied', 403);
        }

        $isAdmin = $user->hasRole('super_admin') || $user->hasRole('admin');
        $isAssignedAgent = (int) $listing->agent_id === (int) $user->id;

        // Sales and other non-admin roles: assigned agent only.
        if (! $isAdmin && ! $isAssignedAgent) {
            return ApiResponse::error('You can only add payment breakdown to your own listings.', 403);
        }

        $maxAmount = 'max:' . \App\Http\Requests\Listing\ListingRequest::MAX_AMOUNT;
        $validated = $request->validate([
            'original_price' => "nullable|numeric|min:0|$maxAmount",
            'price' => "nullable|numeric|min:0|$maxAmount",
            'selling_price' => "nullable|numeric|min:0|$maxAmount",
            'payment_plan' => 'nullable',
            'payment_breakdown' => 'nullable',
            'assignment_expense_lines' => 'nullable',
            'noc_percentage' => 'nullable|integer|min:0',
            'noc_fixed_amount' => "nullable|integer|min:0|$maxAmount",
            'handover_date' => 'nullable|date',
        ]);

        $isRent = strtolower(trim((string) $listing->listing_status)) === 'rent';
        if (! $isRent && ! ListingRequest::breakdownOptional() && ListingRequest::isUnderConstructionStatus($listing->completion_status)) {
            $sellingForCheck = $validated['selling_price'] ?? $validated['price'] ?? $listing->price;
            $opForCheck = array_key_exists('original_price', $validated)
                ? $validated['original_price']
                : $listing->original_price;
            $breakdownError = ListingRequest::paymentBreakdownError(
                $request->has('payment_plan') ? $request->input('payment_plan') : $listing->payment_plan,
                $request->has('payment_breakdown') ? $request->input('payment_breakdown') : $listing->payment_breakdown,
                $opForCheck ?: $sellingForCheck
            );
            if ($breakdownError) {
                return ApiResponse::error($breakdownError, 422);
            }
        }

        $updates = [];

        if (array_key_exists('original_price', $validated)) {
            $updates['original_price'] = $validated['original_price'];
        }

        $selling = $validated['selling_price'] ?? $validated['price'] ?? null;
        if ($selling !== null) {
            $updates['price'] = $selling;
            if (Schema::hasColumn('listings', 'selling_price')) {
                $updates['selling_price'] = $selling;
            }
        }

        if ($request->has('payment_plan')) {
            $plan = $request->input('payment_plan');
            if (is_string($plan)) {
                $decoded = json_decode($plan, true);
                $updates['payment_plan'] = $decoded !== null ? $decoded : [$plan];
            } elseif (is_array($plan)) {
                $updates['payment_plan'] = $plan;
            }
        }

        if ($request->has('payment_breakdown')) {
            $breakdown = $request->input('payment_breakdown');
            if (is_string($breakdown)) {
                $decoded = json_decode($breakdown, true);
                $updates['payment_breakdown'] = is_array($decoded) ? $decoded : [];
            } elseif (is_array($breakdown)) {
                $updates['payment_breakdown'] = $breakdown;
            } else {
                $updates['payment_breakdown'] = [];
            }
        }

        if (array_key_exists('noc_percentage', $validated)) {
            $updates['noc_percentage'] = $validated['noc_percentage'];
        } 
        if (array_key_exists('noc_fixed_amount', $validated)) {
            $updates['noc_fixed_amount'] = $validated['noc_fixed_amount'];
        }

        if (array_key_exists('handover_date', $validated)) {
            $updates['handover_date'] = $validated['handover_date'];
        }

        if ($request->has('assignment_expense_lines')) {
            $lines = $request->input('assignment_expense_lines');
            if (is_string($lines)) {
                $decoded = json_decode($lines, true);
                $updates['assignment_expense_lines'] = is_array($decoded) ? $decoded : [];
            } elseif (is_array($lines)) {
                $updates['assignment_expense_lines'] = $lines;
            } else {
                $updates['assignment_expense_lines'] = [];
            }
        }

        if ($updates !== []) {
            $listing->update($updates);
        }

        $this->clearCache();
        $this->clearSpecificCache($listing->id);

        $listing->load(['propertyType', 'area', 'agent', 'project']);

        return ApiResponse::success(
            new ListingGridResource($listing->fresh(['agent', 'propertyType', 'area', 'project'])),
            'Payment breakdown updated successfully'
        );
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to update payment breakdown: '.$e->getMessage(), 500);
    }
}

public function toggleStatus($id)
{
    try {
        $property = Listing::findOrFail($id);

        $user = Auth::user();
        $isAdmin = $user->hasRole('super_admin') || $user->hasRole('admin');
        $isAssignedAgent = (int) $property->agent_id === (int) $user->id;
        $isListingTeamLead = $user->hasRole('team_lead') && $user->is_listing_team;
        $isListingTeamManager = $user->hasRole('manager') && $user->listing_team;

        if (! $isAdmin && ! $isAssignedAgent && ! $isListingTeamLead && ! $isListingTeamManager) {
            return ApiResponse::error('Access denied', 403);
        }

        $property->update([
            'is_active' => !$property->is_active
        ]);

        $this->clearCache();

        return ApiResponse::success(
            new ListingResource($property->fresh()),
            'Property status updated successfully'
        );

    } catch (\Exception $e) {
        return ApiResponse::error('Failed to update property status: ' . $e->getMessage());
    }
}

public function assignAgent(Request $request, $id)
{
    try {
        $currentUser = Auth::user();

        // السماح بالدور المناسب
        if (! $currentUser->hasRole(['admin','super_admin','team_lead','manager'])) {
            return ApiResponse::error('Access denied', 403);
        }
        if(auth()->user()->id==$request->agent_id){
             return ApiResponse::error('You canNot assign an agent to Your self', 403);
        }
            
        // جلب property
        $property = Listing::with(['agent'])->findOrFail($id);
        if ($currentUser->hasAnyRole(['manager']) && $currentUser->listing_team==1) {
        }
        // لو المدير أو تيم ليد، تأكد property تبعته أو تبع agent من تحته
        elseif ($currentUser->hasRole(['team_lead','manager'])) {

            // جلب جميع الـ agent المسموح بهم (التحتيه)
            $allowedAgentIds = User::where(function($q) use ($currentUser) {
                $q->where('id', $currentUser->id)
                  ->orWhere('parent_id', $currentUser->id)
                  ->orWhereHas('parent', function($parentQuery) use ($currentUser) {
                      $parentQuery->where('parent_id', $currentUser->id);
                  });
            })->pluck('id')->toArray();

            // تأكد إن property agent_id تبع التحتيه أو هو نفسه
            if ($property->agent_id && !in_array($property->agent_id, $allowedAgentIds)) {
                return ApiResponse::error('You canNot assign an agent to a property that does Not belong to your hierarchy', 403);
            }
        }

        // Validation للـ agent الجديد
        $request->validate([
            'agent_id' => ['required','exists:users,id', function($attribute, $value, $fail) use ($currentUser) {
                // نفس قاعدة التحتيه
                if ($currentUser->hasRole(['team_lead','manager'])) {
                    $allowedAgentIds = User::where(function($q) use ($currentUser) {
                        $q->where('id', $currentUser->id)
                          ->orWhere('parent_id', $currentUser->id)
                          ->orWhereHas('parent', function($parentQuery) use ($currentUser) {
                              $parentQuery->where('parent_id', $currentUser->id);
                          });
                    })->pluck('id')->toArray();

                    // Listing-team managers may assign to anyone in their own branch (all offices).
                    if ($currentUser->hasRole('manager') && $currentUser->listing_team == 1) {
                        $allowedAgentIds = array_merge($allowedAgentIds, $currentUser->getBranchUserIds());
                    }

                    if (!in_array((int) $value, array_map('intval', $allowedAgentIds), true)) {
                        $fail('You canNot assign this agent because they are Not under your hierarchy.');
                    }
                }
            }],
            'Notes' => 'nullable|string|max:1000'
        ]);

        $oldAgent = $property->agent;
        $newAgent = User::findOrFail($request->agent_id);

        if ($oldAgent && $oldAgent->id == $newAgent->id) {
            return ApiResponse::error('Property is already assigned to this agent', 422);
        }

        $property->update([
            'agent_id' => $request->agent_id,
            'assignment_Notes' => $request->Notes,
            'assigned_by' => $currentUser->id,
            'assigned_at' => Now()
        ]);

        // إن لم يكن المالك تابع للمستلم، انسخه له (أو أعد استخدام مالك مطابق) وحدّث الـ listing.
        $ownerChangedForNewAgent = false;
        if ($property->owner_id) {
            $currentOwner = Owner::find($property->owner_id);
            if ($currentOwner && (int) $currentOwner->added_by !== (int) $newAgent->id) {
                $existing = Owner::where('added_by', $newAgent->id)
                    ->where(function ($q) use ($currentOwner) {
                        $q->where(function ($q2) use ($currentOwner) {
                            $q2->where('email', $currentOwner->email)
                               ->where('phone_number', $currentOwner->phone_number);
                        })->orWhere(function ($q2) use ($currentOwner) {
                            $q2->where('first_name', $currentOwner->first_name)
                               ->where('last_name', $currentOwner->last_name)
                               ->where('phone_number', $currentOwner->phone_number);
                        });
                    })
                    ->first();

                if ($existing) {
                    $property->update([
                        'previous_owner_id' => $property->owner_id,
                        'owner_id' => $existing->id,
                    ]);
                } else {
                    $clone = $currentOwner->replicate(['added_by']);
                    $clone->added_by = $newAgent->id;
                    $clone->save();

                    $property->update([
                        'previous_owner_id' => $property->owner_id,
                        'owner_id' => $clone->id,
                    ]);
                }
                $ownerChangedForNewAgent = true;
            }
        }

        // إفراغ كاش owners عشان قائمة الـ owners للوكلاء تعكس النسخة/المالك الجديد فوراً.
        if ($ownerChangedForNewAgent) {
            OwnerController::clearOwnersCacheFor($newAgent->id);
            if ($oldAgent && $oldAgent->id != $newAgent->id) {
                OwnerController::clearOwnersCacheFor($oldAgent->id);
            }
        }

        // إشعارات كما في الكود السابق
        if ($newAgent) {
            try { $newAgent->Notify(new PropertyAssignedNotification($property, $currentUser)); } 
            catch (\Exception $e) { \Log::error($e->getMessage()); }
        }
        if ($oldAgent && $oldAgent->id != $newAgent->id) {
            try { $oldAgent->Notify(new PropertyUnassignedNotification($property, $currentUser)); } 
            catch (\Exception $e) { \Log::error($e->getMessage()); }
        }

        $this->clearCache();

        return ApiResponse::success(
            new ListingResource($property->fresh()),
            'Property assigned to agent successfully'
        );

    } catch (\Exception $e) {
        return ApiResponse::error('Failed to assign agent: ' . $e->getMessage());
    }
}

public function markAsConverted(Request $request, $id)
{
    try {
        $property = Listing::findOrFail($id);
        
        if (Auth::user()->hasRole('sales') && $property->agent_id !== Auth::id()) {
            return ApiResponse::error('Access denied', 403);
        }

        if (! $property->approved) {
            return ApiResponse::error('This listing is not approved yet, so it cannot be marked as sold.', 422);
        }

        $rules = [
            'sold_by' => 'required|in:me,oia,owner,a_to_a,another_agent',
            'agent_id' => 'required_if:sold_by,another_agent|exists:users,id',
        ];
        
        // A to A validation (كانت other_company)
        if ($request->sold_by === 'a_to_a') {
            $rules['a_to_a_details'] = 'required|array';
            $rules['a_to_a_details.company_name'] = 'required|string|max:255';
            $rules['a_to_a_details.agent_name'] = 'required|string|max:255';
            $rules['a_to_a_details.agent_phone'] = 'required|string|max:20';
            $rules['a_to_a_details.commercial_license'] = 'required|string|max:255';
        }
        
        // Sold by an OIA agent (me / another agent) → a deal will be created on this unit, so
        // the seller (same fields as the deal's seller party) + documents are required and
        // saved with the sale. Owner / A-to-A sales have no OIA deal → no seller step.
        $needsSeller = in_array($request->sold_by, ['me', 'another_agent'], true);
        $validator = $this->listingPartyValidator($request, $rules, $needsSeller ? 'seller' : null);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422, $validator->errors());
        }

        $updateData = [
            'status' => 'converted',
            'sold_by' => $request->sold_by,
            'converted_at' => now(),
            'converted_by' => Auth::id(),
            // "Sold by me" → the current user sold it (same as markAsRented), so the unit
            // shows in their deal "Select Unit" picker (sold_by_team filter).
            'sold_by_agent_id' => $request->sold_by === 'me'
                ? Auth::id()
                : ($request->agent_id ?? null),
        ];
        
        // Handle A to A details
        if ($request->sold_by === 'a_to_a' && $request->has('a_to_a_details')) {
            $updateData['sold_by_company_name'] = $request->a_to_a_details['company_name'];
            $updateData['sold_by_agent_name'] = $request->a_to_a_details['agent_name'];
            $updateData['sold_by_agent_phone'] = $request->a_to_a_details['agent_phone'];
            $updateData['commercial_license'] = $request->a_to_a_details['commercial_license'];
        }

        $sellerDocuments = $this->listingPartyDocuments($request, 'seller');

        DB::transaction(function () use ($property, $updateData, $request, $sellerDocuments, $needsSeller) {
            $property->update($updateData);

            if ($needsSeller) {
                ListingSellerParty::saveForListing($property, $request->input('seller_details'), $sellerDocuments);
            }
        });

        $this->clearCache();

        return ApiResponse::success(
            new ListingResource($property->fresh()),
            'Property marked as sold out successfully'
        );

    } catch (\Exception $e) {
        return ApiResponse::error('Failed to mark as converted: ' . $e->getMessage());
    }
}

public function markAsRented(Request $request, $id)
{
    try {
        $property = Listing::findOrFail($id);

        if (! $property->approved) {
            return ApiResponse::error('This listing is not approved yet, so it cannot be marked as rented.', 422);
        }

        $rules = [
            'rented_by' => 'required|in:me,oia,owner,a_to_a,another_agent',
            'agent_id' => 'required_if:rented_by,another_agent|exists:users,id',
            'rented_date' => 'nullable|date',
            'owner_id' => 'nullable|exists:owners,id'
        ];
        
        // A to A validation
        if ($request->rented_by === 'a_to_a') {
            $rules['a_to_a_details'] = 'required|array';
            $rules['a_to_a_details.company_name'] = 'required|string|max:255';
            $rules['a_to_a_details.agent_name'] = 'required|string|max:255';
            $rules['a_to_a_details.agent_phone'] = 'required|string|max:20';
            $rules['a_to_a_details.commercial_license'] = 'required|string|max:255';
        }
        
        // Rented by an OIA agent (me / another agent) → a rental deal will be created on this
        // unit, so the landlord + documents are required and saved with the rental.
        $needsLandlord = in_array($request->rented_by, ['me', 'another_agent'], true);
        $validator = $this->listingPartyValidator($request, $rules, $needsLandlord ? 'landlord' : null);
        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422, $validator->errors());
        }

        $updateData = [
            'status' => 'rented',
            'rented_by' => $request->rented_by,
            'rented_by_agent_id' => $request->rented_by === 'another_agent' ? $request->agent_id : Auth::id(),
            'rented_date' => $request->rented_date,
            'rented_owner_id' => $request->owner_id,
        ];

        // Handle A to A details
        if ($request->rented_by === 'a_to_a' && $request->has('a_to_a_details')) {
            $updateData['rented_by_company_name'] = $request->a_to_a_details['company_name'];
            $updateData['rented_by_agent_name'] = $request->a_to_a_details['agent_name'];
            $updateData['rented_by_agent_phone'] = $request->a_to_a_details['agent_phone'];
            $updateData['commercial_license'] = $request->a_to_a_details['commercial_license'];
        }

        $landlordDocuments = $this->listingPartyDocuments($request, 'landlord');

        DB::transaction(function () use ($property, $updateData, $request, $landlordDocuments, $needsLandlord) {
            $property->update($updateData);

            if ($needsLandlord) {
                ListingSellerParty::saveForListing($property, $request->input('landlord_details'), $landlordDocuments, 'landlord');
            }
        });
        $this->clearCache();

        return ApiResponse::success(
            new ListingResource($property->fresh()),
            'Property marked as rented successfully'
        );

    } catch (\Exception $e) {
        return ApiResponse::error('Failed to mark as rented: ' . $e->getMessage());
    }
}

public function revertFromRented($id)
{
    try {
        $property = Listing::findOrFail($id);
        
        DB::transaction(function () use ($property) {
            $property->update([
                'status' => 'active',
                'rented_by' => null,
                'rented_by_agent_id' => null,
                'rented_date' => null,
                'rented_owner_id' => null,
                'rented_by_company_name'=>null,
                'rented_by_agent_name'=>null,
                'rented_by_agent_phone'=>null,
                'commercial_license'=>null,
            ]);

            // Drop the rental's landlord unless a deal already uses it (the deal keeps its data).
            ListingSellerParty::deleteUnlinkedForListing($property, 'landlord');
        });
        $this->clearCache();

        return ApiResponse::success(
            new ListingResource($property->fresh()),
            'Property reverted from rented successfully'
        );

    } catch (\Exception $e) {
        return ApiResponse::error('Failed to revert: ' . $e->getMessage());
    }
}
public function revertFromConverted($id)
{
    try {
        $property = Listing::findOrFail($id);
        
        if (Auth::user()->hasRole('sales') && $property->agent_id !== Auth::id()) {
            return ApiResponse::error('Access denied', 403);
        }

        DB::transaction(function () use ($property) {
            $property->update([
                'status' => 'active',
                'sold_by' => null,
                'sold_by_agent_id' => null,
                'converted_at' => null,
                'converted_by' => null,
                'sold_by_company_name'=>null,
                'sold_by_agent_name'=>null,
                'sold_by_agent_phone'=>null,
                'commercial_license'=>null,
            ]);

            // Drop the sale's seller unless a deal already uses it (the deal keeps its data).
            ListingSellerParty::deleteUnlinkedForListing($property);
        });

        $this->clearCache();

        return ApiResponse::success(
            new ListingResource($property->fresh()),
            'Property reverted from sold out successfully'
        );

    } catch (\Exception $e) {
        return ApiResponse::error('Failed to revert from converted: ' . $e->getMessage());
    }
}
public function getAgents(Request $request)
{
    try {
        $agents = User::query()->whereHas('roles', function($query) {
                $query->whereNotIn('name', ['admin', 'super_admin']);
            })
            ->select('id', 'name', 'email', 'avatar', 'phone','display_name');
  // Filter by role
            if ($request->has('role')) {
                $agents=$agents->whereHas('roles', function($q) use ($request) {
                    $q->where('name', $request->role);
                });
            }
            // Listing-team managers see every agent's listings in My Listings (see
            // getListingsData), so the agent filter isn't limited to their own team either.
            $user=auth()->user();
            if($request->has('listings') && !($user->hasRole('manager') && $user->listing_team)){
                $allowedAgentIds = $user->getAllSubordinatesIds();
                $agents=$agents->whereIn('id',$allowedAgentIds);
            }
            // Assign-agent modal: listing-team managers only see users in their own branch
            // (same rule assignAgent() enforces), minus themselves.
            if ($request->boolean('for_assign') && $user->hasRole('manager') && $user->listing_team == 1) {
                $agents = $agents->whereIn('id', $user->getBranchUserIds())->where('id', '!=', $user->id);
            }
           if(!auth()->user()->hasAnyRole('branch_admin','admin','super_admin') && !(auth()->user()->hasRole('manager') &&  auth()->user()->is_listing_team)){
                $agents=$agents->where('status','active');
            }

           $agents = $agents->get()->map(function ($agent) {
                $agent->name = User::resolveDisplayName($agent);
                return $agent;
            });

        return response()->json([
            'status' => true,
            'data' => $agents,
            'message' => 'Agents retrieved successfully'
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Failed to retrieve agents: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * Set hero image from gallery
 */

public function setHeroImage(Request $request, $listingId): JsonResponse
{
    try {
        $listing = Listing::findOrFail($listingId);
        $galleryImageId = $request->input('gallery_image_id');

        // Same rule as update(): anyone who may edit the listing may pick its hero image
        // (was owner/agent/super_admin only, which refused admins and listing-team managers).
        $user = Auth::user();
        if (! $this->canEditListing($user, $listing)) {
            return ApiResponse::error('You are Not authorized to update this listing', 403);
        }

        $galleryImage = $listing->galleryImages()->where('id', $galleryImageId)->firstOrFail();

        $listing->update([
            'hero_image_path' => $galleryImage->image_path
        ]);

        $this->clearCache();
        $this->clearSpecificCache($listing->id);

        \Log::info('Hero image updated from gallery', [
            'listing_id' => $listingId,
            'gallery_image_id' => $galleryImageId,
            'hero_image_path' => $galleryImage->image_path
        ]);

        $heroImageUrl = asset('storage/' . $galleryImage->image_path);

        return ApiResponse::success([
            'hero_image_url' => $heroImageUrl,
            'message' => 'Hero image updated successfully'
        ], 'Hero image updated successfully');

    } catch (\Exception $e) {
        \Log::error('Failed to update hero image', [
            'listing_id' => $listingId,
            'error' => $e->getMessage()
        ]);
        
        return ApiResponse::error('Failed to update hero image: ' . $e->getMessage());
    }
}

public function validateUnitNumber(Request $request)
{
    $validator = Validator::make($request->all(), [
        'unit_number' => [
            'required',
            'string',
            'max:50',
            Rule::unique('listings', 'unit_number')
                ->where(function ($query) use ($request) {
                    $query->where('listing_status', $request->listing_status)
                          ->where('area_id', $request->area_id);
                })
        ],
        'listing_status' => 'required|in:Sale,Rent',
        'project_id' => 'required|exists:projects,id',
        'area_id' => 'required|exists:areas,id'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'exists' => true,
            'errors' => $validator->errors()
        ], 422);
    }

    return response()->json([
        'exists' => false,
        'message' => 'Unit number is available'
    ]);
}
 public function deleteAdditionalDocument($listing, $document): JsonResponse
    {
        try {
            $user = Auth::user();
            $listing = Listing::find($listing);
            $doc = ListingAdditionalDocument::find($document);
            if (!$listing || !$doc) {
                return ApiResponse::error('Listing or document Not found', 404);
            }
            if ($doc->listing_id != $listing->id) {
                return ApiResponse::error('Document Not found for this listing', 404);
            }
            if ($user->hasRole('sales') && $listing->agent_id !== $user->id) {
                return ApiResponse::error('Access denied', 403);
            }
            if ($doc->path && \App\Support\Brand\BrandStorage::diskHolding($doc->path) !== null) {
                \App\Support\Brand\BrandIsolation::deletePublicPath($doc->path);
            }
            $doc->delete();
            $this->clearCache();
            return ApiResponse::success(null, 'Additional document deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete document: ' . $e->getMessage());
        }
    }
    /**
     * Validator for mark-converted / mark-rented. With $partyType ('seller' / 'landlord') the
     * "{type}_details" + "{type}_documents" are required: name, phone, nationality,
     * residency; Passport always, National ID for residents.
     */
    private function listingPartyValidator(Request $request, array $rules, ?string $partyType): \Illuminate\Validation\Validator
    {
        $messages = [];
        $attributes = [];

        if ($partyType) {
            $d = "{$partyType}_details";
            $docs = "{$partyType}_documents";
            $label = ucfirst($partyType);

            $rules[$d] = 'required|array';
            $rules["{$d}.first_name"] = 'required|string|max:255';
            $rules["{$d}.last_name"] = 'required|string|max:255';
            $rules["{$d}.date_of_birth"] = 'nullable|date';
            $rules["{$d}.phone"] = 'required|string|max:50';
            $rules["{$d}.email"] = 'nullable|email|max:255';
            $rules["{$d}.nationality"] = 'required|string|max:255';
            $rules["{$d}.residency_status"] = 'required|in:resident,non_resident';
            $rules["{$d}.city"] = 'nullable|string|max:255';
            $rules["{$d}.country"] = 'nullable|string|max:255';
            $rules["{$d}.language"] = 'nullable|string|max:255';
            $rules[$docs] = 'required|array';
            $rules["{$docs}.*.document_type"] = 'required|in:' . implode(',', ListingSellerParty::DOCUMENT_TYPES);
            $rules["{$docs}.*.file"] = 'required|file|max:20480|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx';

            $messages = [
                "{$d}.required" => "{$label} details are required.",
                "{$d}.*.required" => "{$label} :attribute is required.",
                "{$docs}.required" => "{$label} documents are required.",
            ];
            $attributes = [
                "{$d}.first_name" => 'first name',
                "{$d}.last_name" => 'last name',
                "{$d}.phone" => 'phone',
                "{$d}.nationality" => 'nationality',
                "{$d}.residency_status" => 'residency status',
            ];
        }

        $validator = Validator::make($request->all(), $rules, $messages, $attributes);

        if ($partyType) {
            $validator->after(function ($v) use ($request, $partyType) {
                $docs = "{$partyType}_documents";
                $label = ucfirst($partyType);
                $types = collect((array) $request->input($docs, []))
                    ->filter(fn ($doc, $i) => $request->hasFile("{$docs}.{$i}.file"))
                    ->pluck('document_type')
                    ->all();

                if (! in_array('passport', $types, true)) {
                    $v->errors()->add("{$docs}.passport", "{$label} passport is required.");
                }
                if ($request->input("{$partyType}_details.residency_status") === 'resident'
                    && ! in_array('national_id', $types, true)) {
                    $v->errors()->add("{$docs}.national_id", "{$label} National ID is required for residents.");
                }
            });
        }

        return $validator;
    }

    /** Uploaded "{type}_documents[i][file|document_type]" as a flat list. */
    private function listingPartyDocuments(Request $request, string $partyType): array
    {
        $out = [];
        foreach ((array) $request->input("{$partyType}_documents", []) as $i => $doc) {
            $file = $request->file("{$partyType}_documents.{$i}.file");
            if ($file) {
                $out[] = ['document_type' => $doc['document_type'] ?? null, 'file' => $file];
            }
        }

        return $out;
    }

    /**
     * Seller (+ documents) captured when this listing was marked sold out — listing side only.
     */
    public function sellerParty($id)
    {
        $listing = Listing::findOrFail($id);

        if (! ListingSellerParty::canSeeListingSeller(Auth::user(), (int) $listing->id)) {
            return ApiResponse::error('Access denied', 403);
        }

        // ?type=landlord → the landlord saved when the listing was marked rented.
        $type = request('type') === 'landlord' ? 'landlord' : 'seller';
        $party = \App\Models\DealParty::query()
            ->where('listing_id', $listing->id)
            ->where('party_type', $type)
            ->with(['documents', 'documents.uploadedBy'])
            ->latest('id')
            ->first();

        return ApiResponse::success([
            'party' => $party ? new \App\Http\Resources\Deal\DealPartyResource($party) : null,
            'deal_id' => $party?->deal_id,
        ]);
    }

    public function changeOwner(Request $request, $id)
        {
            $request->validate([
                'owner_id' => 'required|exists:owners,id',
            ]);
        
            $listing = Listing::findOrFail($id);
        
            $listing->previous_owner_id = $listing->owner_id;
        
            $listing->owner_id = $request->owner_id;
        
            $listing->save();
        
            return response()->json([
                'message' => 'Owner changed successfully'
            ]);
        }
 public function store_search_alert(Request $request)
    {
        SearchAlert::create([
            'user_id' => auth()->id(),
            'filters' => $request->all(),
        ]);

        return response()->json([
            'message' => 'Search alert saved'
        ]);
    }

    public function index_search_alerts(Request $request)
    {
        $alerts = SearchAlert::where('user_id', auth()->id())
            ->latest()
            ->get();

        // Preload lookups so we can show readable labels instead of raw IDs.
        $areaIds = [];
        $projectIds = [];
        $typeIds = [];
        foreach ($alerts as $alert) {
            $f = $alert->filters ?? [];
            if (!empty($f['area_id'])) $areaIds[] = $f['area_id'];
            if (!empty($f['project_id'])) $projectIds[] = $f['project_id'];
            if (!empty($f['property_type_id'])) $typeIds[] = $f['property_type_id'];
            if (!empty($f['property_type_ids'])) $typeIds = array_merge($typeIds, (array) $f['property_type_ids']);
        }

        $areas = Area::whereIn('id', array_unique($areaIds))->pluck('name', 'id');
        $projects = Project::whereIn('id', array_unique($projectIds))->pluck('title', 'id');
        $types = PropertyType::whereIn('id', array_unique($typeIds))->pluck('name', 'id');

        $data = $alerts->map(function ($alert) use ($areas, $projects, $types) {
            return [
                'id' => $alert->id,
                'is_active' => (bool) $alert->is_active,
                'created_at' => $alert->created_at,
                'chips' => $this->buildAlertChips($alert->filters ?? [], $areas, $projects, $types),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function destroy_search_alert(SearchAlert $searchAlert)
    {
        if ($searchAlert->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $searchAlert->delete();

        return response()->json(['message' => 'Search alert deleted']);
    }

    private function buildAlertChips(array $f, $areas, $projects, $types)
    {
        $chips = [];

        if (!empty($f['listing_status'])) {
            $chips[] = 'Type: ' . ucfirst($f['listing_status']);
        }
        if (!empty($f['area_id']) && isset($areas[$f['area_id']])) {
            $chips[] = 'Location: ' . $areas[$f['area_id']];
        }
        if (!empty($f['project_id']) && isset($projects[$f['project_id']])) {
            $chips[] = 'Project: ' . $projects[$f['project_id']];
        }

        $typeNames = [];
        if (!empty($f['property_type_ids'])) {
            foreach ((array) $f['property_type_ids'] as $id) {
                if (isset($types[$id])) $typeNames[] = $types[$id];
            }
        } elseif (!empty($f['property_type_id']) && isset($types[$f['property_type_id']])) {
            $typeNames[] = $types[$f['property_type_id']];
        }
        if ($typeNames) {
            $chips[] = 'Property Type: ' . implode(', ', $typeNames);
        }

        if (!empty($f['completion_status'])) {
            $chips[] = 'Project Status: ' . $f['completion_status'];
        }

        if (!empty($f['number_of_bedrooms_in'])) {
            $chips[] = 'Bedrooms: ' . implode(', ', (array) $f['number_of_bedrooms_in']);
        } elseif (isset($f['number_of_bedrooms'])) {
            $chips[] = 'Bedrooms: ' . $f['number_of_bedrooms'];
        }

        if (!empty($f['number_of_bathrooms_in'])) {
            $chips[] = 'Bathrooms: ' . implode(', ', (array) $f['number_of_bathrooms_in']);
        } elseif (isset($f['number_of_bathrooms'])) {
            $chips[] = 'Bathrooms: ' . $f['number_of_bathrooms'];
        }

        if (isset($f['min_price']) || isset($f['max_price'])) {
            $chips[] = 'Price: ' . ($f['min_price'] ?? 0) . ' - ' . ($f['max_price'] ?? '∞') . ' AED';
        }
        if (isset($f['min_size']) || isset($f['max_size'])) {
            $chips[] = 'Size: ' . ($f['min_size'] ?? 0) . ' - ' . ($f['max_size'] ?? '∞') . ' sqft';
        }
        if (!empty($f['reference_number'])) {
            $chips[] = 'Reference: ' . $f['reference_number'];
        }

        return $chips;
    }


     public function generateOffer(Request $request, $id)
    {
        try {
            $property = Listing::findOrFail($id);
            $user = Auth::user();

            // Validate request
            $request->validate([
                'offer_data' => 'sometimes|array',
                'client_name' => 'sometimes|string',
                'client_email' => 'sometimes|email',
                'client_phone' => 'sometimes|string'
            ]);

            // Create offer record
            $offer = PropertyOffer::create([
                'property_id' => $property->id,
                'created_by' => $user->id,
                'offer_number' => PropertyOffer::generateOfferNumber(),
                'offer_data' => $request->all(),
                'status' => 'generated'
            ]);

            // Load creator relationship
            $offer->load('creator:id,name,email,avatar');

            \Log::info('Offer generated', [
                'offer_id' => $offer->id,
                'property_id' => $property->id,
                'created_by' => $user->id,
                'offer_number' => $offer->offer_number
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Offer generated successfully',
                'data' => [
                    'offer' => $offer,
                    'created_by' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'avatar' => $user->avatar
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to generate offer: ' . $e->getMessage());
            
            return response()->json([
                'status' => false,
                'message' => 'Failed to generate offer',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Shared part of the sales offer PDF (every slide except the agent's thank-you page).
     * The browser builds it once per listing version and stores it here; `key` is a hash
     * of those slides' content, so any listing/photo/project/payment change gives a new
     * key and the old file is simply never asked for again.
     */
    private function offerBasePath(int $listingId, string $key): string
    {
        $brand = \App\Support\Brand\BrandIsolation::trustedKey();

        return "offer-bases/{$brand}/{$listingId}/{$key}.pdf";
    }

    public function offerBase(Request $request, $id)
    {
        $request->validate(['key' => ['required', 'string', 'regex:/^[a-f0-9]{16,64}$/']]);
        $listing = Listing::findOrFail($id);
        $path = $this->offerBasePath($listing->id, $request->input('key'));

        if (!Storage::disk('local')->exists($path)) {
            return response()->noContent();
        }

        return Storage::disk('local')->response($path, 'offer-base.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function storeOfferBase(Request $request, $id)
    {
        $request->validate([
            'key' => ['required', 'string', 'regex:/^[a-f0-9]{16,64}$/'],
            'file' => 'required|file|mimes:pdf|max:51200',
        ]);
        $listing = Listing::findOrFail($id);
        $disk = Storage::disk('local');
        $path = $this->offerBasePath($listing->id, $request->input('key'));

        if (!$disk->exists($path)) {
            $disk->putFileAs(dirname($path), $request->file('file'), basename($path));
            // Older versions of this listing's offer are stale now.
            foreach ($disk->files(dirname($path)) as $file) {
                if ($file !== $path) {
                    $disk->delete($file);
                }
            }
        }

        return response()->json(['status' => true]);
    }

    /**
     * Get all offers for a property
     */
    public function getOffers($id)
    {
        try {
           $offers = PropertyOffer::with('creator:id,name,display_name,email,avatar')
            ->where('property_id', $id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($offer) {
                $offer->creator_name = User::resolveDisplayName($offer->creator);
                return $offer;
            });
            return response()->json([
                'status' => true,
                'data' => $offers
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch offers'
            ], 500);
        }
    }

    /**
     * Get a single offer
     */
    public function getOffer($propertyId, $offerId)
    {
        try {
            $offer = PropertyOffer::with('creator:id,name,email,avatar')
                ->where('property_id', $propertyId)
                ->findOrFail($offerId);

            return response()->json([
                'status' => true,
                'data' => $offer
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Offer Not found'
            ], 404);
        }
    }
    
    /**
 * Approve a listing
 */
public function approve(Listing $listing): JsonResponse
{
    try {
        $user = auth()->user();

        if (! $this->canApproveListings($user, $listing)) {
            return ApiResponse::error($listing->isInDubai()
                ? 'Dubai listings are approved by the Dubai branch admin.'
                : 'Unauthorized access.', 403);
        }

        if ($listing->approved) {
            return ApiResponse::error('This listing has already been approved.', 422);
        }
        
        $oldApprovedStatus = $listing->approved;
        
        $listing->update([
            'approved' => true,
            'approved_by' => $user->id,
            'approved_at' => now(),
             'status' => 'published',
             'rejection_reason' => null,
            'rejected_by' => null,
            'rejected_at' => null,
        ]);
        
        if ($listing->added_by) {
            $creator = User::find($listing->added_by);
            if ($creator) {
                $creator->notify(new ListingApproved($listing, $user));
            }
        }
        
        if ($listing->agent_id && $listing->agent_id != $listing->added_by) {
            $agent = User::find($listing->agent_id);
            if ($agent) {
                $agent->notify(new ListingApproved($listing, $user));
            }
        }
        
        $this->clearCache();
        
        return ApiResponse::success(
            new ListingResource($listing),
            'Listing approved successfully.'
        );
        
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to approve listing: ' . $e->getMessage());
    }
}

/**
 * Reject a listing (remove approval status)
 */

public function reject(Listing $listing, Request $request): JsonResponse
{
    try {
        $user = auth()->user();

        if (! $this->canApproveListings($user, $listing)) {
            return ApiResponse::error($listing->isInDubai()
                ? 'Dubai listings are approved by the Dubai branch admin.'
                : 'Unauthorized access.', 403);
        }

        $request->validate([
            'reason' => 'required|string|min:3|max:1000',
        ]);
        
        $reason = $request->input('reason');
        
        $listing->update([
            'approved' => false,
            'approved_by' => null,
            'approved_at' => null,
            'status' => 'draft',  
            'rejection_reason' => $reason,  
            'rejected_by' => $user->id, 
            'rejected_at' => now(),  
        ]);
        
        if ($listing->added_by) {
            $creator = User::find($listing->added_by);
            if ($creator) {
                $creator->notify(new ListingRejected($listing, $reason));
            }
        }
        
        if ($listing->agent_id && $listing->agent_id != $listing->added_by) {
            $agent = User::find($listing->agent_id);
            if ($agent) {
                $agent->notify(new ListingRejected($listing, $reason));
            }
        }
        
        $this->clearCache();
        
        return ApiResponse::success(
            new ListingResource($listing->fresh()),
            'Listing has been rejected and moved to draft.'
        );
        
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to reject listing: ' . $e->getMessage());
    }
}
public function getPendingApprovals(Request $request): JsonResponse
{
    try {
        $user = auth()->user();
        $approvalPolicy = app(ListingApprovalPolicy::class);

        if (! $approvalPolicy->canApproveAny($user)) {
            return ApiResponse::error('Unauthorized access.', 403);
        }

        $query = Listing::with([
            'propertyType:id,name',
            'area:id,name,parent_id',
            'agent:id,name,display_name,email',
            'addedBy:id,name,display_name,email',
            'galleryImages',
        ])
        ->where('approved', false)
        ->where('status', 'published')
        ->where('is_archived', false)
        ->orderBy('created_at', 'desc');

        // Only what this user may approve: Dubai listings for the Dubai branch admin,
        // the rest for the listing team (team leads: their own hierarchy only).
        $approvalPolicy->restrictToApprovable($query, $user);

        // filters
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('unit_number', 'like', "%{$search}%");
            });
        }
        
        if ($request->has('property_type_id') && $request->property_type_id) {
            $query->where('property_type_id', $request->property_type_id);
        }
        
        if ($request->has('agent_id') && $request->agent_id) {
            $query->where('agent_id', $request->agent_id);
        }
        
        $perPage = $request->get('per_page', 15);
        $listings = $query->paginate($perPage);
        
        return response()->json([
            'status' => true,
            'data' => ListingGridResource::collection($listings),
            'message' => 'Pending approvals retrieved successfully',
            'pagination' => [
                'current_page' => $listings->currentPage(),
                'last_page' => $listings->lastPage(),
                'per_page' => $listings->perPage(),
                'total' => $listings->total(),
            ]
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Failed to retrieve pending approvals: ' . $e->getMessage(),
            'data' => [],
            'pagination' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 15,
                'total' => 0,
            ]
        ], 500);
    }
}

/**
 * Update multiple listings approval status (batch update)
 */
/**
 * Update multiple listings approval status (batch update)
 */
public function batchApprove(Request $request): JsonResponse
{
    try {
        $user = auth()->user();

        if (! app(ListingApprovalPolicy::class)->canApproveAny($user)) {
            return ApiResponse::error('Unauthorized access.', 403);
        }

        $request->validate([
            'listing_ids' => 'required|array',
            'listing_ids.*' => 'exists:listings,id',
            'action' => 'required|in:approve,reject',
            'reason' => 'required_if:action,reject|nullable|string|min:3|max:1000'
        ]);
        
        $listingIds = $request->listing_ids;
        $action = $request->action;
        $reason = $request->input('reason');
        
        $listings = Listing::whereIn('id', $listingIds)->get();
        $updatedCount = 0;
        $errors = [];
        
        foreach ($listings as $listing) {
            try {
                if (! $this->canApproveListings($user, $listing)) {
                    $errors[] = "Listing ID {$listing->id}: ".($listing->isInDubai()
                        ? 'Dubai listings are approved by the Dubai branch admin'
                        : 'not allowed');
                    continue;
                }

                if ($action === 'approve' && !$listing->approved) {
                    $listing->update([
                        'approved' => true,
                        'approved_by' => $user->id,
                        'approved_at' => now(),
                        'status' => 'published',
                        'rejection_reason' => null,
                        'rejected_by' => null,
                        'rejected_at' => null,
                    ]);
                    
                    // إرسال إشعارات الموافقة
                    if ($listing->added_by) {
                        User::find($listing->added_by)?->notify(new ListingApproved($listing, $user));
                    }
                    if ($listing->agent_id && $listing->agent_id != $listing->added_by) {
                        User::find($listing->agent_id)?->notify(new ListingApproved($listing, $user));
                    }
                    
                    $updatedCount++;
                    
                } elseif ($action === 'reject') {
                    $listing->update([
                        'approved' => false,
                        'approved_by' => null,
                        'approved_at' => null,
                        'status' => 'draft',
                        'rejection_reason' => $reason,
                        'rejected_by' => $user->id,
                        'rejected_at' => now(),
                    ]);
                    
                    // إرسال إشعارات الرفض
                    if ($listing->added_by) {
                        User::find($listing->added_by)?->notify(new ListingRejected($listing, $reason));
                    }
                    if ($listing->agent_id && $listing->agent_id != $listing->added_by) {
                        User::find($listing->agent_id)?->notify(new ListingRejected($listing, $reason));
                    }
                    
                    $updatedCount++;
                }
            } catch (\Exception $e) {
                $errors[] = "Listing ID {$listing->id}: " . $e->getMessage();
            }
        }
        
        $this->clearCache();
        
        $message = "{$updatedCount} listing(s) have been {$action}d successfully.";
        if (!empty($errors)) {
            $message .= " Errors: " . implode('; ', $errors);
        }
        
        return ApiResponse::success(
            null,
            $message
        );
        
    } catch (\Exception $e) {
        return ApiResponse::error('Failed to process batch approval: ' . $e->getMessage());
    }
}
public function watermark(Request $request)
{
    $path = \App\Support\Security\WatermarkMediaGate::normalize($request->get('path'));
    if ($path === null) {
        abort(404);
    }

    \App\Support\Security\WatermarkMediaGate::authorizeOrAbort($path);

    $fullPath = \App\Support\Security\WatermarkMediaGate::absolutePublicPath($path);
    if ($fullPath === null || ! is_file($fullPath)) {
        // Missing public marketing asset: placeholder only (never a private file).
        $placeholderCandidates = [
            public_path('assets/images/a.jpeg'),
            public_path('assets/images/a.jpg'),
            public_path('assets/images/placeholder.jpg'),
        ];
        foreach ($placeholderCandidates as $placeholder) {
            if (is_file($placeholder)) {
                return response()->file($placeholder, [
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }
        }
        abort(404);
    }

    // Brand watermark: OIA mark on OIA host, Luxvant logo on Luxvant host.
    $watermarkPath = \App\Support\Brand\BrandIsolation::watermarkAbsolutePath();

    // Rendered output is saved as a static file under public/wm-cache (only after the gate
    // above passed). API resources then link the static file directly via WatermarkCache::url,
    // so later views skip PHP entirely. The name changes when photo, brand or watermark change.
    $cacheFile = \App\Support\Media\WatermarkCache::fileFor($path, $fullPath);
    $cacheHeaders = [
        'Content-Type' => 'image/webp',
        'Cache-Control' => 'public, max-age=86400',
    ];

    if ($cacheFile !== null && is_file($cacheFile)) {
        return response()->file($cacheFile, $cacheHeaders);
    }

    try {
        $image = \App\Helpers\ImageHelper::autoOrient(Image::make($fullPath));
    } catch (\Throwable $e) {
        Log::warning('watermark decode failed', ['path' => $path, 'error' => $e->getMessage()]);
        abort(404);
    }

    if ($watermarkPath !== null) {
        try {
            $watermark = Image::make($watermarkPath);
            // Scale the mark to a fixed share of the photo so it looks the same on every
            // image, whatever the photo's resolution (a native-size mark looked huge on
            // small photos and tiny on large ones). Also cap its height for wide panoramas.
            $ratio = \App\Support\Brand\BrandIsolation::trustedKey() === 'luxvant' ? 0.35 : 0.30;
            $targetW = (int) round($image->width() * $ratio);
            $maxH = (int) round($image->height() * 0.40);
            if ($targetW > 0 && $watermark->width() > 0) {
                $scaledH = (int) round($watermark->height() * $targetW / $watermark->width());
                if ($maxH > 0 && $scaledH > $maxH) {
                    $watermark->resize(null, $maxH, function ($c) {
                        $c->aspectRatio();
                    });
                } else {
                    $watermark->resize($targetW, null, function ($c) {
                        $c->aspectRatio();
                    });
                }
            }
            $watermark->opacity(70);
            $image->insert($watermark, 'center');
        } catch (\Throwable $e) {
            Log::debug('watermark overlay skipped', ['error' => $e->getMessage()]);
        }
    }

    $encoded = (string) $image->encode('webp', 80);

    if ($cacheFile !== null) try {
        $dir = dirname($cacheFile);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        // Write to a temp file then rename so concurrent requests never read a partial image.
        $tmp = $cacheFile.'.'.bin2hex(random_bytes(4)).'.tmp';
        if (@file_put_contents($tmp, $encoded) !== false) {
            @rename($tmp, $cacheFile) || @unlink($tmp);
        }
    } catch (\Throwable $e) {
        Log::debug('watermark cache write skipped', ['error' => $e->getMessage()]);
    }

    return response($encoded, 200, $cacheHeaders);
}

/**
 * Allowlisted + parameterized additional_features filter (PT-02).
 *
 * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
 * @param  mixed  $features
 */
private function applyAdditionalFeaturesFilter($query, $features): void
{
    if (is_string($features)) {
        $features = explode(',', $features);
    }

    if (! is_array($features)) {
        return;
    }

    $allowed = array_keys(ListingResource::FEATURE_LABELS);
    $safe = [];
    foreach ($features as $feature) {
        if ($feature === null || $feature === '') {
            continue;
        }
        $key = trim((string) $feature);
        if (in_array($key, $allowed, true)) {
            $safe[] = $key;
        }
    }
    $safe = array_values(array_unique($safe));

    if ($safe === []) {
        return;
    }

    $query->where(function ($q) use ($safe) {
        foreach ($safe as $feature) {
            $jsonPath = '$."'.$feature.'"';
            $q->orWhereRaw('JSON_EXTRACT(additional_features, ?) = true', [$jsonPath])
                ->orWhereRaw('JSON_CONTAINS(additional_features, ?)', [json_encode($feature)]);
        }
    });
}


public function getActivityLog($listingId)
{
    $listing = Listing::findOrFail($listingId);

        $featureLabels = [

        // Layout / Position
        'corner_unit'        => 'Corner Unit',
        'end_unit'           => 'End Unit',
        'mid_unit'           => 'Mid Unit',
        'double_row'         => 'Double Row',
        'single_row'         => 'Single Row',

        // Floor
        'mid_floor'          => 'Mid Floor',
        'high_floor'         => 'High Floor',
        'low_floor'          => 'Low Floor',
        'ground_floor'       => 'Ground Floor',

        // Views
        'sea_view'           => 'Sea View',
        'partial_sea_view'   => 'Partial Sea View',
        'canal_view'         => 'Canal View',
        'partial_canal_view' => 'Partial Canal View',
        'museum_view'        => 'Museum View',
        'park_view'          => 'Park View',
        'partial_park_view'  => 'Partial Park View',
        'city_view'          => 'City View',
        'community_view'     => 'Community View',
        'road_view'          => 'Road View',
        'mall_view'          => 'Mall View',
        'mangrove_view'      => 'Mangrove View',
        'university_view'    => 'University View',
        'pool_view'          => 'Pool View',
        'fountain_view'      => 'Fountain View',
        'burj_khalifa_view'  => 'Burj Khalifa View',
        'lake_view'          => 'Lake View',

        // Rooms
        'maid_room'          => 'Maid Room',
        'guest_room'         => 'Guest Room',
        'laundry_room'       => 'Laundry Room',
        'study_room'         => 'Study Room',
        'utility_room'       => 'Utility Room',
        'storage_room'       => 'Storage Room',
        'powder_room'        => 'Powder Room',
        'driver_room'        => 'Driver Room',
        'majles'             => 'Majles',
        'dressing_room'      => 'Dressing Room',

        // Outdoor / Spaces
        'balcony'            => 'Balcony',
        'terrace'            => 'Terrace',
        'basement'           => 'Basement',
        'pod'                => 'Pod',

        // Kitchen
        'open_kitchen'           => 'Open Kitchen',
        'semi_closed_kitchen'    => 'Semi Closed Kitchen',
        'closed_kitchen'         => 'Closed Kitchen',
        'pantry'                 => 'Pantry',
        'kitchen_appliances'     => 'Kitchen Appliances',

        // Furnishing
        'furnished'          => 'Furnished',
        'fully_furnished'    => 'Fully Furnished',
        'semi_furnished'     => 'Semi Furnished',
        'unfurnished'        => 'Unfurnished',

        // Extras
        'private_pool'       => 'Private Pool',
        'private_gym'        => 'Private Gym',

        // Amenities
        'beach'               => 'Beach',
        'private_beach'       => 'Private Beach',
        'shared_pool'         => 'Shared Pool',
        'pets_allowed'        => 'Pets Allowed',
        'shared_gym'          => 'Shared Gym',
        'central_ac'          => 'Central AC',
        'bbq_area'            => 'BBQ Area',
        'parking'             => 'Parking',
        'covered_parking'     => 'Covered Parking',
        'security'            => 'Security',
        'concierge'           => 'Concierge',
        'shared_spa'          => 'Shared Spa',
        'childrens_play_area' => "Children's Play Area",
        'childrens_pool'      => "Children's Pool",
        'lobby_in_building'   => 'Lobby in Building',
        'vastu_compliant'     => 'Vastu-compliant',
    ];

    $importantFields = [
        'agent_id' => 'Agent',
        'owner_id' => 'Owner',
        'price' => 'Price',
        'status' => 'Status',
        'listing_status' => 'Listing Status',
        'is_active' => 'Active',
        'approved' => 'Approved',
        'rejection_reason' => 'Rejection Reason',
        'is_archived' => 'Archived',
        'unit_number' => 'Unit Number',
        'completion_status' => 'Completion Status',
        'furnished_status' => 'Furnished Status',
        'number_of_bedrooms' => 'Bedrooms',
        'number_of_bathrooms' => 'Bathrooms',
        'size_sqft' => 'Size (sqft)',
        'size_sqmt' => 'Size (sqm)',
        'additional_features' => 'Additional Features',
    ];

    $activities = $listing->activities()
        ->with('causer')
        ->latest()
        ->get()
        ->filter(function ($activity) use ($importantFields) {
            if ($activity->event === 'created') {
                return true;
            }
            if ($activity->event === 'updated') {
                $attributes = $activity->properties['attributes'] ?? [];
                $changedKeys = array_keys($attributes);
                $ignoredFields = ['created_at', 'floor_plans_source'];
                foreach ($changedKeys as $key) {
                    if (isset($importantFields[$key])) {
                        return true;
                    }
                }
                return false;
            }
            return true;
        })
        ->values();

    // جمع معرفات المستخدمين والمالكين
    $userIds = [];
    $ownerIds = [];
    foreach ($activities as $activity) {
        $props = $activity->properties;
        if (isset($props['old']['agent_id'])) $userIds[] = $props['old']['agent_id'];
        if (isset($props['attributes']['agent_id'])) $userIds[] = $props['attributes']['agent_id'];
        if (isset($props['old']['owner_id'])) $ownerIds[] = $props['old']['owner_id'];
        if (isset($props['attributes']['owner_id'])) $ownerIds[] = $props['attributes']['owner_id'];
    }
    $users = User::whereIn('id', array_unique($userIds))->get()->keyBy('id');
    $owners = Owner::whereIn('id', array_unique($ownerIds))->get()->keyBy('id');

    $data = $activities->map(function ($activity) use ($users, $owners, $importantFields, $featureLabels) {
        $props = $activity->properties;
        $causerName = $activity->causer
            ? User::resolveDisplayName($activity->causer)
            : 'System';

        $oldAgentId = $props['old']['agent_id'] ?? null;
        $newAgentId = $props['attributes']['agent_id'] ?? null;
        $oldAgentName = $oldAgentId
            ? User::resolveDisplayName($users[$oldAgentId] ?? null)
            : null;

        $newAgentName = $newAgentId
            ? User::resolveDisplayName($users[$newAgentId] ?? null)
            : null;
        $assignmentChanged = $oldAgentId !== null || $newAgentId !== null;

        $oldOwnerId = $props['old']['owner_id'] ?? null;
        $newOwnerId = $props['attributes']['owner_id'] ?? null;
        $oldOwnerName = $oldOwnerId ? (($owners[$oldOwnerId]->first_name ?? '') . ' ' . ($owners[$oldOwnerId]->last_name ?? '')) : null;
        $newOwnerName = $newOwnerId ? (($owners[$newOwnerId]->first_name ?? '') . ' ' . ($owners[$newOwnerId]->last_name ?? '')) : null;
        $ownerChanged = $oldOwnerId !== null || $newOwnerId !== null;

        $description = '';
        $eventIcon = 'updated';

        if ($assignmentChanged) {
            if ($oldAgentName && $newAgentName && $oldAgentName !== $newAgentName) {
                $description = "Assigned from <strong>{$oldAgentName}</strong> to <strong>{$newAgentName}</strong>";
            } elseif ($newAgentName) {
                $description = "Assigned to <strong>{$newAgentName}</strong>";
            } elseif ($oldAgentName) {
                $description = "Unassigned from <strong>{$oldAgentName}</strong>";
            } else {
                $description = "Agent assignment changed";
            }
            $eventIcon = 'assigned';
        } elseif ($ownerChanged) {
            if ($oldOwnerName && $newOwnerName && $oldOwnerName !== $newOwnerName) {
                $description = "Owner changed from <strong>{$oldOwnerName}</strong> to <strong>{$newOwnerName}</strong>";
            } elseif ($newOwnerName) {
                $description = "Owner set to <strong>{$newOwnerName}</strong>";
            } elseif ($oldOwnerName) {
                $description = "Owner removed (<strong>{$oldOwnerName}</strong>)";
            } else {
                $description = "Owner information updated";
            }
            $eventIcon = 'updated';
        } elseif ($activity->event === 'created') {
            $description = "Property created";
            $eventIcon = 'created';
        } elseif ($activity->event === 'deleted') {
            $description = "Property deleted";
            $eventIcon = 'deleted';
        } elseif ($activity->event === 'updated') {
            $attributes = $activity->properties['attributes'] ?? [];
            $old = $activity->properties['old'] ?? [];
            $changedKeys = array_keys($attributes);
            $changes = [];

            foreach ($changedKeys as $key) {
                if (!isset($importantFields[$key])) continue;

                $oldValue = $old[$key] ?? null;
                $newValue = $attributes[$key] ?? null;
                $label = $importantFields[$key];

                if ($key === 'additional_features') {
                    $oldFeatures = is_array($oldValue) ? $oldValue : json_decode($oldValue, true);
                    $newFeatures = is_array($newValue) ? $newValue : json_decode($newValue, true);
                    if (is_array($oldFeatures) && is_array($newFeatures)) {
                        $changedFeatures = [];
                        foreach ($newFeatures as $featureKey => $value) {
                            $oldVal = $oldFeatures[$featureKey] ?? null;
                            if ($value != $oldVal) {
                                $labelFeature = $featureLabels[$featureKey] ?? $featureKey;
                                $changedFeatures[] = $labelFeature . ': ' . ($value ? '✅ Yes' : '❌ No');
                            }
                        }
                        if (!empty($changedFeatures)) {
                            $changes[] = $label . ': ' . implode(', ', $changedFeatures);
                        }
                    }
                    continue;
                }

                // تنسيق القيم
                if ($key === 'price') {
                    $oldValue = $oldValue ? number_format($oldValue, 0) : 'N/A';
                    $newValue = $newValue ? number_format($newValue, 0) : 'N/A';
                } elseif ($key === 'is_active' || $key === 'approved' || $key === 'is_archived') {
                        // For is_active
                        if ($key === 'is_active') {
                            $oldValue = $oldValue ? 'Active' : 'Not Active';
                            $newValue = $newValue ? 'Active' : 'Not Active';
                        }
                        // For approved
                        elseif ($key === 'approved') {
                            $oldValue = $oldValue ? 'Approved' : 'Rejected';
                            $newValue = $newValue ? 'Approved' : 'Rejected';
                        }
                        // For is_archived
                        elseif ($key === 'is_archived') {
                            $oldValue = $oldValue ? 'Archived' : 'Published';
                            $newValue = $newValue ? 'Archived' : 'Published';
                        }
                    } elseif ($key === 'number_of_bedrooms') {
                    $oldValue = $oldValue == 0 ? 'Studio' : ($oldValue . ' Bedrooms');
                    $newValue = $newValue == 0 ? 'Studio' : ($newValue . ' Bedrooms');
                }

                if ($oldValue != $newValue) {
                    if ($oldValue === null || $oldValue === '') {
                        $changes[] = $label . ' set to <strong>' . $newValue . '</strong>';
                    } elseif ($newValue === null || $newValue === '') {
                        $changes[] = $label . ' removed (was <strong>' . $oldValue . '</strong>)';
                    } else {
                        $changes[] = $label . ' changed from <strong>' . $oldValue . '</strong> to <strong>' . $newValue . '</strong>';
                    }
                }
            }

            $description = implode(';</br> ', $changes);
            $eventIcon = 'updated';
        }

        if (empty($description)) {
            $description = $activity->description;
        }

        return [
            'id' => $activity->id,
            'description' => $description,
            'event' => $eventIcon,
            'causer' => $activity->causer ? [
                'id' => $activity->causer->id,
                'name' => $causerName,
            ] : null,
            'properties' => $props,
            'created_at' => $activity->created_at->toISOString(),
            'created_at_human' => $activity->created_at->diffForHumans(),
            'assignment_changed' => $assignmentChanged,
            'old_agent_name' => $oldAgentName,
            'new_agent_name' => $newAgentName,
        ];
    });
    if ($data->isEmpty() || !$data->contains('event', 'created')) {
    $createdAt = $listing->created_at;
    $createdBy = $listing->addedBy?->name ?? 'System';
    $createdItem = [
        'id' => 0,
        'description' => 'Property created',
        'event' => 'created',
        'causer' => [
            'id' => $listing->added_by,
            'name' => $createdBy,
        ],
        'properties' => [],
        'created_at' => $createdAt->toISOString(),
        'created_at_human' => $createdAt->diffForHumans(),
        'assignment_changed' => false,
        'old_agent_name' => null,
        'new_agent_name' => null,
    ];
    $data->push($createdItem);
}

    return ApiResponse::success($data, 'Activity log retrieved successfully');
}


public function duplicate($id)
{
    DB::beginTransaction();

    try {
        $listing = Listing::with([
            'galleryImages',
            'floorPlans',
            'additionalDocuments',
            'owner',   
        ])->findOrFail($id);

        // 1️⃣ Duplicate main listing
        $newListing = $listing->replicate();

        $newListing->reference_number = 'REF-' . Str::upper(Str::random(6));
        $newListing->status = 'draft';
        // $newListing->parent_id = $listing->id;
        $newListing->created_at = now();
        $newListing->updated_at = now();

        $newListing->save();

        // 2️⃣ Duplicate Gallery Images (WITH FILE COPY)
        foreach ($listing->galleryImages as $image) {

            $newPath = 'listings/' . uniqid() . '_' . basename($image->image_path);

            if (Storage::exists($image->image_path)) {
                Storage::copy($image->image_path, $newPath);
            }

            $newListing->galleryImages()->create([
                'image_path' => $newPath,
            ]);
        }

        // 3️⃣ Duplicate Floor Plans (WITH IMAGE COPY)
        foreach ($listing->floorPlans as $plan) {

            $newPath = $plan->image_path; // fallback

            if ($plan->image_path && Storage::exists($plan->image_path)) {
                $newPath = 'floorplans/' . uniqid() . '_' . basename($plan->image_path);
                Storage::copy($plan->image_path, $newPath);
            }

            $newListing->floorPlans()->create([
                'image_path' => $newPath,
                'name'       => $plan->name,
                'order'      => $plan->order,
                'project_floor_plan_id' => $plan->project_floor_plan_id,
            ]);
        }

        // 4️⃣ Duplicate Documents (WITH FILE COPY)
        foreach ($listing->additionalDocuments as $doc) {

            $newPath = $doc->path;

            if ($doc->path && Storage::exists($doc->path)) {
                $newPath = 'documents/' . uniqid() . '_' . basename($doc->path);
                Storage::copy($doc->path, $newPath);
            }

            $newListing->additionalDocuments()->create([
                'path' => $newPath,
                'original_name'     => $doc->title,
            ]);
        }

    

        // 6️⃣ Duplicate Owner (اختياري حسب السيستم)
        if ($listing->owner_id) {
            $newListing->owner_id = $listing->owner_id;
            $newListing->save();
        }

        DB::commit();

        return response()->json([
            'status' => true,
            'message' => '🔥 Listing duplicated بالكامل بكل العلاقات',
            'data' => $newListing->load([
                'galleryImages',
                'floorPlans',
                'additionalDocuments'
            ])
        ]);

    } catch (\Exception $e) {

        DB::rollBack();

        return response()->json([
            'status' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}
}
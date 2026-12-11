<?php

namespace App\Services\AiIntelligence;

use App\Http\Controllers\Api\Listing\ListingController;
use App\Models\Listing;
use App\Models\ListingAccessRequest;
use App\Models\User;
use App\Support\Listing\OwnerVisibility;
use App\Services\VoiceSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only listing search for Ask ALT. It runs the listings page's own query
 * (ListingController::getListingsData, as voice search does), so visibility,
 * "active and approved only" and brand rules are exactly the page's.
 */
class AskAltListings
{
    private ?User $viewer = null;

    public function __construct(private VoiceSearchService $parser, private AskAltData $data)
    {
    }

    public function forViewer(?User $viewer): static
    {
        $this->viewer = $viewer;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function search(array $filters, int $limit = 12): array
    {
        if (! $this->viewer || (int) Auth::id() !== (int) $this->viewer->id) {
            return ['error' => 'Listings can only be searched by the signed-in user.'];
        }
        if ($this->viewer->isAccountant()) {
            return ['error' => 'This user cannot view listings.'];
        }

        $display = array_filter([
            'area' => $this->text($filters['area'] ?? null),
            'property_type' => $this->text($filters['property_type'] ?? null),
            'number_of_bedrooms' => is_numeric($filters['bedrooms'] ?? null) ? (int) $filters['bedrooms'] : null,
            'min_price' => is_numeric($filters['min_price'] ?? null) ? (float) $filters['min_price'] : null,
            'max_price' => is_numeric($filters['max_price'] ?? null) ? (float) $filters['max_price'] : null,
            'listing_status' => in_array($filters['purpose'] ?? null, ['sale', 'rent'], true) ? $filters['purpose'] : null,
        ], fn ($value) => $value !== null && $value !== '');

        $matchedAreas = [];
        if (isset($display['area']) && ($area = $this->parser->resolveAreaMatch((string) $display['area']))) {
            $matchedAreas[] = $area;
        }
        $params = $this->parser->toListingQueryParams($display, $matchedAreas);

        if (is_numeric($filters['agent_id'] ?? null) && (int) $filters['agent_id'] > 0) {
            $params['agent_id'] = (int) $filters['agent_id'];
        }
        if ($this->text($filters['text'] ?? null)) {
            $params['search'] = trim(($params['search'] ?? '').' '.$filters['text']);
        }
        if ($filters['mine'] ?? false) {
            $params['my_listings'] = 1;
        }
        $state = (string) ($filters['state'] ?? 'available');
        if ($state === 'sold') {
            $params['converted'] = 1;
        } elseif ($state === 'rented') {
            $params['rented'] = 1;
        }

        $request = Request::create('/api/listings/properties', 'GET', $params + [
            'page' => 1,
            'per_page' => max(1, min(20, $limit)),
        ]);
        $request->setUserResolver(fn () => $this->viewer);

        $result = app(ListingController::class)->getListingsData($request);
        $paginator = $result['listings'];
        $items = collect($paginator->items());

        // A search for a unit number must not reveal which listing it is to someone
        // who may not see that unit (agents sometimes put it in the searchable title).
        $searched = mb_strtolower(trim((string) ($filters['text'] ?? '')));
        $hidden = 0;
        if ($searched !== '') {
            $items = $items->reject(function (Listing $listing) use ($searched, &$hidden) {
                $unit = mb_strtolower(trim((string) $listing->unit_number));
                $leak = $unit !== '' && (str_contains($unit, $searched) || str_contains($searched, $unit))
                    && ! $this->canSeeUnitNumber($listing);

                return $leak && ++$hidden > 0;
            });
        }

        return [
            'total' => max(0, (int) ($result['pagination']['total'] ?? $paginator->total()) - $hidden),
            'area_matched' => $matchedAreas[0]['name'] ?? null,
            'listings' => $items->map(fn (Listing $listing) => $this->facts($listing))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function facts(Listing $listing): array
    {
        // Like the listings grid: never the listing's own title (agents often put the
        // unit number in it), and the unit number only for viewers the grid shows it to.
        // Owner details are never sent.
        $facts = [
            'listing_id' => (int) $listing->id,
            'reference' => (string) ($listing->reference_number ?? ''),
            'title' => mb_substr((string) ($listing->project->title ?? ''), 0, 120),
            'purpose' => (string) ($listing->listing_status ?? ''),
            'status' => (string) ($listing->status ?? ''),
            'type' => (string) ($listing->propertyType->name ?? ''),
            'area' => (string) ($listing->area->name ?? ''),
            'project' => (string) ($listing->project->title ?? ''),
            'bedrooms' => $listing->number_of_bedrooms,
            'size_sqft' => $listing->size_sqft,
            'price' => $listing->price !== null ? (string) $listing->price : '',
            'agent' => (string) ($listing->agent->name ?? ''),
            'added' => $listing->created_at?->toDateString() ?? '',
        ];
        if ($this->canSeeUnitNumber($listing) && trim((string) $listing->unit_number) !== '') {
            $facts['unit_number'] = (string) $listing->unit_number;
        }

        return $facts;
    }

    /** Same rule as ListingGridResource's unit number. */
    private function canSeeUnitNumber(Listing $listing): bool
    {
        $user = $this->viewer;
        if (! $user) {
            return false;
        }
        if (OwnerVisibility::canSeeListingOf($user, $listing->agent_id)) {
            return true;
        }
        if ((int) $listing->sold_by_agent_id === (int) $user->id || (int) $listing->rented_by_agent_id === (int) $user->id) {
            return true;
        }

        $requests = $listing->relationLoaded('accessRequests')
            ? $listing->accessRequests
            : $listing->accessRequests()->get();

        return $requests
            ->where('requested_by', $user->id)
            ->where('status', 'approved')
            ->contains('request_type', ListingAccessRequest::TYPE_UNIT_NUMBER);
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed>
     */
    public function card(array $facts, string $reason): array
    {
        $meta = array_values(array_filter([
            $facts['reference'] ?? '',
            trim(($facts['bedrooms'] !== null && $facts['bedrooms'] !== '' ? $facts['bedrooms'].' BR ' : '').($facts['type'] ?? '')),
            $facts['area'] ?? '',
            ($facts['price'] ?? '') !== '' ? 'AED '.number_format((float) $facts['price']) : '',
        ]));

        return [
            'kind' => 'listing',
            'id' => (int) $facts['listing_id'],
            'name' => (string) (($facts['title'] ?? '') !== '' ? $facts['title'] : (($facts['reference'] ?? '') ?: 'Listing')),
            'meta' => implode(' · ', $meta),
            'reason' => mb_substr($reason, 0, 240),
        ];
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : mb_substr($value, 0, 80);
    }
}

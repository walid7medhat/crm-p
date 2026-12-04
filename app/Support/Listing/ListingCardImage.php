<?php

namespace App\Support\Listing;

use App\Models\Listing;
use App\Support\Brand\BrandStorage;
use App\Support\Media\WatermarkCache;

/**
 * The photo a listing shows on cards and request rows: its hero image, or the
 * first gallery image when no hero was set (same rule as ListingGridResource).
 * Never queries: the first gallery image is used only when it was eager loaded
 * (`firstGalleryImage:id,imageable_id,imageable_type,image_path,order`).
 */
class ListingCardImage
{
    public static function url(?Listing $listing): ?string
    {
        if (! $listing) {
            return null;
        }

        $path = null;
        if ($listing->hero_image_path && BrandStorage::publicExists($listing->hero_image_path)) {
            $path = $listing->hero_image_path;
        } elseif ($listing->relationLoaded('firstGalleryImage') && $listing->firstGalleryImage) {
            $path = $listing->firstGalleryImage->image_path;
        }

        return $path ? WatermarkCache::url($path) : null;
    }
}

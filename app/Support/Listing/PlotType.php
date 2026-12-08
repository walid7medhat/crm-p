<?php

namespace App\Support\Listing;

use App\Models\PropertyType;

/**
 * Plots and land (Residential / Commercial Plots, Industrial / Mixed Used Land, in every brand).
 * They are sale-only: no Rent purpose, occupancy or rent details.
 * Same rule as isPlotType() in resources/js/composables/listingPropertyType.js.
 */
class PlotType
{
    private const KEYWORDS = ['plot', 'land'];

    public static function isPlotName(?string $name): bool
    {
        $name = strtolower(trim((string) $name));
        if ($name === '') {
            return false;
        }
        foreach (self::KEYWORDS as $keyword) {
            if (str_contains($name, $keyword)) {
                return true;
            }
        }

        return false;
    }

    public static function isPlotTypeId($propertyTypeId): bool
    {
        if (! $propertyTypeId) {
            return false;
        }

        return self::isPlotName(PropertyType::whereKey($propertyTypeId)->value('name'));
    }
}

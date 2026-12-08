<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingRequest extends FormRequest
{
    /** Property type names (lowercase) that require a plot size. Keep in sync with listingPlotSize.js. */
    public const PLOT_SIZE_TYPES = ['villa', 'townhouse', 'twinhouse', 'twin house'];

    /** Largest value that fits the decimal(15,2) money columns (price, selling_price, ...). */
    public const MAX_AMOUNT = 9999999999999;

    /** Largest value that fits the INT columns (size_sqft, size_sqmt, bedrooms, ...). */
    public const MAX_INT = 2147483647;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * The Dubai branch admin may edit Dubai listings but never sees the unit number or
     * owner (the edit form hides both and sends neither). On their update keep the saved
     * values, so the required rules pass and they can't change what they can't see.
     */
    private function keepHiddenFieldsForDubaiApprover(): void
    {
        if (! ($this->isMethod('put') || $this->isMethod('patch'))) {
            return;
        }

        $user = $this->user();
        $listing = \App\Models\Listing::find($this->route('property'));
        if (! $user || ! $listing) {
            return;
        }

        $isOwnListing = (int) $listing->agent_id === (int) $user->id || (int) $listing->added_by === (int) $user->id;
        if ($isOwnListing || $user->hasRole('super_admin')
            || ! app(\App\Services\Listing\ListingApprovalPolicy::class)->isDubaiApprover($user)) {
            return;
        }

        $this->merge([
            'unit_number' => $listing->unit_number,
            'owner_id' => $listing->owner_id,
        ]);
    }

    public function rules(): array
    {
        $isDraft = $this->input('action') === 'draft';
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');
$listingId = $this->route('property');
// Add conditional rules based on action and method
        // Action-specific rules
        $propertyTypeId = $this->input('property_type_id');

        $isPlot = false;


        if ($propertyTypeId) {
            $plotTypes = [24,31,35,36];
            $isPlot = in_array($propertyTypeId, $plotTypes);
        }

        $needsPlotSize = false;
        if ($propertyTypeId) {
            $typeName = \App\Models\PropertyType::whereKey($propertyTypeId)->value('name');
            $needsPlotSize = in_array(strtolower(trim((string) $typeName)), self::PLOT_SIZE_TYPES, true);
        }
        $isBuilding = false;
        if ($propertyTypeId) {
            $typeName = \App\Models\PropertyType::whereKey($propertyTypeId)->value('name');
            $isBuilding = strtolower(trim((string) $typeName)) === 'building';
        }
        $maxAmount = 'max:' . self::MAX_AMOUNT;
        $maxInt = 'max:' . self::MAX_INT;
        $rules = [
            // 'unit_number' => 'required|string|max:50',
            'unit_number' => [
            'required',
            'string',
            'max:50',
             Rule::unique('listings', 'unit_number')
                ->where(function ($query) {
                    return $query
                        ->where('listing_status', request()->listing_status)
                        ->where('area_id', request()->area_id);
                })
                ->ignore($listingId),
            ],
            'size_sqft' => "nullable|numeric|min:1|$maxInt",
            'size_sqmt' => "nullable|numeric|min:1|$maxInt",
            'plot_size' => ($needsPlotSize && ! $isDraft ? 'required' : 'nullable') . "|integer|min:1|$maxInt",
            'number_of_bedrooms' => $isPlot?'nullable':"nullable|integer|min:0|$maxInt",
            'number_of_bathrooms' => $isPlot?'nullable':"nullable|integer|min:0|$maxInt",
            'number_of_floors' => (($isBuilding && ! $isDraft) ? 'required' : 'nullable') . '|integer|min:1|max:200',
            'price' => "required|numeric|min:10000|$maxAmount",
            'listing_status' => 'sometimes|string|max:50',
            // Draft only: mortgage status, project and area may be left empty.
            'mortgage_status' => ($isDraft ? 'nullable' : 'required') . '|string|max:50',
            'mortgage_amount' => "nullable|numeric|min:0|$maxAmount",
            'mortgage_comment' => 'nullable|string|max:1000',
            // Drafts too: occupancy unless under construction; a rented unit needs its rent expiry date.
            // Plots are sale-only: no occupancy (see prepareForValidation).
            'occupancy_status' => ((self::isUnderConstructionStatus($this->input('completion_status'))
                || \App\Support\Listing\PlotType::isPlotTypeId($propertyTypeId)) ? 'nullable' : 'required') . '|string|max:50',
            'occupancy_comment' => 'nullable|string|max:1000',
            'spa_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png,svg',
            'desk_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png,svg',
            'other_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png,svg',
            'comment' => 'nullable|string|max:2000',
            'property_type_id' => 'required|exists:property_types,id',
            'project_id' => ($isDraft ? 'nullable' : 'required') . '|exists:projects,id',
            'area_id' => ($isDraft || request()->has('project_id')) ? 'nullable|exists:areas,id' : 'required|exists:areas,id',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'agent_id' => 'required|exists:users,id',
            'owner_id' => 'required|exists:owners,id',
            'developer_id' => 'nullable|exists:developers,id',
            // TEMP: was after:today (rejects "today" and any past date). Relax until product confirms rules.
            'rent_expiry_date' => ((! self::isUnderConstructionStatus($this->input('completion_status'))
                && $this->input('occupancy_status') === 'Rented') ? 'required' : 'nullable') . '|date',
            'rent_amount' => "nullable|numeric|min:0|$maxAmount",
            //   'rented_status' => 'nullable|in:Available,Rented',
            // 'rented_until' => 'nullable|date|after_or_equal:today',
            'payment_plan' => 'nullable|string',
            'original_price' => "nullable|numeric|min:0|$maxAmount",
            'selling_price' => "nullable|numeric|min:0|$maxAmount",
            'noc_percentage' => 'nullable|integer|min:0|max:50',
            'noc_fixed_amount' => "nullable|integer|min:0|$maxAmount",
            'handover_date' => 'nullable|date',
            'payment_breakdown' => 'nullable|array',
            'payment_breakdown.*.id' => 'nullable',
            'payment_breakdown.*.type' => 'nullable|string|in:percentage,amount',
            'payment_breakdown.*.value' => 'nullable|numeric',
            'payment_breakdown.*.date' => 'nullable|date',
            'assignment_expense_lines' => 'nullable|array',
            'assignment_expense_lines.*.id' => 'nullable',
            'assignment_expense_lines.*.label' => 'nullable|string|max:120',
            'assignment_expense_lines.*.calcType' => 'nullable|string|in:percentage,fixed',
            'assignment_expense_lines.*.base' => 'nullable|string|in:op,sp,premium',
            'assignment_expense_lines.*.value' => 'nullable|numeric',
            'assignment_expense_lines.*.vatEnabled' => 'nullable|boolean',
            'drive_link' => 'nullable|url|max:500',
            'is_hot_deal'=>'nullable|in:No,Yes',
            'project_floor_plan_ids' => 'nullable|array',
            'project_floor_plan_ids.*' => 'nullable|exists:floor_plan_images,id',
            
            'floor_plans_source' => 'nullable|array',
              'additional_features' => 'sometimes|array',
            // Accept any feature key the resource recognises. Anything else is dropped.
            'additional_features.*' => 'sometimes|boolean',
        ];

        // File upload rules - always nullable for updates
        $rules['floor_plans'] = 'nullable|array';
        $rules['floor_plans.*'] = 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:10240';
        $rules['gallery'] = 'nullable|array';
        $rules['gallery.*'] = 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:10240';
        $rules['hero_image'] = 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:10240';
        $rules['additional_documents'] = 'nullable|array';
        $rules['additional_documents.*'] = 'nullable|file|mimes:pdf,jpg,jpeg,png,svg|max:10240';
        


            if ($isDraft) {
                $rules['completion_status'] = 'nullable|string|max:50';
            } else {
                $rules['completion_status'] = 'required|string|max:50';
            
                if ($this->input('action') === 'publish') {
                    if (!$isUpdate) {
                        if (!$isPlot) {
                            // Regular properties need 10+ gallery images
                            $rules['gallery'] = 'required|array|min:10|max:15';
                        } else {
                            // Plots only need 1+ gallery image
                            $rules['gallery'] = 'required|array|min:1|max:15';
                        }
                        $rules['floor_plans'] = 'nullable|array|min:1';
                    }
                }
            }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'unit_number.required' => 'Unit number is required',
            'price.max' => 'Price is too large',
            'selling_price.max' => 'Selling price is too large',
            'original_price.max' => 'Original price is too large',
            'mortgage_amount.max' => 'Mortgage amount is too large',
            'rent_amount.max' => 'Rent amount is too large',
            'noc_fixed_amount.max' => 'NOC fixed amount is too large',
            'size_sqft.max' => 'Size (sqft) is too large',
            'size_sqmt.max' => 'Size (sqm) is too large',
            'plot_size.max' => 'Plot size is too large',
            'property_type_id.required' => 'Property type is required',
            'area_id.required' => 'Area is required',
            'agent_id.required' => 'Agent is required',
            'owner_id.required' => 'Owner is required',
            'occupancy_status.required' => 'Occupancy status is required',
            'rent_expiry_date.required' => 'Rent expiry date is required for rented properties',
            'completion_status.required' => 'Completion status is required',
            'plot_size.required' => 'Plot size is required for this property type',
            'number_of_floors.required' => 'Number of floors is required for a building',
            'gallery.required' => 'At least 10 gallery images are required',
            'gallery.min' => 'At least 10 gallery images are required',
            'gallery.*.image' => 'Each gallery file must be an image',
            'gallery.*.mimes' => 'Gallery images must be jpeg, png, jpg, gif, or webp',
            'floor_plans.*.image' => 'Each floor plan must be an image',
            'floor_plans.*.mimes' => 'Floor plans must be jpeg, png, jpg, gif, webp, or svg',
            'hero_image.image' => 'Hero image must be an image',
            'hero_image.mimes' => 'Hero image must be jpeg, png, jpg, gif, webp, or svg',
        ];
    }

    public function attributes(): array
    {
        return [
            'floor_plans.*' => 'floor plan',
            'gallery.*' => 'gallery image',
            'floor_plan_names.*' => 'floor plan name',
        ];
    }

    /**
     * Configure the validator instance.
     * For updates, we need to check total gallery images count
     */
    /** Non "X/Y" preset labels → initial (under-construction) %. Keep in sync with listingPaymentPlanPresets.js. */
    private const PAYMENT_PLAN_SPECIAL_LABELS = [
        '10/1% Monthly' => 10,
        '20/1% Monthly' => 20,
        '30/1% Monthly' => 30,
        '1% Monthly' => 53,
        '100%' => 100,
    ];

    /** Luxvant: original price and payment breakdown are optional (never required to publish / save). */
    public static function breakdownOptional(): bool
    {
        return \App\Support\Brand\BrandIsolation::trustedKey() === 'luxvant';
    }

    public static function isUnderConstructionStatus($status): bool
    {
        $s = str_replace('_', ' ', strtolower(trim((string) $status)));
        return $s === 'under construction' || $s === 'off plan';
    }

    /** Returns the initial (installment) % of a payment plan, or null when it cannot be parsed. */
    public static function paymentPlanInitialPercent($plan): ?float
    {
        if (is_string($plan)) {
            $decoded = json_decode($plan, true);
            if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                $plan = $decoded;
            }
        }
        if (is_array($plan)) {
            $plan = $plan['label'] ?? ($plan[0] ?? null);
            if (is_array($plan)) {
                $plan = $plan['label'] ?? $plan['value'] ?? null;
            }
        }
        $label = trim((string) $plan);
        if ($label === '') {
            return null;
        }
        if (array_key_exists($label, self::PAYMENT_PLAN_SPECIAL_LABELS)) {
            return (float) self::PAYMENT_PLAN_SPECIAL_LABELS[$label];
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)$/', $label, $m)) {
            $lo = (float) $m[1];
            $hi = (float) $m[2];
            if ($lo >= 0 && $hi >= 0 && abs($lo + $hi - 100) <= 0.01) {
                return $lo;
            }
        }
        return null;
    }

    /**
     * Off-plan payment breakdown completeness: a payment plan must be selected and
     * installments (% of original price) + handover % must total 100%.
     * Returns an error message, or null when valid.
     */
    public static function paymentBreakdownError($plan, $breakdown, $originalPrice): ?string
    {
        if ($plan === null || $plan === '' || $plan === [] || $plan === '[]' || $plan === 'null') {
            return 'Select a payment plan.';
        }
        $initial = self::paymentPlanInitialPercent($plan);
        if ($initial === null) {
            return 'This payment plan cannot be used for automated checks. Choose a standard split plan (for example 30/70).';
        }

        $op = (float) $originalPrice;
        if ($op <= 0) {
            return 'Enter the original price to complete the payment breakdown.';
        }

        if (is_string($breakdown)) {
            $breakdown = json_decode($breakdown, true);
        }
        $rows = is_array($breakdown) ? $breakdown : [];

        if ($initial > 0 && count($rows) === 0) {
            return sprintf('Add installments totaling %s%% to complete the payment breakdown.', round($initial, 2));
        }

        $installmentsAed = 0.0;
        foreach ($rows as $row) {
            $value = (float) ($row['value'] ?? 0);
            $installmentsAed += (($row['type'] ?? 'percentage') === 'amount') ? $value : ($op * $value / 100);
        }
        $total = ($installmentsAed / $op) * 100 + (100 - $initial);

        if (abs($total - 100) > 0.01) {
            return sprintf('Payment breakdown must total 100%% (currently %s%%).', number_format($total, 2));
        }

        return null;
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $isUpdate = $this->isMethod('put') || $this->isMethod('patch');
            $isPublish = $this->input('action') === 'publish';

            $isRent = strtolower(trim((string) $this->input('listing_status'))) === 'rent';
            if ($isPublish && ! $isRent && ! self::breakdownOptional() && self::isUnderConstructionStatus($this->input('completion_status'))) {
                $error = self::paymentBreakdownError(
                    $this->input('payment_plan'),
                    $this->input('payment_breakdown'),
                    $this->input('original_price') ?: ($this->input('selling_price') ?: $this->input('price'))
                );
                if ($error) {
                    $validator->errors()->add('payment_breakdown', $error);
                }
            }

            if ($isUpdate && $isPublish) {
                // Get the listing ID from route
                $listingId = $this->route('listing');
                
                if ($listingId) {
                    $listing = \App\Models\Listing::find($listingId);
                    if ($listing) {
                        $existingGalleryCount = $listing->galleryImages()->count();
                        $newGalleryCount = $this->hasFile('gallery') ? count($this->file('gallery')) : 0;
                        $totalGalleryCount = $existingGalleryCount + $newGalleryCount;
                        
                        if ($totalGalleryCount < 10) {
                            $validator->errors()->add(
                                'gallery', 
                                "Total gallery images must be at least 10. Currently you have {$totalGalleryCount} images."
                            );
                        }
                        
                        $hasHeroImage = $listing->hero_image_path || $this->hasFile('hero_image');
                        $hasGalleryImages = $totalGalleryCount > 0;
                        
                        if (!$hasHeroImage && !$hasGalleryImages) {
                            $validator->errors()->add(
                                'hero_image', 
                                "Hero image is required for publishing. You can upload a hero image or add gallery images (first image will be used as hero)."
                            );
                        }
                    }
                }
            }
        });
    }
     public function prepareForValidation()
    {
        $this->keepHiddenFieldsForDubaiApprover();

        // Plots / land are sale-only: never Rent, no occupancy or rent details.
        if (\App\Support\Listing\PlotType::isPlotTypeId($this->input('property_type_id'))) {
            $this->merge([
                'listing_status' => 'Sale',
                'occupancy_status' => null,
                'rent_expiry_date' => null,
                'rent_amount' => null,
            ]);
        }

        if ($this->has('payment_plan') && is_array($this->payment_plan)) {
            $this->merge([
                'payment_plan' => json_encode($this->payment_plan)
            ]);
        }

        // FormData sends JSON-stringified arrays as strings; decode so array rules pass.
        foreach (['payment_breakdown', 'assignment_expense_lines'] as $jsonField) {
            if ($this->has($jsonField) && is_string($this->input($jsonField))) {
                $decoded = json_decode($this->input($jsonField), true);
                if (is_array($decoded)) {
                    $this->merge([$jsonField => $decoded]);
                } elseif ($this->input($jsonField) === '' || $this->input($jsonField) === '[]') {
                    $this->merge([$jsonField => []]);
                }
            }
        }

        // Frontend uses `selling_price` as the canonical alias for `price`. Keep `price` in sync so existing validation still passes.
        if ($this->has('selling_price') && !$this->filled('price')) {
            $this->merge(['price' => $this->input('selling_price')]);
        }
         $floorPlansSource = [
            'project_plans_count' => count($this->project_floor_plan_ids ?? []),
            'uploaded_plans_count' => $this->hasFile('floor_plans') ? count($this->file('floor_plans')) : 0,
            'total_plans' => 0,
            'selected_project_plans' => $this->project_floor_plan_ids ?? [],
        ];
        
        $floorPlansSource['total_plans'] = 
            $floorPlansSource['project_plans_count'] + 
            $floorPlansSource['uploaded_plans_count'];
        
        $this->merge([
            'floor_plans_source' => $floorPlansSource,
        ]);
    }
}
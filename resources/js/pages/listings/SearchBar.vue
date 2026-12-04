<template>
  <div class="search-container listing-search-transparent" :class="{ 'bayut-mobile': isMobileViewport }">
    <div class="listing-search-shell">
      <div class="listing-headline">
        <h6 class="listing-headline__title">{{ dynamicHeadline }}</h6>
        <span>{{ formattedResultCount }} listed</span>
      </div>

      <div v-if="isMobileViewport" class="bayut-mobile-search">
        <div class="bayut-search-row">
          <div class="bayut-search-field" @click="openMobileSearchOverlay">
            <span v-if="mobileSearchDisplay" class="bayut-search-value">{{ mobileSearchDisplay }}</span>
            <span v-else class="bayut-search-placeholder">Search city, area or building</span>
            <i class="ri-search-line bayut-search-field__icon" aria-hidden="true"></i>
          </div>
          <VoiceSearchButton
            :visible="false"
            :active="showVoiceSearchModal"
            variant="mobile"
            @click="openVoiceSearch"
          />
          <button
            type="button"
            class="bayut-filters-btn"
            :class="{ active: mobileActiveFilterCount > 0 }"
            @click="showMobileFilterSheet = true"
          >
            <i class="ri-equalizer-line" aria-hidden="true"></i>
            <span>Filters</span>
            <span v-if="mobileActiveFilterCount > 0" class="bayut-filters-btn__count">{{ mobileActiveFilterCount }}</span>
          </button>
        </div>

        <div class="bayut-filter-chips">
          <button
            v-if="showCityTabs"
            type="button"
            class="bayut-chip bayut-chip--location"
            :class="{ active: activeCity && activeCity !== 'all' }"
            @click="openMobileChipSheet('city')"
          >
            <svg class="bayut-pin" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-6.1-6.5-11.2A6.5 6.5 0 0 1 12 3.3a6.5 6.5 0 0 1 6.5 6.5C18.5 14.9 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="9.8" r="2.3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
            {{ activeCityLabel }}
            <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
          </button>
          <button
            type="button"
            class="bayut-chip"
            :class="{ active: selectedSaleRent !== 'All' }"
            @click="openMobileChipSheet('purpose')"
          >
            {{ mobilePurposeLabel }}
            <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
          </button>
          <button
            type="button"
            class="bayut-chip"
            :class="{ active: selectedPropertyTypes.length > 0 }"
            @click="openMobileChipSheet('type')"
          >
            {{ mobilePropertyTypeChipLabel }}
            <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
          </button>
          <button
            type="button"
            class="bayut-chip"
            :class="{ active: priceFrom > 0 || priceTo < 10000000 }"
            @click="openMobileChipSheet('price')"
          >
            Price
            <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
          </button>
          <button
            type="button"
            class="bayut-chip"
            :class="{ active: selectedBeds.length > 0 || selectedBaths.length > 0 }"
            @click="openMobileChipSheet('beds')"
          >
            Beds
            <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
          </button>
        </div>

        <!-- Status: pill chips with a colored dot; the selected one shows its count. -->
        <div v-if="showStatusTabs" class="bayut-status-chips" role="tablist" aria-label="Listing status">
          <button
            v-for="chip in mobileStatusChips"
            :key="'m-status-' + chip.value"
            type="button"
            role="tab"
            class="bayut-status-chip"
            :class="{ active: activeStatus === chip.value }"
            :aria-selected="activeStatus === chip.value"
            @click="emitStatusChange(chip.value)"
          >
            <span class="bayut-status-chip__dot" :class="'is-' + chip.value" aria-hidden="true"></span>
            {{ chip.label }}
            <b v-if="activeStatus === chip.value">{{ formattedResultCount }}</b>
          </button>
        </div>

        <div class="bayut-results-header bayut-results-bar">
          <p class="bayut-results-bar__count">
            <b>{{ formattedResultCount }}</b> {{ resultsHeadlineTail }}
          </p>
          <button
            v-if="compareAvailable"
            type="button"
            class="bayut-compare-btn"
            :class="{ active: compareMode }"
            :aria-pressed="compareMode"
            @click="toggleMobileCompare"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7h11l-3-3M17 17H6l3 3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ compareMode ? 'Comparing' : 'Compare' }}
          </button>
          <button type="button" class="bayut-sort-chip" aria-label="Sort listings" @click="openMobileSortSheet">
            <i class="ri-arrow-up-down-line" aria-hidden="true"></i>
            Sort
          </button>
        </div>
      </div>

      <div v-show="!isMobileViewport" class="listing-main-search">
        <i class="ri-search-line listing-main-search-icon"></i>
        <v-select
          v-model="selectedArea"
          :options="areas"
          :disabled="isLoadingAreas"
          :multiple="true"
          :clearable="false"
          :close-on-select="false"
          :clear-search-on-select="true"
          :append-to-body="false"
          label="name"
          placeholder="City, Area, Community, Project or Building"
          class="custom-select listing-main-location"
          @update:modelValue="handleFilterChange"
        >
           <template #open-indicator="{ attributes }">
              <iconify-icon v-bind="attributes" icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
          </template>
          <template #option="option">
            <div class="location-option" :class="{ selected: isAreaSelected(option) }">
              <i class="ri-map-pin-line location-option-icon"></i>
              <div class="location-option-text">
                <span class="location-option-name">{{ locationFirstLine(option) }}</span>
                <span class="location-option-subtitle">{{ locationSecondLine(option) }}</span>
              </div>
            </div>
          </template>
          <template #selected-option="option">
            <div v-if="option" class="location-selected">
              <span class="location-selected-name">{{ locationFirstLine(option) }}</span>
              <span class="location-selected-subtitle">{{ locationSecondLine(option) }}</span>
            </div>
          </template>
        <template #selected-option-container="{ option, deselect, disabled }">
          <span class="vs__selected location-chip">
            {{ locationFirstLine(option) }}

            <button
              v-if="!disabled"
              class="vs__deselect location-chip-close"
              type="button"
              @click.stop="deselect(option)"
            >
              <i class="ri-close-line custom-clear"></i>
            </button>
          </span>
        </template>
        </v-select>
        <VoiceSearchButton
          :visible="canUseVoiceSearch"
          :active="showVoiceSearchModal"
          variant="desktop"
          @click="openVoiceSearch"
        />
      </div>   

      <div class="listing-pill-row">
        <div class="listing-sale-rent-wrap">
          <button
            type="button"
            class="listing-pill-btn listing-sale-rent-btn"
            @click.stop="toggleSaleRentDropdown"
          >
            <span>{{ saleRentButtonLabel }}</span>
          </button>
          <div v-if="showSaleRentDropdown" class="listing-sale-rent-popover" @click.stop>
            <div class="listing-pop-title-sm">Purpose</div>
            <div class="listing-tab-switch listing-tab-switch-purpose">
              <button
                type="button"
                class="listing-tab-btn"
                :class="{ active: selectedSaleRent === 'Sale' }"
                @click="selectSaleRentOption('Sale')"
              >
                Sale
              </button>
              <button
                type="button"
                class="listing-tab-btn"
                :class="{ active: selectedSaleRent === 'Rent' }"
                @click="selectSaleRentOption('Rent')"
              >
                Rent
              </button>
            </div>
            <div class="listing-pop-actions listing-pop-actions--dual">
              <button type="button" class="btn btn-outline-secondary" @click="resetSaleRentSelection">Reset</button>
              <button type="button" class="btn btn-primary" @click="applySaleRentSelection">Done</button>
            </div>
          </div>
        </div>

        <div class="listing-property-type-wrap">
          <button
            type="button"
            class="listing-pill-btn listing-property-type-btn"
            :disabled="isLoadingPropertyTypes"
            @click.stop="togglePropertyTypeDropdown"
          >
            <span>{{ propertyTypeButtonLabel }}</span>
          </button>
          <div v-if="showPropertyTypeDropdown" class="listing-property-type-popover" @click.stop>
            <!--<div class="listing-pop-title-sm">Property Type</div>-->
            <!--<div class="listing-tab-switch">-->
            <!--  <button-->
            <!--    type="button"-->
            <!--    class="listing-tab-btn"-->
            <!--    :class="{ active: propertyTypeTab === 'residential' }"-->
            <!--    @click="propertyTypeTab = 'residential'"-->
            <!--  >-->
            <!--    Residential-->
            <!--  </button>-->
            <!--  <button-->
            <!--    type="button"-->
            <!--    class="listing-tab-btn"-->
            <!--    :class="{ active: propertyTypeTab === 'commercial' }"-->
            <!--    @click="propertyTypeTab = 'commercial'"-->
            <!--  >-->
            <!--    Commercial-->
            <!--  </button>-->
            <!--</div>-->
            <div class="listing-property-grid">
              <button
                v-for="type in visiblePropertyTypes"
                :key="type.id"
                type="button"
                class="listing-property-pill"
                :class="{ active: isPropertyTypeSelected(type) }"
                @click="togglePropertyTypeOption(type)"
              >
                {{ type.name }}
              </button>
            </div>
            <div class="listing-pop-actions listing-pop-actions--dual">
              <button type="button" class="btn btn-outline-secondary" @click="resetPropertyTypeSelection">Reset</button>
              <button type="button" class="btn btn-primary" @click="applyPropertyTypeSelection">Done</button>
            </div>
          </div>
        </div>

        <div class="listing-beds-wrap">
          <button type="button" class="listing-pill-btn" @click.stop="toggleBedsDropdown">
            <span>{{ bedsBathsButtonLabel }}</span>
          </button>
          <div v-if="showBedsDropdown" class="listing-beds-popover" @click.stop>
            <div class="listing-pop-title-sm">Beds & Baths</div>
            <div class="listing-pop-label">Beds</div>
            <div class="listing-chip-grid">
              <button
                v-for="bed in bedsOptions"
                :key="bed"
                type="button"
                class="listing-chip-btn"
                :class="{ active: selectedBeds.includes(bed) }"
                @click="selectBedsOption(bed)"
              >
                {{ bed }}
              </button>
            </div>
            <div class="listing-pop-label mt-2">Baths</div>
              <div class="listing-chip-grid">
                <button
                  v-for="bath in bathsOptions"
                  :key="bath"
                  type="button"
                  class="listing-chip-btn"
                  :class="{ active: selectedBaths.includes(bath) }"
                  @click="selectBathOption(bath)"
                >
                  {{ bath }}
                </button>
              </div>
            <div class="listing-pop-actions listing-pop-actions--dual mt-3">
              <button type="button" class="btn btn-outline-secondary" @click="resetBedsBaths">Reset</button>
              <button type="button" class="btn btn-primary" @click="applyBedsBaths">Done</button>
            </div>
          </div>
        </div>

        <div class="listing-price-wrap">
          <button type="button" class="listing-pill-btn" @click.stop="togglePriceDropdown">
            <span>Price</span>
          </button>

          <div v-if="showPriceDropdown" class="listing-price-popover" @click.stop>
            <div class="listing-pop-grid">
              <div>
                <label>Minimum</label>
                <input
                  type="text"
                  :value="formatThousandsDisplay(priceFrom)"
                  class="range-input-side"
                  @input="onPriceFromInput"
                  @blur="handlePriceChange"
                  placeholder="0"
                >
              </div>
              <div>
                <label>Maximum</label>
                <input
                  type="text"
                  :value="formatThousandsDisplay(priceTo)"
                  class="range-input-side"
                  @input="onPriceToInput"
                  @blur="handlePriceChange"
                  placeholder="Any"
                >
              </div>
            </div>
          </div>
        </div>

        <div class="listing-filter-wrap">
          <button type="button" class="listing-pill-btn listing-filter-btn" @click.stop="toggleMoreFilters">
            <span>Filters</span>
            <i class="ri-equalizer-line"></i>
          </button>
          <div v-if="showMoreFilters" class="listing-more-filter-popover" @click.stop>
            <!-- Pinned header: Reset / Done stay visible while the filters scroll -->
            <div class="listing-more-filter-head">
              <div class="listing-pop-title">More Filters</div>
              <div class="listing-pop-actions">
                <button type="button" class="btn btn-outline-secondary" @click="resetFilters">Reset</button>
                <button type="button" class="btn btn-primary" @click="showMoreFilters = false; applyFilters()">Done</button>
              </div>
            </div>

            <div class="listing-filter-section">
              <label class="listing-pop-label">Reference Number</label>
              <input
                type="text"
                v-model="searchReferenceNumber"
                class="range-input-side listing-ref-input"
                placeholder="Search by reference number"
                @input="handleFilterChange()"
              >
            </div>

            <div class="listing-filter-section">
              <label class="listing-pop-label">Area (sqft)</label>
              <div class="listing-pop-grid listing-pop-grid--range">
                <div>
                  <label>Minimum</label>
                  <input
                    type="text"
                    :value="formatThousandsDisplay(sizeFrom)"
                    class="range-input-side"
                    @input="onSizeFromInput"
                    @blur="handleSizeChange"
                    placeholder="0"
                  >
                </div>
                <div>
                  <label>Maximum</label>
                  <input
                    type="text"
                    :value="formatThousandsDisplay(sizeTo)"
                    class="range-input-side"
                    @input="onSizeToInput"
                    @blur="handleSizeChange"
                    placeholder="Any"
                  >
                </div>
              </div>
            </div>

            <div class="listing-pop-grid listing-pop-grid--two">
              <div>
                <label>Property Status</label>
                <v-select
                  v-model="selectedCompletionStatus"
                  :options="completionStatusOptions"
                  :searchable="false"
                  :append-to-body="false"
                  placeholder="Select status"
                  class="custom-select listing-pop-select"
                  @update:modelValue="handleFilterChange"
                >
                 <template #open-indicator="{ attributes }">
                      <iconify-icon v-bind="attributes" icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                  </template>
                  <template #clear-indicator="{ attributes }">
                    <span v-bind="attributes">
                       <i class="ri-close-line custom-clear"></i>                    </span>
                  </template>
              </v-select>
              </div>
              <div class=""   v-if="!isMyListingPage || (isMyListingPage && isTeamLeadManager)">
                <label>Agent</label>
                <v-select
                  v-model="selectedAgent"
                  :options="agents"
                  :disabled="isLoadingAgents"
                  label="name"
                  :searchable="true"
                  :append-to-body="false"
                  placeholder="Select agent"
                  class="custom-select listing-pop-select"
                  @update:modelValue="handleFilterChange"
                >
               <template #open-indicator="{ attributes }">
                    <iconify-icon v-bind="attributes" icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                </template>
                <template #clear-indicator="{ attributes }">
                    <span v-bind="attributes">
                       <i class="ri-close-line custom-clear"></i>                    </span>
                  </template>
              </v-select>
              </div>
              <div>
                <label>Occupancy Status</label>
                <v-select
                  v-model="selectedOccupancyStatus"
                  :options="occupancyStatusOptions"
                  :searchable="false"
                  :append-to-body="false"
                  placeholder="Select occupancy"
                  class="custom-select listing-pop-select"
                  @update:modelValue="handleFilterChange"
                >
                  <template #open-indicator="{ attributes }">
                      <iconify-icon v-bind="attributes" icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                  </template>
                  <template #clear-indicator="{ attributes }">
                    <span v-bind="attributes">
                      <i class="ri-close-line custom-clear"></i>
                    </span>
                  </template>
                </v-select>
              </div>
              <!-- ✅ Additional Features Section (جديدة وموضوعة داخل More Filters) -->
              <div class="listing-filter-section listing-pop-field--full">
                <label class="listing-pop-label">Features </label>
                <div class="listing-feature-grid">
                  <button
                    v-for="feature in listingFeatureOptions"
                    :key="feature.key"
                    type="button"
                    class="listing-feature-pill"
                    :class="{ active: isFeatureSelected(feature.key) }"
                    @click="toggleFeature(feature.key)"
                  >
                    <span class="listing-feature-label">{{ feature.label }}</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="listing-sort-wrap">
          <button type="button" class="listing-icon-circle listing-sort-btn" title="Sort by" @click.stop="toggleSortDropdown">
            <i class="ri-sort-desc"></i>
          </button>
          <div v-if="showSortDropdown" class="listing-sort-popover" @click.stop>
            <div class="listing-pop-title-sm">Sort By</div>
            <button
              v-for="option in sortOptions"
              :key="`sort-${option.value}`"
              type="button"
              class="listing-sort-option"
              :class="{ active: sortDraft === option.value }"
              @click="selectSortOption(option.value)"
            >
              {{ option.label }}
            </button>
            <div class="listing-pop-actions listing-pop-actions--dual mt-2">
              <button type="button" class="btn btn-outline-secondary" @click="resetSortSelection">Reset</button>
              <button type="button" class="btn btn-primary" @click="applySortSelection">Done</button>
            </div>
          </div>
        </div>

        <router-link
          to="/notify-me"
          class="listing-icon-circle listing-notify-btn"
          title="Notify me"
        >
          <i class="ri-notification-2-line"></i>
        </router-link>

        <button class="btn unified-search-btn" @click="applyFilters" :disabled="isLoadingAreas || isLoadingPropertyTypes">
          <i class="ri-search-line"></i>
          Search
        </button>
        <button type="button" class="btn unified-reset-btn" @click="resetFilters" title="Reset all search filters">
          <i class="ri-refresh-line"></i>
          Reset
        </button>
        <div  class="listing-status-row">
          <button class="status-btn" v-if="showStatusTabs" :class="{ active: activeStatus === 'all' }" @click="emitStatusChange('all')">
            <i class="ri-list-check"></i> All
          </button>
          <button class="status-btn" v-if="showStatusTabs" :class="{ active: activeStatus === 'active' }" @click="emitStatusChange('active')">
            <i class="ri-checkbox-circle-line"></i> Active
          </button>
          <button class="status-btn" v-if="showStatusTabs" :class="{ active: activeStatus === 'inactive' }" @click="emitStatusChange('inactive')">
            <i class="ri-close-circle-line"></i> Inactive
          </button>
          <button class="status-btn"  v-if="showStatusTabs" :class="{ active: activeStatus === 'sold' }" @click="emitStatusChange('sold')">
            <i class="ri-checkbox-circle-fill"></i> Sold Out
          </button>
          <button 
            class="status-btn" 
            v-if="showStatusTabs" 
            :class="{ active: activeStatus === 'rented' }" 
            @click="emitStatusChange('rented')"
        >
            <i class="ri-home-gear-line"></i> Rented
        </button>
          <button class="status-btn" v-if="showStatusTabs" :class="{ active: activeStatus === 'draft' }" @click="emitStatusChange('draft')">
            <i class="fa fa-pencil-alt"></i> Draft
          </button>
          <button class="status-btn" v-if="showStatusTabs && showRejectedTab" :class="{ active: activeStatus === 'rejected' }" @click="emitStatusChange('rejected')">
            <i class="ri-close-circle-line"></i> Rejected
          </button>
          <!--<span class="status-sort-separator" v-if="showStatusTabs"></span>-->
          <template v-if="showCityTabs">
            <span class="status-sort-separator" aria-hidden="true"></span>
            <button
              v-for="tab in cityTabs"
              :key="'city-' + tab.value"
              type="button"
              class="status-btn"
              :class="{ active: activeCity === tab.value }"
              @click="emitCityChange(tab.value)"
            >
              <i :class="tab.icon"></i> {{ tab.label }}
            </button>
          </template>
        </div>
      </div>
    </div>

    <div v-if="showPriceDropdown || showMoreFilters || showBedsDropdown || showPropertyTypeDropdown || showSortDropdown || showSaleRentDropdown" class="dropdown-overlay" @click="closeAllDropdowns"></div>

    <Teleport to="body">
    <div v-if="isMobileViewport && showMobileFilterSheet" class="mobile-filter-sheet-overlay" @click.self="showMobileFilterSheet = false">
      <div class="mobile-filter-sheet bayut-filters-sheet" @click.stop>
        <div class="mobile-filter-sheet-head bayut-filters-sheet__head">
          <button type="button" class="mobile-filter-clear" @click="resetFilters">Reset</button>
          <h6 class="mobile-filter-sheet-title">Filters</h6>
          <button type="button" class="mobile-filter-close" @click="showMobileFilterSheet = false" aria-label="Close">
            <i class="ri-close-line"></i>
          </button>
        </div>

        <div class="bayut-filters-body">
          <!-- Location (same picker as the search bar outside) -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Location</h6>
            <div class="bayut-filter-location" role="button" tabindex="0" @click="openMobileSearchFromFilters" @keydown.enter="openMobileSearchFromFilters">
              <span v-if="mobileSearchDisplay" class="bayut-search-value">{{ mobileSearchDisplay }}</span>
              <span v-else class="bayut-search-placeholder">Search city, area or building</span>
              <i class="ri-search-line bayut-search-field__icon" aria-hidden="true"></i>
            </div>
            <div v-if="selectedArea.length" class="bayut-filter-location__tags">
              <span v-for="area in selectedArea" :key="'mf-area-' + area.id" class="bayut-area-tag">
                {{ locationFirstLine(area) }}
                <button type="button" aria-label="Remove" @click="removeMobileArea(area)"><i class="ri-close-line"></i></button>
              </span>
            </div>
          </section>

          <!-- Purpose -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Purpose</h6>
            <div class="bayut-segmented">
              <button
                v-for="opt in typeOptions"
                :key="'mf-purpose-' + opt.value"
                type="button"
                class="bayut-segmented__btn"
                :class="{ active: selectedSaleRent === opt.value }"
                @click="selectedSaleRent = opt.value"
              >{{ opt.label === 'Sale' ? 'Buy' : opt.label }}</button>
            </div>
          </section>

          <!-- Property Type -->
          <section class="bayut-filter-section">
            <div class="bayut-filter-section__head">
              <h6 class="bayut-filter-section__title">Property Type</h6>
              <span v-if="selectedPropertyTypes.length" class="bayut-filter-count">{{ selectedPropertyTypes.length }}</span>
            </div>
            <div class="bayut-type-grid bayut-type-grid--compact">
              <button
                v-for="type in mobileVisiblePropertyTypes"
                :key="'mf-type-' + type.id"
                type="button"
                class="bayut-type-pill"
                :class="{ active: isPropertyTypeSelected(type) }"
                @click="togglePropertyTypeOption(type)"
              >{{ type.name }}</button>
            </div>
            <button
              v-if="hiddenPropertyTypeCount > 0"
              type="button"
              class="bayut-show-more"
              @click="mobileTypeExpanded = !mobileTypeExpanded"
            >{{ mobileTypeExpanded ? 'Show less' : 'Show all types (' + visiblePropertyTypes.length + ')' }}</button>
          </section>

          <!-- Beds -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Beds</h6>
            <div class="bayut-pill-row">
              <button
                v-for="bed in bedsOptions"
                :key="'mf-bed-' + bed"
                type="button"
                class="bayut-pill bayut-pill--row"
                :class="{ active: selectedBeds.includes(bed) }"
                @click="selectBedsOption(bed)"
              >{{ bed }}</button>
            </div>
          </section>

          <!-- Baths -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Baths</h6>
            <div class="bayut-pill-row">
              <button
                v-for="bath in bathsOptions"
                :key="'mf-bath-' + bath"
                type="button"
                class="bayut-pill bayut-pill--row"
                :class="{ active: selectedBaths.includes(bath) }"
                @click="selectBathOption(bath)"
              >{{ bath }}</button>
            </div>
          </section>

          <!-- Price -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Price (AED)</h6>
            <div class="bayut-price-mobile">
              <div class="bayut-price-mobile__fields">
                <div class="bayut-price-mobile__field">
                  <label class="bayut-price-mobile__field-label">Min</label>
                  <div class="bayut-price-mobile__input-wrap">
                    <input
                      type="text"
                      class="bayut-price-mobile__input"
                      inputmode="numeric"
                      :value="formatThousandsDisplay(priceFrom)"
                      @input="onPriceFromInput"
                      @blur="handlePriceChange"
                      placeholder="Any"
                    />
                  </div>
                </div>
                <div class="bayut-price-mobile__field">
                  <label class="bayut-price-mobile__field-label">Max</label>
                  <div class="bayut-price-mobile__input-wrap">
                    <input
                      type="text"
                      class="bayut-price-mobile__input"
                      inputmode="numeric"
                      :value="formatThousandsDisplay(priceTo)"
                      @input="onPriceToInput"
                      @blur="handlePriceChange"
                      placeholder="Any"
                    />
                  </div>
                </div>
              </div>
              <div class="bayut-price-mobile__slider-wrap">
                <div class="bayut-price-mobile__slider-labels">
                  <span>Any</span>
                  <span>{{ formatMobilePriceShort(mobilePriceMax) }}+</span>
                </div>
                <div class="bayut-price-mobile__track">
                  <div class="bayut-price-mobile__progress" :style="mobilePriceProgressStyle"></div>
                  <input
                    type="range"
                    class="bayut-price-mobile__range"
                    min="0"
                    :max="mobilePriceMax"
                    step="10000"
                    :value="Math.min(priceFrom, mobilePriceMax)"
                    @input="onMobilePriceSliderFrom"
                  />
                  <input
                    type="range"
                    class="bayut-price-mobile__range"
                    min="0"
                    :max="mobilePriceMax"
                    step="10000"
                    :value="Math.min(priceTo, mobilePriceMax)"
                    @input="onMobilePriceSliderTo"
                  />
                </div>
              </div>
            </div>
          </section>

          <!-- Area -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Area (sqft)</h6>
            <!-- Same side-by-side Min / Max boxes as Price -->
            <div class="bayut-price-mobile">
              <div class="bayut-price-mobile__fields">
                <div class="bayut-price-mobile__field">
                  <label class="bayut-price-mobile__field-label">Min</label>
                  <div class="bayut-price-mobile__input-wrap">
                    <input
                      type="text"
                      class="bayut-price-mobile__input"
                      inputmode="numeric"
                      :value="formatThousandsDisplay(sizeFrom)"
                      @input="onSizeFromInput"
                      @blur="handleSizeChange"
                      placeholder="Any"
                    />
                  </div>
                </div>
                <div class="bayut-price-mobile__field">
                  <label class="bayut-price-mobile__field-label">Max</label>
                  <div class="bayut-price-mobile__input-wrap">
                    <input
                      type="text"
                      class="bayut-price-mobile__input"
                      inputmode="numeric"
                      :value="formatThousandsDisplay(sizeTo)"
                      @input="onSizeToInput"
                      @blur="handleSizeChange"
                      placeholder="Any"
                    />
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- Property Status -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Property Status</h6>
            <div class="bayut-pill-row">
              <button
                v-for="opt in completionStatusOptions"
                :key="'mf-comp-' + (opt.value || 'all')"
                type="button"
                class="bayut-pill bayut-pill--row"
                :class="{ active: (selectedCompletionStatus?.value || null) === opt.value }"
                @click="selectedCompletionStatus = opt.value ? opt : null; handleFilterChange()"
              >{{ opt.label }}</button>
            </div>
          </section>

          <!-- Agent -->
          <section v-if="!isMyListingPage || (isMyListingPage && isTeamLeadManager)" class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Agent</h6>
            <div class="bayut-select-wrap">
              <v-select
                v-model="selectedAgent"
                :options="agents"
                :disabled="isLoadingAgents"
                label="name"
                :searchable="true"
                :append-to-body="false"
                placeholder="Any agent"
                class="custom-select bayut-mobile-select"
                @update:modelValue="handleFilterChange"
              >
                <template #open-indicator="{ attributes }">
                  <iconify-icon v-bind="attributes" icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                </template>
              </v-select>
            </div>
          </section>

          <!-- Occupancy -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Furnishing / Occupancy</h6>
            <div class="bayut-pill-row bayut-pill-row--wrap">
              <button
                type="button"
                class="bayut-pill bayut-pill--row"
                :class="{ active: !selectedOccupancyStatus }"
                @click="selectedOccupancyStatus = null; handleFilterChange()"
              >Any</button>
              <button
                v-for="opt in occupancyStatusOptions"
                :key="'mf-occ-' + opt.value"
                type="button"
                class="bayut-pill bayut-pill--row"
                :class="{ active: selectedOccupancyStatus?.value === opt.value }"
                @click="selectedOccupancyStatus = opt; handleFilterChange()"
              >{{ opt.label }}</button>
            </div>
          </section>

          <!-- Features -->
          <section v-if="listingFeatureOptions.length" class="bayut-filter-section">
            <div class="bayut-filter-section__head">
              <h6 class="bayut-filter-section__title">Features</h6>
              <span v-if="selectedFeatureCount" class="bayut-filter-count">{{ selectedFeatureCount }}</span>
            </div>
            <label class="bayut-feature-search">
              <i class="ri-search-line" aria-hidden="true"></i>
              <input
                v-model="featureSearchQuery"
                type="search"
                class="bayut-feature-search__input"
                placeholder="Search features"
                autocomplete="off"
              />
            </label>
            <div class="bayut-pill-row bayut-feature-cats">
              <button
                v-for="cat in featureCategories"
                :key="'feat-cat-' + cat.id"
                type="button"
                class="bayut-pill bayut-pill--row"
                :class="{ active: featureCategory === cat.id }"
                @click="featureCategory = cat.id"
              >{{ cat.label }}</button>
            </div>
            <div class="bayut-type-grid bayut-type-grid--compact">
              <button
                v-for="feature in mobileFeaturePills"
                :key="feature.key"
                type="button"
                class="bayut-type-pill"
                :class="{ active: isFeatureSelected(feature.key) }"
                @click="toggleFeature(feature.key)"
              >{{ feature.label }}</button>
            </div>
            <p v-if="!mobileFeaturePills.length" class="bayut-feature-empty">No features match that search</p>
            <button
              v-if="hiddenFeatureCount > 0"
              type="button"
              class="bayut-show-more"
              @click="featuresExpanded = !featuresExpanded"
            >{{ featuresExpanded ? 'Show less' : 'Show all features (' + filteredMobileFeatures.length + ')' }}</button>
          </section>

          <!-- Reference Number -->
          <section class="bayut-filter-section">
            <h6 class="bayut-filter-section__title">Reference Number</h6>
            <label class="bayut-feature-search">
              <i class="ri-hashtag" aria-hidden="true"></i>
              <input
                v-model="searchReferenceNumber"
                type="search"
                class="bayut-feature-search__input"
                placeholder="Search by reference number"
                autocomplete="off"
              />
            </label>
          </section>
        </div>

        <div class="mobile-filter-sticky-actions mobile-filter-sticky-actions--dual bayut-filters-sheet__footer">
          <button type="button" class="bayut-sheet__btn bayut-sheet__btn--reset" @click="resetFilters">Reset</button>
          <button type="button" class="bayut-sheet__btn bayut-sheet__btn--apply" @click="applyMobileFilters">See {{ formattedResultCount }} properties</button>
        </div>
      </div>
    </div>
    </Teleport>

    <Teleport to="body">
    <div v-if="isMobileViewport && showMobileSortSheet" class="mobile-filter-sheet-overlay" @click.self="showMobileSortSheet = false">
      <div class="mobile-sort-sheet" @click.stop>
        <div class="mobile-filter-sheet-head">
          <button type="button" class="mobile-filter-clear" @click="resetMobileSort">Reset</button>
          <h6 class="mobile-filter-sheet-title">Sort by</h6>
          <button type="button" class="mobile-filter-close" @click="showMobileSortSheet = false" aria-label="Close">
            <i class="ri-close-line"></i>
          </button>
        </div>
        <div class="mobile-sort-list">
          <button
            v-for="option in sortOptions"
            :key="'m-sort-' + option.value"
            type="button"
            class="mobile-sort-option"
            :class="{ active: mobileSortDraft === option.value }"
            @click="mobileSortDraft = option.value"
          >
            {{ option.label }}
          </button>
        </div>
        <div class="mobile-filter-sticky-actions">
          <button type="button" class="btn btn-primary w-100" @click="applyMobileSort">Done</button>
        </div>
      </div>
    </div>
    </Teleport>

    <!-- Mobile location search overlay -->
    <Teleport to="body">
      <div v-if="isMobileViewport && showMobileSearchOverlay" class="bayut-search-overlay">
        <div class="bayut-search-overlay__head">
          <button type="button" class="bayut-search-overlay__back" aria-label="Close" @click="closeMobileSearchOverlay">
            <i class="ri-arrow-left-line"></i>
          </button>
          <div class="bayut-search-overlay__input-wrap">
            <i class="ri-search-line" style="color:#94a3b8"></i>
            <input
              ref="mobileSearchInputRef"
              v-model="mobileSearchQuery"
              type="search"
              class="bayut-search-overlay__input"
              placeholder="City, Area, Community, Project or Building"
              autocomplete="off"
              @keydown.esc="closeMobileSearchOverlay"
            />
            <VoiceSearchButton
              :visible="false"
              :active="showVoiceSearchModal"
              variant="mobile"
              @click="openVoiceSearch"
            />
          </div>
        </div>
        <div v-if="selectedArea.length" class="bayut-search-selected-tags">
          <span v-for="area in selectedArea" :key="area.id" class="bayut-area-tag">
            {{ locationFirstLine(area) }}
            <button type="button" aria-label="Remove" @click="removeMobileArea(area)"><i class="ri-close-line"></i></button>
          </span>
        </div>
        <ul class="bayut-search-suggestions">
          <li v-if="!filteredMobileAreas.length && mobileSearchQuery" class="bayut-search-suggestion" style="cursor:default;color:#94a3b8">
            No locations found
          </li>
          <li v-for="area in filteredMobileAreas" :key="area.id">
            <button
              type="button"
              class="bayut-search-suggestion"
              :class="{ 'is-selected': isAreaSelected(area) }"
              @click="selectMobileArea(area)"
            >
              <i class="ri-map-pin-line bayut-search-suggestion__icon"></i>
              <span>
                <span class="bayut-search-suggestion__name" v-html="highlightMobileQuery(locationFirstLine(area))"></span>
                <span class="bayut-search-suggestion__sub">{{ locationSecondLine(area) }}</span>
              </span>
            </button>
          </li>
        </ul>
      </div>
    </Teleport>

    <VoiceSearchModal
      v-if="canUseVoiceSearch"
      v-model="showVoiceSearchModal"
      :existing-filters="voiceExistingFilters"
      :is-mobile="isMobileViewport"
      @filters-applied="applyVoiceSearchResult"
    />

    <!-- Mobile filter chip bottom sheet -->
    <Teleport to="body">
      <div v-if="isMobileViewport && mobileChipSheet" class="bayut-sheet-overlay" @click.self="closeMobileChipSheet">
        <div class="bayut-sheet" @click.stop>
          <div class="bayut-sheet__head">
            <button type="button" class="bayut-sheet__reset" @click="resetMobileChipSheet">Reset</button>
            <h6 class="bayut-sheet__title">{{ mobileChipSheetTitle }}</h6>
            <button type="button" class="bayut-sheet__close" aria-label="Close" @click="closeMobileChipSheet">
              <i class="ri-close-line"></i>
            </button>
          </div>
          <div class="bayut-sheet__body">
            <template v-if="mobileChipSheet === 'city'">
              <div class="bayut-pill-grid">
                <button
                  v-for="tab in cityTabs"
                  :key="'chip-city-' + tab.value"
                  type="button"
                  class="bayut-pill"
                  :class="{ active: activeCity === tab.value }"
                  @click="selectMobileCity(tab.value)"
                >{{ tab.label }}</button>
              </div>
            </template>
            <template v-else-if="mobileChipSheet === 'purpose'">
              <div class="bayut-pill-grid">
                <button
                  v-for="opt in typeOptions"
                  :key="opt.value"
                  type="button"
                  class="bayut-pill"
                  :class="{ active: selectedSaleRent === opt.value }"
                  @click="selectedSaleRent = opt.value"
                >{{ opt.label === 'Sale' ? 'Buy' : opt.label }}</button>
              </div>
            </template>
            <template v-else-if="mobileChipSheet === 'type'">
              <div class="bayut-pill-grid">
                <button
                  v-for="type in visiblePropertyTypes"
                  :key="'chip-type-' + type.id"
                  type="button"
                  class="bayut-pill"
                  :class="{ active: isPropertyTypeSelected(type) }"
                  @click="togglePropertyTypeOption(type)"
                >{{ type.name }}</button>
              </div>
            </template>
            <template v-else-if="mobileChipSheet === 'beds'">
              <p class="bayut-sheet-label">Bedrooms</p>
              <div class="bayut-pill-grid">
                <button
                  v-for="bed in bedsOptions"
                  :key="'chip-bed-' + bed"
                  type="button"
                  class="bayut-pill"
                  :class="{ active: selectedBeds.includes(bed) }"
                  @click="selectBedsOption(bed)"
                >{{ bed }}</button>
              </div>
              <p class="bayut-sheet-label">Bathrooms</p>
              <div class="bayut-pill-grid">
                <button
                  v-for="bath in bathsOptions"
                  :key="'chip-bath-' + bath"
                  type="button"
                  class="bayut-pill"
                  :class="{ active: selectedBaths.includes(bath) }"
                  @click="selectBathOption(bath)"
                >{{ bath }}</button>
              </div>
            </template>
            <template v-else-if="mobileChipSheet === 'price'">
              <div class="bayut-price-mobile">
                <div class="bayut-price-mobile__fields">
                  <div class="bayut-price-mobile__field">
                    <label class="bayut-price-mobile__field-label">Min</label>
                    <div class="bayut-price-mobile__input-wrap">
                      <input
                        type="text"
                        class="bayut-price-mobile__input"
                        inputmode="numeric"
                        :value="formatThousandsDisplay(priceFrom)"
                        @input="onPriceFromInput"
                        @blur="handlePriceChange"
                        placeholder="Any"
                      />
                    </div>
                  </div>
                  <div class="bayut-price-mobile__field">
                    <label class="bayut-price-mobile__field-label">Max</label>
                    <div class="bayut-price-mobile__input-wrap">
                      <input
                        type="text"
                        class="bayut-price-mobile__input"
                        inputmode="numeric"
                        :value="formatThousandsDisplay(priceTo)"
                        @input="onPriceToInput"
                        @blur="handlePriceChange"
                        placeholder="Any"
                      />
                    </div>
                  </div>
                </div>
                <div class="bayut-price-mobile__slider-wrap">
                  <div class="bayut-price-mobile__slider-labels">
                    <span>Any</span>
                    <span>{{ formatMobilePriceShort(mobilePriceMax) }}+</span>
                  </div>
                  <div class="bayut-price-mobile__track">
                    <div class="bayut-price-mobile__progress" :style="mobilePriceProgressStyle"></div>
                    <input
                      type="range"
                      class="bayut-price-mobile__range"
                      min="0"
                      :max="mobilePriceMax"
                      step="10000"
                      :value="Math.min(priceFrom, mobilePriceMax)"
                      @input="onMobilePriceSliderFrom"
                    />
                    <input
                      type="range"
                      class="bayut-price-mobile__range"
                      min="0"
                      :max="mobilePriceMax"
                      step="10000"
                      :value="Math.min(priceTo, mobilePriceMax)"
                      @input="onMobilePriceSliderTo"
                    />
                  </div>
                </div>
              </div>
            </template>
          </div>
          <div class="bayut-sheet__actions">
            <button type="button" class="bayut-sheet__btn bayut-sheet__btn--reset" @click="resetMobileChipSheet">Reset</button>
            <button type="button" class="bayut-sheet__btn bayut-sheet__btn--apply" @click="applyMobileChipSheet">Done</button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script>
import { LISTING_FEATURE_OPTIONS } from '@/config/listingFeatures';
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";
import { ref, onMounted, computed, getCurrentInstance, onUnmounted, watch, nextTick } from 'vue';
import Breadcrumb from '@/components/breadcrumb/Breadcrumb.vue';
import { useRoute } from 'vue-router';
import api from '@/plugins/axios';
import VoiceSearchButton from '@/components/voice-search/VoiceSearchButton.vue';
import VoiceSearchModal from '@/components/voice-search/VoiceSearchModal.vue';
import { canUsePropertyCompare, startPropertyCompare, usePropertyCompareSelection } from '@/composables/propertyCompareSelection';

export default {
  name: "FixedSearchBar",
  components: { vSelect, VoiceSearchButton, VoiceSearchModal },
  props: {
    initialFilters: {
      type: Object,
      default: null
    },
    resultCount: {
      type: Number,
      default: null
    },
    showStatusTabs: {
      type: Boolean,
      default: false
    },
    // My Listings only: "Rejected" tab (listings rejected by approvers, to fix & resubmit).
    showRejectedTab: {
      type: Boolean,
      default: false
    },
    activeStatus: {
      type: String,
      default: "all"
    },
    // City tabs (All Cities / Abu Dhabi / Dubai) — admin, super admin, branch admin.
    showCityTabs: {
      type: Boolean,
      default: false
    },
    activeCity: {
      type: String,
      default: "all"
    }
  },
  setup(props, { emit }) {
    
    // Reactive data
    const areas = ref([]);
      const projects = ref([]);
    const propertyTypes = ref([]);
    const agents = ref([]);
    const isLoadingAreas = ref(false);
    const isLoadingPropertyTypes = ref(false);
    const isLoadingAgents = ref(false);
     const isLoadingProjects = ref(false);
      const selectedProject = ref(null); 
      const selectedCompletionStatus = ref(null); 
    const selectedSaleRent = ref("All");
    const selectedStatus = ref("All");
    const selectedArea = ref([]);
    const selectedPropertyType = ref(null);
    const selectedPropertyTypes = ref([]);
    const selectedAgent = ref(null);
    const selectedBeds = ref([]);
    const selectedSort = ref("");

    const priceFrom = ref(0);
    const priceTo = ref(10000000);
    const sizeFrom = ref(0);
    const sizeTo = ref(10000);

    const showPriceDropdown = ref(false);
    const showSizeDropdown = ref(false);
    const showMoreFilters = ref(false);
    const showBedsDropdown = ref(false);
    const showPropertyTypeDropdown = ref(false);
    const showSortDropdown = ref(false);
    const sortDraft = ref("created_at_desc");
    const showSaleRentDropdown = ref(false);
    const showMobileSortSheet = ref(false);
    const mobileSortDraft = ref("created_at_desc");
    const showMobileFilterSheet = ref(false);
    const showMobileSearchOverlay = ref(false);
    const mobileSearchQuery = ref('');
    const mobileSearchInputRef = ref(null);
    const mobileChipSheet = ref(null);
    const isMobileViewport = ref(false);
    const showVoiceSearchModal = ref(false);
    let resizeHandler = null;
const searchReferenceNumber = ref("");
const showFeaturesDropdown = ref(false);
const selectedFeatures = ref({});
    // Debounce timer
    const searchTimer = ref(null);
const allAreas = ref([]);


const route = useRoute();

const isMyListingPage = computed(() => {
  return route.path === '/my-listing';
});

    const canUseVoiceSearch = computed(() => {
      try {
        const user = JSON.parse(localStorage.getItem('user') || 'null');
        const roles = Array.isArray(user?.roles) ? user.roles : [];
        return roles.includes('super_admin') || roles.includes('admin');
      } catch (_) {
        return false;
      }
    });

    const voiceExistingFilters = computed(() => {
      const filters = buildCurrentFilters();
      return {
        area: Array.isArray(filters.area) && filters.area[0]?.name
          ? filters.area[0].name
          : null,
        property_type: filters.propertyTypes?.[0]?.name || filters.propertyType?.name || null,
        number_of_bedrooms: filters.bedsList?.[0] === 'Studio'
          ? 0
          : (filters.bedsList?.[0] ? Number(filters.bedsList[0]) : null),
        number_of_bathrooms: filters.bathsList?.[0] ? Number(filters.bathsList[0]) : null,
        min_price: filters.priceFrom > 0 ? filters.priceFrom : null,
        max_price: filters.priceTo < 10000000 ? filters.priceTo : null,
        listing_status: filters.saleRent && filters.saleRent !== 'All'
          ? String(filters.saleRent).toLowerCase()
          : null,
      };
    });

    const openVoiceSearch = () => {
      if (!canUseVoiceSearch.value) return;
      showVoiceSearchModal.value = true;
    };

    /**
     * Map voice-search area result onto the same selectedArea shape as manual v-select picks:
     * [{ id, name, subtitle }]. Prefer backend matched_areas (real DB rows); never drop a
     * resolved area_id just because it is missing from the local autocomplete cache.
     */
    const resolveAreaFromVoice = (filters, queryParams, matchedAreasPayload = []) => {
      const fromApi = Array.isArray(matchedAreasPayload)
        ? matchedAreasPayload
            .filter((a) => a && a.id != null)
            .map((a) => {
              const local = areas.value.find((x) => Number(x.id) === Number(a.id));
              return {
                id: Number(a.id),
                name: local?.name || a.name || String(filters?.area || ''),
                subtitle: local?.subtitle || a.subtitle || a.name || '',
                area_parents_title: local?.area_parents_title || a.subtitle || '',
              };
            })
        : [];
      if (fromApi.length) return fromApi;

      const areaIds = Array.isArray(queryParams?.area_ids)
        ? queryParams.area_ids.map(Number).filter(Boolean)
        : (queryParams?.area_id ? [Number(queryParams.area_id)] : []);

      if (areaIds.length) {
        return areaIds.map((id) => {
          const local = areas.value.find((a) => Number(a.id) === Number(id));
          if (local) return local;
          // Backend resolved a real ID — still apply it so applyFilters sends area_ids.
          return {
            id: Number(id),
            name: String(filters?.area || `Area ${id}`),
            subtitle: String(filters?.area || ''),
            area_parents_title: String(filters?.area || ''),
          };
        });
      }

      const areaName = String(filters?.area || '').trim().toLowerCase();
      if (!areaName) return [];
      const matchedByName = areas.value.filter((a) => {
        const name = String(a.name || '').toLowerCase();
        return name === areaName || name.includes(areaName) || areaName.includes(name);
      });
      return matchedByName.slice(0, 1);
    };

    const resolvePropertyTypesFromVoice = (filters, queryParams) => {
      const typeIds = Array.isArray(queryParams?.property_type_ids)
        ? queryParams.property_type_ids.map(Number)
        : (queryParams?.property_type_id ? [Number(queryParams.property_type_id)] : []);
      const matchedById = typeIds
        .map((id) => propertyTypes.value.find((t) => Number(t.id) === Number(id)))
        .filter(Boolean);
      if (matchedById.length) return matchedById;

      const typeName = String(filters?.property_type || '').trim().toLowerCase();
      if (!typeName) return [];
      const matchedByName = propertyTypes.value.filter((t) => {
        const name = String(t.name || '').toLowerCase();
        return name === typeName || name.includes(typeName) || typeName.includes(name);
      });
      return matchedByName.slice(0, 1);
    };

    const applyVoiceSearchResult = (payload) => {
      const filters = payload?.filters || {};
      const queryParams = payload?.query_params || {};
      const matchedAreas = payload?.matched_areas || [];

      const nextAreas = resolveAreaFromVoice(filters, queryParams, matchedAreas);
      if (nextAreas.length) {
        selectedArea.value = nextAreas;
      }

      const nextTypes = resolvePropertyTypesFromVoice(filters, queryParams);
      if (nextTypes.length) {
        selectedPropertyTypes.value = nextTypes;
        selectedPropertyType.value = nextTypes[0] || null;
      }

      const bedsRaw = queryParams.number_of_bedrooms ?? filters.number_of_bedrooms;
      if (bedsRaw !== null && bedsRaw !== undefined && bedsRaw !== '') {
        selectedBeds.value = [Number(bedsRaw) === 0 ? 'Studio' : String(bedsRaw)];
      }

      const bathsRaw = queryParams.number_of_bathrooms
        ?? queryParams.number_of_bathrooms_in?.[0]
        ?? filters.number_of_bathrooms;
      if (bathsRaw !== null && bathsRaw !== undefined && bathsRaw !== '') {
        selectedBaths.value = [String(bathsRaw)];
      }

      if (queryParams.min_price != null || filters.min_price != null) {
        priceFrom.value = Number(queryParams.min_price ?? filters.min_price) || 0;
      }
      if (queryParams.max_price != null || filters.max_price != null) {
        priceTo.value = Number(queryParams.max_price ?? filters.max_price) || 10000000;
      }

      const purpose = String(
        filters.listing_status
        || queryParams.listing_status
        || filters.purpose
        || ''
      ).toLowerCase().trim();
      if (['sale', 'buy', 'sell', 'selling', 'buying'].includes(purpose)) {
        selectedSaleRent.value = 'Sale';
      } else if (['rent', 'rental', 'lease', 'leasing'].includes(purpose)) {
        selectedSaleRent.value = 'Rent';
      } else {
        // Safety net: if backend missed purpose, read it from the spoken transcript.
        const tr = String(payload?.transcript || '').toLowerCase();
        const trAr = String(payload?.transcript || '');
        if (/\b(for\s*sale|forsale|to\s*buy|to\s*sell|selling|buying)\b/.test(tr)
          || /للبيع|للشراء/.test(trAr)
          || /\b(sale|sell|buy)\s*$/.test(tr)) {
          selectedSaleRent.value = 'Sale';
        } else if (/\b(for\s*rent|forrent|to\s*rent|rental|leasing)\b/.test(tr)
          || /للايجار|للإيجار|ايجار|إيجار/.test(trAr)
          || /\brent\s*$/.test(tr)) {
          selectedSaleRent.value = 'Rent';
        }
      }

      if (typeof console !== 'undefined') {
        // Temporary debug: confirm SearchBar state matches manual area selection
        // eslint-disable-next-line no-console
        console.log('[voice-search] SearchBar after apply', {
          transcript: payload?.transcript,
          listing_status: filters.listing_status || queryParams.listing_status,
          selectedSaleRent: selectedSaleRent.value,
          selectedArea: selectedArea.value,
          selectedPropertyTypes: selectedPropertyTypes.value,
          area_ids_will_send: (Array.isArray(selectedArea.value) ? selectedArea.value : [])
            .map((a) => a?.id)
            .filter(Boolean),
          query_params: queryParams,
        });
      }

      // Reuse existing SearchBar → parent filters-changed → /listings/properties flow.
      applyFilters();
      showMobileSearchOverlay.value = false;
    };

    // Static options
    const saleRentOptions = ["All", "Sale", "Rent"];
    const statusOptions = ["All", "Ready", "Offplan"];
    const bedsOptions = ["Studio", "1", "2", "3", "4", "5", "6", "7", "8+"];
    const selectedBaths = ref([]);
const bathsOptions = ["1", "2", "3", "4", "5", "6+"];
    const propertyTypeTab = ref("residential");
     const completionStatusOptions = [
      { label: "All", value: null },
      { label: "Completed", value: "Completed" },
      { label: "Under Construction", value: "Under Construction" }
    ];
    const occupancyStatusOptions = [
      { label: "Owner Occupied", value: "Owner Occupied" },
      { label: "Holiday Home", value: "Holiday Home" },
      { label: "Rented", value: "Rented" },
      { label: "Vacant", value: "Vacant" },
    ];
    const selectedOccupancyStatus = ref(null);
// Shared list — single source of truth for listings features.
// Keep ListingResource::FEATURE_LABELS in sync.
const listingFeatureOptions = LISTING_FEATURE_OPTIONS;
const typeOptions = [
  { label: "All", value: "All" },
  { label: "Sale", value: "Sale" },
  { label: "Rent", value: "Rent" }
];

const sortOptions = [
  { label: "Hot Deal", value: "hot_deal" },
  { label: "Most Recent", value: "created_at_desc" },
  { label: "Price: Low to High", value: "price_asc" },
  { label: "Price: High to Low", value: "price_desc" }
];

    /** Status row: dropdown for price/date only (Hot Deal stays a separate button). */
    const quickSortSelectOptions = [
      { label: "Most Recent", value: "created_at_desc" },
      { label: "Price: Low to High", value: "price_asc" },
      { label: "Price: High to Low", value: "price_desc" }
    ];
    // Fetch areas from API
     const fetchProjects = async () => {
      try {
        isLoadingProjects.value = true;
        const response = await api.get("/listings/projects");
        
        const projectsData = response.data.data || response.data;
        
        projects.value = projectsData.map(project => ({
          id: project.id,
          name: project.name || project.project_name || project.title || `Project ${project.id}`
        }));
        
        console.log("✅ Projects loaded:", projects.value.length);
        
      } catch (error) {
        console.error("❌ Error fetching projects:", error.response || error);
      } finally {
        isLoadingProjects.value = false;
      }
    };
    const fetchAreas = async () => {
  try {
    isLoadingAreas.value = true;
    const response = await api.get("/listings/areas?has_listings=true");
    
    const areasData = response.data.data || response.data;
    
    // Place/project name on top, full parent location underneath (e.g. Abu Dhabi, UAE)
    const mappedAreas = areasData.map(area => {
      const placeName = area.name || area.title || `Area ${area.id}`;
      const locationPath = area.area_parents_title || area.subtitle || area.parent_name || 'UAE';
      return {
        id: area.id,
        name: placeName,
        subtitle: locationPath,
        area_parents_title: locationPath,
      };
    });
    
    areas.value = mappedAreas;
    allAreas.value = mappedAreas;
    
    console.log("✅ Areas loaded:", areas.value.length);
    
  } catch (error) {
    console.error("❌ Error fetching areas:", error.response || error);
  } finally {
    isLoadingAreas.value = false;
  }
};

    const inferPropertyCategory = (name) => {
      const value = String(name || "").toLowerCase();
      const commercialKeywords = [ "shop", "retail", "warehouse", "labour", "hotel", "factory", "showroom", "commercial"];
      return commercialKeywords.some((kw) => value.includes(kw)) ? "commercial" : "residential";
    };

    // Fetch property types from API
    const fetchPropertyTypes = async () => {
      try {
        isLoadingPropertyTypes.value = true;
        const response = await api.get("/listings/property-types/?non_root_only=1&resdintial=true");
        
        const propertyTypesData = response.data.data || response.data;
        
        propertyTypes.value = propertyTypesData.map(type => {
          const name = type.name || type.type_name || type.title;
          return {
            id: type.id,
            name,
          };
        });
        
       
        
        console.log("✅ Property types loaded:", propertyTypes.value.length);
        
      } catch (error) {
        console.error("❌ Error fetching property types:", error.response || error);
      } finally {
        isLoadingPropertyTypes.value = false;
      }
    };
    const propertyTypesByTab = computed(() => {
      return {
        residential: propertyTypes.value.filter((item) => item.category !== "commercial"),
        commercial: propertyTypes.value.filter((item) => item.category === "commercial"),
      };
    });

   const visiblePropertyTypes = computed(() => {
      // نسخة من قائمة أنواع العقارات
      const types = [...propertyTypes.value];
      
      // إيجاد مواقع Residential Plot و Commercial Plots
      const residentialPlotIndex = types.findIndex(t => t.name === 'Residential Plot');
      const commercialPlotsIndex = types.findIndex(t => t.name === 'Commercial Plots');
      
      // إذا كان الـ Commercial Plots موجود ومتفرق عن Residential Plot
      if (residentialPlotIndex !== -1 && commercialPlotsIndex !== -1) {
        // إذا كان Commercial Plots بعيد عن Residential Plot
        if (Math.abs(residentialPlotIndex - commercialPlotsIndex) > 1) {
          // إزالة Commercial Plots من مكانه الحالي
          const commercialPlots = types.splice(commercialPlotsIndex, 1)[0];
          
          // إعادة إدراجه بعد Residential Plot مباشرة
          const newPosition = residentialPlotIndex + 1;
          types.splice(newPosition, 0, commercialPlots);
        }
      }
      
      return types;
    });

    const mobileTypeExpanded = ref(false);
    const MOBILE_TYPE_PREVIEW = 6;
    const mobileVisiblePropertyTypes = computed(() => {
      const all = visiblePropertyTypes.value;
      if (mobileTypeExpanded.value) return all;
      const preview = all.slice(0, MOBILE_TYPE_PREVIEW);
      const previewIds = new Set(preview.map((type) => Number(type.id)));
      const selectedHidden = selectedPropertyTypes.value.filter((type) => !previewIds.has(Number(type.id)));
      return [...preview, ...selectedHidden];
    });
    const hiddenPropertyTypeCount = computed(() => (
      Math.max(0, visiblePropertyTypes.value.length - MOBILE_TYPE_PREVIEW)
    ));

    const featureSearchQuery = ref('');
    const featureCategory = ref('all');
    const featuresExpanded = ref(false);
    const featureCategories = [
      { id: 'all', label: 'All' },
      { id: 'view', label: 'Views' },
      { id: 'rooms', label: 'Rooms' },
      { id: 'layout', label: 'Layout' },
      { id: 'floor', label: 'Floor' },
      { id: 'spaces', label: 'Spaces' },
      { id: 'kitchen', label: 'Kitchen' },
      { id: 'furnishing', label: 'Furnishing' },
      { id: 'extras', label: 'Extras' },
      { id: 'amenities', label: 'Amenities' },
    ];
    const FEATURE_PREVIEW = 8;
    const filteredMobileFeatures = computed(() => {
      const query = featureSearchQuery.value.trim().toLowerCase();
      return listingFeatureOptions.filter((feature) => {
        const inCategory = featureCategory.value === 'all' || feature.category === featureCategory.value;
        const matchesQuery = !query || feature.label.toLowerCase().includes(query);
        return inCategory && matchesQuery;
      });
    });
    const mobileFeaturePills = computed(() => {
      const list = filteredMobileFeatures.value;
      const browsingAll = featureCategory.value === 'all' && !featureSearchQuery.value.trim();
      if (!browsingAll || featuresExpanded.value) return list;
      const preview = list.slice(0, FEATURE_PREVIEW);
      const previewKeys = new Set(preview.map((feature) => feature.key));
      const selectedHidden = list.filter((feature) => selectedFeatures.value[feature.key] && !previewKeys.has(feature.key));
      return [...preview, ...selectedHidden];
    });
    const hiddenFeatureCount = computed(() => {
      const browsingAll = featureCategory.value === 'all' && !featureSearchQuery.value.trim();
      if (!browsingAll || featuresExpanded.value) return 0;
      return Math.max(0, filteredMobileFeatures.value.length - FEATURE_PREVIEW);
    });
    const selectedFeatureCount = computed(() => (
      Object.values(selectedFeatures.value).filter(Boolean).length
    ));

    const isPropertyTypeSelected = (type) => {
      return selectedPropertyTypes.value.some((item) => Number(item.id) === Number(type.id));
    };

    const togglePropertyTypeOption = (type) => {
      const idx = selectedPropertyTypes.value.findIndex((item) => Number(item.id) === Number(type.id));
      if (idx >= 0) {
        selectedPropertyTypes.value.splice(idx, 1);
      } else {
        selectedPropertyTypes.value.push(type);
      }
      selectedPropertyType.value = selectedPropertyTypes.value[0] || null;
    };

    

  // Helper function to format a list of numbers/ranges, preserving special values like 'Studio' and '8+'
const formatRanges = (items) => {
  if (items.length === 0) return null;
  
  // Helper to get numeric value for sorting only
  const getNumericValue = (val) => {
    if (val === 'Studio') return 0;
    if (val === '8+') return 8.5;
    return parseFloat(val);
  };

  // Helper to check if an item is a "range-able" number (consecutive integer)
  const isRangeableNumber = (val) => {
    if (val === 'Studio' || val === '8+') return false;
    const num = parseFloat(val);
    return !isNaN(num) && Number.isInteger(num);
  };

  const sorted = [...items].sort((a, b) => getNumericValue(a) - getNumericValue(b));
  const ranges = [];
  let i = 0;

  while (i < sorted.length) {
    const current = sorted[i];
    
    // Handle special non-numeric items like 'Studio' or '8+'
    if (!isRangeableNumber(current)) {
      ranges.push(current);  // Keep 'Studio' and '8+' as they are
      i++;
      continue;
    }
    
    // Handle numeric ranges (1, 2, 3, 4, etc.)
    let start = current;
    let end = current;
    let j = i + 1;
    
    while (j < sorted.length && isRangeableNumber(sorted[j])) {
      const currentNum = parseFloat(sorted[j]);
      const prevNum = parseFloat(end);
      if (currentNum === prevNum + 1) {
        end = sorted[j];
        j++;
      } else {
        break;
      }
    }
    
    // Push the range
    if (start === end) {
      ranges.push(start);
    } else {
      ranges.push(`${start}-${end}`);
    }
    i = j;
  }
  
  return ranges.join(', ');
};

// 1. REPLACE the existing 'bedsBathsButtonLabel' computed property
const bedsBathsButtonLabel = computed(() => {
  const beds = selectedBeds.value;
  const baths = selectedBaths.value;

  const bedsText = formatRanges(beds);
  const bathsText = formatRanges(baths);
  
  const hasBeds = bedsText !== null;
  const hasBaths = bathsText !== null;

  if (!hasBeds && !hasBaths) return "Beds & Baths";
  if (hasBeds && hasBaths) return `${bedsText} beds & ${bathsText} baths`;
  if (hasBeds) return `${bedsText} beds`;
  return `${bathsText} baths`;
});

// 2. REPLACE the existing 'mobileBedsBathsLabel' computed property
const mobileBedsBathsLabel = computed(() => {
  const beds = selectedBeds.value;
  const baths = selectedBaths.value;

  const bedsText = formatRanges(beds);
  const bathsText = formatRanges(baths);
  
  const hasBeds = bedsText !== null;
  const hasBaths = bathsText !== null;

  if (!hasBeds && !hasBaths) return "Any";
  if (hasBeds && hasBaths) return `${bedsText} beds, ${bathsText} baths`;
  if (hasBeds) return `${bedsText} beds`;
  return `${bathsText} baths`;
});



// 3. REPLACE the existing 'propertyTypeButtonLabel' computed property
const propertyTypeButtonLabel = computed(() => {
  const types = selectedPropertyTypes.value;
  if (!types.length) return "Property Type";
  if (types.length === 1) return types[0].name;
  
  // Show first 2-3 characters of each selected type
  const abbreviations = types.map(type => {
    // Split by space and take first word, then first 3 chars
    const firstWord = type.name.split(' ')[0];
    return firstWord.substring(0, 3);
  });
  
  // Join with commas and limit to a reasonable length to avoid overflow
  let label = abbreviations.join(', ');
  if (label.length > 30) {
    label = label.substring(0, 27) + '...';
  }
  return label;
});

    const quickSortLabel = computed(() => {
      const row = quickSortSelectOptions.find((item) => item.value === selectedSort.value);
      return row?.label || "Most Recent";
    });
    const mobileSaleRentLabel = computed(() => {
      if (!selectedSaleRent.value || selectedSaleRent.value === "All") return "Any";
      return selectedSaleRent.value;
    });
    const mobilePropertyTypeLabel = computed(() => {
      const count = selectedPropertyTypes.value.length;
      if (!count) return "Any";
      return count === 1 ? selectedPropertyTypes.value[0]?.name || "1 selected" : `${count} selected`;
    });

    const mobilePriceLabel = computed(() => {
      if ((priceFrom.value || 0) <= 0 && (priceTo.value || 10000000) >= 10000000) return "Any";
      return `${formatThousandsDisplay(priceFrom.value) || 0} - ${formatThousandsDisplay(priceTo.value) || "Any"}`;
    });

    const mobilePriceMax = computed(() => (
      selectedSaleRent.value === 'Rent' ? 500000 : 10000000
    ));

    const formatMobilePriceShort = (amount) => {
      const parsed = Number(amount);
      if (!Number.isFinite(parsed) || parsed <= 0) return '0';
      if (parsed >= 1000000) {
        const millions = parsed / 1000000;
        return Number.isInteger(millions) ? `${millions}M` : `${millions.toFixed(1)}M`;
      }
      if (parsed >= 1000) return `${Math.round(parsed / 1000)}K`;
      return formatThousandsDisplay(parsed);
    };

    const mobilePriceChipLabel = computed(() => {
      const max = mobilePriceMax.value;
      const from = priceFrom.value || 0;
      const to = priceTo.value ?? max;
      const isAny = from <= 0 && (to >= max || to >= 10000000);
      if (isAny) return 'Price';
      const displayTo = to > max ? max : to;
      if (from > 0 && displayTo < max) {
        return `${formatMobilePriceShort(from)} – ${formatMobilePriceShort(displayTo)}`;
      }
      if (from > 0) return `${formatMobilePriceShort(from)}+`;
      if (displayTo < max) return `Up to ${formatMobilePriceShort(displayTo)}`;
      return 'Price';
    });

    const mobilePriceProgressStyle = computed(() => {
      const max = mobilePriceMax.value || 1;
      const from = Math.min(priceFrom.value || 0, max);
      const to = Math.min(priceTo.value ?? max, max);
      const fromPct = (from / max) * 100;
      const toPct = (to / max) * 100;
      return {
        left: `${Math.min(100, Math.max(0, fromPct))}%`,
        right: `${Math.min(100, Math.max(0, 100 - toPct))}%`,
      };
    });

    const onMobilePriceSliderFrom = (event) => {
      priceFrom.value = parseInt(event.target.value, 10) || 0;
      updatePriceFrom();
    };

    const onMobilePriceSliderTo = (event) => {
      priceTo.value = parseInt(event.target.value, 10) || 0;
      updatePriceTo();
    };
    const mobileSizeLabel = computed(() => {
      if ((sizeFrom.value || 0) <= 0 && (sizeTo.value || 10000) >= 10000) return "Any";
      return `${formatThousandsDisplay(sizeFrom.value) || 0} - ${formatThousandsDisplay(sizeTo.value) || "Any"}`;
    });
    const mobileAgentLabel = computed(() => selectedAgent.value?.name || "Any");
    const mobileSortLabel = computed(() => {
      const row = sortOptions.find((item) => item.value === (selectedSort.value || 'created_at_desc'));
      return row?.label || 'Popular';
    });

    const saleRentButtonLabel = computed(() => {
      if (selectedSaleRent.value === "Sale") return "Sale";
      if (selectedSaleRent.value === "Rent") return "Rent";
      return "Purpose";
    });

    const toggleSaleRentDropdown = () => {
      showSaleRentDropdown.value = !showSaleRentDropdown.value;
      if (showSaleRentDropdown.value) {
        showSortDropdown.value = false;
        showPropertyTypeDropdown.value = false;
        showBedsDropdown.value = false;
        showPriceDropdown.value = false;
        showMoreFilters.value = false;
      }
    };

    const selectSaleRentOption = (value) => {
      selectedSaleRent.value = value;
    };

    const resetSaleRentSelection = () => {
      selectedSaleRent.value = "All";
      handleFilterChange();
    };

    const applySaleRentSelection = () => {
      showSaleRentDropdown.value = false;
      handleFilterChange();
    };

    const toggleSortDropdown = () => {
      showSortDropdown.value = !showSortDropdown.value;
      if (showSortDropdown.value) {
        sortDraft.value = selectedSort.value || "created_at_desc";
        showSaleRentDropdown.value = false;
        showPropertyTypeDropdown.value = false;
        showBedsDropdown.value = false;
        showPriceDropdown.value = false;
        showMoreFilters.value = false;
      }
    };

    const selectSortOption = (value) => {
      sortDraft.value = value;
    };

    const resetSortSelection = () => {
      sortDraft.value = "created_at_desc";
    };

    const applySortSelection = () => {
      selectedSort.value = sortDraft.value || "created_at_desc";
      showSortDropdown.value = false;
      handleFilterChange();
    };
    const openMobileSortSheet = () => {
      mobileSortDraft.value = selectedSort.value || "created_at_desc";
      showMobileSortSheet.value = true;
      showMobileFilterSheet.value = false;
    };
    const resetMobileSort = () => {
      mobileSortDraft.value = "created_at_desc";
    };
    const applyMobileSort = () => {
      selectedSort.value = mobileSortDraft.value || "created_at_desc";
      showMobileSortSheet.value = false;
      handleFilterChange();
    };

    const openMobileSearchOverlay = async () => {
      reopenFilterSheetAfterSearch = false;
      mobileSearchQuery.value = '';
      showMobileSearchOverlay.value = true;
      showMobileFilterSheet.value = false;
      mobileChipSheet.value = null;
      await nextTick();
      mobileSearchInputRef.value?.focus();
    };

    // Opened from the Filters sheet → go back to the sheet when the location picker closes.
    let reopenFilterSheetAfterSearch = false;

    const openMobileSearchFromFilters = async () => {
      await openMobileSearchOverlay();
      reopenFilterSheetAfterSearch = true;
    };

    const closeMobileSearchOverlay = () => {
      showMobileSearchOverlay.value = false;
      mobileSearchQuery.value = '';
      if (reopenFilterSheetAfterSearch) {
        reopenFilterSheetAfterSearch = false;
        showMobileFilterSheet.value = true;
      }
    };

    const selectMobileArea = (area) => {
      const selectedAreas = Array.isArray(selectedArea.value) ? [...selectedArea.value] : [];
      const exists = selectedAreas.some((item) => Number(item?.id) === Number(area?.id));
      if (!exists) selectedAreas.push(area);
      selectedArea.value = selectedAreas;
      handleFilterChange(true);
      closeMobileSearchOverlay();
    };

    const removeMobileArea = (area) => {
      const selectedAreas = Array.isArray(selectedArea.value) ? selectedArea.value : [];
      selectedArea.value = selectedAreas.filter((item) => Number(item?.id) !== Number(area?.id));
      handleFilterChange(true);
    };

    const highlightMobileQuery = (text) => {
      const q = mobileSearchQuery.value.trim();
      if (!q || !text) return text;
      const idx = text.toLowerCase().indexOf(q.toLowerCase());
      if (idx < 0) return text;
      const before = text.slice(0, idx);
      const match = text.slice(idx, idx + q.length);
      const after = text.slice(idx + q.length);
      return `${before}<mark>${match}</mark>${after}`;
    };

    const openMobileChipSheet = (type) => {
      mobileChipSheet.value = type;
      showMobileFilterSheet.value = false;
      showMobileSortSheet.value = false;
    };

    const closeMobileChipSheet = () => {
      mobileChipSheet.value = null;
    };

    const resetMobileChipSheet = () => {
      if (mobileChipSheet.value === 'city') {
        emitCityChange('all');
        return;
      }
      if (mobileChipSheet.value === 'purpose') selectedSaleRent.value = 'All';
      if (mobileChipSheet.value === 'type') {
        selectedPropertyTypes.value = [];
        selectedPropertyType.value = null;
      }
      if (mobileChipSheet.value === 'beds') {
        selectedBeds.value = [];
        selectedBaths.value = [];
      }
      if (mobileChipSheet.value === 'price') {
        priceFrom.value = 0;
        priceTo.value = 10000000;
      }
    };

    const applyMobileChipSheet = () => {
      if (mobileChipSheet.value === 'city') {
        closeMobileChipSheet();
        return;
      }
      if (mobileChipSheet.value === 'price') handlePriceChange();
      else handleFilterChange(mobileChipSheet.value === 'purpose');
      closeMobileChipSheet();
    };

    const togglePropertyTypeDropdown = () => {
      showPropertyTypeDropdown.value = !showPropertyTypeDropdown.value;
      if (showPropertyTypeDropdown.value) {
        showSaleRentDropdown.value = false;
        showSortDropdown.value = false;
        showBedsDropdown.value = false;
        showPriceDropdown.value = false;
        showMoreFilters.value = false;
      }
    };

    const applyPropertyTypeSelection = () => {
      showPropertyTypeDropdown.value = false;
      handleFilterChange();
    };

    const resetPropertyTypeSelection = () => {
      selectedPropertyTypes.value = [];
      selectedPropertyType.value = null;
      handleFilterChange();
    };

    const selectBedsOption = (bed) => {
      const idx = selectedBeds.value.indexOf(bed);
      if (idx >= 0) {
        selectedBeds.value.splice(idx, 1);
      } else {
        selectedBeds.value.push(bed);
      }
    };

    const selectBathOption = (bath) => {
      const idx = selectedBaths.value.indexOf(bath);
      if (idx >= 0) {
        selectedBaths.value.splice(idx, 1);
      } else {
        selectedBaths.value.push(bath);
      }
    };

    const applyBedsBaths = () => {
      showBedsDropdown.value = false;
      handleFilterChange();
    };

    const resetBedsBaths = () => {
      selectedBeds.value = [];
      selectedBaths.value = [];
      handleFilterChange();
    };
const getUserFromStorage = () => {
    try {
        const userData = localStorage.getItem('user')
        return userData ? JSON.parse(userData) : null
    } catch (error) {
        console.error('Error getting user from storage:', error)
        return null
    }
}

const user = ref(getUserFromStorage())

// Check if user is admin or super_admin (same pattern as header/index.vue)
const isTeamLeadManager = computed(() => {
    if (!user.value) return false
    
    const isAdminUser = user.value.roles?.includes('manager') || 
                       user.value.roles?.includes('team_lead')
    
    return isAdminUser
})
const featuresButtonLabel = computed(() => {
  const selectedCount = Object.values(selectedFeatures.value).filter(Boolean).length;
  if (selectedCount === 0) return 'Features';
  if (selectedCount === 1) {
    const activeKey = Object.keys(selectedFeatures.value).find(key => selectedFeatures.value[key] === true);
    const feature = listingFeatureOptions.find(f => f.key === activeKey);
    return feature ? feature.label : '1 Feature';
  }
  return `${selectedCount} Features`;
});


    const fetchAgents = async () => {
      try {
        isLoadingAgents.value = true;
        
          let response; 
        if (isTeamLeadManager && isMyListingPage.value) {
          response = await api.get("/listings/agents/?listings=true");
        } else {
          response = await api.get("/listings/agents");
        }
        const agentsData = response.data.data || response.data;
        agents.value = agentsData.map(agent => ({
          id: agent.id,
          name: agent.name || `${agent.first_name || ''} ${agent.last_name || ''}`.trim() || `Agent ${agent.id}`,
        }));
      } catch (error) {
        console.error("Error fetching agents:", error.response || error);
      } finally {
        isLoadingAgents.value = false;
      }
    };

    // Computed properties
    const priceProgressStyle = computed(() => {
      const min = 0;
      const max = 10000000;
      const from = ((priceFrom.value - min) / (max - min)) * 100;
      const to = ((priceTo.value - min) / (max - min)) * 100;
      return {
        left: `${from}%`,
        right: `${100 - to}%`
      };
    });

    const sizeProgressStyle = computed(() => {
      const min = 0;
      const max = 10000;
      const from = ((sizeFrom.value - min) / (max - min)) * 100;
      const to = ((sizeTo.value - min) / (max - min)) * 100;
      return {
        left: `${from}%`,
        right: `${100 - to}%`
      };
    });

    const hasActiveFilters = computed(() => {
      const hasSelectedAreas = Array.isArray(selectedArea.value)
        ? selectedArea.value.length > 0
        : !!selectedArea.value;
          const hasSelectedFeatures = Object.values(selectedFeatures.value).some(value => value === true);

      return selectedSaleRent.value !== "All" || 
             selectedStatus.value !== "All" || 
             hasSelectedAreas || 
             selectedPropertyTypes.value.length > 0 || 
             selectedBeds.value.length > 0 ||
             selectedBaths.value.length > 0 || 
             priceFrom.value > 0 || 
             priceTo.value < 10000000 || 
             sizeFrom.value > 0 || 
             sizeTo.value < 10000 || searchReferenceNumber.value.trim() !== ""
             ||
             selectedCompletionStatus.value !== null  ||
             hasSelectedFeatures;  
    });
    const mobileActiveFilterCount = computed(() => {
      let n = 0;
      if (selectedSaleRent.value && selectedSaleRent.value !== "All") n++;
      if (selectedPropertyTypes.value.length) n++;
      if (selectedBeds.value.length) n++;
      if (selectedBaths.value.length) n++;
      if (priceFrom.value > 0 || priceTo.value < 10000000) n++;
      if (sizeFrom.value > 0 || sizeTo.value < 10000) n++;
      if (selectedCompletionStatus.value !== null) n++;
      if (selectedOccupancyStatus.value) n++;
      if (selectedAgent.value) n++;
      if (searchReferenceNumber.value.trim() !== "") n++;
      const selectedAreas = Array.isArray(selectedArea.value) ? selectedArea.value : [];
      if (selectedAreas.length) n++;
      return n;
    });

    const mobilePurposeLabel = computed(() => {
      if (selectedSaleRent.value === 'Rent') return 'Rent';
      if (selectedSaleRent.value === 'Sale') return 'Buy';
      return 'Purpose';
    });

    const mobilePropertyTypeChipLabel = computed(() => {
      if (!selectedPropertyTypes.value.length) return 'Property Type';
      if (selectedPropertyTypes.value.length === 1) return selectedPropertyTypes.value[0].name;
      return `Type (${selectedPropertyTypes.value.length})`;
    });

    const formatSelectedList = (items) => {
      if (!items.length) return null;
      const getNumericValue = (val) => {
        if (val === 'Studio') return 0;
        if (String(val).endsWith('+')) return parseFloat(val) + 0.5;
        return parseFloat(val);
      };
      return [...items]
        .sort((a, b) => getNumericValue(a) - getNumericValue(b))
        .join(', ');
    };

    const mobileBedsChipLabel = computed(() => {
      const parts = [];
      const bedsText = formatSelectedList(selectedBeds.value);
      const bathsText = formatSelectedList(selectedBaths.value);
      if (bedsText) {
        parts.push(`${bedsText} bed${selectedBeds.value.length > 1 ? 's' : ''}`);
      }
      if (bathsText) {
        parts.push(`${bathsText} bath${selectedBaths.value.length > 1 ? 's' : ''}`);
      }
      return parts.length ? parts.join(' · ') : 'Beds';
    });

    const hasActivePriceFilter = computed(() => priceFrom.value > 0 || priceTo.value < 10000000);

    const mobileSearchDisplay = computed(() => {
      const selectedAreas = Array.isArray(selectedArea.value) ? selectedArea.value : [];
      if (!selectedAreas.length) return '';
      if (selectedAreas.length === 1) return locationFirstLine(selectedAreas[0]);
      return `${locationFirstLine(selectedAreas[0])} +${selectedAreas.length - 1}`;
    });

    const filteredMobileAreas = computed(() => {
      const q = mobileSearchQuery.value.trim().toLowerCase();
      const list = areas.value || [];
      if (!q) return list.slice(0, 40);
      return list.filter((area) => {
        const name = String(area.name || '').toLowerCase();
        const sub = String(area.subtitle || '').toLowerCase();
        return name.includes(q) || sub.includes(q);
      }).slice(0, 40);
    });

    const mobileChipSheetTitle = computed(() => {
      const titles = { city: 'Location', purpose: 'Purpose', type: 'Property Type', beds: 'Beds & Baths', price: 'Price Range' };
      return titles[mobileChipSheet.value] || 'Filters';
    });

    const dynamicHeadline = computed(() => {
      const hasMode = selectedSaleRent.value && selectedSaleRent.value !== 'All';
      const selectedAreas = Array.isArray(selectedArea.value) ? selectedArea.value : (selectedArea.value ? [selectedArea.value] : []);
      const hasLocation = selectedAreas.length > 0;
      const locationLabel = hasLocation
        ? (selectedAreas.length === 1
            ? locationFirstLine(selectedAreas[0])
            : `${locationFirstLine(selectedAreas[0])} +${selectedAreas.length - 1}`)
        : 'UAE';
      if (!hasMode && !hasLocation) return 'Properties in UAE';
      if (hasMode) return `Properties for ${selectedSaleRent.value.toLowerCase()} in ${locationLabel}`;
      return `Properties in ${locationLabel}`;
    });

    const formattedResultCount = computed(() => {
      const count = props.resultCount ?? 116323;
      return Number(count || 0).toLocaleString();
    });

    // Convert filters to API format
    const convertFiltersToAPI = (filters) => {
      const apiFilters = {};
      if (filters.completionStatus && filters.completionStatus.value) {
        apiFilters.completion_status = filters.completionStatus.value;
      }
      if (filters.occupancyStatus && filters.occupancyStatus.value) {
        apiFilters.occupancy_status = filters.occupancyStatus.value;
      }
      // Sale/Rent Filter
      if (filters.saleRent && filters.saleRent !== 'All') {
        apiFilters.listing_status = filters.saleRent.toLowerCase();
      }

      // Status Filter
      if (filters.status && filters.status !== 'All') {
        apiFilters.completion_status = filters.status;
      }

      // Area Filter
      if (Array.isArray(filters.area) && filters.area.length) {
        apiFilters.area_ids = filters.area.map(a => a?.id).filter(Boolean);
      } else if (filters.area && filters.area.id) {
        apiFilters.area_id = filters.area.id;
      }
     if (filters.project) {
        apiFilters.project_id = filters.project.id;
      }
      // Property Type Filter
      if (Array.isArray(filters.propertyTypes) && filters.propertyTypes.length) {
        apiFilters.property_type_ids = filters.propertyTypes.map((item) => item?.id).filter(Boolean);
        apiFilters.property_type_id = apiFilters.property_type_ids[0];
      } else if (filters.propertyType) {
        apiFilters.property_type_id = filters.propertyType.id;
      }
      if (filters.agent) {
        apiFilters.agent_id = filters.agent.id;
      }

      // Bedrooms Filter
      const bedList = Array.isArray(filters.bedsList) ? filters.bedsList : (filters.beds ? [filters.beds] : []);
      if (bedList.length) {
        const firstBed = bedList[0];
        if (firstBed === 'Studio') {
          apiFilters.number_of_bedrooms = 'Studio';
        } else {
          apiFilters.number_of_bedrooms = parseInt(firstBed);
        }
        apiFilters.number_of_bedrooms_in = bedList;
      }
      const bathList = Array.isArray(filters.bathsList) ? filters.bathsList : (filters.baths ? [filters.baths] : []);
      if (bathList.length) {
        apiFilters.number_of_bathrooms = parseInt(bathList[0]);
        apiFilters.number_of_bathrooms_in = bathList;
      }

      // Price Range Filter
      if (filters.priceFrom > 0 || filters.priceTo < 10000000) {
        apiFilters.min_price = filters.priceFrom;
        apiFilters.max_price = filters.priceTo;
      }

      // Size Range Filter
      if (filters.sizeFrom > 0 || filters.sizeTo < 10000) {
        apiFilters.min_size = filters.sizeFrom;
        apiFilters.max_size = filters.sizeTo;
      }
      if (filters.referenceNumber && filters.referenceNumber.trim() !== "") {
        apiFilters.reference_number = filters.referenceNumber.trim();
      }
        if (filters.selectedFeatures && Object.keys(filters.selectedFeatures).length > 0) {
            const activeFeatures = Object.keys(filters.selectedFeatures).filter(key => filters.selectedFeatures[key] === true);
            if (activeFeatures.length > 0) {
              apiFilters.additional_features = activeFeatures;
            }
          }
      // Sort
     if (filters.sort) {
          apiFilters.sort = filters.sort; 
        }

      return apiFilters;
    };

    const buildCurrentFilters = () => ({
      saleRent: selectedSaleRent.value,
      completionStatus: selectedCompletionStatus.value,
      occupancyStatus: selectedOccupancyStatus.value,
      status: selectedStatus.value,
      area: Array.isArray(selectedArea.value) ? selectedArea.value : (selectedArea.value ? [selectedArea.value] : []),
      project: selectedProject.value,
      propertyType: selectedPropertyTypes.value[0] || null,
      propertyTypes: selectedPropertyTypes.value,
      agent: selectedAgent.value,
      beds: selectedBeds.value[0] || "",
      bedsList: selectedBeds.value,
      priceFrom: priceFrom.value,
      priceTo: priceTo.value,
      sizeFrom: sizeFrom.value,
      sizeTo: sizeTo.value,
      sort: selectedSort.value,
      referenceNumber: searchReferenceNumber.value,
      baths: selectedBaths.value[0] || "",
      bathsList: selectedBaths.value,
      selectedFeatures: selectedFeatures.value,
    });

    const emitCurrentFilters = () => {
      const filters = buildCurrentFilters();
      console.log("🔍 Auto-search with filters:", filters);
      emit('filters-changed', filters);
    };

    const performSearch = (immediate = false) => {
      if (searchTimer.value) {
        clearTimeout(searchTimer.value);
        searchTimer.value = null;
      }

      if (immediate) {
        emitCurrentFilters();
        return;
      }

      searchTimer.value = setTimeout(() => {
        emitCurrentFilters();
      }, 500);
    };

    const handleFilterChange = (immediate = false) => {
      performSearch(immediate);
    };

    const emitStatusChange = (status) => {
      emit('status-changed', status);
    };

    const cityTabs = [
      { value: 'all', label: 'All Cities', icon: 'ri-map-2-line' },
      { value: 'abu_dhabi', label: 'Abu Dhabi', icon: 'ri-map-pin-line' },
      { value: 'dubai', label: 'Dubai', icon: 'ri-map-pin-line' },
    ];
    const emitCityChange = (city) => {
      emit('city-changed', city);
    };

    // Mobile: the city tabs live in one "location" chip that opens a small sheet.
    const activeCityLabel = computed(() => {
      if (!props.activeCity || props.activeCity === 'all') return 'All UAE';
      return cityTabs.find((tab) => tab.value === props.activeCity)?.label || 'All UAE';
    });
    const selectMobileCity = (city) => {
      emitCityChange(city);
      closeMobileChipSheet();
    };

    const mobileStatusChips = computed(() => [
      { value: 'all', label: 'All' },
      { value: 'active', label: 'Active' },
      { value: 'inactive', label: 'Inactive' },
      { value: 'sold', label: 'Sold' },
      { value: 'rented', label: 'Rented' },
      { value: 'draft', label: 'Draft' },
      ...(props.showRejectedTab ? [{ value: 'rejected', label: 'Rejected' }] : []),
    ]);

    // "Properties in UAE" -> "properties in UAE", shown after the count.
    const resultsHeadlineTail = computed(() => {
      const text = dynamicHeadline.value || 'Properties in UAE';
      return text.charAt(0).toLowerCase() + text.slice(1);
    });

    const { compareMode, cancelCompare } = usePropertyCompareSelection();
    const compareAvailable = canUsePropertyCompare();
    const toggleMobileCompare = () => {
      if (compareMode.value) cancelCompare();
      else startPropertyCompare();
    };

    const setQuickSort = (sortValue) => {
      selectedSort.value = sortValue;
      handleFilterChange();
    };
    const toggleMobileQuickSale = () => {
      selectedSaleRent.value = selectedSaleRent.value === 'Sale' ? 'All' : 'Sale';
      handleFilterChange();
    };
    const toggleMobileQuickReady = () => {
      selectedCompletionStatus.value =
        selectedCompletionStatus.value?.value === 'Completed' ? null : completionStatusOptions[1];
      handleFilterChange();
    };
    const toggleMobileQuickHotDeal = () => {
      selectedSort.value = selectedSort.value === 'hot_deal' ? 'created_at_desc' : 'hot_deal';
      handleFilterChange();
    };
    const toggleHotDeal = () => {
      if (selectedSort.value === 'hot_deal') {
        selectedSort.value = 'created_at_desc';
      } else {
        selectedSort.value = 'hot_deal';
      }
      handleFilterChange();
    };

    /** When Hot Deal is selected, dropdown shows placeholder (no price/date value). */
    const quickSortForDropdown = computed(() => {
      const priceDateSorts = new Set(["created_at_desc", "price_asc", "price_desc"]);
      return priceDateSorts.has(selectedSort.value) ? selectedSort.value : null;
    });

    const handleSaleRentChange = (type) => {
      selectedSaleRent.value = type;
      performSearch();
    };

    const handleStatusChange = (status) => {
      selectedStatus.value = status;
      performSearch();
    };

    const handlePriceChange = () => {
      validatePriceFrom();
      validatePriceTo();
      performSearch();
    };

    const handlePriceSliderChange = () => {
      updatePriceFrom();
      updatePriceTo();
      performSearch();
    };

    const handleSizeChange = () => {
      validateSizeFrom();
      validateSizeTo();
      performSearch();
    };

    const handleSizeSliderChange = () => {
      updateSizeFrom();
      updateSizeTo();
      performSearch();
    };
    
    
    
    
    const toggleFeaturesDropdown = () => {
          showFeaturesDropdown.value = !showFeaturesDropdown.value;
          // إغلاق القوائم الأخرى عند الفتح (اختياري)
          if (showFeaturesDropdown.value) {
            showSaleRentDropdown.value = false;
            showPropertyTypeDropdown.value = false;
            showBedsDropdown.value = false;
            showPriceDropdown.value = false;
            showSortDropdown.value = false;
          }
        };
        
        const isFeatureSelected = (key) => {
          return !!selectedFeatures.value[key];
        };
        
        const toggleFeature = (key) => {
          selectedFeatures.value = {
            ...selectedFeatures.value,
            [key]: !selectedFeatures.value[key]
          };
        };
        
        const resetFeaturesSelection = () => {
          selectedFeatures.value = {};
          // لا نريد إرسال الفلتر مباشرة، ينتظر المستخدم الضغط على "Done"
        };
        
        const applyFeaturesSelection = () => {
          showFeaturesDropdown.value = false;
          handleFilterChange(); // استدعاء الدالة الموجودة بالفعل لتحديث البحث
        };

    const applyFilters = () => {
       if (!selectedSort.value) {
        selectedSort.value = "created_at_desc";
      }
      const filters = {
        saleRent: selectedSaleRent.value,
         completionStatus: selectedCompletionStatus.value,
        occupancyStatus: selectedOccupancyStatus.value,
        status: selectedStatus.value,
        area: selectedArea.value,
         project: selectedProject.value,
        propertyType: selectedPropertyTypes.value[0] || null,
        propertyTypes: selectedPropertyTypes.value,
        agent: selectedAgent.value,
        beds: selectedBeds.value[0] || "",
        bedsList: selectedBeds.value,
        baths: selectedBaths.value[0] || "",
        bathsList: selectedBaths.value,
        priceFrom: priceFrom.value,
        priceTo: priceTo.value,
        sizeFrom: sizeFrom.value,
        sizeTo: sizeTo.value,
        sort: selectedSort.value,
         referenceNumber: searchReferenceNumber.value ,
          selectedFeatures: selectedFeatures.value,

      };
      
      console.log("🔍 Manual search with filters:", filters);
      emit('filters-changed', filters);
    };
    const applyMobileFilters = () => {
      applyFilters();
      showMobileFilterSheet.value = false;
    };

    // When coming back with saved filters (e.g. via Back button), restore them
    // Restore form values from URL/parent when coming back (do not emit — parent already fetches)
    const resolveCompletionForSelect = (cs) => {
      if (cs == null || cs === '') return null;
      const val = typeof cs === 'object' && cs !== null && 'value' in cs ? cs.value : cs;
      const found = completionStatusOptions.find((o) => o.value === val);
      return found !== undefined ? found : (typeof cs === 'object' ? cs : null);
    };

    /** vue-select matches option objects by reference; after URL restore we only have { id }. Re-bind to loaded options so the label shows (Villa, etc.). */
    const syncPropertyTypeAndAgentFromLoadedOptions = () => {
      const filters = props.initialFilters;
      if (!filters) return;
      const sourceList = Array.isArray(filters.propertyTypes) && filters.propertyTypes.length
        ? filters.propertyTypes
        : (filters.propertyType ? [filters.propertyType] : []);
      if (sourceList.length && propertyTypes.value.length) {
        const picked = sourceList
          .map((f) => propertyTypes.value.find((p) => Number(p.id) === Number(f?.id)))
          .filter(Boolean);
        selectedPropertyTypes.value = picked;
        selectedPropertyType.value = picked[0] || null;
      }
      if (filters.agent?.id != null && agents.value.length) {
        const found = agents.value.find(
          (a) => Number(a.id) === Number(filters.agent.id)
        );
        if (found) selectedAgent.value = found;
      }
    };

    watch(
      () => props.initialFilters,
      (filters) => {
        if (!filters) return;
        selectedSaleRent.value = filters.saleRent ?? "All";
        selectedStatus.value = filters.status ?? "All";
      
          let areasWithNames = [];
        if (filters.area && filters.area.length > 0) {
          if (allAreas.value.length > 0) {
            // البحث عن المناطق في القائمة المحملة
            areasWithNames = filters.area.map(area => {
              const foundArea = allAreas.value.find(a => a.id === area.id);
              return foundArea || { id: area.id, name: `Area ${area.id}`, subtitle: '' };
            });
          } else {
            // إذا لم تكن المناطق محملة بعد، استخدم البيانات الموجودة أو انتظر التحميل
            areasWithNames = filters.area;
          }
        }
         if (filters.selectedFeatures) {
              selectedFeatures.value = { ...filters.selectedFeatures };
            } else {
              selectedFeatures.value = {};
            }
            selectedArea.value = areasWithNames;
        selectedProject.value = filters.project || null;
        selectedPropertyTypes.value = Array.isArray(filters.propertyTypes)
          ? filters.propertyTypes
          : (filters.propertyType ? [filters.propertyType] : []);
        selectedPropertyType.value = selectedPropertyTypes.value[0] || null;
        selectedAgent.value = filters.agent || null;
        selectedBeds.value = Array.isArray(filters.bedsList) ? filters.bedsList : (filters.beds ? [filters.beds] : []);
        selectedBaths.value = Array.isArray(filters.bathsList) ? filters.bathsList : (filters.baths ? [filters.baths] : []);
        selectedSort.value = filters.sort || "created_at_desc";
        priceFrom.value = filters.priceFrom ?? 0;
        priceTo.value = filters.priceTo ?? 10000000;
        sizeFrom.value = filters.sizeFrom ?? 0;
        sizeTo.value = filters.sizeTo ?? 10000;
        searchReferenceNumber.value = filters.referenceNumber || "";
        selectedCompletionStatus.value = resolveCompletionForSelect(filters.completionStatus);
        if (filters.occupancyStatus) {
          const val = typeof filters.occupancyStatus === 'object' && filters.occupancyStatus !== null && 'value' in filters.occupancyStatus
            ? filters.occupancyStatus.value
            : filters.occupancyStatus;
          selectedOccupancyStatus.value = occupancyStatusOptions.find((o) => o.value === val)
            || (val ? { label: val, value: val } : null);
        } else {
          selectedOccupancyStatus.value = null;
        }
        syncPropertyTypeAndAgentFromLoadedOptions();
      },
      { immediate: true, deep: false }
    );

    watch([propertyTypes, agents], () => {
      syncPropertyTypeAndAgentFromLoadedOptions();
    });

    watch(allAreas, (areas) => {
      if (!areas.length) return;
      const selected = Array.isArray(selectedArea.value) ? selectedArea.value : [];
      if (!selected.length) return;
      selectedArea.value = selected.map((area) => {
        const found = areas.find((item) => Number(item.id) === Number(area.id));
        return found || area;
      });
    });

    const resetFilters = () => {
      selectedSaleRent.value = "All";
      selectedStatus.value = "All";
        selectedCompletionStatus.value = null;
        selectedOccupancyStatus.value = null;
      selectedArea.value = [];
      selectedProject.value = null;
      selectedPropertyType.value = null;
      selectedPropertyTypes.value = [];
      selectedAgent.value = null;
      selectedBeds.value = [];
      selectedBaths.value = [];
      selectedSort.value = "created_at_desc";
      priceFrom.value = 0;
      priceTo.value = 10000000;
      sizeFrom.value = 0;
      sizeTo.value = 10000;
      searchReferenceNumber.value = "";
      selectedFeatures.value = {};
      // Cancel any pending debounced search and tell the parent this is a full
      // reset, so it can reload exactly like a fresh page visit (no params).
      if (searchTimer.value) {
        clearTimeout(searchTimer.value);
        searchTimer.value = null;
      }
      emit('filters-changed', buildCurrentFilters(), { reset: true });
    };

    const resetPriceRange = () => {
      priceFrom.value = 0;
      priceTo.value = 10000000;
      performSearch();
    };

    const resetSizeRange = () => {
      sizeFrom.value = 0;
      sizeTo.value = 10000;
      performSearch();
    };

    const togglePriceDropdown = () => {
      showPriceDropdown.value = !showPriceDropdown.value;
      if (showPriceDropdown.value) {
        showSaleRentDropdown.value = false;
        showMoreFilters.value = false;
        showSizeDropdown.value = false;
        showBedsDropdown.value = false;
        showPropertyTypeDropdown.value = false;
        showSortDropdown.value = false;
      }
    };

    const toggleBedsDropdown = () => {
      showBedsDropdown.value = !showBedsDropdown.value;
      if (showBedsDropdown.value) {
        showSaleRentDropdown.value = false;
        showPriceDropdown.value = false;
        showMoreFilters.value = false;
        showSizeDropdown.value = false;
        showPropertyTypeDropdown.value = false;
        showSortDropdown.value = false;
      }
    };

    const toggleSizeDropdown = () => {
      showSizeDropdown.value = !showSizeDropdown.value;
    };

    const closeAllDropdowns = () => {
      showPriceDropdown.value = false;
      showSizeDropdown.value = false;
      showMoreFilters.value = false;
      showBedsDropdown.value = false;
      showPropertyTypeDropdown.value = false;
      showSortDropdown.value = false;
      showSaleRentDropdown.value = false;
    };

    const toggleMoreFilters = () => {
      showMoreFilters.value = !showMoreFilters.value;
      if (showMoreFilters.value) {
        showSaleRentDropdown.value = false;
        showPriceDropdown.value = false;
        showSizeDropdown.value = false;
        showBedsDropdown.value = false;
        showPropertyTypeDropdown.value = false;
        showSortDropdown.value = false;
      }
    };

    const updatePriceFrom = () => {
      if (priceFrom.value > priceTo.value) priceTo.value = priceFrom.value;
    };

    const updatePriceTo = () => {
      if (priceTo.value < priceFrom.value) priceFrom.value = priceTo.value;
    };

    const updateSizeFrom = () => {
      if (sizeFrom.value > sizeTo.value) sizeTo.value = sizeFrom.value;
    };

    const updateSizeTo = () => {
      if (sizeTo.value < sizeFrom.value) sizeFrom.value = sizeTo.value;
    };

    const validatePriceFrom = () => {
      priceFrom.value = parseInt(priceFrom.value) || 0;
      if (priceFrom.value < 0) priceFrom.value = 0;
      if (priceFrom.value > 10000000) priceFrom.value = 10000000;
      updatePriceFrom();
    };

    const validatePriceTo = () => {
      priceTo.value = parseInt(priceTo.value) || 10000000;
      if (priceTo.value < 0) priceTo.value = 0;
      if (priceTo.value > 10000000) priceTo.value = 10000000;
      updatePriceTo();
    };

    const validateSizeFrom = () => {
      sizeFrom.value = parseInt(sizeFrom.value) || 0;
      if (sizeFrom.value < 0) sizeFrom.value = 0;
      if (sizeFrom.value > 10000) sizeFrom.value = 10000;
      updateSizeFrom();
    };

    const validateSizeTo = () => {
      sizeTo.value = parseInt(sizeTo.value) || 10000;
      if (sizeTo.value < 0) sizeTo.value = 0;
      if (sizeTo.value > 10000) sizeTo.value = 10000;
      updateSizeTo();
    };

    const formatNumber = (num) => {
      return num.toLocaleString();
    };

    const parseThousandsInput = (value) => {
      const digits = String(value ?? '').replace(/[^\d]/g, '');
      return digits ? parseInt(digits, 10) : 0;
    };

    const formatThousandsDisplay = (value) => {
      const parsed = Number(value);
      if (!Number.isFinite(parsed) || parsed <= 0) return '';
      return parsed.toLocaleString();
    };

    const onPriceFromInput = (event) => {
      priceFrom.value = parseThousandsInput(event.target.value);
      event.target.value = formatThousandsDisplay(priceFrom.value);
    };

    const onPriceToInput = (event) => {
      priceTo.value = parseThousandsInput(event.target.value);
      event.target.value = formatThousandsDisplay(priceTo.value);
    };

    const onSizeFromInput = (event) => {
      sizeFrom.value = parseThousandsInput(event.target.value);
      event.target.value = formatThousandsDisplay(sizeFrom.value);
    };

    const onSizeToInput = (event) => {
      sizeTo.value = parseThousandsInput(event.target.value);
      event.target.value = formatThousandsDisplay(sizeTo.value);
    };

    // Location: first line = place/project, second line = full location path
    const locationFirstLine = (option) => {
      if (!option || !option.name) return '';
      return option.name;
    };
    const locationSecondLine = (option) => {
      if (!option) return '';
      return option.subtitle || option.area_parents_title || 'UAE';
    };

    const isAreaSelected = (option) => {
      const selectedAreas = Array.isArray(selectedArea.value) ? selectedArea.value : [];
      return selectedAreas.some((item) => Number(item?.id) === Number(option?.id));
    };

    const isFirstSelectedArea = (option) => {
      const selectedAreas = Array.isArray(selectedArea.value) ? selectedArea.value : [];
      return selectedAreas.length > 0 && selectedAreas[0]?.id === option?.id;
    };

    const isSecondSelectedArea = (option) => {
      const selectedAreas = Array.isArray(selectedArea.value) ? selectedArea.value : [];
      return selectedAreas.length > 1 && selectedAreas[1]?.id === option?.id;
    };

    const remainingSelectedAreasCount = computed(() => {
      const selectedAreas = Array.isArray(selectedArea.value) ? selectedArea.value : [];
      return Math.max(selectedAreas.length - 1, 0);
    });

    onMounted(() => {
      resizeHandler = () => { isMobileViewport.value = window.innerWidth <= 768; };
      resizeHandler();
      window.addEventListener('resize', resizeHandler);
      // Defer filter dictionaries so the listings grid can paint first.
      const loadFilterOptions = () => {
        fetchAreas();
        fetchPropertyTypes();
        fetchAgents();
        fetchProjects();
      };
      if (typeof window.requestIdleCallback === 'function') {
        window.requestIdleCallback(loadFilterOptions, { timeout: 1800 });
      } else {
        window.setTimeout(loadFilterOptions, 350);
      }
      document.addEventListener('click', (e) => {
        const searchContainer = document.querySelector('.search-container');
        if (searchContainer && !searchContainer.contains(e.target)) {
          closeAllDropdowns();
        }
      });
    });

    watch(
      [showMobileFilterSheet, showMobileSortSheet, mobileChipSheet, showMobileSearchOverlay],
      () => {
        const sheetOpen = showMobileFilterSheet.value
          || showMobileSortSheet.value
          || !!mobileChipSheet.value
          || showMobileSearchOverlay.value;
        document.body.classList.toggle('mobile-listing-sheet-open', sheetOpen);
      },
      { immediate: true },
    );

    onUnmounted(() => {
      if (resizeHandler) window.removeEventListener('resize', resizeHandler);
      if (searchTimer.value) {
        clearTimeout(searchTimer.value);
      }
      document.body.classList.remove('mobile-listing-sheet-open');
    });

    return {
      // Data
      areas,
      projects,
      propertyTypes,
      agents,
      isLoadingAreas,
      isLoadingPropertyTypes,
      isLoadingAgents,
      isLoadingProjects, 
      selectedSaleRent,
      selectedStatus,
       selectedCompletionStatus,
       selectedOccupancyStatus,
      selectedArea,
      selectedProject, 
      selectedPropertyType,
      selectedPropertyTypes,
      selectedAgent,
      selectedBeds,
      selectedBaths,
      selectedSort,
      priceFrom,
      priceTo,
      sizeFrom,
      sizeTo,
      showPriceDropdown,
      showSizeDropdown,
      showMoreFilters,
      showBedsDropdown,
      showPropertyTypeDropdown,
      showSortDropdown,
      sortDraft,
      showSaleRentDropdown,
      showMobileSortSheet,
      mobileSortDraft,
      showMobileFilterSheet,
      showMobileSearchOverlay,
      mobileSearchQuery,
      mobileSearchInputRef,
      mobileChipSheet,
      isMobileViewport,
      showVoiceSearchModal,
      canUseVoiceSearch,
      voiceExistingFilters,
      openVoiceSearch,
      applyVoiceSearchResult,
      propertyTypeTab,
       listingFeatureOptions,     
     showFeaturesDropdown,      
      selectedFeatures, 
      
      // Static options
      saleRentOptions,
      typeOptions,
      statusOptions,
       completionStatusOptions,
       occupancyStatusOptions,
      bedsOptions,
      bathsOptions,
      sortOptions,
      quickSortSelectOptions,
      quickSortForDropdown,
      quickSortLabel,
      mobileSaleRentLabel,
      mobilePropertyTypeLabel,
      mobileBedsBathsLabel,
      mobilePriceLabel,
      mobileSizeLabel,
      mobileAgentLabel,
      mobileSortLabel,
      saleRentButtonLabel,
      isMyListingPage,
      isTeamLeadManager,
      visiblePropertyTypes,
      mobileTypeExpanded,
      mobileVisiblePropertyTypes,
      hiddenPropertyTypeCount,
      featureSearchQuery,
      featureCategory,
      featureCategories,
      featuresExpanded,
      filteredMobileFeatures,
      mobileFeaturePills,
      hiddenFeatureCount,
      selectedFeatureCount,
      propertyTypeButtonLabel,
      bedsBathsButtonLabel,
      // Computed
      priceProgressStyle,
      sizeProgressStyle,
      hasActiveFilters,
      mobileActiveFilterCount,
      mobilePurposeLabel,
      mobilePropertyTypeChipLabel,
      mobileBedsChipLabel,
      hasActivePriceFilter,
      mobilePriceChipLabel,
      mobilePriceMax,
      mobilePriceProgressStyle,
      formatMobilePriceShort,
      onMobilePriceSliderFrom,
      onMobilePriceSliderTo,
      mobileSearchDisplay,
      filteredMobileAreas,
      mobileChipSheetTitle,
      dynamicHeadline,
      formattedResultCount,
      featuresButtonLabel,
      // Methods
      applyFilters,
      applyMobileFilters,
      resetFilters,
      resetPriceRange,
      resetSizeRange,
      togglePriceDropdown,
      toggleBedsDropdown,
      togglePropertyTypeDropdown,
      toggleSortDropdown,
      selectSortOption,
      resetSortSelection,
      applySortSelection,
      openMobileSortSheet,
      resetMobileSort,
      applyMobileSort,
      openMobileSearchOverlay,
      openMobileSearchFromFilters,
      closeMobileSearchOverlay,
      selectMobileArea,
      removeMobileArea,
      highlightMobileQuery,
      openMobileChipSheet,
      closeMobileChipSheet,
      resetMobileChipSheet,
      applyMobileChipSheet,
      toggleSaleRentDropdown,
      toggleSizeDropdown,
      toggleMoreFilters,
      closeAllDropdowns,
      isPropertyTypeSelected,
      togglePropertyTypeOption,
      applyPropertyTypeSelection,
      resetPropertyTypeSelection,
      selectSaleRentOption,
      applySaleRentSelection,
      resetSaleRentSelection,
      selectBedsOption,
      selectBathOption,
      applyBedsBaths,
      resetBedsBaths,
      updatePriceFrom,
      updatePriceTo,
      updateSizeFrom,
      updateSizeTo,
      validatePriceFrom,
      validatePriceTo,
      validateSizeFrom,
      validateSizeTo,
      formatNumber,
      formatThousandsDisplay,
      Math,
      handleFilterChange,
      emitStatusChange,
      cityTabs,
      emitCityChange,
      activeCityLabel,
      selectMobileCity,
      mobileStatusChips,
      resultsHeadlineTail,
      compareAvailable,
      compareMode,
      toggleMobileCompare,
      setQuickSort,
      toggleHotDeal,
      toggleMobileQuickSale,
      toggleMobileQuickReady,
      toggleMobileQuickHotDeal,
      handleSaleRentChange,
      handleStatusChange,
      handlePriceChange,
      handlePriceSliderChange,
      handleSizeChange,
      handleSizeSliderChange,
      onPriceFromInput,
      onPriceToInput,
      onSizeFromInput,
      onSizeToInput,
      isAreaSelected,
      searchReferenceNumber,
      locationFirstLine,
      locationSecondLine,
      isFirstSelectedArea,
      isSecondSelectedArea,
      remainingSelectedAreasCount,
      toggleFeaturesDropdown,    
      isFeatureSelected,         
      toggleFeature,             
      resetFeaturesSelection,    
      applyFeaturesSelection,
    };
  }
};
</script>

<style scoped>
:deep(.vs__dropdown-toggle) {
    border: none !important;
    box-shadow: none !important;
    outline: none !important;
}

:deep(.vs__dropdown-toggle:focus) {
    border: none !important;
    box-shadow: none !important;
    outline: none !important;
}

:deep(.vs__dropdown-toggle:hover) {
    border: none !important;
}

.search-container {
  width: 100%;
  margin: 0;
}

.search-bar {
  width: 100%;
  padding: 12px 16px;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  border: 1px solid #eaeaea;
  margin: 0;
}

/* Main Search Row */
.main-search-row {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 10px;
  align-items: flex-end;
}

/* Single line: all filters in one row, full width */
.main-search-row-single {
  display: flex;
  flex-wrap: nowrap;
  gap: 10px;
  margin-bottom: 10px;
  width: 100%;
  align-items: flex-end;
}

.form-group-inline {
  flex: 1 1 0;
  min-width: 0;
  width: 100%;
}

.form-group-inline :deep(.custom-select),
.form-group-inline :deep(.vs__dropdown-toggle),
.form-group-inline .range-dropdown,
.form-group-inline .range-dropdown-btn {
  width: 100%;
}

/* Location: wider than other fields */
.form-group-inline.form-group-location {
  flex: 1.6 1 0;
  min-width: 0;
}

.form-group-inline.form-group-range {
  flex: 1 1 0;
  min-width: 0;
}

/* Same gap between label and input for all (match Price/Size range) */
.form-label-inline {
  margin-bottom: 2px;
  font-size: 0.7rem;
}

/* No space between title and input for Project Status, Property Type, Bedrooms */
.form-label-tight {
  margin-bottom: 0;
}

.form-label-location {
  margin-bottom: 2px;
}

/* Location: same height & padding as Price/Size range */
:deep(.location-select .vs__dropdown-toggle) {
  min-height: 30px !important;
  padding: 0px 8px !important;
  align-items: center !important;
  font-size: 0.65rem !important;
}

:deep(.location-select .vs__selected) {
  padding: 0 !important;
  margin: 0 !important;
  display: flex !important;
  align-items: center !important;
}

:deep(.location-select .vs__placeholder) {
  margin: 0 !important;
  position: static !important;
  width: 100%;
  text-align: center;
}

:deep(.location-select .vs__selected) {
  width: 100%;
  text-align: center;
}

:deep(.location-select .vs__selected .location-selected) {
  text-align: left;
}

/* Location selected value in 2 lines (when using selected-option slot) */
.location-selected {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
  line-height: 1.2;
}

.location-selected-name {
  font-weight: 600;
  font-size: 0.75rem;
  color: #0B0736;
}

.location-selected-subtitle {
  font-size: 0.7rem;
  color: #64748b;
}

.location-chip {
  display: inline-flex !important;
  align-items: center;
  gap: 6px;
  border: 1px solid #cfd7e6 !important;
  border-radius: 12px !important;
  background: #f8fafc !important;
  padding: 3px 8px !important;
  margin: 2px 6px 2px 0 !important;
  font-size: 12px !important;
  color: #334155 !important;
  line-height: 1.1;
  height: 28px;
  box-sizing: border-box;
}

.location-chip-close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: none;
  background: transparent;
  color: #64748b;
  padding: 0;
  width: 16px;
  height: 16px;
  cursor: pointer;
  font-size: 12px;
  line-height: 1;
}

/* Location dropdown options: 2 lines with icon (like image) */
.location-option {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 4px 0;
  min-height: 40px;
}

.location-option-icon {
  font-size: 1.1rem;
  color: #64748b;
  flex-shrink: 0;
  margin-top: 2px;
}

.location-option-text {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.location-option-name {
  font-weight: 600;
  font-size: 0.75rem;
  color: #0B0736;
  line-height: 1.2;
}

.location-option-subtitle {
  font-size: 0.65rem;
  color: #64748b;
  line-height: 1.2;
}

/* Location dropdown list: wider */
:deep(.location-select + .vs__dropdown-menu),
:deep(.location-select .vs__dropdown-menu) {
  min-width: 320px !important;
  width: 100% !important;
  max-width: 400px;
}

/* All top-row inputs: same height, padding, font as Price/Size range */
.unified-input-inline {
     min-height: 30px !important;
    padding: 0px !important;
    font-size: .65rem !important;
}

:deep(.unified-input-inline.vs--single .vs__dropdown-toggle),
:deep(.form-group-inline .custom-select.vs--single .vs__dropdown-toggle) {
  min-height: 30px !important;
  padding: 2px 8px !important;
  font-size: 0.65rem !important;
}

.main-search-row-single :deep(.vs__selected),
.main-search-row-single :deep(.vs__search),
.main-search-row-single :deep(.vs__placeholder) {
  font-size: 0.65rem !important;
}

.unified-btn-inline {
  min-height: 30px !important;
  padding: 2px 8px !important;
  font-size: 0.65rem !important;
}

.range-preview-inline {
  font-size: 0.6rem !important;
  line-height: 1.2;
  white-space: normal;
  word-break: break-word;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.form-group.compact {
  flex: 1;
  min-width: 150px;
}

/* Double Group for Price & Size */
.double-group {
  flex: 2;
  min-width: 300px;
}

.double-row {
  display: flex;
  gap: 12px;
  width: 100%;
}

.range-group {
  flex: 1;
  min-width: 140px;
}

.form-label {
  display: block;
  margin-left: 8px;
  font-weight: 600;
  color: #333;
  font-size: 0.8rem;
}

/* Clean Input Styles */
.unified-input {
  width: 100%;
  min-height: 44px;
  border-radius: 8px;
  border: 1px solid #ddd;
  padding: 8px 12px;
  background: #fff;
  font-size: 0.85rem;
  font-family: inherit;
  transition: all 0.2s ease;
  box-sizing: border-box;
}

.unified-input:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 2px rgba(11, 7, 54, 0.1);
  outline: none;
}

/* Clean Select Styles */
.unified-select {
  width: 100%;
}

.unified-select .vs__dropdown-toggle {
  min-height: 44px !important;
  border-radius: 8px !important;
  border: 1px solid #ddd !important;
  padding: 8px 12px !important;
  background: #fff !important;
  font-size: 0.85rem !important;
  box-sizing: border-box !important;
}

.unified-select .vs__dropdown-toggle:focus-within {
  border-color: var(--color-primary) !important;
  box-shadow: 0 0 0 2px rgba(11, 7, 54, 0.1) !important;
}

/* Clean Button Styles */
.unified-btn {
  width: 100%;
  min-height: 44px;
  border-radius: 8px;
  border: 1px solid #ddd;
  padding: 8px 12px;
  background: #fff;
  cursor: pointer;
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.85rem;
  color: #333;
  transition: all 0.2s ease;
  font-family: inherit;
  box-sizing: border-box;
}

.unified-btn:hover {
  border-color: var(--color-primary);
}

.range-preview {
  font-weight: 500;
  color: #0B0736;
  font-size: 0.8rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.dropdown-icon {
  font-size: 1rem;
  color: #666;
  transition: transform 0.2s;
}

.unified-btn:focus .dropdown-icon {
  transform: rotate(180deg);
}

/* Clean Dropdown */
.compact-dropdown {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  background: white;
  border: 1px solid #ddd;
  border-radius: 8px;
  padding: 0;
  margin-top: 4px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  z-index: 1000;
  min-width: 260px;
  max-height: 220px;
  overflow: hidden;
}

.range-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  border-bottom: 1px solid #f0f0f0;
  font-weight: 600;
  color: #0B0736;
  font-size: 0.85rem;
}

.close-dropdown {
  background: none;
  border: none;
  font-size: 1rem;
  color: #666;
  cursor: pointer;
  padding: 0;
  display: flex;
  align-items: center;
}

.range-slider-container {
  padding: 16px;
}

/* Inputs side by side */
.range-inputs-side {
  display: flex;
  gap: 10px;
  margin-bottom: 16px;
  align-items: center;
}

.input-group-side {
  flex: 1;
}

.range-input-side {
  width: 100%;
  border: 1px solid #ddd;
  border-radius: 6px;
  padding: 8px 10px;
  font-size: 0.85rem;
  text-align: center;
  box-sizing: border-box;
  background: #fff;
}

.range-input-side:focus {
  border-color: var(--color-primary);
  outline: none;
  box-shadow: 0 0 0 2px rgba(11, 7, 54, 0.1);
}

.listing-ref-input {
  text-align: left;
}

.range-track {
  position: relative;
  height: 4px;
  background: #e0e0e0;
  border-radius: 2px;
  margin: 20px 0;
}

.range-progress {
  position: absolute;
  height: 100%;
  background: var(--gradient-primary) !important;
  border-radius: 2px;
  top: 0;
  z-index: 1;
}

.range-slider {
  position: absolute;
      top: 76%;
  left: 0;
  right: 0;
  height: 4px;
  margin-top: 0;
}

.slider {
  position: absolute;
  width: 100%;
  pointer-events: none;
  appearance: none;
  -webkit-appearance: none;
  height: 16px;
  background: transparent;
  margin: 0;
  top: -6px; 
  z-index: 3;
}

.slider::-webkit-slider-thumb {
  pointer-events: all;
  -webkit-appearance: none;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: var(--gradient-primary) !important;
  cursor: pointer;
  border: 2px solid white;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
  position: relative;
  z-index: 2;
}

.slider::-moz-range-thumb {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: var(--gradient-primary) !important;
  cursor: pointer;
  border: 2px solid white;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
}

.slider::-ms-thumb {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: var(--gradient-primary) !important;
  cursor: pointer;
  border: 2px solid white;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
}

/* Search Button */
.search-btn-group {
  min-width: 120px;
}

.unified-search-btn {
  padding: 5px 25px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.9rem;
  min-height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  border: none;
  cursor: pointer;
  transition: all 0.2s ease;
  font-family: inherit;
}

.unified-search-btn:hover {
  background: #020a47;
  transform: translateY(-1px);
}

.unified-reset-btn {
  padding: 5px 20px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.9rem;
  min-height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  background: #fff;
  color: var(--color-primary);
  border: 1px solid var(--color-primary);
  cursor: pointer;
  transition: all 0.2s ease;
  font-family: inherit;
}

.unified-reset-btn:hover {
  background: #f5edf8;
}

/* Secondary Filters */
.secondary-filters {
  display: flex;
  gap: 10px;
  align-items: center;
  margin-bottom: 0;
  padding-top: 8px;
  border-top: 1px solid #f0f0f0;
}

.filter-section {
  display: flex;
  align-items: center;
  gap: 6px;
}

.filter-label {
  font-weight: 600;
  color: #333;
  font-size: 0.8rem;
  white-space: nowrap;
  margin-bottom:0px !important;
}

.secondary-filters .filter-section .unified-select {
  min-width: 120px;
}

:deep(.unified-select-secondary.vs--single .vs__dropdown-toggle) {
  min-height: 36px !important;
  padding: 4px 8px !important;
  font-size: 0.75rem !important;
}

.status-tabs {
  display: flex;
  gap: 6px;
}

.status-tab {
  padding: 8px 16px;
  border-radius: 6px;
  border: 1px solid #ddd;
  background: #f8f9fa;
  cursor: pointer;
  font-size: 0.8rem;
  font-weight: 500;
  transition: all 0.2s;
  color: #666;
  min-height: 36px;
  display: flex;
  align-items: center;
}

.status-tab:hover {
  border-color: var(--color-primary);
  color: #0B0736;
}

.status-tab.active {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  border-color: var(--color-primary);
}

/* Active Filters */
.active-filters {
  padding: 12px 16px;
  background: #f8f9fa;
  border-radius: 8px;
}

.active-filters-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  color: #0B0736;
}

.clear-all {
  background: none;
  border: none;
  color: #666;
  cursor: pointer;
  font-size: 0.8rem;
  text-decoration: underline;
}

.filter-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.filter-tag {
  display: flex;
  align-items: center;
  gap: 6px;
  background: #fff;
  border: 1px solid #ddd;
  border-radius: 14px;
  padding: 4px 10px;
  font-size: 0.75rem;
  color: #333;
}

.filter-tag i {
  cursor: pointer;
  color: #666;
  font-size: 0.8rem;
}

.filter-tag i:hover {
  color: #0B0736;
}

/* Dropdown Overlay */
.dropdown-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: transparent;
  z-index: 999;
}

/* Responsive */
@media (max-width: 1200px) {
  .main-search-row-single {
    flex-wrap: wrap;
  }
  .form-group-inline {
    min-width: 100px;
  }
  .form-group-inline.form-group-location {
    max-width: none;
  }
}

@media (max-width: 768px) {
  .search-bar {
    padding: 16px;
  }
  
  .main-search-row {
    flex-direction: column;
  }
  
  .main-search-row-single {
    flex-direction: column;
  }
  
  .form-group-inline,
  .form-group-inline.form-group-location,
  .form-group-inline.form-group-range {
    min-width: 100%;
    max-width: none;
  }
  
  .form-group.compact {
    min-width: 100%;
  }
  
  .double-group {
    min-width: 100%;
  }
  
  .double-row {
    flex-direction: column;
    gap: 8px;
  }
  
  .secondary-filters {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
  }
  
  .filter-section {
    justify-content: space-between;
  }
  
  .status-tabs {
    justify-content: center;
  }
  
  .compact-dropdown {
    position: fixed;
    top: 50%;
    left: 10%;
    transform: translate(-50%, -50%);
    width: 90%;
    max-width: 300px;
    z-index: 10000;
  }
  
  .range-inputs-side {
    flex-direction: column;
    gap: 8px;
  }
}

:deep(.vs__selected) {
  margin: 2px 4px 2px 0 !important;
  padding: 4px 8px !important;
  background: #f8f9fa !important;
  border: none !important;
  border-radius: 4px !important;
  font-size: 0.8rem !important;
  box-shadow: none !important;
}

:deep(.vs__search) {
  font-size: 0.85rem !important;
  margin: 0 !important;
  padding: 0 !important;
  border: none !important;
  box-shadow: none !important;
}

:deep(.vs__actions) {
  padding: 0 !important;
}

:deep(.vs__clear) {
  margin-right: 4px !important;
  border: none !important;
}

:deep(.vs__dropdown-option) {
  font-size: 0.85rem !important;
  padding: 8px 12px !important;
  border: none !important;
}

:deep(.vs__dropdown-menu) {
  border-radius: 0 0 8px 8px !important;
  border: 1px solid #ddd !important;
  border-top: none !important;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
  margin-top: 0 !important;
}

:deep(.vs__open-indicator) {
  fill: #666 !important;
}

:deep(.vs__clear-indicator) {
  stroke: #666;
  stroke-width: 1;
  width: 12px;
  height: 12px;
  opacity: 0.7;
}
:deep(.vs__deselect) {
  border: none !important;
  box-shadow: none !important;
}

.range-dropdown {
  position: relative;
  display: block;
  margin:0px 8px;
}

.range-dropdown-content {
  display: block !important;
  visibility: visible !important;
  opacity: 1 !important;
  transform: translateY(0) !important;
}

/* Placement + label visibility fixes */
.search-container {
  position: relative;
  overflow: visible !important;
}

.listing-more-filter-popover,
.listing-price-popover {
  top: calc(100% + 8px) !important;
  right: 0 !important;
  left: auto !important;
}

:deep(.listing-pill-select .vs__selected-options) {
  flex-wrap: nowrap !important;
  overflow: hidden !important;
}

:deep(.listing-pill-select .vs__selected),
:deep(.listing-pill-select .vs__placeholder) {
  display: inline-block !important;
  white-space: nowrap !important;
  overflow: hidden !important;
  text-overflow: ellipsis !important;
  max-width: 100% !important;
}

/* Screenshot-like all listing search style */
.listing-search-transparent {
  background: transparent !important;
}

.listing-search-shell {
  background: #fff;
  border-radius: 30px;
  padding: 18px 22px 20px;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
}

.listing-headline {
  display: flex;
  align-items: baseline;
  gap: 12px;
  margin-bottom: 14px;
}

.listing-headline h6,
.listing-headline__title {
  margin: 0;
  font-size: 24px;
  line-height: 1.1;
  font-weight: 800;
  color: #1f2937;
}

.listing-headline span {
  font-size: 14px;
  color: #6b7280;
}

.listing-main-search {
  position: relative;
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
  max-width: 810px;
}

.listing-main-search .listing-main-location {
  flex: 1;
  min-width: 0;
}

.listing-main-search-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  z-index: 2;
  font-size: 16px;
  color: #94a3b8;
  pointer-events: none;
}

:deep(.listing-main-location .vs__dropdown-toggle) {
  min-height: 42px !important;
  border-radius: 999px !important;
  border: 1px solid #e2e8f0 !important;
  padding-left: 38px !important;
  box-shadow: none !important;
}

:deep(.listing-main-location .vs__placeholder),
:deep(.listing-main-location .vs__selected),
:deep(.listing-main-location .vs__search) {
  font-size: 14px !important;
  color: #6b7280 !important;
}

/* Match Bayut-like selected location chip style */
:deep(.listing-main-location .vs__selected-options) {
  display: flex !important;
  align-items: center !important;
  gap: 8px !important;
  flex-wrap: nowrap !important;
  overflow-x: auto !important;
  scrollbar-width: none !important;
}

:deep(.listing-main-location .vs__selected-options::-webkit-scrollbar) {
  display: none !important;
}

:deep(.listing-main-location .vs__search) {
  min-width: 180px !important;
  padding-left: 2px !important;
}

/* Location input: never show default clear X (chip remove stays available). */
:deep(.listing-main-location .vs__clear) {
  display: none !important;
}

.location-chip {
  display: inline-flex !important;
  align-items: center !important;
  gap: 8px !important;
  min-height: 30px !important;
  border: 1.5px solid #7a70c3 !important;
  border-radius: 999px !important;
  background: #f9f8ff !important;
  color: #4c438c !important;
  font-size: 12px !important;
  font-weight: 500 !important;
  padding: 0 10px 0 12px !important;
  margin: 0 !important;
  line-height: 1 !important;
  white-space: nowrap !important;
  box-shadow: none !important;
}

.location-chip-close {
  width: 16px !important;
  height: 16px !important;
  margin: 0 !important;
  border-radius: 50% !important;
  background: transparent !important;
}

.location-chip-close::before {
  content: "✕" !important;
  font-size: 11px !important;
  font-weight: 400 !important;
  color: #6b639f !important;
  font-family: Arial, sans-serif !important;
}

.location-chip-close:hover {
  background: #efeaff !important;
}

.listing-pill-row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

:deep(.listing-pill-select .vs__dropdown-toggle) {
  min-height: 52px !important;
  border-radius: 999px !important;
  border: 1px solid #dbe1eb !important;
  padding: 2px 18px !important;
}

:deep(.listing-pill-select .vs__selected),
:deep(.listing-pill-select .vs__placeholder),
:deep(.listing-pill-select .vs__search) {
  font-size: 22px !important;
}

.listing-pill-select-sm {
  width: 154px;
}

.listing-pill-btn {
  min-height: 52px;
  border: 1px solid #dbe1eb;
  border-radius: 999px;
  background: #fff;
  color: #334155;
  padding: 0 22px;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  font-size: 22px;
}

.listing-pill-btn:not(.listing-filter-btn)::after {
  font-family: remixicon !important;
  content: "\ea4e";
  font-size: 14px;
  line-height: 1;
  color: #94a3b8;
  flex-shrink: 0;
}

.listing-pill-btn i {
  color: inherit;
}
.listing-price-wrap {
  position: relative;
}

.listing-beds-wrap {
  position: relative;
}

.listing-filter-btn {
  font-weight: 600;
}

.listing-filter-wrap {
  position: relative;
  display: inline-flex;
}

.unified-search-btn {
  min-height: 52px;
  min-width: 52px;
  border-radius: 999px;
  border: none;
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 20px;
}

.unified-reset-btn {
  min-height: 52px;
  border-radius: 999px;
  border: 1px solid var(--color-primary);
  background: #fff;
  color: var(--color-primary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 20px;
}

.listing-icon-circle {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  border: 1px solid #dbe1eb;
  background: #fff;
  color: #475569;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 22px;
}

.listing-notify-btn {
  text-decoration: none;
}

.listing-map-btn {
  background: #24135f;
  color: #fff;
  gap: 8px;
  font-size: 22px;
  font-weight: 700;
}

.listing-price-popover,
.listing-more-filter-popover {
  position: absolute;
  z-index: 1200;
  right: 0;
  top: calc(100% + 10px);
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  box-shadow: 0 14px 32px rgba(15, 23, 42, 0.15);
  padding: 14px;
}

.listing-beds-popover {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  width: 540px;
  max-width: min(540px, calc(100vw - 24px));
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  box-shadow: 0 14px 32px rgba(15, 23, 42, 0.15);
  padding: 14px;
  z-index: 1200;
}

.listing-chip-grid {
  display: grid;
  grid-template-columns: repeat(8, minmax(0, 1fr));
  gap: 8px;
}

.listing-chip-btn {
  border: 1px solid #dbe2ee;
  border-radius: 999px;
  background: #fff;
  color: #334155;
  min-height: 40px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  font-weight: 600;
  line-height: 1;
  padding: 0 10px;
  text-align: center;
}

.listing-chip-btn.active {
    border-color: var(--color-primary);
    color: #b45309;
  background: #fff7ed;
}

.listing-price-popover {
  width: 360px;
  right: auto;
  left: 0;
}

.listing-more-filter-popover {
  width: min(460px, calc(100vw - 20px));
  border-radius: 16px;
  padding: 16px;
}

.listing-pop-title {
  font-size: 24px;
  font-weight: 700;
  color: #111827;
  margin-bottom: 12px;
}

.listing-filter-section {
  margin-bottom: 12px;
}

.listing-section-label {
  display: block;
  font-size: 16px;
  font-weight: 700;
  color: #374151;
  margin-bottom: 8px;
}

.listing-pop-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.listing-pop-grid--two {
  margin-top: 2px;
}

.listing-pop-grid--range {
  gap: 10px;
}

.listing-pop-field--full {
  grid-column: 1 / -1;
}

.listing-pop-grid label {
  display: block;
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 6px;
  color: #334155;
}

.listing-more-filter-popover .range-input-side,
.listing-price-popover .range-input-side,
:deep(.listing-pop-select .vs__dropdown-toggle) {
  min-height: 52px !important;
  border-radius: 14px !important;
  font-size: 16px !important;
}

/* More Filters: visible border on each field/select */
.listing-more-filter-popover .range-input-side {
  border: 1px solid #d8dfe9 !important;
  background: #fff !important;
}

:deep(.listing-pop-select .vs__dropdown-toggle) {
  border: 1px solid #d8dfe9 !important;
  background: #fff !important;
  box-shadow: none !important;
}

.listing-pop-actions {
  margin-top: 14px;
  display: flex;
  gap: 12px;
}

.listing-pop-actions .btn {
    flex: 1;
    min-height: 30px;
    border-radius: 12px;
    font-weight: 500;
    text-align: center !important;
    align-items: center;
    display: block;
    width: 100%;
}

@media (max-width: 991px) {
  .listing-pop-grid {
    grid-template-columns: 1fr;
  }

  .listing-beds-popover {
    width: min(540px, calc(100vw - 24px));
  }

  .listing-chip-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}

/* Unified compact search bar (my-listing + alllisting parity) */
.listing-search-shell {
  max-width: 980px !important;
  padding: 12px 16px !important;
  border-radius: 24px !important;
  position: relative !important;
  overflow: visible !important;
  background: #fff !important;
  border: 1px solid #e2e8f0 !important;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12) !important;
}

.listing-headline {
  margin-bottom: 6px !important;
}

.listing-headline h6,
.listing-headline__title {
  font-size: 18px !important;
  font-weight: 500 !important;
  letter-spacing: -0.1px;
}

.listing-headline span {
  font-size: 12px !important;
}

:deep(.listing-main-location .vs__dropdown-toggle) {
  min-height: 44px !important;
  border-radius: 999px !important;
  padding-left: 36px !important;
  border-color: #d5dbe6 !important;
}

:deep(.listing-main-location .vs__selected),
:deep(.listing-main-location .vs__search),
:deep(.listing-main-location .vs__placeholder) {
  font-size: 14px !important;
}

.listing-pill-row {
  gap: 6px !important;
  flex-wrap: wrap !important;
  align-items: center !important;
  margin-bottom: 0 !important;
  max-width: fit-content;
}

.listing-status-row {
  margin-top: 6px;
  margin-left: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  align-items: center;
}

.listing-status-row .status-btn {
  padding: 6px 10px;
  border-radius: 999px;
  border: 1px solid #dbe2ee;
  background: #f8fafc;
  font-size: 11px;
  font-weight: 600;
  color: #475569;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  line-height: 1;
  min-height: 32px;
}

.listing-status-row .status-btn.active {
  background: linear-gradient(135deg, var(--color-primary) 0%, #ffb224 100%);
  border-color: #f1a10a;
  color: #fff;
  box-shadow: 0 4px 10px rgba(250, 163, 0, 0.22);
}

.status-sort-separator {
  width: 1px;
  height: 24px;
  background: #dbe2ee;
  margin: 0 2px;
}

/* Hot Deal: distinct “fire” accent vs orange status tabs */
/*.listing-status-row .status-btn.hot-deal-btn {*/
/*  border: 1px solid #fdba74;*/
/*  background: linear-gradient(180deg, #fff7ed 0%, #ffedd5 100%);*/
/*  color: #9a3412;*/
/*  font-weight: 700;*/
/*  letter-spacing: 0.02em;*/
/*}*/

/*.listing-status-row .status-btn.hot-deal-btn i {*/
/*  font-size: 14px;*/
/*  color: #ea580c;*/
/*}*/

.listing-status-row .status-btn.hot-deal-btn.active {
  border: 1px solid #fdba74;
  background: linear-gradient(180deg, #fff7ed 0%, #ffedd5 100%);
  color: #9a3412;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.listing-status-row .status-btn.hot-deal-btn.active i {
  color: #ea580c;
  font-size: 14px
}

.listing-status-row-sort-select {
  flex: 0 0 auto;
  min-width: 168px;
  max-width: 200px;
}

:deep(.listing-status-row-sort-select .vs__dropdown-toggle) {
  min-height: 32px !important;
  padding: 2px 8px 2px 10px !important;
  border-radius: 999px !important;
  border: 1px solid #dbe2ee !important;
  background: #fff !important;
}

:deep(.listing-status-row-sort-select .vs__selected),
:deep(.listing-status-row-sort-select .vs__search),
:deep(.listing-status-row-sort-select .vs__placeholder) {
  font-size: 11px !important;
  font-weight: 600 !important;
  color: #475569 !important;
  margin: 0 !important;
}

:deep(.listing-status-row-sort-select .vs__actions) {
  padding-top: 0 !important;
  padding-bottom: 0 !important;
}

.listing-pill-select {
  width: 170px !important;
}

.listing-pill-select-sm {
  width: 140px !important;
}

:deep(.listing-pill-select .vs__dropdown-toggle) {
  min-height: 42px !important;
  padding: 0 12px !important;
  border-color: #d7deea !important;
  background: #fff !important;
  border-radius: 12px !important;
  display: flex !important;
  align-items: center !important;
}

:deep(.listing-pill-select .vs__selected),
:deep(.listing-pill-select .vs__search),
:deep(.listing-pill-select .vs__placeholder) {
  font-size: 13px !important;
  color: #334155 !important;
  line-height: 1.2 !important;
  margin: 0 !important;
  padding: 0 !important;
}

:deep(.listing-pill-select .vs__selected-options) {
  align-items: center !important;
  min-height: 100% !important;
}

.listing-pill-btn {
  min-height: 42px !important;
  font-size: 13px !important;
  padding: 0 14px !important;
  border-color: #d7deea !important;
  border-radius: 12px !important;
}

.unified-search-btn {
  min-height: 42px !important;
  font-size: 13px !important;
  padding: 0 16px !important;
  border-radius: 12px !important;
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}

.unified-reset-btn {
  min-height: 42px !important;
  font-size: 13px !important;
  padding: 0 16px !important;
  border-radius: 12px !important;
  background: #fff !important;
  color: var(--color-primary) !important;
  border: 1px solid var(--color-primary) !important;
}

.listing-notify-btn.listing-icon-circle {
  width: 42px;
  height: 42px;
  border-radius: 12px;
  font-size: 16px;
}

.listing-more-filter-popover,
.listing-price-popover {
  right: 0 !important;
}

.listing-filter-wrap .listing-more-filter-popover {
  left: 0 !important;
  right: auto !important;
  top: calc(100% + 8px) !important;
  transform: none !important;
  margin-top: 0 !important;
      height: 465px;
    overflow-y: scroll;
}
/* Title + Reset/Done pinned to the top of the scrolling popover (cancels its 16px padding). */
.listing-more-filter-head {
  position: sticky;
  top: -16px;
  z-index: 3;
  margin: -16px -16px 12px;
  padding: 14px 16px 10px;
  background: #fff;
  border-bottom: 1px solid #eef1f6;
  border-radius: 16px 16px 0 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.listing-more-filter-head .listing-pop-title {
  margin-bottom: 0 !important;
}

.listing-more-filter-head .listing-pop-actions {
  margin-top: 0;
  flex: 0 0 auto;
  gap: 8px;
}

.listing-more-filter-head .listing-pop-actions .btn {
  width: auto;
  padding: 4px 16px;
}

.listing-filter-wrap .listing-more-filter-popover::-webkit-scrollbar {
  width: 6px;
}

.listing-filter-wrap .listing-more-filter-popover::-webkit-scrollbar-track {
  background: transparent;
}

.listing-filter-wrap .listing-more-filter-popover::-webkit-scrollbar-thumb {
  background: #9364a4;
  border-radius: 10px;
}

.listing-filter-wrap .listing-more-filter-popover::-webkit-scrollbar-thumb:hover {
  background: var(--gradient-primary) !important;
}

:deep(.listing-pill-select .vs__dropdown-menu),
:deep(.listing-main-location .vs__dropdown-menu),
:deep(.listing-pop-select .vs__dropdown-menu) {
  position: absolute !important;
  top: calc(100% + 8px) !important;
  left: 0 !important;
  right: auto !important;
  transform: none !important;
  z-index: 2000 !important;
  max-height: 360px !important;
  overflow-y: auto !important;
  border-radius: 14px !important;
  border: 1px solid #d4dbe7 !important;
  box-shadow: 0 14px 30px rgba(15, 23, 42, 0.14) !important;
  padding: 8px 0 !important;
}

:deep(.listing-pill-select .vs__dropdown-option),
:deep(.listing-main-location .vs__dropdown-option),
:deep(.listing-pop-select .vs__dropdown-option) {
  padding: 12px 16px !important;
  font-size: 15px !important;
  line-height: 1.35 !important;
  white-space: normal !important;
}

:deep(.listing-pill-select .vs__dropdown-option--highlight),
:deep(.listing-main-location .vs__dropdown-option--highlight),
:deep(.listing-pop-select .vs__dropdown-option--highlight) {
  background: #fff7ed !important;
  color: #b45309 !important;
}

.listing-more-filter-popover .listing-pop-title,
.listing-price-popover .listing-pop-title {
  font-size: 16px !important;
  margin-bottom: 8px !important;
}

.listing-more-filter-popover .listing-pop-grid label,
.listing-price-popover .listing-pop-grid label {
  font-size: 12px !important;
  margin-bottom: 4px !important;
}

.listing-more-filter-popover .range-input-side,
.listing-price-popover .range-input-side,
:deep(.listing-pop-select .vs__dropdown-toggle) {
  min-height: 36px !important;
  font-size: 13px !important;
}

/* More filters visual tuning (image-like compact card) */
.listing-more-filter-popover .listing-section-label {
  font-size: 15px !important;
  margin-bottom: 7px !important;
}

.listing-more-filter-popover .listing-pop-grid label {
  font-size: 12px !important;
  color: #4b5563 !important;
  margin-bottom: 5px !important;
}

.listing-more-filter-popover .listing-pop-label {
  display: block;
  font-size: 12px !important;
  font-weight: 600;
  color: #4b5563 !important;
  margin-bottom: 5px !important;
}

.listing-more-filter-popover .range-input-side,
:deep(.listing-more-filter-popover .listing-pop-select .vs__dropdown-toggle) {
  min-height: 44px !important;
  border-radius: 12px !important;
  border-color: #d6dde8 !important;
  font-size: 14px !important;
}

/* Keep Price popover attached to Price button */
.listing-price-wrap .listing-price-popover {
  left: 0 !important;
  right: auto !important;
  top: calc(100% + 8px) !important;
}
:deep(.custom-clear) {
  font-size: 14px;
  color: rgb(207, 219, 236);
}
.listing-chip-grid button{
  font-weight: 500;
    font-size: 13px;
}


.vs__open-indicator-icon {
  width: 16px !important;
  height: 16px !important;
  color: #94a3b8 !important;
  display: block !important;
}

/* One chevron only — hide vue-select default SVG when a custom indicator is used */
.search-container :deep(.vs__open-indicator svg) {
  display: none !important;
}

:deep(.custom-clear) {
  font-size: 16px !important;
  color: rgb(207, 219, 236) !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  line-height: 1 !important;
}

:deep(.custom-clear:hover) {
  color: #ef4444 !important;
}

/* ضبط حاوية الأزرار لتكون الأيقونات في المنتصف */
:deep(.vs__actions) {
  display: flex !important;
  align-items: center !important;
  gap: 1px !important;
  padding: 0px !important;
}

:deep(.vs__clear),
:deep(.vs__open-indicator) {
  display: flex !important;
  align-items: center !important;
  padding: 0 !important;
}

/* إزالة الخلفية والحدود الافتراضية لزر الإغلاق */
:deep(.vs__clear) {
  background: transparent !important;
  border: none !important;
  opacity: 1 !important;
}

/* تعديل أيقونة السهم داخل الـ open-indicator */
:deep(.vs__open-indicator) {
  display: flex !important;
  align-items: center !important;
}

/* توحيد حجم أيقونة الإغلاق في الـ location-chip */
.location-chip-close .custom-clear {
  font-size: 12px !important;
}


:deep(.vs__deselect svg),
:deep(.vs__deselect .vs__deselect-icon),
:deep(.vs__clear svg),
:deep(.vs__clear-indicator) {
  display: none !important;
}

:deep(.vs__deselect) {
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  background: transparent !important;
  border: none !important;
  padding: 0 !important;
  margin: 0 0 0 6px !important;
  width: 18px !important;
  height: 18px !important;
  cursor: pointer !important;
  border-radius: 50% !important;
  transition: all 0.2s ease !important;
}

:deep(.vs__deselect):hover {
  background: #fee2e2 !important;
}

:deep(.vs__deselect)::before {
  content: "✕" !important;
  font-size: 11px !important;
  font-weight: bold !important;
  color: rgb(207, 219, 236) !important;
  font-family: monospace !important;
  line-height: 1 !important;
}

:deep(.vs__deselect):hover::before {
  color: #ef4444 !important;
}

.location-chip-close {
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  background: transparent !important;
  border: none !important;
  padding: 0 !important;
  margin: 0 0 0 6px !important;
  width: 18px !important;
  height: 18px !important;
  cursor: pointer !important;
  border-radius: 50% !important;
  transition: all 0.2s ease !important;
}

.location-chip-close:hover {
  background: #fee2e2 !important;
}

.location-chip-close .custom-clear {
  display: none !important;
}

.location-chip-close::before {
  content: "✕" !important;
  font-size: 10px !important;
  font-weight: 500 !important;
  color: rgb(207, 219, 236) !important;
  font-family: monospace !important;
}

.location-chip-close:hover::before {
  color: #ef4444 !important;
}

:deep(.vs__clear) {
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  width: 20px !important;
  height: 20px !important;
  margin: 0 !important;
  padding: 0 !important;
  background: transparent !important;
  border: none !important;
  cursor: pointer !important;
  border-radius: 50% !important;
}

:deep(.vs__clear):hover {
  background: #fee2e2 !important;
}

:deep(.vs__clear)::before {
  content: "✕" !important;
  font-size: 11px !important;
  font-weight: 500 !important;
  color: rgb(207, 219, 236) !important;
  font-family: monospace !important;
}

:deep(.vs__clear):hover::before {
  color: #ef4444 !important;
}

/* Bayut-like compact controls for desktop filters */
.listing-pill-row,
.listing-pill-row button,
.listing-pill-row :deep(.vs__selected),
.listing-pill-row :deep(.vs__search),
.listing-pill-row :deep(.vs__placeholder) {
  font-family: "Inter", "Segoe UI", Tahoma, Arial, sans-serif !important;
}

.listing-pill-row :deep(.vs__selected),
.listing-pill-row :deep(.vs__search),
.listing-pill-row :deep(.vs__placeholder),
.listing-pill-btn {
  font-size: 13px !important;
  font-weight: 500 !important;
  color: #1f2937 !important;
}

.listing-sale-rent-wrap,
.listing-property-type-wrap,
.listing-sort-wrap {
  position: relative;
}

.listing-sale-rent-btn,
.listing-property-type-btn {
  min-width: 132px;
  max-width: 148px;
  justify-content: space-between;
}

.listing-sale-rent-btn span,
.listing-property-type-btn span,
.listing-pill-btn span {
  display: inline-flex;
  align-items: center;
  line-height: 1;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.listing-pop-title-sm {
  font-size: 13px;
  color: #111827;
  font-weight: 700;
  margin-bottom: 10px;
}

.listing-property-type-popover {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  /*width: min(460px, calc(100vw - 20px));*/
  width:390px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 12px;
  z-index: 1300;
  box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16);
    max-width: min(380px, calc(100vw - 24px));
}

.listing-sale-rent-popover {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  width: min(420px, calc(100vw - 20px));
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 12px;
  z-index: 1300;
  box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16);
}

.listing-tab-switch-purpose {
  padding: 4px;
      gap: 15px;
}

.listing-tab-switch-purpose .listing-tab-btn {
  border: none;
  border-radius: 8px;
  color: #1f2937;
  font-size: 14px;
  padding:  8px;
  border: 1px solid #dbe2ee;
  text-align:center;
  font-weight: 500;
}

.listing-tab-switch-purpose .listing-tab-btn.active {
  border-bottom: none;
  background: #fff4e6;
  color: #d97706;
}

.listing-tab-switch {
  display: grid;
  grid-template-columns: 1fr 1fr;
  margin-bottom: 10px;
}

.listing-tab-btn {
  background: transparent;
  border: none;
  border-bottom: 2px solid transparent;
  padding: 8px 6px;
  color: #6b7280;
  font-size: 13px;
  font-weight: 600;
}

.listing-tab-btn.active {
  color: #d97706;
  border-bottom-color: var(--color-primary);
}

.listing-property-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
     gap: 10px 5px;
}

.listing-property-pill {
  min-height: 42px;
  border-radius: 999px;
  border: 1px solid #e5e7eb;
  background: #fff;
  color: #4b5563;
  font-size: 12px;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  line-height: 1;
  padding: 0 5px;
}

.listing-property-pill.active {
  border-color: var(--color-primary);
  color: #b45309;
  background: #fff7ed;
}

.listing-pop-actions--dual .btn {
  min-height: 40px !important;
  border-radius: 12px !important;
  font-size: 13px !important;
  font-weight: 600 !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  text-align: center !important;
  line-height: 1 !important;
  padding-top: 0 !important;
  padding-bottom: 0 !important;
}

.listing-beds-popover {
  width: min(580px, calc(100vw - 20px));
}

.listing-chip-grid {
  grid-template-columns: repeat(5, minmax(0, 1fr));
}

.listing-chip-btn {
  min-height: 42px;
  font-size: 13px;
  font-weight: 500;
}

.listing-sort-btn i {
  font-size: 16px;
}

.listing-sort-popover {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 230px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 10px;
  z-index: 1300;
  box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16);
}

.listing-sort-option {
  width: 100%;
  text-align: left;
  border: 1px solid #e5e7eb;
  background: #fff;
  border-radius: 10px;
  padding: 8px 10px;
  font-size: 12px;
  color: #374151;
  margin-bottom: 8px;
}

.listing-sort-option:last-child {
  margin-bottom: 0;
}

.listing-sort-option.active {
  border-color: var(--color-primary);
  background: #fff7ed;
  color: #b45309;
}

.status-sort-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: 1px solid #dbe2ee;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 11px;
  color: #4b5563;
  background: #fff;
}

.location-option.selected {
  background: #fff7ed;
  border-radius: 10px;
}

.location-option.selected .location-option-name {
  color: #b45309;
  font-weight: 600;
}

.listing-tab-switch-mobile {
  margin-top: 8px;
}

.listing-property-grid-mobile {
  margin-top: 10px;
}

/* Mobile-first simplified search/filter UX */
@media (max-width: 768px) {
  .listing-search-shell {
    padding: 10px 12px 12px !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08) !important;
    max-width: 100% !important;
  }

  .listing-headline {
    display: none;
  }

  .listing-main-search {
    position: relative;
    width: 100%;
    margin-bottom: 8px;
  }

  :deep(.listing-main-location .vs__dropdown-toggle) {
    min-height: 38px !important;
    padding-left: 34px !important;
    font-size: 13px !important;
  }

  .listing-main-search .listing-main-location {
    width: 100%;
    padding-right: 10px;
  }

  .mobile-filter-trigger {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    width: 34px;
    height: 34px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #334155;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .mobile-sort-trigger {
    position: absolute;
    right: 48px;
    top: 50%;
    transform: translateY(-50%);
    width: 34px;
    height: 34px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #334155;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .mobile-filter-badge {
    position: static;
    min-width: 16px;
    height: 16px;
    border-radius: 999px;
    background: #f59e0b;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
  }

  .listing-pill-row,
  .listing-status-row,
  .listing-notify-btn,
  .unified-search-btn,
  .unified-reset-btn {
    display: none !important;
  }

  .mobile-quick-chips {
    margin-top: 6px;
    display: flex;
    gap: 6px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
  .mobile-quick-chips::-webkit-scrollbar { display: none; }

  .mobile-quick-chip {
    border: 1px solid #dbe3ef;
    background: #fff;
    color: #334155;
    border-radius: 999px;
    padding: 5px 9px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
  }

  .mobile-quick-chip-action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .mobile-quick-chip.active {
    border-color: #f59e0b;
    color: #b45309;
    background: #fff7ed;
  }

  .mobile-filter-sheet-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    z-index: 12000 !important;
    display: flex;
    align-items: flex-end;
    justify-content: center;
  }
  .mobile-filter-sheet {
    width: 100%;
    max-height: 91dvh;
    overflow: auto;
    background: #fff;
    border-radius: 18px 18px 0 0;
    padding: 10px 10px calc(20px + env(safe-area-inset-bottom, 0px));
    position: relative;
    z-index: 12001;
  }

  .mobile-filter-sheet.bayut-filters-sheet {
    display: flex;
    flex-direction: column;
    max-height: 92dvh;
    overflow: hidden;
    padding: 0;
    border-radius: 20px 20px 0 0;
  }
  .mobile-sort-sheet {
    width: 100%;
    max-height: 62dvh;
    overflow: auto;
    background: #fff;
    border-radius: 18px 18px 0 0;
    padding: 10px 10px calc(20px + env(safe-area-inset-bottom, 0px));
    position: relative;
    z-index: 12001;
  }
  .mobile-sort-list {
    display: grid;
    gap: 8px;
    margin-top: 4px;
  }
  .mobile-sort-option {
    width: 100%;
    border: 1px solid #e6eaf1;
    background: #fff;
    color: #0f172a;
    border-radius: 10px;
    min-height: 34px;
    text-align: left;
    padding: 0 12px;
    font-size: 12px;
    font-weight: 500;
  }
  .mobile-sort-option.active {
    border-color: var(--color-primary);
    color: #b45309;
    background: #fff7ed;
  }
  .mobile-filter-sheet-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
    padding: 0 2px;
  }
  .mobile-filter-clear {
    border: none;
    background: transparent;
    color: var(--color-primary);
    font-weight: 600;
    font-size: 14px;
    padding: 4px 0;
    line-height: 1;
    display: inline-flex;
    align-items: center;
  }
  .mobile-filter-close {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: 1px solid #e2e8f0;
    background: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
  }
  .mobile-filter-close i {
    font-size: 16px;
    line-height: 1;
    color: #fff;
    -webkit-text-fill-color: #fff;
  }
  .mobile-filter-accordion details {
    border: 1px solid #e7ebf2;
    border-radius: 12px;
    padding: 8px 9px;
    margin-bottom: 7px;
    background: #fbfcff;
    box-shadow: 0 1px 0 rgba(15, 23, 42, 0.03);
  }
  .mobile-filter-accordion summary {
    font-size: 11.5px;
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 6px;
    cursor: pointer;
    list-style: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    line-height: 1.2;
  }
  .mobile-filter-accordion summary small {
    font-size: 10px;
    font-weight: 500;
    color: #6b7280;
    max-width: 50%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .mobile-filter-accordion summary::-webkit-details-marker { display: none; }
  .mobile-filter-sheet .listing-pop-label {
    font-size: 9px !important;
    font-weight: 500;
  }
  .mobile-filter-sheet .listing-chip-btn {
    font-size: 10px !important;
    min-height: 26px;
    padding: 4px 8px;
    border-radius: 999px;
  }
  .mobile-filter-sheet :deep(.vs__open-indicator-icon) {
    font-size: 14px !important;
    font-weight: 400 !important;
    color: #94a3b8 !important;
  }

  .mobile-filter-sheet :deep(.vs__open-indicator svg) {
    display: none !important;
  }
  .mobile-filter-sheet :deep(.vs__dropdown-toggle) {
    min-height: 32px;
    border-radius: 10px !important;
    border-color: #e4e8f0 !important;
  }
  .mobile-filter-sheet :deep(.vs__selected),
  .mobile-filter-sheet :deep(.vs__search),
  .mobile-filter-sheet :deep(.vs__search::placeholder) {
    font-size: 11px !important;
    font-weight: 400 !important;
  }
  .mobile-filter-sheet :deep(.vs__selected-options) {
    padding-left: 8px;
  }
  .mobile-filter-sheet :deep(.vs__search) {
    padding-left: 6px !important;
  }
  .mobile-filter-sheet :deep(.vs__dropdown-menu) {
    z-index: 4005 !important;
    font-size: 11px !important;
  }
  .mobile-filter-sheet :deep(.vs__dropdown-option) {
    font-size: 11px !important;
    font-weight: 400 !important;
    padding-top: 6px !important;
    padding-bottom: 6px !important;
  }
  .mobile-filter-sheet .listing-pop-grid label {
    font-size: 10px !important;
    font-weight: 500;
  }
  .mobile-filter-sheet .listing-pop-grid .range-input-side {
    font-size: 11px !important;
    min-height: 31px;
    border-radius: 9px !important;
  }
  .mobile-filter-sheet .listing-pop-grid .range-input-side::placeholder {
    font-size: 10px !important;
  }
  .mobile-filter-sheet :deep(.vs--open) {
    position: relative;
    z-index: 4006;
  }
  .mobile-status-chip-row {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 8px;
  }
  .mobile-filter-sticky-actions {
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 4010;
    background: #fff;
    border-top: 1px solid #eef2f7;
    padding: 7px 10px calc(8px + env(safe-area-inset-bottom, 0px));
  }
  .mobile-filter-sticky-actions .btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 34px;
    font-size: 11.5px;
    font-weight: 600;
    border-radius: 10px;
    padding-top: 4px;
    padding-bottom: 4px;
    text-align: center;
  }

  .mobile-filter-sheet .listing-property-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }
  .mobile-filter-sheet .listing-property-pill {
    min-height: 34px;
    font-size: 11px;
    padding: 0 8px;
  }
  .mobile-filter-sheet .listing-chip-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 7px;
  }
}

/* Final override: selected location chip exactly like reference */
:deep(.listing-main-location .vs__selected-options) {
  display: flex !important;
  align-items: center !important;
  gap: 8px !important;
  flex-wrap: nowrap !important;
}

.listing-main-location .location-chip {
  border: 1.5px solid var(--color-primary) !important;
  background: #fff7ed !important;
  color: #b45309 !important;
  border-radius: 999px !important;
  min-height: 31px !important;
  padding: 0 10px 0 12px !important;
  font-size: 12px !important;
  font-weight: 500 !important;
  line-height: 1 !important;
}

.listing-main-location .location-chip-close {
  width: 16px !important;
  height: 16px !important;
  margin-left: 2px !important;
  border-radius: 50% !important;
  background: transparent !important;
}

.listing-main-location .location-chip-close::before {
  content: "✕" !important;
  font-size: 11px !important;
  font-family: Arial, sans-serif !important;
  font-weight: 400 !important;
  color: #c16c09 !important;
}

/* Location dropdown row: remove inner bordered card/box. */
:deep(.listing-main-location .vs__dropdown-option .location-option) {
  border: none !important;
  border-radius: 0 !important;
  background: transparent !important;
  box-shadow: none !important;
  padding: 4px 0 !important;
}

:deep(.listing-main-location .vs__dropdown-option--highlight .location-option) {
  background: transparent !important;
}

/* .location-option-name/-subtitle/-icon set their own fixed dark colors, so without this
   the highlighted row's background changes but the text never visibly responds to hover. */
:deep(.listing-main-location .vs__dropdown-option--highlight .location-option-name) {
  color: #ffffff !important;
}

:deep(.listing-main-location .vs__dropdown-option--highlight .location-option-subtitle),
:deep(.listing-main-location .vs__dropdown-option--highlight .location-option-icon) {
  color: #ffffff !important;
}

.listing-main-location .location-option.selected {
  border-radius: 0 !important;
  background: transparent !important;
}
/* Additional Features Styles - Matching the existing design */
.listing-features-wrap {
  position: relative;
}

.listing-features-btn {
  min-width: 132px;
  max-width: 148px;
  justify-content: space-between;
}

.listing-features-popover {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  width: min(580px, calc(100vw - 20px));
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 16px;
  z-index: 1300;
  box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16);
}

.listing-feature-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}

.listing-feature-pill {
  /* width = text width, no grid stretching */
  flex: 0 0 auto;
  width: max-content;
  max-width: 100%;
  white-space: nowrap;

  min-height: 32px;
  border-radius: 999px;
  border: 1px solid #e5e7eb;
  background: #fff;
  color: #4b5563;
  font-size: 12px;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  line-height: 1;
  padding: 6px 14px;
  cursor: pointer;
  transition: all 0.2s ease;
}

/* Long labels still wrap inside the pill instead of overflowing the popover */
.listing-feature-pill .listing-feature-label {
  white-space: normal;
  word-break: break-word;
  display: inline-block;
}

.listing-feature-pill.active {
  border-color: var(--color-primary);
  color: #b45309;
  background: #fff7ed;
}

.listing-feature-pill:hover {
  border-color: var(--color-primary);
  background: #fef9e8;
}

@media (max-width: 768px) {
  .listing-feature-grid {
    gap: 6px;
  }

  .listing-feature-pill {
    min-height: 28px;
    font-size: 11px;
    padding: 5px 10px;
  }
  
  .listing-features-popover {
    width: calc(100vw - 30px);
    padding: 12px;
  }
}
</style>
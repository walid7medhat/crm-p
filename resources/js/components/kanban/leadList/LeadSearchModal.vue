<template>

    <!-- Modal mode -->

    <b-modal

        v-if="!asDropdown"

        id="lead-search-modal"

        v-model="show"

        hide-header

        hide-footer

        size="xl"

        centered

        body-class="p-0"

        no-focus

    >

        <div class="lead-search-shell" :class="{ 'lead-search--desk': !isMobileSheet }">

        <div v-if="!isMobileSheet" class="lead-search-desk-head">
            <div class="lead-search-desk-head__copy">
                <p class="lead-search-desk-title">Search Filter</p>
                <p class="lead-search-desk-sub">Use filters to refine your search results.</p>
            </div>
            <button type="button" class="lead-search-desk-close" aria-label="Close" @click="show = false">
                <iconify-icon icon="lucide:x"></iconify-icon>
            </button>
        </div>

        <div class="lead-search-container d-flex">

            <div class="sidebar-pills p-4 d-flex flex-column gap-3 border-end">

                <button

                    v-for="pill in sidebarPills"

                    :key="pill.id"

                    class="pill-btn"

                    :class="{ 'active': activePill === pill.id }"

                    @click="handleSidebarPillClick(pill)"

                >

                    <span>{{ pill.label }}</span>

                    <span v-if="pill.type === 'city'" class="pill-count">{{ pill.children.length }}</span>

                    <span v-if="pill.type === 'city' && isCitySelected(pill.id)" class="selected-indicator">✓</span>

                </button>

                <transition name="city-child-list">

                    <div

                        v-if="activeCityPill"

                        class="city-children-wrap"

                    >

                        <div class="city-children-title">Branches in {{ activeCityPill.label }}</div>

                        <button

                            v-for="child in activeCityPill.children"

                            :key="`city_child_${child.value}`"

                            type="button"

                            class="city-child-btn"

                            :class="{ active: isBranchSelected(child.value) }"

                            @click="selectCityBranch(activeCityPill, child)"

                        >

                            {{ child.text }}

                        </button>

                        <div v-if="activeCityPill.children.length === 0" class="city-children-empty">

                            No branches available

                        </div>

                    </div>

                </transition>

            </div>

            <div class="form-content-wrapper flex-grow-1 position-relative">

                <button class="close-btn" @click="show = false">

                    <iconify-icon icon="lucide:x"></iconify-icon>

                </button>

                <div class="search-sections-wrap">

                    <div v-for="section in visibleSearchSections" :key="`modal_${section.id}`" class="search-section-card">

                        <div class="search-section-title">{{ section.title }}</div>

                        <div class="row g-4">

                    <template v-for="field in section.fields" :key="field.id">

                        <div class="col-md-6 mt-3" :class="{ 'sheet-date-col': isDateField(field.id) }">

                            <label v-if="field.id === 'inactive_sales'" class="form-label-custom d-flex align-items-center gap-2">

                                <span>{{ field.label }}</span>

                                <button

                                    type="button"

                                    class="inactive-all-btn"

                                    :class="{ 'inactive-all-btn--on': inactiveAllSelected }"

                                    :aria-pressed="inactiveAllSelected"

                                    title="Search the leads of every inactive user"

                                    @click.stop.prevent="toggleInactiveAll"

                                    @mousedown.stop

                                >

                                    <iconify-icon :icon="inactiveAllSelected ? 'lucide:check' : 'lucide:users'"></iconify-icon>

                                    All Inactive

                                </button>

                            </label>

                            <label v-else class="form-label-custom">{{ field.label }}</label>

                            <button

                                v-if="isDateField(field.id)"

                                type="button"

                                class="custom-date-trigger"

                                @click.stop="openDatePicker(field.id, $event)"

                            >

                                <span>{{ dateFieldDisplay(field.id) }}</span>

                                <iconify-icon icon="lucide:calendar-days" />

                            </button>

                            <div v-else-if="isMobileSheet && isSheetChipField(field)" class="sheet-chip-row">
                                <button
                                    v-for="opt in sheetChipOptions(field)"
                                    :key="`${field.id}-${opt.value}`"
                                    type="button"
                                    class="sheet-chip"
                                    :class="{ 'is-on': form[field.formKey] === opt.value }"
                                    @click="toggleSheetChip(field, opt.value)"
                                >{{ opt.text }}</button>
                            </div>
                            <div v-else-if="isMobileSheet && field.id === 'budget_from'" class="sheet-budget">
                                <label class="sheet-budget__box">
                                    <span>Minimum</span>
                                    <input
                                        :value="form.budgetFrom"
                                        inputmode="numeric"
                                        class="sheet-budget__input"
                                        placeholder="AED 0"
                                        @input="(e) => setBudgetValue('budgetFrom', e.target.value)"
                                    />
                                </label>
                                <label class="sheet-budget__box">
                                    <span>Maximum</span>
                                    <input
                                        :value="form.budgetTo"
                                        inputmode="numeric"
                                        class="sheet-budget__input"
                                        placeholder="AED 0"
                                        @input="(e) => setBudgetValue('budgetTo', e.target.value)"
                                    />
                                </label>
                            </div>
                            <div

                                v-else-if="field.id === 'budget_from'"

                                ref="budgetTriggerRef"

                                class="budget-field-wrap"

                            >

                                <button

                                    type="button"

                                    class="custom-date-trigger"

                                    @click.stop="toggleBudgetDropdown"

                                >

                                    <span>{{ budgetDisplay }}</span>

                                    <iconify-icon icon="lucide:chevron-down" />

                                </button>

                            </div>

                            <v-select

                                v-else-if="field.id === 'purpose_purchase' && form.leadType !== 'rent'"

                                v-model="form[field.formKey]"

                                :options="field.options"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select'"

                                :clearable="hasValue(form[field.formKey])"

                                append-to-body

                                class="custom-v-select"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <CrmPhoneInput

                                v-else-if="field.type === 'text' && field.id === 'work_phone'"

                                v-model="form[field.formKey]"

                                :placeholder="field.placeholder || 'Enter Phone'"

                            />

                            <LeadSearchPhoneField

                                v-else-if="field.id === 'country_code'"

                                v-model:country="form.countryCode"

                                country-only

                                show-country

                                placeholder="e.g. +971 (comma for several)"

                            />

                            <b-form-input

                                v-else-if="field.type === 'text' && field.id !== 'budget_to'"

                                v-model="form[field.formKey]"

                                :placeholder="field.placeholder"

                                class="custom-input"

                            />

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'location'"

                                v-model="form.areaId"

                                :options="areaOptions"

                                :reduce="area => area.id"

                                label="name"

                                placeholder="Select area"

                                :clearable="hasValue(form.areaId)"

                                append-to-body

                                class="custom-v-select"

                                @open="loadAreas"

                                :loading="loadingAreas"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <div class="location-option">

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

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'property_type'"

                                v-model="form.propertyType"

                                :options="propertyTypeOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Select Property Type"

                                :clearable="hasValue(form.propertyType)"

                                append-to-body

                                class="custom-v-select"

                                @open="loadPropertyTypes"

                                :loading="loadingPropertyTypes"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'stage'"

                                v-model="form.stageId"

                                :options="stageOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select Stage'"

                                :clearable="hasValue(form.stageId)"

                                append-to-body

                                class="custom-v-select"

                                @open="loadStages"

                                :loading="loadingStages"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'responsible_person'"

                                v-model="form.responsible"

                                :options="personOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Search name, email, or phone"

                                multiple

                                :close-on-select="false"

                                :clearable="hasValue(form.responsible)"

                                append-to-body

                                class="custom-v-select lead-search-rp-select lead-rp-multi"

                                @click.stop

                                @mousedown.stop

                                @open="loadResponsiblePersons"

                                @search="onResponsiblePersonSearch"

                                :clear-search-on-select="false"

                                :filterable="false"

                                :loading="loadingResponsiblePersons"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <div v-if="option.value == null" class="lead-rp-opt-placeholder text-muted">

                                        Select Person

                                    </div>

                                    <div v-else class="lead-rp-opt d-flex align-items-center gap-2">

                                        <img

                                            :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR"

                                            alt=""

                                            class="lead-rp-opt-avatar"

                                        />

                                        <div class="lead-rp-opt-info min-w-0 flex-grow-1">

                                            <div class="lead-rp-opt-name-row d-flex align-items-center flex-wrap gap-1">

                                                <span class="user-item-name">{{ option.text }}</span>

                                                <span v-if="option.role_name" class="user-position-badge">{{ option.role_name }}</span>

                                            </div>

                                            <div class="user-item-meta-line">

                                                <span class="meta-value">{{ option.parent_name }}</span>

                                                <span v-if="option.branch_name" class="meta-divider">|</span>

                                                <span v-if="option.branch_name" class="meta-value">{{ option.branch_name }}</span>

                                            </div>

                                        </div>

                                    </div>

                                </template>

                                <template #selected-option="option">

                                    <div v-if="!option || option.value == null" class="lead-rp-opt-placeholder text-muted">

                                        Select Person

                                    </div>

                                    <span v-else class="lead-rp-chip">

                                        <img :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR" alt="" />

                                        <span>{{ option.text }}</span>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && USER_PICKER_FIELD_IDS.includes(field.id)"

                                v-model="form[field.formKey]"

                                :options="creatorOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Search name, email, or phone"

                                multiple

                                :close-on-select="false"

                                :clearable="hasValue(form[field.formKey])"

                                append-to-body

                                class="custom-v-select lead-search-rp-select lead-rp-multi"

                                @click.stop

                                @mousedown.stop

                                @open="loadCreators"

                                @search="onCreatorSearch"

                                :clear-search-on-select="false"

                                :filterable="false"

                                :loading="loadingCreators"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <div class="lead-rp-opt d-flex align-items-center gap-2">

                                        <img

                                            :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR"

                                            alt=""

                                            class="lead-rp-opt-avatar"

                                        />

                                        <div class="lead-rp-opt-info min-w-0 flex-grow-1">

                                            <div class="lead-rp-opt-name-row d-flex align-items-center flex-wrap gap-1">

                                                <span class="user-item-name">{{ option.text }}</span>

                                                <span v-if="option.role_name" class="user-position-badge">{{ option.role_name }}</span>

                                            </div>

                                            <div class="user-item-meta-line">

                                                <span class="meta-value">{{ option.parent_name }}</span>

                                                <span v-if="option.branch_name" class="meta-divider">|</span>

                                                <span v-if="option.branch_name" class="meta-value">{{ option.branch_name }}</span>

                                            </div>

                                        </div>

                                    </div>

                                </template>

                                <template #selected-option="option">

                                    <span class="lead-rp-chip">

                                        <img :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR" alt="" />

                                        <span>{{ option.text }}</span>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'inactive_sales'"

                                :model-value="inactiveSalesPickedIds"

                                @update:model-value="setInactiveSalesPicked"

                                deselect-from-dropdown

                                :placeholder="inactiveAllSelected ? 'All inactive selected' : 'Search inactive sales'"

                                :options="inactiveSalesOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                multiple

                                :close-on-select="false"

                                :clearable="inactiveSalesPickedIds.length > 0"

                                append-to-body

                                class="custom-v-select lead-search-rp-select lead-rp-multi"

                                @click.stop

                                @mousedown.stop

                                @open="loadInactiveSales()"

                                :loading="loadingInactiveSales"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #no-options>

                                    No inactive sales

                                </template>

                                <template #option="option">

                                    <div class="lead-rp-opt d-flex align-items-center gap-2">

                                        <img

                                            :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR"

                                            alt=""

                                            class="lead-rp-opt-avatar"

                                        />

                                        <div class="lead-rp-opt-info min-w-0 flex-grow-1">

                                            <div class="lead-rp-opt-name-row d-flex align-items-center flex-wrap gap-1">

                                                <span class="user-item-name">{{ option.text }}</span>

                                            </div>

                                            <div v-if="option.parent_name" class="user-item-meta-line">

                                                <span class="meta-value">{{ option.parent_name }}</span>

                                            </div>

                                        </div>

                                        <!-- Picked: clicking it again removes it (deselect-from-dropdown). -->
                                        <iconify-icon

                                            v-if="inactiveSalesPickedIds.includes(option.value)"

                                            icon="lucide:check"

                                            class="inactive-picked-check flex-shrink-0"

                                        ></iconify-icon>

                                    </div>

                                </template>

                                <template #selected-option="option">

                                    <span class="lead-rp-chip">

                                        <img :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR" alt="" />

                                        <span>{{ option.text }}</span>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'team'"

                                v-model="form.team"

                                :options="computedTeamOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select Team'"

                                multiple

                                :close-on-select="false"

                                :clearable="hasValue(form.team)"

                                append-to-body

                                class="custom-v-select lead-search-rp-select lead-rp-multi"

                                @click.stop

                                @mousedown.stop

                                @open="loadTeams"

                                :loading="loadingTeams"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <div v-if="option.value == null" class="lead-rp-opt-placeholder text-muted">

                                        Select Team

                                    </div>

                                    <div v-else class="lead-rp-opt d-flex align-items-center gap-2">

                                        <img

                                            :src="option.avatar || DEFAULT_TEAM_AVATAR"

                                            alt=""

                                            class="lead-rp-opt-avatar"

                                        />

                                        <div class="lead-rp-opt-info min-w-0 flex-grow-1">

                                            <div class="lead-rp-opt-name-row d-flex align-items-center flex-wrap gap-1">

                                                <span class="user-item-name">{{ option.text }}</span>

                                                <span v-if="option.role_name" class="user-position-badge">{{ option.role_name }}</span>

                                            </div>

                                            <div class="user-item-meta-line">

                                                <span v-if="option.parent_name" class="meta-value">{{ option.parent_name }}</span>

                                                <span v-if="option.parent_name && option.branch_name" class="meta-divider">|</span>

                                                <span v-if="option.branch_name" class="meta-value">{{ option.branch_name }}</span>

                                                <span v-if="!option.parent_name && !option.branch_name && option.team_size" class="meta-value">{{ option.team_size }} members</span>

                                            </div>

                                        </div>

                                    </div>

                                </template>

                                <template #selected-option="option">

                                    <div v-if="!option || option.value == null" class="lead-rp-opt-placeholder text-muted">

                                        Select Team

                                    </div>

                                    <span v-else class="lead-rp-chip">

                                        <img :src="option.avatar || DEFAULT_TEAM_AVATAR" alt="" />

                                        <span>{{ option.text }}</span>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'office'"

                                v-model="form.office"

                                :options="branchSelectOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select Branches'"

                                :clearable="form.office && form.office.length > 0"

                                append-to-body

                                multiple

                                class="custom-v-select office-multi-select"

                                @update:model-value="handleOfficeChange"

                                @click.stop

                                @mousedown.stop

                                @open="loadOffices"

                                :loading="loadingOffices"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'lead_branch_source'"

                                v-model="form.branchSource"

                                :options="branchSourceOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Select Branch Source"

                                :clearable="hasValue(form.branchSource)"

                                append-to-body

                                class="custom-v-select"

                                @open="loadBranchSources"

                                :loading="loadingBranchSources"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'source'"

                                v-model="form.source"

                                :options="sourceSelectOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Search & select sources"

                                :clearable="hasValue(form.source)"

                                :filter-by="sourceFilterBy"

                                multiple

                                :close-on-select="false"

                                append-to-body

                                class="custom-v-select office-multi-select"

                                @click.stop

                                @mousedown.stop

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <span :class="option.isChild ? ['source-opt', 'source-opt--child', { 'source-opt--grandchild': option.isGrandChild }] : 'source-opt source-opt--parent'">{{ option.text }}</span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id !== 'office' && field.id !== 'responsible_person' && field.id !== 'inactive_sales' && !USER_PICKER_FIELD_IDS.includes(field.id) && field.id !== 'team' && field.id !== 'stage' && field.id !== 'location' && field.id !== 'property_type' && field.id !== 'lead_branch_source' && field.id !== 'source'"

                                v-model="form[field.formKey]"

                                :options="field.options"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select'"

                                :clearable="hasValue(form[field.formKey])"

                                append-to-body

                                class="custom-v-select"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>




                        </div>

                    </template>

                        </div>

                    </div>

                </div>

                <div class="search-modal-footer d-flex align-items-center justify-content-end mt-3 pt-4">
                    <div class="search-modal-footer__actions d-flex gap-3">

                        <button class="btn-reset" :disabled="searching" @click="resetForm">Reset</button>

                        <button class="btn-search" :disabled="searching" @click="applySearch">

                            <iconify-icon v-if="searching" icon="lucide:loader-2" class="btn-search-spinner" />

                            <span>{{ searching ? 'Searching…' : 'Search' }}</span>

                        </button>

                    </div>

                </div>

            </div>

        </div>

        </div>

    </b-modal>



    <!-- Dropdown mode: panel under search input -->

    <div v-else class="lead-search-dropdown-panel" :class="{ 'lead-search-dropdown-panel--sheet': isMobileSheet, 'lead-search--desk': !isMobileSheet }">

        <header v-if="isMobileSheet" class="lead-search-sheet-header">
            <button type="button" class="lead-search-sheet-back" aria-label="Close filters" @click="emit('update:modelValue', false)">
                <iconify-icon icon="lucide:chevron-left"></iconify-icon>
            </button>
            <p class="lead-search-sheet-title">Search Filter</p>
            <button type="button" class="lead-search-sheet-clear" :disabled="searching" @click="resetForm">Clear</button>
        </header>


        <div v-if="!isMobileSheet" class="lead-search-desk-head">
            <div class="lead-search-desk-head__copy">
                <p class="lead-search-desk-title">Search Filter</p>
                <p class="lead-search-desk-sub">Use filters to refine your search results.</p>
            </div>
            <button type="button" class="lead-search-desk-close" aria-label="Close" @click="emit('update:modelValue', false)">
                <iconify-icon icon="lucide:x"></iconify-icon>
            </button>
        </div>

        <div class="lead-search-container d-flex" :class="{ 'lead-search-container--sheet': isMobileSheet }">

            <div class="sidebar-pills p-4 d-flex flex-column gap-3 border-end">

                <button

                    v-for="pill in sidebarPills"

                    :key="pill.id"

                    class="pill-btn"

                    :class="{ 'active': activePill === pill.id }"

                    @click="handleSidebarPillClick(pill)"

                >

                    <span>{{ pill.label }}</span>

                    <span v-if="pill.type === 'city'" class="pill-count">{{ pill.children.length }}</span>

                    <span v-if="pill.type === 'city' && isCitySelected(pill.id)" class="selected-indicator">✓</span>

                </button>

                <transition name="city-child-list">

                    <div

                        v-if="activeCityPill"

                        class="city-children-wrap"

                    >

                        <div class="city-children-title">Branches in {{ activeCityPill.label }}</div>

                        <button

                            v-for="child in activeCityPill.children"

                            :key="`city_child_dropdown_${child.value}`"

                            type="button"

                            class="city-child-btn"

                            :class="{ active: isBranchSelected(child.value) }"

                            @click="selectCityBranch(activeCityPill, child)"

                        >

                            {{ child.text }}

                        </button>

                        <div v-if="activeCityPill.children.length === 0" class="city-children-empty">

                            No branches available

                        </div>

                    </div>

                </transition>

            </div>

            <div class="form-content-wrapper flex-grow-1 position-relative">

                <button v-if="!isMobileSheet" class="close-btn" @click="emit('update:modelValue', false)">

                    <iconify-icon icon="lucide:x"></iconify-icon>

                </button>

                <div class="search-sections-wrap">

                    <div v-if="isMobileSheet" id="lead-search-mobile-chips" class="lead-search-sheet-chips"></div>

                    <div v-for="section in visibleSearchSections" :key="`dropdown_${section.id}`" class="search-section-card" :class="`search-section-card--${section.id}`">

                        <div class="search-section-title">{{ section.title }}</div>

                        <div class="row g-4">

                    <template v-for="field in section.fields" :key="field.id">

                        <div class="col-md-6 mt-3" :class="{ 'sheet-date-col': isDateField(field.id) }">

                            <label v-if="field.id === 'inactive_sales'" class="form-label-custom d-flex align-items-center gap-2">

                                <span>{{ field.label }}</span>

                                <button

                                    type="button"

                                    class="inactive-all-btn"

                                    :class="{ 'inactive-all-btn--on': inactiveAllSelected }"

                                    :aria-pressed="inactiveAllSelected"

                                    title="Search the leads of every inactive user"

                                    @click.stop.prevent="toggleInactiveAll"

                                    @mousedown.stop

                                >

                                    <iconify-icon :icon="inactiveAllSelected ? 'lucide:check' : 'lucide:users'"></iconify-icon>

                                    All Inactive

                                </button>

                            </label>

                            <label v-else class="form-label-custom">{{ field.label }}</label>

                            <button

                                v-if="isDateField(field.id)"

                                type="button"

                                class="custom-date-trigger"

                                @click.stop="openDatePicker(field.id, $event)"

                            >

                                <span>{{ dateFieldDisplay(field.id) }}</span>

                                <iconify-icon icon="lucide:calendar-days" />

                            </button>

                            <div v-else-if="isMobileSheet && isSheetChipField(field)" class="sheet-chip-row">
                                <button
                                    v-for="opt in sheetChipOptions(field)"
                                    :key="`${field.id}-${opt.value}`"
                                    type="button"
                                    class="sheet-chip"
                                    :class="{ 'is-on': form[field.formKey] === opt.value }"
                                    @click="toggleSheetChip(field, opt.value)"
                                >{{ opt.text }}</button>
                            </div>
                            <div v-else-if="isMobileSheet && field.id === 'budget_from'" class="sheet-budget">
                                <label class="sheet-budget__box">
                                    <span>Minimum</span>
                                    <input
                                        :value="form.budgetFrom"
                                        inputmode="numeric"
                                        class="sheet-budget__input"
                                        placeholder="AED 0"
                                        @input="(e) => setBudgetValue('budgetFrom', e.target.value)"
                                    />
                                </label>
                                <label class="sheet-budget__box">
                                    <span>Maximum</span>
                                    <input
                                        :value="form.budgetTo"
                                        inputmode="numeric"
                                        class="sheet-budget__input"
                                        placeholder="AED 0"
                                        @input="(e) => setBudgetValue('budgetTo', e.target.value)"
                                    />
                                </label>
                            </div>
                            <div

                                v-else-if="field.id === 'budget_from'"

                                ref="budgetTriggerRef"

                                class="budget-field-wrap"

                            >

                                <button

                                    type="button"

                                    class="custom-date-trigger"

                                    @click.stop="toggleBudgetDropdown"

                                >

                                    <span>{{ budgetDisplay }}</span>

                                    <iconify-icon icon="lucide:chevron-down" />

                                </button>

                            </div>

                            <v-select

                                v-else-if="field.id === 'purpose_purchase' && form.leadType !== 'rent'"

                                v-model="form[field.formKey]"

                                :options="field.options"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select'"

                                :clearable="hasValue(form[field.formKey])"

                                append-to-body

                                class="custom-v-select"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <CrmPhoneInput

                                v-else-if="field.type === 'text' && field.id === 'work_phone'"

                                v-model="form[field.formKey]"

                                :placeholder="field.placeholder || 'Enter Phone'"

                            />

                            <LeadSearchPhoneField

                                v-else-if="field.id === 'country_code'"

                                v-model:country="form.countryCode"

                                country-only

                                show-country

                                placeholder="e.g. +971 (comma for several)"

                            />

                            <b-form-input

                                v-else-if="field.type === 'text' && field.id !== 'budget_to'"

                                v-model="form[field.formKey]"

                                :placeholder="field.placeholder"

                                class="custom-input"

                            />

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'location'"

                                v-model="form.areaId"

                                :options="areaOptions"

                                :reduce="area => area.id"

                                label="name"

                                placeholder="Select area"

                                :clearable="hasValue(form.areaId)"

                                append-to-body

                                class="custom-v-select"

                                @open="loadAreas"

                                :loading="loadingAreas"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <div class="location-option">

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

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'property_type'"

                                v-model="form.propertyType"

                                :options="propertyTypeOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Select Property Type"

                                :clearable="hasValue(form.propertyType)"

                                append-to-body

                                class="custom-v-select"

                                @open="loadPropertyTypes"

                                :loading="loadingPropertyTypes"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'stage'"

                                v-model="form.stageId"

                                :options="stageOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select Stage'"

                                :clearable="hasValue(form.stageId)"

                                append-to-body

                                class="custom-v-select"

                                @open="loadStages"

                                :loading="loadingStages"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'responsible_person'"

                                v-model="form.responsible"

                                :options="personOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Search name, email, or phone"

                                multiple

                                :close-on-select="false"

                                :clearable="hasValue(form.responsible)"

                                append-to-body

                                class="custom-v-select lead-search-rp-select lead-rp-multi"

                                @click.stop

                                @mousedown.stop

                                @open="loadResponsiblePersons"

                                @search="onResponsiblePersonSearch"

                                :clear-search-on-select="false"

                                :filterable="false"

                                :loading="loadingResponsiblePersons"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <div v-if="option.value == null" class="lead-rp-opt-placeholder text-muted">

                                        Select Person

                                    </div>

                                    <div v-else class="lead-rp-opt d-flex align-items-center gap-2">

                                        <img

                                            :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR"

                                            alt=""

                                            class="lead-rp-opt-avatar"

                                        />

                                        <div class="lead-rp-opt-info min-w-0 flex-grow-1">

                                            <div class="lead-rp-opt-name-row d-flex align-items-center flex-wrap gap-1">

                                                <span class="user-item-name">{{ option.text }}</span>

                                                <span v-if="option.role_name" class="user-position-badge">{{ option.role_name }}</span>

                                            </div>

                                            <div class="user-item-meta-line">

                                                <span class="meta-value">{{ option.parent_name }}</span>

                                                <span v-if="option.branch_name" class="meta-divider">|</span>

                                                <span v-if="option.branch_name" class="meta-value">{{ option.branch_name }}</span>

                                            </div>

                                        </div>

                                    </div>

                                </template>

                                <template #selected-option="option">

                                    <div v-if="!option || option.value == null" class="lead-rp-opt-placeholder text-muted">

                                        Select Person

                                    </div>

                                    <span v-else class="lead-rp-chip">

                                        <img :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR" alt="" />

                                        <span>{{ option.text }}</span>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && USER_PICKER_FIELD_IDS.includes(field.id)"

                                v-model="form[field.formKey]"

                                :options="creatorOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Search name, email, or phone"

                                multiple

                                :close-on-select="false"

                                :clearable="hasValue(form[field.formKey])"

                                append-to-body

                                class="custom-v-select lead-search-rp-select lead-rp-multi"

                                @click.stop

                                @mousedown.stop

                                @open="loadCreators"

                                @search="onCreatorSearch"

                                :clear-search-on-select="false"

                                :filterable="false"

                                :loading="loadingCreators"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <div class="lead-rp-opt d-flex align-items-center gap-2">

                                        <img

                                            :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR"

                                            alt=""

                                            class="lead-rp-opt-avatar"

                                        />

                                        <div class="lead-rp-opt-info min-w-0 flex-grow-1">

                                            <div class="lead-rp-opt-name-row d-flex align-items-center flex-wrap gap-1">

                                                <span class="user-item-name">{{ option.text }}</span>

                                                <span v-if="option.role_name" class="user-position-badge">{{ option.role_name }}</span>

                                            </div>

                                            <div class="user-item-meta-line">

                                                <span class="meta-value">{{ option.parent_name }}</span>

                                                <span v-if="option.branch_name" class="meta-divider">|</span>

                                                <span v-if="option.branch_name" class="meta-value">{{ option.branch_name }}</span>

                                            </div>

                                        </div>

                                    </div>

                                </template>

                                <template #selected-option="option">

                                    <span class="lead-rp-chip">

                                        <img :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR" alt="" />

                                        <span>{{ option.text }}</span>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'inactive_sales'"

                                :model-value="inactiveSalesPickedIds"

                                @update:model-value="setInactiveSalesPicked"

                                deselect-from-dropdown

                                :placeholder="inactiveAllSelected ? 'All inactive selected' : 'Search inactive sales'"

                                :options="inactiveSalesOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                multiple

                                :close-on-select="false"

                                :clearable="inactiveSalesPickedIds.length > 0"

                                append-to-body

                                class="custom-v-select lead-search-rp-select lead-rp-multi"

                                @click.stop

                                @mousedown.stop

                                @open="loadInactiveSales()"

                                :loading="loadingInactiveSales"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #no-options>

                                    No inactive sales

                                </template>

                                <template #option="option">

                                    <div class="lead-rp-opt d-flex align-items-center gap-2">

                                        <img

                                            :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR"

                                            alt=""

                                            class="lead-rp-opt-avatar"

                                        />

                                        <div class="lead-rp-opt-info min-w-0 flex-grow-1">

                                            <div class="lead-rp-opt-name-row d-flex align-items-center flex-wrap gap-1">

                                                <span class="user-item-name">{{ option.text }}</span>

                                            </div>

                                            <div v-if="option.parent_name" class="user-item-meta-line">

                                                <span class="meta-value">{{ option.parent_name }}</span>

                                            </div>

                                        </div>

                                        <!-- Picked: clicking it again removes it (deselect-from-dropdown). -->
                                        <iconify-icon

                                            v-if="inactiveSalesPickedIds.includes(option.value)"

                                            icon="lucide:check"

                                            class="inactive-picked-check flex-shrink-0"

                                        ></iconify-icon>

                                    </div>

                                </template>

                                <template #selected-option="option">

                                    <span class="lead-rp-chip">

                                        <img :src="option.avatar || DEFAULT_RESPONSIBLE_AVATAR" alt="" />

                                        <span>{{ option.text }}</span>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'team'"

                                v-model="form.team"

                                :options="computedTeamOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select Team'"

                                multiple

                                :close-on-select="false"

                                :clearable="hasValue(form.team)"

                                append-to-body

                                class="custom-v-select lead-search-rp-select lead-rp-multi"

                                @click.stop

                                @mousedown.stop

                                @open="loadTeams"

                                :loading="loadingTeams"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <div v-if="option.value == null" class="lead-rp-opt-placeholder text-muted">

                                        Select Team

                                    </div>

                                    <div v-else class="lead-rp-opt d-flex align-items-center gap-2">

                                        <img

                                            :src="option.avatar || DEFAULT_TEAM_AVATAR"

                                            alt=""

                                            class="lead-rp-opt-avatar"

                                        />

                                        <div class="lead-rp-opt-info min-w-0 flex-grow-1">

                                            <div class="lead-rp-opt-name-row d-flex align-items-center flex-wrap gap-1">

                                                <span class="user-item-name">{{ option.text }}</span>

                                                <span v-if="option.role_name" class="user-position-badge">{{ option.role_name }}</span>

                                            </div>

                                            <div class="user-item-meta-line">

                                                <span v-if="option.parent_name" class="meta-value">{{ option.parent_name }}</span>

                                                <span v-if="option.parent_name && option.branch_name" class="meta-divider">|</span>

                                                <span v-if="option.branch_name" class="meta-value">{{ option.branch_name }}</span>

                                                <span v-if="!option.parent_name && !option.branch_name && option.team_size" class="meta-value">{{ option.team_size }} members</span>

                                            </div>

                                        </div>

                                    </div>

                                </template>

                                <template #selected-option="option">

                                    <div v-if="!option || option.value == null" class="lead-rp-opt-placeholder text-muted">

                                        Select Team

                                    </div>

                                    <span v-else class="lead-rp-chip">

                                        <img :src="option.avatar || DEFAULT_TEAM_AVATAR" alt="" />

                                        <span>{{ option.text }}</span>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'office'"

                                v-model="form.office"

                                :options="branchSelectOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select Branches'"

                                :clearable="form.office && form.office.length > 0"

                                append-to-body

                                multiple

                                class="custom-v-select office-multi-select"

                                @update:model-value="handleOfficeChange"

                                @click.stop

                                @mousedown.stop

                                @open="loadOffices"

                                :loading="loadingOffices"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'lead_branch_source'"

                                v-model="form.branchSource"

                                :options="branchSourceOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Select Branch Source"

                                :clearable="hasValue(form.branchSource)"

                                append-to-body

                                class="custom-v-select"

                                @open="loadBranchSources"

                                :loading="loadingBranchSources"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id === 'source'"

                                v-model="form.source"

                                :options="sourceSelectOptions"

                                :reduce="opt => opt.value"

                                label="text"

                                placeholder="Search & select sources"

                                :clearable="hasValue(form.source)"

                                :filter-by="sourceFilterBy"

                                multiple

                                :close-on-select="false"

                                append-to-body

                                class="custom-v-select office-multi-select"

                                @click.stop

                                @mousedown.stop

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                                <template #option="option">

                                    <span :class="option.isChild ? ['source-opt', 'source-opt--child', { 'source-opt--grandchild': option.isGrandChild }] : 'source-opt source-opt--parent'">{{ option.text }}</span>

                                </template>

                            </v-select>

                            <v-select

                                v-else-if="field.type === 'select' && field.id !== 'office' && field.id !== 'responsible_person' && field.id !== 'inactive_sales' && !USER_PICKER_FIELD_IDS.includes(field.id) && field.id !== 'team' && field.id !== 'stage' && field.id !== 'location' && field.id !== 'property_type' && field.id !== 'lead_branch_source' && field.id !== 'source'"

                                v-model="form[field.formKey]"

                                :options="field.options"

                                :reduce="opt => opt.value"

                                label="text"

                                :placeholder="field.placeholder || 'Select'"

                                :clearable="hasValue(form[field.formKey])"

                                append-to-body

                                class="custom-v-select"

                            >

                                <template #open-indicator="{ attributes }">

                                    <span v-bind="attributes">

                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>

                                    </span>

                                </template>

                            </v-select>



                        </div>

                    </template>

                        </div>

                    </div>

                </div>

                <div class="search-modal-footer d-flex align-items-center justify-content-end mt-3 pt-4">
                    <div class="search-modal-footer__actions d-flex gap-3">

                        <button class="btn-reset" :disabled="searching" @click="resetForm">Reset</button>

                        <button class="btn-search" :disabled="searching" @click="applySearch">

                            <iconify-icon v-if="searching" icon="lucide:loader-2" class="btn-search-spinner" />

                            <span>{{ searching ? 'Searching…' : (isMobileSheet ? 'Apply Filter' : 'Search') }}</span>

                        </button>

                    </div>

                </div>

            </div>

        </div>

    </div>



    <FilterFieldSettingsModal

        v-model="showFilterSettings"

        :initial-selected-lead-ids="selectedLeadFieldIds"

        @apply="onFilterApply"

    />



    <Teleport to="body">

    <div v-if="showDateModal" class="lr-modal-backdrop lead-search-date-backdrop" :class="{ 'lead-search-date--desk': !isMobileSheet }" @click.stop>

        <div class="lr-date-modal">

            <div class="lr-date-left">

                <button

                    v-for="preset in datePresets"

                    :key="preset.value"

                    type="button"

                    class="lr-date-preset"

                    :class="{ active: selectedPreset === preset.value }"

                    @click="selectPresetRange(preset.value)"

                >

                    {{ preset.label }}

                </button>

            </div>



            <div class="lr-date-right">

                <div class="lr-calendar-head">

                    <button type="button" @click="changeMonth(-1)"><iconify-icon icon="lucide:chevron-left" /></button>

                    <div>{{ monthLabel }}</div>

                    <button type="button" @click="changeMonth(1)"><iconify-icon icon="lucide:chevron-right" /></button>

                </div>



                <div class="lr-weekdays">

                    <span v-for="d in weekDays" :key="d">{{ d }}</span>

                </div>



                <div class="lr-calendar-grid">

                    <button

                        v-for="cell in calendarCells"

                        :key="cell.key"

                        type="button"

                        class="lr-day"

                        :class="{

                          muted: !cell.currentMonth,

                          selected: isSelectedDate(cell.date),

                          inrange: isInRange(cell.date)

                        }"

                        @click="pickDate(cell.date)"

                    >

                        {{ cell.day }}

                    </button>

                </div>



                <div class="lr-date-actions large">

                    <button type="button" class="btn-cancel" @click.stop="showDateModal = false">Cancel</button>

                    <button type="button" class="btn-apply" @click.stop="applyDateRange">Apply</button>

                </div>

            </div>

        </div>

    </div>

    </Teleport>



    <Teleport to="body">

        <div

            v-if="showBudgetDropdown"

            ref="budgetDropdownPanelRef"

            class="budget-dropdown budget-dropdown--portal"

            :style="budgetDropdownStyle"

            @click.stop

        >

            <div class="budget-from-to-row">

                <div class="budget-col">

                    <label class="budget-input-label">From</label>

                    <!-- Plain native input, not <b-form-input>: bootstrap-vue-3's BFormInput
                         keeps showing the raw keystroke instead of a reformatted prop value
                         when the update happened in the same tick as its own input event, so
                         the comma formatting from setBudgetValue() never actually rendered. -->
                    <input
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"

                        :value="form.budgetFrom"

                        placeholder="0"

                        class="form-control custom-input budget-dropdown-input"

                        @input="(e) => setBudgetValue('budgetFrom', e.target.value)"

                    />

                </div>

                <div class="budget-col">

                    <label class="budget-input-label">To</label>

                    <input
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"

                        :value="form.budgetTo"

                        placeholder="0"

                        class="form-control custom-input budget-dropdown-input"

                        @input="(e) => setBudgetValue('budgetTo', e.target.value)"

                    />

                </div>

            </div>

        </div>

    </Teleport>

</template>



<script setup>

import { ref, watch, computed, onMounted, onBeforeUnmount, nextTick } from 'vue'

import { Modal } from 'bootstrap'

import { BModal, BFormInput } from 'bootstrap-vue-3'

import vSelect from 'vue-select'

import 'vue-select/dist/vue-select.css'

import FilterFieldSettingsModal from './FilterFieldSettingsModal.vue'

import CrmPhoneInput from '@/components/common/CrmPhoneInput.vue'
import LeadSearchPhoneField from './LeadSearchPhoneField.vue'

import api from '@/plugins/axios'

import { useCache } from '@/composables/useCache'

const { fetchOffices, fetchAreas, fetchPropertyTypes, fetchStages, fetchBranchSources } = useCache()

const areasLoaded = ref(false)

const propertyTypesLoaded = ref(false)

const props = defineProps({

    modelValue: Boolean,

    asDropdown: { type: Boolean, default: false },

    initialActivePill: { type: String, default: undefined },

    hasActiveFilters: { type: Boolean, default: true },

    currentQuery: { type: Object, default: null },

    showTeamFilter: { type: Boolean, default: false },

    searching: { type: Boolean, default: false },

    key: { type: Number, default: 0 },

})



const emit = defineEmits(['update:modelValue', 'search'])



const show = ref(props.modelValue)

const isMobileSheet = ref(
    props.asDropdown && typeof window !== 'undefined' && window.matchMedia('(max-width: 768px)').matches
)
let mobileSheetMedia = null

function syncMobileSheetFlag() {
    isMobileSheet.value = props.asDropdown && window.matchMedia('(max-width: 768px)').matches
}

function onMobileSheetTouchMove(event) {
    const el = event.target
    if (el?.closest?.('.search-sections-wrap, .sidebar-pills, .vs__dropdown-menu, .lead-search-date-backdrop, .budget-dropdown, .lr-date-modal, .modal')) {
        return
    }
    event.preventDefault()
}

function setMobileSheetLock(locked) {
    const root = document.documentElement
    const currently = root.classList.contains('lead-search-sheet-lock')
    if (currently === locked) return
    root.classList.toggle('lead-search-sheet-lock', locked)
    if (locked) {
        document.addEventListener('touchmove', onMobileSheetTouchMove, { passive: false })
    } else {
        document.removeEventListener('touchmove', onMobileSheetTouchMove)
    }
    window.dispatchEvent(new CustomEvent('lead-search-mobile-sheet', { detail: { open: locked } }))
}

function syncDeskScrollLock() {
    const locked = props.asDropdown && props.modelValue && !isMobileSheet.value
    document.documentElement.classList.toggle('lead-search-desk-lock', locked)
}

function syncMobileSheetLock() {
    syncMobileSheetFlag()
    const locked = props.asDropdown && props.modelValue && isMobileSheet.value
    setMobileSheetLock(locked)
    syncDeskScrollLock()
    if (locked) {
        nextTick(() => {
            window.dispatchEvent(new CustomEvent('lead-search-mobile-sheet', { detail: { open: true } }))
        })
    }
}

function onMobileSheetMediaChange() {
    syncMobileSheetLock()
}

const showFilterSettings = ref(false)

const FIELD_STORAGE_KEY = 'selectedLeadFields'

const showDateModal = ref(false)

const showBudgetDropdown = ref(false)

/** Bootstrap's modal focus-trap fights any input Teleported to <body> (the
 *  budget dropdown, the date picker panel) — it forces focus back into the
 *  modal the instant you click/type into them, which reads as the whole
 *  search modal "closing". Suspend the trap while either panel is open,
 *  same fix already used by DateTimePicker.vue for the same problem. */
const bsModalFocusRestore = []

function suspendSearchModalFocusTrap() {
    document.querySelectorAll('.modal.show').forEach((el) => {
        const inst = Modal.getInstance(el)
        if (!inst?._config || inst._config.focus === false) return
        bsModalFocusRestore.push({ inst, focus: inst._config.focus })
        inst._config.focus = false
    })
}

function restoreSearchModalFocusTrap() {
    bsModalFocusRestore.forEach(({ inst, focus }) => {
        if (inst?._config) inst._config.focus = focus
    })
    bsModalFocusRestore.length = 0
}

watch([showBudgetDropdown, showDateModal], ([budgetOpen, dateOpen], [prevBudgetOpen, prevDateOpen] = []) => {
    const isOpen = budgetOpen || dateOpen
    const wasOpen = prevBudgetOpen || prevDateOpen
    if (isOpen && !wasOpen) {
        suspendSearchModalFocusTrap()
    } else if (!isOpen && wasOpen) {
        restoreSearchModalFocusTrap()
    }
})

const budgetTriggerRef = ref(null)

const budgetDropdownPanelRef = ref(null)

const budgetDropdownStyle = ref({})

const selectedLeadFieldIds = ref(['lead_name','first_name',  'created_on', 'assigned_on', 'work_phone', 'country_code', 'integration_id', 'responsible_person', 'office', 'email', 'source', 'lead_branch_source', 'team','stage','quality_status', 'interaction_result'])

const activePill = ref(props.initialActivePill || 'leads-in-progress')

const officeOptions = ref([])

const allResponsiblePersons = ref([])

const pinnedResponsiblePersons = ref([])

const allTeams = ref([])

/** Avoid team watcher re-fetch when responsible selection sets team + branch */

const syncingFromResponsible = ref(false)

/** While true, the form is being populated from `props.currentQuery` (modal-open restore).

 *  Cascade watchers (responsible → team → office, team → office, etc.) skip themselves so

 *  they don't re-fetch options and prune the just-hydrated values. */

const hydratingFromQuery = ref(false)

const selectedOffice = ref(null)

const selectedPillType = ref(null)

const validationErrors = ref({})



// حالات التحميل لكل سيلكت

const loadingAreas = ref(false)

const loadingPropertyTypes = ref(false)

const loadingStages = ref(false)

const loadingResponsiblePersons = ref(false)

const loadingTeams = ref(false)

const loadingOffices = ref(false)

const loadingBranchSources = ref(false)



// دوال التحميل لكل سيلكت مع إمكانية Force Refresh

async function loadAreas(force = false) {

    if (!force && areaOptions.value.length > 0) return

    loadingAreas.value = true

    try {

        const data = await fetchAreas()

        areaOptions.value = data || []

        areasLoaded.value = true

    } catch (error) {

        console.error('Error loading areas:', error)

    } finally {

        loadingAreas.value = false

    }

}



async function loadPropertyTypes(force = false) {

    if (!force && propertyTypeOptions.value.length > 0) return

    loadingPropertyTypes.value = true

    try {

        const data = await fetchPropertyTypes()

        propertyTypeOptions.value = data || []

        propertyTypesLoaded.value = true

    } catch (error) {

        console.error('Error loading property types:', error)

    } finally {

        loadingPropertyTypes.value = false

    }

}



async function loadStages(force = false) {

    if (!force && stageOptions.value.length > 0) return

    loadingStages.value = true

    try {

        const data = await fetchStages()

        stageOptions.value = data || []

    } catch (error) {

        console.error('Error loading stages:', error)

    } finally {

        loadingStages.value = false

    }

}



async function loadResponsiblePersons(force = false) {

    if (!force && allResponsiblePersons.value.length > 0 && !loadingResponsiblePersons.value) return

    loadingResponsiblePersons.value = true

    try {

        await fetchResponsiblePersonsWithFilter()

    } catch (error) {

        console.error('Error loading responsible persons:', error)

    } finally {

        loadingResponsiblePersons.value = false

    }

}



async function loadTeams(force = false) {

    if (!force && allTeams.value.length > 0 && !loadingTeams.value) return

    loadingTeams.value = true

    try {

        await fetchTeamsWithFilter()

    } catch (error) {

        console.error('Error loading teams:', error)

    } finally {

        loadingTeams.value = false

    }

}



async function loadOffices(force = false) {

    if (!force && officeOptions.value.length > 0) return

    loadingOffices.value = true

    try {

        const data = await fetchOffices()

        officeOptions.value = data || []

    } catch (error) {

        console.error('Error loading offices:', error)

    } finally {

        loadingOffices.value = false

    }

}



async function loadBranchSources(force = false) {

    if (!force && branchSourceOptions.value.length > 0) return

    loadingBranchSources.value = true

    try {

        const data = await fetchBranchSources()

        branchSourceOptions.value = data || []

    } catch (error) {

        console.error('Error loading branch sources:', error)

    } finally {

        loadingBranchSources.value = false

    }

}



watch(() => props.key, () => {

    console.log('Modal key changed, reloading saved fields')

    if (show.value) {

        restoreSavedFields()

        nextTick(() => {

            const sections = visibleSearchSections.value

            console.log('Sections after key change:', sections.length)

        })

    }

})



const normalizeOfficeId = (value) => {

    if (value === null || value === undefined || value === '') return null

    const numeric = Number(value)

    return Number.isNaN(numeric) ? String(value) : numeric

}



const normalizeOfficeSelection = (value) => {

    const values = Array.isArray(value) ? value : [value]

    const normalized = values

        .flatMap((item) => {

            if (typeof item === 'string' && item.includes(',')) {

                return item.split(',').map(part => part.trim()).filter(Boolean)

            }

            return [item]

        })

        .map(normalizeOfficeId)

        .filter(item => item !== null)



    return [...new Set(normalized)]

}



/** Branch office id for a team row (API may send office_id or admin_parent_id). */

function teamBranchId(team) {

    if (!team) return null

    return normalizeOfficeId(team.office_id ?? team.admin_parent_id ?? null)

}



function pruneTeamAndResponsible() {

    const teamOpts = computedTeamOptions.value.filter((o) => o.value != null)

    const selectedTeamIds = normalizeResponsibleIds(form.value.team)

    const validTeamIds = selectedTeamIds.filter((id) => teamOpts.some((o) => Number(o.value) === id))

    if (teamOpts.length && validTeamIds.length !== selectedTeamIds.length) {

        form.value.team = validTeamIds

    }

    // Keep people the user already picked. The dropdown only holds the current
    // search page, so a chosen person is often missing from that page.

}



// Helper functions for branch selection

const isBranchSelected = (branchValue) => {

    if (!form.value.office) return false

    const normalizedBranch = normalizeOfficeId(branchValue)

    const selected = normalizeOfficeSelection(form.value.office)

    if (Array.isArray(form.value.office)) {

        return selected.includes(normalizedBranch)

    }

    return normalizeOfficeId(form.value.office) === normalizedBranch

}



const isCitySelected = (cityId) => {

    if (!form.value.office || !Array.isArray(form.value.office)) return false

    const cityPill = sidebarPills.value.find(p => p.id === cityId)

    if (!cityPill) return false

    const selected = normalizeOfficeSelection(form.value.office)

    return cityPill.children.some(child => selected.includes(normalizeOfficeId(child.value)))

}



// Handle office / branch change — refresh API lists, then drop team/responsible if incompatible

const handleOfficeChange = async (newOffice) => {

     if (hydratingFromQuery.value) return

    console.log('Office changed to:', newOffice)

    const normalizedOffices = normalizeOfficeSelection(newOffice)

    form.value.office = normalizedOffices



    if (normalizedOffices.length) {

        selectedOffice.value = [...normalizedOffices]

    } else {

        selectedOffice.value = null

    }



    await Promise.all([

        fetchResponsiblePersonsWithFilter(),

        fetchTeamsWithFilter()

    ])

    await nextTick()

    pruneTeamAndResponsible()

}



const queryToFormKeys = {

    lead_name: 'leadName',

    first_name: 'firstName',

    responsible_person_id: 'responsible',

    inactive_person_id: 'inactiveSales',

    added_by: 'createdBy',

    modified_by: 'modifiedBy',

    created_at: 'createdOn',

    created_from: 'createdFrom',    

    created_to: 'createdTo',

    assigned_at: 'assignedOn',

    assigned_from: 'assignedFrom',

    assigned_to: 'assignedTo',

    modified_at: 'modifiedOn',

    modified_from: 'modifiedFrom',

    modified_to: 'modifiedTo',

    lead_branch_source: 'branchSource',

    work_phone: 'workPhone',

    integration_id: 'integrationId',

    country_code: 'countryCode',

    email: 'email',

    bedrooms: 'bedrooms',

    search: 'search',

    source: 'source',

    source_website: 'sourceWebsite',
     source_portal: 'sourcePortal',
    source_whatsapp: 'sourceWhatsapp', 
    interaction_result: 'interactionResult',

    status_lead: 'qualityStatus',

    why_lost_lead: 'qualityStatus',

    team_id: 'team',

    office_branch: 'office',

    lead_type: 'leadType',

    has_duplicate: 'hasDuplicate',
    has_blacklist: 'hasBlacklist',

    property_status: 'propertyStatus',

    budget_from: 'budgetFrom',

    budget_to: 'budgetTo',

    area_id: 'areaId',

     property_type_id: 'propertyType'

}



/**
 * Rebuild the one Source multi-select from a saved query. `source` may be one value or
 * several, parents or children; older queries also kept children under source_website /
 * source_portal / source_whatsapp — fold them all into form.source.
 */
function normalizeSourceWebsiteForm(next) {
    // Map any saved spelling to the option's exact value (case-insensitive), plus the
    // legacy website keys from older saved searches.
    const canonical = (value) => {
        const v = String(value).toLowerCase()
        if (v === 'allproperties') return 'Allproperties.ae'
        if (v === 'oiaproperties') return 'Oiaproperties.com'
        const match = sourceSelectOptions.value.find(o => String(o.value).toLowerCase() === v)
        return match ? match.value : value
    }

    const values = [
        ...toCleanArray(next.source),
        ...toCleanArray(next.sourceWebsite),
        ...toCleanArray(next.sourcePortal),
        ...toCleanArray(next.sourceWhatsapp),
    ].map(canonical)

    next.source = [...new Set(values)]
    next.sourceWebsite = []
    next.sourcePortal = []
    next.sourceWhatsapp = []
}
async function loadAllSelectDataForCurrentForm() {
    const promises = []
    if (form.value.areaId) promises.push(loadAreas())
    if (form.value.propertyType) promises.push(loadPropertyTypes())
    if (hasValue(form.value.responsible)) promises.push(loadResponsiblePersons())
    if (hasValue(form.value.inactiveSales)) promises.push(loadInactiveSales())
    if (hasValue(form.value.createdBy) || hasValue(form.value.modifiedBy)) promises.push(loadCreators())
    if (hasValue(form.value.team)) promises.push(loadTeams())
    if (form.value.office?.length) promises.push(loadOffices())
    if (form.value.branchSource) promises.push(loadBranchSources())
    if (promises.length) await Promise.all(promises)
}

function syncFormFromQuery(query) {
    if (!query || typeof query !== 'object' || Object.keys(query).length === 0) {
        resetFormValues()
        return
    }
    hydratingFromQuery.value = true
    const next = {
        search: '',
        id: '',
        firstName: '',
        responsible: [],
        inactiveSales: [],
        createdBy: [],
        modifiedBy: [],
        createdOn: '',
        createdFrom: '',
        createdTo: '', 
        assignedOn: '',
        assignedFrom: '',
        assignedTo: '',
        modifiedOn: '',
        modifiedFrom: '',
        modifiedTo: '',
        stageChangedBy: '',
        branchSource: '',
        workPhone: '',
        integrationId: '',
        countryCode: '',
        email: '',
        bedrooms: '',
        leadName: '',
        source: [],
        sourceWebsite: [],
        sourcePortal:[],
         sourceWhatsapp: [],  
        interactionResult: '',
        qualityStatus: '',
        team: [],
        office: [],
        leadType: '',
        hasDuplicate: '',
        hasBlacklist: '',
        propertyStatus: '',
        budgetFrom: '',
        budgetTo: '',
        areaId: '',
        propertyType: ''
    }
    
    Object.keys(queryToFormKeys).forEach(qKey => {
        const formKey = queryToFormKeys[qKey]
        if (query[qKey] !== undefined && query[qKey] !== '') {
            if (formKey === 'office' && query[qKey]) {
                next[formKey] = normalizeOfficeSelection(query[qKey])
            } 
            else if (qKey === 'status_lead') {
                next.qualityStatus = mapApiStatusToFormValue(query[qKey], next.stageId)
            }
            else {
                next[formKey] = query[qKey]
            }
        }
    })
    
    if (query.status_lead !== undefined && query.status_lead !== '') {
        next.qualityStatus = mapApiStatusToFormValue(query.status_lead, next.stageId)
    }

    // source / source_website / source_portal / source_whatsapp were copied above via
    // queryToFormKeys — rebuild the multi-select parents + children from all of them.
    normalizeSourceWebsiteForm(next)
    
    if (next.createdFrom || next.createdTo) {
        next.createdOn = 'custom_date'
    } else if (query.created_at) {
        next.createdOn = 'custom_date'
        next.createdFrom = query.created_at
        next.createdTo = query.created_at
    }
    
    if (next.assignedFrom || next.assignedTo) {
        next.assignedOn = 'custom_date'
    } else if (query.assigned_at) {
        next.assignedOn = 'custom_date'
        next.assignedFrom = query.assigned_at
        next.assignedTo = query.assigned_at
    }

    if (next.modifiedFrom || next.modifiedTo) {
        next.modifiedOn = 'custom_date'
    } else if (query.modified_at) {
        next.modifiedOn = 'custom_date'
        next.modifiedFrom = query.modified_at
        next.modifiedTo = query.modified_at
    }
    
    next.budgetFrom = formatBudgetWithCommas(next.budgetFrom)
    next.budgetTo = formatBudgetWithCommas(next.budgetTo)
    
    next.team = normalizeResponsibleIds(next.team)

    next.responsible = normalizeResponsibleIds(next.responsible)

    next.inactiveSales = normalizeInactiveSelection(next.inactiveSales)

    next.createdBy = normalizeResponsibleIds(next.createdBy)

    next.modifiedBy = normalizeResponsibleIds(next.modifiedBy)

    form.value = next

    nextTick(async () => {
        hydratingFromQuery.value = false
        // تحميل بيانات السيلكتات التي لها قيم محددة
        await loadAllSelectDataForCurrentForm()
    })
}



watch(() => props.initialActivePill, (newVal) => {

    console.log('initialActivePill changed:', newVal)

    if (newVal && show.value) {

        activePill.value = newVal

    }

}, { immediate: true })



watch(show, (val) => {

    // Avoid feedback loops with parent v-model / v-show wrappers.
    if (val !== props.modelValue) {
        emit('update:modelValue', val)
    }

    if (val) {

        if (props.initialActivePill) {

            activePill.value = props.initialActivePill

        }

        syncFormFromQuery(props.currentQuery)

    } else {
        // Reused as a toggled dropdown panel (navbar opens/closes it constantly),
        // so a budget/date popup left stuck open by the click-outside bug above
        // would otherwise render already-open — at a stale position — the next
        // time this panel is shown.
        showBudgetDropdown.value = false
        showDateModal.value = false
        removeBudgetDropdownListeners()
    }

})



watch(() => props.hasActiveFilters, (val) => {

    if (!val && show.value) resetFormValues()

})



watch(() => props.currentQuery, (query) => {

    if (show.value) syncFormFromQuery(query)

}, { deep: true })



const displaySavedFieldValues = () => {

    console.log('Currently selected fields:', selectedLeadFieldIds.value)

    console.log('Form values:', form.value)

    

    selectedLeadFieldIds.value.forEach(fieldId => {

        const field = searchFieldsConfig.value.find(f => f.id === fieldId)

        if (field && form.value[field.formKey]) {

            console.log(`${field.label}:`, form.value[field.formKey])

        }

    })

}



watch(() => props.modelValue, async (val) => {
    show.value = val
    if (val) {
        console.log('Modal opening with initialActivePill:', props.initialActivePill)
        if (props.initialActivePill) {
            activePill.value = props.initialActivePill
            console.log('Setting activePill to:', props.initialActivePill)
        }

        await restoreSavedFields()

        if (!props.hasActiveFilters) {
            resetFormValues()
        } else {
            syncFormFromQuery(props.currentQuery)
        }
        
        await loadAllSelectDataForCurrentForm()
    }
})



const normalizeCityText = (value) => String(value || '').toLowerCase().replace(/\s+/g, ' ').trim()



const detectCityKeyFromOffice = (office) => {

    const probes = [

        office?.city,

        office?.city_name,

        office?.branch_source,

        office?.branchSource,

        office?.parent_name,

        office?.parent?.name,

        office?.region,

        office?.office_city,

        office?.text,

        office?.name,

    ]

        .map(normalizeCityText)

        .filter(Boolean)



    const all = probes.join(' | ')

    if (all.includes('dubai')) return 'dubai'

    if (all.includes('abu dhabi') || all.includes('abudhabi') || all.includes('abu-dhabi')) return 'abu-dhabi'

    return ''

}



const cityBranchGroups = computed(() => {

    const options = (officeOptions.value || [])

        .filter(o => o && o.value != null)



    const groups = {

        dubai: { id: 'dubai', label: 'Dubai', options: [] },

        'abu-dhabi': { id: 'abu-dhabi', label: 'Abu Dhabi', options: [] },

    }



    options.forEach((office) => {

        const cityKey = office.cityKey || detectCityKeyFromOffice(office.raw || office)



        if (cityKey === 'dubai') groups.dubai.options.push(office)

        else if (cityKey === 'abu-dhabi') groups['abu-dhabi'].options.push(office)

    })



    return Object.values(groups).filter(group => group.options.length > 0)

})







const activeCityPill = computed(() => {

    return sidebarPills.value.find(p => p.id === activePill.value && p.type === 'city') || null

})



const form = ref({

    search: '',

    id: '',

    firstName: '',

    responsible: [],

    inactiveSales: [],

    createdBy: [],

    modifiedBy: [],

    createdOn: '',

    assignedOn: '',

    stageChangedBy: '',

    assignedFrom: '',

    assignedTo: '',

    modifiedOn: '',

    modifiedFrom: '',

    modifiedTo: '',

    branchSource: '',

    workPhone: '',

    integrationId: '',

    countryCode: '',

    email: '',

    bedrooms: '',

    leadName: '',

    source: [],

    sourceWebsite: [],

    sourcePortal: [],
    sourceWhatsapp: [],  
    
    interactionResult: '',

    qualityStatus: '',

    createdFrom: '',    

    createdTo: '',  

    team: [],

    office: [],

    leadType: '',

    hasDuplicate: '',
    hasBlacklist: '',

    propertyStatus: '',

    budgetFrom: '',

    budgetTo: '',

    areaId: '',

     propertyType: '',

     purposePurchase: '', 

})



const responsiblePersons = ref([])

const branchSourceOptions = ref([])

const stageOptions = ref([])



const DEFAULT_RESPONSIBLE_AVATAR =

    'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQz_em9Ua12dTx64KMpyFSdH1sbuA2Ud5BKxQ&s'



function normalizeResponsibleIds(value) {

    const list = Array.isArray(value) ? value : (value === '' || value == null ? [] : [value])

    return [...new Set(list.map((id) => Number(id)).filter((id) => Number.isFinite(id) && id > 0))]

}



function personToOption(person) {

    return {

        value: person.id,

        text: person.name || `User ${person.id}`,

        avatar: person.avatar,

        role_name: person.role_name,

        parent_name: person.parent_name,

        branch_name: person.branch_name,

    }

}



function rememberResponsiblePeople(people) {

    const ids = normalizeResponsibleIds(form.value.responsible)

    people.forEach((person) => {

        if (!ids.includes(Number(person.id))) return

        if (pinnedResponsiblePersons.value.some((pinned) => Number(pinned.id) === Number(person.id))) return

        pinnedResponsiblePersons.value.push(person)

    })

    pinnedResponsiblePersons.value = pinnedResponsiblePersons.value.filter((person) => ids.includes(Number(person.id)))

}



const personOptions = computed(() => {

    const opts = []

    const seen = new Set()

    const pushPerson = (person) => {

        const id = Number(person?.id ?? person?.value)

        if (!Number.isFinite(id) || seen.has(id)) return

        seen.add(id)

        opts.push(personToOption(person.id != null ? person : { ...person, id: person.value, name: person.text }))

    }

    pinnedResponsiblePersons.value.forEach(pushPerson)

    allResponsiblePersons.value.forEach(pushPerson)

    return opts

})



const computedTeamOptions = computed(() => {

    const opts = []

    let filteredTeams = allTeams.value.filter((t) => t && t.id != null)



    const officeSel = normalizeOfficeSelection(form.value.office || [])

    if (officeSel.length) {

        filteredTeams = filteredTeams.filter((team) => {

            const bid = teamBranchId(team)

            return bid != null && officeSel.includes(bid)

        })

    }



    normalizeResponsibleIds(form.value.team).forEach((selectedId) => {

        if (!filteredTeams.some((t) => Number(t.id) === selectedId)) {

            const missing = allTeams.value.find((t) => Number(t.id) === selectedId)

            if (missing) filteredTeams = [...filteredTeams, missing]

        }

    })



    filteredTeams.forEach((team) => {

        const id = Number(team.id)

        opts.push({

            value: team.id,

            text: team.name,

            avatar: team.avatar,

            role_name: team.role_name || 'Team',

            parent_name: team.parent_name || team.admin_parent_name || '',

            branch_name: team.branch_name || '',

            team_size: team.team_size,

        })

    })



    return opts

})



const branchSelectOptions = computed(() => {

    const fromApi = (officeOptions.value || []).filter((o) => o.value != null)

    const opts = fromApi.map((o) => ({

        value: normalizeOfficeId(o.value),

        text: o.text || `Office ${o.value}`,

        raw: o.raw,

    }))

    const seen = new Set(opts.map((o) => String(o.value)))



    const ensureOptionForBranchId = (branchId) => {

        const nid = normalizeOfficeId(branchId)

        if (nid == null) return

        const key = String(nid)

        if (seen.has(key)) return

        seen.add(key)



        let text = fromApi.find((o) => normalizeOfficeId(o.value) === nid)?.text || null

        if (!text) {

            const team = allTeams.value.find((t) => {

                const bid = teamBranchId(t)

                return bid != null && String(bid) === key

            })

            text = team?.admin_parent_name || null

        }

        if (!text) text = `Branch #${nid}`

        opts.push({ value: nid, text })

    }



    normalizeOfficeSelection(form.value.office || []).forEach(ensureOptionForBranchId)



    return opts

})



const dateOptions = [

    { value: null, text: 'Any Date' }

]



const yesNoOptions = [

    { value: 1, text: 'Yes' },

    { value: 0, text: 'No' }

]



const bedroomsOptions = [

    { value: null, text: 'Any' },

    { value: 1, text: '1' },

    { value: 2, text: '2' },

    { value: 3, text: '3' },

    { value: 4, text: '4+' }

]



const createdOnOptions = [

    { value: null, text: 'Any Date' },

    { value: 'today', text: 'Today' },

    { value: 'yesterday', text: 'Yesterday' },

    { value: 'this_week', text: 'This Week' },

    { value: 'this_month', text: 'This Month' },

    { value: 'current_quarter', text: 'Current Quarter' },

    { value: 'last_7_days', text: 'Last 7 Days' },

    { value: 'last_30_days', text: 'Last 30 Days' },

    { value: 'last_60_days', text: 'Last 60 Days' },

    { value: 'last_90_days', text: 'Last 90 Days' },

    { value: 'last_week', text: 'Last Week' },

    { value: 'last_month', text: 'Last Month' },

    { value: 'custom_date', text: 'Custom Date' },
    { value: 'this_year', text: 'This Year' },
    { value: 'last_year', text: 'Last Year' },

]



const purposeOptions = [

    { value: 'Live in', text: 'Live in' },

    { value: 'Short-term investment', text: 'Short-term investment' },

    { value: 'Long-term investment', text: 'Long-term investment' }

]



const sourceOptions = ref([

    { value: 'Lead Form', text: 'Meta' },

    { value: 'website', text: 'Website' },

    { value: 'portal', text: 'Portal' },
    { value: 'whatsapp', text: 'Whatsapp' },
    // Matched by name on the API side (any lead_source containing it) — App\Support\LeadSourceFilter.
    { value: 'snapchat', text: 'Snapchat' },
    { value: 'tiktok', text: 'TikTok' },
    { value: 'self leads', text: 'Self Leads' },
    { value: 'others', text: 'Others' },

])

const whatsappSourceOptions = ref([
    { value: 'Whatsapp Oia Properties', text: 'Whatsapp Oia Properties' },
    { value: 'Whatsapp All Properties', text: 'Whatsapp All Properties' },
])

const whatsappSourceOptionsForMulti = computed(() =>
    whatsappSourceOptions.value.filter(o => o.value != null)
)

const websiteSourceOptions = ref([

    { value: 'Allproperties.ae', text: 'Allproperties.ae' },

    { value: 'Oiaproperties.com', text: 'Oiaproperties.com' },

    { value: 'webform', text: 'Web Form' },

])



// Micro (project) websites — values are matched by domain on the API side
// (App\Support\LeadSourceFilter::MICRO_WEBSITES; keep the two lists in sync).
const microWebsiteSourceOptions = ref([
    'alrahabeachprojects.ae',
    'projects-dubai.ae',
    'athlonbyaldar.ae',
    'rise.athlonbyaldar.ae',
    'beyondprojects.ae',
    'emiratesdevelopments.ae',
    'fahidislandprojects.ae',
    'form.ohana-projects.ae',
    'ohana-projects.ae',
    'ghantootprojects.ae',
    'hudayriyatprojects.ae',
    'manchesteryasresidences.ae',
    'saadiyat-culturaldistrict.ae',
    'yasresidencesbyohana.ae',
    'burtvilleprojects.ae',
    'hq-by-rove.ae',
    'masdarcityprojects.ae',
    'yascanalbyohana.ae',
].map(domain => ({ value: domain, text: domain })))

const portalSourceOptions = ref([

    { value: 'propertyfinder', text: 'Property Finder' },

    { value: 'bayut', text: 'Bayut' },

    { value: 'dubizzle', text: 'Dubizzle' },

])



const websiteSourceOptionsForMulti = computed(() =>

    websiteSourceOptions.value.filter(o => o.value != null)

)
const metaSourceOptions = ref([
    { value: 'Meta Ads - Lead Form', text: 'Meta Ads - Lead Form' },
    { value: 'Social Media-Facebook', text: 'Facebook' },
    { value: 'Social Media - LinkedIn', text: 'LinkedIn' },
])
// ================= Source: ONE multi-select with parents + their children =================
// form.source is a single list that can mix parents ("website" = every website) and
// children ("Allproperties.ae"). It's sent as-is; the backend expands parents
// (App\Support\LeadSourceFilter).
const SOURCE_CHILD_GROUPS = {
    // Website also holds "Micro Websites (all)" + each micro site one level deeper
    // (sourceSelectOptions); "Website (all)" covers them on the API side too.
    'Lead Form': { label: 'Meta', options: metaSourceOptions },
    website: { label: 'Website', options: websiteSourceOptions, sub: { value: 'micro_websites', label: 'Micro Websites', options: microWebsiteSourceOptions } },
    portal: { label: 'Portal', options: portalSourceOptions },
    whatsapp: { label: 'Whatsapp', options: whatsappSourceOptions },
}

const toCleanArray = (value) =>
    (Array.isArray(value) ? value : (value == null || value === '' ? [] : [value]))
        .filter(v => v != null && v !== '')

/**
 * Flat option list for the one Source select: each parent, then its children indented
 * under it. `group` lets typing a parent name ("portal") also show its children.
 */
const sourceSelectOptions = computed(() => {
    const list = []
    sourceOptions.value.forEach((opt) => {
        const group = SOURCE_CHILD_GROUPS[opt.value]
        if (!group) {
            list.push({ value: opt.value, text: opt.text, group: opt.text, isChild: false })
            return
        }
        list.push({ value: opt.value, text: `${group.label} (all)`, group: group.label, isChild: false })
        group.options.value
            .filter(child => child.value != null)
            .forEach((child) => {
                list.push({ value: child.value, text: child.text, group: group.label, isChild: true })
            })
        // Nested sub-group (Website → Micro Websites → each micro site).
        if (group.sub) {
            const subGroup = `${group.label} ${group.sub.label}`
            list.push({ value: group.sub.value, text: `${group.sub.label} (all)`, group: subGroup, isChild: true })
            group.sub.options.value.forEach((child) => {
                list.push({ value: child.value, text: child.text, group: subGroup, isChild: true, isGrandChild: true })
            })
        }
    })
    return list
})

/** Type-to-filter matches the option's own text or its group ("port" → Portal, Bayut, …). */
function sourceFilterBy(option, label, search) {
    const term = String(search || '').toLowerCase()
    return String(option.text || '').toLowerCase().includes(term)
        || String(option.group || '').toLowerCase().includes(term)
}

/** Value sent as `source`: one value → string, several → array, none → undefined. */
function buildSourceParam() {
    const unique = [...new Set(toCleanArray(form.value.source))]
    if (!unique.length) return undefined
    return unique.length === 1 ? unique[0] : unique
}

/** Search-bar text, e.g. "Website (all), Bayut, Meta". */
function sourceDisplayText() {
    return toCleanArray(form.value.source)
        .map(v => sourceSelectOptions.value.find(o => o.value === v)?.text || String(v))
        .join(', ')
}

// Deselecting every Source option drops the Source filter from the active search right
// away (no extra "Search" click), keeping the panel open for further edits.
// (Placed after `form` / `toCleanArray` — the getter runs immediately at setup.)
watch(() => toCleanArray(form.value.source).length, (len, prevLen) => {
    if (hydratingFromQuery.value || len > 0 || !prevLen) return

    const searchHasSource = toCleanArray(props.currentQuery?.source).length > 0
    if (!searchHasSource) return

    if (isFormEmpty()) {
        // Source was the only filter → clear the search entirely.
        emit('search', { query: null, activePill: null, activeFilters: [], keepOpen: true })
    } else {
        applySearch({ keepOpen: true })
    }
})



function getSelectedStageOrder(stageId) {

    if (!stageId) return 0

    const selected = stageOptions.value.find(s => Number(s.value) === Number(stageId))

    return Number(selected?.order || 0)

}



function mapApiStatusToFormValue(apiValue, stageId) {

    if (!apiValue) return ''

    

    const stageOrder = getSelectedStageOrder(stageId)

    let options = []

    

    if (stageOrder === 4) {

        options = ['cold', 'warm', 'hot']

    } else if (stageOrder === 8) {

        options = ['already_bought', 'lost_by_other_company', 'lost_by_our_company']

    } else if (stageOrder === 9) {

        options = ['no_answer', 'contacted', 'wrong_person']

    } else if (stageOrder === 10) {

        options = [

            'not_interested', 'wrong_contact_details','service_provider', 'no_answer_multiple_calls',

            'job_seeker', 'broker', 'registered_by_mistake', 'blacklist', 'duplication'

        ]

    }

    

    if (options.includes(apiValue)) return apiValue

    

    const numericToTextMap = {

        1: 'cold',

        2: 'warm',

        3: 'hot',

    }

    

    return numericToTextMap[apiValue] || apiValue

}



const qualityStatusOptions = computed(() => {

    const selectedStageId = form.value.stageId

    if (!selectedStageId) {

        return [{ value: null, text: 'Select Quality Status' }]

    }

    const stageOrder = getSelectedStageOrder(selectedStageId)

    

    if (stageOrder === 4) {

        return [

            { value: 'cold', text: 'Cold Lead' },

            { value: 'warm', text: 'Warm Lead' },

            { value: 'hot', text: 'Hot Lead' }

        ]

    }

    

    if (stageOrder === 9) {

        return [

            { value: 'no_answer', text: 'No Answer' },

        ]

    }

    

    if (stageOrder === 10) {

        return [

            { value: 'not_interested', text: 'Not Interested' },
            { value: 'wrong_contact_details', text: 'Wrong Contact Details' },
            { value: 'service_provider', text: 'Service Provider' },

            { value: 'no_answer_multiple_calls', text: 'No Answer — Multiple Calls' },

            { value: 'job_seeker', text: 'Job Seeker' },

            { value: 'broker', text: 'Broker' },

            { value: 'registered_by_mistake', text: 'Registered by Mistake' },

            { value: 'spam_leads', text: 'Spam Leads' },

            { value: 'blacklist', text: 'Black Lists' },

            { value: 'duplication', text: 'Duplication' },

        ]

    }

    

    if (stageOrder === 8) {

        return [

            { value: 'already_bought', text: "Already bought" }

        ]

    }



    return [{ value: null, text: 'Select Quality Status' }]

})



const showInteractionResult = computed(() => {

    const selectedStageId = form.value.stageId

    if (!selectedStageId) return false

    const stageOrder = getSelectedStageOrder(selectedStageId)

    return stageOrder === 2  || stageOrder === 3

})



const interactionResultOptions = [

    { value: 'answered', text: 'Answered' },

    { value: 'no_answer', text: 'No Answer' },

]



const weekDays = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']

const selectedPreset = ref('')

const activeDateField = ref('created_on')

const startDate = ref(null)

const endDate = ref(null)

const calendarMonth = ref(new Date())

const datePresets = [

    { value: 'today', label: 'Today' },

    { value: 'yesterday', label: 'Yesterday' },

    { value: 'this_week', label: 'This Week' },

    { value: 'last_week', label: 'Last Week' },

    { value: 'this_month', label: 'This Month' },

    { value: 'last_month', label: 'Last Month' },

    { value: 'this_year', label: 'This Year' },

    { value: 'last_year', label: 'Last Year' },

    { value: 'custom_date', label: 'Custom Date' },

]



const leadTypeOptions = [

    { value: 'sale', text: 'Sale' },

    { value: 'rent', text: 'Rent' },

    { value: 'both', text: 'Both' },

]



const propertyStatusOptions = [

    { value: 'ready', text: 'Ready' },

    { value: 'off_plan', text: 'Off Plan' },

    { value: 'both', text: 'Both' }

]



const getUserFromStorage = () => {

    try {

        const userData = localStorage.getItem('user')

        return userData ? JSON.parse(userData) : null

    } catch (error) {

        console.error('Error getting user from storage:', error)

        return null

    }

}

const propertyTypeOptions = ref([])

const areaOptions = ref([])



const locationFirstLine = (area) => area?.name || 'Unknown Area'

const locationSecondLine = (area) => {

    const parent = area?.parent || area?.area_parents_title || area?.parent_name

    const community = area?.community_name || area?.communityName

    const city = area?.city_name || area?.cityName

    if (parent) return parent

    if (community && city) return `${community}, ${city}`

    return community || city || ''

}





const user = ref(getUserFromStorage())



const updateUserFromStorage = () => {

    try {

        const userData = localStorage.getItem('user')

        user.value = userData ? JSON.parse(userData) : null

    } catch (error) {

        console.error('Error getting user from storage:', error)

        user.value = null

    }

}



const appliedSearchParams = ref(null)



// "Inactive Sales" select — inactive sales users, so their leads can still be searched
// (the Responsible Person list is active-only). GET /leads/inactive-sales.
const INACTIVE_SALES_ROLES = ['super_admin', 'admin', 'branch_admin', 'manager', 'team_lead']

const canUseInactiveSales = computed(() =>
    (user.value?.roles || []).some(role => INACTIVE_SALES_ROLES.includes(role))
)

const inactiveSalesList = ref([])

const loadingInactiveSales = ref(false)

let inactiveSalesLoaded = false

// "All Inactive" — sent as inactive_person_id=all; the API expands it to every inactive
// user the viewer can search (App\Support\InactiveSales).
const INACTIVE_ALL = 'all'

const inactiveSalesOptions = computed(() => inactiveSalesList.value.map(person => ({
    value: Number(person.id),
    text: person.name,
    avatar: person.avatar,
    parent_name: person.parent_name,
})))

/** "All Inactive" is a small toggle next to the field title, not a select option. */
const inactiveAllSelected = computed(() => normalizeInactiveSelection(form.value.inactiveSales)[0] === INACTIVE_ALL)

/** The select shows picked people only ("all" lives in the toggle). */
const inactiveSalesPickedIds = computed(() =>
    inactiveAllSelected.value ? [] : normalizeResponsibleIds(form.value.inactiveSales)
)

function setInactiveSalesPicked(ids) {
    form.value.inactiveSales = normalizeResponsibleIds(ids)
}

function toggleInactiveAll() {
    form.value.inactiveSales = inactiveAllSelected.value ? [] : [INACTIVE_ALL]
}

// Unselecting every inactive user (or turning "All Inactive" off) drops that filter from
// the active search right away, like Source — no extra "Search" click. When it was the
// only filter, the search is cleared entirely.
watch(() => normalizeInactiveSelection(form.value.inactiveSales).length, (len, prevLen) => {
    if (hydratingFromQuery.value || len > 0 || !prevLen) return

    const searchHasInactive = normalizeInactiveSelection(props.currentQuery?.inactive_person_id).length > 0
    if (!searchHasInactive) return

    if (isFormEmpty()) {
        emit('search', { query: null, activePill: null, activeFilters: [], keepOpen: true })
    } else {
        applySearch({ keepOpen: true })
    }
})

/** ['all'] when "All Inactive" is picked, otherwise the picked user ids. */
function normalizeInactiveSelection(value) {
    const list = Array.isArray(value) ? value : (value === '' || value == null ? [] : [value])
    if (list.some(v => String(v).toLowerCase() === INACTIVE_ALL)) return [INACTIVE_ALL]
    return normalizeResponsibleIds(list)
}


async function loadInactiveSales(force = false) {
    if (!canUseInactiveSales.value) return
    if (inactiveSalesLoaded && !force) return
    loadingInactiveSales.value = true
    try {
        const res = await api.get('/leads/inactive-sales')
        const rows = res?.data?.data ?? []
        inactiveSalesList.value = Array.isArray(rows) ? rows : []
        inactiveSalesLoaded = true
    } catch (error) {
        console.error('Error loading inactive sales:', error)
    } finally {
        loadingInactiveSales.value = false
    }
}

// "Created By" (leads.added_by) and "Modified By" (who made a real change in the lead's
// history) user pickers. Super admin, admin and branch admin only (the API ignores
// added_by / modified_by for anyone else). Both share one user option list.
const CREATED_BY_ROLES = ['super_admin', 'admin', 'branch_admin']

const USER_PICKER_FIELD_IDS = ['created_by', 'modified_by']

/** Users picked in Created By and Modified By. */
function pickedUserIds() {
    return [...new Set([
        ...normalizeResponsibleIds(form.value.createdBy),
        ...normalizeResponsibleIds(form.value.modifiedBy),
    ])]
}

const canUseCreatedBy = computed(() =>
    (user.value?.roles || []).some(role => CREATED_BY_ROLES.includes(role))
)

// Lead search "Country Code" — super admin and admin only (API enforces too).
const COUNTRY_CODE_ROLES = ['super_admin', 'admin']
const canUseCountryCode = computed(() =>
    (user.value?.roles || []).some(role => COUNTRY_CODE_ROLES.includes(role))
)

const creatorList = ref([])

const pinnedCreators = ref([])

const loadingCreators = ref(false)

let creatorFetchSeq = 0

let creatorSearchTimer = null

let lastCreatorSearchTerm = null

const creatorOptions = computed(() => {
    const opts = []
    const seen = new Set()
    const push = (person) => {
        const id = Number(person?.id)
        if (!Number.isFinite(id) || seen.has(id)) return
        seen.add(id)
        opts.push(personToOption(person))
    }
    pinnedCreators.value.forEach(push)
    creatorList.value.forEach(push)
    return opts
})

/** Keep picked creators in the options so their chips keep a name after a new search. */
function rememberCreators(people) {
    const ids = pickedUserIds()
    people.forEach((person) => {
        if (!ids.includes(Number(person.id))) return
        if (pinnedCreators.value.some((p) => Number(p.id) === Number(person.id))) return
        pinnedCreators.value.push(person)
    })
    pinnedCreators.value = pinnedCreators.value.filter((p) => ids.includes(Number(p.id)))
}

async function fetchCreators(search = '') {
    const seq = ++creatorFetchSeq
    try {
        const term = String(search || '').trim()
        lastCreatorSearchTerm = term
        const params = { limit: 30 }
        if (term) params.search = term
        const selectedIds = pickedUserIds()
        if (selectedIds.length) params.selected_id = selectedIds.join(',')
        const res = await api.get('/available-responsible-persons', { params })
        if (seq !== creatorFetchSeq) return
        creatorList.value = Array.isArray(res?.data?.data) ? res.data.data : []
        rememberCreators(creatorList.value)
    } catch (error) {
        if (seq !== creatorFetchSeq) return
        lastCreatorSearchTerm = null
        console.error('Error loading creators:', error)
        creatorList.value = []
    }
}

async function loadCreators(force = false) {
    if (!canUseCreatedBy.value) return
    if (!force && creatorList.value.length > 0) return
    loadingCreators.value = true
    try {
        await fetchCreators()
    } finally {
        loadingCreators.value = false
    }
}

function onCreatorSearch(search, loading) {
    const term = String(search || '').trim()
    if (creatorSearchTimer) clearTimeout(creatorSearchTimer)
    if (term === lastCreatorSearchTerm && creatorList.value.length) {
        loading?.(false)
        loadingCreators.value = false
        return
    }
    loading?.(true)
    loadingCreators.value = true
    creatorSearchTimer = setTimeout(async () => {
        await fetchCreators(term)
        loading?.(false)
        loadingCreators.value = false
    }, 300)
}

watch(() => pickedUserIds().join(','), () => {
    rememberCreators(creatorList.value)
})

const isAdminOrSuperAdmin = computed(() => {

    if (!user.value) return false

    

    // Roles that get the "Team" search field. branch_admin searches teams across their
    // whole branch (the API scopes /teams-with-leads and the leads to that branch).
    const roles = user.value.roles || []

    return ['super_admin', 'admin', 'manager', 'branch_admin'].some((role) => roles.includes(role))

})



const sidebarPills = computed(() => {

    const base = [

        { id: 'leads-in-progress', label: 'Leads In Progress', type: 'default' },

        { id: 'my-leads', label: 'My Leads', type: 'default' },

    ]

        const isAdminUser = user.value.roles?.includes('super_admin') || 

                       user.value.roles?.includes('admin')

   if(isAdminUser){

    const cityPills = cityBranchGroups.value.map(group => ({

        id: group.id,

        label: group.label,

        type: 'city',

       children: group.options ?? []

    }))

       return [...base, ...cityPills]

   }

    return [...base]

})



const getCurrentUserBranches = () => {

    const currentUser = user.value

    if (!currentUser) return []

    

    if (currentUser.roles?.includes('super_admin')) {

        return officeOptions.value.filter(opt => opt.value !== null)

    }

    

    return officeOptions.value.filter(opt => opt.value !== null)

}



const searchFieldsConfig = computed(() => {

    const fields = [

        { id: 'lead_name', label: 'Lead Name', formKey: 'leadName', queryKey: 'lead_name', type: 'text', placeholder: 'Enter Lead Name' },

        { id: 'first_name', label: 'Client Name', formKey: 'firstName', queryKey: 'first_name', type: 'text', placeholder: 'Enter client name' },

        { id: 'email', label: 'Email', formKey: 'email', queryKey: 'email', type: 'text', placeholder: 'Enter Email' },

        { id: 'work_phone', label: 'Phone', formKey: 'workPhone', queryKey: 'work_phone', type: 'text', placeholder: 'Enter Phone' },

        { id: 'created_on', label: 'Created On', formKey: 'createdOn', queryKey: 'created_at', type: 'select', options: createdOnOptions },

        { id: 'assigned_on', label: 'Assign On', formKey: 'assignedOn', queryKey: 'assigned_at', type: 'select', options: createdOnOptions },

        { id: 'modified_on', label: 'Modified On', formKey: 'modifiedOn', queryKey: 'modified_at', type: 'select', options: createdOnOptions },

        { id: 'responsible_person', label: 'Responsible Person', formKey: 'responsible', queryKey: 'responsible_person_id', type: 'select', options: [] }

    ]

    if (canUseInactiveSales.value) {

        fields.push({ id: 'inactive_sales', label: 'Inactive Sales', formKey: 'inactiveSales', queryKey: 'inactive_person_id', type: 'select', options: [] })

    }

    if (canUseCreatedBy.value) {

        fields.push({ id: 'created_by', label: 'Created By', formKey: 'createdBy', queryKey: 'added_by', type: 'select', options: [] })

        fields.push({ id: 'modified_by', label: 'Modified By', formKey: 'modifiedBy', queryKey: 'modified_by', type: 'select', options: [] })

    }



    const currentUser = user.value

    const isSuperAdmin = currentUser?.roles?.includes('super_admin')

    const isAdmin = currentUser?.roles?.includes('admin') 

    

    if (isAdminOrSuperAdmin.value) {

        fields.push({ id: 'team', label: 'Team', formKey: 'team', queryKey: 'team_id', type: 'select', options: [] })

    }  



    if(isSuperAdmin || isAdmin) {

        fields.push(

            { id: 'integration_id', label: 'Campaign ID', formKey: 'integrationId', queryKey: 'integration_id', type: 'text', placeholder: 'ID from Integrations page, or Meta Ad ID (comma for several)' },

            { id: 'lead_branch_source', label: 'Lead Branch Source', formKey: 'branchSource', queryKey: 'lead_branch_source', type: 'select', options: [] },

            { id: 'office', label: 'Branch', formKey: 'office', queryKey: 'office_branch', type: 'select', options: officeOptions.value, multiple: true }

        )

    }

    if (canUseCountryCode.value) {

        fields.push({ id: 'country_code', label: 'Country Code', formKey: 'countryCode', queryKey: 'country_code', type: 'text', placeholder: 'e.g. +971 (comma for several)' })

    }

    

    fields.push(

        { id: 'source', label: 'Source', formKey: 'source', queryKey: 'source', type: 'select', options: [] },

        { id: 'stage', label: 'Stage', formKey: 'stageId', queryKey: 'stage_id', type: 'select', options: stageOptions.value },

        { id: 'purpose_purchase', label: 'Purpose of Purchase', formKey: 'purposePurchase', queryKey: 'purpose_buying', type: 'select', options: purposeOptions },

        { id: 'interaction_result', label: 'Call Result', formKey: 'interactionResult', queryKey: 'interaction_result', type: 'select', options: interactionResultOptions },

        { id: 'quality_status', label: 'Quality Status', formKey: 'qualityStatus', queryKey: 'status_lead', type: 'select', options: qualityStatusOptions },

        { id: 'bedrooms', label: 'Bedrooms', formKey: 'bedrooms', queryKey: 'bedrooms', type: 'select', options: bedroomsOptions },

        { id: 'location', label: 'Location / Area', formKey: 'areaId', queryKey: 'area_id', type: 'select', options: areaOptions.value },

        { id: 'property_type', label: 'Property Type', formKey: 'propertyType', queryKey: 'property_type_id', type: 'select', options: propertyTypeOptions.value },

        { id: 'lead_type', label: 'Lead Type', formKey: 'leadType', queryKey: 'lead_type', type: 'select', options: leadTypeOptions },

        { id: 'property_status', label: 'Property Status', formKey: 'propertyStatus', queryKey: 'property_status', type: 'select', options: propertyStatusOptions },

        { id: 'budget_from', label: 'Budget (AED)', formKey: 'budgetFrom', queryKey: 'budget_from', type: 'text', placeholder: 'Select budget range' }

    )

    // "Duplicates only" is a navbar toggle (super admin), not a field here; has_duplicate is
    // still carried through form.hasDuplicate so a search from this modal keeps it on.



    return fields

})





const monthLabel = computed(() => calendarMonth.value.toLocaleString('en-US', { month: 'long', year: 'numeric' }))

const budgetDisplay = computed(() => {

    const from = form.value.budgetFrom || ''

    const to = form.value.budgetTo || ''

    if (!from && !to) return 'Select budget range'

    if (from && to) return `${from} - ${to}`

    if (from) return `From ${from}`

    return `To ${to}`

})

const createdOnDisplay = computed(() => {

    if (form.value.createdOn === 'custom_date' && form.value.createdFrom && form.value.createdTo) {

        if (form.value.createdFrom !== form.value.createdTo) {

            return `${form.value.createdFrom} to ${form.value.createdTo}`

        }

        return form.value.createdFrom

    }

    const preset = createdOnOptions.find(opt => opt.value === form.value.createdOn)

    return preset?.text || 'Select Date'

})

/** Date-range search fields → their form keys (preset / custom from / custom to). */
const DATE_FIELD_KEYS = {
    created_on: { dateKey: 'createdOn', fromKey: 'createdFrom', toKey: 'createdTo' },
    assigned_on: { dateKey: 'assignedOn', fromKey: 'assignedFrom', toKey: 'assignedTo' },
    modified_on: { dateKey: 'modifiedOn', fromKey: 'modifiedFrom', toKey: 'modifiedTo' },
}

function isDateField(fieldId) {
    return Object.prototype.hasOwnProperty.call(DATE_FIELD_KEYS, fieldId)
}

function dateFieldKeys(fieldId) {
    return DATE_FIELD_KEYS[fieldId] || DATE_FIELD_KEYS.created_on
}

/** Text for a date field: "from to to", one day, or the preset name. */
function dateFieldText(fieldId) {
    const { dateKey, fromKey, toKey } = dateFieldKeys(fieldId)
    const from = form.value[fromKey]
    const to = form.value[toKey]
    if (form.value[dateKey] === 'custom_date' && from && to) {
        return from !== to ? `${from} to ${to}` : from
    }
    return createdOnOptions.find(opt => opt.value === form.value[dateKey])?.text || null
}

function dateFieldDisplay(fieldId) {
    return dateFieldText(fieldId) || 'Select Date'
}

const assignedOnDisplay = computed(() => {

    if (form.value.assignedOn === 'custom_date' && form.value.assignedFrom && form.value.assignedTo) {

        if (form.value.assignedFrom !== form.value.assignedTo) {

            return `${form.value.assignedFrom} to ${form.value.assignedTo}`

        }

        return form.value.assignedFrom

    }

    const preset = createdOnOptions.find(opt => opt.value === form.value.assignedOn)

    return preset?.text || 'Select Date'

})







const selectedLeadFieldIdsSet = computed(() => new Set(selectedLeadFieldIds.value))



const visibleSearchFields = computed(() => {

     const config = searchFieldsConfig.value

  if (!Array.isArray(config)) return []

    const stageOrder = getSelectedStageOrder(form.value.stageId)

    const selectedSet = selectedLeadFieldIdsSet.value



    return searchFieldsConfig.value

        .filter(f => {

            // Inactive Sales isn't in the saved field settings (added later) — always show it
            // to the roles that get it (searchFieldsConfig already checks the role).
            // Modified On was added after users saved their field settings — always show it.
            if (f.id === 'inactive_sales' || USER_PICKER_FIELD_IDS.includes(f.id) || f.id === 'modified_on') return true

            if (!selectedSet.has(f.id)) return false

            

            if (f.id === 'quality_status' && (stageOrder === 2 || stageOrder === 3)) {

                return false

            }

             if (f.id === 'purpose_purchase' && form.value.leadType === 'rent') {

                return false

            }

            if (f.id === 'interaction_result' && !(stageOrder === 2 || stageOrder === 3)) {

                return false

            }

            

            return true

        })

        .map(f => ({

            ...f,

            options:

                f.formKey === 'responsible' ? personOptions.value :

                (f.formKey === 'createdBy' || f.formKey === 'modifiedBy') ? creatorOptions.value :

                f.formKey === 'branchSource' ? branchSourceOptions.value :

                f.formKey === 'source' ? sourceOptions.value :

                f.formKey === 'createdOn' ? createdOnOptions :

                f.formKey === 'assignedOn' ? createdOnOptions :

                f.formKey === 'modifiedOn' ? createdOnOptions :

                f.formKey === 'team' ? computedTeamOptions.value :

                f.formKey === 'office' ? branchSelectOptions.value :

                f.formKey === 'areaId' ? areaOptions.value :

                f.formKey === 'propertyType' ? propertyTypeOptions.value :

                f.formKey === 'purposePurchase' ? purposeOptions :

                f.formKey === 'interactionResult' ? interactionResultOptions :

                f.formKey === 'qualityStatus' ? qualityStatusOptions.value :

                (f.options || []),

            placeholder: f.placeholder || (f.type === 'select' ? 'Select' : '')

        }))

})



const visibleSearchSections = computed(() => {

  const searchFields = visibleSearchFields.value

  if (!Array.isArray(searchFields)) return []



  return searchFieldSections

    .map(section => ({

      ...section,

      fields: section.fieldIds

        .map(id => searchFields.find(field => field.id === id))

        .filter(Boolean)

    }))

    .filter(section => section.fields.length > 0)

})



const CHIP_FIELD_IDS = ['lead_type', 'property_status', 'bedrooms']

function isSheetChipField(field) {
    return CHIP_FIELD_IDS.includes(field?.id) && Array.isArray(field.options)
}

function sheetChipOptions(field) {
    return (field.options || []).filter((opt) => opt.value !== null && opt.value !== undefined && opt.value !== '')
}

function toggleSheetChip(field, value) {
    const key = field.formKey
    form.value[key] = form.value[key] === value ? '' : value
}

const searchFieldSections = [

    {

        id: 'lead-info',

        title: 'Lead Information',

        // country_code: super_admin and admin only (searchFieldsConfig adds it only for them).
        fieldIds: ['lead_name','first_name',  'work_phone', 'country_code', 'email', 'created_on', 'assigned_on', 'modified_on']

    },

    {

        id: 'assignment',

        title: 'Assignment',

        fieldIds: ['responsible_person', 'inactive_sales', 'created_by', 'modified_by', 'team' , 'office']

    },

    {

        id: 'source',

        title: 'Lead Source',

        // integration_id = "Campaign ID" (super_admin/admin only; hidden for others because
        // searchFieldsConfig doesn't add it). A field shows only if it's listed in a section.
        fieldIds: ['source', 'lead_branch_source', 'integration_id']

    },

    {

        id: 'qualification',

        title: 'Qualification',

        fieldIds: ['stage','quality_status', 'lead_type', 'property_status', 'interaction_result']

    },

    {

        id: 'client-requirement',

        title: 'Client Requirement',

        fieldIds: ['location', 'property_type', 'bedrooms', 'budget_from','purpose_purchase']

    },

]









watch(selectedLeadFieldIds, (newVal, oldVal) => {

    console.log('selectedLeadFieldIds changed in LeadSearchModal:', {

        oldLength: oldVal?.length,

        newLength: newVal?.length,

        newValues: newVal

    })

    

    nextTick(() => {

        const sections = visibleSearchSections.value

        console.log('Visible sections recalculated:', sections.length)

        sections.forEach(section => {

            console.log(`Section ${section.title}: ${section.fields.length} fields`)

        })

    })

}, { deep: true })



function onFilterApply(payload) {

    if (payload && Array.isArray(payload.leads)) {

        const fieldsToSave = payload.leads.length ? payload.leads : [...getAllFieldIds.value]

        selectedLeadFieldIds.value = fieldsToSave

        

        localStorage.setItem(FIELD_STORAGE_KEY, JSON.stringify(fieldsToSave))

        console.log('Saved fields to localStorage:', fieldsToSave)

        

        const saved = localStorage.getItem(FIELD_STORAGE_KEY)

        console.log('Verification - saved fields:', saved)

        if (window.$showNotification) {

            window.$showNotification('Fields saved successfully', 'success')

        }

    }

}



function hasValue(val) {

    if (Array.isArray(val)) return val.length > 0

    if (typeof val === 'number') return true

    return val !== null && val !== undefined && val !== ''

}





function normalizeBudgetString(value) {

    return String(value ?? '').replace(/[^\d]/g, '')

}



function formatBudgetWithCommas(value) {

    const digits = normalizeBudgetString(value)

    if (!digits) return ''

    return Number(digits).toLocaleString('en-US')

}



function parseBudgetNumber(value) {

    const digits = normalizeBudgetString(value)

    return digits ? Number(digits) : undefined

}



function setBudgetValue(key, value) {

    form.value[key] = formatBudgetWithCommas(value)

}



function getBudgetTriggerElement() {

    let el = budgetTriggerRef.value

    if (Array.isArray(el)) el = el.find(Boolean)

    if (el && typeof el.getBoundingClientRect === 'function') return el

    if (el?.$el && typeof el.$el.getBoundingClientRect === 'function') return el.$el

    return null

}



function updateBudgetDropdownPosition() {

    const el = getBudgetTriggerElement()

    if (!el) return

    const r = el.getBoundingClientRect()

    budgetDropdownStyle.value = {

        position: 'fixed',

        top: `${Math.round(r.bottom + 6)}px`,

        left: `${Math.round(r.left)}px`,

        width: `${Math.max(Math.round(r.width), 220)}px`,

        zIndex: '10060'

    }

}



function removeBudgetDropdownListeners() {

    window.removeEventListener('scroll', updateBudgetDropdownPosition, true)

    window.removeEventListener('resize', updateBudgetDropdownPosition)

}



async function toggleBudgetDropdown() {

    const next = !showBudgetDropdown.value

    showBudgetDropdown.value = next

    if (next) {

        await nextTick()

        updateBudgetDropdownPosition()

        window.addEventListener('scroll', updateBudgetDropdownPosition, true)

        window.addEventListener('resize', updateBudgetDropdownPosition)

    } else {

        removeBudgetDropdownListeners()

    }

}



function onDocumentClick(event) {

    if (!showBudgetDropdown.value) return

    const t = event.target

    const triggerEl = getBudgetTriggerElement()

    if (triggerEl?.contains(t) || budgetDropdownPanelRef.value?.contains(t)) return

    showBudgetDropdown.value = false

    removeBudgetDropdownListeners()

}



function formatCountryCodeFilter(raw) {
    const text = String(raw || '').trim()
    if (!text) return null
    if (/^(international|intl|non-uae|non_uae|!uae)$/i.test(text)) {
        return 'International · Excluding UAE'
    }
    return text.split(',').map((part) => {
        const dial = part.replace(/\D/g, '').replace(/^00/, '')
        return dial ? `+${dial}` : part.trim()
    }).filter(Boolean).join(', ')
}

function getDisplayValue(field, rawValue) {

    if (rawValue === null || rawValue === undefined || rawValue === '') return null

    if (field.id === 'country_code') {
        return formatCountryCodeFilter(rawValue)
    }

    if (field.id === 'created_on') {

        if (form.value.createdOn === 'custom_date' && form.value.createdFrom && form.value.createdTo) {

            if (form.value.createdFrom !== form.value.createdTo) {

                return `${form.value.createdFrom} to ${form.value.createdTo}`

            }

            return form.value.createdFrom

        }

        const preset = createdOnOptions.find(opt => opt.value === form.value.createdOn)

        return preset?.text || null

    }

    

    if (field.id === 'modified_on') {

        return dateFieldText('modified_on')

    }

    if (field.id === 'assigned_on') {

        if (form.value.assignedOn === 'custom_date' && form.value.assignedFrom && form.value.assignedTo) {

            if (form.value.assignedFrom !== form.value.assignedTo) {

                return `${form.value.assignedFrom} to ${form.value.assignedTo}`

            }

            return form.value.assignedFrom

        }

        const preset = createdOnOptions.find(opt => opt.value === form.value.assignedOn)

        return preset?.text || null

    }

    if (field.formKey === 'areaId') {

        const area = (areaOptions.value || []).find(a => String(a.id) === String(rawValue))

        if (!area) return String(rawValue)

        const first = locationFirstLine(area)

        const second = locationSecondLine(area)

        if (!second) return first

        const a = String(first || '').trim().toLowerCase()

        const b = String(second || '').trim()

        const bl = b.toLowerCase()

        if (!a) return b

        if (bl === a || bl.startsWith(`${a},`) || bl.startsWith(`${a} -`)) {

            return b

        }

        return `${first} - ${b}`

    }

    if (field.formKey === 'budgetFrom') {

        const from = form.value.budgetFrom || ''

        const to = form.value.budgetTo || ''

        if (from && to) return `${from} - ${to}`

        if (from) return `From ${from}`

        if (to) return `To ${to}`

        return null

    }

    // Multi-select source: every picked parent, with its picked children in brackets.
    if (field.formKey === 'source') {
        return sourceDisplayText() || null
    }

    if (Array.isArray(rawValue)) {

        if (field.type === 'select') {

            const opts = field.options || []

            const selectedTexts = rawValue.map(val => {

                const opt = opts.find(

                    (o) =>

                        o &&

                        (o.value === val ||

                            (val != null &&

                                o.value != null &&

                                Number(o.value) === Number(val))),

                )

                return opt ? opt.text : String(val)

            })

            return selectedTexts.join(', ')

        }

        return rawValue.join(', ')

    }

    if (field.type === 'select') {

        const opts = field.formKey === 'responsible'

            ? personOptions.value

            : (field.formKey === 'branchSource' ? branchSourceOptions.value : (field.options || []))

        const opt = opts.find(

            (o) =>

                o &&

                (o.value === rawValue ||

                    (rawValue != null &&

                        o.value != null &&

                        Number(o.value) === Number(rawValue))),

        )

        return opt ? opt.text : String(rawValue)

    }

    return String(rawValue)

}



/** Normalize lead date filters to created_from / created_to (API filters leads.created_at). */

function normalizeLeadDateRange(from, to, exact) {

    let dateFrom = from || undefined

    let dateTo = to || undefined

    if (exact && !dateFrom && !dateTo) {

        dateFrom = exact

        dateTo = exact

    }

    if (dateFrom && !dateTo) dateTo = dateFrom

    if (dateTo && !dateFrom) dateFrom = dateTo

    return { from: dateFrom, to: dateTo }

}

const isFormEmpty = () => {
    return Object.values(form.value).every(val => {
        if (Array.isArray(val)) return val.length === 0
        return val === null || val === '' || val === undefined
    })
}

/**
 * A date preset (today, this_week, last_30_days, custom_date, …) → { from, to } as
 * Y-m-d, normalized like the other lead date filters.
 */
function presetDateRange(preset, customFrom, customTo) {
    const toLocalDateStr = (d) =>
        `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    const y = today.getFullYear()
    const m = today.getMonth()
    const daysFromMonday = today.getDay() === 0 ? 6 : today.getDay() - 1
    const daysAgo = (n) => { const d = new Date(today); d.setDate(d.getDate() - n); return d }

    let from
    let to
    let at

    switch (preset) {
        case 'today': at = toLocalDateStr(today); break
        case 'yesterday': at = toLocalDateStr(daysAgo(1)); break
        case 'this_week': {
            const start = daysAgo(daysFromMonday)
            const end = new Date(start)
            end.setDate(start.getDate() + 6)
            from = toLocalDateStr(start)
            to = toLocalDateStr(end)
            break
        }
        case 'last_week': {
            const end = daysAgo(daysFromMonday + 1)
            const start = new Date(end)
            start.setDate(end.getDate() - 6)
            from = toLocalDateStr(start)
            to = toLocalDateStr(end)
            break
        }
        case 'this_month': from = toLocalDateStr(new Date(y, m, 1)); to = toLocalDateStr(new Date(y, m + 1, 0)); break
        case 'last_month': from = toLocalDateStr(new Date(y, m - 1, 1)); to = toLocalDateStr(new Date(y, m, 0)); break
        case 'last_7_days': from = toLocalDateStr(daysAgo(7)); to = toLocalDateStr(today); break
        case 'last_30_days': from = toLocalDateStr(daysAgo(30)); to = toLocalDateStr(today); break
        case 'last_60_days': from = toLocalDateStr(daysAgo(60)); to = toLocalDateStr(today); break
        case 'last_90_days': from = toLocalDateStr(daysAgo(90)); to = toLocalDateStr(today); break
        case 'this_year': from = toLocalDateStr(new Date(y, 0, 1)); to = toLocalDateStr(new Date(y, 11, 31)); break
        case 'last_year': from = toLocalDateStr(new Date(y - 1, 0, 1)); to = toLocalDateStr(new Date(y - 1, 11, 31)); break
        case 'custom_date': from = customFrom || undefined; to = customTo || undefined; break
    }

    const normalized = normalizeLeadDateRange(from, to, at)
    return { from: normalized.from, to: normalized.to }
}

async function applySearch(options = {}) {
    showBudgetDropdown.value = false
    removeBudgetDropdownListeners()
 if (isFormEmpty()) {
        show.value = false
        emit('update:modelValue', false)
        return
    }
    // Team display name comes from allTeams, which is normally only fetched when the
    // user opens the Team dropdown. If a team filter is applied without that dropdown
    // ever being opened (or before its fetch resolves), the summary falls back to the
    // raw team id instead of its name — so make sure it's loaded before building the
    // active-filter summary below.
    if (hasValue(form.value.team)) {
        await loadTeams()
    }
    let createdFrom = undefined

    let createdTo = undefined

    let createdAt = undefined

    let branchSource = form.value.branchSource || undefined

    let queryOfficeBranch = undefined

    const responsibleIds = normalizeResponsibleIds(form.value.responsible)

    let responsiblePersonId = responsibleIds.length ? responsibleIds : undefined

    const teamIds = normalizeResponsibleIds(form.value.team)

    let teamId = teamIds.length ? teamIds : undefined

    

    let officeBranches = form.value.office && form.value.office.length ? form.value.office : undefined

    

    const currentUser = user.value

    const isSuperAdmin = currentUser?.roles?.includes('super_admin')

    const userBranchName = currentUser?.admin_parent_name?.toLowerCase() || ''

    

    switch (activePill.value) {

        case 'dubai':

            const dubaiBranches = officeOptions.value.filter(opt => {

                if (!opt.value) return false

                const matchesCity = opt.text?.toLowerCase().includes('dubai') || 

                                   opt.raw?.admin_parent_name?.toLowerCase().includes('dubai')

                if (!matchesCity) return false

                

                if (isSuperAdmin) return true

                

                return opt.raw?.admin_parent_name?.toLowerCase() === userBranchName ||

                       opt.text?.toLowerCase() === userBranchName

            })

            

            if (dubaiBranches.length > 0) {

                officeBranches = dubaiBranches.map(o => o.value)

            }

            break

            

        case 'abu-dhabi':

            const abuDhabiBranches = officeOptions.value.filter(opt => {

                if (!opt.value) return false

                const matchesCity = opt.text?.toLowerCase().includes('abu dhabi') || 

                                   opt.raw?.admin_parent_name?.toLowerCase().includes('abu dhabi')

                if (!matchesCity) return false

                

                if (isSuperAdmin) return true

                

                return opt.raw?.admin_parent_name?.toLowerCase() === userBranchName ||

                       opt.text?.toLowerCase() === userBranchName

            })

            

            if (abuDhabiBranches.length > 0) {

                officeBranches = abuDhabiBranches.map(o => o.value)

            }

            break

            

        case 'my-leads':

            const user = JSON.parse(localStorage.getItem('user') || '{}')

            responsiblePersonId = user.id

            break

            

    }

    

    const toLocalDateStr = (d) => {

      const yyyy = d.getFullYear()

      const mm = String(d.getMonth() + 1).padStart(2, '0')

      const dd = String(d.getDate()).padStart(2, '0')

      return `${yyyy}-${mm}-${dd}`

    }



    if (form.value.createdOn) {

        const today = new Date()

        today.setHours(0, 0, 0, 0)

        

        switch (form.value.createdOn) {

            case 'today':

                createdAt = toLocalDateStr(today)

                break

                

            case 'yesterday':

                const yesterday = new Date(today)

                yesterday.setDate(yesterday.getDate() - 1)

                createdAt = toLocalDateStr(yesterday)

                break

                

            case 'tomorrow':

                const tomorrow = new Date(today)

                tomorrow.setDate(tomorrow.getDate() + 1)

                createdAt = toLocalDateStr(tomorrow)

                break

                

            case 'this_week': {

                let dayOfWeek = today.getDay()

                const daysFromMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1

                const startOfWeek = new Date(today)

                startOfWeek.setDate(today.getDate() - daysFromMonday)

                const endOfWeek = new Date(startOfWeek)

                endOfWeek.setDate(startOfWeek.getDate() + 6)

                createdFrom = toLocalDateStr(startOfWeek)

                createdTo = toLocalDateStr(endOfWeek)

                break

            }

                

            case 'this_month':

                createdFrom = toLocalDateStr(new Date(today.getFullYear(), today.getMonth(), 1))

                createdTo = toLocalDateStr(new Date(today.getFullYear(), today.getMonth() + 1, 0))

                break

                

            case 'current_quarter':

                const quarter = Math.floor(today.getMonth() / 3)

                createdFrom = toLocalDateStr(new Date(today.getFullYear(), quarter * 3, 1))

                createdTo = toLocalDateStr(new Date(today.getFullYear(), (quarter + 1) * 3, 0))

                break

                

            case 'last_7_days':

                createdTo = toLocalDateStr(today)

                const last7Days = new Date(today)

                last7Days.setDate(last7Days.getDate() - 7)

                createdFrom = toLocalDateStr(last7Days)

                break

                

            case 'last_30_days':

                createdTo = toLocalDateStr(today)

                const last30Days = new Date(today)

                last30Days.setDate(last30Days.getDate() - 30)

                createdFrom = toLocalDateStr(last30Days)

                break

                

            case 'last_60_days':

                createdTo = toLocalDateStr(today)

                const last60Days = new Date(today)

                last60Days.setDate(last60Days.getDate() - 60)

                createdFrom = toLocalDateStr(last60Days)

                break

                

            case 'last_90_days':

                createdTo = toLocalDateStr(today)

                const last90Days = new Date(today)

                last90Days.setDate(last90Days.getDate() - 90)

                createdFrom = toLocalDateStr(last90Days)

                break

                

            case 'last_week': {

                let dayOfWeek = today.getDay()

                const daysFromMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1

                const endOfLastWeek = new Date(today)

                endOfLastWeek.setDate(today.getDate() - daysFromMonday - 1)

                const startOfLastWeek = new Date(endOfLastWeek)

                startOfLastWeek.setDate(endOfLastWeek.getDate() - 6)

                createdFrom = toLocalDateStr(startOfLastWeek)

                createdTo = toLocalDateStr(endOfLastWeek)

                break

            }

                

            case 'last_month':

                createdFrom = toLocalDateStr(new Date(today.getFullYear(), today.getMonth() - 1, 1))

                createdTo = toLocalDateStr(new Date(today.getFullYear(), today.getMonth(), 0))

                break



            case 'last_year':

                createdFrom = toLocalDateStr(new Date(today.getFullYear() - 1, 0, 1))

                createdTo = toLocalDateStr(new Date(today.getFullYear() - 1, 11, 31))

                break
            case 'this_year':

                            createdFrom = toLocalDateStr(new Date(today.getFullYear(), 0, 1))

                            createdTo = toLocalDateStr(new Date(today.getFullYear(), 11, 31))

                            break
                

            case 'next_week': {

                let dayOfWeek = today.getDay()

                const daysFromMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1

                const startOfNextWeek = new Date(today)

                startOfNextWeek.setDate(today.getDate() - daysFromMonday + 7)

                const endOfNextWeek = new Date(startOfNextWeek)

                endOfNextWeek.setDate(startOfNextWeek.getDate() + 6)

                createdFrom = toLocalDateStr(startOfNextWeek)

                createdTo = toLocalDateStr(endOfNextWeek)

                break

            }

                

            case 'next_month':

                createdFrom = toLocalDateStr(new Date(today.getFullYear(), today.getMonth() + 1, 1))

                createdTo = toLocalDateStr(new Date(today.getFullYear(), today.getMonth() + 2, 0))

                break

                

            case 'exact_date':

                if (form.value.exactDate) {

                    createdAt = form.value.exactDate

                }

                break

            case 'custom_date':

                if (form.value.createdFrom) {

                    createdFrom = form.value.createdFrom

                }

                if (form.value.createdTo) {

                    createdTo = form.value.createdTo

                }

                createdAt = undefined

                break

        }



        const normalizedCreated = normalizeLeadDateRange(createdFrom, createdTo, createdAt)

        createdFrom = normalizedCreated.from

        createdTo = normalizedCreated.to

        createdAt = undefined

    }



    let assignedFrom = undefined

    let assignedTo = undefined

    let assignedAt = undefined

    if (form.value.assignedOn) {

        const today = new Date()

        today.setHours(0, 0, 0, 0)

        switch (form.value.assignedOn) {

            case 'today':

                assignedAt = toLocalDateStr(today)

                break

            case 'yesterday': {

                const yesterday = new Date(today)

                yesterday.setDate(yesterday.getDate() - 1)

                assignedAt = toLocalDateStr(yesterday)

                break

            }

            case 'this_week': {

                let dayOfWeek = today.getDay()

                const daysFromMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1

                const startOfWeek = new Date(today)

                startOfWeek.setDate(today.getDate() - daysFromMonday)

                const endOfWeek = new Date(startOfWeek)

                endOfWeek.setDate(startOfWeek.getDate() + 6)

                assignedFrom = toLocalDateStr(startOfWeek)

                assignedTo = toLocalDateStr(endOfWeek)

                break

            }

            case 'this_month':

                assignedFrom = toLocalDateStr(new Date(today.getFullYear(), today.getMonth(), 1))

                assignedTo = toLocalDateStr(new Date(today.getFullYear(), today.getMonth() + 1, 0))

                break

            case 'last_7_days': {

                assignedTo = toLocalDateStr(today)

                const d = new Date(today)

                d.setDate(d.getDate() - 7)

                assignedFrom = toLocalDateStr(d)

                break

            }

            case 'last_30_days': {

                assignedTo = toLocalDateStr(today)

                const d = new Date(today)

                d.setDate(d.getDate() - 30)

                assignedFrom = toLocalDateStr(d)

                break

            }

            case 'last_60_days': {

                assignedTo = toLocalDateStr(today)

                const d = new Date(today)

                d.setDate(d.getDate() - 60)

                assignedFrom = toLocalDateStr(d)

                break

            }

            case 'last_90_days': {

                assignedTo = toLocalDateStr(today)

                const d = new Date(today)

                d.setDate(d.getDate() - 90)

                assignedFrom = toLocalDateStr(d)

                break

            }

            case 'last_week': {

                let dayOfWeek = today.getDay()

                const daysFromMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1

                const endOfLastWeek = new Date(today)

                endOfLastWeek.setDate(today.getDate() - daysFromMonday - 1)

                const startOfLastWeek = new Date(endOfLastWeek)

                startOfLastWeek.setDate(endOfLastWeek.getDate() - 6)

                assignedFrom = toLocalDateStr(startOfLastWeek)

                assignedTo = toLocalDateStr(endOfLastWeek)

                break

            }

            case 'last_month':

                assignedFrom = toLocalDateStr(new Date(today.getFullYear(), today.getMonth() - 1, 1))

                assignedTo = toLocalDateStr(new Date(today.getFullYear(), today.getMonth(), 0))

                break

            case 'custom_date':

                assignedFrom = form.value.assignedFrom || undefined

                assignedTo = form.value.assignedTo || undefined

                assignedAt = undefined

                break



            case 'last_year':

                assignedFrom = toLocalDateStr(new Date(today.getFullYear() - 1, 0, 1))

                assignedTo = toLocalDateStr(new Date(today.getFullYear() - 1, 11, 31))

                assignedAt = undefined

                break

            case 'this_year':

                assignedFrom = toLocalDateStr(new Date(today.getFullYear(), 0, 1))

                assignedTo = toLocalDateStr(new Date(today.getFullYear(), 11, 31))

                assignedAt = undefined

                break

        }



        const normalizedAssigned = normalizeLeadDateRange(assignedFrom, assignedTo, assignedAt)

        assignedFrom = normalizedAssigned.from

        assignedTo = normalizedAssigned.to

        assignedAt = undefined

    }

    // Modified On — leads.updated_at, same presets as Created / Assign On.
    const modifiedRange = form.value.modifiedOn
        ? presetDateRange(form.value.modifiedOn, form.value.modifiedFrom, form.value.modifiedTo)
        : { from: undefined, to: undefined }



    // Several parent sources at once; each parent's picked children replace it.
    const sourceParam = buildSourceParam()



    const query = {

        lead_name: form.value.leadName || undefined,

        first_name: form.value.firstName || undefined,

        responsible_person_id: responsiblePersonId,

        inactive_person_id: canUseInactiveSales.value && normalizeInactiveSelection(form.value.inactiveSales).length
            ? normalizeInactiveSelection(form.value.inactiveSales)
            : undefined,

        added_by: canUseCreatedBy.value && normalizeResponsibleIds(form.value.createdBy).length
            ? normalizeResponsibleIds(form.value.createdBy)
            : undefined,

        modified_by: canUseCreatedBy.value && normalizeResponsibleIds(form.value.modifiedBy).length
            ? normalizeResponsibleIds(form.value.modifiedBy)
            : undefined,

        lead_branch_source: branchSource,

        work_phone: form.value.workPhone || undefined,

        // Integration ID — super_admin + admin only (backend enforces too).
        integration_id: (user.value?.roles?.includes('super_admin') || user.value?.roles?.includes('admin')) && String(form.value.integrationId || '').trim()
            ? String(form.value.integrationId).replace(/\s+/g, '')
            : undefined,

        // Country Code — super_admin and admin only (backend enforces too).
        country_code: canUseCountryCode.value && String(form.value.countryCode || '').trim()
            ? String(form.value.countryCode).replace(/\s+/g, '')
            : undefined,

        email: form.value.email || undefined,

        bedrooms: form.value.bedrooms ?? undefined,

        search: form.value.search || undefined,

        source: sourceParam,

        interaction_result: form.value.interactionResult || undefined,

        status_lead: form.value.qualityStatus || undefined,

        why_lost_lead: (getSelectedStageOrder(form.value.stageId) === 8) ? (form.value.qualityStatus || undefined) : undefined,



        created_from: createdFrom || undefined,

        created_to: createdTo || undefined,

        assigned_from: assignedFrom || undefined,

        assigned_to: assignedTo || undefined,

        modified_from: modifiedRange.from || undefined,

        modified_to: modifiedRange.to || undefined,

        team_id: teamId || undefined,

        office_branch: officeBranches || undefined,

        lead_type: form.value.leadType || undefined,

        // Duplicates / Blacklisted toggles: super admin + user #30 (User::canUseDuplicateFilters).
        has_duplicate: (user.value?.roles?.includes('super_admin') || Number(user.value?.id) === 30) && form.value.hasDuplicate ? '1' : undefined,
        has_blacklist: (user.value?.roles?.includes('super_admin') || Number(user.value?.id) === 30) && form.value.hasBlacklist ? '1' : undefined,

        property_status: form.value.propertyStatus || undefined,

        budget_from: parseBudgetNumber(form.value.budgetFrom),

        budget_to: parseBudgetNumber(form.value.budgetTo),

        area_id: form.value.areaId || undefined,

        property_type_id: form.value.propertyType || undefined ,

        purpose_buying: form.value.purposePurchase || undefined,

     

        

    }

    

    const quickTerm = options.extraSearch != null ? String(options.extraSearch).trim() : ''

    if (quickTerm) {

        query.search = quickTerm

    }



    Object.keys(query).forEach(k => { 

        if (query[k] === '' || query[k] === undefined || (Array.isArray(query[k]) && query[k].length === 0)) delete query[k] 

    })

    

    console.log('Search Query:', query)



    const activeFilters = []

    const visibleFields = searchFieldsConfig.value.filter(f => f.id === 'inactive_sales' || USER_PICKER_FIELD_IDS.includes(f.id) || f.id === 'modified_on' || selectedLeadFieldIds.value.includes(f.id))

    

    visibleFields.forEach(field => {

        const raw = form.value[field.formKey]

       if (field.id === 'stage') return

        

        if (!hasValue(raw)) return

        

        const displayValue = getDisplayValue(

            { 

                ...field, 

                options: 

                    field.formKey === 'responsible' ? personOptions.value :

                    field.formKey === 'inactiveSales' ? [{ value: 'all', text: 'All Inactive' }, ...inactiveSalesOptions.value] :

                    (field.formKey === 'createdBy' || field.formKey === 'modifiedBy') ? creatorOptions.value :

                    field.formKey === 'branchSource' ? branchSourceOptions.value :

                    field.formKey === 'source' ? [...sourceOptions.value, { value: 'micro_websites', text: 'Micro Websites' }] :

                    field.formKey === 'team' ? computedTeamOptions.value :

                    field.formKey === 'office' ? branchSelectOptions.value :

                    field.formKey === 'areaId' ? areaOptions.value :

                    field.formKey === 'qualityStatus' ? qualityStatusOptions.value :

                    field.formKey === 'leadType' ? leadTypeOptions :

                    field.formKey === 'propertyStatus' ? propertyStatusOptions :

                    (field.options || [])

            },

            raw

        )

        

        if (displayValue) {

            activeFilters.push({

                id: field.id,

                queryKey: field.queryKey,

                label: field.label,

                value: displayValue

            })

        }

    })



    const appendFilterIfMissing = (id, queryKey, label, value) => {

        const text = value != null ? String(value).trim() : ''

        if (!text || activeFilters.some((f) => f.id === id)) return

        activeFilters.push({ id, queryKey, label, value: text })

    }



    if (createdFrom || createdTo) {

        let createdLabel = createdFrom || ''

        if (createdFrom && createdTo && createdFrom !== createdTo) {

            createdLabel = `${createdFrom} to ${createdTo}`

        } else if (createdTo) {

            createdLabel = createdTo

        }

        appendFilterIfMissing('created_on', 'created_at', 'Created On', createdLabel)

    }



    if (sourceParam) {

        const sourceField = searchFieldsConfig.value.find((f) => f.id === 'source')

        const sourceDisplay = getDisplayValue(

            {

                ...sourceField,

                options: sourceOptions.value,

            },

            form.value.source,

        )

        appendFilterIfMissing('source', 'source', 'Source', sourceDisplay || String(sourceParam))

    }

    

    const pill = sidebarPills.value.find(p => p.id === activePill.value)

    const pillData = pill ? { id: pill.id, label: pill.label } : null

    

    if (!options.keepOpen) {

        show.value = false

    }

    // Live typing (keepOpen): skip if identical to what's already on the board.
    // Explicit Search click: allow intentional re-application (force refresh).
    const keepOpen = !!options.keepOpen
    if (
        keepOpen
        && props.currentQuery
        && stableSearchKey(query) === stableSearchKey(props.currentQuery)
    ) {
        return
    }

    emit('search', {
        query,
        activePill: pillData,
        activeFilters,
        keepOpen,
        force: !keepOpen,
    })

}

/** Order-independent key for a search query; empty values ignored. */
function stableSearchKey(q) {
    const norm = (v) => {
        if (Array.isArray(v)) return v.map(norm).map(String).sort()
        if (v && typeof v === 'object') {
            return Object.keys(v).sort().reduce((acc, k) => {
                const nv = norm(v[k])
                if (nv === undefined || nv === null || nv === '' || (Array.isArray(nv) && !nv.length)) return acc
                acc[k] = nv
                return acc
            }, {})
        }
        return v === undefined || v === null ? v : String(v)
    }
    return JSON.stringify(norm(q || {}))
}



defineExpose({

    applySearch,

})



async function handleSidebarPillClick(pill) {

    console.log('Sidebar pill clicked:', pill)

    activePill.value = pill.id

    

    if (pill.type === 'city') {

        const normalizedOffices = normalizeOfficeSelection(form.value.office)

        form.value.office = normalizedOffices

        selectedOffice.value = normalizedOffices.length ? [...normalizedOffices] : null

        selectedPillType.value = pill.id



        await Promise.all([

            fetchResponsiblePersonsWithFilter(),

            fetchTeamsWithFilter()

        ])

    } else {

        form.value.office = []

        selectedOffice.value = null

        selectedPillType.value = null

    showBudgetDropdown.value = false

        

        form.value.responsible = []

        form.value.team = []

        

        await Promise.all([

            fetchResponsiblePersonsWithFilter(),

            fetchTeamsWithFilter()

        ])

    }

}



async function selectCityBranch(cityPill, child) {

    console.log('City branch selected:', cityPill, child)

    activePill.value = cityPill.id

    

    const branchId = normalizeOfficeId(child.value)

    const offices = normalizeOfficeSelection(form.value.office)

    

    const index = offices.indexOf(branchId)

    if (index === -1) {

        offices.push(branchId)

    } else {

        offices.splice(index, 1)

    }

    form.value.office = offices

    

    if (offices.length) {

        selectedOffice.value = [...offices]

    } else {

        selectedOffice.value = null

    }

    selectedPillType.value = cityPill.id



    await Promise.all([

        fetchResponsiblePersonsWithFilter(),

        fetchTeamsWithFilter()

    ])

    await nextTick()

    pruneTeamAndResponsible()

}



let responsibleSearchTimer = null

let responsibleFetchSeq = 0

// Term the current list was loaded for. vue-select also fires `search` when the box is
// cleared or re-emitted after a pick in multi mode — same term means the list is already
// right, so don't reload (that reload was the spinner after every pick).
let lastResponsibleSearchTerm = null



async function fetchResponsiblePersonsWithFilter(search = '') {

    const seq = ++responsibleFetchSeq

    try {

        const params = { limit: 30 }

        const term = String(search || '').trim()

        lastResponsibleSearchTerm = term

        const selectedIds = normalizeResponsibleIds(form.value.responsible)

        if (selectedIds.length) params.selected_id = selectedIds.join(',')

        if (term) {

            // A typed name searches everyone. Team and branch stay filled on the
            // form, but they must not hide the second person.
            params.search = term

        } else {

            const teamIds = normalizeResponsibleIds(form.value.team)

            if (teamIds.length === 1) params.team_id = teamIds[0]

            if (selectedOffice.value && Array.isArray(selectedOffice.value) && selectedOffice.value.length) {

                params.office_ids = selectedOffice.value.join(',')

            } else if (selectedOffice.value && !Array.isArray(selectedOffice.value)) {

                params.office_id = selectedOffice.value

            }

            if (selectedPillType.value) {

                params.pill_type = selectedPillType.value

            }

        }

        

        const res = await api.get('/available-responsible-persons', { params })

        if (seq !== responsibleFetchSeq) return

        if (res.data.data) {

            allResponsiblePersons.value = res.data.data.map(person => ({

                ...person,

            }))

        } else {

            allResponsiblePersons.value = []

        }

        rememberResponsiblePeople(allResponsiblePersons.value)

    } catch (error) {

        if (seq !== responsibleFetchSeq) return

        lastResponsibleSearchTerm = null // failed — let the next search retry

        console.error('Error fetching responsible persons with filter:', error)

        allResponsiblePersons.value = []

    }

}



function onResponsiblePersonSearch(search, loading) {

    const term = String(search || '').trim()

    if (term === lastResponsibleSearchTerm && allResponsiblePersons.value.length) {

        if (responsibleSearchTimer) clearTimeout(responsibleSearchTimer)

        loading?.(false)

        loadingResponsiblePersons.value = false

        return

    }

    if (responsibleSearchTimer) clearTimeout(responsibleSearchTimer)

    loading?.(true)

    loadingResponsiblePersons.value = true

    responsibleSearchTimer = setTimeout(async () => {

        await fetchResponsiblePersonsWithFilter(search)

        loading?.(false)

        loadingResponsiblePersons.value = false

    }, 300)

}











async function fetchTeams() {

    try {

        const res = await api.get('/teams-with-leads')

        const data = res.data?.data

        if (Array.isArray(data) && data.length) {

            allTeams.value = data.map(team => ({

                id: team.id,

                name: team.name,

                // Branch (office) id — matches the Branches filter values. admin_parent_id is the city.
                office_id: team.branch_id || team.office_id || null,

                admin_parent_id: team.admin_parent_id || null,

                admin_parent_name: team.admin_parent_name || null,

                city: team.city || null,

                avatar: team.avatar || null,

                role_name: team.role_name || null,

                parent_name: team.parent_name || null,

                branch_name: team.branch_name || null,

                team_size: team.team_size ?? null,

            }))

        }

    } catch (error) {

        console.error('Error fetching teams:', error)

    }

}



async function fetchTeamsWithFilter() {

    try {

        const params = {}

        

        if (selectedOffice.value && Array.isArray(selectedOffice.value) && selectedOffice.value.length) {

            params.office_ids = selectedOffice.value.join(',')

        } else if (selectedOffice.value && !Array.isArray(selectedOffice.value)) {

            params.office_id = selectedOffice.value

        }

        

        if (selectedPillType.value) {

            params.pill_type = selectedPillType.value

        }

        

        const res = await api.get('/teams-with-leads', { params })

        const data = res.data?.data

        if (Array.isArray(data) && data.length) {

            allTeams.value = data.map(team => ({

                id: team.id,

                name: team.name,

                // Branch (office) id — matches the Branches filter values. admin_parent_id is the city.
                office_id: team.branch_id || team.office_id || null,

                city: team.city || null,

                admin_parent_id: team.admin_parent_id || null,

                admin_parent_name: team.admin_parent_name || null,

                avatar: team.avatar || null,

                role_name: team.role_name || null,

                parent_name: team.parent_name || null,

                branch_name: team.branch_name || null,

                team_size: team.team_size ?? null,

            }))

        } else {

            allTeams.value = []

        }

    } catch (error) {

        console.error('Error fetching teams with filter:', error)

        allTeams.value = []

    }

}



function resetFormValues() {

    form.value = {

        search: '',

        id: '',

        firstName: '',

        responsible: [],

        inactiveSales: [],

        createdBy: [],

        modifiedBy: [],

        createdOn: '',

        assignedOn: '',

        createdFrom: '',

        createdTo: '',  

        assignedFrom: '',

        assignedTo: '',

        modifiedOn: '',

        modifiedFrom: '',

        modifiedTo: '',

        created_from: '',

        created_to: '',  

        stageChangedBy: '',

        branchSource: '',

        workPhone: '',
        integrationId: '',
        countryCode: '',

        email: '',

        bedrooms: '',

        source: [],

        sourceWebsite: [],
         sourcePortal: [],
        sourceWhatsapp: [],

        interactionResult: '',

        qualityStatus: '',

        team: [],

        office: [],

         leadType: '',

        hasDuplicate: '',
        hasBlacklist: '',

        propertyStatus: '',

        budgetFrom: '',

        budgetTo: '',

        areaId: '',

         propertyType: '',

           stageId: '',

        purposePurchase: '',

        interactionResult: '',

        qualityStatus: '',

    }

    selectedOffice.value = null

    selectedPillType.value = null

    showBudgetDropdown.value = false

    removeBudgetDropdownListeners()

}



const startOfDay = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate())

const formatYmd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

const sameDay = (a, b) => a && b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate()

const inRange = (d, a, b) => a && b && startOfDay(d) >= startOfDay(a) && startOfDay(d) <= startOfDay(b)



const calendarCells = computed(() => {

    const y = calendarMonth.value.getFullYear()

    const m = calendarMonth.value.getMonth()

    const first = new Date(y, m, 1)

    const offset = first.getDay()

    const daysInMonth = new Date(y, m + 1, 0).getDate()

    const prevDays = new Date(y, m, 0).getDate()

    const cells = []



    for (let i = offset - 1; i >= 0; i -= 1) {

        const day = prevDays - i

        const date = new Date(y, m - 1, day)

        cells.push({ key: `p-${day}`, day, date, currentMonth: false })

    }

    for (let day = 1; day <= daysInMonth; day += 1) {

        const date = new Date(y, m, day)

        cells.push({ key: `c-${day}`, day, date, currentMonth: true })

    }

    while (cells.length < 42) {

        const day = cells.length - (offset + daysInMonth) + 1

        const date = new Date(y, m + 1, day)

        cells.push({ key: `n-${day}`, day, date, currentMonth: false })

    }

    return cells

})



function openDatePicker(fieldId = 'created_on', event) {

    event?.stopPropagation?.()

    activeDateField.value = fieldId

    const { dateKey, fromKey, toKey } = dateFieldKeys(fieldId)



    if (form.value[dateKey] && form.value[dateKey] !== 'custom_date') {

        selectedPreset.value = form.value[dateKey]

        selectPresetRange(form.value[dateKey])

    } else if (form.value[dateKey] === 'custom_date' && form.value[fromKey] && form.value[toKey]) {

        selectedPreset.value = 'custom_date'

        startDate.value = startOfDay(new Date(form.value[fromKey]))

        endDate.value = startOfDay(new Date(form.value[toKey]))

        calendarMonth.value = new Date(startDate.value.getFullYear(), startDate.value.getMonth(), 1)

    }

    showDateModal.value = true

}



// Presets are UAE calendar days, whatever timezone the user's computer is in
// (the backend treats created_from/created_to as UAE days — UaeDateRange).
const uaeNow = () => new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Dubai' }))

function selectPresetRange(preset) {

    selectedPreset.value = preset

    const today = uaeNow()

    const y = today.getFullYear()

    const m = today.getMonth()

    const weekDays = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su']



    if (preset === 'custom_date') return

    if (preset === 'today') {

        startDate.value = startOfDay(today)

        endDate.value = startOfDay(today)

    } else if (preset === 'yesterday') {

        const d = new Date(y, m, today.getDate() - 1)

        startDate.value = startOfDay(d)

        endDate.value = startOfDay(d)

    } else if (preset === 'this_week') {

        let dayOfWeek = today.getDay()

        const daysFromMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1

        const s = new Date(today)

        s.setDate(today.getDate() - daysFromMonday)

        const e = new Date(s)

        e.setDate(s.getDate() + 6)

        startDate.value = startOfDay(s)

        endDate.value = startOfDay(e)

    } else if (preset === 'last_week') {

        let dayOfWeek = today.getDay()

        const daysFromMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1

        const end = new Date(today)

        end.setDate(today.getDate() - daysFromMonday - 1)

        const start = new Date(end)

        start.setDate(end.getDate() - 6)

        startDate.value = startOfDay(start)

        endDate.value = startOfDay(end)

    } else if (preset === 'this_month') {

        startDate.value = new Date(y, m, 1)

        endDate.value = new Date(y, m + 1, 0)

    } else if (preset === 'last_month') {

        startDate.value = new Date(y, m - 1, 1)

        endDate.value = new Date(y, m, 0)

    } else if (preset === 'this_year') {

        startDate.value = new Date(y, 0, 1)

        endDate.value = new Date(y, 11, 31)

    } else if (preset === 'last_year') {

        startDate.value = new Date(y - 1, 0, 1)

        endDate.value = new Date(y - 1, 11, 31)

    }

    calendarMonth.value = new Date(startDate.value.getFullYear(), startDate.value.getMonth(), 1)

}

function pickDate(date) {

    if (!startDate.value || (startDate.value && endDate.value)) {

        startDate.value = startOfDay(date)

        endDate.value = null

        selectedPreset.value = 'custom_date'

        return

    }

    if (startOfDay(date) < startOfDay(startDate.value)) {

        endDate.value = startDate.value

        startDate.value = startOfDay(date)

    } else {

        endDate.value = startOfDay(date)

    }

}



const isSelectedDate = (date) => sameDay(date, startDate.value) || sameDay(date, endDate.value)

const isInRange = (date) => inRange(date, startDate.value, endDate.value)



function changeMonth(delta) {

    calendarMonth.value = new Date(calendarMonth.value.getFullYear(), calendarMonth.value.getMonth() + delta, 1)

}



function applyDateRange() {

    const { dateKey, fromKey, toKey } = dateFieldKeys(activeDateField.value)



    if (selectedPreset.value && selectedPreset.value !== 'custom_date') {

        form.value[dateKey] = selectedPreset.value

        form.value[fromKey] = ''

        form.value[toKey] = ''

    } else if (startDate.value && !endDate.value) {

        const oneDay = formatYmd(startDate.value)

        form.value[dateKey] = 'custom_date'

        form.value[fromKey] = oneDay

        form.value[toKey] = oneDay

    } else if (startDate.value && endDate.value) {

        form.value[dateKey] = 'custom_date'

        form.value[fromKey] = formatYmd(startDate.value)

        form.value[toKey] = formatYmd(endDate.value)

    }

    showDateModal.value = false

    // Apply once after the date modal Confirm — not while picking days.
    if (!hydratingFromQuery.value && (show.value || props.modelValue)) {
        applySearch({ keepOpen: true })
    }

}



const resetForm = () => {

    resetFormValues()

    show.value = false

    emit('search', { query: null, activePill: null, activeFilters: [] })

}



watch(() => normalizeResponsibleIds(form.value.responsible).join(','), async () => {

    const ids = normalizeResponsibleIds(form.value.responsible)

    rememberResponsiblePeople(allResponsiblePersons.value)

    if (hydratingFromQuery.value) return

    if (!ids.length) return

    const people = ids.map((id) =>

        allResponsiblePersons.value.find((person) => Number(person.id) === id)

        || pinnedResponsiblePersons.value.find((person) => Number(person.id) === id)

    ).filter(Boolean)

    if (!people.length) return



    syncingFromResponsible.value = true

    try {

        const teamIds = [...new Set(people.map((person) => Number(person.team_id)).filter((id) => Number.isFinite(id) && id > 0))]

        const branchIds = [...new Set(people.map((person) => normalizeOfficeId(person.branch_id || person.office_id || person.officeId)).filter((id) => id != null))]

        form.value.team = teamIds

        if (branchIds.length) {

            form.value.office = branchIds

            selectedOffice.value = [...branchIds]

        }



        await fetchTeamsWithFilter()

    } finally {

        syncingFromResponsible.value = false

    }

}, { immediate: false })



watch(

    () => normalizeResponsibleIds(form.value.team).join(','),

    async () => {

        if (hydratingFromQuery.value) return

        if (syncingFromResponsible.value) return

        const teamIds = normalizeResponsibleIds(form.value.team)

        if (!teamIds.length) {

            await Promise.all([

                fetchResponsiblePersonsWithFilter(),

                fetchTeamsWithFilter()

            ])

            await nextTick()

            pruneTeamAndResponsible()

            return

        }

        const branchIds = []

        teamIds.forEach((teamId) => {

            const team = allTeams.value.find((t) => Number(t.id) === Number(teamId))

            const bid = teamBranchId(team)

            if (bid != null && !branchIds.includes(bid)) branchIds.push(bid)

        })

        if (branchIds.length) {

            form.value.office = branchIds

            selectedOffice.value = [...branchIds]

        }

        await Promise.all([

            fetchResponsiblePersonsWithFilter(),

            fetchTeamsWithFilter()

        ])

        await nextTick()

        pruneTeamAndResponsible()

    },

)



watch(officeOptions, (newOptions) => {

    if (form.value.office && form.value.office.length && newOptions.length) {

        const normalizedSelection = normalizeOfficeSelection(form.value.office)

        const validOffices = normalizedSelection.filter(officeId =>

            newOptions.some(opt => normalizeOfficeId(opt.value) === officeId)

        )

        if (validOffices.length !== normalizedSelection.length) {

            form.value.office = validOffices

        } else {

            form.value.office = normalizedSelection

        }

        selectedOffice.value = [...form.value.office]

    }

}, { deep: true })



watch(() => form.value.createdOn, (newVal, oldVal) => {

    if (oldVal === 'custom_date' && newVal !== 'custom_date') {

        form.value.createdFrom = ''

        form.value.createdTo = ''

    }

})



watch(() => form.value.modifiedOn, (newVal, oldVal) => {

    if (oldVal === 'custom_date' && newVal !== 'custom_date') {

        form.value.modifiedFrom = ''

        form.value.modifiedTo = ''

    }

})

watch(() => form.value.assignedOn, (newVal, oldVal) => {

    if (oldVal === 'custom_date' && newVal !== 'custom_date') {

        form.value.assignedFrom = ''

        form.value.assignedTo = ''

    }

})

// Live-apply core text fields as the user types (no Enter / Search click required).
// Sole text debounce for the modal path (300–400ms). Board fetch is immediate afterward.
const LIVE_TEXT_SEARCH_MS = 400
let liveTextSearchTimer = null
watch(
    () => [
        form.value.leadName,
        form.value.firstName,
        form.value.workPhone,
        form.value.integrationId,
        form.value.countryCode,
        form.value.email,
    ].map((v) => String(v || '').trim()).join('\0'),
    () => {
        if (hydratingFromQuery.value) return
        if (!show.value && !props.modelValue) return
        clearTimeout(liveTextSearchTimer)
        liveTextSearchTimer = setTimeout(() => {
            liveTextSearchTimer = null
            if (isFormEmpty()) {
                emit('search', { query: null, activePill: null, activeFilters: [], keepOpen: true })
                return
            }
            applySearch({ keepOpen: true })
        }, LIVE_TEXT_SEARCH_MS)
    }
)






watch(() => form.value.stageId, (newVal) => {

    if (hydratingFromQuery.value) return

    const stageOrder = getSelectedStageOrder(newVal)

    

    if (form.value.qualityStatus) {

        const currentQuality = form.value.qualityStatus

        let isValidForStage = false

        

        if (stageOrder === 4) {

            isValidForStage = ['cold', 'warm', 'hot'].includes(currentQuality)

        } else if (stageOrder === 8) {

            isValidForStage = ['already_bought', 'lost_by_other_company', 'lost_by_our_company'].includes(currentQuality)

        } else if (stageOrder === 9) {

            isValidForStage = ['no_answer', 'contacted', 'wrong_person'].includes(currentQuality)

        } else if (stageOrder === 10) {

            isValidForStage = [

                'not_interested', 'wrong_contact_details', 'no_answer_multiple_calls','service_provider',

            'job_seeker', 'broker', 'registered_by_mistake','spam_leads', 'blacklist', 'duplication'

            ].includes(currentQuality)

        }

        

        if (!isValidForStage) {

            form.value.qualityStatus = ''

        }

    }

    

    if (stageOrder !== 2) {

        form.value.interactionResult = ''

    }

    if (newVal) {

        nextTick(() => {

            const temp = [...selectedLeadFieldIds.value]

            selectedLeadFieldIds.value = temp

        })

    }

})



watch(() => form.value.leadType, () => {

    if (validationErrors?.value?.leadType) {

        delete validationErrors.value.leadType

    }

})



watch(() => form.value.propertyStatus, () => {

    if (validationErrors?.value?.propertyStatus) {

        delete validationErrors.value.propertyStatus

    }

})



watch(() => form.value.budgetFrom, () => {

    if (validationErrors?.value?.budgetFrom) {

        delete validationErrors.value.budgetFrom

    }

})



watch(() => form.value.budgetTo, () => {

    if (validationErrors?.value?.budgetTo) {

        delete validationErrors.value.budgetTo

    }

})






const restoreSavedFields = async () => {
    try {
        const savedFields = localStorage.getItem(FIELD_STORAGE_KEY)
        console.log('Raw savedFields from localStorage:', savedFields)

        if (savedFields) {
            const parsed = JSON.parse(savedFields)
            console.log('Parsed saved fields:', parsed)

            if (Array.isArray(parsed) && parsed.length) {
                const allFieldIds = getAllFieldIds.value
                console.log('All available field IDs:', allFieldIds)

                const validFields = parsed.filter(id => allFieldIds.includes(id))
                // One-time: show newly added fields (Campaign ID) for users whose saved list predates them.
                try {
                    for (const newFieldId of ['integration_id', 'country_code']) {
                        const NEW_FIELDS_FLAG = `selectedLeadFields:added:${newFieldId}`
                        if (!localStorage.getItem(NEW_FIELDS_FLAG) && allFieldIds.includes(newFieldId)) {
                            if (!validFields.includes(newFieldId)) validFields.push(newFieldId)
                            localStorage.setItem(FIELD_STORAGE_KEY, JSON.stringify(validFields))
                            localStorage.setItem(NEW_FIELDS_FLAG, '1')
                        }
                    }
                } catch (e) { /* storage blocked — field still selectable in settings */ }
                console.log('Valid fields after filtering:', validFields)

                if (validFields.length === 0) {
                    console.warn('No valid fields found, using all fields')
                    selectedLeadFieldIds.value = [...allFieldIds]
                } else {
                    selectedLeadFieldIds.value = validFields
                }
            } else {
                selectedLeadFieldIds.value = [...getAllFieldIds.value]
            }
        } else {
            selectedLeadFieldIds.value = [...getAllFieldIds.value]
        }

        console.log('Final selectedLeadFieldIds after restore:', selectedLeadFieldIds.value)

        await nextTick()

        const sections = visibleSearchSections.value
        console.log('Sections after restore:', sections.map(s => ({
            title: s.title,
            fieldCount: s.fields.length,
            fieldIds: s.fields.map(f => f.id)
        })))

    } catch (error) {
        console.error('Error restoring saved fields:', error)
        selectedLeadFieldIds.value = [...getAllFieldIds.value]
    }
}



const defaultLeadFieldIds = computed(() => {

    return searchFieldsConfig.value

        .filter(f => !['quality_status', 'lead_type', 'property_status', 'budget_from', 'interaction_result'].includes(f.id))

        .map(f => f.id)

})



const getAllFieldIds = computed(() => {

    return searchFieldsConfig.value.map(f => f.id)

})



function restoreDefaultFields() {

    selectedLeadFieldIds.value = [...defaultLeadFieldIds.value]

    

    localStorage.setItem(FIELD_STORAGE_KEY, JSON.stringify(selectedLeadFieldIds.value))

    console.log('Reset to default fields:', selectedLeadFieldIds.value)

    if (window.$showNotification) {

        window.$showNotification('Default fields restored', 'success')

    }

}





watch(() => props.modelValue, () => {
    syncMobileSheetLock()
})

onMounted(async () => {
    syncMobileSheetFlag()
    mobileSheetMedia = window.matchMedia('(max-width: 768px)')
    mobileSheetMedia.addEventListener('change', onMobileSheetMediaChange)
    if (props.modelValue) syncMobileSheetLock()

    // Capture phase: several triggers in this form (budget trigger, date-range
    // trigger, the office multi-select) use @click.stop / @mousedown.stop, which
    // would otherwise stop the click before it ever reaches this document
    // listener — leaving the budget dropdown stuck open no matter what else on
    // the page gets clicked.
    document.addEventListener('click', onDocumentClick, true)
    updateUserFromStorage()

    try {
        // تحميل البيانات الأساسية فقط - المكاتب والمراحل ومصادر الفروع
        const [offices, stages, branchSources] = await Promise.all([
            fetchOffices(),
            fetchStages(),
            fetchBranchSources()
        ])

        officeOptions.value = offices || []
        stageOptions.value = stages || []
        branchSourceOptions.value = branchSources || []

        // استعادة الحقول المحفوظة
        await restoreSavedFields()
          const warm = () => {
    loadResponsiblePersons()
    if (canUseInactiveSales.value) loadInactiveSales()
}
    if (typeof requestIdleCallback === 'function') requestIdleCallback(warm, { timeout: 3000 })
    else setTimeout(warm, 1500)

        if (props.modelValue) {
            syncFormFromQuery(props.currentQuery)
            // تحميل بيانات السيلكتات التي لها قيم محددة
            await loadAllSelectDataForCurrentForm()
        }

        await nextTick()
    } catch (error) {
        console.error('Error initializing LeadSearchModal:', error)
    }
})


onBeforeUnmount(() => {

    if (liveTextSearchTimer) {
        clearTimeout(liveTextSearchTimer)
        liveTextSearchTimer = null
    }

    mobileSheetMedia?.removeEventListener('change', onMobileSheetMediaChange)
    setMobileSheetLock(false)
    document.documentElement.classList.remove('lead-search-desk-lock')

    document.removeEventListener('click', onDocumentClick, true)

    removeBudgetDropdownListeners()

    restoreSearchModalFocusTrap()

})

</script>

<style>
/* Source select options — global because the dropdown is appended to <body>. */
.source-opt--parent {
    font-weight: 600;
    color: #0b0736;
}

.source-opt--child {
    display: inline-block;
    padding-left: 16px;
    position: relative;
    color: #475569;
}

.source-opt--child::before {
    content: '';
    position: absolute;
    left: 4px;
    top: 50%;
    width: 7px;
    border-top: 1px solid #cbd5e1;
}

/* Hovered / keyboard-highlighted / already-selected option → white text on the dark row */
.vs__dropdown-option--highlight .source-opt,
.vs__dropdown-option--selected .source-opt {
    color: #fff;
}

.vs__dropdown-option--highlight .source-opt--child::before,
.vs__dropdown-option--selected .source-opt--child::before {
    border-top-color: rgba(255, 255, 255, 0.7);
}

/* "All Inactive" toggle next to the Inactive Sales title. */
.inactive-all-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 1px 8px;
    border: 1px solid #d6cfe0;
    border-radius: 999px;
    background: #fff;
    color: #5b4f6e;
    font-size: 11px;
    font-weight: 600;
    line-height: 18px;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.inactive-all-btn:hover {
    border-color: var(--color-primary);
    color: var(--color-primary);
}

.inactive-all-btn--on,
.inactive-all-btn--on:hover {
    background: var(--gradient-primary) !important;
    border-color: var(--color-primary);
    color: #ffffff !important;
}

.inactive-picked-check {
    font-size: 16px;
    color: var(--color-primary);
}

.vs__dropdown-option--highlight .inactive-picked-check {
    color: inherit;
}

/* Website → Micro Websites → each micro site: one level deeper. */
.source-opt--grandchild {
    padding-left: 32px;
}

.source-opt--grandchild::before {
    left: 20px;
}
</style>

<style scoped>
/* Add selected indicator style */
.selected-indicator {
    margin-left: 4px;
    font-size: 12px;
}

/* Keep all existing styles from your original code */
.lead-search-dropdown-panel {
    width: 1000px;
    max-width: calc(100vw - 32px);
    min-height: 460px;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.12);
    background: #fff;
    /* overflow: hidden; */
    position: relative;
    animation: lead-search-in 200ms cubic-bezier(0.2, 0.7, 0.2, 1);
}

.lead-search-shell {
    position: relative;
    animation: lead-search-in 200ms cubic-bezier(0.2, 0.7, 0.2, 1);
}

@keyframes lead-search-in {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .lead-search-shell,
    .lead-search-dropdown-panel,
    .pill-btn,
    .city-child-btn {
        animation: none;
        transition: none;
        transform: none;
    }
}

.lead-search-initial-loader {
    position: absolute;
    inset: 0;
    z-index: 10070;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(2px);
    border-radius: 12px;
}

.lead-search-initial-loader__spinner {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 3px solid #E2E8F0;
    border-top-color: var(--color-primary);
    animation: lead-search-spin 0.8s linear infinite;
}

.lead-search-initial-loader__text {
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    letter-spacing: 0.02em;
}

@keyframes lead-search-spin {
    to { transform: rotate(360deg); }
}

.lead-search-container {
    min-height: 460px;
    background: #fff;
    border-radius: 12px;
    /* overflow: hidden; */
}

.sidebar-pills {
    min-width: 221px;
    background: #f8fafc;
    padding: 16px 14px !important;
        border-radius: 12px;
}

.pill-btn {
    border: none;
    background: #fff;
    border-radius: 100px;
    font-size: 12px;
    font-weight: 500;
    color: #475569;
    min-height: 30px;
    padding: 0 12px;
    text-align: center;
    transition: background 160ms ease, border-color 160ms ease, color 160ms ease, transform 120ms ease;
    border: 1px solid #E2E8F0;
    width: fit-content;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.pill-btn:hover {
    border-color: #d7c3e4;
    color: var(--color-primary);
}

.pill-btn.active:hover {
    border-color: var(--color-primary);
    color: #fff;
}

.pill-btn:active {
    transform: scale(0.98);
}

.pill-btn:focus-visible,
.city-child-btn:focus-visible,
.lead-search-desk-close:focus-visible {
    outline: 2px solid var(--color-primary);
    outline-offset: 2px;
}

.pill-btn.active {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    border-color: var(--color-primary);
}

.pill-count {
    min-width: 20px;
    height: 20px;
    border-radius: 999px;
    background: #e2e8f0;
    color: #334155;
    font-size: 11px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 6px;
}

.pill-btn.active .pill-count {
    background: rgba(255, 255, 255, 0.18);
    color: #ffffff;
}

.city-children-wrap {
    margin-top: -6px;
    padding: 8px 8px 2px 8px;
    border-radius: 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.city-children-title {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    padding: 0 4px;
}

.city-child-btn {
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #334155;
    border-radius: 10px;
    padding: 6px 10px;
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    transition: all 0.16s ease;
}

.city-child-btn:hover {
    background: #fbf8fc;
    border-color: #d7c3e4;
    color: var(--color-primary);
}

.city-child-btn:active {
    transform: scale(0.98);
}

.city-child-btn.active {
    background: rgba(var(--color-primary-rgb), 0.1);
    border-color: var(--color-primary);
    color: var(--color-primary);
}

.city-children-empty {
    padding: 4px 8px 8px;
    font-size: 11px;
    color: #94a3b8;
}

.city-child-list-enter-active,
.city-child-list-leave-active {
    transition: opacity 0.15s ease, transform 0.15s ease;
}

.city-child-list-enter-from,
.city-child-list-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}

.form-content-wrapper {
    padding: 20px 14px !important;
    display: flex;
    flex-direction: column;
    min-height: 0;
}

.search-sections-wrap {
    max-height: 58vh;
    overflow-y: auto;
    padding-right: 4px;
    flex: 1 1 auto;
    min-height: 0;
}

.search-sections-wrap {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.search-modal-footer {
    flex-shrink: 0;
    border-top: 1px solid #eef2f7;
    padding-top: 12px !important;
    margin-top: 12px !important;
    background: #fff;
}

.search-modal-footer__actions {
    margin-left: auto;
}

.search-section-card {
    background: #fff;
    border: 1px solid var(--color-primary-border);
    border-radius: 12px;
    padding: 0 0 10px;
    overflow: hidden;
    box-shadow: none;
}

.search-section-title {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 10px;
    padding: 10px 12px;
    border-bottom: 1px solid var(--color-primary-border);
    background: linear-gradient(90deg, var(--color-primary-soft) 0%, #ffffff 72%);
    color: var(--color-primary, #733E87) !important;
    -webkit-text-fill-color: var(--color-primary, #733E87) !important;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

.search-section-title::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 1px;
    background: var(--gradient-primary);
    transform: rotate(45deg);
    flex-shrink: 0;
}

@media (max-width: 1199px) {
    .lead-search-dropdown-panel {
        width: calc(100vw - 24px);
        max-width: calc(100vw - 24px);
    }

    .lead-search-container {
        min-height: auto;
    }

    .sidebar-pills {
        min-width: 190px;
        padding: 14px !important;
    }
}

@media (max-width: 991px) {
    .lead-search-container {
        flex-direction: column;
    }

    .sidebar-pills {
        width: 100%;
        min-width: 100%;
        border-right: none !important;
        border-bottom: 1px solid #E2E8F0;
        padding: 12px !important;
        flex-direction: row !important;
        flex-wrap: wrap;
        gap: 8px !important;
    }

    .form-content-wrapper {
        padding: 14px 12px !important;
    }
}

@media (max-width: 767px) {
    .lead-search-dropdown-panel {
        width: calc(100vw - 12px);
        max-width: calc(100vw - 12px);
        min-height: auto;
        border-radius: 10px;
    }

    .lead-search-container {
        border-radius: 10px;
    }

    .search-section-card .row {
        --bs-gutter-x: 0.75rem;
        --bs-gutter-y: 0.5rem;
    }

    .search-section-card .col-md-6 {
        width: 100%;
    }

    .close-btn {
        right: 6px;
    }

    .btn-reset, .btn-search, .btn-cancel, .btn-apply {
        padding: 8px 16px;
        font-size: 13px;
    }

    .search-modal-footer {
        position: sticky;
        /* Keep footer actions fully above the fixed bottom Lead/Listing navigation */
        bottom: calc(72px + env(safe-area-inset-bottom, 0px));
        z-index: 100050;
        padding: 10px 2px calc(8px + env(safe-area-inset-bottom, 0px)) !important;
        margin-top: 10px !important;
    }

    .search-modal-footer__actions {
        width: 100%;
        gap: 10px !important;
        justify-content: flex-end;
        flex-wrap: nowrap;
    }

    .search-modal-footer__actions .btn-reset,
    .search-modal-footer__actions .btn-search {
        min-width: 110px;
    }

    .search-sections-wrap {
        /* Prevent last fields from being hidden behind the sticky footer + bottom nav */
        padding-bottom: calc(72px + env(safe-area-inset-bottom, 0px) + 24px);
    }
}

.close-btn {
        position: absolute;
    top: 8px;
    right: -61px;
    width: 83px;
    height: 49px;
    color: #ffffff !important;
    font-size: 18px;
    line-height: 1;
    box-shadow: rgba(15, 23, 42, 0.2) 0px 8px 16px;
    z-index: -1;
    display: flex;
    justify-content: center;
    align-items: center;
    border-width: 1px;
    border-style: solid;
    border-color: rgba(var(--color-primary-rgb), 0.75);
    border-image: initial;
    border-radius: 999px;
    background: var(--gradient-primary) !important;
    padding: 0px;
    transition: filter 0.2s;
}

.form-label-custom {
    display: block;
    font-size: 12px;
    font-weight: 500;
    color: #000000;
    margin-bottom: 4px;
}

.custom-input {
    height: 40px !important;
    border-radius: 9px !important;
    border: 1px solid #E2E8F0 !important;
    font-size: 12px !important;
    color: #64748B !important;
    font-family: 'Montserrat';
}

.custom-input::placeholder {
    color: #94a3b8 !important;
    opacity: 1;
    font-size: 12px !important;
    font-family: 'Montserrat';
}

.custom-date-trigger {
    width: 100%;
    height: 40px;
    border-radius: 9px;
    border: 1px solid #E2E8F0;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 12px;
    font-size: 12px;
    color: #64748B;
    font-family: 'Montserrat';
}

.custom-date-trigger:hover {
    border-color: #cbd5e1;
}


.budget-field-wrap {
    position: relative;
}

/* Teleported to body so modal overflow:hidden does not clip the panel. Must sit above
 * the search modal (which uses z-index 15000+ when teleported from the navbar dropdown). */
.budget-dropdown--portal {
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    box-shadow: 0 10px 24px rgba(2, 6, 23, 0.12);
    padding: 10px;
    z-index: 100003 !important;
}

.budget-from-to-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
}

.budget-col {
    min-width: 0;
}

.budget-input-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}

.budget-dropdown-input {
    height: 38px !important;
}

.location-option {
    display: flex;
    align-items: flex-start;
    gap: 8px;
}

.location-option-icon {
    color: #64748b;
    margin-top: 2px;
}

.location-option-text {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.location-option-name {
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
}

.location-option-subtitle {
    font-size: 11px;
    color: #64748b;
}

:deep(.vs__dropdown-option--highlight .location-option-name),
:deep(.vs__dropdown-option--selected .location-option-name),
:deep(.vs__dropdown-option--highlight .location-option-subtitle),
:deep(.vs__dropdown-option--selected .location-option-subtitle),
:deep(.vs__dropdown-option--highlight .location-option-icon),
:deep(.vs__dropdown-option--selected .location-option-icon) {
    color: #fff !important;
}

.location-selected {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.location-selected-name {
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.2;
}

.location-selected-subtitle {
    font-size: 11px;
    color: #64748b;
    line-height: 1.2;
}


/* Teleported to body so search modal/dropdown overflow does not clip the calendar */
.lr-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(2, 6, 23, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    /* Above navbar search panel (15000) and kanban overlays */
    z-index: 100002;
    padding: 12px;
}

.lr-date-modal {
    width: min(860px, 96vw);
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 25px 80px rgba(2, 6, 23, 0.25);
    display: grid;
    grid-template-columns: 220px 1fr;
    overflow: hidden;
}

.lr-date-left {
    background: #f8fafc;
    border-right: 1px solid #e2e8f0;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.lr-date-preset {
    border: 1px solid #e2e8f0;
    background: #fff;
    border-radius: 10px;
    padding: 7px 10px;
    font-size: 12px;
    color: #334155;
    text-align: left;
    transition: all .15s ease;
}

.lr-date-preset.active {
    background: var(--gradient-primary) !important;
    border-color: var(--color-primary);
    color: #ffffff !important;
}

.lr-date-right {
    padding: 14px;
}

.lr-calendar-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
    font-weight: 700;
    color: #0f172a;
}

.lr-calendar-head button {
    border: 1px solid #e2e8f0;
    background: #fff;
    border-radius: 9px;
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    line-height: 1;
}

.lr-calendar-head button iconify-icon {
    font-size: 16px;
    line-height: 1;
}

.lr-weekdays {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 6px;
    margin-bottom: 6px;
}

.lr-weekdays span {
    text-align: center;
    font-size: 11px;
    color: #64748b;
    font-weight: 700;
}

.lr-calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 6px;
}

.lr-day {
    border: 1px solid #e2e8f0;
    background: #fff;
    border-radius: 10px;
    min-height: 34px;
    font-size: 12px;
    color: #334155;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    padding: 0;
}

.lr-day.muted {
    opacity: .45;
}

.lr-day.selected {
    background: var(--gradient-primary) !important;
    border-color: var(--color-primary);
    color: #ffffff !important;
}

.lr-day.inrange:not(.selected) {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}

.lr-date-actions.large {
    margin-top: 12px;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* Custom v-select styles */
:deep(.custom-v-select) {
    font-family: 'Montserrat';
}

:deep(.custom-v-select .vs__dropdown-toggle) {
    height: 40px;
    border-radius: 9px;
    border: 1px solid #E2E8F0;
    background: #fff;
    padding: 0 8px;
    display: flex !important;
    align-items: center !important;
    box-sizing: border-box;
}

:deep(.custom-v-select .vs__selected-options) {
    display: flex !important;
    flex-wrap: nowrap;
    overflow: hidden;
    max-width: calc(100% - 30px);
    min-width: 0;
    flex: 1 1 auto;
    align-items: center !important;
    align-self: center !important;
    height: auto !important;
}

:deep(.custom-v-select.vs--single .vs__selected-options) {
    align-items: center !important;
}

:deep(.custom-v-select:not(.office-multi-select) .vs__selected) {
    font-size: 12px;
    color: #64748B;
    margin: 0;
    padding: 0;
    white-space: nowrap;
    text-overflow: ellipsis;
    overflow: hidden;
    max-width: 100%;
    display: flex !important;
    align-items: center !important;
    align-self: center !important;
    height: auto !important;
    min-width: 0;
    line-height: 1.35 !important;
    box-sizing: border-box;
}

/* Branch multi-select: show all selected options clearly */
:deep(.office-multi-select .vs__selected-options) {
    flex-wrap: wrap !important;
    overflow: visible !important;
    max-width: calc(100% - 30px);
    gap: 4px;
    padding-top: 4px;
    padding-bottom: 4px;
    align-items: center !important;
    align-self: center !important;
    height: auto !important;
}

:deep(.office-multi-select .vs__selected) {
    display: inline-flex !important;
    align-items: center;
    line-height: 1.2 !important;
    margin: 0 !important;
    padding: 2px 8px !important;
    border-radius: 999px;
    background: #eef2ff;
    border: 1px solid #c7d2fe;
    color: #1e3a8a;
    font-size: 12px;
    white-space: nowrap;
}

:deep(.custom-v-select .vs__search) {
    font-size: 12px;
    color: #64748B;
    margin: 0;
}

:deep(.office-multi-select .vs__search) {
    min-width: 80px;
    line-height: 1.4;
}

:deep(.custom-v-select:not(.office-multi-select) .vs__search) {
    padding: 0 4px;
    flex: 1 1 0% !important;
    min-width: 0 !important;
    width: auto !important;
    align-self: center !important;
    height: auto !important;
    line-height: 1.35 !important;
    box-sizing: border-box !important;
}

:deep(.custom-v-select.vs--single input.vs__search) {
    line-height: 1.35 !important;
}

:deep(.custom-v-select .vs__placeholder) {
    align-self: center !important;
    display: flex !important;
    align-items: center !important;
    height: auto !important;
    margin: 0 !important;
}

:deep(.custom-v-select .vs__search::placeholder) {
    color: #94a3b8;
    font-size: 12px;
}

:deep(.custom-v-select .vs__actions) {
    padding: 0 8px;
    align-self: center !important;
    display: flex !important;
    align-items: center !important;
}

:deep(.custom-v-select .vs__open-indicator-icon) {
    font-size: 13px;
    color: #cfdbec;
}

:deep(.custom-v-select svg) {
    vertical-align: middle !important;
}

:deep(.vs__dropdown-menu) {
    border: 1px solid #E2E8F0;
    box-shadow: 0px 10px 30px rgba(0, 0, 0, 0.1);
    padding: 0;
    /*margin-top: 5px;*/
    z-index: 1100;
}

:deep(.vs__dropdown-option) {
    padding: 5px 10px;
    font-size: 12px;
    color: #475569;
    transition: all 0.2s;
      font-size: 14px !important;
}

:deep(.vs__dropdown-option--highlight) {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
}

:deep(.vs__dropdown-option--selected) {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
}

.footer-link {
    font-size: 14px;
    color: #3B82F6;
    font-weight: 500;
}

.btn-reset,.btn-cancel {
    background: #F4F4F4;
    border: none;
    padding: 10px 25px;
    border-radius: 100px;
    font-size: 14px;
    color: #0B0736;
}

.btn-search,.btn-apply {
    background: var(--gradient-primary) !important;
    border: none;
    padding: 10px 25px;
    border-radius: 100px;
    font-size: 14px;
    color: #ffffff !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.btn-search:disabled,
.btn-reset:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.btn-search-spinner {
    font-size: 16px;
    animation: lead-search-spin 0.75s linear infinite;
}

@keyframes lead-search-spin {
    to { transform: rotate(360deg); }
}

/* Responsible person / team select — same info density as ResponsiblePersonSection
 * modal. append-to-body physically detaches .vs__dropdown-menu from being a DOM
 * descendant of .lead-search-rp-select (vue-select does a raw document.body.appendChild,
 * not a Vue Teleport), so that ancestor class can never match here — :has() identifies
 * the right menu/option by its rendered content instead, which survives the move. */
:deep(.vs__dropdown-menu:has(.lead-rp-opt)),
:deep(.vs__dropdown-menu:has(.lead-rp-opt-placeholder)) {
    max-height: min(360px, 55vh) !important;
}

:deep(.vs__dropdown-option:has(.lead-rp-opt)),
:deep(.vs__dropdown-option:has(.lead-rp-opt-placeholder)) {
    padding: 8px 10px !important;
    white-space: normal !important;
      font-size: 14px !important;
}

:deep(.lead-rp-multi.custom-v-select .vs__dropdown-toggle) {
    height: 40px !important;
    min-height: 40px;
}

:deep(.lead-rp-multi .vs__selected-options) {
    flex-wrap: nowrap !important;
    overflow-x: auto !important;
    overflow-y: hidden !important;
    gap: 4px;
}

:deep(.lead-rp-multi .vs__selected) {
    width: auto !important;
    max-width: none !important;
    min-width: 0 !important;
    flex: 0 0 auto !important;
    overflow: visible !important;
    margin: 0 !important;
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
    white-space: nowrap !important;
}

.lead-rp-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 26px;
    padding: 0 8px 0 3px;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    background: #f8fafc;
    white-space: nowrap;
}

.lead-rp-chip img {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
}

.lead-rp-chip span {
    font-size: 12px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1;
}

:deep(.lead-search-rp-select .vs__selected) {
    line-height: 1.35 !important;
    white-space: normal !important;
    min-height: 0 !important;
    display: flex !important;
    align-items: center !important;
    align-self: center !important;
    height: auto !important;
    padding: 0 2px !important;
    box-sizing: border-box;
}

.lead-rp-opt-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    border: 1px solid #e2e8f0;
}

.lead-rp-sel-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    border: 1px solid #e2e8f0;
}

.lead-rp-sel-name {
    font-size: 13px;
    color: #1e293b;
}

.lead-rp-sel-meta {
    font-size: 11px;
    margin-top: 1px;
}

.lead-rp-opt .user-item-name {
    font-weight: 600;
    font-size: 14px;
    color: #0B0736;
    text-transform: capitalize;
}

.lead-rp-opt .user-position-badge {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #475569;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 999px;
}

.lead-rp-opt .user-item-meta-line {
    margin-top: 2px;
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    font-size: 11px;
    color: #64748b;
}

.lead-rp-opt .meta-value {
    font-weight: 500;
    color: #334155;
}

.lead-rp-opt .meta-divider {
    color: #cbd5e1;
}

:deep(.vs__dropdown-option--highlight .user-item-name),
:deep(.vs__dropdown-option--selected .user-item-name) {
    color: #fff !important;
}

:deep(.vs__dropdown-option--highlight .user-item-meta-line),
:deep(.vs__dropdown-option--selected .user-item-meta-line) {
    color: #f1f5f9 !important;
}

:deep(.vs__dropdown-option--highlight .meta-value),
:deep(.vs__dropdown-option--selected .meta-value) {
    color: #fff !important;
}

:deep(.vs__dropdown-option--highlight .user-position-badge),
:deep(.vs__dropdown-option--selected .user-position-badge) {
    background: rgba(255, 255, 255, 0.15) !important;
    border-color: rgba(255, 255, 255, 0.4) !important;
    color: #fff !important;
}

:deep(.vs__dropdown-option--highlight .meta-divider),
:deep(.vs__dropdown-option--selected .meta-divider) {
    color: rgba(255, 255, 255, 0.6) !important;
}

.lead-search-dropdown-panel--sheet {
    width: 100% !important;
    max-width: 100% !important;
    min-height: 0 !important;
    height: 100%;
    max-height: 100dvh;
    border: none;
    border-radius: 0;
    box-shadow: none;
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    overflow: hidden;
    background: #f7f6f9;
}

.lead-search-sheet-header {
    flex-shrink: 0;
    display: grid;
    grid-template-columns: 36px 1fr auto;
    align-items: center;
    gap: 8px;
    min-height: 0;
    padding: calc(8px + env(safe-area-inset-top, 0px)) 14px 8px;
    background: #fff;
    border-bottom: none;
}

.lead-search-sheet-title {
    margin: 0;
    font-family: inherit;
    font-size: 13px !important;
    font-weight: 600 !important;
    letter-spacing: -0.01em;
    line-height: 1.2;
    text-align: center;
    color: #1c1730;
}

.lead-search-sheet-back,
.lead-search-sheet-clear {
    border: none;
    background: transparent;
    color: var(--color-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.lead-search-sheet-back {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #f4f2f7;
    color: #1c1730;
    font-size: 18px;
}

.lead-search-sheet-clear {
    min-width: 44px;
    height: 36px;
    font-size: 15px;
    font-weight: 700;
    color: var(--color-primary) !important;
    -webkit-text-fill-color: var(--color-primary) !important;
}

.lead-search-sheet-clear:disabled {
    opacity: 0.5;
}

.lead-search-sheet-chips {
    flex-shrink: 0;
    background: #fff;
    border: none;
    border-radius: 16px;
    margin: 8px 12px 0;
    padding: 8px 10px 4px;
    overflow: hidden;
}

.lead-search-sheet-chips :deep(.lfs) {
    margin-bottom: 0;
    padding: 0;
}

.lead-search-sheet-chips :deep(.lfs-bar) {
    gap: 4px 8px;
    padding: 0;
    flex-wrap: wrap;
    overflow: hidden;
}

.lead-search-sheet-chips :deep(.lfs-segment) {
    flex-direction: row;
    align-items: center;
    gap: 6px;
}

.lead-search-sheet-chips :deep(.lfs-segment__label) {
    font-size: 9px;
    letter-spacing: 0.06em;
}

.lead-search-sheet-chips :deep(.lfs-pills) {
    gap: 4px;
}

.lead-search-sheet-chips :deep(.lfs-pill) {
    min-height: 36px;
    padding: 6px 12px;
    gap: 6px;
    font-size: 13px;
    border-radius: 999px;
    border: 1px solid #ece7f2;
    background: #ffffff;
    box-shadow: none;
}

.lead-search-sheet-chips :deep(.lfs-pill.is-active) {
    background: var(--color-primary-soft) !important;
    border-color: var(--color-primary-muted) !important;
    color: var(--color-primary) !important;
}

.lead-search-sheet-chips :deep(.lfs-pill__icon) {
    width: 12px;
    height: 12px;
}

.lead-search-sheet-chips :deep(.lfs-pill__count) {
    font-size: 11px;
}

.lead-search-container--sheet {
    flex: 1 1 auto;
    min-height: 0;
    min-width: 0;
    width: 100%;
    border-radius: 0;
    background: transparent;
    overflow: hidden;
    flex-direction: column !important;
    padding: 8px 12px 0;
    gap: 8px;
}

.lead-search-dropdown-panel--sheet .sidebar-pills {
    width: 100%;
    min-width: 0;
    max-width: 100%;
    flex-direction: row !important;
    flex-wrap: wrap;
    align-content: flex-start;
    border: none !important;
    border-radius: 16px;
    background: #fff;
    padding: 12px !important;
    gap: 8px !important;
    margin: 0;
    max-height: none;
    overflow: visible;
    flex-shrink: 0;
}

.lead-search-dropdown-panel--sheet .pill-btn {
    min-height: 36px;
    padding: 0 14px;
    font-size: 13px;
    background: #ffffff;
    border: 1px solid #ece7f2;
    border-radius: 999px;
    color: #3f3a4d;
    touch-action: manipulation;
}

.lead-search-dropdown-panel--sheet .pill-btn.active {
    background: var(--gradient-primary) !important;
    border-color: transparent !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
}

.lead-search-dropdown-panel--sheet .pill-btn.active .pill-count,
.lead-search-dropdown-panel--sheet .pill-btn.active .selected-indicator {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
}

.lead-search-dropdown-panel--sheet .city-children-wrap {
    width: 100%;
}

.lead-search-dropdown-panel--sheet .city-child-btn {
    min-height: 40px;
}

.lead-search-dropdown-panel--sheet .form-content-wrapper {
    flex: 1 1 auto;
    min-height: 0;
    min-width: 0;
    overflow: hidden;
    padding: 0 !important;
    background: transparent;
}

.lead-search-dropdown-panel--sheet .search-sections-wrap {
    display: block !important;
    height: auto !important;
    max-height: none !important;
    flex: 1 1 auto;
    min-height: 0;
    overflow-x: hidden;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
    padding: 4px 2px 16px;
    background: transparent;
}

.lead-search-dropdown-panel--sheet .search-section-card--client-requirement {
    order: -2;
}

.lead-search-dropdown-panel--sheet .search-sections-wrap > .lead-search-sheet-chips {
    order: -1;
    margin: 0;
}

.lead-search-dropdown-panel--sheet .search-section-card {
    display: block !important;
    flex: none !important;
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    overflow: visible !important;
    border-radius: 18px;
    border: 1px solid #f0eaf6;
    padding: 4px 12px 14px;
    margin: 0 0 12px;
    max-width: 100%;
    box-sizing: border-box;
    background: #ffffff;
}

.lead-search-dropdown-panel--sheet .search-section-card .row,
.lead-search-dropdown-panel--sheet .search-section-card [class*="col-"] {
    display: block !important;
    width: 100% !important;
    height: auto !important;
    max-height: none !important;
    min-height: 0 !important;
    overflow: visible !important;
    flex: none !important;
}

.lead-search-dropdown-panel--sheet .search-section-title {
    display: block;
    margin: 0 0 10px;
    padding: 12px 2px 0;
    border: none;
    background: transparent;
    color: #3f3a4d !important;
    -webkit-text-fill-color: #3f3a4d !important;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 0;
    text-transform: none;
}

.lead-search-dropdown-panel--sheet .search-section-title::before {
    display: none;
}

.lead-search-dropdown-panel--sheet .search-section-card .row {
    --bs-gutter-x: 0;
    --bs-gutter-y: 12px;
    margin-left: 0;
    margin-right: 0;
    max-width: 100%;
}

.lead-search-dropdown-panel--sheet .search-section-card .col-md-6 {
    width: 100%;
    max-width: 100%;
    flex: 0 0 100%;
    padding-left: 0;
    padding-right: 0;
    min-width: 0;
}

.lead-search-dropdown-panel--sheet .search-section-card .row:has(> .sheet-date-col + .sheet-date-col) {
    display: flex !important;
    flex-wrap: wrap !important;
    column-gap: 10px;
}

.lead-search-dropdown-panel--sheet .search-section-card .row:has(> .sheet-date-col + .sheet-date-col) > .sheet-date-col {
    display: block !important;
    width: calc(50% - 5px) !important;
    max-width: calc(50% - 5px) !important;
    flex: 0 0 calc(50% - 5px) !important;
}

.lead-search-dropdown-panel--sheet .sheet-date-col .form-label-custom {
    white-space: nowrap;
}

.lead-search-dropdown-panel--sheet .sheet-date-col .custom-date-trigger {
    font-size: 13px !important;
    padding: 0 10px !important;
    gap: 6px;
}

.lead-search-dropdown-panel--sheet .sheet-date-col .custom-date-trigger span {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.lead-search-dropdown-panel--sheet .form-label-custom {
    font-size: 13px;
    font-weight: 600;
    color: #1e1b2e;
    margin-bottom: 6px;
}

.lead-search-dropdown-panel--sheet .custom-input,
.lead-search-dropdown-panel--sheet .custom-date-trigger,
.lead-search-dropdown-panel--sheet :deep(.vs__dropdown-toggle) {
    display: block !important;
    width: 100% !important;
    min-height: 48px !important;
    height: 48px !important;
    font-size: 16px !important;
    max-width: 100%;
    box-sizing: border-box;
    border-radius: 14px !important;
    border: 1px solid #ece7f2 !important;
    background: #f7f4fa !important;
    color: #1c1730 !important;
    -webkit-text-fill-color: #1c1730 !important;
    opacity: 1 !important;
    pointer-events: auto !important;
    padding: 0 14px !important;
}

.sheet-chip-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.sheet-chip {
    min-height: 36px;
    padding: 0 14px;
    border-radius: 999px;
    border: 1px solid #ece7f2;
    background: #ffffff;
    color: #3f3a4d;
    font-size: 13px;
    font-weight: 600;
}

.sheet-chip.is-on {
    background: var(--color-primary-soft);
    border-color: var(--color-primary-muted);
    color: var(--color-primary);
    -webkit-text-fill-color: var(--color-primary);
}

.sheet-budget {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.sheet-budget__box {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 0;
    padding: 10px 12px;
    border-radius: 14px;
    background: #f7f4fa;
    border: 1px solid #ece7f2;
    color: #8b8498;
    font-size: 12px;
    font-weight: 600;
}

.sheet-budget__input {
    width: 100%;
    border: none;
    background: transparent;
    color: #1c1730;
    font-size: 16px;
    font-weight: 700;
    padding: 0;
    outline: none;
}

.lead-search-dropdown-panel--sheet :deep(.vs__search),
.lead-search-dropdown-panel--sheet :deep(.vs__selected) {
    font-size: 16px !important;
}

.lead-search-dropdown-panel--sheet .custom-v-select,
.lead-search-dropdown-panel--sheet .budget-field-wrap,
.lead-search-dropdown-panel--sheet :deep(.crm-phone-input) {
    width: 100%;
    max-width: 100%;
    min-width: 0;
}

.lead-search-dropdown-panel--sheet .search-modal-footer {
    position: static;
    left: auto;
    right: auto;
    bottom: auto;
    z-index: 2;
    flex-shrink: 0;
    margin: 0 !important;
    padding: 10px 12px calc(12px + env(safe-area-inset-bottom, 0px)) !important;
    background: #f7f6f9;
    border-top: none;
    box-shadow: none;
}

.lead-search-dropdown-panel--sheet .search-modal-footer__actions {
    width: 100%;
    display: flex;
    gap: 10px !important;
    justify-content: stretch;
}

.lead-search-dropdown-panel--sheet .search-modal-footer__actions .btn-reset {
    display: none;
}

.lead-search-dropdown-panel--sheet .search-modal-footer__actions .btn-search {
    flex: 1 1 auto;
    width: 100%;
    min-width: 0;
    min-height: 48px;
    border-radius: 999px;
    font-size: 15px;
    font-weight: 700;
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    border: none !important;
    touch-action: manipulation;
}

.lead-search-dropdown-panel--sheet .close-btn {
    display: none;
}

.lead-search-desk-head {
    display: none;
}

@media (min-width: 769px) {
    .lead-search--desk.lead-search-dropdown-panel {
        width: min(860px, 100%);
        max-width: 100%;
        margin-left: auto;
        max-height: min(540px, calc(100dvh - 120px));
        display: flex;
        flex-direction: column;
        background: #fff;
        border: 1px solid #eceef2;
        border-radius: 16px;
        box-shadow: 0 18px 48px rgba(28, 25, 38, 0.14);
        overflow: hidden;
    }

    .lead-search--desk .lead-search-container {
        flex: 1 1 auto;
        min-height: 0;
        max-height: none;
        background: #fff;
        border-radius: 0 0 18px 18px;
        align-items: stretch;
        overflow: hidden;
    }

    .lead-search--desk .lead-search-desk-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-shrink: 0;
        padding: 10px 14px;
        background: #fff;
        border-bottom: 1px solid #f0e8f4;
    }

    .lead-search--desk .lead-search-desk-head__copy {
        display: flex;
        align-items: baseline;
        gap: 8px;
        min-width: 0;
        flex-wrap: wrap;
    }

    .lead-search--desk .lead-search-desk-title {
        margin: 0;
        font-size: 14px !important;
        line-height: 1.2 !important;
        font-weight: 700;
        letter-spacing: 0;
        color: #2a2230;
    }

    .lead-search--desk .lead-search-desk-title::before {
        content: '';
        display: inline-block;
        width: 7px;
        height: 7px;
        margin-right: 7px;
        border-radius: 2px;
        background: var(--gradient-primary) !important;
        transform: translateY(-1px) rotate(45deg);
    }

    .lead-search--desk .lead-search-desk-sub {
        margin: 0;
        font-size: 11px;
        line-height: 1.3;
        font-weight: 500;
        color: #8d8496;
    }

    .lead-search--desk .lead-search-desk-close {
        flex-shrink: 0;
        width: 26px;
        height: 26px;
        border: none;
        border-radius: 50%;
        background: #f4f0f6;
        color: #5c5366;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        padding: 0;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .lead-search--desk .lead-search-desk-close:hover {
        background: #ece8f1;
        color: var(--color-primary);
    }

    .lead-search--desk .form-content-wrapper > .close-btn {
        display: none;
    }

    .lead-search--desk .sidebar-pills {
        background: #faf6fb;
        border-right: 1px solid #f0e6f4 !important;
        border-radius: 0;
        padding: 12px 12px !important;
        gap: 6px !important;
        align-self: stretch;
        max-height: 100%;
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    .lead-search--desk .pill-btn {
        width: fit-content;
        min-height: 26px;
        padding: 0 10px;
        border-radius: 999px;
        border: 1px solid #eadff0;
        background: #fff;
        color: #5c5366;
        font-size: 11px;
        font-weight: 600;
        box-shadow: none;
        transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .lead-search--desk .pill-btn:hover {
        border-color: #d7c3e4;
        color: var(--color-primary);
        background: #fbf8fc;
    }

    .lead-search--desk .pill-btn.active {
        background: var(--gradient-primary) !important;
        border-color: var(--color-primary);
        color: #ffffff !important;
        -webkit-text-fill-color: #ffffff !important;
    }

    .lead-search--desk .pill-count {
        background: #f3f4f6;
        color: #3f3f46;
    }

    .lead-search--desk .pill-btn.active .pill-count,
    .lead-search--desk .pill-btn.active .selected-indicator {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff !important;
        -webkit-text-fill-color: #ffffff !important;
    }

    .lead-search--desk .city-children-wrap {
        background: #fafafa;
        border: 1px solid #eeeef2;
        border-radius: 12px;
        box-shadow: none;
    }

    .lead-search--desk .city-child-btn {
        border-radius: 999px;
        background: #fff;
        border-color: #eadff0;
        color: #5c5366;
        min-height: 26px;
        font-size: 11px;
    }

    .lead-search--desk .city-child-btn:hover {
        border-color: #d7c3e4;
        background: #fbf8fc;
        color: var(--color-primary);
    }

    .lead-search--desk .city-child-btn.active {
        background: var(--gradient-primary) !important;
        border-color: var(--color-primary);
        color: #ffffff !important;
        -webkit-text-fill-color: #ffffff !important;
    }

    .lead-search--desk .form-content-wrapper {
        padding: 10px 12px 10px !important;
        background: #f7f3f8;
        min-height: 0;
        overflow: hidden;
    }

    .lead-search--desk .search-sections-wrap {
        flex: 1 1 auto;
        min-height: 0;
        max-height: none;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        gap: 10px;
        padding: 2px 4px 8px 0;
        scrollbar-width: thin;
        scrollbar-color: #ddd6e4 transparent;
    }

    .lead-search--desk .search-sections-wrap::-webkit-scrollbar {
        width: 8px;
    }

    .lead-search--desk .search-sections-wrap::-webkit-scrollbar-thumb {
        background: #ddd6e4;
        border-radius: 999px;
    }

    .lead-search--desk .search-section-card {
        flex: 0 0 auto;
        width: 100%;
        height: auto;
        min-height: min-content;
        background: #fff;
        border: 1px solid #efe4f3;
        border-radius: 10px;
        padding: 0 0 10px;
        overflow: visible;
        box-shadow: 0 1px 0 rgba(var(--color-primary-rgb), 0.04);
    }

    .lead-search--desk .search-section-title,
    .lead-search--desk .search-section-card:nth-child(even) .search-section-title {
        display: flex;
        align-items: center;
        width: auto;
        margin: 0 0 10px;
        padding: 10px 12px;
        border-bottom: 1px solid var(--color-primary-border);
        background: linear-gradient(90deg, var(--color-primary-soft) 0%, #ffffff 72%);
        -webkit-background-clip: border-box;
        background-clip: border-box;
        color: var(--color-primary, #733E87) !important;
        -webkit-text-fill-color: var(--color-primary, #733E87) !important;
    }

    .lead-search--desk .search-section-card .row {
        --bs-gutter-x: 10px;
        --bs-gutter-y: 0px;
        margin: 0;
        padding: 0 8px;
    }

    .lead-search--desk .search-section-card .col-md-6 {
        margin-top: 8px !important;
    }

    .lead-search--desk .form-label-custom {
        margin-bottom: 3px;
        font-size: 11px;
        font-weight: 600;
        color: #5c5366;
    }

    .lead-search--desk .custom-input,
    .lead-search--desk .custom-date-trigger {
        height: 32px !important;
        border-radius: 8px !important;
        border: 1px solid #eadff0 !important;
        background: #fff !important;
        color: #2a2230 !important;
        font-size: 12px !important;
        box-shadow: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .lead-search--desk .custom-input::placeholder {
        color: #a89fb2 !important;
        font-size: 12px !important;
    }

    .lead-search--desk .custom-input:hover,
    .lead-search--desk .custom-date-trigger:hover {
        border-color: #d4d4d8 !important;
    }

    .lead-search--desk .custom-input:focus,
    .lead-search--desk .custom-date-trigger:focus,
    .lead-search--desk .custom-date-trigger:focus-visible {
        outline: none;
        border-color: var(--color-primary) !important;
        box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.16) !important;
    }

    .lead-search--desk :deep(.lead-search-phone__control) {
        height: 32px !important;
        min-height: 32px !important;
        max-height: 32px !important;
        border-radius: 8px !important;
        border: 1px solid #eadff0 !important;
        background: #fff !important;
    }

    .lead-search--desk :deep(.lead-search-phone__code),
    .lead-search--desk :deep(.lead-search-phone__input) {
        font-size: 12px !important;
    }

    .lead-search--desk :deep(.crm-phone-input) {
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }

    .lead-search--desk :deep(.crm-phone-input .vue-tel-input) {
        display: flex;
        align-items: center;
        width: 100%;
        height: 32px !important;
        min-height: 32px !important;
        max-height: 32px !important;
        border-radius: 8px !important;
        border: 1px solid #eadff0 !important;
        box-sizing: border-box;
        background: #fff;
    }

    .lead-search--desk :deep(.crm-phone-input .vue-tel-input:focus-within) {
        border-color: var(--color-primary) !important;
        box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.16) !important;
    }

    .lead-search--desk :deep(.crm-phone-input .vti__dropdown) {
        height: 30px;
        min-height: 30px;
        max-height: 30px;
        padding: 0 6px;
        display: flex;
        align-items: center;
    }

    .lead-search--desk :deep(.crm-phone-input .vti__input) {
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
        font-size: 12px !important;
        line-height: 30px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        box-sizing: border-box;
    }

    .lead-search--desk :deep(.crm-phone-input .vti__input::placeholder) {
        font-size: 12px !important;
        color: #a89fb2;
    }

    .lead-search--desk .custom-date-trigger iconify-icon {
        color: var(--color-primary);
        font-size: 13px;
    }

    .lead-search--desk :deep(.custom-v-select .vs__dropdown-toggle) {
        min-height: 36px;
        height: auto;
        border-radius: 10px;
        border: 1px solid #ddcce6;
        background: #fff;
        padding: 2px 8px;
        box-shadow: 0 1px 2px rgba(var(--color-primary-rgb), 0.05);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .lead-search--desk :deep(.custom-v-select:not(.office-multi-select):not(.lead-rp-multi) .vs__dropdown-toggle) {
        height: 36px;
        padding: 0 8px;
    }

    .lead-search--desk :deep(.lead-rp-multi.custom-v-select .vs__dropdown-toggle),
    .lead-search--desk :deep(.office-multi-select.custom-v-select .vs__dropdown-toggle) {
        height: auto !important;
        min-height: 36px !important;
    }

    .lead-search--desk :deep(.custom-v-select .vs__dropdown-toggle:hover) {
        border-color: #c9a9d8;
    }

    .lead-search--desk :deep(.custom-v-select.vs--open .vs__dropdown-toggle) {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.16);
    }

    .lead-search--desk :deep(.custom-v-select .vs__selected),
    .lead-search--desk :deep(.custom-v-select .vs__search) {
        color: #2a2230;
        font-size: 12px;
        font-weight: 600;
    }

    .lead-search--desk :deep(.custom-v-select .vs__search) {
        font-weight: 500;
    }

    .lead-search--desk :deep(.custom-v-select.vs--single .vs__selected) {
        display: block;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: #2a2230;
        font-weight: 600;
    }

    .lead-search--desk :deep(.custom-v-select .vs__placeholder),
    .lead-search--desk :deep(.custom-v-select .vs__search::placeholder) {
        color: #a89fb2;
        font-size: 12px;
        font-weight: 500;
    }

    .lead-search--desk :deep(.custom-v-select .vs__open-indicator-icon) {
        color: var(--color-primary);
        font-size: 14px;
    }

    .lead-search--desk :deep(.custom-v-select .vs__clear) {
        fill: #8d8496;
        margin-right: 2px;
    }

    .lead-search--desk :deep(.office-multi-select .vs__selected) {
        background: #f6eef9;
        border: 1px solid #e4d3ee;
        color: var(--color-primary);
        border-radius: 999px;
        font-weight: 600;
        font-size: 11px;
        max-width: 100%;
    }

    .lead-search--desk :deep(.lead-rp-chip) {
        height: 24px;
        padding: 0 8px 0 2px;
        background: #f6eef9;
        border: 1px solid #e4d3ee;
        border-radius: 999px;
    }

    .lead-search--desk :deep(.lead-rp-chip img) {
        width: 18px;
        height: 18px;
    }

    .lead-search--desk :deep(.lead-rp-chip span) {
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 600;
        max-width: 160px;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .lead-search--desk .search-modal-footer {
        flex-shrink: 0;
        margin-top: 8px !important;
        padding: 8px 2px 0 !important;
        border-top: 1px solid #efe4f3;
        background: #f7f3f8;
    }

    .lead-search--desk .btn-reset,
    .lead-search--desk .btn-search {
        min-height: 30px;
        min-width: 84px;
        padding: 0 14px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .lead-search--desk .btn-reset {
        background: #f3f4f6;
        border: none;
        color: #1c1b22;
    }

    .lead-search--desk .btn-reset:hover:not(:disabled) {
        background: #e9eaee;
    }

    .lead-search--desk .btn-search {
        background: var(--gradient-primary) !important;
        border: none;
        color: var(--color-primary);
        box-shadow: none;
    }

    .lead-search--desk .btn-search:hover:not(:disabled) {
        background: #642f78;
    }

    .lead-search-date--desk .lr-date-preset.active,
    .lead-search-date--desk .lr-day.selected {
        background: var(--gradient-primary) !important;
        border-color: var(--color-primary);
        color: var(--color-primary);
    }

    .lead-search-date--desk .lr-day.inrange:not(.selected) {
        background: #f6f0f8;
        border-color: #e4d3ee;
        color: var(--color-primary);
    }
}

@media (min-width: 992px) {
    .lead-search--desk .sidebar-pills {
        min-width: 196px;
        max-width: 230px;
    }
}

@media (min-width: 769px) and (max-width: 1199px) {
    .lead-search--desk.lead-search-dropdown-panel {
        max-height: min(500px, calc(100dvh - 100px));
    }
}

@media (min-width: 769px) and (max-width: 991px) {
    .lead-search--desk .sidebar-pills {
        border-right: none !important;
        border-bottom: 1px solid #f0f1f4 !important;
        width: 100%;
        min-width: 0;
    }

    .lead-search--desk .lead-search-desk-head {
        padding: 8px 12px;
    }

    .lead-search--desk .form-content-wrapper {
        padding: 8px 10px !important;
    }
}
</style>
<style>
    /* Global: teleported date picker must sit above search dropdown (z-index 15000+) */
    .lead-search-date-backdrop.lr-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(2, 6, 23, 0.45);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 100002 !important;
        padding: 12px;
    }

    .lead-search-date-backdrop .lr-date-modal {
        position: relative;
        z-index: 1;
    }

    /* Mobile search sheet only. Desktop keeps the side-by-side preset list and calendar. */
    @media (max-width: 768px) {
        .lead-search-date-backdrop:not(.lead-search-date--desk) {
            align-items: flex-end;
            padding: 0;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-date-modal {
            width: 100%;
            max-width: 100%;
            max-height: min(92dvh, 100%);
            border-radius: 18px 18px 0 0;
            display: flex;
            flex-direction: column;
            overflow: auto;
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-date-left {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            border-right: none;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 14px 12px;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-date-preset:last-child {
            grid-column: 1 / -1;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-date-preset {
            min-height: 40px;
            font-size: 13px;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-date-right {
            min-width: 0;
            padding: 12px 14px 16px;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-calendar-head {
            font-size: 16px;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-weekdays,
        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-calendar-grid {
            width: 100%;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-weekdays span,
        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-day {
            min-width: 0;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-day {
            min-height: 40px;
            font-size: 13px;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-date-actions.large {
            position: sticky;
            bottom: 0;
            margin-top: 14px;
            padding-top: 10px;
            background: #fff;
        }

        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-date-actions.large .btn-cancel,
        .lead-search-date-backdrop:not(.lead-search-date--desk) .lr-date-actions.large .btn-apply {
            flex: 1;
            min-height: 42px;
        }
    }

    .modal-dialog {
        z-index: 1060 !important;
    }

    /* Field Settings modal: search modal is teleported with z-index 15000+, so the default
     * Bootstrap modal/backdrop (~1055) ends up behind. Boost both above the search modal. */
    #filter-field-settings-modal {
        z-index: 100005 !important;
    }
    #filter-field-settings-modal .modal-dialog {
        z-index: 100006 !important;
    }
    /* The backdrop Bootstrap injects right before the modal element. */
    .modal-backdrop:has(+ #filter-field-settings-modal),
    body > .modal-backdrop.show {
        z-index: 100004 !important;
    }
    .vs__dropdown-menu {
        z-index: 9999 !important;
        max-height:150px;
    }
    .vs__dropdown-option--highlight {
        background: var(--gradient-primary) !important;
        color: #ffffff !important;
    }
    .vs__dropdown-option--selected {
        background: var(--gradient-primary) !important;
        color: #ffffff !important;
    }
    .vs__dropdown-option{
        font-size: 14px !important;
    }
    /* Bare/unscoped on purpose, matching the rule above: these dropdowns use
     * append-to-body, and vue-select relocates the menu with a raw
     * document.body.appendChild() (not a Vue Teleport) — see vue-select's own
     * `appendToBody` directive. Any selector requiring a scoped ancestor class
     * (.custom-v-select, .lead-search-rp-select) silently stops matching once the
     * menu is moved, so these have to stay ancestor-free like the rule above. */
    .vs__dropdown-option--highlight .location-option-name,
    .vs__dropdown-option--selected .location-option-name,
    .vs__dropdown-option--highlight .location-option-subtitle,
    .vs__dropdown-option--selected .location-option-subtitle,
    .vs__dropdown-option--highlight .location-option-icon,
    .vs__dropdown-option--selected .location-option-icon,
    .vs__dropdown-option--highlight .user-item-name,
    .vs__dropdown-option--selected .user-item-name,
    .vs__dropdown-option--highlight .meta-value,
    .vs__dropdown-option--selected .meta-value {
        color: #fff !important;
    }
    .vs__dropdown-option--highlight .user-item-meta-line,
    .vs__dropdown-option--selected .user-item-meta-line {
        color: #f1f5f9 !important;
    }
    .vs__dropdown-option--highlight .meta-divider,
    .vs__dropdown-option--selected .meta-divider {
        color: rgba(255, 255, 255, 0.6) !important;
    }
    .vs__dropdown-option--highlight .user-position-badge,
    .vs__dropdown-option--selected .user-position-badge {
        background: rgba(255, 255, 255, 0.15) !important;
        border-color: rgba(255, 255, 255, 0.4) !important;
        color: #fff !important;
    }

    html.lead-search-desk-lock,
    html.lead-search-desk-lock body,
    html.lead-search-desk-lock #app main.dashboard-main,
    html.lead-search-desk-lock #app main.dashboard-main > .dashboard-main-router,
    html.lead-search-desk-lock .dashboard-main-body,
    html.lead-search-desk-lock .dashboard-main-body-inner {
        overflow: hidden !important;
    }

    html.lead-search-desk-lock .vs__dropdown-menu {
        z-index: 100010 !important;
        max-height: min(280px, 46vh) !important;
        margin-top: 6px;
        padding: 6px !important;
        border: 1px solid #eadcf1 !important;
        border-radius: 12px !important;
        background: #fff !important;
        box-shadow: 0 16px 40px rgba(58, 34, 68, 0.16) !important;
        overflow-x: hidden;
        overflow-y: auto;
    }

    html.lead-search-desk-lock .vs__dropdown-option {
        margin: 2px 0;
        padding: 8px 10px !important;
        border-radius: 8px;
        font-size: 12px !important;
        line-height: 1.35;
        color: #2a2230 !important;
        white-space: normal !important;
    }

    html.lead-search-desk-lock .vs__dropdown-menu li.vs__dropdown-option.vs__dropdown-option--highlight,
    html.lead-search-desk-lock .vs__dropdown-menu li.vs__dropdown-option.vs__dropdown-option--selected,
    html.lead-search-desk-lock .vs__dropdown-option--highlight,
    html.lead-search-desk-lock .vs__dropdown-option--selected {
        background: #f6eef9 !important;
        color: #2a2230 !important;
        -webkit-text-fill-color: #2a2230;
    }

    html.lead-search-desk-lock .vs__dropdown-option--selected {
        box-shadow: inset 3px 0 0 var(--color-primary);
    }

    html.lead-search-desk-lock .vs__dropdown-option--highlight .user-item-name,
    html.lead-search-desk-lock .vs__dropdown-option--selected .user-item-name,
    html.lead-search-desk-lock .vs__dropdown-option--highlight .location-option-name,
    html.lead-search-desk-lock .vs__dropdown-option--selected .location-option-name,
    html.lead-search-desk-lock .vs__dropdown-option--highlight .source-opt,
    html.lead-search-desk-lock .vs__dropdown-option--selected .source-opt,
    html.lead-search-desk-lock .vs__dropdown-option--highlight .meta-value,
    html.lead-search-desk-lock .vs__dropdown-option--selected .meta-value {
        color: #2a2230 !important;
    }

    html.lead-search-desk-lock .vs__dropdown-option--highlight .user-item-meta-line,
    html.lead-search-desk-lock .vs__dropdown-option--selected .user-item-meta-line,
    html.lead-search-desk-lock .vs__dropdown-option--highlight .location-option-subtitle,
    html.lead-search-desk-lock .vs__dropdown-option--selected .location-option-subtitle,
    html.lead-search-desk-lock .vs__dropdown-option--highlight .location-option-icon,
    html.lead-search-desk-lock .vs__dropdown-option--selected .location-option-icon {
        color: #6d6478 !important;
    }

    html.lead-search-desk-lock .vs__dropdown-option--highlight .user-position-badge,
    html.lead-search-desk-lock .vs__dropdown-option--selected .user-position-badge {
        background: #fff !important;
        border-color: #e4d3ee !important;
        color: var(--color-primary) !important;
        -webkit-text-fill-color: var(--color-primary) !important;
    }

    html.lead-search-desk-lock .vs__dropdown-option--highlight .meta-divider,
    html.lead-search-desk-lock .vs__dropdown-option--selected .meta-divider,
    html.lead-search-desk-lock .vs__dropdown-option--highlight .source-opt--child::before,
    html.lead-search-desk-lock .vs__dropdown-option--selected .source-opt--child::before {
        color: #b7a8c2 !important;
        border-top-color: #d7c6e2 !important;
    }

    html.lead-search-sheet-lock,
    html.lead-search-sheet-lock body {
        overflow: hidden !important;
        overscroll-behavior: none;
    }

    html.lead-search-sheet-lock #app main.dashboard-main,
    html.lead-search-sheet-lock #app main.dashboard-main > .dashboard-main-router,
    html.lead-search-sheet-lock .dashboard-main-body,
    html.lead-search-sheet-lock .dashboard-main-body-inner {
        overflow: hidden !important;
    }

    html.lead-search-sheet-lock .chat-floating-btn,
    html.lead-search-sheet-lock .mobile-tab-bar {
        visibility: hidden;
        pointer-events: none;
    }

    html.lead-search-sheet-lock .vs__dropdown-menu {
        z-index: 100010 !important;
        max-height: min(240px, 40dvh);
    }

    .lead-search-dropdown-panel--sheet .search-sections-wrap,
    .lead-search-dropdown-panel--sheet .search-section-card,
    .lead-search-dropdown-panel--sheet .search-section-card .row,
    .lead-search-dropdown-panel--sheet .search-section-card [class*="col-"] {
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
    }

    .lead-search-dropdown-panel--sheet .search-sections-wrap {
        overflow-y: auto !important;
    }

    .lead-search-dropdown-panel--sheet .search-section-card .v-select,
    .lead-search-dropdown-panel--sheet .search-section-card .crm-phone-input,
    .lead-search-dropdown-panel--sheet .search-section-card .budget-field-wrap,
    .lead-search-dropdown-panel--sheet .search-section-card .custom-date-trigger,
    .lead-search-dropdown-panel--sheet .search-section-card input.form-control,
    .lead-search-dropdown-panel--sheet .search-section-card input.custom-input {
        position: relative !important;
        display: block !important;
        width: 100% !important;
        min-height: 48px !important;
        height: 48px !important;
        max-height: none !important;
        margin: 0 0 8px !important;
        overflow: visible !important;
        opacity: 1 !important;
        visibility: visible !important;
        z-index: 1 !important;
    }

    .lead-search-dropdown-panel--sheet .search-section-card .lead-search-phone__control {
        min-height: 48px !important;
        height: 48px !important;
        border-radius: 14px !important;
        border: 1px solid #ece7f2 !important;
        background: #f7f4fa !important;
    }

    .lead-search-dropdown-panel--sheet .search-section-card .lead-search-phone__code {
        background: transparent;
        font-size: 15px !important;
    }

    .lead-search-dropdown-panel--sheet .search-section-card .lead-search-phone__input {
        font-size: 16px !important;
        background: transparent;
    }

    .lead-search-dropdown-panel--sheet .search-section-card .crm-phone-input.crm-phone-input--dropdown-open,
    .lead-search-dropdown-panel--sheet .search-section-card .col-md-6:has(.crm-phone-input--dropdown-open) {
        z-index: 40 !important;
        overflow: visible !important;
    }

    .lead-search-dropdown-panel--sheet .search-section-card .crm-phone-input--dropdown-open .vti__dropdown.show {
        overflow: visible !important;
        max-height: none !important;
        background: transparent !important;
    }

    .lead-search-dropdown-panel--sheet .search-section-card .crm-phone-input--dropdown-open .vti__dropdown-list {
        z-index: 40 !important;
        background: #ffffff !important;
        box-shadow: 0 12px 32px rgba(28, 23, 48, 0.16);
    }

    .lead-search-dropdown-panel--sheet .search-section-card .v-select .vs__dropdown-toggle,
    .lead-search-dropdown-panel--sheet .search-section-card input.form-control,
    .lead-search-dropdown-panel--sheet .search-section-card input.custom-input,
    .lead-search-dropdown-panel--sheet .search-section-card .custom-date-trigger,
    .lead-search-dropdown-panel--sheet .search-section-card .vue-tel-input {
        display: flex !important;
        align-items: center !important;
        width: 100% !important;
        min-height: 48px !important;
        height: 48px !important;
        max-height: none !important;
        box-sizing: border-box !important;
        border: 1px solid #ddd4e8 !important;
        border-radius: 14px !important;
        background: #ffffff !important;
        color: #1c1730 !important;
        -webkit-text-fill-color: #1c1730 !important;
        font-size: 16px !important;
        padding: 0 12px !important;
        opacity: 1 !important;
        visibility: visible !important;
        pointer-events: auto !important;
    }

    .lead-search-dropdown-panel--sheet .search-section-card input.form-control::placeholder,
    .lead-search-dropdown-panel--sheet .search-section-card input.custom-input::placeholder,
    .lead-search-dropdown-panel--sheet .search-section-card .vs__search::placeholder,
    .lead-search-dropdown-panel--sheet .search-section-card .vs__placeholder {
        color: #8b8498 !important;
        -webkit-text-fill-color: #8b8498 !important;
        opacity: 1 !important;
    }

    .lead-search-dropdown-panel--sheet .search-section-card .sheet-date-col .custom-date-trigger {
        font-size: 13px !important;
        padding: 0 10px !important;
    }
</style>
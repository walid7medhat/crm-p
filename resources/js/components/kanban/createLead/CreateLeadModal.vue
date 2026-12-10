    <template>
            <b-modal 
            id="create-lead-modal" 
            v-model="show"
            hide-header
            hide-footer
            size="xl"
            centered
            body-class="p-0"
            dialog-class="create-lead-dialog kanban-mobile-fullscreen-modal"
            @hide="onCreateHide"
        >
            <div class="create-lead-modal-content p-3">
                <div class="create-lead-modal-top">
                    <ModalHeader title="Create New Lead" @close="requestClose" />

                    <StageSelector
                        class="px-1"
                        v-model="form.stage_id"
                        :require-validation="false"
                        disable-lead-pool
                        @stage-change-request="handleStageChangeRequest"
                    />
                    <div v-if="validationErrors.stage_id" class="invalid-feedback d-block px-1 mb-0">
                        {{ validationErrors.stage_id[0] }}
                    </div>
                </div>

                <div class="create-lead-body">
                <!-- Form Content -->
                <div class="form-scroll-area">
                    <div class="step-content">
                        <div class="row g-2 p-0 position-relative">
                            <!-- Lead Name -->
                            <div class="col-12">
                                <label class="form-label-custom">Lead Name</label>
                                <b-form-input 
                                    v-model="form.lead_name" 
                                    placeholder="Enter Lead Name" 
                                    class="custom-input"
                                    :class="{ 'is-invalid': validationErrors.lead_name }"
                                />
                                <div v-if="validationErrors.lead_name" class="invalid-feedback d-block">
                                    {{ validationErrors.lead_name[0] }}
                                </div>
                            </div>

                            <!-- Deal Name: creating into Converted makes a deal right after -->
                            <div v-if="isFieldRequired('deal_name')" class="col-12">
                                <label class="form-label-custom">Deal Name <span class="text-danger">*</span></label>
                                <b-form-input
                                    v-model="form.deal_name"
                                    placeholder="Enter Deal Name"
                                    class="custom-input"
                                    maxlength="255"
                                    :class="{ 'is-invalid': validationErrors.deal_name }"
                                />
                                <div v-if="validationErrors.deal_name" class="invalid-feedback d-block">
                                    {{ validationErrors.deal_name[0] }}
                                </div>
                            </div>

                          
    
                            <!-- Contact Details Section -->
                                <div class="contact-details-card">
                                    <span class="section-title"><span>Lead Information</span></span>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                                      <!-- Salutation, First Name, Last Name, Position -->
                                        <div class="col">
                                            <label class="form-label-custom">Salutation <span v-if="isFieldRequired('salutation')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true" 
                                                v-model="form.salutation" 
                                                :options="salutationOptions" 
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Not Selected"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.salutation }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.salutation" class="invalid-feedback d-block">
                                                {{ validationErrors.salutation[0] }}
                                            </div>
                                        </div>
                                        <div class="col">
                                            <label class="form-label-custom">First Name</label>
                                            <b-form-input 
                                                v-model="form.first_name"
                                                :placeholder="nameAndPhoneOptional ? 'Enter Your First Name' : 'Enter Your First Name *'"
                                                class="custom-input"
                                                :class="{ 'is-invalid': validationErrors.first_name }"
                                            />
                                            <div v-if="validationErrors.first_name" class="invalid-feedback d-block">
                                                {{ validationErrors.first_name[0] }}
                                            </div>
                                        </div>
                                        <div class="col">
                                            <label class="form-label-custom">Last Name</label>
                                            <b-form-input 
                                                v-model="form.last_name" 
                                                placeholder="Enter Your Last Name *" 
                                                class="custom-input"
                                                :class="{ 'is-invalid': validationErrors.last_name }"
                                            />
                                            <div v-if="validationErrors.last_name" class="invalid-feedback d-block">
                                                {{ validationErrors.last_name[0] }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        
                                        <div class="col">
                                            <label class="form-label-custom">Primary Phone</label>
                                            <CrmPhoneInput 
                                                :model-value="form.work_phone"
                                                @update:model-value="(val) => { form.work_phone = val; console.log('Phone:', val); }"
                                                placeholder="Enter Phone Number" 
                                                :invalid="!!validationErrors.work_phone"
                                                :show-errors="showPhoneFieldErrors"
                                                auto-detect-country
                                            />
                                            <div v-if="validationErrors.work_phone" class="invalid-feedback d-block">
                                                {{ validationErrors.work_phone[0] }}
                                            </div>
                                           <div v-if="phoneDuplicateNote('work_phone')" class="phone-dup-note" role="status">
                                            <iconify-icon icon="lucide:copy" class="phone-dup-note__icon" />
                                            <div class="phone-dup-note__body">
                                                <span>{{ phoneDuplicateNote('work_phone') }}</span>
                                                <ul class="phone-dup-note__list">
                                                    <li v-for="lead in phoneDuplicateLeads('work_phone')" :key="lead.id">
                                                        <strong>{{ lead.responsible_person || 'Unassigned' }}</strong>
                                                        <template v-if="lead.lead_name"> · {{ lead.lead_name }}</template>
                                                        <template v-if="lead.stage"> · {{ lead.stage }}</template>
                                                    </li>
                                                </ul>
                                                <span v-if="phoneDuplicateMore('work_phone')" class="phone-dup-note__more">
                                                    +{{ phoneDuplicateMore('work_phone') }} more
                                                </span>
                                            </div>
                                        </div>
                                        </div>
                                        <div class="col">
                                            <label class="form-label-custom">Primary Email</label>
                                            <b-form-input 
                                                v-model="form.email" 
                                                placeholder="Enter Your Email" 
                                                class="custom-input"
                                                :class="{ 'is-invalid': validationErrors.email }"
                                            />
                                            <div v-if="validationErrors.email" class="invalid-feedback d-block">
                                                {{ validationErrors.email[0] }}
                                            </div>
                                        </div>
                                         <div class="col">
                                            <label class="form-label-custom">Secondary Phone</label>
                                            <CrmPhoneInput 
                                             :model-value="form.work_phone_2"
                                                @update:model-value="(val) => { form.work_phone_2 = val; console.log('Phone2:', val); }"
                                                placeholder="Enter Phone Number" 
                                                :invalid="!!validationErrors.work_phone_2"
                                                :show-errors="showPhoneFieldErrors"
                                                auto-detect-country
                                            />
                                            <div v-if="validationErrors.work_phone_2" class="invalid-feedback d-block">
                                                {{ validationErrors.work_phone_2[0] }}
                                            </div>
                                            <div v-if="phoneDuplicateNote('work_phone_2')" class="phone-dup-note" role="status">
                                                <iconify-icon icon="lucide:copy" class="phone-dup-note__icon" />
                                                <span>{{ phoneDuplicateNote('work_phone_2') }}</span>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <label class="form-label-custom">Secondary Email</label>
                                            <b-form-input 
                                                v-model="form.secondary_email" 
                                                placeholder="Enter Your Secondary Email" 
                                                class="custom-input"
                                                :class="{ 'is-invalid': validationErrors.secondary_email }"
                                            />
                                            <div v-if="validationErrors.secondary_email" class="invalid-feedback d-block">
                                                {{ validationErrors.secondary_email[0] }}
                                            </div>
                                        </div>
                                        <div class="col">
                                            <label class="form-label-custom">WhatsApp Username</label>
                                            <b-form-input
                                                v-model="form.whatsapp_username"
                                                placeholder="Enter WhatsApp Username"
                                                class="custom-input"
                                                :class="{ 'is-invalid': validationErrors.whatsapp_username }"
                                            />
                                            <div v-if="validationErrors.whatsapp_username" class="invalid-feedback d-block">
                                                {{ validationErrors.whatsapp_username[0] }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
    
                            <!-- Link (saved on the lead itself — shown as a link chip, not as a comment) -->
                            <div class="col-12">
                                <label class="form-label-custom">Link</label>
                                <b-form-input
                                    v-model="form.website"
                                    type="url"
                                    inputmode="url"
                                    placeholder="e.g. https://www.bayut.com/property/details-..."
                                    class="custom-input"
                                    :class="{ 'is-invalid': validationErrors.website }"
                                    @blur="form.website = normalizeLink(form.website)"
                                />
                                <div v-if="validationErrors.website" class="invalid-feedback d-block">
                                    {{ validationErrors.website[0] }}
                                </div>
                            </div>

                            <!-- Comments -->
                            <div class="col-12">
                                <label class="form-label-custom">Notes</label>
                                <b-form-textarea 
                                    v-model="form.comment" 
                                    placeholder="Text Here" 
                                    rows="2" 
                                    class="custom-textarea"
                                    :class="{ 'is-invalid': validationErrors.comment }"
                                ></b-form-textarea>
                                <div v-if="validationErrors.comment" class="invalid-feedback d-block">
                                    {{ validationErrors.comment[0] }}
                                </div>
                            </div>
    
                            <!-- Additional Fields Builder -->
                            <div class="col-12" v-if="currentStageOrder !== 0">
                                <div class="additional-fields-card">
                                    <span class="section-title"><span>Client Requirement</span></span>
    
                                    <div class="row gy-2 gx-2 mt-0 client-requirements-grid">
                                      
    
                                        <!-- Bedrooms (Stage 4) -->
                                        <div v-if="shouldShowField('bedrooms') && !isPlotsOrLand" class="col-md-4" style="order: 5;">
                                            <label class="form-label-custom">How Many Bedrooms <span v-if="isFieldRequired('bedrooms')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true"
                                                v-model="form.bedrooms"
                                                :options="bedroomOptions"
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Select Bedrooms"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.bedrooms }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.bedrooms" class="invalid-feedback d-block">
                                                {{ validationErrors.bedrooms[0] }}
                                            </div>
                                        </div>
    
                                        <!-- Budget (single trigger with From/To dropdown) -->
                                        <div v-if="shouldShowField('budget')" class="col-md-4" style="order: 6;">
                                            <label class="form-label-custom">Budget (AED) <span v-if="isFieldRequired('budget_from') || isFieldRequired('budget_to')" class="text-danger">*</span></label>
                                            <div
                                                ref="budgetTriggerRef"
                                                class="budget-field-wrap"
                                                :class="{ 'is-invalid-group': !!(validationErrors.budget_from || validationErrors.budget_to || validationErrors.budget) }"
                                            >
                                                <button
                                                    type="button"
                                                    class="custom-date-trigger"
                                                    @click.stop="toggleBudgetDropdown"
                                                >
                                                    <span>{{ budgetDisplay }}</span>
                                                    <iconify-icon icon="lucide:chevron-down" />
                                                </button>
                                                <div
                                                    v-if="showBudgetDropdown"
                                                    ref="budgetDropdownPanelRef"
                                                    class="budget-dropdown budget-dropdown--inline"
                                                    @mousedown.stop
                                                    @click.stop
                                                >
                                                    <div class="budget-from-to-row">
                                                        <div class="budget-col">
                                                            <label class="budget-input-label">From</label>
                                                            <input
                                                                :value="budgetFromDisplay"
                                                                type="text"
                                                                inputmode="numeric"
                                                                autocomplete="off"
                                                                placeholder="0"
                                                                class="form-control custom-input budget-dropdown-input"
                                                                @mousedown.stop
                                                                @click.stop
                                                                @input="onBudgetFromInput($event.target.value)"
                                                            />
                                                        </div>
                                                        <div class="budget-col">
                                                            <label class="budget-input-label">To</label>
                                                            <input
                                                                :value="budgetToDisplay"
                                                                type="text"
                                                                inputmode="numeric"
                                                                autocomplete="off"
                                                                placeholder="0"
                                                                class="form-control custom-input budget-dropdown-input"
                                                                @mousedown.stop
                                                                @click.stop
                                                                @input="onBudgetToInput($event.target.value)"
                                                            />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div v-if="validationErrors.budget_from || validationErrors.budget_to" class="invalid-feedback d-block">
                                                {{ (validationErrors.budget_from || validationErrors.budget_to)[0] }}
                                            </div>
                                        </div>

                                        <!-- Purpose (Stage 4) -->
                                        <div v-if="shouldShowField('purpose_buying') && !isRentOnly" class="col-md-4" style="order: 8;">
                                            <label class="form-label-custom">Purpose Of Purchase <span v-if="isFieldRequired('purpose_buying')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true"
                                                v-model="form.purpose_buying"
                                                :options="purposeOptions"
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Select Purpose"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.purpose_buying }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.purpose_buying" class="invalid-feedback d-block">
                                                {{ validationErrors.purpose_buying[0] }}
                                            </div>
                                        </div>
    
                                        <!-- Source (Stage 4) -->
                                            <div class="col-md-4" style="order: 20;">
                                                <label class="form-label-custom">Source <span class="text-danger">*</span></label>
                                                <v-select :append-to-body="true" 
                                                    v-model="form.lead_source" 
                                                    :options="dynamicSourceOptions" 
                                                    :reduce="option => option.value"
                                                    label="text"
                                                    placeholder="Select Source"
                                                    class="custom-v-select"
                                                    :class="{ 'is-invalid-select': validationErrors.lead_source }"
                                                >
                                                    <template #open-indicator="{ attributes }">
                                                        <span v-bind="attributes">
                                                            <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                        </span>
                                                    </template>
                                                </v-select>
                                                <div v-if="validationErrors.lead_source" class="invalid-feedback d-block">
                                                    {{ validationErrors.lead_source[0] }}
                                                </div>
                                            </div>
                                            
                                          
                                             <!-- Referral (sales only) -->
                                            <div v-if="isReferralSelected" class="col-md-12" style="order: 21;">
                                                <div class="referral-panel">
                                                    <div class="referral-panel__head">
                                                        <span class="referral-panel__icon" aria-hidden="true">
                                                            <iconify-icon icon="lucide:users"></iconify-icon>
                                                        </span>
                                                        <div>
                                                            <div class="referral-panel__title">Referral Information</div>
                                                            <div class="referral-panel__hint">Who referred this lead?</div>
                                                        </div>
                                                    </div>

                                                    <div
                                                        class="referral-types"
                                                        role="radiogroup"
                                                        aria-label="Referral type"
                                                        :class="{ 'is-invalid': validationErrors.referral_type }"
                                                    >
                                                        <button
                                                            v-for="option in referralTypeOptions"
                                                            :key="option.value"
                                                            type="button"
                                                            class="referral-type"
                                                            :class="{ 'is-active': form.referral_type === option.value }"
                                                            :aria-pressed="form.referral_type === option.value"
                                                            @click="form.referral_type = option.value"
                                                        >
                                                            <iconify-icon :icon="option.icon"></iconify-icon>
                                                            <span>{{ option.text }}</span>
                                                        </button>
                                                    </div>
                                                    <div v-if="validationErrors.referral_type" class="invalid-feedback d-block">
                                                        {{ validationErrors.referral_type[0] }}
                                                    </div>

                                                    <div v-if="form.referral_type === 'existing'" class="referral-fields">
                                                        <label class="form-label-custom">Client phone <span class="text-danger">*</span></label>

                                                        <div v-if="selectedExistingClient" class="referral-picked">
                                                            <span class="referral-picked__avatar">{{ clientInitials(selectedExistingClient) }}</span>
                                                            <div class="referral-picked__meta">
                                                                <strong>{{ clientName(selectedExistingClient) }}</strong>
                                                                <span>{{ clientPhone(selectedExistingClient) }}</span>
                                                            </div>
                                                            <button type="button" class="referral-picked__clear" @click="clearSelectedClient">
                                                                Change
                                                            </button>
                                                        </div>

                                                        <div v-else class="referral-search" :class="{ 'is-invalid': validationErrors.source_client_id }">
                                                            <div class="referral-search__box">
                                                                <iconify-icon icon="lucide:search" class="referral-search__icon"></iconify-icon>
                                                                <input
                                                                    v-model="clientPhoneQuery"
                                                                    type="tel"
                                                                    inputmode="tel"
                                                                    class="referral-search__input"
                                                                    placeholder="Search by phone, 05… or +971…"
                                                                    autocomplete="off"
                                                                />
                                                                <span v-if="isLoadingClients" class="referral-search__loading">Loading</span>
                                                            </div>

                                                            <div v-if="phoneMatches.length" class="referral-results">
                                                                <button
                                                                    v-for="client in phoneMatches"
                                                                    :key="client.id"
                                                                    type="button"
                                                                    class="referral-result"
                                                                    @click="pickExistingClient(client)"
                                                                >
                                                                    <span class="referral-result__name">{{ clientName(client) }}</span>
                                                                    <span class="referral-result__phone">{{ matchedClientPhone(client) }}</span>
                                                                </button>
                                                            </div>
                                                            <p v-else-if="showNoPhoneMatches" class="referral-search__status">No client found for this number.</p>
                                                            <p v-else class="referral-search__status">Type at least 3 digits. Local 05… and +971 both match.</p>
                                                        </div>
                                                        <div v-if="validationErrors.source_client_id" class="invalid-feedback d-block">
                                                            {{ validationErrors.source_client_id[0] }}
                                                        </div>
                                                    </div>

                                                    <div v-else-if="form.referral_type === 'other'" class="referral-other-grid">
                                                        <div>
                                                            <label class="form-label-custom">Name <span class="text-danger">*</span></label>
                                                            <b-form-input
                                                                v-model="form.source_client_name"
                                                                placeholder="Referrer name"
                                                                class="custom-input"
                                                                :class="{ 'is-invalid': validationErrors.source_client_name }"
                                                            />
                                                            <div v-if="validationErrors.source_client_name" class="invalid-feedback d-block">
                                                                {{ validationErrors.source_client_name[0] }}
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="form-label-custom">Phone <span class="text-danger">*</span></label>
                                                            <CrmPhoneInput
                                                                v-model="form.source_client_phone"
                                                                placeholder="Phone number"
                                                                :invalid="!!validationErrors.source_client_phone"
                                                                :show-errors="showPhoneFieldErrors"
                                                                auto-detect-country
                                                            />
                                                            <div v-if="validationErrors.source_client_phone" class="invalid-feedback d-block">
                                                                {{ validationErrors.source_client_phone[0] }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <!-- Location / Area (Stage 4) -->
                                        <div v-if="shouldShowField('area_id')" class="col-md-4" style="order: 1;">
                                            <label class="form-label-custom">Location / Area <span v-if="isFieldRequired('area_id')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true"
                                                v-model="form.area_id"
                                                :options="areas"
                                                :reduce="area => area.id"
                                                :disabled="isLoadingAreas"
                                                label="name"
                                                placeholder="Select area"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.area_id }"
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
                                            <div v-if="validationErrors.area_id" class="invalid-feedback d-block">
                                                {{ validationErrors.area_id[0] }}
                                            </div>
                                        </div>

                                        <!-- Property Type (Stage 4) -->
                                        <div v-if="shouldShowField('property_type_id')" class="col-md-4" style="order: 2;">
                                            <label class="form-label-custom">Property Type <span v-if="isFieldRequired('property_type_id')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true"
                                                v-model="form.property_type_id"
                                                :options="propertyTypeOptions"
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Select Property Type"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.property_type_id }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.property_type_id" class="invalid-feedback d-block">
                                                {{ validationErrors.property_type_id[0] }}
                                            </div>
                                        </div>

                                        <!-- Lead Type (Sale/Rent) - جديد -->
                                        <div v-if="shouldShowField('lead_type')" class="col-md-4" style="order: 3;">
                                            <label class="form-label-custom">Lead Type <span v-if="isFieldRequired('lead_type')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true" 
                                                v-model="form.lead_type" 
                                                :options="leadTypeOptions" 
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Select Lead Type"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.lead_type }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.lead_type" class="invalid-feedback d-block">
                                                {{ validationErrors.lead_type[0] }}
                                            </div>
                                        </div>
                                        
                                        <!-- Property Status (Ready/Off Plan/Both) - جديد -->
                                        <div v-if="shouldShowField('property_status') && !isRentOnly" class="col-md-4" style="order: 4;">
                                            <label class="form-label-custom">Property Status <span v-if="isFieldRequired('property_status')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true" 
                                                v-model="form.property_status" 
                                                :options="propertyStatusOptions" 
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Select Property Status"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.property_status }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.property_status" class="invalid-feedback d-block">
                                                {{ validationErrors.property_status[0] }}
                                            </div>
                                        </div>
    
                                        <!-- Lead Status (Stages 4, 9, 10) -->
                                        <div v-if="shouldShowField('lead_status') || shouldShowField('lead_status_pool') || shouldShowField('unqualified_status')" class="col-md-4">
                                            <label class="form-label-custom">Quality Status <span v-if="isFieldRequired('status_lead')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true"
                                                v-model="form.status_lead"
                                                :options="getLeadStatusOptions()"
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Select Status"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.status_lead }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.status_lead" class="invalid-feedback d-block">
                                                {{ validationErrors.status_lead[0] }}
                                            </div>
                                        </div>
    
                                        <!-- Available Date (Stage 5) -->
                                        <div v-if="shouldShowField('available_date')" class="col-md-4">
                                            <label class="form-label-custom">Available Date <span v-if="isFieldRequired('available_date')" class="text-danger">*</span></label>
                                            <AdvancedDatePicker
                                             dob-layout
                                                v-model="form.available_date"
                                                date-only
                                                placeholder="Select date"
                                                class="custom-input"
                                            />
                                            <div v-if="validationErrors.available_date" class="invalid-feedback d-block">
                                                {{ validationErrors.available_date[0] }}
                                            </div>
                                        </div>
    
                                        <!-- Branch (Stage 7) -->
                                        <div v-if="shouldShowField('branch')" class="col-md-4">
                                            <label class="form-label-custom">Branch <span v-if="isFieldRequired('branch')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true"
                                                v-model="form.branch"
                                                :options="branchOptions"
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Select Branch"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.branch }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.branch" class="invalid-feedback d-block">
                                                {{ validationErrors.branch[0] }}
                                            </div>
                                        </div>

                                        <!-- Lost Reason (Stage 8) -->
                                        <div v-if="shouldShowField('lost_reason')" class="col-md-4">
                                            <label class="form-label-custom">Lost Reason <span v-if="isFieldRequired('lost_reason')" class="text-danger">*</span></label>
                                            <v-select :append-to-body="true"
                                                v-model="form.lost_reason"
                                                :options="lostReasonOptions"
                                                :reduce="option => option.value"
                                                label="text"
                                                placeholder="Select Lost Reason"
                                                class="custom-v-select"
                                                :class="{ 'is-invalid-select': validationErrors.lost_reason || validationErrors.why_lost_lead }"
                                            >
                                                <template #open-indicator="{ attributes }">
                                                    <span v-bind="attributes">
                                                        <iconify-icon icon="lucide:chevron-down" class="vs__open-indicator-icon"></iconify-icon>
                                                    </span>
                                                </template>
                                            </v-select>
                                            <div v-if="validationErrors.lost_reason || validationErrors.why_lost_lead" class="invalid-feedback d-block">
                                                {{ (validationErrors.lost_reason || validationErrors.why_lost_lead)[0] }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
    
    
    
                            <!-- Additional fields inputs moved into the Additional fields section -->
                            <!-- Source moved into Additional fields section (required) -->
    
                            <!-- Source Information -->
                            <div class="col-12">
                                <label class="form-label-custom">More Information</label>
                                <b-form-textarea 
                                    v-model="form.source_information" 
                                    placeholder="Text Here" 
                                    class="custom-textarea"
                                    :class="{ 'is-invalid': validationErrors.source_information }"
                                />
                                <div v-if="validationErrors.source_information" class="invalid-feedback d-block">
                                    {{ validationErrors.source_information[0] }}
                                </div>
                            </div>
    
                            <!-- Responsible Person Card -->
                            <ResponsiblePersonSelector
                                v-model="form.responsible_person_id"
                                :responsible-person="form.responsible_person"
                                :users="users"
                                :validation-error="validationErrors.responsible_person_id ? validationErrors.responsible_person_id[0] : null"
                                @user-selected="handleUserSelected"
                            />
    
                            <!-- Location / Property Type moved into the Additional fields section -->
                        </div>
                    </div>
                </div>

                <aside class="lead-campaign-preview" aria-live="polite" aria-label="Lead card preview">
                    <article class="lead-preview-card">
                        <p v-if="leadPreview.title" class="lead-preview-card__title">{{ leadPreview.title }}</p>
                        <p v-else class="lead-preview-card__title is-empty">Lead name</p>
                        <div
                            v-for="row in leadPreview.rows"
                            :key="row.label"
                            class="lead-preview-card__row"
                        >
                            <span>{{ row.label }}</span>
                            <strong>{{ row.value }}</strong>
                        </div>
                    </article>
                </aside>
                </div>
    
                <!-- Footer Actions -->
                <div class="modal-footer-custom">
                    <!-- Error Message -->
                    <div v-if="errorMessage" class="alert alert-danger mb-3" role="alert">
                        {{ errorMessage }}
                    </div>
                    
                    <div v-if="draftStatus" class="lead-draft-status" role="status">{{ draftStatus }}</div>
                    <div
                        class="d-flex align-items-center gap-3"
                        :class="isMobileModal ? 'modal-footer-actions--mobile' : 'justify-content-end'"
                    >
                        <button
                            v-if="isMobileModal"
                            type="button"
                            class="btn-clear btn-cancel-mobile"
                            @click="requestClose"
                            :disabled="isSubmitting"
                        >
                            Cancel
                        </button>
                        <button
                            v-else
                            type="button"
                            class="btn-clear"
                            @click="requestClear"
                            :disabled="isSubmitting"
                        >
                            Clear
                        </button>
                        <button
                            type="button"
                            class="btn-next-step"
                            @click="submitForm"
                            :disabled="isSubmitting"
                        >
                            <span v-if="isSubmitting">Creating...</span>
                            <span v-else>Add</span>
                        </button>
                    </div>
                </div>
            </div>
        </b-modal>
    </template>
    
    <script setup>
    import { ref, watch, computed, onMounted, onBeforeUnmount, nextTick, inject } from 'vue'
    import { useLeadFormDraft } from '@/composables/useLeadFormDraft'
    import { pickFields } from '@/utils/leadFormDraftStorage'
    import { BModal, BFormInput, BFormSelect, BFormTextarea } from 'bootstrap-vue-3'
    import vSelect from 'vue-select'
    import 'vue-select/dist/vue-select.css'
    import api from '@/plugins/axios'
    import avatar1 from '@/assets/images/users/user1.png'
    import ModalHeader from '../shared/ModalHeader.vue'
    import StageSelector from '../shared/StageSelector.vue'
    import ResponsiblePersonSelector from '../shared/ResponsiblePersonSelector.vue'
    import AdvancedDatePicker from '@/components/shared/AdvancedDatePicker.vue'
    import CrmPhoneInput from '@/components/common/CrmPhoneInput.vue'
    import { formatBudgetThousands, parseBudgetThousandsInput } from '@/utils/budgetInput'
    import { isNonEmptyPhoneValid } from '@/utils/phone'
    
    const props = defineProps({
        modelValue: Boolean
    })
    
    const emit = defineEmits(['update:modelValue', 'lead-created'])
    
    const show = ref(props.modelValue)
    const kanbanIsMobile = inject('kanbanIsMobile', ref(false))
    const isMobileViewportLocal = ref(false)
    const isMobileModal = computed(() => Boolean(kanbanIsMobile.value) || isMobileViewportLocal.value)

    const syncMobileModal = () => {
        if (typeof window === 'undefined') return
        isMobileViewportLocal.value = window.matchMedia('(max-width: 768px)').matches
    }

    const closeModal = () => {
        show.value = false
        emit('update:modelValue', false)
    }

    async function requestClose() {
        if (isSubmitting.value) return
        const allowed = await leadDraft.confirmLeave()
        if (!allowed) return
        allowCreateHide.value = true
        closeModal()
    }

    async function requestClear() {
        if (isSubmitting.value) return
        const choice = await leadDraft.ask()
        if (choice === 'continue') return
        if (choice === 'save') {
            await submitForm()
            return
        }
        leadDraft.runPaused(() => resetForm())
        leadDraft.acceptCurrent()
    }

    function onCreateHide(event) {
        if (allowCreateHide.value || !leadDraft.isDirty.value) return
        if (event && typeof event.preventDefault === 'function') event.preventDefault()
        void requestClose()
    }
    const users = ref([])
    const sources = ref([])
    const isLoadingUsers = ref(false)
    const isLoadingSources = ref(false)
    const isSubmitting = ref(false)
    const errorMessage = ref('')
    const sourceOptions = ref([])
    const validationErrors = ref({})
    const showPhoneFieldErrors = ref(false)
    const showAdditionalPanel = ref(false)
    // additional fields selection
    
    
    const clientsList = ref([])
    const isLoadingClients = ref(false)
    const selectedExistingClient = ref(null)
    const clientPhoneQuery = ref('')



    const areas = ref([])
    const isLoadingAreas = ref(false)
    const propertyTypeOptions = ref([])
    
    
    const isSalesUser = ref(false)
    const isListingTeamUser = ref(false)
    const hasAllSourcesPermission = ref(false)
    // Regular sales get the 3-option shortlist; listing-team sales and
    // assign-branch-leads users get the full /sources list.
    const usesSalesSourceShortlist = () =>
        isSalesUser.value && !isListingTeamUser.value && !hasAllSourcesPermission.value

   const salesSourceOptions = [
            { value: 'My Self Network',    text: 'My Self Network' },
            { value: 'My Social Media App', text: 'My Social Media App' },
            { value: 'referral',           text: 'Referral' }
        ]

    const referralTypeOptions = [
        { value: 'existing', text: 'Existing Client', icon: 'lucide:contact' },
        { value: 'other', text: 'Other', icon: 'lucide:user' }
    ]
    
    // تحميل المراحل
    const stages = ref([])
    
    // دالة لتحديد ما إذا كان الحقل يجب أن يظهر
    const shouldShowField = (fieldKey) => {
        const order = currentStageOrder.value
        
        const fieldVisibility = {
            // Stage 3: Follow Up
            'salutation': [1,2,3,4,5,6],
            // Stage 4: Qualified
            'bedrooms': [1,2,3,4,5,6],
            'budget': [1,2,3,4,5,6],
            'lead_type': [1,2,3,4,5,6],
            'property_status': [1,2,3,4,5,6],
            'purpose_buying': [1,2,3,4,5,6],
            'lead_source': [1,2,3,4,5,6],
            'area_id': [1,2,3,4,5,6],
            'property_type_id': [1,2,3,4,5,6],
            'lead_status': [4,5],
            // Stage 5: Future
            'available_date': [5],
            // Stage 7: Shared
            'branch': [7],
            // Stage 8: Lost
            'lost_reason': [8],
            // Stage 9: Lead Pool
            'lead_status_pool': [9],
            // Stage 10: Unqualified
            'unqualified_status': [10],
        }
        
          const stages = fieldVisibility[fieldKey] || []
        return stages.includes(order) && order !== 0
    }

    // Fields that must be filled when the lead is created straight into a stage —
    // same set the stage-change modal asks for (leads.vue requiredFieldsMap).
    // Keyed by stage order — same lists as the stage-change popup (StageChangeReasonModal);
    // mirrored server-side in LeadRequest::stageRequiredFields().
    const propertyRequiredFields = ['property_type_id', 'area_id', 'budget_from', 'budget_to',
        'lead_type', 'property_status', 'purpose_buying', 'bedrooms']
    const stageRequiredFields = {
        3: ['salutation'],
        4: ['salutation', ...propertyRequiredFields, 'status_lead'],
        5: ['salutation', 'available_date'],
        // Converted: property details too (its "converted" status is set by the conversion flow),
        // plus the deal name — the deal-type picker opens right after the lead is created.
        6: ['deal_name', 'salutation', ...propertyRequiredFields, 'lead_source'],
        7: ['salutation', 'branch'],
        8: ['lost_reason'],
        10: ['status_lead'],
    }

    // Status wording per stage, as in the stage-change popup.
    const statusRequiredMessages = {
        4: 'Please select lead status (cold/warm/hot)',
        10: 'Please select unqualified status',
    }

    const requiredFieldMessages = {
        deal_name: 'Please enter deal name',
        salutation: 'Please select salutation',
        property_type_id: 'Please select property type',
        area_id: 'Please select area',
        budget_from: 'Please enter minimum budget',
        budget_to: 'Please enter maximum budget',
        lead_type: 'Please select lead type (Sale/Rent)',
        property_status: 'Please select property status',
        purpose_buying: 'Please select purpose',
        bedrooms: 'Please select bedrooms',
        status_lead: 'Please select quality status',
        available_date: 'Please select available date',
        branch: 'Please select branch',
        lost_reason: 'Please select lost reason',
        lead_source: 'Please select lead source',
    }

    const requiredMessage = (field) => (field === 'status_lead' && statusRequiredMessages[currentStageOrder.value])
        || requiredFieldMessages[field]

    // Hidden fields (rent → no property status / purpose, plots/land → no bedrooms) are never required.
    const isFieldRequired = (field) => {
        const fields = stageRequiredFields[currentStageOrder.value] || []
        if (!fields.includes(field)) return false
        if ((field === 'property_status' || field === 'purpose_buying') && isRentOnly.value) return false
        if (field === 'bedrooms' && isPlotsOrLand.value) return false
        return true
    }

    const isEmptyValue = (value) => value === null || value === undefined || value === ''

    const getMissingRequiredFields = () =>
        Object.keys(requiredFieldMessages).filter(f => isFieldRequired(f) && isEmptyValue(form.value[f]))
    
    // Lead Type Options
    const leadTypeOptions = [
        { value: 'sale', text: 'Sale' },
        { value: 'rent', text: 'Rent' },
        // { value: 'both', text: 'Both' },
    ]
    
    // Property Status Options
    const propertyStatusOptions = [
        { value: 'ready', text: 'Ready' },
        { value: 'off_plan', text: 'Off Plan' },
        { value: 'both', text: 'Both' }
    ]
    // Branch Options
    const branchOptions = [
        { value: 'Abu Dhabi', text: 'Abu Dhabi' },
        { value: 'Dubai', text: 'Dubai' },
        // { value: 'Sharjah', text: 'Sharjah' }
    ]
    
    // Lost Reason Options
    const lostReasonOptions = [
        // { value: 'lost_by_other_company', text: 'Lost by Other Company' },
        // { value: 'lost_by_our_company', text: 'Lost by Our Company' }
        { value: 'already_bought', text: "Already bought" }
    ]
    // ==================== الشروط حسب نوع الـ Lead ====================
    
    // التحقق من نوع العقار (Plots or Land) - بناءً على property_type_id المختار
    const isPlotsOrLand = computed(() => {
        const propertyTypeId = form.value.property_type_id
        if (!propertyTypeId) return false
        
        const selectedType = propertyTypeOptions.value.find(opt => opt.value === propertyTypeId)
        if (!selectedType) return false
        
        const typeName = selectedType.text.toLowerCase()
        return typeName.includes('plot') || typeName.includes('land') || typeName.includes('plots') || typeName.includes('lands')
    })
    
    // التحقق من نوع الـ lead (Rent only)
    const isRentOnly = computed(() => {
        return form.value.lead_type?.toLowerCase() === 'rent'
    })
    
    // دالة للتحقق من الميزانية
    const validateBudgetRange = () => {
        const from = parseFloat(form.value.budget_from)
        const to = parseFloat(form.value.budget_to)
        
        if (from && to && from > to) {
            return 'Budget From cannot be greater than Budget To'
        }
        return null
    }
    // دالة للحصول على اسم المرحلة
    const getStageName = () => {
        const stage = stages.value.find(s => s.id === form.value.stage_id)
        return stage?.name || ''
    }
    // دالة لتحديد خيارات Lead Status حسب المرحلة
    const getLeadStatusOptions = () => {
        const order = currentStageOrder.value
        
        if (order === 4) {
            return [
                { value: 'hot', text: 'Within 1 Month' },
                { value: 'warm', text: '1–3 Months' },

                { value: 'cold', text: 'More than 3 Months' },
            ]
        } else if (order === 9) {
            return [
                { value: 'no_answer', text: 'No Answer' },
                { value: 'contacted', text: 'Contacted' },
                { value: 'wrong_person', text: 'Wrong Person' }
            ]
        } else if (order === 10) {
            return [
                { value: 'not_interested', text: 'Not Interested' },
                { value: 'wrong_contact_details', text: 'Wrong Contact Details' },
                { value: 'service_provider', text: 'Service Provider' },
                { value: 'no_answer_multiple_calls', text: 'No Answer — Multiple Calls' },
                { value: 'job_seeker', text: 'Job Seeker' },
                { value: 'broker', text: 'Broker' },
                { value: 'registered_by_mistake', text: 'Registered by Mistake' },
              { value: 'spam_leads', text: 'Spam Leads' },
                  { value: 'blacklist', text: 'Black List' },
                  { value: 'duplication', text: 'Duplication' },

            ]
        }
        return []
    }
    
    const fetchStages = async () => {
        try {
            const response = await api.get('/stages')
            
            // افترض أن الـ API يعيد { data: { data: [...] } }
            let stagesData = response.data?.data?.data || response.data?.data || response.data || []
            
            // إذا كانت stagesData كائن وليس مصفوفة
            if (!Array.isArray(stagesData)) {
                // إذا كان الكائن يحتوي على stages
                if (stagesData.stages && Array.isArray(stagesData.stages)) {
                    stagesData = stagesData.stages
                } else {
                    stagesData = []
                }
            }
            
            stages.value = stagesData.map(stage => ({
                id: stage.id,
                name: stage.name,
                order: stage.order
            }))
            
            console.log('Stages loaded:', stages.value)
        } catch (error) {
            console.error('Error fetching stages:', error)
            stages.value = []
        }
    }
    const getLoggedInUserId = () => {
        try {
            const raw = localStorage.getItem('user') 
            if (!raw) return null
            const parsed = JSON.parse(raw)
            const id = Number(parsed?.id)
            console.log(id);
            console.log(Number.isFinite(id) );
            return Number.isFinite(id) ? id : null
        } catch (error) {
            return null
        }
    }
    const loggedInUserId = getLoggedInUserId()
    // جلب قائمة العملاء للمستخدم الحالي
const fetchClientsList = async () => {
    try {
        isLoadingClients.value = true
        // غير هذا الـ endpoint حسب API الخاص بك
        const response = await api.get('/my-clients') // أو '/clients?assigned_to_me=true'
        clientsList.value = response.data.data || response.data || []
        console.log('Clients loaded:', clientsList.value)
    } catch (error) {
        console.error('Error fetching clients:', error)
        clientsList.value = []
    } finally {
        isLoadingClients.value = false
    }
}

const clientName = (c) =>
    c?.name || c?.lead_name || `${c?.first_name || ''} ${c?.last_name || ''}`.trim() || 'Unnamed client'
const clientPhone = (c) => c?.work_phone || c?.phone || ''
const clientInitials = (c) => {
    const parts = clientName(c).split(/\s+/).filter(Boolean)
    return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || '?'
}

const phoneDigits = (value) => {
    let digits = String(value ?? '').replace(/\D/g, '')
    if (digits.startsWith('00')) digits = digits.slice(2)
    return digits
}

const phoneNeedles = (value) => {
    const digits = phoneDigits(value)
    if (digits.length < 3) return []
    const needles = [digits]
    if (digits.startsWith('971') && digits.length > 3) needles.push(digits.slice(3))
    if (digits.startsWith('0') && digits.length > 1) needles.push(digits.slice(1))
    return needles.filter((needle) => needle.length >= 3)
}

const phoneHits = (stored, query) => {
    const haystack = phoneDigits(stored)
    if (haystack.length < 3) return false
    const local = haystack.startsWith('971') ? haystack.slice(3) : haystack
    return phoneNeedles(query).some((needle) => haystack.includes(needle) || local.includes(needle))
}

const clientPhoneFields = (client) => [clientPhone(client), client?.work_phone_2].filter(Boolean)

const matchedClientPhone = (client) => {
    const hit = clientPhoneFields(client).find((phone) => phoneHits(phone, clientPhoneQuery.value))
    return hit || clientPhone(client)
}

const phoneMatches = computed(() => {
    const query = clientPhoneQuery.value
    if (phoneNeedles(query).length === 0) return []
    return clientsList.value
        .filter((client) => clientPhoneFields(client).some((phone) => phoneHits(phone, query)))
        .slice(0, 6)
})

const showNoPhoneMatches = computed(() => (
    !isLoadingClients.value
    && phoneNeedles(clientPhoneQuery.value).length > 0
    && phoneMatches.value.length === 0
))

const pickExistingClient = (client) => {
    selectedExistingClient.value = client
    clientPhoneQuery.value = ''
}

const clearSelectedClient = () => {
    selectedExistingClient.value = null
    clientPhoneQuery.value = ''
}

const resetReferralData = () => {
    selectedExistingClient.value = null
    clientPhoneQuery.value = ''
    form.value.source_client_name = ''
    form.value.source_client_phone = ''
}

// اختيار عميل موجود بيملّي بيانات المُحيل بس، ومبيلمسش أي حاجة تانية في الفورم
watch(selectedExistingClient, (client) => {
    if (leadDraft?.isApplying?.value) return
    form.value.source_client_name = client ? clientName(client) : ''
    form.value.source_client_phone = client ? clientPhone(client) : ''
    delete validationErrors.value.source_client_id
})

    const form = ref({
        lead_name: '',
        stage_id: null,
        deal_name: '',
        salutation: null,
        first_name: '',
        last_name: '',
        work_phone: '',
        email: '',
        secondary_email: '',
        whatsapp_username: '',
        work_phone_2: '',
        website: '',
        comment: '',
        lead_source: '',
        source_information: '',
        bedrooms: null,
        purpose_buying: null,
        responsible_person_id: loggedInUserId,
        budget_from: null,
        budget_to: null,
        currency: 'AED',
        area_id: null,
        property_type_id: null,
        status_lead: null,
        available_date: null,
        lead_type:null,
        property_status:null,
        branch: null,
        lost_reason: null,
          source_client_name: '',
        source_client_phone: '',
        // source_client_email: '',
        // source_relation: '',
           referral_type: null,
    })
    // branch_admin and listing-team sales may create a lead without first name / phone
    // (mirrors LeadRequest::mayCreateWithoutNameAndPhone on the server).
    const nameAndPhoneOptional = computed(() => {
        try {
            const roles = JSON.parse(localStorage.getItem('user') || '{}')?.roles || []
            return roles.includes('super_admin') || roles.includes('admin') || roles.includes('branch_admin') || (isSalesUser.value && isListingTeamUser.value)
        } catch {
            return false
        }
    })

    const fetchCurrentUserRole = () => {
        try {
            const userData = localStorage.getItem('user')
            if (userData) {
                const user = JSON.parse(userData)
                const role = user.roles.includes('sales')
                isSalesUser.value = role
                isAdminOrBranchAdmin.value = (user.roles || []).some((r) => ['super_admin', 'admin', 'branch_admin'].includes(r))
                isListingTeamUser.value = !!user.is_listing_team
                // assign-branch-leads: full source list, like listing-team sales.
                hasAllSourcesPermission.value = (user.permissions || []).includes('assign-branch-leads')
                console.log('Is sales user:', isSalesUser.value, 'Is listing team:', isListingTeamUser.value)
            }
        } catch (error) {
            console.error('Error fetching user role:', error)
            isSalesUser.value = false
            isListingTeamUser.value = false
        }
    }


        // Referral source (+ Existing Client / Other panel): sales, super_admin, admin and branch_admin.
        const isAdminOrBranchAdmin = ref(false)
        const canUseReferral = computed(() => isSalesUser.value || isAdminOrBranchAdmin.value)

        const isReferralSelected = computed(() => {
            return canUseReferral.value && form.value.lead_source === 'referral'
        })



    const dynamicSourceOptions = computed(() => {
        // Listing-team sales users work off the full source list like non-sales users —
        // only regular sales are limited to the 3-option shortlist.
        if (usesSalesSourceShortlist()) {
            return salesSourceOptions
        }
        return sourceOptions.value
    })
    
    const budgetFromDisplay = ref('')
    const budgetToDisplay = ref('')
    const showBudgetDropdown = ref(false)
    const budgetTriggerRef = ref(null)
    const budgetDropdownPanelRef = ref(null)
    
    const budgetDisplay = computed(() => {
        const from = budgetFromDisplay.value || ''
        const to = budgetToDisplay.value || ''
        if (!from && !to) return 'Select budget range'
        if (from && to) return `${from} - ${to}`
        if (from) return `From ${from}`
        return `To ${to}`
    })
    
    function onBudgetFromInput(val) {
        const { numeric, display } = parseBudgetThousandsInput(val)
        form.value.budget_from = numeric
        budgetFromDisplay.value = display
    }
    
    function onBudgetToInput(val) {
        const { numeric, display } = parseBudgetThousandsInput(val)
        form.value.budget_to = numeric
        budgetToDisplay.value = display
    }
    
    function syncBudgetDisplayFields() {
        budgetFromDisplay.value = formatBudgetThousands(form.value.budget_from)
        budgetToDisplay.value = formatBudgetThousands(form.value.budget_to)
    }

    const CREATE_DRAFT_FIELDS = [
        'lead_name', 'stage_id', 'deal_name', 'salutation', 'first_name', 'last_name', 'work_phone', 'email',
        'secondary_email','whatsapp_username', 'work_phone_2', 'website', 'comment', 'lead_source', 'source_information',
        'bedrooms', 'purpose_buying', 'responsible_person_id', 'budget_from', 'budget_to', 'currency',
        'area_id', 'property_type_id', 'status_lead', 'available_date', 'lead_type', 'property_status',
        'branch', 'lost_reason', 'source_client_name', 'source_client_phone', 'referral_type',
    ]

    function getCreateDraftSnapshot() {
        return {
            form: pickFields(form.value, CREATE_DRAFT_FIELDS),
            referralClient: selectedExistingClient.value?.id ? {
                id: selectedExistingClient.value.id,
                name: clientName(selectedExistingClient.value),
                work_phone: clientPhone(selectedExistingClient.value),
            } : null,
        }
    }

    function applyCreateDraftSnapshot(data) {
        const next = { ...form.value }
        CREATE_DRAFT_FIELDS.forEach((key) => {
            if (data?.form && Object.prototype.hasOwnProperty.call(data.form, key)) {
                next[key] = data.form[key]
            }
        })
        form.value = next
        selectedExistingClient.value = data?.referralClient?.id ? {
            id: data.referralClient.id,
            name: data.referralClient.name || '',
            lead_name: data.referralClient.name || '',
            work_phone: data.referralClient.work_phone || '',
        } : null
        syncBudgetDisplayFields()
    }

    const allowCreateHide = ref(false)
    const leadDraft = useLeadFormDraft({
        scope: 'create',
        getSnapshot: getCreateDraftSnapshot,
        applySnapshot: applyCreateDraftSnapshot,
        isBusy: () => isSubmitting.value,
        onSave: () => submitForm(),
    })
    const draftStatus = computed(() => leadDraft.statusLabel.value)
    
    function closeBudgetDropdown() {
        showBudgetDropdown.value = false
    }
    
    function toggleBudgetDropdown() {
        showBudgetDropdown.value = !showBudgetDropdown.value
    }
    
    function closeOpenLeadSelects(event) {
        const target = event.target
        if (!(target instanceof Element)) return
        const modal = document.getElementById('create-lead-modal')
        if (!modal) return
        modal.querySelectorAll('.v-select.vs--open').forEach((select) => {
            const listId = select.querySelector('[aria-owns]')?.getAttribute('aria-owns')
            const menu = listId ? document.getElementById(listId) : null
            if (select.contains(target) || menu?.contains(target)) return
            const input = select.querySelector('.vs__search')
            if (!input) return
            // vue-select ignores the first blur while its menu mousedown flag is set.
            input.dispatchEvent(new FocusEvent('blur'))
            input.dispatchEvent(new FocusEvent('blur'))
        })
    }

    function onDocumentClick(event) {
        closeOpenLeadSelects(event)
        if (!showBudgetDropdown.value) return
        const target = event.target
        const triggerEl = budgetTriggerRef.value
        if (triggerEl?.contains?.(target) || budgetDropdownPanelRef.value?.contains?.(target)) return
        closeBudgetDropdown()
    }
    
    // Compare by value: a string/number id mismatch, or a failed /stages load, left this at 0 —
    // which hid the Qualified fields AND dropped their required check.
    const currentStageOrder = computed(() => {
        const selectedStage = stages.value.find(s => String(s.id) === String(form.value.stage_id))
        return Number(selectedStage?.order) || 0
    })
    
    const handleStageChangeRequest = ({ stageId, stageName, stageOrder }) => {
        console.log('🎯 handleStageChangeRequest called:', { stageId, stageName, stageOrder })
    
        form.value.stage_id = stageId
    
        console.log('✅ Stage selected:', stageName, 'ID:', stageId)
    }
    
    const locationFirstLine = (area) => {
        return area.name || ''
    }
    
    const locationSecondLine = (area) => {
        return area.parent || ''
    }

    const previewOptionLabel = (options, value) => {
        if (value == null || value === '') return ''
        const list = Array.isArray(options) ? options : []
        const match = list.find((option) => option.value === value || option.id === value)
        return match?.text || match?.name || ''
    }

    const leadPreview = computed(() => {
        const title = String(form.value.lead_name || '').trim()
        const person = [form.value.salutation, form.value.first_name, form.value.last_name]
            .map((part) => String(part || '').trim())
            .filter(Boolean)
            .join(' ')
        const area = areas.value.find((item) => item.id === form.value.area_id)
        const budgetText = budgetDisplay.value === 'Select budget range' ? '' : `${budgetDisplay.value} AED`
        const rows = [
            ['Name', person],
            ['Phone', form.value.work_phone],
            ['Email', form.value.email],
            ['Secondary Phone', form.value.work_phone_2],
            ['Secondary Email', form.value.secondary_email],
            ['WhatsApp Username', form.value.whatsapp_username],
            ['Source', previewOptionLabel(dynamicSourceOptions.value, form.value.lead_source)],
            ['Location', area ? locationFirstLine(area) : ''],
            ['Property Type', previewOptionLabel(propertyTypeOptions.value, form.value.property_type_id)],
            ['Bedrooms', previewOptionLabel(bedroomOptions, form.value.bedrooms)],
            ['Lead Type', previewOptionLabel(leadTypeOptions, form.value.lead_type)],
            ['Property Status', previewOptionLabel(propertyStatusOptions, form.value.property_status)],
            ['Purpose', previewOptionLabel(purposeOptions, form.value.purpose_buying)],
            ['Budget', budgetText],
            ['Link', form.value.website],
            ['Notes', form.value.comment],
            ['More Information', form.value.source_information],
            ['Responsible', form.value.responsible_person?.name || ''],
        ]
            .map(([label, value]) => ({ label, value: String(value || '').trim() }))
            .filter((row) => row.value)
        return { title, rows }
    })
    watch(() => props.modelValue, (val) => {
        show.value = val
    })
    
    watch(show, (val) => {
        emit('update:modelValue', val)
        if (val) {
            if (!leadDraft.isDirty.value) form.value.stage_id = null
        } else {
            validationErrors.value = {}
            errorMessage.value = ''
            // Otherwise a budget popup left stuck open by the click-outside bug
            // below would render already-open the next time this modal opens.
            closeBudgetDropdown()
        }
    })
    // Watch form.stage_id to see if it gets updated
    watch(() => form.value.stage_id, (newVal) => {
        console.log('Form stage_id changed to:', newVal)
        // The stage picker loads its own list; if ours failed, load it again so the
        // stage's fields and required checks apply.
        if (newVal && !stages.value.length) fetchStages()
    })
    watch(() => form.value.lead_source, () => {
            if (leadDraft.isApplying.value) return
            form.value.referral_type = null
            resetReferralData()
        })

        watch(() => form.value.referral_type, async (type) => {
            if (leadDraft.isApplying.value) return
            resetReferralData()
            delete validationErrors.value.referral_type
            if (type === 'existing' && clientsList.value.length === 0) {
                await fetchClientsList()
            }
        })
    
    const fetchSources = async () => {
        try {
            isLoadingSources.value = true
            if (usesSalesSourceShortlist()) {
                sourceOptions.value = salesSourceOptions
                return
            }
            const response = await api.get('/sources')
            if (response.data && (response.data.data || response.data)) {
                const data = response.data.data || response.data
                sourceOptions.value = [
                    // { value: null, text: 'Select Source' },
                    ...data.map(source => ({
                        value: source.name,
                        text: source.name
                    }))
                ]
                // Super admin / admin / branch_admin: same Referral option as sales (not in the sources table).
                if (isAdminOrBranchAdmin.value && !sourceOptions.value.some((o) => o.value === 'referral')) {
                    sourceOptions.value.push({ value: 'referral', text: 'Referral' })
                }
            }
        } catch (error) {
            console.error('Error fetching sources:', error)
        } finally {
            isLoadingSources.value = false
        }
    }
    
    const fetchUsers = async () => {
        try {
            isLoadingUsers.value = true
            const response = await api.get('/available-responsible-persons', {
                params: { limit: 30, selected_id: form.value.responsible_person_id || loggedInUserId || undefined },
            })
            if (response.data && (response.data.data || response.data).length > 0) {
                users.value = response.data.data || response.data
                const preferredId = form.value.responsible_person_id || loggedInUserId
                const defaultUser =
                    users.value.find((user) => Number(user.id) === Number(preferredId)) ||
                    users.value.find((user) => Number(user.id) === Number(loggedInUserId))
    
                if (defaultUser) {
                    form.value.responsible_person_id = defaultUser.id
                    form.value.responsible_person = defaultUser
                }
            }
        } catch (error) {
            console.error('Error fetching users:', error)
        } finally {
            isLoadingUsers.value = false
        }
    }
    watch(() => form.value.stage_id, (newStageId) => {
        if (leadDraft.isApplying.value) return
        console.log('Stage changed to:', newStageId)
        // إعادة تعيين الحقول الخاصة بالمرحلة السابقة
        if (!shouldShowField('bedrooms')) form.value.bedrooms = null
        if (!shouldShowField('budget')) {
            form.value.budget_from = null
            form.value.budget_to = null
            budgetFromDisplay.value = ''
            budgetToDisplay.value = ''
            closeBudgetDropdown()
        }
        if (!shouldShowField('purpose_buying')) form.value.purpose_buying = null
        if (!shouldShowField('area_id')) form.value.area_id = null
        if (!shouldShowField('property_type_id')) form.value.property_type_id = null
        if (!shouldShowField('lead_status')) form.value.lead_status = null
        if (!shouldShowField('available_date')) form.value.available_date = null
        if (!shouldShowField('lead_type')) form.value.lead_type = null
        if (!shouldShowField('property_status')) form.value.property_status = null
        if (!shouldShowField('branch')) form.value.branch = null
        if (!shouldShowField('lost_reason')) form.value.lost_reason = null
    })
   
    onMounted(async () => {
        leadDraft.begin()
        await leadDraft.recover()
        syncMobileModal()
        window.addEventListener('resize', syncMobileModal, { passive: true })
        // Capture phase: several triggers in this form use @click.stop, which would
        // otherwise stop the click before it ever reaches this document listener,
        // leaving the budget dropdown stuck open no matter what else gets clicked.
        document.addEventListener('click', onDocumentClick, true)
        document.addEventListener('pointerdown', closeOpenLeadSelects, true)
        // Role first: fetchSources() needs it (sales shortlist, admin Referral option).
        fetchCurrentUserRole()
        fetchUsers()
        fetchSources()
         fetchStages()
        fetchAreas()
        fetchPropertyTypes()
    })

    onBeforeUnmount(() => {
        window.removeEventListener('resize', syncMobileModal)
        document.removeEventListener('click', onDocumentClick, true)
        document.removeEventListener('pointerdown', closeOpenLeadSelects, true)
    })
    
    const salutationOptions = [
        // { value: null, text: 'Not Selected' },
        { value: 'Mr', text: 'Mr' },
        { value: 'Ms', text: 'Ms' },
        { value: 'Mrs', text: 'Mrs' }
    ]
    
    const phoneTypeOptions = [
        { value: 'Work Phone', text: 'Work Phone' },
        { value: 'Mobile', text: 'Mobile' }
    ]
    
    // Currency is fixed to AED in this modal
    
    const emailTypeOptions = [
        { value: 'Work', text: 'Work' },
        { value: 'Personal', text: 'Personal' }
    ]
    
    const selectorOptions = [
        { value: null, text: 'Not Selected' }
    ]
    
    const purposeOptions = [
        { value: 'Live in', text: 'Live in' },
        { value: 'Short-term investment', text: 'Short-term investment' },
        { value: 'Long-term investment', text: 'Long-term investment' },
        // { value: 'Holiday home', text: 'Holiday home' },
        // { value: 'Rental', text: 'Rental' },
    ]
    
    const bedroomOptions = [
        // { value: null, text: 'Select Bedrooms' },
        { value:0, text: 'Studio' },
        { value: 1, text: '1' },
        { value: 2, text: '2' },
        { value: 3, text: '3' },
        { value: 4, text: '4' },
        { value: 5, text: '5' },
        { value: 6, text: '6' },
        { value: 7, text: '7' },
        { value: 8, text: '8' },
        { value: 9, text: '9' },
    ]
    
    const additionalFieldOptions = [
        { key: 'bedrooms', label: 'How Many Bedrooms' },
        { key: 'budget', label: 'Budget' },
        { key: 'purpose_buying', label: 'Purpose Of Purchase' },
        { key: 'lead_source', label: 'Source', required: true },
        { key: 'area_id', label: 'Location' },
        { key: 'property_type_id', label: 'Property Type' },
    ]
    
    // Default enabled (keep Source required, others optional)
    const enabledAdditionalKeys = ref(['lead_source'])
    
    const isAdditionalEnabled = (key) => enabledAdditionalKeys.value.includes(key)
    
    const additionalLabel = (key) => {
        return additionalFieldOptions.find(o => o.key === key)?.label || key
    }
    
    const selectedAdditionalSummary = computed(() => {
        // Keep order stable as defined in additionalFieldOptions
        const enabled = new Set(enabledAdditionalKeys.value)
        return additionalFieldOptions
            .map(o => o.key)
            .filter(k => enabled.has(k))
    })
    
    const ensureAdditionalDataLoaded = async (key) => {
        if (key === 'area_id' && areas.value.length === 0) {
            await fetchAreas()
        }
        if (key === 'property_type_id' && propertyTypeOptions.value.length === 0) {
            await fetchPropertyTypes()
        }
    }
    
    const toggleAdditional = async (key) => {
        // required field
        if (key === 'lead_source') return
        if (isAdditionalEnabled(key)) {
            removeAdditional(key)
            return
        }
        enabledAdditionalKeys.value = [...enabledAdditionalKeys.value, key]
        await ensureAdditionalDataLoaded(key)
    }
    
    const removeAdditional = (key) => {
        if (key === 'lead_source') return
        enabledAdditionalKeys.value = enabledAdditionalKeys.value.filter(k => k !== key)
        if (key === 'area_id') form.value.area_id = null
        if (key === 'property_type_id') form.value.property_type_id = null
        if (key === 'bedrooms') form.value.bedrooms = null
        if (key === 'budget') {
            form.value.budget_from = null
            form.value.budget_to = null
            budgetFromDisplay.value = ''
            budgetToDisplay.value = ''
            closeBudgetDropdown()
        }
        if (key === 'purpose_buying') form.value.purpose_buying = null
    }
    
    const shouldShowAdditional = (key) => isAdditionalEnabled(key)
    
    // Handle user selected from ResponsiblePersonSelector
    const handleUserSelected = (user) => {
        form.value.responsible_person = user
    }
    
    // Helper function to clear error message when all validation errors are fixed
    const clearErrorMessageIfNeeded = () => {
        // If there are no more validation errors, clear the general error message
        if (Object.keys(validationErrors.value).length === 0) {
            errorMessage.value = ''
        }
    }
    const fetchAreas = async () => {
        try {
            isLoadingAreas.value = true;
    
            const response = await api.get("/listings/areas");
            const areasData = response.data.data || response.data;
    
            areas.value = areasData.map(area => ({
                id: area.id,
                name: area.name || area.title,
                parent: area.area_parents_title || null
            }));
    
        } catch (error) {
            console.error("❌ Error fetching areas:", error.response || error);
        } finally {
            isLoadingAreas.value = false;
        }
    };
    
    const fetchPropertyTypes = async () => {
        try {
            const res = await api.get('/listings/property-types')
            const data = res.data.data || res.data
    
            propertyTypeOptions.value = data.map(item => ({
                value: item.id,
                text: item.name
            }))
        } catch (e) {
            console.error('Property types error', e)
        }
    }
    // Watch form fields and clear their validation errors when user modifies them
    watch(() => form.value.lead_name, () => {
        if (validationErrors.value.lead_name) {
            delete validationErrors.value.lead_name
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.first_name, () => {
        if (validationErrors.value.first_name) {
            delete validationErrors.value.first_name
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.last_name, () => {
        if (validationErrors.value.last_name) {
            delete validationErrors.value.last_name
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.salutation, () => {
        if (validationErrors.value.salutation) {
            delete validationErrors.value.salutation
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.email, () => {
        if (validationErrors.value.email) {
            delete validationErrors.value.email
            clearErrorMessageIfNeeded()
        }
    })
    watch(() => form.value.secondary_email, () => {
        if (validationErrors.value.secondary_email) {
            delete validationErrors.value.secondary_email
            clearErrorMessageIfNeeded()
        }
    })
    watch(() => form.value.whatsapp_username, () => {
        if (validationErrors.value.whatsapp_username) {
            delete validationErrors.value.whatsapp_username
            clearErrorMessageIfNeeded()
        }
    })
    watch(() => form.value.work_phone, () => {
        if (validationErrors.value.work_phone) {
            delete validationErrors.value.work_phone
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.work_phone_2, () => {
        if (validationErrors.value.work_phone_2) {
            delete validationErrors.value.work_phone_2
            clearErrorMessageIfNeeded()
        }
    })

  // ================= Duplicate-phone note (super_admin / admin / branch_admin / listing-team sales) =================
        const canSeePhoneDuplicates = computed(() => {
            try {
                const roles = JSON.parse(localStorage.getItem('user') || '{}')?.roles || []
                const isPrivilegedRole = ['super_admin', 'admin', 'branch_admin'].some((r) => roles.includes(r))
                const isListingTeamSales = isSalesUser.value && isListingTeamUser.value
                return isPrivilegedRole || isListingTeamSales
            } catch {
                return false
            }
        })

    const phoneDuplicates = ref({ work_phone: null, work_phone_2: null })
    const phoneDuplicateTimers = {}

    const checkPhoneDuplicates = (field) => {
        if (!canSeePhoneDuplicates) return
        clearTimeout(phoneDuplicateTimers[field])
        const phone = String(form.value[field] || '').trim()
        if (phone.replace(/\D/g, '').length < 7) {
            phoneDuplicates.value[field] = null
            return
        }
        // Debounce: check once the user pauses typing.
        phoneDuplicateTimers[field] = setTimeout(async () => {
            try {
                const res = await api.get('/leads/phone-duplicates', { params: { phone } })
                // Ignore a stale answer if the phone changed while this request was in flight.
                if (String(form.value[field] || '').trim() !== phone) return
                const data = res.data?.data || {}
                phoneDuplicates.value[field] = data.count > 0 ? data : null
            } catch {
                phoneDuplicates.value[field] = null
            }
        }, 250)
    }

    const phoneDuplicateNote = (field) => {
            const dup = phoneDuplicates.value[field]
            if (!dup?.count) return ''
            return `This phone already exists in ${dup.count} lead${dup.count > 1 ? 's' : ''}`
        }

        const PHONE_DUP_VISIBLE = 2

        const phoneDuplicateLeads = (field) =>
            (phoneDuplicates.value[field]?.leads || []).slice(0, PHONE_DUP_VISIBLE)

        const phoneDuplicateMore = (field) => {
            const dup = phoneDuplicates.value[field]
            if (!dup) return 0
            return Math.max(0, dup.count - phoneDuplicateLeads(field).length)
        }

    watch(() => form.value.work_phone, () => checkPhoneDuplicates('work_phone'))
    watch(() => form.value.work_phone_2, () => checkPhoneDuplicates('work_phone_2'))
    watch(show, (open) => {
        if (!open) phoneDuplicates.value = { work_phone: null, work_phone_2: null }
    })
    
    watch(() => form.value.website, () => {
        if (validationErrors.value.website) {
            delete validationErrors.value.website
        }
    })

    watch(() => form.value.comment, () => {
        if (validationErrors.value.comment) {
            delete validationErrors.value.comment
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.bedrooms, () => {
        if (validationErrors.value.bedrooms) {
            delete validationErrors.value.bedrooms
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => [form.value.budget_from, form.value.budget_to], () => {
        ;['budget', 'budget_from', 'budget_to'].forEach((k) => {
            if (validationErrors.value[k]) delete validationErrors.value[k]
        })
        clearErrorMessageIfNeeded()
    })
    
    // currency is fixed, no watcher needed
    
    watch(() => form.value.purpose_buying, () => {
        if (validationErrors.value.purpose_buying) {
            delete validationErrors.value.purpose_buying
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.lead_source, () => {
        if (validationErrors.value.lead_source) {
            delete validationErrors.value.lead_source
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.source_information, () => {
        if (validationErrors.value.source_information) {
            delete validationErrors.value.source_information
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.stage_id, () => {
        if (validationErrors.value.stage_id) {
            delete validationErrors.value.stage_id
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.responsible_person_id, () => {
        if (validationErrors.value.responsible_person_id) {
            delete validationErrors.value.responsible_person_id
            clearErrorMessageIfNeeded()
        }
    })
    // أضف هذه الـ watches بعد الـ watches الموجودة
    watch(() => form.value.status_lead, () => {
        if (validationErrors.value.status_lead) {
            delete validationErrors.value.status_lead
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.available_date, () => {
        if (validationErrors.value.available_date) {
            delete validationErrors.value.available_date
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.branch, () => {
        if (validationErrors.value.branch) {
            delete validationErrors.value.branch
            clearErrorMessageIfNeeded()
        }
    })
    
    watch(() => form.value.lost_reason, () => {
        if (validationErrors.value.lost_reason) {
            delete validationErrors.value.lost_reason
            clearErrorMessageIfNeeded()
        }
    })
    // مراقبة تغيير lead type
    watch(() => form.value.lead_type, (newVal) => {
        if (newVal?.toLowerCase() === 'rent') {
            // إذا كان Rent، امسح property_status و purpose_buying
            form.value.property_status = null
            form.value.purpose_buying = null
        }
    })
    
    // مراقبة تغيير property type
    watch(() => form.value.property_type_id, (newVal) => {
        if (!newVal) return
        const selectedType = propertyTypeOptions.value.find(opt => opt.value === newVal)
        if (selectedType) {
            const typeName = selectedType.text.toLowerCase()
            if (typeName.includes('plot') || typeName.includes('land') || typeName.includes('plots') || typeName.includes('lands')) {
                // إذا كان Plots/Land، امسح bedrooms
                form.value.bedrooms = null
            }
        }
    })
    // "www.bayut.com/…" → "https://www.bayut.com/…" (the API requires a full URL).
    const normalizeLink = (value) => {
        const link = String(value ?? '').trim()
        if (!link) return ''
        return /^https?:\/\//i.test(link) ? link : `https://${link.replace(/^\/+/, '')}`
    }
    const isValidLink = (value) => {
        try {
            const url = new URL(value)
            return (url.protocol === 'http:' || url.protocol === 'https:') && url.hostname.includes('.') && value.length <= 255
        } catch (_) {
            return false
        }
    }

    const resetForm = () => {
        const defaultUser = users.value.find((user) => Number(user.id) === Number(loggedInUserId)) || null
        form.value = {
            lead_name: '',
            stage_id: null,
            deal_name: '',
            salutation: null,
            first_name: '',
            last_name: '',
            work_phone: '',
            email: '',
            secondary_email:'',
            whatsapp_username: '',
            work_phone_2: '',
            website: '',
            comment: '',
            lead_source: '',
            source_information: '',
            bedrooms: null,
            purpose_buying: null,
            responsible_person_id: defaultUser?.id || loggedInUserId,
            responsible_person: defaultUser,
            budget_from: null,
            budget_to: null,
            currency: "AED",
            area_id: null,
            property_type_id: null,
              status_lead: null,
            available_date: null,
            property_status: null,
            lead_type: null,
            branch: null,
            lost_reason: null,
             source_client_name: '',
            source_client_phone: '',
            // source_client_email: '',
            // source_relation: '',
               referral_type: null,

        }
          selectedExistingClient.value = null
          clientPhoneQuery.value = ''
        validationErrors.value = {}
        errorMessage.value = ''
        showPhoneFieldErrors.value = false
        closeBudgetDropdown()
        syncBudgetDisplayFields()
    }
    
    const submitForm = async () => {
        if (isSubmitting.value) return false
        try {
            isSubmitting.value = true
            errorMessage.value = ''
            validationErrors.value = {}
            showPhoneFieldErrors.value = true
            if (form.value.stage_id && !currentStageOrder.value) await fetchStages()
             const budgetError = validateBudgetRange()
            if (budgetError) {
                validationErrors.value.budget = [budgetError]
                $showNotification(budgetError, 'warning')
                return false
            }
            const missingRequired = getMissingRequiredFields()
            if (missingRequired.length > 0) {
                missingRequired.forEach(f => { validationErrors.value[f] = [requiredMessage(f)] })
                $showNotification(
                    missingRequired.length === 1
                        ? requiredMessage(missingRequired[0])
                        : `Please complete ${missingRequired.length} required fields`,
                    'warning'
                )
                return false
            }
            console.log('PHONE:', form.value.work_phone)
            if (form.value.work_phone && !isNonEmptyPhoneValid(form.value.work_phone)) {
                validationErrors.value.work_phone = ['Enter a valid phone number']
                $showNotification('Primary phone is not valid', 'warning')
                return false
            }
            console.log('PHONE2:', form.value.work_phone_2)
            if (form.value.work_phone_2 && !isNonEmptyPhoneValid(form.value.work_phone_2)) {
                validationErrors.value.work_phone_2 = ['Enter a valid phone number']
                $showNotification('Secondary phone is not valid', 'warning')
                return false
            }
           if (canUseReferral.value && form.value.lead_source === 'referral') {
                if (!form.value.referral_type) {
                    validationErrors.value.referral_type = ['Please select referral type']
                    $showNotification('Please select referral type', 'warning')
                    return false
                }
                if (form.value.referral_type === 'existing' && !selectedExistingClient.value) {
                    validationErrors.value.source_client_id = ['Please select a client']
                    $showNotification('Please select the referring client', 'warning')
                    return false
                }
                if (form.value.referral_type === 'other') {
                    const errs = {}
                    if (!form.value.source_client_name?.trim()) {
                        errs.source_client_name = ['Name is required']
                    }
                    if (!form.value.source_client_phone) {
                        errs.source_client_phone = ['Phone is required']
                    } else if (!isNonEmptyPhoneValid(form.value.source_client_phone)) {
                        errs.source_client_phone = ['Enter a valid phone number']
                    }
                    if (Object.keys(errs).length) {
                        validationErrors.value = errs
                        $showNotification('Please fix the referral fields', 'warning')
                        return false
                    }
                }
            }
            
            // Link is saved on the lead (website), never as a comment.
            form.value.website = normalizeLink(form.value.website)
            if (form.value.website && !isValidLink(form.value.website)) {
                validationErrors.value.website = ['Enter a valid link, e.g. https://www.bayut.com/...']
                $showNotification('The link is not valid', 'warning')
                return false
            }

            const payload = {
                ...form.value,
                responsible_person_id: form.value.responsible_person_id,
                stage_id: form.value.stage_id
            }
            if (!payload.website) delete payload.website
            const conversionDealName = isFieldRequired('deal_name') ? String(form.value.deal_name || '').trim() : ''
            if (conversionDealName) payload.deal_name = conversionDealName
            else delete payload.deal_name
            // The leads column is why_lost_lead — "lost_reason" alone was dropped by the API,
            // so a lead created straight into Lost never kept its reason.
            payload.why_lost_lead = form.value.lost_reason || null
            delete payload.lost_reason
            if (canUseReferral.value && form.value.lead_source === 'referral') {
                    payload.referral_type = form.value.referral_type
                    payload.source_client_name = form.value.source_client_name
                    payload.source_client_phone = form.value.source_client_phone
                    if (form.value.referral_type === 'existing') {
                        payload.source_client_id = selectedExistingClient.value.id
                    }
                } else {
                    delete payload.referral_type
                    delete payload.source_client_name
                    delete payload.source_client_phone
                }
          
            const response = await api.post('/leads', payload)
            
            console.log('✅ Lead created successfully:', response.data)
            
            // Success: close modal, reset form, and emit the created lead so the
            // parent can insert it into the board locally (no refetch/refresh)
            leadDraft.runPaused(() => resetForm())
            leadDraft.acceptCurrent()
            allowCreateHide.value = true
            show.value = false

            console.log('📤 Emitting lead-created event to parent')
            const created = response.data?.data || response.data || {}
            const meta = response.data?.meta || {}
            const mergedIds = meta.auto_merged_lead_ids || created.auto_merged_lead_ids || []
            emit('lead-created', {
                ...created,
                // Created "into" Converted: the server put it in the first stage; the board
                // opens the deal-type picker and the conversion moves it to Converted.
                pending_conversion: !!created.pending_conversion,
                ...(created.pending_conversion ? { deal_name: conversionDealName } : {}),
                auto_merged_lead_ids: mergedIds,
                auto_merge_primary_id: meta.auto_merge_primary_id
                    ?? created.auto_merge_primary_id
                    ?? created?.id
                    ?? null,
                auto_merge_primary_stage_id: meta.auto_merge_primary_stage_id
                    ?? created.auto_merge_primary_stage_id
                    ?? created?.stage_id
                    ?? null,
            })
            
            // Show success notification
            $showNotification('Lead created successfully!', 'success')
            return true
            
        } catch (error) {
            // Error: show error message, don't close modal, don't reset form
            console.error('❌ Error creating lead:', error)
            
            // Check if it's a validation error (422 status)
            if (error.response && error.response.status === 422) {
                // Laravel validation errors format: { field: ["error message"] }
                const errors = error.response.data.errors || error.response.data
                validationErrors.value = errors
                
                errorMessage.value = 'Please fix the validation errors below.'
                $showNotification('Please check the form for errors', 'warning')
            } else {
                // General error
                errorMessage.value = error.response?.data?.message || 'Failed to create lead. Please try again.'
                $showNotification(errorMessage.value, 'error')
            }
            return false
        } finally {
            isSubmitting.value = false
        }
    }
    
    // Clear a required-field error as soon as it's filled (or no longer required, e.g. stage changed).
    watch([form, currentStageOrder], () => {
        Object.keys(requiredFieldMessages).forEach(f => {
            if (validationErrors.value[f] && (!isFieldRequired(f) || !isEmptyValue(form.value[f]))) {
                delete validationErrors.value[f]
            }
        })
    }, { deep: true })

    // Notification helper
    const $showNotification = (message, type = 'info') => {
        if (window.$showNotification) {
            window.$showNotification(message, type)
        } else {
            console.log(`${type}: ${message}`)
        }
    }
    // Old "Add Custom Field" toggle replaced by the Additional fields builder.
    </script>
    
    <style scoped>
    .create-lead-modal-content {
        background: #fff;
        border-radius: 12px;
    }

    .lead-draft-status {
        margin-bottom: 8px;
        color: #64748b;
        font-family: Montserrat, sans-serif;
        font-size: 12px;
        line-height: 1.4;
    }

    .create-lead-body {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 280px;
        gap: 8px;
        align-items: start;
    }

    .create-lead-modal-content.p-3 {
        padding: 8px 10px 6px !important;
    }

    .lead-campaign-preview {
        position: sticky;
        top: 8px;
        min-width: 0;
        align-self: start;
    }

    @media (min-width: 992px) {
        .create-lead-modal-content {
            display: flex;
            flex-direction: column;
            max-height: calc(100dvh - 40px);
        }

        .create-lead-body {
            min-height: 0;
        }

        .form-scroll-area {
            max-height: min(72vh, 740px);
            overflow-y: auto;
        }
    }

    .lead-preview-card {
        padding: 12px;
        color: #1e293b;
        background: #ffffff;
        border: 1px solid rgba(30, 27, 46, 0.14);
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(30, 27, 46, 0.08);
        font-family: Montserrat, sans-serif;
    }

    .lead-preview-card__title {
        margin: 0 0 12px;
        color: #1a1528;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: -0.2px;
        line-height: 1.3;
        word-break: break-word;
    }

    .lead-preview-card__title.is-empty {
        color: #8b8798;
        font-weight: 600;
    }

    .lead-preview-card__row {
        margin-bottom: 8px;
        animation: lead-preview-in 180ms cubic-bezier(0.2, 0.7, 0.2, 1);
    }

    .lead-preview-card__row span {
        display: block;
        margin-bottom: 2px;
        color: #8b8798;
        font-size: 10px;
        font-weight: 500;
    }

    .lead-preview-card__row strong {
        display: block;
        color: #353535;
        font-size: 11px;
        font-weight: 500;
        line-height: 1.35;
        word-break: break-word;
    }

    @keyframes lead-preview-in {
        from {
            opacity: 0;
            transform: translateY(4px);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }

    @media (max-width: 991px) {
        .create-lead-body {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .form-scroll-area {
            order: 1;
        }

        .lead-campaign-preview {
            order: 2;
            position: static;
            flex: 0 0 auto;
            width: 100%;
            max-height: 132px;
            overflow: auto;
            padding: 0 10px 8px;
            z-index: 0;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .lead-preview-card__row {
            animation: none;
        }
    }

    /* Duplicate-phone note under the phone fields (admins only) */
    .phone-dup-note {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        margin-top: 6px;
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #fcd34d;
        background: #fffbeb;
        color: #92400e;
        font-size: 12px;
        line-height: 1.4;
    }

    .phone-dup-note__icon {
        flex-shrink: 0;
        margin-top: 2px;
        font-size: 13px;
    }
    
    .modal-title {
        font-family: Montserrat;
        font-weight: 600;
        font-style: SemiBold;
        font-size: 16px;
        color: #0B0736;
    }
    
    
    /* Form Styles */
    .step-content .row {
        padding: 6px 8px !important;
        margin: 0 !important;
    }
    
    .form-label-custom {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: #5c5366;
        margin-bottom: 3px;
    }
    
    .section-title {
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 0 0 8px;
        padding: 6px 10px;
        background: linear-gradient(90deg, #f7eef9 0%, #fff 68%);
        border-bottom: 1px solid #f3eaf6;
        font-family: Montserrat, sans-serif;
        font-weight: 700;
        font-size: 11px;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--color-primary);
    }

    .section-title::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 1px;
        background: var(--gradient-primary) !important;
        transform: rotate(45deg);
        flex-shrink: 0;
    }

    .section-title > span {
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent !important;
        -webkit-text-fill-color: transparent !important;
    }
    
    .custom-textarea {
        height: auto;
        padding: 12px 15px;
    }
    
    .custom-input, .custom-textarea {
        height: 32px !important;
        border-radius: 8px !important;
        border: 1px solid #eadff0 !important;
        font-size: 12px !important;
        color: #2a2230 !important;
        font-family: 'Montserrat';
        padding: 4px 8px !important;
    }
    
    .custom-textarea {
        height: 64px !important;
        min-height: 64px !important;
        padding: 6px 8px !important;
    }
    
    /* Custom v-select styles to match the image */
    :deep(.custom-v-select) {
        font-family: 'Montserrat';
    }
    
    :deep(.custom-v-select .vs__dropdown-toggle) {
        min-height: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #eadff0;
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
    
    :deep(.custom-v-select .vs__selected) {
        font-size: 13px;
        color: #64748B;
        margin: 0;
        padding: 0;
        white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;
        max-width: 100%;
        min-width: 0;
        display: flex !important;
        align-items: center !important;
        align-self: center !important;
        height: auto !important;
        line-height: 1.35 !important;
        box-sizing: border-box;
        flex: 0 1 auto;
    }
    
    :deep(.custom-v-select .vs__search) {
        font-size: 13px;
        color: #64748B;
        margin: 0;
        padding: 0 4px;
        align-self: center !important;
        height: auto !important;
        min-height: 0 !important;
        line-height: 1.35 !important;
        box-sizing: border-box;
    }

    :deep(.custom-v-select .vs__placeholder) {
        align-self: center !important;
        display: flex !important;
        align-items: center !important;
        height: auto !important;
        margin: 0 !important;
        font-size: 13px;
    }
    
    :deep(.custom-v-select .vs__search::placeholder) {
        color: #64748B;
    }
    
    :deep(.custom-v-select .vs__actions) {
        padding: 0 8px;
        align-self: center !important;
        display: flex !important;
        align-items: center !important;
    }
    
    :deep(.custom-v-select .vs__open-indicator-icon) {
        font-size: 15px;
        color: #cfdbec;
    }
    
    :deep(svg) {
        vertical-align: middle !important;
    }
    
    :deep(.custom-v-select.vs--open) {
        position: relative;
        z-index: 40;
    }

    :deep(.custom-v-select .vs__dropdown-menu) {
        border: 1px solid #E2E8F0;
        background: #fff;
        box-shadow: 0px 10px 30px rgba(0, 0, 0, 0.1);
        padding: 0;
        margin-top: 5px;
        z-index: 13000;
    }
    
    :deep(.custom-v-select .vs__dropdown-option) {
        padding: 5px 10px;
        /* border-radius: 0px 0px 8px 8px; */
        font-size: 14px;
        color: #475569;
        transition: all 0.2s;
    }
    
    :deep(.custom-v-select .vs__dropdown-option--highlight) {
        background: var(--gradient-primary) !important;
        color: #ffffff !important;
    }

    :deep(.custom-v-select .vs__dropdown-option--selected) {
        background: var(--gradient-primary) !important;
        color: #ffffff !important;
    }

    /* Inline v-select for input groups */
    :deep(.custom-v-select-inline) {
        width: 100px;
        min-width: 100px;
        position: relative;
    }
    
    :deep(.custom-v-select-inline .vs__dropdown-toggle) {
        height: 42px !important;
        min-height: 42px !important;
        border: none !important;
        border-left: 1px solid #E2E8F0 !important;
        border-radius: 0 8px 8px 0 !important;
        padding: 0 !important;
        background: #fff !important;
        display: flex !important;
        align-items: stretch !important;
        cursor: pointer;
        box-sizing: border-box;
    }
    
    :deep(.custom-v-select-inline .vs__selected-options) {
        padding: 0 0 0 8px !important;
        margin: 0 !important;
        flex-basis: auto !important;
        flex-grow: 1;
        display: flex !important;
        align-items: stretch !important;
        align-self: stretch !important;
        height: 100% !important;
        overflow: hidden;
        max-width: calc(100% - 30px);
        min-width: 0;
    }
    
    :deep(.custom-v-select-inline .vs__selected) {
        color: #64748B !important;
        font-size: 13px !important;
        margin: 0 !important;
        padding: 0 !important;
        position: static !important;
        line-height: 1.25 !important;
        background: transparent !important;
        border: none !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: flex !important;
        align-items: center !important;
        align-self: stretch !important;
        height: 100% !important;
        min-width: 0;
        flex: 0 1 auto;
    }
    
    :deep(.custom-v-select-inline .vs__actions) {
        padding: 0 8px 0 4px !important;
        margin: 0 !important;
        display: flex;
        align-items: center;
        cursor: pointer;
    }
    
    :deep(.custom-v-select-inline .vs__search) {
        display: none !important;
    }
    
    :deep(.custom-v-select-inline .vs__dropdown-menu) {
        width: 150px !important;
        min-width: 150px !important;
        left: auto !important;
        right: 0 !important;
        /* border-radius: 12px; */
        border: 1px solid #E2E8F0;
        box-shadow: 0px 10px 30px rgba(0, 0, 0, 0.1);
        padding: 0px;
        margin-top: 5px;
        z-index: 9999 !important;
        position: absolute !important;
    }
    
    :deep(.custom-v-select-inline .vs__dropdown-option) {
        /* padding: 10px 15px; */
        /* border-radius: 8px; */
        font-size: 14px;
        color: #475569;
        transition: all 0.2s;
        margin: 1px;
    }
    
    :deep(.custom-v-select-inline .vs__dropdown-option--highlight) {
        background: var(--gradient-primary) !important;
        color: #ffffff !important;
    }

    :deep(.custom-v-select-inline .vs__dropdown-option--selected) {
        background: var(--gradient-primary) !important;
        color: #ffffff !important;
    }
    
    :deep(.custom-v-select-inline .vs__open-indicator) {
        cursor: pointer;
        pointer-events: auto;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    :deep(.custom-v-select-inline .vs__open-indicator > span) {
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    :deep(.custom-v-select-inline .vs__open-indicator-icon) {
        font-size: 16px;
        color: #64748B;
    }
    
    .custom-input::placeholder, .custom-textarea::placeholder {
        color: #64748B !important;
        opacity: 1;
        font-size: 13px !important;
        font-family: 'Montserrat';
    }
    
    .input-group-custom {
        display: flex;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        overflow: visible;
        align-items: stretch;
        position: relative;
    }
    
    .currency-pill {
        min-width: 72px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 10px;
        border-left: 1px solid #E2E8F0;
        color: #64748B;
        font-size: 13px;
        font-family: 'Montserrat';
        background: #fff;
        border-radius: 0 8px 8px 0;
    }
    
    .input-group-custom .custom-input {
        border: none !important;
        flex-grow: 1 !important;
        border-radius: 8px 0 0 8px !important;
        padding: 0 8px !important;
    }
    
    .budget-field-wrap {
        position: relative;
        overflow: visible;
    }
    
    .custom-date-trigger {
        width: 100%;
        height: 42px;
        border-radius: 10px;
        border: 1px solid #E2E8F0;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 12px;
        font-size: 13px;
        color: #64748B;
        font-family: 'Montserrat';
    }
    
    .custom-date-trigger:hover {
        border-color: #cbd5e1;
    }
    
    .budget-dropdown--inline {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        width: 100%;
        min-width: 220px;
        z-index: 60;
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        box-shadow: 0 10px 24px rgba(2, 6, 23, 0.12);
        padding: 10px;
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
    
    .modal-footer-custom {
        border-top: 1px solid #f3eaf6;
        padding: 8px 10px;
    }
    
    .alert {
        border-radius: 10px;
        padding: 12px 16px;
        font-size: 13px;
        font-family: 'Montserrat';
    }
    
    .alert-danger {
        background-color: #FEE2E2;
        border: 1px solid #FCA5A5;
        color: #991B1B;
    }
    
    .contact-details-card,
    .additional-fields-card {
        background: #ffffff;
        border: 1px solid #efe4f3;
        border-radius: 10px;
        padding: 0 0 8px !important;
        margin: 0;
        box-shadow: 0 1px 0 rgba(var(--color-primary-rgb), 0.04);
        overflow: visible;
    }

    .contact-details-card > .d-flex {
        display: grid !important;
        gap: 8px 10px !important;
        align-items: start !important;
        padding: 0 10px;
        margin-bottom: 8px !important;
    }

    .contact-details-card > .d-flex:first-of-type {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .contact-details-card > .d-flex:last-of-type {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .contact-details-card .col {
        width: auto;
        max-width: none;
        flex: none;
        padding: 0;
    }
    .client-requirements-grid {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    .step-content .row.client-requirements-grid {
        padding-top: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        padding-bottom: 0 !important;
    }
    .additional-fields-card .col-md-4,
    .additional-fields-card .col-md-12 {
        padding-top: 0 !important;
        padding-left: 6px !important;
        padding-right: 6px !important;
    }

    .client-requirements-grid {
        padding: 0 4px !important;
    }
    .additional-checklist {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin-top: 8px;
        margin-bottom: 10px;
    }
    
    .additional-check {
        border: 1px solid #E2E8F0;
        background: #fff;
        border-radius: 10px;
        padding: 10px;
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        transition: all 0.2s;
        font-family: 'Montserrat';
    }
    
    .additional-check:hover {
        background: #F8FAFC;
        border-color: #CBD5E1;
    }
    
    .additional-check.active {
        background: #F1F5FF;
        border-color: #3B82F6;
        box-shadow: 0 1px 0 rgba(59, 130, 246, 0.10);
    }
    
    .additional-check.active .additional-check-label {
        color: #0F172A;
    }
    
    .additional-check.active .required-pill {
        background: #EFF6FF;
        border-color: #BFDBFE;
    }
    
    .additional-check.disabled {
        opacity: 0.8;
        cursor: default;
    }
    
    .additional-check-input {
        width: 16px;
        height: 16px;
    }
    
    .additional-check-label {
        font-size: 12px;
        font-weight: 600;
        color: #0B0736;
        flex: 1;
    }
    
    .required-pill {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        border: 1px solid #E2E8F0;
        background: #F8FAFC;
        color: #64748B;
    }
    
    .additional-input-wrap {
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 10px;
        background: #FFFFFF;
        box-shadow: 1px 1px 5px 5px #00000005;
    }
    
    .additional-input-wrap.required {
        border-color: #CBD5E1;
        background: #F8FAFC;
    }
    
    .additional-chip {
        border: 1px solid #E2E8F0;
        background: #fff;
        border-radius: 10px;
        padding: 8px 10px;
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        min-width: 210px;
        font-family: 'Montserrat';
        font-size: 12px;
        color: #0B0736;
        transition: all 0.2s;
    }
    
    .additional-chip:hover {
        background: #F8FAFC;
        border-color: #CBD5E1;
    }
    
    .additional-chip.active {
        border-color: var(--color-primary);
    }
    
    .additional-chip .chip-label {
        font-weight: 600;
    }
    
    .additional-chip .chip-action {
        color: #64748B;
        font-weight: 600;
    }
    
    .add-select {
        min-width: 220px;
    }
    
    @media (max-width: 768px) {
        .additional-checklist {
            grid-template-columns: 1fr;
        }
    }
    
    .selected-fields-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
    }
    
    .selected-pill {
        border: 1px solid #E2E8F0;
        background: #fff;
        border-radius: 999px;
        padding: 6px 10px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: 'Montserrat';
        font-size: 12px;
        color: #0B0736;
    }
    
    .selected-pill-label {
        font-weight: 600;
    }
    
    .selected-pill-x {
        width: 22px;
        height: 22px;
        border-radius: 999px;
        border: 1px solid #E2E8F0;
        background: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #64748B;
        font-size: 16px;
        line-height: 1;
    }
    
    .selected-pill-x:hover {
        background: #F8FAFC;
        border-color: #CBD5E1;
    }
    
    .add-more-panel {
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        background: #fff;
        padding: 10px;
    }
    
    .add-more-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
    }
    
    .add-more-title {
        font-weight: 700;
        font-size: 12px;
        color: #0B0736;
        font-family: 'Montserrat';
    }
    
    .add-more-subtitle {
        font-size: 12px;
        color: #64748B;
        font-family: 'Montserrat';
        margin-top: 2px;
    }
    
    .add-more-list {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        padding: 6px 0 10px 0;
    }
    
    .add-more-item {
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 8px 10px;
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        background: #fff;
    }
    
    .add-more-item:hover {
        background: #F8FAFC;
        border-color: #CBD5E1;
    }
    
    .add-more-checkbox {
        width: 16px;
        height: 16px;
    }
    
    .add-more-label {
        font-size: 12px;
        font-weight: 600;
        color: #0B0736;
        font-family: 'Montserrat';
    }
    
    .add-more-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
    }
    
    @media (max-width: 768px) {
        .add-more-list {
            grid-template-columns: 1fr;
        }
    }
    
    /* Footer Buttons */
    .btn-prev {
        background: var(--gradient-primary) !important;
        border: none;
        padding: 10px 20px;
        border-radius: 100px;
        font-size: 14px;
        color: #ffffff !important;
        font-weight: 400;
        display: flex;
        align-items: center;
        cursor: pointer;
    }
    
    .btn-prev:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        background: #F4F4F4;
    }
    
    .btn-clear {
        background: #F4F4F4;
        border: none;
        padding: 10px 25px;
        border-radius: 100px;
        font-size: 14px;
        color: #0B0736;
        cursor: pointer;
    }
    
    .btn-clear:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    .btn-next-step {
        background: var(--gradient-primary) !important;
        border: none;
        padding: 10px 20px;
        border-radius: 100px;
        font-size: 14px;
        color: #ffffff !important;
        font-weight: 400;
        display: flex;
        align-items: center;
        cursor: pointer;
        transition: background 0.2s;
    }
    
    .btn-next-step:hover:not(:disabled) {
        background: #0f172a;
    }
    
    .btn-next-step:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    
    /* Validation Error Styles */
    .custom-input.is-invalid,
    .custom-textarea.is-invalid {
        border-color: #DC2626 !important;
        background-color: #FEF2F2 !important;
    }
    
    .custom-input.is-invalid:focus,
    .custom-textarea.is-invalid:focus {
        border-color: #DC2626 !important;
        box-shadow: 0 0 0 0.2rem rgba(220, 38, 38, 0.1) !important;
    }
    
    .invalid-feedback {
        font-size: 12px;
        color: #DC2626;
        margin-top: 4px;
        font-family: 'Montserrat';
    }
    
    /* V-Select Validation Styles */
    :deep(.custom-v-select.is-invalid-select .vs__dropdown-toggle) {
        border-color: #DC2626 !important;
        background-color: #FEF2F2 !important;
    }
    
    :deep(.custom-v-select-inline.is-invalid-select .vs__dropdown-toggle) {
        border-left-color: #DC2626 !important;
        background-color: #FEF2F2 !important;
    }
    
    .input-group-custom.is-invalid-group {
        border-color: #DC2626 !important;
    }

    .budget-field-wrap.is-invalid-group .custom-date-trigger {
        border-color: #DC2626 !important;
        background-color: #FEF2F2 !important;
    }
    
    .input-group-custom.is-invalid-group .custom-input {
        background-color: #FEF2F2 !important;
    }
    
    </style>
    <style>
        .modal-dialog {
            z-index: 1060 !important;
        }
        .modal-content {
            border-radius: 16px !important;
            border: none !important;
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

    .custom-v-select .vs__dropdown-option--highlight .location-option-name,
    .custom-v-select .vs__dropdown-option--selected .location-option-name,
    .custom-v-select .vs__dropdown-option--highlight .location-option-subtitle,
    .custom-v-select .vs__dropdown-option--selected .location-option-subtitle,
    .custom-v-select .vs__dropdown-option--highlight .location-option-icon,
    .custom-v-select .vs__dropdown-option--selected .location-option-icon {
      color: #fff !important;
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
    
    @media (max-width: 768px) {
      .step-content .row,
      .create-lead-modal-content .step-content .row {
        padding: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
      }
      .kanban-mobile-fullscreen-modal {
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        height: 100dvh !important;
      }
      .kanban-mobile-fullscreen-modal .modal-content {
        height: 100dvh !important;
        border-radius: 0 !important;
      }
      .kanban-mobile-fullscreen-modal .modal-body {
        height: 100dvh !important;
        padding: 0 !important;
      }
      .create-lead-modal-content {
        height: 100dvh;
        max-height: 100dvh;
        border-radius: 0 !important;
        padding: calc(8px + env(safe-area-inset-top, 0px)) 0 0 !important;
        display: flex;
        flex-direction: column;
        background: #f8fbff;
        overflow: hidden;
      }
      .create-lead-body {
        flex: 1 1 auto;
        min-height: 0;
      }
      .create-lead-modal-top {
        flex-shrink: 0;
        position: sticky;
        top: 0;
        z-index: 6;
        background: #f8fbff;
        padding: 0 10px 10px;
      }
      :deep(.header-modal-wrapper) {
        position: relative;
        top: auto;
        z-index: 1;
        margin: 0 !important;
        padding: 8px 12px 10px !important;
        background: #f8fbff;
        border-bottom: none !important;
      }
      :deep(.header-close-btn-top) {
        position: relative !important;
        top: auto !important;
        right: auto !important;
        width: 34px !important;
        height: 34px !important;
        border-radius: 50% !important;
        border: 2px solid #ffffff !important;
        background: var(--gradient-primary) !important;
        color: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.22), 0 8px 16px rgba(var(--color-primary-hover-rgb), 0.28) !important;
        z-index: 2 !important;
        margin-bottom: 0 !important;
      }
      :deep(.header-close-btn-top iconify-icon),
      :deep(.header-close-btn-top svg) {
        color: #ffffff !important;
      }
      :deep(.header-modal-title) {
        font-size: 17px !important;
        font-weight: 700 !important;
      }
      .form-scroll-area {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 12px;
      }
      .modal-header-custom {
        background: #fff;
        border-radius: 14px;
        padding: 10px 14px !important;
        margin-bottom: 10px;
      }
      :deep(.stage-selector-wrapper) {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #eef2f7;
        margin: 0 0 8px;
        padding: 10px 8px;
        overflow: visible;
      }
      :deep(.stage-selector-wrapper .stage-container) {
        overflow-y: visible;
        padding-top: 2px;
        padding-bottom: 4px;
      }
      :deep(.stage-selector-wrapper .stage-pill) {
        min-height: 34px;
        align-items: center;
      }
      :deep(.stage-selector-wrapper .stage-text) {
        font-size: 11px !important;
        line-height: 1.3;
      }
      .form-card,
      .contact-details-card,
      .additional-fields-card {
        border-radius: 14px !important;
        border: 1px solid #eef2f7 !important;
        box-shadow: 0 2px 8px rgba(2, 6, 23, 0.04) !important;
        padding: 12px !important;
        margin-bottom: 10px;
      }
      .section-title {
        font-size: 16px !important;
        font-weight: 700 !important;
      }
      .form-label-custom {
        font-size: 14px !important;
        font-weight: 500 !important;
        margin-bottom: 6px !important;
        color: #0f172a !important;
      }
      .step-content .row > [class*="col-"] {
        width: 100% !important;
        max-width: 100% !important;
        flex: 0 0 100% !important;
      }
      .custom-input,
      .custom-textarea,
      .custom-date-trigger,
      .input-group-custom,
      .budget-field-wrap {
        width: 100% !important;
      }
      :deep(.custom-v-select),
      :deep(.custom-v-select-inline),
      :deep(.custom-v-select .vs__dropdown-toggle),
      :deep(.custom-v-select-inline .vs__dropdown-toggle) {
        width: 100% !important;
        max-width: 100% !important;
      }
      .custom-input,
      .custom-textarea,
      .custom-date-trigger,
      :deep(.custom-v-select .vs__dropdown-toggle) {
        height: 46px !important;
        min-height: 46px !important;
        border-radius: 12px !important;
        font-size: 16px !important;
      }
      .custom-input::placeholder,
      .custom-textarea::placeholder,
      :deep(.custom-v-select .vs__search::placeholder) {
        font-size: 16px !important;
        color: #9aa6b2 !important;
      }
      :deep(.custom-v-select .vs__selected),
      :deep(.custom-v-select .vs__search) {
        font-size: 16px !important;
        line-height: 1.2 !important;
      }
      :deep(.vue-tel-input) {
        display: flex !important;
        width: 100% !important;
      }
      :deep(.vti__input) {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        width: 1% !important;
        font-size: 16px !important;
      }
      .modal-footer-custom {
        position: relative;
        bottom: auto;
        left: 0;
        right: 0;
        flex-shrink: 0;
        background: #fff;
        border-top: 1px solid #edf2f7;
        padding: 12px 14px calc(12px + env(safe-area-inset-bottom, 0px));
        z-index: 6;
      }
      .modal-footer-actions--mobile {
        justify-content: stretch !important;
      }
      .modal-footer-actions--mobile .btn-clear,
      .modal-footer-actions--mobile .btn-next-step {
        flex: 1 1 0;
        min-width: 0;
      }
      .btn-cancel-mobile {
        background: #fff !important;
        border: 1px solid #d1d9e6 !important;
        color: #0b0736 !important;
      }
      .btn-clear,
      .btn-next-step {
        height: 44px !important;
        min-width: 122px;
        font-size: 15px !important;
        font-weight: 600 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
      }
      .contact-details-card > .d-flex,
      .contact-details-card > .d-flex:first-of-type,
      .contact-details-card > .d-flex:last-of-type {
        display: grid !important;
        grid-template-columns: 1fr !important;
      }
      .contact-details-card .col {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        flex: 0 0 100%;
      }
      .additional-checklist {
        grid-template-columns: 1fr;
      }
    }
    
    /* Self Lead Client Card Styles */
.self-lead-client-card {
    background: #F0F9FF;
    border: 1px solid #BAE6FD;
    border-radius: 10px;
    padding: 16px;
    margin-top: 8px;
}

.self-lead-client-card .section-title {
    color: #0369A1;
}

.referral-panel {
    margin-top: 4px;
    padding: 12px;
    border-radius: 14px;
    background: #ffffff;
    border: 1px solid #eadff3;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
}

.referral-panel__head {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.referral-panel__icon {
    width: 32px;
    height: 32px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #f6f0fa;
    color: var(--color-primary);
    font-size: 16px;
}

.referral-panel__title {
    font-family: Montserrat, Inter, system-ui, sans-serif;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.2;
    color: #0B0736;
}

.referral-panel__hint {
    margin-top: 1px;
    font-size: 12px;
    line-height: 1.3;
    color: #64748b;
}

.referral-types {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}

.referral-types.is-invalid .referral-type {
    border-color: #f87171;
}

.referral-type {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 40px;
    padding: 0 12px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #334155;
    font-family: Montserrat, Inter, system-ui, sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.referral-type iconify-icon {
    font-size: 15px;
}

.referral-type.is-active {
    background: #f6f0fa;
    border-color: var(--color-primary);
    color: #5b2d6e;
    box-shadow: inset 0 0 0 1px var(--color-primary);
}

.referral-fields {
    margin-top: 12px;
}

.referral-search.is-invalid .referral-search__box {
    border-color: #f87171;
}

.referral-search__box {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 42px;
    padding: 0 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
}

.referral-search__box:focus-within {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.12);
}

.referral-search__icon {
    color: #94a3b8;
    font-size: 16px;
    flex-shrink: 0;
}

.referral-search__input {
    flex: 1;
    min-width: 0;
    height: 100%;
    border: 0;
    outline: none;
    background: transparent;
    font-family: Montserrat, Inter, system-ui, sans-serif;
    font-size: 13px;
    color: #0B0736;
}

.referral-search__input::placeholder {
    color: #94a3b8;
}

.referral-search__loading,
.referral-search__status {
    margin: 6px 2px 0;
    font-size: 12px;
    line-height: 1.4;
    color: #64748b;
}

.referral-search__loading {
    margin: 0;
    color: var(--color-primary);
    font-weight: 600;
}

.referral-results {
    margin-top: 6px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
}

.referral-result {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 12px;
    border: 0;
    border-bottom: 1px solid #f1f5f9;
    background: #fff;
    cursor: pointer;
    text-align: left;
}

.referral-result:last-child {
    border-bottom: 0;
}

.referral-result:hover {
    background: #faf7fc;
}

.referral-result__name {
    font-size: 13px;
    font-weight: 600;
    color: #0B0736;
}

.referral-result__phone {
    font-size: 12px;
    color: #64748b;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.referral-picked {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 42px;
    padding: 8px 10px;
    border-radius: 10px;
    border: 1px solid #eadff3;
    background: #faf7fc;
}

.referral-picked__avatar {
    width: 32px;
    height: 32px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    font-size: 11px;
    font-weight: 700;
}

.referral-picked__meta {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 1px;
}

.referral-picked__meta strong {
    font-size: 13px;
    color: #0B0736;
    line-height: 1.2;
}

.referral-picked__meta span {
    font-size: 12px;
    color: #64748b;
    line-height: 1.2;
}

.referral-picked__clear {
    margin-left: auto;
    border: 0;
    background: transparent;
    color: var(--color-primary);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    padding: 4px 6px;
}

.referral-other-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 12px;
}

.referral-other-grid :deep(.crm-phone-input),
.referral-other-grid :deep(.vue-tel-input) {
    width: 100%;
}

@media (max-width: 768px) {
    .self-lead-client-card .row {
        flex-direction: column;
    }
    .referral-types,
    .referral-other-grid {
        grid-template-columns: 1fr;
    }
}
    </style>

    <style>
    @media (min-width: 992px) {
        #create-lead-modal .create-lead-dialog {
            max-width: min(1180px, calc(100vw - 24px));
            width: calc(100% - 24px);
        }
    }

    body > .vs__dropdown-menu {
        z-index: 13000 !important;
        background: #fff;
    }
    .phone-dup-note__body {
        min-width: 0;
    }

    .phone-dup-note__list {
        margin: 4px 0 0;
        padding-left: 16px;
        list-style: disc;
    }

    .phone-dup-note__list li {
        word-break: break-word;
    }

    .phone-dup-note__more {
        display: block;
        margin-top: 2px;
        font-weight: 600;
    }
    </style>
    

<template>
  <template v-if="!deal">
    <div class="col-12 text-muted text-center py-5">No deal data</div>
  </template>
  <template v-else>
    <div class="col-12">
      <div class="view-card p-3 radius-12 mb-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="info-label mb-1">Completeness Status</div>
            <div class="info-value mb-0" :class="missingSummary.loading ? 'text-muted' : (missingSummary.count ? 'text-warning' : 'text-success')">
              {{ missingSummary.loading ? 'Checking…' : (missingSummary.count ? 'Incomplete' : 'Complete') }}
            </div>
          </div>
          <div class="text-end">
            <div class="info-label mb-1">Missing Fields</div>
            <div class="info-value mb-0">{{ missingSummary.count }}</div>
          </div>
        </div>
        <div v-if="missingSummary.count" class="small text-muted mt-2">
          {{ missingSummary.labels.join(' • ') }}
        </div>
      </div>
    </div>

    <!-- Deal Information (from card) -->
    <!-- <div class="col-12" v-if="deal.createdBy || deal.source ">
      
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'deal_information' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Deal Information</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('deal_information')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('deal_information')"
          :model-value="inlineEditData"
          section-key="deal_information"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <div v-else class="row g-3">
           <div class="col-md-6" v-if="deal.deal_name">
            <div class="info-group">
              <label class="info-label">Deal Name</label>
              <p class="info-value mb-0">{{ deal.deal_name }}</p>
            </div>
          </div>
         
          <div class="col-md-6" v-if="deal.createdBy">
            <div class="info-group">
              <label class="info-label">Created By</label>
              <p class="info-value mb-0">{{ deal.createdBy }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="deal.source">
            <div class="info-group">
              <label class="info-label">Source</label>
              <p class="info-value mb-0">{{ deal.source }}</p>
            </div>
          </div>
        </div>
      </div>
    </div> -->

    <!-- Buyer Details -->
    <div class="col-12">
       <!-- ✅ Stage Dates Section -->
    <div class="col-12">
      <div class="view-card p-3 radius-12 mb-3" :class="{ 'section-highlight': activeEditSection === 'stage_dates' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Stage Dates</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('stage_dates')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        
        <InlineSectionEditor
          v-if="isEditingSection('stage_dates')"
          :model-value="inlineEditData"
          section-key="stage_dates"
          :deal-type="deal?.deal_type || 'secondary'"
          :deal="deal" 
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        
        <div v-else>
          <div v-if="stageDates.length > 0" class="row g-2">
            <div 
              v-for="date in stageDates" 
              :key="date.key"
              class="col-md-4 "
            >
            <!--  :class="date.class" -->
              <div class="stage-date-display">
                <div class="stage-date-label">{{ date.label }}</div>
                <div class="stage-date-value">
                  <iconify-icon :icon="date.icon" class="me-1" width="16"></iconify-icon>
                  {{ date.value }}
                </div>
              </div>
            </div>
          </div>
          <div v-else class="text-muted text-center py-3">
            <iconify-icon icon="lucide:calendar" class="me-1"></iconify-icon>
            No stage dates available yet
          </div>
        </div>
      </div>
    </div>

      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'buyer_details' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Buyer Details</h6>
          <div class="d-flex align-items-center gap-2">
            <button
              v-if="deal.id && !hasSharedBuyer && !isEditingSection('shared_buyer_details')"
              type="button"
              class="btn-add-property-sm"
              title="Add a joint buyer to this deal"
              @click="requestEdit('shared_buyer_details')"
            >
              <iconify-icon icon="lucide:user-plus" /> Add Joint Buyer
            </button>
            <button type="button" class="section-edit-btn" @click="requestEdit('buyer_details')">
              <iconify-icon icon="lucide:pencil" />
            </button>
          </div>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('buyer_details')"
          :model-value="inlineEditData"
          section-key="buyer_details"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <div v-else class="row g-3">
          
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Buyer First Name</label>
              <p class="info-value mb-0">{{ val(buyer.first_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Buyer Last Name</label>
              <p class="info-value mb-0">{{ val(buyer.last_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Buyer Date Of Birth</label>
              <p class="info-value mb-0">{{ val(buyer.dob) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Buyer Phone Number</label>
              <p class="info-value mb-0">{{ val(buyer.phone) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Buyer Email</label>
              <p class="info-value mb-0">{{ val(buyer.email) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Buyer Nationality</label>
              <p class="info-value mb-0">{{ val(buyer.nationality) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Buyer Residency Status</label>
              <p class="info-value mb-0">{{ val(buyer.residency_status) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="buyer.city">
            <div class="info-group">
              <label class="info-label">Buyer City Of Residence</label>
              <p class="info-value mb-0">{{ val(buyer.city) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="buyer.country">
            <div class="info-group">
              <label class="info-label">Buyer Country Of Residence</label>
              <p class="info-value mb-0">{{ val(buyer.country) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Buyer Language</label>
              <p class="info-value mb-0">{{ formatLanguageSelection(buyer.language) }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Buyer Documents -->
    <div class="col-12">
      
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'buyer_documents' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Buyer Documents</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('buyer_documents')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('buyer_documents')"
          :model-value="inlineEditData"
          section-key="buyer_documents"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <DealDocumentsReadonly v-else :documents="buyerDocuments" />
      </div>
    </div>

    <!-- Joint Buyer Details (one per deal) — same as primary deals -->
    <div class="col-12" v-if="hasSharedBuyer || isEditingSection('shared_buyer_details')">
      <div ref="sharedBuyerSectionEl" class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'shared_buyer_details' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Joint Buyer Details</h6>
          <button v-if="hasSharedBuyer" type="button" class="section-edit-btn" @click="requestEdit('shared_buyer_details')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('shared_buyer_details')"
          :model-value="inlineEditData"
          section-key="shared_buyer_details"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <div v-else class="row g-3">
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Joint Buyer First Name</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.first_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Joint Buyer Last Name</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.last_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Joint Buyer Date Of Birth</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.date_of_birth) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Joint Buyer Phone Number</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.phone) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Joint Buyer Email</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.email) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Joint Buyer Nationality</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.nationality) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Joint Buyer Residency Status</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.residency_status) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="sharedBuyer.city">
            <div class="info-group">
              <label class="info-label">Joint Buyer City Of Residence</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.city) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="sharedBuyer.country">
            <div class="info-group">
              <label class="info-label">Joint Buyer Country Of Residence</label>
              <p class="info-value mb-0">{{ val(sharedBuyer.country) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Joint Buyer Language</label>
              <p class="info-value mb-0">{{ formatLanguageSelection(sharedBuyer.language) }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Joint Buyer Documents -->
    <div class="col-12" v-if="hasSharedBuyer">
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'shared_buyer_documents' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Joint Buyer Documents</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('shared_buyer_documents')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('shared_buyer_documents')"
          :model-value="inlineEditData"
          section-key="shared_buyer_documents"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <DealDocumentsReadonly v-else :documents="sharedBuyerDocuments" />
      </div>
    </div>

    <!-- Property Details: toolbar outside cards -->
    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 property-details-toolbar px-1">
        <h6 class="section-title mb-0">Property Details</h6>
        <button
          v-if="deal.id"
          type="button"
          class="btn-add-property-sm"
          title="Add another property"
          @click="openInlineAddProperty"
        >
          <iconify-icon icon="lucide:plus" /> Add Property
        </button>
      </div>

      <template v-if="deal.properties && deal.properties.length > 0">
        <PropertyCardReadonly
          v-for="(property, idx) in deal.properties"
          :key="property.id"
          :property="property"
          :index="idx"
          :deal-id="deal.id"
          :areas="inlineEditLookup.areas || []"
          :property-types="inlineEditLookup.propertyTypes || []"
          :developers="inlineEditLookup.developers || []"
          :selected-stage-name="selectedStageName"
          :selected-stage-order="selectedStageOrder || 0"
          :deal-type="deal?.deal_type || 'secondary'"
          :readonly="false"
          @property-updated="handlePropertyUpdated"
          @refresh-deal="() => emit('refresh-deal')"
        />
      </template>

      <div
        v-else
        class="view-card p-3 radius-12 mb-3"
        :class="{ 'section-highlight': activeEditSection === 'property_details' }"
      >
        <InlineSectionEditor
          v-if="isEditingSection('property_details')"
          :model-value="inlineEditData"
          section-key="property_details"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <template v-else>
          <div class="property-fallback-card-head d-flex justify-content-end mb-2">
            <button
              type="button"
              class="section-edit-btn"
              title="Edit property details"
              @click="requestEdit('property_details')"
            >
              <iconify-icon icon="lucide:pencil" />
            </button>
          </div>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Property Address</label>
              <p class="info-value mb-0">{{ getAreaName() }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Unit No</label>
              <p class="info-value mb-0">{{ val(deal.unit_no) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Unit Size</label>
              <p class="info-value mb-0">{{ val(deal.unit_size) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Property Type</label>
              <p class="info-value mb-0">{{ val(deal.property_type?.name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Bedrooms</label>
              <p class="info-value mb-0">{{ val(deal.bedrooms) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="deal.listing">
            <div class="info-group">
              <label class="info-label">Listing</label>
              <p class="info-value mb-0">{{ deal.listing?.name }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="deal.listing">
            <div class="info-group">
              <label class="info-label">Agent</label>
              <p class="info-value mb-0">{{ deal.listing?.agent }}</p>
            </div>
          </div>
        </div>
        </template>
      </div>

      <div
        v-if="deal.id && showInlineAddProperty"
        ref="inlineAddPropertyEl"
        class="view-card p-3 radius-12 mb-3 property-inline-add-highlight"
      >
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <span class="inline-add-property-title">New property</span>
          <button type="button" class="btn btn-sm btn-link text-secondary text-decoration-none p-0" @click="showInlineAddProperty = false">
            Close
          </button>
        </div>
        <AddPropertyForm
          :deal-id="deal.id"
          :areas="inlineEditLookup.areas || []"
          :property-types="inlineEditLookup.propertyTypes || []"
          :developers="inlineEditLookup.developers || []"
          :selected-stage-name="selectedStageName"
          :selected-stage-order="selectedStageOrder || 0"
          :deal-type="deal?.deal_type || 'secondary'"
          @property-added="onInlinePropertyAdded"
          @cancel="showInlineAddProperty = false"
        />
      </div>
    </div>

    <!-- Seller of a sold-out listing: shared with the listing; hidden from the deal's sales
         agent (seller_hidden), read-only for admins / accountant / listing side. -->
    <div class="col-12" v-if="usesListingSeller">
      <div class="view-card p-3 radius-12">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Seller Details</h6>
        </div>
        <div v-if="deal.seller_hidden && !listingSellers.length" class="seller-locked-note">
          <iconify-icon icon="lucide:lock" class="seller-locked-icon" />
          <span>Seller details and documents are managed by the listing agent.</span>
        </div>
        <div v-else-if="!listingSellers.length" class="seller-locked-note">
          No seller details were saved on the sold listing.
        </div>
        <div v-for="(s, idx) in listingSellers" :key="s.id" :class="{ 'mt-4 pt-3 border-top': idx > 0 }">
          <p v-if="listingSellers.length > 1" class="fw-semibold mb-2">
            {{ s.party_role === 'primary' ? 'Main unit seller' : 'Seller ' + (idx + 1) }}
          </p>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="info-group">
                <label class="info-label">Seller Name</label>
                <p class="info-value mb-0">{{ val([s.first_name, s.last_name].filter(Boolean).join(' ')) }}</p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="info-group">
                <label class="info-label">Seller Phone Number</label>
                <p class="info-value mb-0">{{ val(s.phone) }}</p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="info-group">
                <label class="info-label">Seller Email</label>
                <p class="info-value mb-0">{{ val(s.email) }}</p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="info-group">
                <label class="info-label">Seller Nationality</label>
                <p class="info-value mb-0">{{ val(s.nationality) }}</p>
              </div>
            </div>
            <div class="col-md-6" v-if="s.residency_status">
              <div class="info-group">
                <label class="info-label">Seller Residency Status</label>
                <p class="info-value mb-0">{{ val(s.residency_status) }}</p>
              </div>
            </div>
            <div class="col-md-6" v-if="s.date_of_birth">
              <div class="info-group">
                <label class="info-label">Seller Date Of Birth</label>
                <p class="info-value mb-0">{{ val(s.date_of_birth) }}</p>
              </div>
            </div>
          </div>
          <div class="mt-3">
            <label class="info-label">Seller Documents</label>
            <DealDocumentsReadonly :documents="s.documents || []" />
          </div>
        </div>
        <small v-if="deal.seller_hidden && listingSellers.length" class="d-block text-muted mt-3">
          <span class="seller-locked-note-sm">Some sellers are managed by the listing agent and are not shown.</span>
        </small>
      </div>
    </div>

    <!-- Seller Details -->
    <div class="col-12" v-if="!usesListingSeller">

      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'seller_details' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Seller Details</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('seller_details')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('seller_details')"
          :model-value="inlineEditData"
          section-key="seller_details"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <div v-else class="row g-3">
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Seller First Name</label>
              <p class="info-value mb-0">{{ val(seller.first_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Seller Last Name</label>
              <p class="info-value mb-0">{{ val(seller.last_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Seller Date Of Birth</label>
              <p class="info-value mb-0">{{ val(seller.dob) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Seller Phone Number</label>
              <p class="info-value mb-0">{{ val(seller.phone) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Seller Email</label>
              <p class="info-value mb-0">{{ val(seller.email) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="seller.residency_status">
            <div class="info-group">
              <label class="info-label">Seller Residency Status</label>
              <p class="info-value mb-0">{{ val(seller.residency_status) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="seller.country">
            <div class="info-group">
              <label class="info-label">Seller Country Of Residence</label>
              <p class="info-value mb-0">{{ val(seller.country) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="seller.city">
            <div class="info-group">
              <label class="info-label">Seller City Of Residence</label>
              <p class="info-value mb-0">{{ val(seller.city) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Seller Language</label>
              <p class="info-value mb-0">{{ val(seller.language) }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Seller Documents -->
    <div class="col-12" v-if="!usesListingSeller">
     
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'seller_documents' }">
         <div class="section-head mb-3">
          <h6 class="section-title mb-0">Seller Documents</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('seller_documents')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('seller_documents')"
          :model-value="inlineEditData"
          section-key="seller_documents"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <DealDocumentsReadonly v-else :documents="sellerDocuments" />
      </div>
    </div>

    <!-- Deal Financials -->
    <div class="col-12"  v-if="showFinancialsSection || (deal.deal_total_amount && deal.deal_commission)">
      
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'deal_financials' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Deal Financials</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('deal_financials')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('deal_financials')"
          :model-value="inlineEditData"
          section-key="deal_financials"
          deal-type="secondary"
          :lookup="inlineEditLookup"
          :selected-stage-id="selectedStageId"
          :selected-stage-name="selectedStageName || ''"
          :selected-stage-order="selectedStageOrder || 0"
          :show-errors="inlineEditShowErrors"
          :field-errors="inlineEditFieldErrors"
          :saving="inlineEditSaving"
          :loading="inlineEditLoading"
          :hide-footer-actions="hideInlineEditActions"
          @update:model-value="(v) => emit('update:inline-edit-data', v)"
          @save="emit('inline-edit-save')"
          @cancel="emit('inline-edit-cancel')"
          @search-areas="(v) => emit('search-areas', v)"
          @search-subcommunities="(v) => emit('search-subcommunities', v)"
          @search-projects="(v) => emit('search-projects', v)"
        />
        <div v-else class="row g-3">
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Deal Total Amount</label>
              <p class="info-value mb-0">{{ formatDealAmount(deal.deal_total_amount, deal.currency) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Deal Total Commission %</label>
              <p class="info-value mb-0">{{ formatDealPercent(deal.deal_commission) }}</p>
            </div>
          </div>
          <div v-if="canManageCommissionDistribution" class="col-12">
            <CommissionDistributionReadonly :distribution="deal.commission_distribution" />
          </div>
          <!-- Accounting (won deals; super_admin / view-accountant-page): the block hides itself otherwise. -->
          <div class="col-12">
            <DealAccountingBlock :deal-id="deal.id" :deal-label="deal.deal_number || ''" :stage-name="deal.stage?.name ?? null" />
          </div>
          <!--<div class="col-md-6">-->
          <!--  <div class="info-group">-->
          <!--    <label class="info-label">Agent Share %</label>-->
          <!--    <p class="info-value mb-0">{{ val(deal.agent_share) }}</p>-->
          <!--  </div>-->
          <!--</div>-->
          <!--<div class="col-md-6">-->
          <!--  <div class="info-group">-->
          <!--    <label class="info-label">Company Share %</label>-->
          <!--    <p class="info-value mb-0">{{ val(deal.company_share) }}</p>-->
          <!--  </div>-->
          <!--</div>-->
        </div>
      </div>
    </div>
  </template>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue'
import { dealUnitNo, dealPropertyType } from '@/utils/dealCompleteness'
import { useDealCompleteness } from '@/composables/useDealCompleteness'
import { formatDealAmount, formatDealPercent } from '@/utils/dealMoney'
import DealDocumentsReadonly from './DealDocumentsReadonly.vue'
import InlineSectionEditor from './InlineSectionEditor.vue'
import CommissionDistributionReadonly from './CommissionDistributionReadonly.vue'
import DealAccountingBlock from './DealAccountingBlock.vue'
import { formatLanguageSelection } from '@/composables/useLanguageMultiSelect'
import PropertyCardReadonly from './PropertyCardReadonly.vue'
import AddPropertyForm from './AddPropertyForm.vue'
const props = defineProps({
  deal: { type: Object, default: null },
  showResponsibleSection: { type: Boolean, default: true },
  activeEditSection: { type: String, default: null },
  inlineEditData: { type: Object, default: () => ({}) },
  inlineEditLookup: { type: Object, default: () => ({}) },
  inlineEditShowErrors: { type: Boolean, default: false },
  inlineEditFieldErrors: { type: Object, default: () => ({}) },
  inlineEditSaving: { type: Boolean, default: false },
  inlineEditLoading: { type: Boolean, default: false },
  selectedStageId: { type: [Number, String], default: null },
  selectedStageName: { type: String, default: '' },
  selectedStageOrder: { type: [Number, String], default: 0 },
  hideInlineEditActions: { type: Boolean, default: false },
})
const emit = defineEmits(['edit-section', 'update:inline-edit-data', 'inline-edit-save', 'inline-edit-cancel', 'search-areas', 'search-subcommunities', 'search-projects', 'refresh-deal'])
const showInlineAddProperty = ref(false)
const inlineAddPropertyEl = ref(null)

const canManageCommissionDistribution = computed(() => {
  try {
    const raw = JSON.parse(localStorage.getItem('user') || '{}')
    const roles = (raw?.roles || []).map((r) =>
      String(typeof r === 'string' ? r : r?.name).toLowerCase()
    )
    return roles.includes('super_admin') || roles.includes('admin') || roles.includes('accountant')
  } catch {
    return false
  }
})

function openInlineAddProperty() {
  showInlineAddProperty.value = true
  nextTick(() => {
    inlineAddPropertyEl.value?.scrollIntoView?.({ behavior: 'smooth', block: 'start' })
  })
}

function handlePropertyAdded(newProperty) {
  if (props.deal && props.deal.properties) {
    props.deal.properties.push(newProperty)
  } else if (props.deal) {
    props.deal.properties = [newProperty]
  }
  emit('refresh-deal')
}

function onInlinePropertyAdded(newProperty) {
  handlePropertyAdded(newProperty)
  showInlineAddProperty.value = false
}

function handlePropertyUpdated(updatedProperty) {
  if (!props.deal?.properties?.length || !updatedProperty?.id) return
  const index = props.deal.properties.findIndex(
    (p) => Number(p.id) === Number(updatedProperty.id)
  )
  if (index !== -1) {
    props.deal.properties.splice(index, 1, {
      ...props.deal.properties[index],
      ...updatedProperty
    })
  }
}

function requestEdit(sectionKey) {
  emit('edit-section', sectionKey)
}
function isEditingSection(...keys) {
  return !!props.activeEditSection && keys.includes(props.activeEditSection)
}
function val(v) {
  if (v === null || v === undefined || v === '') return '----'
  return v
}
const buyer = computed(() => {
  const d = props.deal || {}

  if (d.parties) {
    const party = d.parties.find(
      p => p.party_type === 'buyer' && p.party_role === 'primary'
    ) || {}
    // Map backend `date_of_birth` to `dob` for template consumption.
    return { ...party, dob: party.dob || party.date_of_birth || null }
  }

  // fallback
  return {
    first_name: d.buyer_first_name,
    last_name: d.buyer_last_name,
    phone: d.buyer_phone,
    email: d.buyer_email,
    nationality: d.buyer_nationality,
    residency_status: d.buyer_residency_status,
    city: d.buyer_city,
    dob: d.buyer_dob,
    language: d.buyer_language,
  }
})

const seller = computed(() => {
  const d = props.deal || {}

  if (d.parties) {
    const party = d.parties.find(
      p => p.party_type === 'seller' && p.party_role === 'primary'
    ) || {}
    // Map backend `date_of_birth` to `dob` for template consumption.
    return { ...party, dob: party.dob || party.date_of_birth || null }
  }

  return {
    first_name: d.seller_first_name,
    last_name: d.seller_last_name,
    phone: d.seller_phone,
    email: d.seller_email,
    city: d.seller_city,
    country: d.seller_country,
    residency_status: d.seller_residency_status,
    dob: d.seller_dob,
    language: d.seller_language,
  }
})

const buyerDocuments = computed(() => {
  return buyer.value?.documents || []
})

// A deal has at most one shared buyer: the secondary buyer party row (same as primary).
const sharedBuyer = computed(() => {
  const parties = props.deal?.parties || []
  return parties.find(p => p.party_type === 'buyer' && p.party_role === 'secondary') || {}
})
const hasSharedBuyer = computed(() => !!sharedBuyer.value.id)
const sharedBuyerSectionEl = ref(null)
const sharedBuyerDocuments = computed(() => sharedBuyer.value.documents || [])

// "Add Joint Buyer" opens the form below the buyer documents — scroll it into view.
watch(() => props.activeEditSection, (section) => {
  if (section !== 'shared_buyer_details') return
  nextTick(() => {
    sharedBuyerSectionEl.value?.scrollIntoView?.({ behavior: 'smooth', block: 'start' })
  })
})

const sellerDocuments = computed(() => {
  return seller.value?.documents || []
})

// Sellers that came from sold-out listings (primary = main unit's seller first).
const listingSellers = computed(() => {
  const parties = props.deal?.parties || []
  return parties
    .filter(p => p.party_type === 'seller' && p.is_listing_seller)
    .sort((a, b) => (a.party_role === 'primary' ? 0 : 1) - (b.party_role === 'primary' ? 0 : 1))
})
const usesListingSeller = computed(() =>
  !!props.deal?.listing || !!props.deal?.seller_hidden || listingSellers.value.length > 0
)
function tagsDisplay(arr) {
  if (!Array.isArray(arr) || !arr.length) return '----'
  return arr.join(', ')
}



// All stage-required fields up to the current stage, from the backend validator;
// localMissingSummary is only a fallback if that request fails.
const { completeness: missingSummary } = useDealCompleteness(() => props.deal, () => localMissingSummary.value)
const localMissingSummary = computed(() => {
  const d = props.deal || {}

  const checks = [
    [d.deal_name, 'Deal Name'],
    [d.source, 'Source'],
    [dealUnitNo(d), 'Unit No'],
    [dealPropertyType(d), 'Property Type'],

    [buyer.value.first_name, 'Buyer First Name'],
    [buyer.value.last_name, 'Buyer Last Name'],
    [buyer.value.phone, 'Buyer Phone'],
    [buyer.value.email, 'Buyer Email'],

    // Listing seller comes from the sold listing (and may be hidden) — not the deal agent's job.
    ...(usesListingSeller.value ? [] : [
      [seller.value.first_name, 'Seller First Name'],
      [seller.value.last_name, 'Seller Last Name'],
      [seller.value.phone, 'Seller Phone'],
      [seller.value.email, 'Seller Email'],
    ]),
  ]

  const labels = checks
    .filter(([value]) => value === null || value === undefined || value === '')
    .map(([, label]) => label)

  return { count: labels.length, labels }
})
const getAreaName = () => {
  if (props.deal?.area?.name) return props.deal.area.name
  if (props.deal?.area_id && props.inlineEditLookup?.areas) {
    const area = props.inlineEditLookup.areas.find(a => a.id === props.deal.area_id)
    return area?.name || '----'
  }
  return '----'
}

const getDeveloperName = () => {
  if (props.deal?.developer?.name) return props.deal.developer.name
  if (props.deal?.developer_id && props.inlineEditLookup?.developers) {
    const dev = props.inlineEditLookup.developers.find(d => d.id === props.deal.developer_id)
    return dev?.name || '----'
  }
  return '----'
}
const showFinancialsSection = computed(() => {
  const stageName = props.selectedStageName?.toLowerCase() || ''
  
  const stagesToShow = [ 'won', 'deal won']
  const shouldShow = stagesToShow.some(s => stageName.includes(s))
  
  return shouldShow
})
watch(() => props.inlineEditLookup, (newVal) => {
  console.log('🔵 inlineEditLookup changed:', {
    areas: newVal?.areas?.length,
    propertyTypes: newVal?.propertyTypes?.length,
    developers: newVal?.developers?.length
  })
}, { deep: true, immediate: true })
// ✅ Stage Dates Configuration
const stageDateConfig = {
  primary: [
    { key: 'eoi_date', label: 'EOI Date', icon: 'lucide:file-text', order: 2 },
    { key: 'booking_date', label: 'Booking Date', icon: 'lucide:calendar-check', order: 3 },
    { key: 'spa_date', label: 'SPA Date', icon: 'lucide:file-signature', order: 4 },
  ],
  secondary: [
    { key: 'security_deposit_date', label: 'Security Deposit Date', icon: 'lucide:shield-check', order: 2 },
    { key: 'mou_date', label: 'MOU Date', icon: 'lucide:file-check', order: 3 },
    { key: 'noc_date', label: 'NOC Date', icon: 'lucide:file-check-2', order: 4 },
  ],

}

const stageDateColors = {
  'eoi_date': 'date-eoi',
  'booking_date': 'date-booking',
  'spa_date': 'date-spa',
  'security_deposit_date': 'date-security',
  'mou_date': 'date-mou',
  'noc_date': 'date-noc',
  'won_date': 'date-won',
  'application_date': 'date-application',
  'contract_date': 'date-contract',
  'ejari_date': 'date-ejari'
}

// ✅ Stage Dates Computed - مع التحقق من وجود deal
const stageDates = computed(() => {
  // ✅ التحقق من وجود deal
  if (!props.deal) return []
  
  const dealType = props.deal?.deal_type || 'primary'
  const config = stageDateConfig[dealType] || stageDateConfig.primary
  
  const dates = []
  const deal = props.deal || {}
  
  config.forEach(field => {
    const value = deal[field.key]
    if (value) {
      dates.push({
        ...field,
        value: formatDateDisplay(value),
        class: stageDateColors[field.key] || ''
      })
    }
  })
  
  return dates
})

function formatDateDisplay(dateValue) {
  if (!dateValue) return '—'
  try {
    const date = new Date(dateValue)
    if (isNaN(date.getTime())) return '—'
    return date.toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    })
  } catch {
    return '—'
  }
}

</script>

<style scoped>
/* Listing seller hidden from the deal agent — small muted note */
.seller-locked-note {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12.5px;
  line-height: 1.4;
  color: #8a8f98;
}
.seller-locked-icon {
  flex-shrink: 0;
  font-size: 14px;
}
.seller-locked-note-sm {
  font-size: 11.5px;
}

.section-title,
h6.section-title {
  font-size: 16px !important;
  font-weight: 600;
  color: #0B0736;
  font-family: var(--deal-font, 'Inter', ui-sans-serif, sans-serif);
  margin-bottom: 12px;
}
.view-card { background: #fff; border: 1px solid #F3F3F3; box-shadow: 1px 1px 5px rgba(0,0,0,0.03); }
.radius-12 { border-radius: 12px; }
.info-label { font-size: 12px !important; font-weight: 500; color: #64748B; display: block; margin-bottom: 6px; font-family: var(--deal-font, 'Inter', ui-sans-serif, sans-serif); }
.info-value { font-size: 14px !important; font-weight: 500; color: #0B0736; font-family: var(--deal-font, 'Inter', ui-sans-serif, sans-serif); }
.department-badge { font-size: 12px; color: #475569; }
.avatar-sm { width: 40px; height: 40px; }
.section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.section-edit-btn {
  width: 15px;
  height: 15px;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #fcb600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.section-highlight {
  border-color: var(--color-primary) !important;
  box-shadow: 0 0 0 2px rgba(250, 163, 0, 0.12);
}

.property-details-toolbar .section-title {
  margin-bottom: 0 !important;
}

.inline-add-property-title {
  font-size: 15px;
  font-weight: 600;
  color: var(--deal-navy-deep, #0B0736);
}

.property-inline-add-highlight {
  border: 2px solid rgba(252, 182, 0, 0.55);
  box-shadow: 0 0 0 4px rgba(252, 182, 0, 0.1);
}

.btn-add-property-sm {
  background: transparent;
  border: 1px solid var(--color-primary);
  border-radius: 100px;
  padding: 4px 12px;
  font-size: 11px;
  font-weight: 500;
  color: #0B0736;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  transition: all 0.2s;
}
.btn-add-property-sm:hover {
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
}
/* ✅ Stage Dates Display */
.stage-date-display {
  padding: 12px 14px;
  border-radius: 8px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  transition: all 0.2s;
  height: 100%;
}

.stage-date-display:hover {
  border-color: #cbd5e1;
  background: #f1f5f9;
}

.stage-date-label {
  font-size: 11px;
  font-weight: 500;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  display: block;
  margin-bottom: 4px;
   overflow: hidden;
  word-wrap: break-word;
  word-break: break-word;
}

.stage-date-value {
  font-size: 13px;
  font-weight: 500;
  color: #0B0736;
  display: flex;
  align-items: center;
}

/* Stage Date Colors */
.date-eoi .stage-date-label { color: #0369a1; }
.date-eoi .stage-date-value { color: #0369a1; }
.date-booking .stage-date-label { color: #b45309; }
.date-booking .stage-date-value { color: #b45309; }
.date-spa .stage-date-label { color: #1d4ed8; }
.date-spa .stage-date-value { color: #1d4ed8; }
.date-security .stage-date-label { color: #be185d; }
.date-security .stage-date-value { color: #be185d; }
.date-mou .stage-date-label { color: #065f46; }
.date-mou .stage-date-value { color: #065f46; }
.date-noc .stage-date-label { color: #4338ca; }
.date-noc .stage-date-value { color: #4338ca; }
.date-won .stage-date-label { color: #166534; }
.date-won .stage-date-value { color: #166534; }

@media (max-width: 768px) {
  .stage-date-display { padding: 10px 12px; }
  .stage-date-value { font-size: 13px; }
}
</style>

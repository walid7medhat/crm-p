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
          v-if="isEditingSection('deal_information', 'source_deal_name', 'client_details')"
          :model-value="inlineEditData"
          section-key="deal_information"
          deal-type="rental"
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




    <!-- Tenant Details -->
    <div class="col-12">
      
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'tenant_details' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Tenant Details</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('tenant_details')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('tenant_details')"
          :model-value="inlineEditData"
          section-key="tenant_details"
          deal-type="rental"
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
              <label class="info-label">Tenant First Name</label>
              <p class="info-value mb-0">{{ val(tenant.first_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Tenant Last Name</label>
              <p class="info-value mb-0">{{ val(tenant.last_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Tenant Phone Number</label>
              <p class="info-value mb-0">{{ val(tenant.phone) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Tenant Email</label>
              <p class="info-value mb-0">{{ val(tenant.email) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Tenant Nationality</label>
              <p class="info-value mb-0">{{ val(tenant.nationality) }}</p>
            </div>
          </div>
            <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Tenant Residency Status</label>
              <p class="info-value mb-0">{{ val(tenant.residency_status) }}</p>
            </div>
          </div>
           <div class="col-md-6" v-if="tenant.country">
            <div class="info-group">
              <label class="info-label">Tenant Country Of Residence</label>
              <p class="info-value mb-0">{{ val(tenant.country) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="tenant.city">
            <div class="info-group">
              <label class="info-label">Tenant City Of Residence</label>
              <p class="info-value mb-0">{{ val(tenant.city) }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tenant Documents -->
    <div class="col-12">
      
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'tenant_documents' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Tenant Documents</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('tenant_documents')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('tenant_documents')"
          :model-value="inlineEditData"
          section-key="tenant_documents"
          deal-type="rental"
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
        <DealDocumentsReadonly v-else :documents="tenantDocuments" />
      </div>
    </div>

    <!-- Landlord of a rented listing: shared with the listing; hidden from the deal's sales
         agent (landlord_hidden), read-only for admins / accountant / listing side. -->
    <div class="col-12" v-if="usesListingLandlord">
      <div class="view-card p-3 radius-12">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Landlord Details</h6>
        </div>
        <div v-if="deal.landlord_hidden && !listingLandlords.length" class="listing-party-note">
          <iconify-icon icon="lucide:lock" class="listing-party-note-icon" />
          <span>Landlord details and documents are managed by the listing agent.</span>
        </div>
        <div v-else-if="!listingLandlords.length" class="listing-party-note">
          No landlord details were saved on the rented listing.
        </div>
        <div v-for="(l, idx) in listingLandlords" :key="l.id" :class="{ 'mt-4 pt-3 border-top': idx > 0 }">
          <p v-if="listingLandlords.length > 1" class="fw-semibold mb-2">
            {{ l.party_role === 'primary' ? 'Main unit landlord' : 'Landlord ' + (idx + 1) }}
          </p>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="info-group">
                <label class="info-label">Landlord Name</label>
                <p class="info-value mb-0">{{ val([l.first_name, l.last_name].filter(Boolean).join(' ')) }}</p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="info-group">
                <label class="info-label">Landlord Phone Number</label>
                <p class="info-value mb-0">{{ val(l.phone) }}</p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="info-group">
                <label class="info-label">Landlord Email</label>
                <p class="info-value mb-0">{{ val(l.email) }}</p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="info-group">
                <label class="info-label">Landlord Nationality</label>
                <p class="info-value mb-0">{{ val(l.nationality) }}</p>
              </div>
            </div>
            <div class="col-md-6" v-if="l.residency_status">
              <div class="info-group">
                <label class="info-label">Landlord Residency Status</label>
                <p class="info-value mb-0">{{ val(l.residency_status) }}</p>
              </div>
            </div>
            <div class="col-md-6" v-if="l.date_of_birth">
              <div class="info-group">
                <label class="info-label">Landlord Date Of Birth</label>
                <p class="info-value mb-0">{{ val(l.date_of_birth) }}</p>
              </div>
            </div>
          </div>
          <div class="mt-3">
            <label class="info-label">Landlord Documents</label>
            <DealDocumentsReadonly :documents="l.documents || []" />
          </div>
        </div>
        <small v-if="deal.landlord_hidden && listingLandlords.length" class="d-block text-muted mt-3 listing-party-note-sm">
          Some landlords are managed by the listing agent and are not shown.
        </small>
      </div>
    </div>

    <!-- Landlord Details -->
    <div class="col-12" v-if="!usesListingLandlord">

      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'landlord_details' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Landlord Details</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('landlord_details')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('landlord_details')"
          :model-value="inlineEditData"
          section-key="landlord_details"
          deal-type="rental"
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
              <label class="info-label">Landlord First Name</label>
              <p class="info-value mb-0">{{ val(landlord.first_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Landlord Last Name</label>
              <p class="info-value mb-0">{{ val(landlord.last_name) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Landlord Phone Number</label>
              <p class="info-value mb-0">{{ val(landlord.phone) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Landlord Email</label>
              <p class="info-value mb-0">{{ val(landlord.email) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Landlord Nationality</label>
              <p class="info-value mb-0">{{ val(landlord.nationality) }}</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="info-group">
              <label class="info-label">Landlord Residency Status</label>
              <p class="info-value mb-0">{{ val(landlord.residency_status) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="landlord.country">
            <div class="info-group">
              <label class="info-label">Landlord Country Of Residence</label>
              <p class="info-value mb-0">{{ val(landlord.country) }}</p>
            </div>
          </div>
          <div class="col-md-6" v-if="landlord.city">
            <div class="info-group">
              <label class="info-label">Landlord City Of Residence</label>
              <p class="info-value mb-0">{{ val(landlord.city) }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Landlord Documents -->
    <div class="col-12" v-if="!usesListingLandlord">
      
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'landlord_documents' }">
        <div class="section-head mb-3">
          <h6 class="section-title mb-0">Landlord Documents</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('landlord_documents')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <InlineSectionEditor
          v-if="isEditingSection('landlord_documents')"
          :model-value="inlineEditData"
          section-key="landlord_documents"
          deal-type="rental"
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
        <DealDocumentsReadonly v-else :documents="landlordDocuments" />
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
          :deal-type="deal?.deal_type || 'rental'"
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
          deal-type="rental"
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
          :deal-type="deal?.deal_type || 'rental'"
          @property-added="onInlinePropertyAdded"
          @cancel="showInlineAddProperty = false"
        />
      </div>
    </div>

    <!-- Property Documents -->
    <div class="col-12">
     
      <div class="view-card p-3 radius-12" :class="{ 'section-highlight': activeEditSection === 'property_documents' }">
         <div class="section-head mb-3">
          <h6 class="section-title mb-0">Property Documents</h6>
          <button type="button" class="section-edit-btn" @click="requestEdit('property_documents')">
            <iconify-icon icon="lucide:pencil" />
          </button>
        </div>
        <DealDocumentsReadonly v-if="!isEditingSection('property_documents')" :documents="deal.property_documents || []" />
      </div>
    </div>

    <!-- Deal Financials -->
    <div class="col-12" v-if="showFinancialsSection || (deal.deal_total_amount && deal.deal_commission)">
      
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
          deal-type="rental"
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
const tenant = computed(() => {
  const parties = props.deal?.parties || []
  return parties.find(p => p.party_type === 'tenant') || {}
})

const landlord = computed(() => {
  const parties = props.deal?.parties || []
  return parties.find(p => p.party_type === 'landlord') || {}
})
function val(v) {
  if (v === null || v === undefined || v === '') return '----'
  return v
}

function tagsDisplay(arr) {
  if (!Array.isArray(arr) || !arr.length) return '----'
  return arr.join(', ')
}


const tenantDocuments = computed(() => {
  const d = props.deal || {}

  // لو API الجديد
  if (d.parties) {
    const tenant = d.parties.find(p => p.party_type === 'tenant')
    return tenant?.documents || []
  }

  // القديم
  return d.tenant_documents || []
})
const landlordDocuments = computed(() => {
  const d = props.deal || {}

  if (d.parties) {
    const landlord = d.parties.find(p => p.party_type === 'landlord')
    return landlord?.documents || []
  }

  return d.landlord_documents || []
})

// Landlords that came from rented listings (primary = main unit's landlord first).
const listingLandlords = computed(() => {
  const parties = props.deal?.parties || []
  return parties
    .filter(p => p.party_type === 'landlord' && p.is_listing_seller)
    .sort((a, b) => (a.party_role === 'primary' ? 0 : 1) - (b.party_role === 'primary' ? 0 : 1))
})
const usesListingLandlord = computed(() =>
  !!props.deal?.listing || !!props.deal?.landlord_hidden || listingLandlords.value.length > 0
)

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

    // tenant
    [d.tenant_first_name, 'Tenant First Name'],
    [d.tenant_last_name, 'Tenant Last Name'],
    [d.tenant_phone, 'Tenant Phone'],
    [d.tenant_email, 'Tenant Email'],

    // landlord — comes from the rented listing (and may be hidden) → not the deal agent's job
    ...(usesListingLandlord.value ? [] : [
      [d.landlord_first_name, 'Landlord First Name'],
      [d.landlord_last_name, 'Landlord Last Name'],
      [d.landlord_phone, 'Landlord Phone'],
      [d.landlord_email, 'Landlord Email'],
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
</script>

<style scoped>
/* Listing landlord hidden from the deal agent — small muted note */
.listing-party-note {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12.5px;
  line-height: 1.4;
  color: #8a8f98;
}
.listing-party-note-icon {
  flex-shrink: 0;
  font-size: 14px;
}
.listing-party-note-sm {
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
</style>

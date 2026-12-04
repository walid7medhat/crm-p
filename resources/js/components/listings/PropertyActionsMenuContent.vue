<template>
  <div class="property-actions-menu" :class="`property-actions-menu--${variant}`">
    <button
      v-if="canApproveListings && !property.approved && property.status !== 'converted' && property.status !== 'rented' &&  property.status !== 'draft'"
      type="button"
      :class="itemClass('success')"
      @click="emit('approve-listing')"
    >
      <i class="ri-checkbox-circle-line"></i>
      <span>Approve Listing</span>
    </button>
      <button
          v-if="canViewHistory"
          type="button"
          :class="itemClass()"
          @click="emit('view-history')"
      >
          <i class="ri-history-line"></i>
          <span>View History</span>
      </button>
    <button
      v-if="canApproveListings && property.approved"
      type="button"
      :class="itemClass('warning')"
      @click="emit('reject-listing')"
    >
      <i class="ri-close-circle-line"></i>
      <span>Remove Approval / Reject</span>
    </button>

    <button v-if="canGenerateOffer" type="button" :class="itemClass()" @click="emit('create-offer')">
      <i class="ri-file-pdf-line"></i>
      <span>Create Offer</span>
    </button>

    <button v-if="canShowOffers" type="button" :class="itemClass()" @click="emit('view-offers')">
      <i class="ri-history-line"></i>
      <span>View Offer History</span>
    </button>

    <button v-if="canDeleteProperty" type="button" :class="itemClass()" @click="emit('delete-property')">
      <i class="ri-delete-bin-line"></i>
      <span>Delete Property</span>
    </button>

    <button v-if="canEditProperty" type="button" :class="itemClass()" @click="emit('edit-property')">
      <i class="ri-edit-line"></i>
      <span>Edit Property</span>
    </button>

    <button v-if="canToggleActive" type="button" :class="itemClass()" @click="emit('toggle-active')">
      <i class="ri-toggle-line" v-if="property.is_active"></i>
      <i class="ri-toggle-fill" v-else></i>
      <span>{{ property.is_active ? 'Set Inactive' : 'Set Active' }}</span>
    </button>

    <button
      v-if="canAssignAgent && property.status != 'converted' && property.status != 'rented'"
      type="button"
      :class="itemClass()"
      @click="emit('assign-agent')"
    >
      <i class="ri-user-shared-line"></i>
      <span>Assign to Agent</span>
    </button>

    <button
      v-if="canUsePropertyChat && property?.agent"
      type="button"
      :class="itemClass()"
      @click="emit('chat-agent')"
    >
      <i class="ri-chat-3-fill"></i>
      <span>Chat with Agent</span>
    </button>

    <button
      v-if="canMarkAsConverted && property.approved && property.status !== 'converted' && property.listing_status === 'sale'"
      type="button"
      :class="itemClass('success')"
      @click="emit('mark-sold')"
    >
      <i class="ri-checkbox-circle-line"></i>
      <span>Mark as Sold Out</span>
    </button>

    <button
      v-if="canMarkAsConverted && property.status === 'converted' && property.listing_status === 'sale'"
      type="button"
      :class="itemClass('warning')"
      @click="emit('revert-sold')"
    >
      <i class="ri-arrow-go-back-line"></i>
      <span>Revert from Sold Out</span>
    </button>

    <button
      v-if="canMarkAsConverted && property.approved && property.status !== 'rented' && property.listing_status === 'rent'"
      type="button"
      :class="itemClass('success')"
      @click="emit('mark-rented')"
    >
      <i class="ri-home-gear-line"></i>
      <span>Mark as Rented</span>
    </button>

    <button
      v-if="canMarkAsConverted && property.status === 'rented' && property.listing_status === 'rent'"
      type="button"
      :class="itemClass('warning')"
      @click="emit('revert-rented')"
    >
      <i class="ri-arrow-go-back-line"></i>
      <span>Revert from Rented</span>
    </button>

    <div v-if="!isPropertyOwner && property?.completion_status == 'Completed'" class="property-actions-menu__group">
      <div v-if="requestStatus?.viewing_status === 'approved'" class="property-actions-menu__status property-actions-menu__status--approved">
        <div>
          <i class="ri-checkbox-circle-line text-success"></i>
          <span>Viewing Approved</span>
        </div>
        <small v-if="requestStatus?.viewing_details" class="property-actions-menu__meta">
          {{ formatDate(requestStatus.viewing_details.date) }} at {{ formatTime(requestStatus.viewing_details.time) }}
        </small>
      </div>

      <div v-else-if="requestStatus?.viewing_status === 'in_progress'" class="property-actions-menu__status property-actions-menu__status--approved">
        <div class="property-actions-menu__status-row">
          <div>
            <div><i class="ri-checkbox-circle-line text-success"></i> <span>Viewing In Progress</span></div>
            <small v-if="requestStatus?.viewing_details" class="property-actions-menu__meta">
              {{ formatDate(requestStatus.viewing_details.date) }} at {{ formatTime(requestStatus.viewing_details.time) }}
            </small>
          </div>
          <button
            type="button"
            class="property-actions-menu__cancel"
            title="Cancel request"
            aria-label="Cancel request"
            @click="emit('cancel-viewing')"
            :disabled="cancellingSpecificRequest"
          >
            <i class="ri-close-line"></i>
          </button>
        </div>
      </div>

      <div v-else-if="requestStatus?.viewing_status === 'pending'" class="property-actions-menu__status property-actions-menu__status--pending">
        <div class="property-actions-menu__status-row">
          <div class="pam-pending">
            <span class="pam-pending__icon" aria-hidden="true"><i class="ri-time-line"></i></span>
            <span class="pam-pending__text">
              <b>Viewing <span class="pam-pending__tag">Pending</span></b>
              <span class="pam-track" aria-label="Sent, delivered, waiting for reply"><i class="is-done">✓</i><em></em><i class="is-done">✓</i><em></em><i class="is-wait"></i><small>Waiting for reply</small></span>
              <small v-if="requestStatus?.viewing_details" class="property-actions-menu__meta">
                <i class="ri-calendar-line" aria-hidden="true"></i> {{ formatDate(requestStatus.viewing_details.date) }} {{ formatTime(requestStatus.viewing_details.time) }}
              </small>
            </span>
          </div>
          
          <button
            type="button"
            class="property-actions-menu__cancel"
            title="Cancel request"
            aria-label="Cancel request"
            @click="emit('cancel-request', 'viewing')"
            :disabled="cancellingRequest"
          >
            <i class="ri-close-line"></i>
          </button>
        </div>
      </div>

      <button
        v-else
        type="button"
        :class="itemClass()"
        @click="emit('request-viewing')"
        :disabled="loadingRequest || cancellingRequest"
      >
        <i class="ri-calendar-line"></i>
        <span>Request Viewing</span>
      </button>
    </div>

    <div v-if="!isPropertyOwner" class="property-actions-menu__group">
      <div v-if="requestStatus?.unit_number_status === 'approved'" class="property-actions-menu__status property-actions-menu__status--approved">
        <i class="ri-checkbox-circle-line text-success"></i>
        <span>Unit Number Approved</span>
      </div>

      <div v-else-if="requestStatus?.unit_number_status === 'pending'" class="property-actions-menu__status property-actions-menu__status--pending">
        <div class="property-actions-menu__status-row">
          <div class="pam-pending">
            <span class="pam-pending__icon" aria-hidden="true"><i class="ri-time-line"></i></span>
            <span class="pam-pending__text">
              <b>Unit number <span class="pam-pending__tag">Pending</span></b>
              <span class="pam-track" aria-label="Sent, delivered, waiting for reply"><i class="is-done">✓</i><em></em><i class="is-done">✓</i><em></em><i class="is-wait"></i><small>Waiting for reply</small></span>
            </span>
          </div>
          <button
            type="button"
            class="property-actions-menu__cancel"
            title="Cancel request"
            aria-label="Cancel request"
            @click="emit('cancel-request', 'unit_number')"
            :disabled="cancellingRequest"
          >
            <i class="ri-close-line"></i>
          </button>
        </div>
      </div>

      <button
        v-else
        type="button"
        :class="itemClass()"
        @click="emit('request-unit-number')"
        :disabled="loadingRequest || cancellingRequest"
      >
        <i class="ri-home-4-line"></i>
        <span>{{ loadingRequest ? 'Sending...' : 'Request Unit Number' }}</span>
      </button>
    </div>

    <div v-if="!isPropertyOwner" class="property-actions-menu__group">
      <div v-if="requestStatus?.owner_info_status === 'approved'" class="property-actions-menu__status property-actions-menu__status--approved">
        <i class="ri-checkbox-circle-line text-success"></i>
        <span>Owner Info Approved</span>
      </div>

      <div v-else-if="requestStatus?.owner_info_status === 'pending'" class="property-actions-menu__status property-actions-menu__status--pending">
        <div class="property-actions-menu__status-row">
          <div class="pam-pending">
            <span class="pam-pending__icon" aria-hidden="true"><i class="ri-time-line"></i></span>
            <span class="pam-pending__text">
              <b>Owner info <span class="pam-pending__tag">Pending</span></b>
              <span class="pam-track" aria-label="Sent, delivered, waiting for reply"><i class="is-done">✓</i><em></em><i class="is-done">✓</i><em></em><i class="is-wait"></i><small>Waiting for reply</small></span>
            </span>
          </div>
          <button
            type="button"
            class="property-actions-menu__cancel"
            title="Cancel request"
            aria-label="Cancel request"
            @click="emit('cancel-request', 'owner_data')"
            :disabled="cancellingRequest"
          >
            <i class="ri-close-line"></i>
          </button>
        </div>
      </div>

      <button
        v-else
        type="button"
        :class="itemClass()"
        @click="emit('request-owner-info')"
        :disabled="loadingRequest || cancellingRequest"
      >
        <i class="ri-user-search-line"></i>
        <span>{{ loadingRequest ? 'Sending...' : 'Request Owner Info' }}</span>
      </button>
    </div>
  </div>
</template>

<script setup>

const props = defineProps({
  property: { type: Object, required: true },
  requestStatus: { type: Object, default: null },
  canApproveListings: { type: Boolean, default: false },
  canGenerateOffer: { type: Boolean, default: false },
  canShowOffers: { type: Boolean, default: false },
  canDeleteProperty: { type: Boolean, default: false },
  canEditProperty: { type: Boolean, default: false },
  canToggleActive: { type: Boolean, default: false },
  canAssignAgent: { type: Boolean, default: false },
  canUsePropertyChat: { type: Boolean, default: false },
  canMarkAsConverted: { type: Boolean, default: false },
  isPropertyOwner: { type: Boolean, default: false },
  loadingRequest: { type: Boolean, default: false },
  cancellingRequest: { type: Boolean, default: false },
  cancellingSpecificRequest: { type: Boolean, default: false },
  formatDate: { type: Function, required: true },
  formatTime: { type: Function, required: true },
  variant: { type: String, default: 'dropdown' },
   canViewHistory: { type: Boolean, default: false },
})

const itemClass = (modifier) => {
  const base = 'property-actions-menu__item'
  if (props.variant === 'dropdown') {
    return modifier ? [base, `${base}--${modifier}`] : base
  }
  return modifier
    ? [base, `${base}--${modifier}`]
    : base
}

const emit = defineEmits([
  'approve-listing',
  'reject-listing',
  'create-offer',
  'view-offers',
  'delete-property',
  'edit-property',
  'toggle-active',
  'assign-agent',
  'chat-agent',
  'mark-sold',
  'revert-sold',
  'mark-rented',
  'revert-rented',
  'cancel-viewing',
  'request-viewing',
  'cancel-request',
  'request-unit-number',
  'request-owner-info',
  'view-history',
])
</script>

<style scoped>
.property-actions-menu {
  font-family: Montserrat, sans-serif;
}

.property-actions-menu--dropdown {
  display: flex;
  flex-direction: column;
  width: 100%;
  padding: 0;
}

.property-actions-menu--dropdown .property-actions-menu__item,
.property-actions-menu--sheet .property-actions-menu__item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  min-height: 34px;
  line-height: 1.3;
  background: #fff;
  border: none;
  border-bottom: 1px solid #f0f0f0;
  text-align: left;
  font-family: Montserrat, sans-serif;
  font-size: 12px;
  font-weight: 500;
  color: #222;
  cursor: pointer;
  transition: background-color 0.15s ease;
  border-radius: 0;
  box-sizing: border-box;
}

.property-actions-menu--dropdown > .property-actions-menu__item:last-of-type,
.property-actions-menu--dropdown .property-actions-menu__group:last-child .property-actions-menu__item:last-child {
  border-bottom: none;
}

.property-actions-menu--dropdown .property-actions-menu__item:hover:not(:disabled),
.property-actions-menu--sheet .property-actions-menu__item:hover:not(:disabled) {
  background: #f7f2fa;
  color: #111;
}

.property-actions-menu--dropdown .property-actions-menu__item:disabled,
.property-actions-menu--sheet .property-actions-menu__item:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.property-actions-menu--dropdown .property-actions-menu__item i,
.property-actions-menu--sheet .property-actions-menu__item i {
  font-size: 15px;
  width: 16px;
  min-width: 16px;
  text-align: center;
  flex-shrink: 0;
  line-height: 1;
  color: #222;
  background: transparent;
}

.property-actions-menu--dropdown .property-actions-menu__item span,
.property-actions-menu--sheet .property-actions-menu__item span {
  flex: 1;
  min-width: 0;
}

.property-actions-menu--dropdown .property-actions-menu__group {
  padding: 0;
  margin: 0;
  border-top: 1px solid #f0f0f0;
}

.property-actions-menu--dropdown .property-actions-menu__group:first-child {
  border-top: none;
}

.property-actions-menu--dropdown .property-actions-menu__status,
.property-actions-menu--sheet .property-actions-menu__status {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 4px;
  padding: 14px 20px;
  font-size: 14px;
  line-height: 1.35;
  border-bottom: 1px solid #f0f0f0;
}

.property-actions-menu--dropdown .property-actions-menu__status--approved,
.property-actions-menu--sheet .property-actions-menu__status--approved {
  background: #f3faf4;
  color: #2e7d32;
}

.property-actions-menu--dropdown .property-actions-menu__status--pending,
.property-actions-menu--sheet .property-actions-menu__status--pending {
  background: #fffaf0;
  color: #b45309;
}

.property-actions-menu--dropdown .property-actions-menu__status-row,
.property-actions-menu--sheet .property-actions-menu__status-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  width: 100%;
  gap: 12px;
}

.property-actions-menu--dropdown .property-actions-menu__meta,
.property-actions-menu--sheet .property-actions-menu__meta {
  font-size: 12px;
  opacity: 0.75;
  margin-top: 2px;
}

.property-actions-menu--dropdown .property-actions-menu__cancel,
.property-actions-menu--sheet .property-actions-menu__cancel {
  background: #dc3545;
  color: #fff;
  border: none;
  border-radius: 4px;
  width: 22px;
  height: 22px;
  padding: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  flex-shrink: 0;
  font-size: 12px;
}

.property-actions-menu--dropdown .property-actions-menu__cancel:hover:not(:disabled),
.property-actions-menu--sheet .property-actions-menu__cancel:hover:not(:disabled) {
  opacity: 0.9;
}

.property-actions-menu--dropdown .property-actions-menu__cancel:disabled,
.property-actions-menu--sheet .property-actions-menu__cancel:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.property-actions-menu--sheet {
  display: flex;
  flex-direction: column;
  gap: 0;
  padding: 0;
}

@media (max-width: 768px) {
  .property-actions-menu--sheet .property-actions-menu__item {
    min-height: 48px;
    padding: 12px 8px;
    font-size: 18px;
    font-weight: 500;
    gap: 10px;
  }

  .property-actions-menu--sheet .property-actions-menu__item i {
    width: 18px;
    min-width: 18px;
    font-size: 17px;
  }
}

/* Pending request: clock badge, name and a tiny Sent > Delivered > Waiting tracker */
.property-actions-menu__status--pending {
  background: linear-gradient(90deg, #fffaf0, #fff) !important;
  box-shadow: inset 3px 0 0 #f59e0b;
  animation: pamIn 0.4s cubic-bezier(0.3, 1.4, 0.5, 1);
}
.property-actions-menu__status--pending .property-actions-menu__status-row { align-items: center; }
.pam-pending { display: flex; align-items: center; gap: 12px; min-width: 0; }
.pam-pending__icon {
  width: 36px;
  height: 36px;
  flex: none;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: #fef3c7;
  color: #d97706;
  font-size: 18px;
}
.pam-pending__icon i { display: inline-block; animation: pamTick 4s steps(12) infinite; }
.pam-pending__text { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
.pam-pending__text b { display: flex; align-items: center; gap: 6px; font-size: 14px; font-weight: 700; color: #1c1730; }
.pam-pending__tag { padding: 1px 8px; border-radius: 999px; background: #fef3c7; color: #b45309; font-size: 11px; font-weight: 800; }
.pam-track { display: inline-flex; align-items: center; gap: 3px; }
.pam-track i {
  position: relative;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: #16a34a;
  color: #fff;
  font-size: 8px;
  font-style: normal;
  font-weight: 800;
}
.pam-track em { width: 9px; height: 2px; border-radius: 1px; background: #16a34a; }
.pam-track em:nth-of-type(2) { background: linear-gradient(90deg, #16a34a, #d4a72c); }
.pam-track i.is-wait { background: #fff; border: 2px solid #d4a72c; }
.pam-track i.is-wait::after {
  content: "";
  position: absolute;
  inset: -4px;
  border-radius: 50%;
  border: 2px solid #d4a72c;
  animation: pamRing 1.6s ease-out infinite;
}
.pam-track small { margin-left: 6px; font-size: 11.5px; font-weight: 600; color: #b45309; }
.property-actions-menu__status--pending .property-actions-menu__meta { display: flex; align-items: center; gap: 4px; color: #64748b; opacity: 1; }
.property-actions-menu--dropdown .property-actions-menu__status--pending .property-actions-menu__cancel,
.property-actions-menu--sheet .property-actions-menu__status--pending .property-actions-menu__cancel {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: #fee2e2;
  color: #b91c1c;
  font-size: 15px;
  transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
}
.property-actions-menu--dropdown .property-actions-menu__status--pending .property-actions-menu__cancel:hover:not(:disabled),
.property-actions-menu--sheet .property-actions-menu__status--pending .property-actions-menu__cancel:hover:not(:disabled) {
  background: #dc2626;
  color: #fff;
  transform: rotate(90deg);
}
@keyframes pamTick { to { transform: rotate(360deg); } }
@keyframes pamRing { from { transform: scale(0.8); opacity: 0.9; } to { transform: scale(1.5); opacity: 0; } }
@keyframes pamIn { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
@media (prefers-reduced-motion: reduce) {
  .property-actions-menu__status--pending,
  .pam-pending__icon i,
  .pam-track i.is-wait::after { animation: none; }
}
</style>

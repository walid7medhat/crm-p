<template>
    <div class="dashboard-main-body requests-smart">
        <Breadcrumb title="My Orders" :breadcrumbs="[
            { name: 'My Orders' }
        ]" />
        
        <div class="card basic-data-table">
            <div class="card-body">
                <div class="table-toolbar d-flex flex-wrap align-items-center justify-content-between gap-3"
                    style="border-bottom: none; padding-bottom: 8px; padding-top: 1px;">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <select class="form-select form-select-lr w-auto rounded-3 me-10" v-model="selectedShow"
                                style="border-radius: 10px; height: 2.4rem;">
                                <option value="10">10</option>
                                <option value="15">15</option>
                                <option value="20">20</option>
                            </select>
                            <span>entries per page</span>
                        </div>
                    </div>
                    <div class="icon-field d-flex align-items-center" style="padding-bottom: 5px;">
                        <span class="me-13">Search:</span>
                        <div class="position-relative" style="width: 100%; max-width: 226px;">
                            <input type="text" class="form-control form-control-sm w-100 px-3 pe-5" placeholder="Search by name, email,reference_number, property, status..."  v-model="searchText"
                                style="border-radius: 10px; height: 2.5rem;" />
                        </div>
                    </div>
                </div>
                <!-- Filter Tabs -->
                <div ref="tabsTrack" class="filter-tabs req-tabs mb-4">
                    <span class="req-tab-ind" aria-hidden="true"></span>
                    <button 
                        v-for="tab in filterTabs" 
                        :key="tab.value"
                        class="tab-btn"
                        :class="{ active: activeFilter === tab.value }"
                        @click="activeFilter = tab.value"
                    >
                        <i class="req-tab-dot" :class="`is-${tab.value}`" aria-hidden="true"></i>
                        {{ tab.label }}
                        <span class="tab-count" v-if="getTabCount(tab.value) > 0" :key="getTabCount(tab.value)">
                            {{ getTabCount(tab.value) }}
                        </span>
                    </button>
                </div>
                <!-- Mobile: status bottom-sheet picker instead of the wrapping tabs -->
                <MobileStatusFilter v-model="activeFilter" :options="statusOptions" class="filter-mobile mb-3" />

                <div class="overflow-x-auto">
                    <table class="table bordered-table mb-0 mx-0">
                        <thead>
                            <tr>
                                <th @click="sortBy('reference_number')">Request Number</th>
                                <th v-if="hasShowAllColumn">Request From</th>
                                <th @click="sortBy('property_title')">Send To</th>
                                <th @click="sortBy('request_type')">Request Type</th>
                                <!-- <th @click="sortBy('status')">Status</th> -->
                                <th @click="sortBy('created_at')">Requested Date</th>
                                <th @click="sortBy('responded_at')">Response Date</th>
                                <th>Status</th>
                                <th>Review</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(order, rowIndex) in paginatedOrders" :key="order.id" class="req-row" :style="{ '--row-i': rowIndex }">
                                <td data-label="" class="req-cell-ref">
                                    <span class="req-ref">#{{ order.reference_number }}<small>{{ timeAgo(order.created_at) }}</small></span>
                                </td>
                                <td v-if="hasShowAllColumn" data-label="Request from">
                                    <PersonHoverCard
                                        :user-id="order.requested_by?.id"
                                        :name="getRequesterName(order)"
                                        :avatar="avatarUrl(order.requested_by?.avatar)"
                                        @click="goToUser(order.requested_by?.id)"
                                    >
                                        <div class="d-flex align-items-center"  style="cursor: pointer;">
                                            <span class="req-av me-12">
                                                <span class="req-ini req-ini--lg">{{ initials(getRequesterName(order)) }}</span>
                                                <img v-if="order.requested_by?.avatar" :src="avatarUrl(order.requested_by?.avatar)"
                                                    :alt="getRequesterName(order)"
                                                    @error="$event.target.style.display = 'none'"
                                                />
                                            </span>
                                            <div class="d-flex flex-column">

                                                <span class=" name text-md mb-0 fw-bolder text-primary-light d-block">{{ getRequesterName(order) }}</span>
                                            </div>
                                        </div>
                                    </PersonHoverCard>
                                </td>
                               <td data-label="" class="req-cell-prop">
                                  <div class="req-prop">
                                    <span class="req-tile" :style="tileStyle(order.property_title)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M3 11 12 4l9 7v9H3z"/><path d="M10 20v-6h4v6"/></svg><img v-if="order.listing?.image" :src="order.listing?.image" class="req-tile__img" alt="" loading="lazy" @error="$event.target.style.display = 'none'" /></span>
                                    <div class="req-prop__text">
                                      <b>{{ order.property_title }}</b>
                                      <div v-if="compactPrice(order.listing?.price) || sizeLabel(order.listing)" class="req-prop__meta">
                                        <em v-if="compactPrice(order.listing?.price)">{{ compactPrice(order.listing?.price) }}</em>
                                        <template v-if="sizeLabel(order.listing)"> · {{ sizeLabel(order.listing) }}</template>
                                      </div>
                                      <PersonHoverCard
                                          :user-id="order.listing?.agent_id"
                                          :name="order.listing?.agent"
                                          :avatar="avatarUrl(order.listing?.agent_avatar)"
                                          @click="goToUser(order.listing?.agent_id)"
                                      >
                                        <span class="req-to" style="cursor: pointer;">
                                          <span class="req-to__arrow" aria-hidden="true"><i></i><i></i><i></i></span>
                                          <span class="req-av req-av--sm">
                                            <span class="req-ini">{{ initials(order.listing?.agent) }}</span>
                                            <img v-if="order.listing?.agent_avatar" :src="avatarUrl(order.listing?.agent_avatar)" :alt="order.listing?.agent || ''" @error="$event.target.style.display = 'none'" />
                                          </span>
                                          {{ order.listing.agent }}
                                        </span>
                                      </PersonHoverCard>
                                    </div>
                                  </div>
                                </td>

                                <td data-label="Type">
                                    <span class="req-type req-type--live" :class="`req-type--${order.request_type}`">
                                        <i :class="requestTypeIcon(order.request_type)" aria-hidden="true"></i>
                                        {{ getRequestTypeLabel(order.request_type) }}
                                    </span>
                                    <div v-if="order?.request_type=='viewing'" class="mt-2">
                                    <div class="req-view" :class="`is-${viewingInfo(order.full_datetime, order.formatted_date, order.formatted_time).state}`">
                                        <span class="req-view__cal" aria-hidden="true"><i class="req-view__rings"></i><b>{{ viewingInfo(order.full_datetime, order.formatted_date, order.formatted_time).mon }}</b><strong>{{ viewingInfo(order.full_datetime, order.formatted_date, order.formatted_time).day }}</strong><small>{{ viewingInfo(order.full_datetime, order.formatted_date, order.formatted_time).wd }}</small></span>
                                        <span class="req-view__text">
                                            <span class="req-view__time"><i class="ri-time-line" aria-hidden="true"></i>{{ viewingInfo(order.full_datetime, order.formatted_date, order.formatted_time).time }}</span>
                                            <em v-if="viewingInfo(order.full_datetime, order.formatted_date, order.formatted_time).rel">{{ viewingInfo(order.full_datetime, order.formatted_date, order.formatted_time).rel }}</em>
                                        </span>
                                    </div>
                                    </div>
                                </td>
                                <!-- <td>
                                    <span :class="statusClass(order.status)" class="px-12 py-4 rounded fw-medium text-sm">
                                          {{ order.status === 'converted' ? 'sold out' : order.status }}
                                    </span>
                                </td> -->
                                <td data-label="Requested">
                                    <span class="text-sm mb-0 fw-normal text-secondary-light d-block">{{ formatDate(order.created_at) }}</span>
                                </td>
                                <td data-label="Response">
                                    <span class="text-sm mb-0 fw-normal text-secondary-light d-block">
                                        <template v-if="order.responded_at">{{ formatDate(order.responded_at) }}</template>
                                        <span v-else class="req-wait" :class="`is-${waitingInfo(order.created_at).level}`"><i :class="waitingInfo(order.created_at).level === 'stale' ? 'ri-alarm-warning-line' : 'ri-time-line'" aria-hidden="true"></i>Pending · {{ waitingInfo(order.created_at).label }}</span>
                                    </span>
                                </td>
                                <td data-label="Status">
                                        <div v-if="showActionDetails(order)" class="req-stamp-box status-reason text-sm d-flex flex-column gap-2" style="min-width: 140px;">
                                            <!-- Status Text -->
                                            <span class="req-stamp" :class="`req-stamp--${order.status}`">
                                                {{ getActionStatusText(order) }}
                                            </span>
                                            
                                            <div class="req-reason" v-if="getActionReasonText(order)" :title="getActionReasonText(order)">
                                                {{ getActionReasonText(order) }}
                                            </div>
                                          <span v-if="order.status === 'cancelled'" class="req-reason" :title="order.cancellation_reason"> {{ order.cancellation_reason }}</span>
                                        </div>
                                        
                                        <span v-else class="req-stamp-box d-inline-flex flex-column gap-1">
                                            <span class="req-stamp" :class="`req-stamp--${order.status}`">{{ getActionStatusText(order) }}</span>
                                            <span v-if="order.status === 'cancelled'" class="req-reason" :title="order.cancellation_reason"> {{ order.cancellation_reason }}</span>
                                        </span>
                                        
                                </td>
                                      <td data-label="Review">
                                        <div v-if="order.review">
                                            <div class="review-display">
                                                <div class="review-text mb-1">
                                                    "{{ order.review }}"
                                                </div>
                                                <small class="text-muted d-block">
                                                    By: {{ order.reviewed_by?.name || 'Requester' }}
                                                </small>
                                                <small class="text-muted d-block">
                                                    {{ formatDate(order.reviewed_at) }}
                                                </small>
                                            </div>
                                        </div>
                                        
                                        <div v-else-if="order.request_type === 'viewing' && order.status === 'approved'">
                                            <span class="text-muted small">
                                                <i class="ri-star-line me-1"></i>
                                                No review yet
                                            </span>
                                        </div>
                                        
                                        <div v-else>
                                            <span class="text-muted">-</span>
                                        </div>
                                    </td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Empty State -->
                    <div v-if="!loading && filteredOrders.length === 0" class="text-center py-5">
                        <svg class="req-empty-art" viewBox="0 0 110 90" aria-hidden="true">
                            <ellipse cx="55" cy="84" rx="34" ry="4" fill="#efe8f4" />
                            <path d="M18 46 30 18h50l12 28v26a6 6 0 0 1-6 6H24a6 6 0 0 1-6-6z" fill="#f4eef8" stroke="var(--color-primary, #733e87)" stroke-width="3" stroke-linejoin="round" />
                            <path d="M18 46h22l5 9h20l5-9h22" fill="none" stroke="var(--color-primary, #733e87)" stroke-width="3" stroke-linejoin="round" />
                            <path class="req-empty-spark" d="M92 10l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z" fill="#d4a72c" />
                            <path class="req-empty-spark" style="animation-delay:.8s" d="M14 22l1.2 3 3 1.2-3 1.2-1.2 3-1.2-3-3-1.2 3-1.2z" fill="#d4a72c" />
                        </svg>
                        <h5 class="mt-3">No requests found</h5>
                        <p class="text-muted">You haven't made any access requests yet.</p>
                        <router-link to="/properties" class="btn btn-primary mt-3">
                            <i class="ri-home-5-line me-2"></i>
                            Browse Properties
                        </router-link>
                    </div>

                    <!-- Loading State -->
                    <div v-if="loading" role="status">
                        <span class="visually-hidden">Loading requests...</span>
                        <div class="req-skeleton" aria-hidden="true">
                            <div v-for="n in 6" :key="n" class="req-skeleton__row">
                                <span class="req-bone req-bone--avatar"></span>
                                <span class="req-bone" :style="{ width: (22 + (n % 3) * 6) + '%' }"></span>
                                <span class="req-bone req-bone--chip"></span>
                                <span class="req-bone" style="width: 14%"></span>
                                <span class="req-bone req-bone--chip"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="requests-pagination d-flex flex-wrap align-items-center justify-content-between gap-2 mt-24" v-if="!loading && filteredOrders.length > 0">
                        <span>
                            Showing {{ paginationMeta.total ? startIndex + 1 : 0 }} to {{ endIndex }} of {{ paginationMeta.total }} entries
                        </span>
                        <ul class="pagination d-flex flex-wrap align-items-center gap-2 justify-content-center">
                            <li class="page-item">
                                <a class="page-link text-secondary-light fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px bg-base"
                                    href="javascript:void(0)" @click="goToPage(currentPage - 1)"
                                    :class="{ disabled: currentPage === 1 }">
                                    <iconify-icon icon="ep:d-arrow-left" class="text-xl"></iconify-icon>
                                </a>
                            </li>
                            <li class="page-item">
                                <a class="page-link text-secondary-light fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px bg-base"
                                    href="javascript:void(0)" @click="goToPage(currentPage - 1)"
                                    :class="{ disabled: currentPage === 1 }">
                                    <iconify-icon icon="ep:arrow-left"></iconify-icon>
                                </a>
                            </li>

                            <li v-for="(page, i) in visiblePages" :key="`p-${i}-${page}`" class="page-item">
                                <span v-if="page === '…'" class="page-gap">…</span>
                                <a v-else href="javascript:void(0)"
                                    class="page-link fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px"
                                    :class="{
                                        'bg-primary-600 text-white': currentPage === page,
                                        'bg-primary-50 text-secondary-light': currentPage !== page
                                    }" @click="goToPage(page)">
                                    {{ page }}
                                </a>
                            </li>

                            <li class="page-item">
                                <a class="page-link text-secondary-light fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px bg-base"
                                    href="javascript:void(0)" @click="goToPage(currentPage + 1)"
                                    :class="{ disabled: currentPage === totalPages }">
                                    <iconify-icon icon="ep:arrow-right" class="text-xl"></iconify-icon>
                                </a>
                            </li>

                            <li class="page-item">
                                <a class="page-link text-secondary-light fw-medium radius-4 border-0 px-10 py-10 d-flex align-items-center justify-content-center h-32-px w-32-px bg-base"
                                    href="javascript:void(0)" @click="goToPage(currentPage + 1)"
                                    :class="{ disabled: currentPage === totalPages }">
                                    <iconify-icon icon="ep:d-arrow-right" class="text-xl"></iconify-icon>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Details Modal -->
        <div v-if="showDetailsModal" class="modal-overlay" @click="showDetailsModal = false">
            <div class="modal-content req-modal req-modal--info" @click.stop style="max-width: 600px;">
                <div class="modal-header">
                    <span class="req-modal__badge" aria-hidden="true"><i class="ri-file-list-3-line"></i></span>
                    <h5 class="modal-title">Request Details</h5>
                    <button type="button" class="btn-close" @click="showDetailsModal = false"></button>
                </div>
                <div class="modal-body">
                    <div class="details-grid">
                        <div class="detail-item">
                            <label>Property:</label>
                            <span>{{ selectedOrder?.property_title }}</span>
                        </div>
                        <div class="detail-item">
                            <label>Request Type:</label>
                            <span>{{ getRequestTypeLabel(selectedOrder?.request_type) }}</span>
                        </div>
                        <div class="detail-item">
                            <label>Status:</label>
                            <span :class="statusClass(selectedOrder?.status)" class="px-8 py-2 rounded fw-medium text-sm">
                                {{ selectedOrder?.status }}
                            </span>
                        </div>
                        <div class="detail-item">
                            <label>Requested By:</label>
                            <span>{{ getRequesterName(selectedOrder) }}</span>
                        </div>
                        <div class="detail-item">
                            <label>Requested:</label>
                            <span>{{ formatDate(selectedOrder?.created_at) }}</span>
                        </div>
                        <div class="detail-item" v-if="selectedOrder?.responded_at">
                            <label>Responded:</label>
                            <span>{{ formatDate(selectedOrder?.responded_at) }}</span>
                        </div>
                        <div class="detail-item" v-if="selectedOrder?.owner_response">
                            <label>Owner Response:</label>
                            <span>{{ selectedOrder?.owner_response }}</span>
                        </div>
                        
                        <!-- Converted Data -->
                        <div v-if="selectedOrder?.status === 'converted'" class="converted-data-section">
                            <h6 class="section-title">Sold Out Information</h6>
                            <div class="converted-item">
                                <label>Sold Out By:</label>
                                <span>{{ selectedOrder?.converted_by || 'You' }}</span>
                            </div>
                            <div class="converted-item">
                                <label>Sold Out Date:</label>
                                <span>{{ formatDate(selectedOrder?.converted_at) }}</span>
                            </div>
                            <div class="converted-item" v-if="selectedOrder?.conversion_notes">
                                <label>Sold Out Notes:</label>
                                <span>{{ selectedOrder?.conversion_notes }}</span>
                            </div>
                        </div>
                        
                        <!-- Approved Data -->
                        <div v-if="selectedOrder?.status === 'approved'" class="approved-data-section">
                            <h6 class="section-title">Approved Information</h6>
                            
                            <div v-if="selectedOrder?.request_type === 'unit_number' && selectedOrder?.listing?.unit_number" class="approved-item">
                                <label>Unit Number:</label>
                                <span class="unit-number-value">{{ selectedOrder.listing.unit_number }}</span>
                            </div>
                            
                            <div v-if="selectedOrder?.request_type === 'owner_data' && selectedOrder?.owner" class="owner-details">
                                <div class="approved-item">
                                    <label>Owner Name:</label>
                                    <span>{{ selectedOrder.owner.name }}</span>
                                </div>
                                <div class="approved-item" v-if="selectedOrder.owner.phone">
                                    <label>Phone:</label>
                                    <span>{{ selectedOrder.owner.phone }}</span>
                                </div>
                                <div class="approved-item" v-if="selectedOrder.owner.email">
                                    <label>Email:</label>
                                    <span>{{ selectedOrder.owner.email }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" @click="showDetailsModal = false">Close</button>
                    <button type="button" 
                            class="btn btn-success" 
                            @click="convertOrderFromModal(selectedOrder)"
                            v-if="selectedOrder?.status === 'approved'">
                   Sold Out
                    </button>
                    <button type="button" 
                            class="btn btn-primary" 
                            @click="viewPropertyFromModal(selectedOrder?.listing?.id)"
                            v-if="selectedOrder?.listing?.id">
                        View Property
                    </button>
                </div>
            </div>
        </div>

        <!-- Convert Modal -->
        <div v-if="showConvertModal" class="modal-overlay" @click="showConvertModal = false">
            <div class="modal-content req-modal req-modal--sold" @click.stop style="max-width: 500px;">
                <div class="modal-header">
                    <span class="req-modal__badge" aria-hidden="true"><i class="ri-checkbox-circle-line"></i></span>
                    <h5 class="modal-title">Mark as Sold Out</h5>
                    <button type="button" class="btn-close" @click="showConvertModal = false"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="ri-information-line me-2"></i>
                        By marking this request as Sold Out, you confirm that you have successfully used the provided information.
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sold Out Notes (Optional)</label>
                        <textarea 
                            v-model="conversionNotes" 
                            class="form-control" 
                            rows="4" 
                            placeholder="Add any notes about the conversion outcome..."
                        ></textarea>
                        <small class="text-muted">Example: Contacted owner, scheduled meeting, etc.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" @click="showConvertModal = false">Cancel</button>
                    <button type="button" class="btn btn-success" @click="confirmConvert">
                        <i class="ri-check-line me-2"></i>
                        Mark as Sold Out
                    </button>
                </div>
            </div>
        </div>
    </div>

    <ProfilePopup
        v-if="showProfilePopup && profileUserId"
        v-model="showProfilePopup"
        :user-id="profileUserId"
        @update:model-value="closeProfilePopup"
    />
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { openPropertyDetails } from '@/composables/usePropertyDetailsModal'
import Swal from 'sweetalert2'
import api from '@/plugins/axios'
import PersonHoverCard from '@/components/shared/PersonHoverCard.vue'
import ProfilePopup from '@/components/kanban/shared/ProfilePopup.vue'
import MobileStatusFilter from '@/components/shared/MobileStatusFilter.vue'
import { pageWindow } from '@/utils/pageWindow'
import { useSlidingTabs } from '@/composables/useSlidingTabs'
import { compactPrice, initials, requestTypeIcon, sizeLabel, tileStyle, timeAgo, viewingInfo, waitingInfo } from '@/utils/requestsUi'
import '../../../css/requests-smart.css'

const defaultAvatar = '/assets/images/user.png'
const filtericon= '/assets/images/filter.png'

/** Same logic as UsersTable: Laravel asset() may use wrong host vs SPA origin for /storage/ URLs */
function resolveMediaUrl(url) {
    if (!url || typeof url !== 'string') return null
    try {
        const parsed = new URL(url, typeof window !== 'undefined' ? window.location.origin : undefined)
        const path = parsed.pathname + parsed.search
        if (!path.includes('/storage/')) {
            return parsed.href
        }
        const badLocal = /^(127\.0\.0\.1|localhost)$/i.test(parsed.hostname)
        const pageOrigin = typeof window !== 'undefined' ? window.location.origin : ''
        if (!pageOrigin) return parsed.href
        if (badLocal || parsed.origin !== pageOrigin) {
            return `${pageOrigin}${path}`
        }
        return parsed.href
    } catch {
        if (typeof window === 'undefined') return url
        if (url.startsWith('/')) return `${window.location.origin}${url}`
        return `${window.location.origin}/storage/${url.replace(/^\/+/, '')}`
    }
}

function avatarUrl(raw) {
    if (!raw) return defaultAvatar
    return resolveMediaUrl(raw) || defaultAvatar
}

function handleImageError(event) {
    const el = event.target
    if (el.dataset.avatarFallback === '1') return
    el.dataset.avatarFallback = '1'
    el.src = defaultAvatar
}
// Router
const router = useRouter()

// Data
const orders = ref([])
const loading = ref(true)
const selectedShow = ref(10)
const currentPage = ref(1)
const searchText = ref('')
const sortedBy = ref('')
const sortAsc = ref(true)
const activeFilter = ref('all')
const tabsTrack = ref(null)
useSlidingTabs(tabsTrack, () => activeFilter.value)
const showDetailsModal = ref(false)
const selectedOrder = ref(null)
const showConvertModal = ref(false)
const conversionNotes = ref('')
const currentOrderId = ref(null)
const paginationMeta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: null,
    to: null,
})
const statusCounts = ref({
    all: 0,
    pending: 0,
    approved: 0,
    converted: 0,
    rejected: 0,
    cancelled: 0,
    in_progress: 0,
})
const showAllColumnMeta = ref(false)
let searchDebounceTimer = null
const hasShowAllColumn = computed(() => {
    if (showAllColumnMeta.value) return true
    return orders.value.some(order => order.show_all_column === true)
})

const echoListeners = ref([])
const pollingInterval = ref(null)

const filterTabs = [
    { label: 'All', value: 'all' },
    { label: 'Pending', value: 'pending' },
    { label: 'Approved', value: 'approved' },
    { label: 'Sold Out', value: 'converted' },
    { label: 'Rejected', value: 'rejected' },
    { label: 'Cancelled', value: 'cancelled' }
]

// Server already applies status/search/sort/page — rows are the current page.
const filteredOrders = computed(() => orders.value)
const paginatedOrders = computed(() => orders.value)

const totalPages = computed(() =>
    Math.max(1, paginationMeta.value.last_page || 1)
)

// Compact page list (first, last, current ±1 with gaps) so it fits on mobile.
const visiblePages = computed(() => pageWindow(currentPage.value, totalPages.value))

const startIndex = computed(() => {
    if (!paginationMeta.value.total) return 0
    return (paginationMeta.value.from ? paginationMeta.value.from - 1 : 0)
})
const endIndex = computed(() =>
    paginationMeta.value.to || 0
)

function sortBy(key) {
    if (sortedBy.value === key) {
        sortAsc.value = !sortAsc.value
    } else {
        sortedBy.value = key
        sortAsc.value = true
    }
    currentPage.value = 1
    fetchMyOrders()
}

function goToPage(page) {
    if (page < 1 || page > totalPages.value) return
    if (page === currentPage.value) return
    currentPage.value = page
    fetchMyOrders()
}
function truncateText(text, maxLength) {
    if (!text) return ''
    if (text.length <= maxLength) return text
    return text.substring(0, maxLength) + '...'
}
function statusClass(status) {
    switch (status) {
        case 'approved':
            return 'bg-success-focus text-success-main'
        case 'rejected':
            return 'bg-danger-focus text-danger-main'
        case 'pending':
            return ' bg-info-focus text-secondary-main'
        case 'cancelled':
            return 'bg-warning-focus text-warning-main'
        case 'converted':
            return 'bg-success-focus text-success-main'
        default:
            return 'bg-gray-50 text-gray-600'
    }
}

function requestTypeClass(type) {
    switch (type) {
        case 'unit_number':
            return 'bg-info-focus text-info-main'
        case 'owner_data':
            return 'bg-purple-50 text-purple-600'
        default:
            return 'bg-gray-50 text-gray-600'
    }
}

function getRequestTypeLabel(type) {
    const types = {
        'unit_number': 'Unit Number',
        'owner_data': 'Owner Information'
    }
    return types[type] || type
}

function formatDate(dateString) {
    if (!dateString) return 'N/A'
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}

function getTabCount(status) {
    if (status === 'all') return statusCounts.value.all || 0
    return statusCounts.value[status] || 0
}

const statusOptions = computed(() =>
    filterTabs.map((tab) => ({ ...tab, count: getTabCount(tab.value) }))
)

function getRequesterName(order) {
    return order.requested_by?.name || 'You'
}

function getRequesterEmail(order) {
    return order.requested_by?.email || 'N/A'
}

function getRequesterAvatar(order) {
    return avatarUrl(order.requested_by?.avatar)
}

function viewProperty(propertyId) {
    if (propertyId) {
        openPropertyDetails(propertyId)
    } else {
        Swal.fire({
            title: 'Error!',
            text: 'Property not found',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}

function viewPropertyFromModal(propertyId) {
    if (propertyId) {
        showDetailsModal.value = false
        openPropertyDetails(propertyId)
    } else {
        Swal.fire({
            title: 'Error!',
            text: 'Property not found',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}
const showProfilePopup = ref(false)
const profileUserId = ref(null)
function goToUser(userId) {
    if (userId) {
        profileUserId.value = userId
        showProfilePopup.value = true
    }
}
function closeProfilePopup() {
    showProfilePopup.value = false
    profileUserId.value = null
}
async function fetchMyOrders() {
    try {
        loading.value = true
        const params = {
            page: currentPage.value,
            per_page: Number(selectedShow.value) || 10,
            status: activeFilter.value || 'all',
            search: searchText.value?.trim() || '',
        }
        if (sortedBy.value) {
            params.sort_by = sortedBy.value
            params.sort_dir = sortAsc.value ? 'asc' : 'desc'
        }

        const response = await api.get('/listings/access-requests/my-orders', { params })
        
        console.log('📊 API Response:', response.data)
        
        if (response.data.status) {
            const meta = response.data.meta || {}
            orders.value = (response.data.data || []).map(order => ({
                ...order,
                property_title: order.listing?.title || 'Unknown Property',
                requester_name: order.requested_by?.name || 'Unknown',
                requester_avatar: order.requested_by?.avatar || '' 
            }))
            paginationMeta.value = {
                current_page: meta.current_page || currentPage.value,
                last_page: meta.last_page || 1,
                per_page: meta.per_page || Number(selectedShow.value) || 10,
                total: meta.total ?? orders.value.length,
                from: meta.from ?? null,
                to: meta.to ?? null,
            }
            currentPage.value = paginationMeta.value.current_page
            if (meta.status_counts) {
                statusCounts.value = { ...statusCounts.value, ...meta.status_counts }
            }
            showAllColumnMeta.value = !!meta.show_all_column
            console.log('✅ MyOrders loaded:', orders.value.length, 'orders (page)', 'total=', paginationMeta.value.total)
        } else {
            throw new Error(response.data.message || 'Failed to fetch orders')
        }
    } catch (err) {
        console.error('Error fetching orders:', err)
        Swal.fire({
            title: 'Error!',
            text: 'Failed to load orders',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    } finally {
        loading.value = false
    }
}


async function refreshOrders() {
    await fetchMyOrders()
    Swal.fire({
        title: 'Refreshed!',
        text: 'Orders list updated',
        icon: 'success',
        timer: 1500,
        showConfirmButton: false
    })
}

async function cancelOrder(orderId,request_type) {
    const result = await Swal.fire({
        title: 'Cancel Request?',
        text: 'Are you sure you want to cancel this request?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, cancel it!',
        cancelButtonText: 'Keep Request'
    })

    if (!result.isConfirmed) return

    try {
        const response = await api.post(`/listings/access-requests/${orderId}/cancel` ,{
    request_type: request_type
})
        
        if (response.data.status) {
            Swal.fire({
                title: 'Cancelled!',
                text: 'Request cancelled successfully',
                icon: 'success',
                confirmButtonColor: 'var(--color-primary)'
            })
            await fetchMyOrders() 
        } else {
            throw new Error(response.data.message || 'Failed to cancel request')
        }
    } catch (err) {
        console.error('Error cancelling order:', err)
        Swal.fire({
            title: 'Error!',
            text: 'Failed to cancel request',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}

function viewOrderDetails(order) {
    selectedOrder.value = order
    showDetailsModal.value = true
}

function convertOrder(order) {
    currentOrderId.value = order.id
    conversionNotes.value = ''
    showConvertModal.value = true
}

function convertOrderFromModal(order) {
    showDetailsModal.value = false
    currentOrderId.value = order.id
    conversionNotes.value = ''
    showConvertModal.value = true
}

async function confirmConvert() {
    try {
        const response = await api.put(
            `/listings/access-requests/${currentOrderId.value}/convert`,
            {
                conversion_notes: conversionNotes.value
            }
        )

        if (response.data.status) {
            Swal.fire({
                title: 'Success!',
                text: 'Request marked as Sold Out successfully',
                icon: 'success',
                confirmButtonColor: 'var(--color-primary)'
            })
            showConvertModal.value = false
            await fetchMyOrders() 
        } else {
            throw new Error(response.data.message || 'Failed to mark as Sold Out')
        }
    } catch (err) {
        console.error('Error converting order:', err)
        Swal.fire({
            title: 'Error!',
            text: 'Failed to mark as Sold Out',
            icon: 'error',
            confirmButtonColor: 'var(--color-primary)'
        })
    }
}

// Real-time Updates Methods
const initializeRealTimeUpdates = () => {
    const user = JSON.parse(localStorage.getItem('user'))
    if (!user || !window.Echo) {
        console.log('❌ Real-time updates not available, using polling...')
        startPolling()
        return
    }

    console.log('🔔 MyOrders: Initializing real-time updates for user:', user.id)

    try {
        const listener = window.Echo.private(`user.${user.id}`)
            .listen('.access.request.updated', (event) => {
                console.log('🎉 MyOrders: Real-time update received:', event)
                handleRealTimeUpdate(event)
            })
            .error((error) => {
                console.error('❌ Echo error:', error)
                startPolling() 
            })

        echoListeners.value.push(listener)
    } catch (error) {
        console.error('❌ Failed to initialize Echo:', error)
        startPolling() 
    }
}

const handleRealTimeUpdate = (event) => {
    if (event.action_type === 'responded' && event.requested_by === getCurrentUserId()) {
        console.log('🔄 My request was responded to via real-time')
        fetchMyOrders() 
        showResponseNotification(event)
    }
    
    if (event.action_type === 'cancelled' && event.requested_by === getCurrentUserId()) {
        console.log('❌ My request was cancelled via real-time')
        fetchMyOrders() 
        showCancelledNotification(event)
    }

    if (event.action_type === 'converted' && event.requested_by === getCurrentUserId()) {
        console.log('✅ My request was Sold Out via real-time')
        fetchMyOrders() 
        showConvertedNotification(event)
    }
}

const startPolling = () => {
    console.log('🔄 MyOrders: Starting polling every 10 seconds')
    pollingInterval.value = setInterval(async () => {
        await fetchMyOrders()
    }, 10000) 
}

const showResponseNotification = (event) => {
    const message = event.status === 'approved' 
        ? `Your ${event.request_type} request was approved! 🎉` 
        : `Your ${event.request_type} request was rejected`

    const icon = event.status === 'approved' ? 'success' : 'warning'

    Swal.fire({
        title: 'Request Updated!',
        text: message,
        icon: icon,
        timer: 4000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    })
}

const showCancelledNotification = (event) => {
    Swal.fire({
        title: 'Request Cancelled',
        text: `Your ${event.request_type} request was cancelled`,
        icon: 'info',
        timer: 3000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    })
}

const showConvertedNotification = (event) => {
    Swal.fire({
        title: 'Request Sold Out!',
        text: `Your ${event.request_type} request was marked as Sold Out`,
        icon: 'success',
        timer: 3000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    })
}

const getCurrentUserId = () => {
    const user = JSON.parse(localStorage.getItem('user'))
    return user?.id
}

const cleanup = () => {
    // Cleanup Echo listeners
    echoListeners.value.forEach(listener => {
        if (listener && typeof listener.stopListening === 'function') {
            listener.stopListening('.access.request.updated')
        }
    })
    echoListeners.value = []

    // Cleanup polling
    if (pollingInterval.value) {
        clearInterval(pollingInterval.value)
        pollingInterval.value = null
    }
}
function getActionStatusText(order) {
    switch(order.status) {
        case 'approved':
            return order.owner_response ? 'Approved ' : 'Approved';
        
        case 'rejected':
            return order.owner_response ? 'Rejected ' : 'Declined';
        case 'pending':
            return 'Pending';
        case 'in_progress':
            return 'In Progress';
        case 'converted':
            return 'Sold Out';
        default:
            return order.status.charAt(0).toUpperCase() + order.status.slice(1);
    }
}

function getActionReasonText(order) {
    if (order.owner_response && order.owner_response !== null && order.owner_response !== 'NULL') {
        return order.owner_response;
    }
    
    if (order.reason) {
        return order.reason;
    }
    
    if (order.status === 'converted' && order.conversion_notes) {
        return order.conversion_notes;
    }
    
    switch(order.status) {
        case 'pending':
            return 'Pending final review';
        case 'in_progress':
            return 'Request is in progress';
        case 'approved':
            return 'Request has been approved';
        case 'rejected':
            return 'Request has been declined';
        case 'converted':
            return 'Unit has been sold';
        default:
            return null;
    }
}

function getActionStatusClass(status) {
    switch(status) {
        case 'approved':
            return 'bg-success-light text-success border-success';
        case 'rejected':
        case 'declined':
            return 'bg-danger-light text-danger border-danger';
        case 'pending':
            return 'bg-warning-light text-warning border-warning';
         case 'in_progress':
            return 'bg-info-light text-info border-info';
        case 'converted':
            return 'bg-info-light text-info border-info';
        default:
            return 'bg-secondary-light text-secondary border-secondary';
    }
}

function showActionDetails(order) {
    
    return (order.owner_response && order.owner_response !== null && order.owner_response !== 'NULL') ||
           order.reason ||
           (order.status === 'converted' && order.conversion_notes) ||
           order.status === 'approved' ||
           order.status === 'rejected' || order.status === 'in_progress';
}
onMounted(() => {
    fetchMyOrders()
    setTimeout(() => {
        initializeRealTimeUpdates()
    }, 1000)
})

watch(activeFilter, () => {
    currentPage.value = 1
    fetchMyOrders()
})

watch(selectedShow, () => {
    currentPage.value = 1
    fetchMyOrders()
})

watch(searchText, () => {
    if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
    searchDebounceTimer = setTimeout(() => {
        currentPage.value = 1
        fetchMyOrders()
    }, 300)
})

onUnmounted(() => {
    if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
    cleanup()
})
function  hasActions(order) {
        return (
            (order.status === 'pending' && order.can_cancel) ||
            (order.status === 'approved') ||
            (order.status === 'approved' || order.status === 'converted') ||
            (order.listing?.id)
        );
    }
</script>

<style scoped>
/* Tab count badges */
.tab-count {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    border-radius: 12px;
    padding: 2px 8px;
    font-size: 11px;
    margin-left: 6px;
}

/* Filter Tabs */
.filter-tabs {
    display: flex; 
    gap: 8px;
    border-bottom: 1px solid #e9ecef;
    padding-bottom: 16px;
    flex-wrap: wrap;
}

.tab-btn {
    padding: 8px 16px;
    border: none;
    background: none;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    color: #6c757d;
    font-size: 14px;
    display: flex;
    align-items: center;
}

.tab-btn.active {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
}

.tab-btn:hover:not(.active) {
    background: #f8f9fa;
}

/* Pagination: compact page list; on mobile one swipeable row, clear of the bottom tab bar */
.page-gap {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 24px;
    height: 32px;
    color: #6b7280;
    font-weight: 600;
}

@media (max-width: 768px) {
    .requests-pagination {
        flex-direction: column;
        align-items: stretch !important;
        gap: 10px !important;
        padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px));
    }

    .requests-pagination > span {
        text-align: center;
        font-size: 13px;
        color: #6b7280;
    }

    .requests-pagination .pagination {
        flex-wrap: nowrap !important;
        justify-content: flex-start !important;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        width: fit-content;
        margin: 0 auto;
        max-width: 100%;
        padding: 2px 4px 6px;
    }

    .requests-pagination .pagination::-webkit-scrollbar {
        display: none;
    }

    .requests-pagination .page-item {
        flex-shrink: 0;
    }
}

/* Status filter: tabs on desktop, bottom-sheet picker on mobile */
.filter-mobile {
    display: none;
}

@media (max-width: 768px) {
    .filter-tabs {
        display: none;
    }

    .filter-mobile {
        display: block;
    }
}

.btn-outline-primary {
    border: 1px solid var(--color-primary);
    color: #0B0736;
    background: transparent;
}

.btn-outline-primary:hover:not(:disabled) {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
}

.btn-outline-primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1050;
}

.modal-content {
    background: white;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.modal-header {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: between;
    align-items: center;
}

.modal-title {
    margin: 0;
    font-size: 1.25rem;
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid #dee2e6;
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
}

.details-grid {
    display: grid;
    gap: 1rem;
}

.detail-item {
    display: flex;
    justify-content: between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid #f8f9fa;
}

.detail-item label {
    font-weight: 600;
    min-width: 120px;
    color: #495057;
}

.detail-item span {
    flex: 1;
    text-align: right;
}

.converted-data-section {
    margin-top: 1rem;
    padding: 1rem;
    background: #f8fff8;
    border-radius: 6px;
    border-left: 3px solid #28a745;
}

.converted-item {
    display: flex;
    justify-content: between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.converted-item label {
    font-weight: 500;
    min-width: 120px;
    color: #28a745;
}

.approved-data-section {
    margin-top: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 6px;
}

.section-title {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 0.75rem;
    color: #495057;
}

.approved-item {
    display: flex;
    justify-content: between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.approved-item label {
    font-weight: 500;
    min-width: 100px;
    color: #6c757d;
}

.unit-number-value {
    font-weight: 600;
    color: #0B0736;
    font-size: 1.1rem;
}

.alert {
    padding: 12px 16px;
    border-radius: 6px;
    margin-bottom: 16px;
}

.alert-info {
    background: #e7f3ff;
    border: 1px solid #b3d9ff;
    color: #0066cc;
}
.btn{
        max-width: 235px;
}
/* Dropdown styles */
.dropdown .btn{
    border: 1px solid #6c757d;
}
.dropdown-toggle::after {
    margin-left: 0.5em;
}

.dropdown-menu {
    border-radius: 8px;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(0, 0, 0, 0.1);
}

.dropdown-item {
    padding: 0.5rem 1rem;
    display: flex;
    align-items: center;
    transition: background-color 0.2s;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

.dropdown-item.text-danger:hover {
    background-color: #f8d7da;
}
.dropdown-toggle::after{
    content: '' !important;
    display: none !important;
}
.tab-btn{
    background-color: #eeeeee;
}
.bg-success-light { background-color: rgba(40, 167, 69, 0.1); }
.bg-danger-light { background-color: rgba(220, 53, 69, 0.1); }
.bg-warning-light { background-color: rgba(255, 193, 7, 0.1); }
.bg-info-light { background-color: rgba(23, 162, 184, 0.1); }
.bg-secondary-light { background-color: rgba(108, 117, 125, 0.1); }

.text-success { color: #28a745; }
.text-danger { color: #dc3545; }
.text-warning { color: #ffc107; }
.text-info { color: #17a2b8; }
.text-secondary { color: #6c757d; }

.border-success { border: 1px solid #28a745; }
.border-danger { border: 1px solid #dc3545; }
.border-warning { border: 1px solid #ffc107; }
.border-info { border: 1px solid #17a2b8; }
.border-secondary { border: 1px solid #6c757d; }

.status-reason{
    background: none !important;
}
.name{
        font-size: 14px !important;
}
.request-time.viewing {
  display: block;
  font-size: 10px;
  color: #666;
  margin-top: 2px;
}

.review-display {
    max-width: 320px;
    min-width: 180px;
    background: #f8f9fa;
    padding: 8px 12px;
    border-radius: 6px;
    border-left: 3px solid #28a745;
}

.review-text {
    font-style: italic;
    color: #495057;
    font-size: 12px;
    line-height: 1.4;
    word-break: break-word;
    white-space: pre-wrap;
    overflow: visible;
    max-height: none;
    margin-bottom: 4px;
}

/* Review Modal for full view */
.review-modal .modal-content {
    max-width: 600px;
}

.review-modal .review-full-text {
    font-size: 14px;
    line-height: 1.6;
    color: #333;
    background: #f8f9fa;
    padding: 16px;
    border-radius: 8px;
    border-left: 4px solid #28a745;
}

/* Badge for no review */
.text-muted.small i {
    color: #ffc107;
}

/* Responsive */
@media (max-width: 768px) {
    .review-display {
        max-width: 280px;
    }
    
    .review-text {
        font-size: 11px;
    }
}
.card.basic-data-table tbody tr td span:last-child {
    font-weight: 500 !important;
    font-size: 15px !important;
    color: #000 !important;
}
</style>
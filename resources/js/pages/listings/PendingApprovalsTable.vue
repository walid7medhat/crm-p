<template>
  <div class="pending-approvals-container requests-smart">
    <!-- Stats Header -->
    <div class="stats-header mb-4">
      <div class="row">
        <div class="col-md-4">
          <div class="stat-card req-stat req-stat--pending">
            <span class="req-stat__icon" aria-hidden="true"><i class="ri-time-line"></i></span>
            <h4 :key="totalPending">{{ totalPending }}</h4>
            <p>Pending Approvals</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card req-stat req-stat--ok">
            <span class="req-stat__icon" aria-hidden="true"><i class="ri-checkbox-circle-line"></i></span>
            <h4 :key="approvedToday">{{ approvedToday }}</h4>
            <p>Approved Today</p>
          </div>
        </div>
        <!--<div class="col-md-4">-->
        <!--  <div class="stat-card">-->
        <!--    <h4>{{ averageResponseTime }}</h4>-->
        <!--    <p>Avg Response Time</p>-->
        <!--  </div>-->
        <!--</div>-->
      </div>
    </div>

    <!-- Filters -->
    <div class="filters-bar mb-4">
      <div class="row">
        <div class="col-md-4">
          <input 
            type="text" 
            v-model="filters.search" 
            @input="debouncedSearch"
            class="form-control"
            placeholder="Search by title, ref number..."
          />
        </div>
        <div class="col-md-3">
          <v-select
            v-model="filters.property_type_id"
            :options="propertyTypes"
            label="name"
            :reduce="type => type.id"
            :filter-by="typeFilterBy"
            placeholder="All Property Types"
            :clearable="true"
            class="agent-v-select"
          >
            <template #no-options>No property types found</template>
          </v-select>
        </div>
        <div class="col-md-3">
          <v-select
            v-model="filters.agent_id"
            :options="agents"
            label="name"
            :reduce="agent => agent.id"
            :filter-by="agentFilterBy"
            placeholder="All Agents"
            :clearable="true"
            class="agent-v-select"
          >
            <template #option="agent">
              {{ agent.name }}
              <small v-if="agent.email" class="text-muted d-block">{{ agent.email }}</small>
            </template>
            <template #no-options>No agents found</template>
          </v-select>
        </div>
        <div class="col-md-2">
          <button @click="batchApprove" class="btn btn-success w-100 req-batch" :class="{ 'is-ready': selectedListings.length > 0 }" :disabled="selectedListings.length === 0">
            <i class="ri-checkbox-line"></i> Approve Selected ({{ selectedListings.length }})
          </button>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" role="status">
      <span class="visually-hidden">Loading pending approvals...</span>
      <div class="req-skeleton" aria-hidden="true">
        <div v-for="n in 6" :key="n" class="req-skeleton__row">
          <span class="req-bone" style="width: 18px; height: 18px; flex: none"></span>
          <span class="req-bone" style="width: 60px; height: 60px; border-radius: 12px; flex: none"></span>
          <span class="req-bone" :style="{ width: (18 + (n % 3) * 6) + '%' }"></span>
          <span class="req-bone req-bone--chip"></span>
          <span class="req-bone" style="width: 12%"></span>
          <span class="req-bone req-bone--chip"></span>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div v-else class="table-responsive">
      <table class="table table-hover req-cards">
        <thead>
          <tr>
            <th width="50">
              <input type="checkbox" v-model="selectAll" @change="toggleSelectAll" />
            </th>
            <th>Image</th>
            <th>Reference / Title</th>
            <th>Property Type</th>
            <th>Price</th>
            <th>Agent</th>
            <th>Added By</th>
            <th>Created At</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(listing, rowIndex) in listings" :key="listing.id" class="req-row" :class="{ 'is-picked': selectedListings.includes(listing.id) }" :style="{ '--row-i': rowIndex }">
            <td data-label="" class="req-cell-check">
              <input type="checkbox" class="req-check" v-model="selectedListings" :value="listing.id" />
            </td>
            <td data-label="" class="req-cell-thumb">
              <span class="req-tile req-tile--thumb" :style="tileStyle(listing.area || listing.reference_number)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M3 11 12 4l9 7v9H3z"/><path d="M10 20v-6h4v6"/></svg>
                <img v-if="listing.main_image" :src="listing.main_image" class="req-tile__img" alt="" loading="lazy" @error="$event.target.style.display = 'none'" />
                <span v-if="listing.total_images > 1" class="req-tile__count"><i class="ri-image-line" aria-hidden="true"></i>{{ listing.total_images }}</span>
              </span>
            </td>
            <td data-label="" class="req-cell-prop">
              <div class="req-prop__text">
                <span class="req-ref">#{{ listing.reference_number || 'N/A' }}</span>
                <div class="req-prop__meta">{{ listing.area || 'No area' }}</div>
              </div>
            </td>
            <td data-label="Type"><span class="req-chip">{{ listing.property_type || 'N/A' }}</span></td>
            <td data-label="Price">
              <strong class="req-price">AED {{ formatPrice(listing.price) }}</strong>
              <div class="small req-purpose" :class="`is-${listing.listing_status}`">{{ listing.listing_status }}</div>
            </td>
            <td data-label="Agent">
              <div v-if="listing.agent" class="req-person">
                <span class="req-ini req-ini--lg">{{ initials(listing.agent.name) }}</span>
                <span class="req-person__text">
                  <span>{{ listing.agent.name }}</span>
                  <span class="small text-muted">{{ listing.agent.email }}</span>
                </span>
              </div>
              <span v-else class="text-muted">Unassigned</span>
            </td>
            <td data-label="Added by">
              <div>{{ listing.added_by?.name || 'N/A' }}</div>
              <div class="small text-muted">{{ formatDate(listing.created_at) }}</div>
            </td>
            <td data-label="Created">
              {{ formatDate(listing.created_at) }}
              <div class="mt-1"><span class="req-wait" :class="`is-${waitingInfo(listing.created_at).level}`"><i :class="waitingInfo(listing.created_at).level === 'stale' ? 'ri-alarm-warning-line' : 'ri-time-line'" aria-hidden="true"></i>Waiting {{ waitingInfo(listing.created_at).label }}</span></div>
            </td>
            <td data-label="" class="req-cell-actions">
              <div class="req-icon-acts">
                <button 
                  @click="viewListing(listing.id)" 
                  class="req-icon-act req-icon-act--view"
                  title="View Details"
                  aria-label="View details"
                >
                  <i class="ri-eye-line"></i>
                </button>
                <button 
                  @click="approveSingle(listing.id)" 
                  class="req-icon-act req-icon-act--ok"
                  :class="{ 'is-busy': approvingIds.includes(listing.id) }"
                  title="Approve"
                  aria-label="Approve"
                  :disabled="approvingIds.includes(listing.id)"
                >
                  <i class="ri-check-line"></i>
                </button>
                <button 
                  @click="openRejectModal(listing)" 
                  class="req-icon-act req-icon-act--no"
                  title="Reject"
                  aria-label="Reject">
                  <i class="ri-close-line"></i>
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="listings.length === 0 && !loading" class="req-empty-row">
            <td colspan="9" class="text-center py-5">
              <svg class="req-empty-art" viewBox="0 0 110 90" aria-hidden="true">
                <ellipse cx="55" cy="84" rx="34" ry="4" fill="#efe8f4" />
                <path d="M18 46 30 18h50l12 28v26a6 6 0 0 1-6 6H24a6 6 0 0 1-6-6z" fill="#f4eef8" stroke="var(--color-primary, #733e87)" stroke-width="3" stroke-linejoin="round" />
                <path d="M18 46h22l5 9h20l5-9h22" fill="none" stroke="var(--color-primary, #733e87)" stroke-width="3" stroke-linejoin="round" />
                <path class="req-empty-spark" d="M92 10l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z" fill="#d4a72c" />
                <path class="req-empty-spark" style="animation-delay:.8s" d="M14 22l1.2 3 3 1.2-3 1.2-1.2 3-1.2-3-3-1.2 3-1.2z" fill="#d4a72c" />
              </svg>
              <p class="mt-3 fw-bold mb-1">No pending approvals found</p>
              <p class="text-muted small mb-0">All caught up. New listings waiting for approval will show up here.</p>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-wrapper mt-4" v-if="pagination && pagination.last_page > 1">
      <nav>
        <ul class="pagination justify-content-center req-pager">
          <li class="page-item" :class="{ disabled: pagination.current_page === 1 }">
            <button class="page-link req-pager__step" @click="changePage(pagination.current_page - 1)" aria-label="Previous page"><i class="ri-arrow-left-s-line" aria-hidden="true"></i><span>Previous</span></button>
          </li>
          <li 
            v-for="page in visiblePages" 
            :key="page" 
            class="page-item" 
            :class="{ active: page === pagination.current_page }"
          >
            <button class="page-link" @click="changePage(page)">{{ page }}</button>
          </li>
          <li class="page-item" :class="{ disabled: pagination.current_page === pagination.last_page }">
            <button class="page-link req-pager__step" @click="changePage(pagination.current_page + 1)" aria-label="Next page"><span>Next</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i></button>
          </li>
        </ul>
      </nav>
    </div>

    <!-- Reject Modal -->
    <div v-if="showRejectModal" class="modal-overlay" @click="showRejectModal = false">
      <div class="modal-content req-modal req-modal--reject" @click.stop style="max-width: 500px;">
        <div class="modal-header">
          <span class="req-modal__badge" aria-hidden="true"><i class="ri-close-line"></i></span>
          <h5>Reject Listing</h5>
          <button class="modal-close" @click="showRejectModal = false">×</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Reason for rejection <span class="text-danger">*</span></label>
            <textarea 
              v-model="rejectReason" 
              class="form-control" 
              rows="4"
              placeholder="Please provide a reason why this listing needs changes..."
            ></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn req-modal__cancel" @click="showRejectModal = false">Cancel</button>
          <button 
            class="btn req-modal__confirm" 
            @click="confirmReject"
            :disabled="!rejectReason.trim() || rejecting"
          >
            {{ rejecting ? 'Rejecting...' : 'Reject Listing' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, onUnmounted } from 'vue';
import api from '@/plugins/axios';
import Swal from 'sweetalert2';
import { openPropertyDetails } from '@/composables/usePropertyDetailsModal';
import vSelect from 'vue-select';
import 'vue-select/dist/vue-select.css';
import { initials, tileStyle, waitingInfo } from '@/utils/requestsUi';
import '../../../css/requests-smart.css';

// Match the start of any word in the name (so "ah" finds "Ahmed", not "Mohamed"), or anywhere in the email
const agentFilterBy = (agent, label, search) => {
  const q = (search || '').trim().toLowerCase();
  if (!q) return true;
  const nameMatch = (agent.name || '').toLowerCase().split(/\s+/).some(w => w.startsWith(q));
  return nameMatch || (agent.email || '').toLowerCase().includes(q);
};
// Match the start of any word in the type name
const typeFilterBy = (type, label, search) => {
  const q = (search || '').trim().toLowerCase();
  if (!q) return true;
  return (type.name || '').toLowerCase().split(/\s+/).some(w => w.startsWith(q));
};
// State
const listings = ref([]);
const loading = ref(false);
const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 15,
  total: 0
});
const filters = ref({
  search: '',
  property_type_id: '',
  agent_id: ''
});
const selectedListings = ref([]);
const selectAll = ref(false);
const approvingIds = ref([]);
const showRejectModal = ref(false);
const rejectReason = ref('');
const rejecting = ref(false);
const currentRejectListing = ref(null);

// Options
const propertyTypes = ref([]);
const agents = ref([]);

// Stats
const approvedToday = ref(0);
const averageResponseTime = ref('2.5h');

// Computed
const totalPending = computed(() => pagination.value?.total || 0);

const visiblePages = computed(() => {
  if (!pagination.value) return [1];
  
  const current = pagination.value.current_page || 1;
  const last = pagination.value.last_page || 1;
  const delta = 2;
  const range = [];
  
  for (let i = Math.max(2, current - delta); i <= Math.min(last - 1, current + delta); i++) {
    range.push(i);
  }
  
  if (current - delta > 2) {
    range.unshift('...');
  }
  if (current + delta < last - 1) {
    range.push('...');
  }
  
  range.unshift(1);
  if (last !== 1) range.push(last);
  
  return range;
});

// Methods
const formatPrice = (price) => {
  if (!price) return '0';
  return new Intl.NumberFormat('en-US').format(price);
};

const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
};

const fetchPendingApprovals = async () => {
  try {
    loading.value = true;
    const response = await api.get('/listings/pending-approvals', {
      params: {
        page: pagination.value.current_page,
        per_page: pagination.value.per_page,
        search: filters.value.search || undefined,
        property_type_id: filters.value.property_type_id || undefined,
        agent_id: filters.value.agent_id || undefined
      }
    });
    
    if (response.data.status) {
      listings.value = response.data.data || [];
      pagination.value = response.data.pagination || {
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0
      };
      
      // Reset selections
      selectedListings.value = [];
      selectAll.value = false;
    } else {
      console.error('API returned status false:', response.data.message);
      listings.value = [];
    }
  } catch (error) {
    console.error('Error fetching pending approvals:', error);
    listings.value = [];
    pagination.value = {
      current_page: 1,
      last_page: 1,
      per_page: 15,
      total: 0
    };
    Swal.fire('Error', 'Failed to load pending approvals', 'error');
  } finally {
    loading.value = false;
  }
};

const fetchOptions = async () => {
  try {
    const [typesRes, agentsRes] = await Promise.all([
      api.get('/listings/property-types').catch(() => ({ data: { data: [] } })),
      api.get('/listings/agents').catch(() => ({ data: { data: [] } }))
    ]);
    
    propertyTypes.value = typesRes.data?.data || [];
    agents.value = agentsRes.data?.data || [];
  } catch (error) {
    console.error('Error fetching options:', error);
    propertyTypes.value = [];
    agents.value = [];
  }
};

const approveSingle = async (listingId) => {
  const result = await Swal.fire({
    title: 'Approve Listing?',
    text: 'This listing will be visible to all users once approved.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#28a745',
    confirmButtonText: 'Yes, Approve',
    cancelButtonText: 'Cancel'
  });
  
  if (!result.isConfirmed) return;
  
  try {
    approvingIds.value.push(listingId);
    const response = await api.patch(`/listings/properties/${listingId}/approve`);
    
    if (response.data.status) {
      Swal.fire('Approved!', 'Listing has been approved successfully.', 'success');
      fetchPendingApprovals();
      
      // Remove from selected
      const index = selectedListings.value.indexOf(listingId);
      if (index > -1) selectedListings.value.splice(index, 1);
    }
  } catch (error) {
    Swal.fire('Error', error.response?.data?.message || 'Failed to approve listing', 'error');
  } finally {
    approvingIds.value = approvingIds.value.filter(id => id !== listingId);
  }
};

const openRejectModal = (listing) => {
  currentRejectListing.value = listing;
  rejectReason.value = '';
  showRejectModal.value = true;
};

const confirmReject = async () => {
  if (!rejectReason.value.trim()) {
    Swal.fire('Warning', 'Please provide a reason for rejection', 'warning');
    return;
  }
  
  try {
    rejecting.value = true;
    const response = await api.patch(`/listings/properties/${currentRejectListing.value.id}/reject`, {
      reason: rejectReason.value
    });
    
    if (response.data.status) {
      Swal.fire('Rejected', 'Listing has been rejected and the agent has been notified.', 'success');
      showRejectModal.value = false;
      fetchPendingApprovals();
    }
  } catch (error) {
    Swal.fire('Error', error.response?.data?.message || 'Failed to reject listing', 'error');
  } finally {
    rejecting.value = false;
    currentRejectListing.value = null;
  }
};

const batchApprove = async () => {
  if (selectedListings.value.length === 0) {
    Swal.fire('Warning', 'Please select at least one listing to approve', 'warning');
    return;
  }
  
  const result = await Swal.fire({
    title: `Approve ${selectedListings.value.length} Listings?`,
    text: 'All selected listings will be approved and become visible to users.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#28a745',
    confirmButtonText: 'Yes, Approve All',
    cancelButtonText: 'Cancel'
  });
  
  if (!result.isConfirmed) return;
  
  try {
    const response = await api.post('/listings/batch-approve', {
      listing_ids: selectedListings.value,
      action: 'approve'
    });
    
    if (response.data.status) {
      Swal.fire('Success', response.data.message, 'success');
      selectedListings.value = [];
      selectAll.value = false;
      fetchPendingApprovals();
    }
  } catch (error) {
    Swal.fire('Error', error.response?.data?.message || 'Failed to approve listings', 'error');
  }
};

const toggleSelectAll = () => {
  if (selectAll.value) {
    selectedListings.value = listings.value.map(l => l.id);
  } else {
    selectedListings.value = [];
  }
};

const viewListing = (listingId) => {
  // Listing may have been approved / rejected from inside the popup.
  openPropertyDetails(listingId, { onClose: fetchPendingApprovals });
};

const changePage = (page) => {
  if (page < 1 || page > pagination.value.last_page) return;
  pagination.value.current_page = page;
  fetchPendingApprovals();
};

// Debounced search
let searchTimeout;
const debouncedSearch = () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    pagination.value.current_page = 1;
    fetchPendingApprovals();
  }, 500);
};

// Watch for filter changes
watch(() => [filters.value.property_type_id, filters.value.agent_id], () => {
  pagination.value.current_page = 1;
  fetchPendingApprovals();
});

onMounted(() => {
  fetchPendingApprovals();
  fetchOptions();
});

onUnmounted(() => {
  if (searchTimeout) clearTimeout(searchTimeout);
});
</script>

<style scoped>
.pending-approvals-container {
  padding: 20px;
}

.stat-card {
  background: white;
  border-radius: 12px;
  padding: 20px;
  text-align: center;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.stat-card h4 {
  font-size: 28px;
  font-weight: bold;
  margin-bottom: 8px;
  color: #0B0736;
}

.stat-card p {
  margin: 0;
  color: #666;
  font-size: 14px;
}

.filters-bar {
  background: white;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.table {
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.table thead th {
  background: #f8f9fa;
  border-bottom: 2px solid #dee2e6;
  padding: 12px;
}

.listing-thumbnail {
  width: 60px;
  height: 60px;
  object-fit: cover;
  border-radius: 8px;
}

.btn-group {
  gap: 5px;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  background: white;
  border-radius: 12px;
  max-width: 500px;
  width: 90%;
}

.modal-header {
  padding: 20px;
  border-bottom: 1px solid #dee2e6;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-body {
  padding: 20px;
}

.modal-footer {
  padding: 20px;
  border-top: 1px solid #dee2e6;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.modal-close {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
}
.agent-v-select :deep(.vs__dropdown-toggle) {
  min-height: 38px;
  border: 1px solid #ced4da;
  border-radius: 0.375rem;
  background: #fff;
}
</style>
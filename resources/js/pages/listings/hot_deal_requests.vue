<template>
    <div class="dashboard-main-body requests-smart">
        <Breadcrumb title="Hot Deal Requests" :breadcrumbs="[
            { name: 'Hot Deal Requests' }
        ]" />

        <div class="card basic-data-table">
            <div class="card-body">

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="table bordered-table mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Property</th>
                                <th>Requested By</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="(req, rowIndex) in hotDealRequests" :key="req.id" class="req-row" :style="{ '--row-i': rowIndex }">
                                <td data-label="" class="req-cell-ref"><span class="req-ref">#{{ req.id }}<small>{{ timeAgo(req.created_at) }}</small></span></td>

                               <td data-label="" class="req-cell-prop">
                                    <div class="req-prop" style="cursor: pointer;" @click="viewProperty(req.listing?.id)">
                                        <span class="req-tile req-tile--hot" :style="tileStyle(req.listing?.area?.title)"><i class="ri-fire-fill req-hot-flame" aria-hidden="true"></i><img v-if="req.listing?.card_image" :src="req.listing.card_image" class="req-tile__img" alt="" loading="lazy" @error="$event.target.style.display = 'none'" /><span v-if="req.listing?.card_image" class="req-tile__flame" aria-hidden="true"><i class="ri-fire-fill"></i></span></span>
                                        <div class="req-prop__text">
                                            <b>{{ req.listing?.area?.title || '-' }}</b>
                                            <div class="req-prop__meta">
                                                <em>{{ formatPrice(req.listing?.price) || '-' }}</em>
                                                <template v-if="req.listing?.number_of_bedrooms"> · {{ req.listing?.number_of_bedrooms  || '-' }} Beds</template>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Requested by">
                                    <PersonHoverCard
                                        v-if="req.requester?.id"
                                        :user-id="req.requester?.id"
                                        :name="req.requester?.name"
                                        @click="openUserProfile(req.requester?.id)"
                                    >
                                        <span class="req-person" style="cursor: pointer;"><span class="req-ini req-ini--lg">{{ initials(req.requester?.name) }}</span>{{ req.requester?.name }}</span>
                                    </PersonHoverCard>
                                    <span v-else class="req-person"><span class="req-ini req-ini--lg">{{ initials(req.requester?.name) }}</span>{{ req.requester?.name }}</span>
                                </td>

                                <td data-label="Date">
                                    <div class="req-view req-view--date" :title="formatDate(req.created_at)">
                                        <span class="req-view__cal" aria-hidden="true"><i class="req-view__rings"></i><b>{{ viewingInfo(req.created_at).mon }}</b><strong>{{ viewingInfo(req.created_at).day }}</strong><small>{{ viewingInfo(req.created_at).wd }}</small></span>
                                        <span class="req-view__text">
                                            <span class="req-view__time"><i class="ri-time-line" aria-hidden="true"></i>{{ viewingInfo(req.created_at).time }}</span>
                                            <em>{{ viewingInfo(req.created_at).rel }}</em>
                                        </span>
                                    </div>
                                    <div v-if="req.status=='pending'" class="mt-1"><span class="req-wait" :class="`is-${waitingInfo(req.created_at).level}`"><i :class="waitingInfo(req.created_at).level === 'stale' ? 'ri-alarm-warning-line' : 'ri-time-line'" aria-hidden="true"></i>Waiting {{ waitingInfo(req.created_at).label }}</span></div>
                                </td>

                                <td data-label="Status">
                                    <span class="req-stamp" :class="`req-stamp--${req.status}`">{{ req.status }}</span>
                                </td>

                                <td data-label="" class="req-cell-actions">
                                    <div class="req-act-row">
                                    <button 
                                    v-if="req.status=='pending'"
                                        class="req-act req-act--ok"
                                        @click="openAction(req.id, 'approve')"
                                    >
                                        <i class="ri-check-line" aria-hidden="true"></i>Approve
                                    </button>

                                    <button 
                                       v-if="req.status=='pending'"
                                        class="req-act req-act--no"
                                        @click="openAction(req.id, 'reject')"
                                    >
                                        <i class="ri-close-line" aria-hidden="true"></i>Reject
                                    </button>
                                      <button 
                                            class="req-act req-act--view"
                                            @click="viewProperty(req.listing?.id)"
                                        >
                                            <i class="ri-eye-line" aria-hidden="true"></i>View
                                    </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                        <!-- Pagination -->
                        <div v-if="pagination.last_page > 1" class="pagination-wrapper mt-4">
                            <nav>
                                <ul class="pagination justify-content-center req-pager">
                                    <li class="page-item" :class="{ disabled: pagination.current_page === 1 }">
                                        <button class="page-link req-pager__step" @click="changePage(pagination.current_page - 1)" aria-label="Previous page">
                                            <i class="ri-arrow-left-s-line" aria-hidden="true"></i><span>Previous</span>
                                        </button>
                                    </li>
                                    
                                    <li 
                                        v-for="page in visiblePages" 
                                        :key="page" 
                                        class="page-item" 
                                        :class="{ active: page === pagination.current_page }"
                                    >
                                        <button class="page-link" @click="changePage(page)">
                                            {{ page }}
                                        </button>
                                    </li>
                                    
                                    <li class="page-item" :class="{ disabled: pagination.current_page === pagination.last_page }">
                                        <button class="page-link req-pager__step" @click="changePage(pagination.current_page + 1)" aria-label="Next page">
                                            <span>Next</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                                        </button>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                        
                        <!-- Info -->
                        <div class="text-center text-muted mt-2 small req-pager-info" v-if="pagination.total > 0">
                            Showing {{ ((pagination.current_page - 1) * pagination.per_page) + 1 }} 
                            to {{ Math.min(pagination.current_page * pagination.per_page, pagination.total) }} 
                            of {{ pagination.total }} requests
                        </div>
                    <!-- Empty -->
                    <div v-if="!loading && hotDealRequests.length === 0" class="text-center py-5">
                        <svg class="req-empty-art" viewBox="0 0 110 90" aria-hidden="true">
                            <ellipse cx="55" cy="84" rx="34" ry="4" fill="#efe8f4" />
                            <path d="M18 46 30 18h50l12 28v26a6 6 0 0 1-6 6H24a6 6 0 0 1-6-6z" fill="#f4eef8" stroke="var(--color-primary, #733e87)" stroke-width="3" stroke-linejoin="round" />
                            <path d="M18 46h22l5 9h20l5-9h22" fill="none" stroke="var(--color-primary, #733e87)" stroke-width="3" stroke-linejoin="round" />
                            <path class="req-empty-spark" d="M92 10l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z" fill="#d4a72c" />
                            <path class="req-empty-spark" style="animation-delay:.8s" d="M14 22l1.2 3 3 1.2-3 1.2-1.2 3-1.2-3-3-1.2 3-1.2z" fill="#d4a72c" />
                        </svg>
                        <h5 class="mt-3">No Requests</h5>
                        <p class="text-muted mb-0">Hot deal requests will show up here.</p>
                    </div>

                    <!-- Loading -->
                    <div v-if="loading" role="status">
                        <span class="visually-hidden">Loading requests...</span>
                        <div class="req-skeleton" aria-hidden="true">
                            <div v-for="n in 6" :key="n" class="req-skeleton__row">
                                <span class="req-bone" style="width: 6%"></span>
                                <span class="req-bone" :style="{ width: (20 + (n % 3) * 6) + '%' }"></span>
                                <span class="req-bone" style="width: 16%"></span>
                                <span class="req-bone" style="width: 14%"></span>
                                <span class="req-bone req-bone--chip"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="selectedId" class="modal-overlay">
            <div class="modal-content req-modal" :class="actionType === 'approve' ? 'req-modal--approve' : 'req-modal--reject'" @click.stop>

                <div class="modal-header">
                    <span class="req-modal__badge" aria-hidden="true"><i :class="actionType === 'approve' ? 'ri-check-line' : 'ri-close-line'"></i></span>
                    <h5>{{ actionType === 'approve' ? 'Approve' : 'Reject' }} Request</h5>
                    <button class="btn-close" @click="selectedId = null"></button>
                </div>

                <div class="modal-body">
                    <textarea 
                        v-model="comments"
                        class="form-control req-modal__note"
                        rows="3"
                        placeholder="Write comment..."
                    ></textarea>
                </div>

                <div class="modal-footer">
                    <button class="btn req-modal__cancel" @click="selectedId = null">
                        Cancel
                    </button>

                    <button class="btn req-modal__confirm" @click="submitAction">
                        <i :class="actionType === 'approve' ? 'ri-check-line' : 'ri-close-line'" aria-hidden="true"></i>
                        Confirm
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
import { ref, onMounted,computed } from 'vue'
import Swal from 'sweetalert2'
import api from '@/plugins/axios'
import PersonHoverCard from '@/components/shared/PersonHoverCard.vue'
import ProfilePopup from '@/components/kanban/shared/ProfilePopup.vue'
import { openPropertyDetails } from '@/composables/usePropertyDetailsModal'
import { initials, tileStyle, timeAgo, viewingInfo, waitingInfo } from '@/utils/requestsUi'
import '../../../css/requests-smart.css'

const showProfilePopup = ref(false)
const profileUserId = ref(null)
function openUserProfile(userId) {
    if (userId) {
        profileUserId.value = userId
        showProfilePopup.value = true
    }
}
function closeProfilePopup() {
    showProfilePopup.value = false
    profileUserId.value = null
}

const hotDealRequests = ref([])
const loading = ref(false)

const selectedId = ref(null)
const actionType = ref(null)
const comments = ref('')

const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 50,
    total: 0
})
onMounted(() => {
    fetchRequests()
})
function viewProperty(id) {
    if (!id) return
    openPropertyDetails(id, { onClose: () => fetchRequests(pagination.value.current_page) })
}
function formatPrice(price) {
    return price ? new Intl.NumberFormat().format(price) + ' AED' : '-'
}
async function fetchRequests(page = 1) {
    try {
        loading.value = true

        const res = await api.get('/listings/hot-deal-requests/pending', {
            params: { page, per_page: 50 }
        })
        
        console.log('API Response:', res.data)

        if (res.data.status) {
            // ✅ التصحيح - البيانات موجودة في res.data.data.data
            if (res.data.data && Array.isArray(res.data.data.data)) {
                hotDealRequests.value = res.data.data.data
                // حفظ معلومات الباجنيشن
                pagination.value = {
                    current_page: res.data.data.current_page,
                    last_page: res.data.data.last_page,
                    per_page: res.data.data.per_page,
                    total: res.data.data.total
                }
            } 
            // Fallback إذا كانت المصفوفة مباشرة
            else if (Array.isArray(res.data.data)) {
                hotDealRequests.value = res.data.data
            }
            else {
                hotDealRequests.value = []
            }
        }

    } catch (e) {
        console.error('Error:', e)
        Swal.fire('Error', 'Failed to load requests', 'error')
    } finally {
        loading.value = false
    }
}

function openAction(id, type) {
    selectedId.value = id
    actionType.value = type
    comments.value = ''
}

async function submitAction() {
    try {
        await api.post(`/listings/hot-deal-requests/${selectedId.value}/process`, {
            action: actionType.value,
            comments: comments.value
        })

        Swal.fire('Success', 'Request processed', 'success')

        selectedId.value = null
        fetchRequests()

    } catch (e) {
        Swal.fire('Error', 'Failed to process', 'error')
    }
}

function formatDate(date) {
    return new Date(date).toLocaleString()
}
const visiblePages = computed(() => {
    const current = pagination.value.current_page
    const last = pagination.value.last_page
    const delta = 2
    const range = []
    
    for (let i = Math.max(2, current - delta); i <= Math.min(last - 1, current + delta); i++) {
        range.push(i)
    }
    
    if (current - delta > 2) {
        range.unshift('...')
    }
    if (current + delta < last - 1) {
        range.push('...')
    }
    
    range.unshift(1)
    if (last !== 1) range.push(last)
    
    return range
})

function changePage(page) {
    if (page < 1 || page > pagination.value.last_page) return
    pagination.value.current_page = page
    fetchRequests(page)
}
</script>
<style scoped>
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 8px;
    width: 400px;
    padding: 20px;
}
.modal-header h5{
    font-size:20px !important;
}
.modal-footer{
    margin-top:20px !important;
}
.btn{
    margin:5px !important;
}
</style>
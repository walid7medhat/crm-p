<template>
    <div class=" p-0  mb-0">
        <div class="lead-created-timeline">
            <!-- Date above timeline -->
            <!--<div class="timeline-date-row">-->
            <!--    <span class="timeline-date-text"></span>-->
            <!--</div>-->
            <!-- Timeline line + icon + card -->
            <div class="timeline-row">
                <div class="timeline-track">
                    <div class="timeline-line"></div>
                    <div class="timeline-marker timeline-marker-info">
                        <iconify-icon icon="lucide:info" class="timeline-marker-icon"></iconify-icon>
                    </div>
                </div>
                <div class="lead-created-card">
                    <div class="lead-created-card-header">
                        <span class="lead-created-title">
                            {{ lead?.created_info_is_assign_date ? 'Lead Assigned :' : 'Lead Created :' }}
                        </span>
                        <span class="lead-created-time">{{ dateLabel }} {{ timeLabel }}</span>
                    </div>
                    <div class="lead-created-card-body" >
                        <div class="lead-created-row lead-created-row-main">
                            <div class="d-flex align-items-center gap-1">
                                <span class="lead-created-label">Lead Name :</span>
                                <span class="lead-created-value">{{ leadName }}</span>
                            </div>
                            <div
                            v-if="!lead?.hide_created_info"
                                class="lead-created-avatar person-hover-anchor"
                                :title="creatorTooltip"
                                @mouseenter="showCreatorCard = true"
                                @mouseleave="showCreatorCard = false"
                                @click.stop="openPersonProfile(props.lead, 'assigned', $event)"
                            >
                                <img
                                    v-if="creatorAvatar"
                                    :src="creatorAvatar"
                                    class="lead-created-avatar-img"
                                    :alt="creatorName"
                                />
                                <div v-else class="lead-created-avatar-placeholder">
                                    <iconify-icon icon="lucide:user" class="lead-created-avatar-icon"></iconify-icon>
                                </div>
                                <transition name="person-card-pop">
                                    <div v-if="showCreatorCard" class="person-hover-card">
                                        <div class="person-hover-head">
                                            <img
                                                v-if="creatorAvatar"
                                                :src="creatorAvatar"
                                                alt=""
                                                class="person-hover-avatar"
                                            />
                                            <div v-else class="person-hover-avatar person-hover-avatar-fallback">
                                                <iconify-icon icon="lucide:user" class="lead-created-avatar-icon"></iconify-icon>
                                            </div>
                                            <div>
                                                <div class="person-hover-name">{{ creatorName || '—' }}</div>
                                                <div class="person-hover-role">{{ creatorRole || 'Team Member' }}</div>
                                            </div>
                                        </div>
                                        <div class="person-hover-line">
                                            <span>Reports To</span>
                                            <b>{{ creatorManager || 'Not specified' }}</b>
                                        </div>
                                        <div class="person-hover-line">
                                            <span>Branch</span>
                                            <b>{{ creatorBranch || branch || 'Not specified' }}</b>
                                        </div>
                                    </div>
                                </transition>
                            </div>
                        </div>
                        <div v-if="source || canEditSource" class="lead-created-row lead-created-row-source">
                            <span class="lead-created-label">Source :</span>
                            <span class="lead-created-value">{{ sourceLabel }}</span>
                            <button
                                v-if="canEditSource && !editingSource"
                                type="button"
                                class="lcs-edit-btn"
                                title="Edit source"
                                aria-label="Edit source"
                                @click="startSourceEdit"
                            >
                                <iconify-icon icon="lucide:pencil"></iconify-icon>
                            </button>
                        </div>
                        <div v-if="referrerLabel && !editingSource" class="lead-created-row">
                            <span class="lead-created-label">Referred by :</span>
                            <span class="lead-created-value">{{ referrerLabel }}</span>
                        </div>

                        <!-- Source edit (can_edit_source only) — same look as the edit-form sections -->
                        <div v-if="editingSource" class="lcs-section">
                            <div class="lcs-section-title">Lead Source</div>

                            <div class="lcs-group">
                                <label class="lcs-label">Source <span class="text-danger">*</span></label>
                                <v-select
                                    v-model="sourceForm.lead_source"
                                    :options="sourceOptions"
                                    :reduce="option => option.value"
                                    label="text"
                                    placeholder="Select Source"
                                    :loading="loadingSources"
                                    :clearable="false"
                                    class="lcs-select"
                                >
                                    <template #open-indicator="{ attributes }">
                                        <span v-bind="attributes">
                                            <iconify-icon icon="lucide:chevron-down" class="lcs-select__chevron"></iconify-icon>
                                        </span>
                                    </template>
                                </v-select>
                            </div>

                            <div v-if="isReferral" class="referral-panel">
                                <div class="referral-panel__head">
                                    <span class="referral-panel__icon" aria-hidden="true">
                                        <iconify-icon icon="lucide:users"></iconify-icon>
                                    </span>
                                    <div>
                                        <div class="referral-panel__title">Referral Information</div>
                                        <div class="referral-panel__hint">Who referred this lead?</div>
                                    </div>
                                </div>

                                <div class="referral-types" role="radiogroup" aria-label="Referral type">
                                    <button
                                        v-for="option in referralTypeOptions"
                                        :key="option.value"
                                        type="button"
                                        class="referral-type"
                                        :class="{ 'is-active': sourceForm.referral_type === option.value }"
                                        :aria-pressed="sourceForm.referral_type === option.value"
                                        @click="setReferralType(option.value)"
                                    >
                                        <iconify-icon :icon="option.icon"></iconify-icon>
                                        <span>{{ option.text }}</span>
                                    </button>
                                </div>

                                <div v-if="sourceForm.referral_type === 'existing'" class="referral-fields">
                                    <label class="lcs-label">Client <span class="text-danger">*</span></label>
                                    <div v-if="pickedClient" class="referral-picked">
                                        <span class="referral-picked__avatar">{{ clientInitials(pickedClient) }}</span>
                                        <div class="referral-picked__meta">
                                            <strong>{{ clientName(pickedClient) }}</strong>
                                            <span>{{ clientPhone(pickedClient) }}</span>
                                        </div>
                                        <button type="button" class="referral-picked__clear" @click="pickedClient = null">Change</button>
                                    </div>
                                    <div v-else>
                                        <div class="referral-search__box">
                                            <iconify-icon icon="lucide:search" class="referral-search__icon"></iconify-icon>
                                            <input
                                                v-model="clientPhoneQuery"
                                                type="search"
                                                class="referral-search__input"
                                                placeholder="Search by name or phone"
                                                autocomplete="off"
                                            />
                                            <span v-if="loadingClients" class="referral-search__loading">Loading</span>
                                        </div>
                                        <div v-if="phoneMatches.length" class="referral-results">
                                            <button
                                                v-for="client in phoneMatches"
                                                :key="client.id"
                                                type="button"
                                                class="referral-result"
                                                @click="pickClient(client)"
                                            >
                                                <span class="referral-result__name">{{ clientName(client) }}</span>
                                                <span class="referral-result__phone">{{ clientPhone(client) }}</span>
                                            </button>
                                        </div>
                                        <p v-else-if="showNoPhoneMatches" class="referral-search__status">No client found.</p>
                                        <p v-else class="referral-search__status">Type a name (2+ letters) or any 3+ digits of the phone.</p>
                                    </div>
                                </div>

                                <div v-else-if="sourceForm.referral_type === 'other'" class="referral-other-grid">
                                    <div>
                                        <label class="lcs-label">Name <span class="text-danger">*</span></label>
                                        <b-form-input
                                            v-model="sourceForm.source_client_name"
                                            placeholder="Referrer name"
                                            class="lcs-input"
                                        />
                                    </div>
                                    <div>
                                        <label class="lcs-label">Phone <span class="text-danger">*</span></label>
                                        <CrmPhoneInput
                                            v-model="sourceForm.source_client_phone"
                                            placeholder="Phone number"
                                            auto-detect-country
                                        />
                                    </div>
                                </div>
                            </div>

                            <div v-if="sourceError" class="invalid-feedback d-block">{{ sourceError }}</div>

                            <div class="lcs-actions">
                                <button type="button" class="lcs-btn" :disabled="savingSource" @click="cancelSourceEdit">Cancel</button>
                                <button type="button" class="lcs-btn lcs-btn--primary" :disabled="savingSource" @click="saveSource">
                                    {{ savingSource ? 'Saving…' : 'Save' }}
                                </button>
                            </div>
                        </div>
                        <div v-if="branch" class="lead-created-row">
                            <span class="lead-created-label">Lead Branch Source :</span>
                            <span class="lead-created-value">{{ branch }}</span>
                        </div>
                        <!-- <div v-if="branchOffice" class="lead-created-row">-->
                        <!--    <span class="lead-created-label">Lead Branch :</span>-->
                        <!--    <span class="lead-created-value">{{ branchOffice }}</span>-->
                        <!--</div>-->
                        
                    </div>
                </div>
            </div>
        </div>
    </div>
       <ProfilePopup 
        v-model="showProfilePopup"
        :user-id="profileUserId"
        @update:model-value="closeProfilePopup"
    />
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import api from '@/plugins/axios'
import { isNonEmptyPhoneValid } from '@/utils/phone'
import vSelect from 'vue-select'
import 'vue-select/dist/vue-select.css'
import { BFormInput } from 'bootstrap-vue-3'
import CrmPhoneInput from '@/components/common/CrmPhoneInput.vue'
import ProfilePopup from '../shared/ProfilePopup.vue'

const props = defineProps({
    lead: {
        type: Object,
        default: null
    }
})

const emit = defineEmits(['source-updated'])

// ---- Source edit (PATCH /leads/{id}/source, can_edit_source only) ----
const canEditSource = computed(() => !!props.lead?.can_edit_source)
const editingSource = ref(false)
const savingSource = ref(false)
const sourceError = ref('')
const sourceForm = ref({ lead_source: '', referral_type: null, source_client_name: '', source_client_phone: '' })
const apiSources = ref([])
const loadingSources = ref(false)
const loadingClients = ref(false)
const clientPhoneQuery = ref('')
const pickedClient = ref(null)
const phoneMatches = ref([])
let referralSearchTimer = null
let referralSearchToken = 0

const referralTypeOptions = [
    { value: 'existing', text: 'Existing Client', icon: 'lucide:user-check' },
    { value: 'other', text: 'Other', icon: 'lucide:user-plus' },
]

const isReferralValue = (value) => String(value || '').toLowerCase() === 'referral'
const isReferral = computed(() => sourceForm.value.lead_source === 'referral')

// Admins (can_edit_source) get Referral on top, like the create form; a "Referral" row
// in the sources table is folded into it so it isn't listed twice.
const sourceOptions = computed(() => {
    const list = apiSources.value.filter(o => String(o.value).toLowerCase() !== 'referral')
    const current = props.lead?.lead_source
    if (current && current !== 'referral' && !list.some(o => o.value === current)) {
        list.unshift({ value: current, text: current })
    }
    if (canEditSource.value) list.unshift({ value: 'referral', text: 'Referral' })
    return list
})

const sourceLabel = computed(() => {
    const value = props.lead?.lead_source
    if (!value) return '—'
    return value === 'referral' ? 'Referral' : value
})

const referrerLabel = computed(() => {
    if (!isReferralValue(props.lead?.lead_source)) return ''
    const name = props.lead?.source_client_name
    const phone = props.lead?.source_client_phone
    return [name, phone].filter(Boolean).join(' · ')
})

async function fetchSources() {
    if (apiSources.value.length) return
    loadingSources.value = true
    try {
        const response = await api.get('/sources')
        const data = response.data?.data || response.data || []
        apiSources.value = (Array.isArray(data) ? data : [])
            .filter(s => s?.name)
            .map(s => ({ value: s.name, text: s.name }))
    } catch (error) {
        console.error('Error fetching sources:', error)
    } finally {
        loadingSources.value = false
    }
}

const clientName = (c) =>
    c?.name || c?.lead_name || `${c?.first_name || ''} ${c?.last_name || ''}`.trim() || 'Unnamed client'
const clientPhone = (c) => c?.phone || c?.work_phone || c?.work_phone_2 || ''
const clientInitials = (c) => {
    const parts = clientName(c).split(/\s+/).filter(Boolean)
    return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || '?'
}
const referralQueryDigits = (value) => String(value ?? '')
    .replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
    .replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
    .replace(/\D/g, '')
// Name (2+ letters) or phone (3+ digits).
const referralQueryReady = (value) => (
    /\p{L}/u.test(String(value ?? ''))
        ? String(value).trim().length >= 2
        : referralQueryDigits(value).length >= 3
)
const showNoPhoneMatches = computed(() =>
    !loadingClients.value && referralQueryReady(clientPhoneQuery.value) && phoneMatches.value.length === 0
)

function scheduleReferralSearch() {
    clearTimeout(referralSearchTimer)
    if (!referralQueryReady(clientPhoneQuery.value)) {
        phoneMatches.value = []
        loadingClients.value = false
        return
    }
    loadingClients.value = true
    const token = ++referralSearchToken
    referralSearchTimer = setTimeout(async () => {
        try {
            const response = await api.get('/leads/referral-clients', {
                params: {
                    q: clientPhoneQuery.value,
                    except: props.lead?.id || undefined,
                },
            })
            if (token !== referralSearchToken) return
            const data = response.data?.data || response.data || []
            phoneMatches.value = Array.isArray(data) ? data : []
        } catch (error) {
            if (token !== referralSearchToken) return
            phoneMatches.value = []
            console.error('Error searching referral clients:', error)
        } finally {
            if (token === referralSearchToken) loadingClients.value = false
        }
    }, 250)
}

watch(clientPhoneQuery, scheduleReferralSearch)
onBeforeUnmount(() => clearTimeout(referralSearchTimer))

function pickClient(client) {
    pickedClient.value = client
    clientPhoneQuery.value = ''
}

function setReferralType(type) {
    sourceForm.value.referral_type = type
    sourceError.value = ''
}

function startSourceEdit() {
    const lead = props.lead || {}
    const isExisting = !!lead.is_existing_client_referral
    sourceForm.value = {
        lead_source: isReferralValue(lead.lead_source) ? 'referral' : (lead.lead_source || ''),
        referral_type: isReferralValue(lead.lead_source) ? (isExisting ? 'existing' : 'other') : null,
        source_client_name: isExisting ? '' : (lead.source_client_name || ''),
        source_client_phone: isExisting ? '' : (lead.source_client_phone || ''),
    }
    const referrerId = String(lead.source_relation || '').split(':')[1]
    pickedClient.value = isExisting && referrerId
        ? { id: Number(referrerId), name: lead.source_client_name || '', work_phone: lead.source_client_phone || '' }
        : null
    clientPhoneQuery.value = ''
    phoneMatches.value = []
    sourceError.value = ''
    editingSource.value = true
    fetchSources()
}

function cancelSourceEdit() {
    editingSource.value = false
    sourceError.value = ''
    clientPhoneQuery.value = ''
    phoneMatches.value = []
}

watch(() => sourceForm.value.lead_source, () => { sourceError.value = '' })
watch(() => props.lead?.id, () => { editingSource.value = false })

async function saveSource() {
    const f = sourceForm.value
    if (!f.lead_source) {
        sourceError.value = 'Please select a source'
        return
    }
    const payload = { lead_source: f.lead_source }
    if (f.lead_source === 'referral') {
        if (!f.referral_type) {
            sourceError.value = 'Please choose who referred this lead'
            return
        }
        payload.referral_type = f.referral_type
        if (f.referral_type === 'existing') {
            if (!pickedClient.value?.id) {
                sourceError.value = 'Please select the referring client'
                return
            }
            payload.source_client_id = pickedClient.value.id
        } else {
            if (!f.source_client_name?.trim()) {
                sourceError.value = 'Referrer name is required'
                return
            }
            if (!f.source_client_phone || !isNonEmptyPhoneValid(f.source_client_phone)) {
                sourceError.value = 'Enter a valid referrer phone'
                return
            }
            payload.source_client_name = f.source_client_name.trim()
            payload.source_client_phone = f.source_client_phone
        }
    }

    savingSource.value = true
    sourceError.value = ''
    try {
        const response = await api.patch(`/leads/${props.lead.id}/source`, payload)
        const data = response.data?.data || {}
        emit('source-updated', data)
        editingSource.value = false
        window.$showNotification?.('Lead source updated', 'success')
    } catch (error) {
        const errors = error?.response?.data?.errors
        sourceError.value = (errors && Object.values(errors)[0]?.[0])
            || error?.response?.data?.message
            || 'Could not update the source'
    } finally {
        savingSource.value = false
    }
}

const showProfilePopup = ref(false)
const profileUserId = ref(null)
const profileTriggerType = ref(null)


const openPersonProfile = (task, type, event) => {
    if (event) event.stopPropagation()
    
    const person = props.lead?.added_by_user
    if (!person?.id) return
    
    profileUserId.value = person.id
    profileTriggerType.value = type
    showProfilePopup.value = true
}

const cardDate = computed(() => {
    const raw = props.lead?.created_info_date || props.lead?.created_at
    const d = raw ? new Date(raw) : null
    return d && !isNaN(d.getTime()) ? d : null
})
const dateLabel = computed(() => {
      const d = cardDate.value
    if (!d || isNaN(d.getTime())) return '—'
    const day = d.getDate()
    const months = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC']
    const month = months[d.getMonth()]
    const year = d.getFullYear()
    return `${day} ${month}, ${year}`
})

const timeLabel = computed(() => {
      const d = cardDate.value
    if (!d || isNaN(d.getTime())) return '—'
    const hours = d.getHours()
    const mins = d.getMinutes()
    const ampm = hours >= 12 ? 'PM' : 'AM'
    const h = hours % 12 || 12
    const m = mins < 10 ? `0${mins}` : mins
    return `${h}:${m} ${ampm}`
})

const leadName = computed(() => props.lead?.original_name || props.lead?.lead_name || '—')
const branch = computed(() => {
    const value = props.lead?.original_branch
    if (!value) return '—'
    return String(value).replace(/\b\w/g, (c) => c.toUpperCase())
})
const branchOffice=computed(() => props.lead?.office_branch ||  '—')
const source = computed(() => props.lead?.lead_source || null)
const creator = computed(() => props.lead?.added_by_user || null)

const creatorInactive = computed(() => {
    const s = creator.value?.status
    if (s === undefined || s === null || s === '') return false
    return !(s === 'active' || s === 1 || s === '1' || s === true)
})

const creatorBranchName = computed(() => {
    const u = creator.value
    const value = u?.branch_name || u?.admin_parent_name || u?.office_name || props.lead?.original_branch || null
    return value ? String(value).replace(/\b\w/g, (c) => c.toUpperCase()) : null
})

// Inactive creator: show the branch instead of the name
const creatorName = computed(() => {
    if (creatorInactive.value) return creatorBranchName.value || '—'
    return creator.value?.name || '—'
})

const creatorRole = computed(() => {
    if (creatorInactive.value) return null
    const role = creator.value?.role_name
    if (!role) return null
    return String(role).replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())
})

const creatorManager = computed(() => (creatorInactive.value ? null : creator.value?.parent_name || null))

const creatorBranch = computed(() => creatorBranchName.value)
const creatorId = computed(() => props.lead?.added_by_user?.id || '—')
const creatorAvatar = computed(() => props.lead?.added_by_user?.avatar || null)


const creatorTooltip = computed(() => creatorName.value !== '—' ? `Created by ${creatorName.value}` : 'Created by')
const showCreatorCard = ref(false)
</script>

<style scoped>
.lead-created-section {
    border: none;
}

.modal-title {
    font-size: 14px;
    font-weight: 400;
    color: #0B0736;
}

.lead-created-timeline {
    position: relative;
}

.timeline-date-row {
    margin-bottom: 6px;
}

.timeline-date-text {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}

.timeline-row {
    display: flex;
    gap: 0;
    align-items: flex-start;
}

.timeline-track {
    position: relative;
    flex-shrink: 0;
    width: 24px;
    padding-top: 8px;
}

.timeline-line {
    position: absolute;
    left: 11px;
    top: 24px;
    bottom: -8px;
    width: 2px;
    background: #E2E8F0;
    border-radius: 1px;
}

.timeline-marker {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 1;
}

.timeline-marker-info {
    background: #1e3a5f;
}

.timeline-marker-icon {
    font-size: 12px;
    color: #fff;
}

.lead-created-card {
    flex: 1;
    min-width: 0;
    background: #fff;
    border: none;
    border-radius: 10px;
    padding: 12px 14px;
    padding-right: 14px;
    box-shadow: none;
    position: relative;
}

.lead-created-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.lead-created-title {
    font-size: 14px;
    font-weight: 500;
    color: #475569;
}

.lead-created-time {
    font-size: 13px;
    font-weight: 400;
    color: #64748B;
}

.lead-created-card-body {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.lead-created-row {
    display: flex;
    flex-direction: row;
    gap: 2px;
}

.lead-created-row-main {
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.lead-created-label {
    font-size: 12px;
    font-weight: 400;
    color: #64748B;
}

.lead-created-value {
    font-size: 13px;
    font-weight: 600;
    color: #0B0736;
}

.lead-created-avatar {
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    cursor: default;
}

.person-hover-anchor {
    position: relative;
    overflow: visible;
}

.person-card-pop-enter-active,
.person-card-pop-leave-active {
    transition: opacity 0.14s ease, transform 0.14s ease;
}

.person-card-pop-enter-from,
.person-card-pop-leave-to {
    opacity: 0;
    transform: translateY(4px) scale(0.98);
}

.person-hover-card {
    position: absolute;
    bottom: calc(100% + 8px);
    right: 0;
    top: auto;
    left: auto;
    transform: none;
    width: 188px;
    z-index: 3000;
    border-radius: 11px;
    border: 1px solid #eadff0;
    background: #ffffff;
    box-shadow: 0 12px 28px rgba(76, 29, 110, 0.16);
    backdrop-filter: none;
    padding: 8px 9px 7px;
}

.person-hover-head {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 6px;
    min-width: 0;
}

.person-hover-avatar {
    width: 24px;
    height: 24px;
    border-radius: 999px;
    object-fit: cover;
    flex-shrink: 0;
    box-shadow: 0 0 0 2px #f4e9f8;
}

.person-hover-avatar-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
}

.person-hover-name {
    font-size: 12px;
    font-weight: 700;
    color: #1c1424;
    line-height: 1.15;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.person-hover-role {
    margin-top: 1px;
    font-size: 10px;
    font-weight: 600;
    color: var(--color-primary);
    line-height: 1.15;
}

.person-hover-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 10px;
    padding-top: 4px;
    margin-top: 4px;
    border-top: 1px solid #f3eaf6;
}

.person-hover-line span {
    color: #94a3b8;
    font-weight: 600;
    flex-shrink: 0;
}

.person-hover-line b {
    color: #1c1424;
    font-weight: 700;
    text-align: right;
    max-width: 108px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.lead-created-avatar-img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}

.lead-created-avatar-placeholder {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: #F3F4F6;
    border: 1px solid #E5E7EB;
    display: flex;
    align-items: center;
    justify-content: center;
}

.lead-created-avatar-icon {
    font-size: 16px;
    color: #9CA3AF;
}

.radius-12 {
    border-radius: 12px;
}

/* ---- Source edit (matches EditLead .info-section.section-highlight) ---- */
.lead-created-row-source {
    align-items: center;
}

.lcs-edit-btn {
    margin-left: 6px;
    width: 22px;
    height: 22px;
    border: none;
    border-radius: 6px;
    background: transparent;
    color: var(--color-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    cursor: pointer;
    transition: background 0.15s ease;
}

.lcs-edit-btn:hover {
    background: rgba(var(--color-primary-rgb), 0.08);
}

.lcs-section {
    border-radius: 14px;
    padding: 12px 14px;
    animation: lcs-highlight-pulse 0.5s ease-in-out 3;
    border: 2px solid var(--color-primary);
    background: linear-gradient(90deg, #FFF8E7, #FFFFFF);
    box-shadow: 0 0 0 2px rgba(250, 163, 0, 0.2);
    transition: all 0.3s ease;
    font-family: 'Montserrat';
}

@keyframes lcs-highlight-pulse {
    0% { border-color: var(--color-primary); box-shadow: 0 0 0 0 rgba(250, 163, 0, 0.4); }
    50% { border-color: #FFD700; box-shadow: 0 0 0 4px rgba(250, 163, 0, 0.2); }
    100% { border-color: var(--color-primary); box-shadow: 0 0 0 0 rgba(250, 163, 0, 0); }
}

.lcs-section-title {
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 8px;
}

.lcs-group {
    margin-bottom: 12px;
}

.lcs-label {
    display: block;
    font-size: 12px;
    font-weight: 300;
    color: #666666;
    margin-top: 5px;
    margin-bottom: 5px;
    line-height: 10px;
}

.lcs-select {
    font-family: 'Montserrat';
}

.lcs-select :deep(.vs__dropdown-toggle) {
    min-height: 42px;
    height: 42px;
    border-radius: 10px;
    border: 1px solid #E2E8F0;
    background: #fff;
    padding: 0 8px;
    display: flex;
    align-items: center;
}

.lcs-select :deep(.vs__selected-options) {
    flex-wrap: nowrap;
    overflow: hidden;
    align-items: center;
}

.lcs-select :deep(.vs__selected),
.lcs-select :deep(.vs__search) {
    font-size: 13px;
    color: #64748B;
    margin: 0;
    padding: 0 4px;
}

.lcs-select :deep(.vs__dropdown-menu) {
    z-index: 3100;
    max-height: 240px;
    border-radius: 10px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.1);
}

.lcs-select :deep(.vs__dropdown-option) {
    font-size: 13px;
    padding: 8px 12px;
}

.lcs-select :deep(.vs__dropdown-option--highlight) {
    background: rgba(var(--color-primary-rgb), 0.1);
    color: var(--color-primary);
}

.lcs-select__chevron {
    font-size: 16px;
    color: #64748B;
}

.lcs-input,
.lcs-section :deep(.lcs-input) {
    height: 42px !important;
    padding: 0 12px !important;
    border-radius: 10px !important;
    border: 1px solid #E2E8F0 !important;
    font-size: 13px !important;
    color: #000 !important;
    font-family: 'Montserrat';
}

.lcs-input::placeholder,
.lcs-section :deep(.lcs-input::placeholder),
.referral-search__input::placeholder,
.lcs-section :deep(.crm-phone-input input::placeholder),
.lcs-section :deep(.vue-tel-input input::placeholder) {
    font-size: 13px !important;
    color: #94a3b8 !important;
    font-family: 'Montserrat';
    opacity: 1;
}

.lcs-section :deep(.crm-phone-input input),
.lcs-section :deep(.vue-tel-input input) {
    font-size: 13px;
    font-family: 'Montserrat';
}

/* Referral panel — same as CreateLeadModal */
.referral-panel {
    margin-bottom: 12px;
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
    font-family: 'Montserrat';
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
    font-family: 'Montserrat';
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
    background: var(--gradient-primary);
    color: #ffffff;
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

.lcs-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 4px;
}

.lcs-btn {
    height: 36px;
    padding: 0 16px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    font-family: 'Montserrat';
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
}

.lcs-btn--primary {
    border-color: transparent;
    background: var(--gradient-primary, var(--color-primary));
    color: #fff;
}

.lcs-btn:disabled {
    opacity: 0.6;
    cursor: default;
}

@media (max-width: 768px) {
    .referral-types,
    .referral-other-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .lead-created-card {
        border-radius: 14px !important;
        border: 1px solid rgba(var(--color-primary-rgb), 0.12) !important;
        background: linear-gradient(145deg, #ffffff 0%, #f7f4fa 100%) !important;
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.95) inset,
            0 8px 18px rgba(15, 23, 42, 0.07) !important;
        padding: 10px 12px !important;
    }

    .lead-created-title {
        font-weight: 800 !important;
        color: var(--color-text-primary, #171717) !important;
    }

    .timeline-marker {
        box-shadow:
            0 0 0 3px rgba(var(--color-primary-rgb), 0.16),
            0 4px 10px rgba(var(--color-primary-rgb), 0.28) !important;
        background: var(--gradient-primary) !important;
    }

    .timeline-line {
        width: 3px !important;
        background: linear-gradient(
            180deg,
            rgba(var(--color-primary-rgb), 0.45) 0%,
            rgba(var(--color-primary-rgb), 0.1) 100%
        ) !important;
    }
}
</style>

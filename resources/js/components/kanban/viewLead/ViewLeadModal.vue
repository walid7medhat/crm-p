<template>
    <b-modal 
        id="view-lead-modal" 
        v-model="show"
        hide-header
        hide-footer
        no-fade
        size="xl"
        centered
        body-class="p-0 view-lead-modal"
        :z-index="zIndex"
        :no-focus="true"
        dialog-class="kanban-mobile-fullscreen-modal"
        @hide="onDetailHide"
         @hidden="handleClose"
    >
        <div
            ref="leadModalRoot"
            class="view-lead-modal-content"
            :class="{ 'lead-detail-motion': detailAnimating }"
            @click.capture="guardQualifiedRequirementAction"
            @focusin.capture="guardQualifiedRequirementFocus"
        >
            <!-- Header -->
            <div class="modal-header-custom" :class="{ 'is-above-requirement': qualifiedRequirementBlocking }">
                <div class="lead-header-accent" aria-hidden="true"></div>
                <div class="lead-header-main" data-motion="identity">
                    <button
                        type="button"
                        class="close-btn view-lead-back-btn"
                        aria-label="Back"
                        title="Back"
                        @click="closeWithMotion"
                    >
                        <iconify-icon icon="lucide:chevron-left"></iconify-icon>
                    </button>
                    <div class="lead-header-identity">
                        <div class="lead-header-mark" aria-hidden="true">
                            <iconify-icon icon="lucide:user-round"></iconify-icon>
                        </div>
                        <div class="lead-header-copy min-w-0">
                            <span class="lead-header-kicker">Lead</span>
                            <template v-if="!isEditingName">
                                <div class="lead-title-read-row d-flex align-items-center gap-2 min-w-0">
                                    <span
                                        class="modal-title"
                                        :class="{ 'lead-title-editable': canEditName }"
                                        @click="canEditName && startEditName()"
                                    >{{ lead?.lead_name || 'Untitled lead' }}</span>
                                    <button
                                        v-if="canEditName"
                                        type="button"
                                        class="lead-title-edit-btn lead-title-edit-btn--desktop"
                                        aria-label="Edit lead name"
                                        title="Edit lead name"
                                        @click.stop="startEditName"
                                    >
                                        <span class="lead-title-edit-btn-inner">
                                            <iconify-icon icon="lucide:pencil" class="lead-title-edit-icon" />
                                        </span>
                                    </button>
                                </div>
                            </template>
                            <div v-else class="lead-title-input-shell min-w-0">
                                <input
                                    ref="leadNameInputRef"
                                    v-model="leadNameInput"
                                    type="text"
                                    class="view-lead-title-input"
                                    placeholder="Lead name"
                                    maxlength="255"
                                    :disabled="savingName"
                                    @keyup.enter="saveLeadName"
                                    @blur="onLeadNameBlur"
                                    @keydown.esc.prevent="cancelEditName"
                                />
                            </div>
                        </div>
                    </div>
                    <div v-if="convertedDeals.length || showConvertedCreateDeal" class="lead-header-actions">
                        <button
                            v-if="convertedDeals.length"
                            ref="convertedDealsTriggerRef"
                            type="button"
                            class="lead-converted-deal-link"
                            :aria-expanded="showConvertedDeals"
                            @click.stop="showConvertedDeals = !showConvertedDeals"
                        >
                            <span class="lead-converted-deal-kicker">Deals</span>
                            <span class="lead-converted-deal-count">{{ convertedDeals.length }}</span>
                            <iconify-icon icon="lucide:chevron-down" class="lead-converted-deal-caret" aria-hidden="true"></iconify-icon>
                        </button>
                        <button
                            v-if="showConvertedCreateDeal"
                            type="button"
                            class="lead-converted-create-deal"
                            @click="openCreateDealForConvertedLead"
                        >
                            Create deal
                        </button>
                    </div>
                    <div class="lead-header-tools">
                        <button
                            v-if="canDeleteThisLead"
                            type="button"
                            class="close-btn view-lead-delete-btn"
                            aria-label="Delete lead"
                            title="Delete lead"
                            :disabled="deletingLead"
                            @click="deleteThisLead"
                        >
                            <iconify-icon :icon="deletingLead ? 'lucide:loader-2' : 'lucide:trash-2'" :class="{ 'spin': deletingLead }"></iconify-icon>
                        </button>
                        <button type="button" class="close-btn view-lead-close-btn" aria-label="Close lead" @click="closeWithMotion">
                            <iconify-icon icon="lucide:x"></iconify-icon>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stages Progress -->
            <button
                v-if="qualifiedRequirementPending && !qualifiedRequirementBlocking"
                type="button"
                class="complete-requirement-cta"
                @click="openQualifiedRequirementForm"
            >
                Complete Client Requirement
            </button>

            <div data-motion="stages">
            <StageSelector
                v-model="leadStageId"
                appearance="panel"
                :require-validation="true"
                :disabled="disableStageChange"
                :class="pt-0"
                @stage-change-request="handleStageChangeRequest"
            >
                <template v-if="lead?.id" #mobile-tools>
                    <ResponsiblePersonSection
                        compact
                        :lead="lead"
                        @person-updated="handleResponsiblePersonUpdated"
                    />
                </template>
            </StageSelector>
            </div>

            <!-- Tabs -->
            <div class="tabs-container" data-motion="tabs">
                <div class="view-lead-tabs">
                    <button 
                        class="tab-item" 
                        :class="{ active: activeTab === 'general' && activeJump !== 'comments' && activeJump !== 'activity' }"
                        @click="switchTab('general')"
                    >
                        General
                    </button>
                    <button 
                        v-if="canViewHistory"
                        class="tab-item" 
                        :class="{ active: activeTab === 'history' }"
                        @click="switchTab('history')"
                    >
                        History
                    </button>
                    <button
                        type="button"
                        class="tab-item"
                        :class="{ active: activeTab === 'general' && activeJump === 'comments' }"
                        @click="jumpTo('comments')"
                    >
                        Comments
                    </button>
                    <button
                        type="button"
                        class="tab-item"
                        :class="{ active: activeTab === 'general' && activeJump === 'activity' }"
                        @click="jumpTo('activity')"
                    >
                        Activity
                    </button>
                </div>
            </div>

            <!-- Main Content -->
            <div class="modal-body-custom" :class="{ 'is-split-scroll': activeTab === 'general' && lead }">
                <BrandLoader v-if="isLoadingLead && !lead" variant="inline" label="Opening lead" />

                <!-- General Tab Content -->
                <GeneralTab 
                    v-else-if="activeTab === 'general' && lead" 
                    ref="generalTabRef"
                    :lead="lead" 
                    :stage-id="leadStageId"
                    :focus-section="focusSection"
                    :lead-ready="leadHydrated"
                    @update:lead="handleLeadUpdateFromTab"
                    @section-change="activeJump = $event"
                />

                <!-- History Tab Content -->
                <HistoryTab v-else-if="activeTab === 'history' && canViewHistory && lead"  :lead="lead" :is-active="activeTab === 'history'" />
            </div>
        </div>
        
        <!-- Stage Change Reason Modal -->
        <StageChangeReasonModal
            ref="stageChangeReasonModal"
            v-model="showStageChangeModal"
            :leadId="pendingStageChange?.leadId"
            :targetStageId="pendingStageChange?.targetStageId"
            :targetStageName="pendingStageChange?.targetStageName"
            :targetStageOrder="pendingStageChange?.targetStageOrder"
            :missingFields="missingFieldsForLead"
            :leadData="pendingStageChange?.leadData"
            :isConversion="pendingStageChange?.isConversion || false"
            :interactionMode="pendingStageChange?.interactionMode || false"
            :mandatory="pendingStageChange?.requirementOnly === true"
            @submit="handleStageChangeWithReason"
            @closed="clearPendingStageChange"
            @close-lead="show = false"
        />
       
    </b-modal>
    <LeadDealsPopup
        v-model="showConvertedDeals"
        :deals="convertedDeals"
        :trigger-element="convertedDealsTriggerRef"
        @open-deal="openConvertedDeal"
    />
     <ConvertLeadModal
        ref="convertModalRef"
        :leadId="selectedLeadForConversion"
        :leadData="selectedLeadData"
        @submitting="closeLeadForNewDeal"
        @converted="handleLeadConverted"
        @closed="selectedLeadForConversion = null"
    />
</template>

<script setup>
import { ref, watch, onMounted, onUnmounted, computed, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { BModal, BDropdown } from 'bootstrap-vue-3'
import StageSelector from '../shared/StageSelector.vue'
import StageChangeReasonModal from '../leadList/StageChangeReasonModal.vue'
import ConvertLeadModal from '../leadList/ConvertLeadModal.vue'
import LeadDealsPopup from './LeadDealsPopup.vue'
import ResponsiblePersonSection from './ResponsiblePersonSection.vue'

import BrandLoader from '@/components/layout/BrandLoader.vue'
import GeneralTab from './GeneralTab.vue'
import HistoryTab from './HistoryTab.vue'
import api from '@/plugins/axios'
import Swal from 'sweetalert2'
import {
    getCachedLead,
    fetchLeadShow,
    setCachedLead,
    invalidateLeadCache,
    shouldBackgroundRefresh,
} from '@/composables/leadShowCache.js'
import { shouldSuppressLeadUpdateNotification } from '@/utils/leadRealtimeNotifications.js'
import {
    playLeadDetailData,
    playLeadDetailEntrance,
    playLeadDetailExit,
    stopLeadDetailMotion,
    resetLeadDetailMotion,
    takeLeadDetailOrigin,
} from '@/motion/leadDetailMotion'
import { leadViewOpenSeq } from '@/composables/useLeadViewModal.js'
import { Modal as BsModal } from 'bootstrap'
import {
    armLeadMotion,
    beginConversionCelebration,
    cancelLeadMotion,
    playLeadMotion,
    prefersReducedMotion,
} from '@/motion/leadStageMotion'



const route = useRoute()
const router = useRouter()

const props = defineProps({
    modelValue: Boolean,
    leadId: {
        type: [Number, String],
        default: null
    },
    /** Local card/lead snapshot so the modal can paint before GET finishes. */
    initialLead: {
        type: Object,
        default: null
    },
    /** Use a higher value when opening on top of another modal (e.g. view deal).
     *  Default sits above LeadMergeModal (12100) so leads are never trapped under its wash. */
    zIndex: {
        type: Number,
        default: 12200
    },
    /**
     * This component is mounted twice at once in the app — globally in App.vue, and
     * locally inside LeadPool.vue — and both instances would otherwise read/write the
     * SAME shared route.query.lead, stepping on each other's open/close state (one
     * instance's own show/leadId gets reset by the other reacting to a URL change it
     * didn't cause). Only one instance should own that query param; the other passes
     * syncUrl=false and manages its own persistence separately (see LeadPool.vue).
     */
    /** Sales Action Center asks the open lead to reveal one existing section. */
    openSection: {
        type: String,
        default: null
    },
    syncUrl: {
        type: Boolean,
        default: true
    },
    /** Lead Pool leads shouldn't be movable from inside this modal. */
    disableStageChange: {
        type: Boolean,
        default: false
    }
})

function seedMatchesLead(seed, leadId) {
  return !!(seed && Number(seed.id) === Number(leadId))
}

function paintFromSeed(seed, leadId) {
  if (!seedMatchesLead(seed, leadId)) return false
  lead.value = { ...(lead.value && Number(lead.value.id) === Number(leadId) ? lead.value : {}), ...seed, id: Number(leadId) }
  if (seed.stage_id) leadStageId.value = seed.stage_id
  isLoadingLead.value = false
  // Seeded opens should look complete immediately; secondary rails can still catch up.
  leadHydrated.value = true
  return true
}

// Seed from the kanban card on construction so the first paint is never empty.
const lead = ref(
  seedMatchesLead(props.initialLead, props.leadId) ? { ...props.initialLead } : null
)
const isLoadingLead = ref(false)
/** True after seed/cache/GET — gates heavy secondary rails. */
const leadHydrated = ref(seedMatchesLead(props.initialLead, props.leadId))
const emit = defineEmits(['update:modelValue', 'stage-updated', 'lead-updated', 'update:leadId'])

const show = ref(props.modelValue)
const generalTabRef = ref(null)
const leadModalRoot = ref(null)
const activeJump = ref('details')
const focusSection = ref('details')
let jumpScroller = null
let jumpTarget = null
let jumpSettleTimer = null
const detailAnimating = ref(false)
let detailExitGuard = false
let entranceToken = 0
let contentVisibleTimer = null
const leadStageId = ref(
  seedMatchesLead(props.initialLead, props.leadId)
    ? (props.initialLead.stage_id ?? null)
    : null
)

// Keep identity painted when App.vue flips leadId/seed while the modal stays mounted.
watch(
  () => [props.leadId, props.initialLead, props.modelValue],
  ([leadId, seed, open]) => {
    if (!open) return
    if (paintFromSeed(seed, leadId)) {
      detailAnimating.value = false
    }
  },
)
const activeTab = ref('general')
const echoListener = ref(null)
const echoAssignedListener = ref(null)
const user = ref(JSON.parse(localStorage.getItem('user')))
const isUserAction = ref(false)

// Stage Change Modal State
const stageChangeReasonModal = ref(null)
const showStageChangeModal = ref(false)
const pendingStageChange = ref(null)
const missingFieldsForLead = ref([])
const stageOrderMap = ref({})
const leadPoolStageId = ref(null)
const leadPoolStage = ref(null)
const selectedLeadForConversion = ref(null)
const selectedLeadData = ref(null)
const convertModalRef = ref(null)

const QUALIFIED_REQUIREMENT_FIELDS = [
    'property_type_id',
    'area_id',
    'budget_from',
    'budget_to',
    'lead_type',
    'property_status',
    'purpose_buying',
    'bedrooms',
    'status_lead',
]
const QUAL_META_KIND = 'qualification_meta'

const qualifiedRequirementBlocking = computed(() =>
    showStageChangeModal.value && pendingStageChange.value?.requirementOnly === true
)

const qualifiedRequirementPending = computed(() => {
    const currentLead = lead.value
    if (!show.value || !currentLead?.id) return false
    if (!isQualifiedRequirementRole(user.value)) return false
    if (!isQualifiedLeadStage(currentLead)) return false
    return !hasAtLeastOneClientRequirement(currentLead)
})

const normalizeRoleName = (role) => {
    if (!role) return ''
    const raw = typeof role === 'string' ? role : (role.name || role.role || '')
    return String(raw).trim().toLowerCase().replace(/[\s-]+/g, '_')
}

const isQualifiedRequirementRole = (currentUser) => {
    const roles = Array.isArray(currentUser?.roles) ? currentUser.roles.map(normalizeRoleName) : []
    if (currentUser?.role) roles.push(normalizeRoleName(currentUser.role))
    if (currentUser?.role_name) roles.push(normalizeRoleName(currentUser.role_name))
    return roles.some((role) => {
        if (!role) return false
        if (role === 'manager') return true
        if (role === 'team_lead' || role === 'team_leader') return true
        return role === 'sales' || role.includes('sales')
    })
}

const isQualifiedLeadStage = (currentLead) => {
    const name = String(currentLead?.stage?.name || currentLead?.stage_name || '').trim().toLowerCase()
    if (name) return name === 'qualified'
    const order = Number(currentLead?.stage?.order ?? currentLead?.stage_order)
    return order === 4
}

const isConvertedLeadStage = (currentLead) => {
    const name = String(currentLead?.stage?.name || currentLead?.stage_name || '').trim().toLowerCase()
    if (name) return name === 'converted'
    const order = Number(currentLead?.stage?.order ?? currentLead?.stage_order)
    return order === 6
}

// A Converted lead can have several deals: "Deals (n)" lists them (popup like
// Duplicate Leads) and "Create deal" stays available to add another one.
const convertedDeals = ref([])
const showConvertedDeals = ref(false)
const convertedDealsTriggerRef = ref(null)
const showConvertedCreateDeal = ref(false)
let convertedDealRequest = 0

const loadConvertedDealLink = async () => {
    const requestId = ++convertedDealRequest
    const current = lead.value
    convertedDeals.value = []
    showConvertedDeals.value = false
    showConvertedCreateDeal.value = false
    if (!show.value || !current?.id || !isConvertedLeadStage(current)) return

    try {
        const res = await api.get(`/leads/${current.id}/can-convert`)
        if (requestId !== convertedDealRequest) return
        const data = res.data?.data || {}
        convertedDeals.value = Array.isArray(data.deals) ? data.deals : []
        showConvertedCreateDeal.value = true
    } catch (_) {
        if (requestId !== convertedDealRequest) return
        showConvertedCreateDeal.value = false
    }
}

// Open a deal from the lead's "Deals" list on the Deals board itself — not stacked on top
// of the lead. Close the lead first (its close clears ?lead with a query-only push), then
// go to /kanban_deal?deal=ID; kanban_deal.vue switches to the deal's type tab and opens it.
const openConvertedDeal = async (deal) => {
    const dealId = Number(deal?.id)
    if (!Number.isFinite(dealId) || dealId <= 0) return
    if (!(await askEditGuard())) return
    show.value = false
    await nextTick()
    router.push({ path: '/kanban_deal', query: { deal: String(dealId) } }).catch(() => {})
}

const openCreateDealForConvertedLead = async () => {
    if (!lead.value?.id) return
    showConvertedDeals.value = false
    selectedLeadForConversion.value = lead.value.id
    selectedLeadData.value = lead.value
    await nextTick()
    // Each header "Create deal" makes a new, separate deal — require its own name.
    convertModalRef.value?.show(lead.value.id, lead.value, { requireDealName: true })
}

watch(
    () => [show.value, lead.value?.id, lead.value?.stage?.name, lead.value?.stage_name, lead.value?.stage_id],
    () => { loadConvertedDealLink() }
)

const requirementRowHasContent = (req) => {
    if (!req || req._kind === QUAL_META_KIND) return false
    const hasBudget = Number(req.budget_from) > 0 || Number(req.budget_to) > 0 || Number(req.budget) > 0
    return Boolean(
        req.area_label || req.area_id || req.area ||
        req.property_type_label || req.property_type_id || req.property_type ||
        req.lead_type || req.property_status ||
        (req.bedrooms !== null && req.bedrooms !== undefined && req.bedrooms !== '') ||
        hasBudget || req.purpose_buying
    )
}

const hasAtLeastOneClientRequirement = (currentLead) => {
    if (!currentLead) return false
    const extras = Array.isArray(currentLead.extra_client_requirements)
        ? currentLead.extra_client_requirements
        : []
    if (extras.some(requirementRowHasContent)) return true
    return requirementRowHasContent({
        area: currentLead.area,
        area_id: currentLead.area_id,
        property_type: currentLead.property_type,
        property_type_id: currentLead.property_type_id,
        lead_type: currentLead.lead_type,
        property_status: currentLead.property_status,
        bedrooms: currentLead.bedrooms,
        budget_from: currentLead.budget_from,
        budget_to: currentLead.budget_to,
        budget: currentLead.budget,
        purpose_buying: currentLead.purpose_buying,
    })
}

const blockQualifiedRequirementEscape = async (event) => {
    if (!qualifiedRequirementBlocking.value) return
    if (event.key !== 'Escape') return
    event.preventDefault()
    event.stopPropagation()
    if (!(await askEditGuard())) return
    show.value = false
}

const QUALIFIED_REQUIREMENT_ALLOW = '.view-lead-close-btn, .view-lead-back-btn, .view-lead-edit-btn, .view-lead-delete-btn,.complete-requirement-cta, .lead-converted-deal-link, .lead-converted-create-deal, .tab-item, .btn-toggle, .scroll-hover-edge, .btn-show-older, .show-older-link'

const isQualifiedRequirementAction = (target) => {
    if (!(target instanceof Element)) return false
    if (target.closest(QUALIFIED_REQUIREMENT_ALLOW)) return false
    return Boolean(target.closest(
        'button, input, textarea, select, [contenteditable="true"], [role="button"], .stage-pill, .lead-title-editable, .lead-title-edit-btn, .vs__dropdown-toggle, .comment-avatar-hover-anchor'
    ))
}

const openQualifiedRequirementForm = () => {
    const currentLead = lead.value
    if (!qualifiedRequirementPending.value || qualifiedRequirementBlocking.value || !currentLead?.id) return

    pendingStageChange.value = {
        leadId: currentLead.id,
        targetStageId: currentLead.stage_id,
        targetStageName: currentLead?.stage?.name || 'Qualified',
        // Order 4 selects the existing Qualified field set (Hot/Warm/Cold). The lead stage is not changed.
        targetStageOrder: 4,
        originalStageId: currentLead.stage_id,
        leadData: { ...currentLead },
        isConversion: false,
        requirementOnly: true,
    }
    missingFieldsForLead.value = [...QUALIFIED_REQUIREMENT_FIELDS]
    showStageChangeModal.value = true
}

const guardQualifiedRequirementAction = (event) => {
    if (!qualifiedRequirementPending.value || qualifiedRequirementBlocking.value) return
    if (!isQualifiedRequirementAction(event.target)) return
    event.preventDefault()
    event.stopPropagation()
    openQualifiedRequirementForm()
}

const guardQualifiedRequirementFocus = (event) => {
    if (!qualifiedRequirementPending.value || qualifiedRequirementBlocking.value) return
    if (!isQualifiedRequirementAction(event.target)) return
    event.target?.blur?.()
    openQualifiedRequirementForm()
}

// Deal type chosen + Continue: close the lead now — the new deal opens on the Deals
// board once created. This instance stays mounted (v-model, not v-if), so the convert
// modal's pending request still reaches handleLeadConverted.
async function closeLeadForNewDeal() {
    showConvertedDeals.value = false
    if (!(await askEditGuard())) return
    show.value = false
}

async function handleLeadConverted(deal) {
    // Let the Kanban board move/remove this lead's card immediately (it just became
    // a deal) instead of relying on a websocket broadcast or a full board refetch.
    const updatedLead = deal?._lead
    const celebrate = !deal?._alreadyExisted && updatedLead?.id && beginConversionCelebration({
        leadId: updatedLead.id,
        leadName: lead.value?.lead_name,
        stageId: updatedLead.stage_id,
    })
    if (updatedLead?.id) {
        lead.value = { ...lead.value, ...updatedLead }
        emit('lead-updated', lead.value)
    }
    selectedLeadForConversion.value = null
    selectedLeadData.value = null
    if (!(await askEditGuard())) return
    show.value = false
    emit('update:modelValue', false)

    const openConvertedDeal = () => {
        // Kanban pages (kanban_deal.vue) switch to the Deals board and open the new deal
        // with its details form. Elsewhere nothing listens for that event, so go to the
        // Deals board via ?deal=ID, which opens the deal there.
        const onKanban = route.path === '/kanban' || route.path === '/kanban_deal'
        if (onKanban) {
            window.dispatchEvent(new CustomEvent('kanban-open-converted-deal', { detail: deal }))
            return
        }
        const dealId = Number(deal?.id ?? deal?.deal_id)
        if (Number.isFinite(dealId) && dealId > 0) {
            nextTick(() => {
                router.push({ path: '/kanban_deal', query: { deal: String(dealId) } }).catch(() => {})
            })
        }
    }
    if (celebrate) {
        void playLeadMotion(updatedLead.id).catch(() => cancelLeadMotion(updatedLead.id)).finally(openConvertedDeal)
        return
    }
    openConvertedDeal()
}

// Delete (archive) from the lead view — same roles as the board's delete
// (LeadController::canDeleteLead is the real gate). Converted leads can't be deleted.
const deletingLead = ref(false)
const canDeleteThisLead = computed(() => {
    if (!user.value || !lead.value?.id) return false
    if (isConvertedLeadStage(lead.value)) return false
    return Boolean(
        user.value.roles?.includes('super_admin') ||
        user.value.roles?.includes('admin') ||
        [30, 33].includes(Number(user.value.id))
    )
})

async function deleteThisLead() {
    const target = lead.value
    if (!target?.id || deletingLead.value) return

    const result = await Swal.fire({
        title: 'Delete this lead?',
        text: `${target.lead_name || 'This lead'} moves to the archive. You can delete it forever from there.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Delete',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#dc3545',
    })
    if (!result.isConfirmed) return

    deletingLead.value = true
    try {
        await api.delete(`/leads/${target.id}`)
        window.$showNotification?.('Lead deleted.', 'success')
        // Board / list drop the card now (the realtime "deleted" event follows).
        window.dispatchEvent(new CustomEvent('lead-deleted', { detail: { id: Number(target.id) } }))
        deletingLead.value = false
        await closeWithMotion()
    } catch (error) {
        window.$showNotification?.(error.response?.data?.message || 'Could not delete this lead.', 'error')
    } finally {
        deletingLead.value = false
    }
}

const canViewHistory = computed(() => {
    if (!user.value || !lead.value) return false

    // Mirrors the backend's history() gate (LeadController.php) — admin/super_admin
    // always, branch_admin for leads in their own branch (server enforces the actual
    // branch check; showing the tab here just offers it, same as it already does for
    // 'admin' without re-deriving admin's own scoping client-side).
    const isAdminUser =
        user.value.roles?.includes('super_admin') ||
        user.value.roles?.includes('admin') ||
        user.value.roles?.includes('branch_admin')

    const isResponsible =
        lead.value.responsible_person_id === user.value.id

    return isAdminUser || isResponsible
})

const switchTab = async (tab) => {
    if (tab !== 'general' && activeTab.value === 'general') {
        const allowed = await askEditGuard()
        if (!allowed) return
    }
    activeTab.value = tab
    if (tab === 'general') {
        activeJump.value = 'details'
        focusSection.value = 'details'
    }
}

// ================= Inline lead-name edit (like the deal title) =================
const isEditingName = ref(false)
const leadNameInput = ref('')
const leadNameInputRef = ref(null)
const savingName = ref(false)
let leadNameBlurTimer = null

// Same gate as LeadController::updateName (leads-edit + canViewLead on the server);
// sales outside the listing team can't rename leads.
const canEditName = computed(() => {
    if (!lead.value?.id) return false
    const perms = user.value?.permissions || []
    const roles = user.value?.roles || []
    if (roles.includes('super_admin')) return true
    const isHigherRole = ['admin', 'branch_admin', 'manager', 'team_lead'].some((r) => roles.includes(r))
    if (roles.includes('sales') && !isHigherRole && !user.value?.is_listing_team) return false
    return perms.includes('leads-edit')
})

const canEditLeadFromHeader = computed(() => Boolean(lead.value?.can_edit))

const openLeadEditFromHeader = async () => {
    if (qualifiedRequirementPending.value) {
        openQualifiedRequirementForm()
        return
    }
    if (!canEditLeadFromHeader.value) return
    activeTab.value = 'general'
    activeJump.value = 'details'
    focusSection.value = 'details'
    await nextTick()
    const entered = generalTabRef.value?.enterEditMode?.()
    if (!entered && canEditName.value) startEditName()
}

const startEditName = () => {
    if (qualifiedRequirementPending.value) {
        openQualifiedRequirementForm()
        return
    }
    if (!canEditName.value) return
    leadNameInput.value = lead.value?.lead_name || ''
    isEditingName.value = true
    nextTick(() => {
        leadNameInputRef.value?.focus()
        leadNameInputRef.value?.select()
    })
}

const cancelEditName = () => {
    if (leadNameBlurTimer) {
        clearTimeout(leadNameBlurTimer)
        leadNameBlurTimer = null
    }
    leadNameInput.value = lead.value?.lead_name || ''
    isEditingName.value = false
}

const onLeadNameBlur = () => {
    if (leadNameBlurTimer) clearTimeout(leadNameBlurTimer)
    leadNameBlurTimer = setTimeout(() => {
        leadNameBlurTimer = null
        if (show.value && isEditingName.value) saveLeadName()
    }, 120)
}

const saveLeadName = async () => {
    if (leadNameBlurTimer) {
        clearTimeout(leadNameBlurTimer)
        leadNameBlurTimer = null
    }
    if (!lead.value?.id || savingName.value) return

    const newName = String(leadNameInput.value || '').trim()
    const oldName = lead.value.lead_name || ''

    if (!newName) {
        $showNotification('Lead name cannot be empty', 'error')
        cancelEditName()
        return
    }
    if (newName === oldName) {
        isEditingName.value = false
        return
    }

    savingName.value = true
    try {
        await api.patch(`/leads/${lead.value.id}/name`, { lead_name: newName })
        lead.value = { ...lead.value, lead_name: newName }
        emit('lead-updated', lead.value)
        $showNotification('Lead name updated', 'success')
    } catch (error) {
        console.error('Error updating lead name:', error)
        $showNotification(error.response?.data?.message || 'Failed to update lead name', 'error')
    } finally {
        savingName.value = false
        isEditingName.value = false
    }
}

// Module-level stage map — reused across modal opens (avoids GET /stages every time).
// TTL + empty-skip: admin reorder must not stick forever; failed/empty parses must not poison cache.
let cachedStageOrderPayload = null
let cachedStageOrderAt = 0
const STAGE_ORDER_CACHE_TTL_MS = 5 * 60 * 1000

function invalidateStageOrderCache() {
    cachedStageOrderPayload = null
    cachedStageOrderAt = 0
}

function applyStageOrders(stages) {
    const map = {}
    const poolsByName = []
    const poolsByOrder = []
    stages.forEach((stage) => {
        if (stage && stage.id) {
            map[stage.id] = stage.order || 0
            const name = String(stage.name || '').toLowerCase().replace(/[\s_-]+/g, '')
            if (name === 'leadpool') poolsByName.push(stage)
            if (Number(stage.order) === 9) poolsByOrder.push(stage)
        }
    })
    const preferOriginal = (list) =>
        [...list].sort((a, b) => Number(a.id) - Number(b.id))[0] || null
    stageOrderMap.value = map
    leadPoolStage.value = preferOriginal(poolsByName) || preferOriginal(poolsByOrder)
    leadPoolStageId.value = leadPoolStage.value?.id || null
}

// Fetch stage orders
const fetchStageOrders = async () => {
    try {
        const cacheAge = Date.now() - cachedStageOrderAt
        if (
            Array.isArray(cachedStageOrderPayload) &&
            cachedStageOrderPayload.length > 0 &&
            cacheAge < STAGE_ORDER_CACHE_TTL_MS
        ) {
            applyStageOrders(cachedStageOrderPayload)
            return
        }
        const response = await api.get('/stages')
        let stages = []
        const payload = response.data?.data

        if (payload?.data && Array.isArray(payload.data)) {
            stages = payload.data
        } else if (Array.isArray(payload)) {
            stages = payload
        } else if (Array.isArray(response.data)) {
            stages = response.data
        }

        if (!Array.isArray(stages)) {
            stages = []
        }

        if (stages.length > 0) {
            cachedStageOrderPayload = stages
            cachedStageOrderAt = Date.now()
        } else {
            invalidateStageOrderCache()
        }
        applyStageOrders(stages)
    } catch (error) {
        console.error('Error fetching stage orders:', error)
        // Leave any prior good cache; do not store a failed empty payload.
        stageOrderMap.value = {}
    }
}

function onStageCacheVisibility() {
    if (document.visibilityState === 'visible') {
        invalidateStageOrderCache()
    }
}

// Handle stage change request from StageSelector
const handleStageChangeRequest = async ({ stageId, stageName, stageOrder }) => {
    if (qualifiedRequirementPending.value) {
        openQualifiedRequirementForm()
        return
    }
    if (props.disableStageChange) return
    console.log('🎯 handleStageChangeRequest called:', { stageId, stageName, stageOrder })

    const targetStageOrder = stageOrderMap.value[stageId] || stageOrder || 0

    const normalizeStageName = (name) =>
        String(name || '').toLowerCase().replace(/[^a-z]/g, '')

    const sourceStageName = normalizeStageName(lead.value?.stage?.name || lead.value?.stage_name)
    const targetStageName = normalizeStageName(stageName)

    const isAssignToFollowUpOrContacted =
        (sourceStageName.includes('assign') || sourceStageName.includes('newlead')) &&
        (targetStageName.includes('followup') || targetStageName.includes('contacted'))

    const isMovingToContacted = targetStageName.includes('contacted')
    const isSalutationMissing = !lead.value?.salutation || lead.value?.salutation === '' || lead.value?.salutation === null

    console.log('🔍 Contacted check:', { 
        isMovingToContacted, 
        isSalutationMissing,
        currentSalutation: lead.value?.salutation,
        sourceStageName,
        targetStageName
    })

    // 🔥 Contacted logic (نفس الـ Kanban بالضبط)
    if (isMovingToContacted && isSalutationMissing) {
        console.log('📢 Moving to Contacted stage but salutation is missing. Showing modal.')
        
        pendingStageChange.value = {
            leadId: lead.value.id,
            targetStageId: stageId,
            targetStageName: stageName,
            targetStageOrder: targetStageOrder,
            originalStageId: lead.value.stage_id,
            leadData: { ...lead.value },
            isConversion: false,
            interactionMode: true
        }

        missingFieldsForLead.value = ['salutation']
        showStageChangeModal.value = true
        
        await nextTick()
        
        setTimeout(() => {
            const textarea = document.querySelector('.stage-change-modal textarea')
            if (textarea) {
                textarea.focus()
                textarea.click()
            }
            document.body.classList.remove('modal-open')
        }, 100)
        
        return
    }

    // 🔥 Assign → Follow up / Contacted (نفس الـ Kanban)
    if (isAssignToFollowUpOrContacted) {
        console.log('📢 Assign to FollowUp/Contacted')
        
        pendingStageChange.value = {
            leadId: lead.value.id,
            targetStageId: stageId,
            targetStageName: stageName,
            targetStageOrder: targetStageOrder,
            originalStageId: lead.value.stage_id,
            leadData: { ...lead.value },
            isConversion: false,
            interactionMode: true
        }

        missingFieldsForLead.value = []
        showStageChangeModal.value = true
        
        await nextTick()
        return
    }

    // 🔥 Conversion (stage order 6)
    if (targetStageOrder === 6) {
        const requiredFieldsForConversion = [
            'salutation',
            'property_type_id',
            'area_id',
            'budget_from',
            'budget_to',
            'lead_type',
            'property_status',
            'lead_source',
            'purpose_buying',
            'bedrooms',
            'status_lead',
            'deal_name'
        ]

        const missingFields = requiredFieldsForConversion.filter(field => {
            const value = lead.value[field]
            return !value || value === '' || value === null || value === undefined
        })

        console.log('Conversion - Missing fields:', missingFields)

        if (missingFields.length > 0) {
            console.log('Showing modal to complete missing fields for conversion')
            
            pendingStageChange.value = {
                leadId: lead.value.id,
                targetStageId: stageId,
                targetStageName: stageName,
                targetStageOrder: targetStageOrder,
                originalStageId: lead.value.stage_id,
                leadData: { ...lead.value },
                isConversion: true
            }

            missingFieldsForLead.value = missingFields
            showStageChangeModal.value = true
            
            await nextTick()
            return
        }

        // All data complete, proceed with conversion
        console.log('All data complete, showing conversion modal')
        selectedLeadForConversion.value = lead.value.id
        selectedLeadData.value = lead.value

        await nextTick()
        if (convertModalRef.value) {
            convertModalRef.value.show(lead.value.id, lead.value)
        }
        return
    }

    const requiredFieldsMap = {
        3: ['salutation'],
        4: ['salutation','property_type_id','area_id','budget_from','budget_to','lead_type','property_status','purpose_buying','bedrooms','status_lead'],
        5: ['salutation','available_date'],
        7: ['salutation','branch'],
        8: ['why_lost_lead'],
        9: ['status_lead'],
        10: ['status_lead']
    }
    const alwaysRequiredFieldsMap = {
        9: ['status_lead'],
        10: ['status_lead']
    }
    const requiredFields = requiredFieldsMap[targetStageOrder] || []
    const alwaysFields = alwaysRequiredFieldsMap[targetStageOrder] || []
    
    const leadMissingFields = requiredFields.filter(f => !lead[f])
    
    const fieldsToShow = [...new Set([...leadMissingFields, ...alwaysFields])]
    if (targetStageOrder === 9 || targetStageOrder === 10) {
        if (!fieldsToShow.includes('status_lead')) {
            fieldsToShow.push('status_lead')
        }
    }
    if (fieldsToShow.length > 0 || [3,4,5,7,8,9,10].includes(targetStageOrder)) {
        console.log('Showing modal for stage order:', targetStageOrder, 'Missing fields:', leadMissingFields)
        
        pendingStageChange.value = {
            leadId: lead.value.id,
            targetStageId: stageId,
            targetStageName: stageName,
            targetStageOrder: targetStageOrder,
            originalStageId: lead.value.stage_id,
            leadData: { ...lead.value },
            isConversion: false
        }

        missingFieldsForLead.value = fieldsToShow
        showStageChangeModal.value = true
        
        await nextTick()
        return
    }

    // ✅ No missing fields, proceed with stage change
    await executeStageChange(stageId, lead.value.stage_id)
}

// Execute stage change API call (without modal)
const executeStageChange = async (newStageId, oldStageId) => {
    const motionArmed = armLeadMotion({
        leadId: lead.value?.id,
        leadName: lead.value?.lead_name,
        from: {
            id: oldStageId,
            name: lead.value?.stage?.name || lead.value?.stage_name || '',
            order: stageOrderMap.value[oldStageId] || 0,
        },
        to: {
            id: newStageId,
            name: '',
            order: stageOrderMap.value[newStageId] || 0,
        },
    })
    try {
        isUserAction.value = true
        const response = await api.post(`/leads/${lead.value.id}/change-stage`, {
            stage_id: newStageId
        })
        const updatedLeadData = response.data?.data || response.data
        const mergeMeta = response.data?.meta || {}
        if (mergeMeta.lead_absorbed) {
            emit('lead-updated', {
                id: lead.value.id,
                auto_merged_lead_ids: mergeMeta.auto_merged_lead_ids || [lead.value.id],
                lead_absorbed: true,
                auto_merge_primary_id: mergeMeta.auto_merge_primary_id,
                auto_merge_primary_stage_id: mergeMeta.auto_merge_primary_stage_id,
            })
            $showNotification('Lead merged into primary duplicate', 'success')
            return
        }
        if (updatedLeadData) {
            lead.value = { ...lead.value, ...updatedLeadData }
        }
        if (mergeMeta.auto_merge_primary_stage_id) {
            lead.value.stage_id = mergeMeta.auto_merge_primary_stage_id
            leadStageId.value = mergeMeta.auto_merge_primary_stage_id
        } else {
            leadStageId.value = newStageId
        }
        emit('lead-updated', {
            ...lead.value,
            auto_merged_lead_ids: mergeMeta.auto_merged_lead_ids || [],
            auto_merge_primary_id: mergeMeta.auto_merge_primary_id,
            auto_merge_primary_stage_id: mergeMeta.auto_merge_primary_stage_id,
        })
        $showNotification('Stage updated successfully', 'success')
        if (motionArmed) {
            void playLeadMotion(lead.value.id).catch(() => cancelLeadMotion(lead.value?.id))
        }
    } catch (error) {
        if (motionArmed) cancelLeadMotion(lead.value?.id)
        console.error('❌ Error updating stage:', error)
        $showNotification(error.response?.data?.message || 'Failed to update stage', 'error')
        leadStageId.value = oldStageId
    } finally {
        setTimeout(() => {
            isUserAction.value = false
        }, 500)
    }
}

const saveQualifiedClientRequirement = async (form) => {
    const currentLead = lead.value
    if (!currentLead?.id) return false

    const id = `ecr-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`
    const now = new Date().toISOString()
    const row = {
        id,
        created_at: now,
        updated_at: now,
        area_id: form.area_id ?? null,
        area_label: form.area || '',
        property_type_id: form.property_type_id ?? null,
        property_type_label: form.property_type || '',
        lead_type: form.lead_type ?? null,
        property_status: form.property_status ?? null,
        bedrooms: form.bedrooms ?? null,
        status_lead: form.lead_status ?? null,
        budget_from: form.budget_from ?? null,
        budget_to: form.budget_to ?? null,
        purpose_buying: form.purpose_buying ?? null,
        selected_for_qualification: true,
    }

    const existing = Array.isArray(currentLead.extra_client_requirements)
        ? currentLead.extra_client_requirements.filter((item) => item?._kind !== QUAL_META_KIND)
        : []
    const persisted = [
        ...existing.map((item) => ({ ...item, selected_for_qualification: false })),
        row,
        { id: '__qualification_meta__', _kind: QUAL_META_KIND, source: id },
    ]

    try {
        const response = await api.put(`/leads/${currentLead.id}/extra-client-requirements`, {
            extra_client_requirements: persisted,
        })
        const savedLead = response?.data?.data
        lead.value = {
            ...currentLead,
            ...(savedLead && typeof savedLead === 'object' ? savedLead : {}),
            extra_client_requirements: savedLead?.extra_client_requirements || persisted,
        }
        emit('lead-updated', lead.value)
        $showNotification('Client requirement saved', 'success')
        return true
    } catch (error) {
        const message = error.response?.data?.message || 'Failed to save client requirement'
        $showNotification(message, 'error')
        return false
    }
}

const moveQualifiedLeadToPool = async (additionalData) => {
    const stageId = leadPoolStageId.value
    if (!stageId || !lead.value?.id) {
        $showNotification('Lead Pool stage was not found', 'error')
        return false
    }
    try {
        const response = await api.post(`/leads/${lead.value.id}/change-stage`, {
            stage_id: stageId,
            reason: additionalData.reason,
            status_lead_pool: additionalData.lead_status,
        })
        const savedLead = response.data?.data || response.data
        const mergeMeta = response.data?.meta || {}
        if (mergeMeta.lead_absorbed) {
            emit('lead-updated', {
                id: lead.value.id,
                auto_merged_lead_ids: mergeMeta.auto_merged_lead_ids || [lead.value.id],
                lead_absorbed: true,
                auto_merge_primary_id: mergeMeta.auto_merge_primary_id,
                auto_merge_primary_stage_id: mergeMeta.auto_merge_primary_stage_id,
            })
            $showNotification('Lead merged into primary duplicate', 'success')
            return true
        }
        const poolStage = leadPoolStage.value
        if (savedLead && typeof savedLead === 'object') {
            lead.value = {
                ...lead.value,
                ...savedLead,
                stage_id: poolStage?.id || savedLead.stage_id,
                stage: poolStage
                    ? {
                        ...(lead.value?.stage || {}),
                        id: poolStage.id,
                        name: poolStage.name,
                        order: poolStage.order,
                        color: poolStage.color,
                    }
                    : lead.value?.stage,
            }
            if (lead.value.stage_id) leadStageId.value = lead.value.stage_id
        }
        emit('lead-updated', {
            ...lead.value,
            auto_merged_lead_ids: mergeMeta.auto_merged_lead_ids || [],
            auto_merge_primary_id: mergeMeta.auto_merge_primary_id,
            auto_merge_primary_stage_id: mergeMeta.auto_merge_primary_stage_id,
        })
        $showNotification('Lead moved to Lead Pool', 'success')
        return true
    } catch (error) {
        const message = error.response?.data?.message || 'Failed to move lead to Lead Pool'
        $showNotification(message, 'error')
        return false
    }
}

// Handle stage change with reason from modal (نفس الـ Kanban بالضبط)
const handleStageChangeWithReason = async ({ leadId, targetStageId, reason, ...additionalData }) => {
    if (pendingStageChange.value?.requirementOnly) {
        const finish = additionalData.__requirementSaved
        const saved = additionalData.moveToLeadPool
            ? await moveQualifiedLeadToPool(additionalData)
            : await saveQualifiedClientRequirement(additionalData)
        if (typeof finish === 'function') finish(saved)
        return saved
    }
    console.log('📝 handleStageChangeWithReason called:', { leadId, targetStageId, reason, additionalData })
    
    try {
        const leadData = pendingStageChange.value?.leadData
        if (!leadData) {
            console.error('No lead data found')
            return
        }

        const isConversion = pendingStageChange.value?.isConversion || false
        const targetStageOrder = pendingStageChange.value?.targetStageOrder || 0
        const originalStageId = pendingStageChange.value?.originalStageId ?? leadData.stage_id
        const converting = isConversion && targetStageOrder === 6
        const motionArmed = pendingStageChange.value?.requirementOnly ? false : armLeadMotion({
            leadId,
            leadName: leadData.lead_name || lead.value?.lead_name,
            from: {
                id: originalStageId,
                name: lead.value?.stage?.name || lead.value?.stage_name || '',
                order: stageOrderMap.value[originalStageId] || 0,
            },
            to: {
                id: targetStageId,
                name: pendingStageChange.value?.targetStageName || '',
                order: targetStageOrder,
            },
            interactionResult: additionalData.interaction_result || null,
            force: converting ? 'stash' : null,
        })

        // Prepare payload
        const payload = {
            stage_id: targetStageId,
            reason: reason || null,
        }
        
        // ✅ إضافة salutation (الأهم)
        if (additionalData.salutation) {
            payload.salutation = additionalData.salutation
            console.log('✅ Adding salutation to payload:', additionalData.salutation)
        }
        
        // Add fields from modal
        if (additionalData.budget_from) payload.budget_from = additionalData.budget_from
        if (additionalData.budget_to) payload.budget_to = additionalData.budget_to
        if (additionalData.lead_type) payload.lead_type = additionalData.lead_type
        if (additionalData.property_status) payload.property_status = additionalData.property_status
        if (additionalData.area_id) payload.area_id = additionalData.area_id
        if (additionalData.property_type_id) payload.property_type_id = additionalData.property_type_id
        
        // Handle bedrooms conversion
        let bedroomsValue = additionalData.bedrooms
        if (bedroomsValue === 'Studio' || bedroomsValue === 'studio') {
            bedroomsValue = 0
        }
        if (bedroomsValue !== undefined && bedroomsValue !== '') payload.bedrooms = bedroomsValue
        
        if (additionalData.purpose_buying) payload.purpose_buying = additionalData.purpose_buying
        if (additionalData.lead_source) payload.lead_source = additionalData.lead_source
        if (additionalData.available_date) payload.available_date = additionalData.available_date
        if (additionalData.branch) payload.branch = additionalData.branch
        if (additionalData.lost_reason) payload.why_lost_lead = additionalData.lost_reason
        if (additionalData.interaction_result) payload.interaction_result = additionalData.interaction_result
        if (additionalData.deal_name) payload.deal_name = additionalData.deal_name
        
        // Handle lead status based on stage
        if (additionalData.lead_status) {
            if (targetStageOrder === 4 || (isConversion && targetStageOrder === 6)) {
                payload.status_lead = additionalData.lead_status
            } else if (targetStageOrder === 9) {
                payload.status_lead_pool = additionalData.lead_status
            } else if (targetStageOrder === 10) {
                payload.unqualified_status = additionalData.lead_status
            }
        }

        console.log('📤 Sending payload to backend:', JSON.stringify(payload, null, 2))

        // Apply optimistically and close modal immediately (same as Kanban).
        if (payload.salutation) lead.value.salutation = payload.salutation
        // Converting: Converted is reached only by creating the deal — the server keeps
        // the current stage here and the convert call moves the lead.
        if (payload.stage_id && !converting) lead.value.stage_id = payload.stage_id
        if (payload.budget_from) lead.value.budget_from = payload.budget_from
        if (payload.budget_to) lead.value.budget_to = payload.budget_to
        if (payload.lead_type) lead.value.lead_type = payload.lead_type
        if (payload.property_status) lead.value.property_status = payload.property_status
        if (payload.area_id) lead.value.area_id = payload.area_id
        if (payload.property_type_id) lead.value.property_type_id = payload.property_type_id
        if (payload.bedrooms !== undefined && payload.bedrooms !== '') lead.value.bedrooms = payload.bedrooms
        if (payload.purpose_buying) lead.value.purpose_buying = payload.purpose_buying
        if (payload.lead_source) lead.value.lead_source = payload.lead_source
        if (payload.available_date) lead.value.available_date = payload.available_date
        if (payload.branch) lead.value.branch = payload.branch
        if (payload.why_lost_lead) lead.value.why_lost_lead = payload.why_lost_lead
        if (payload.status_lead) lead.value.status_lead = payload.status_lead
        if (payload.status_lead_pool) lead.value.status_lead = payload.status_lead_pool
        if (payload.unqualified_status) lead.value.status_lead = payload.unqualified_status
        if (payload.deal_name) lead.value.deal_name = payload.deal_name
        if (payload.interaction_result) lead.value.interaction_result = payload.interaction_result
        if (additionalData.area) lead.value.area = additionalData.area
        if (additionalData.property_type) lead.value.property_type = additionalData.property_type

        if (targetStageId && !converting) {
            leadStageId.value = targetStageId
        }

        showStageChangeModal.value = false
        if (!converting) $showNotification('Lead stage updated successfully', 'success')
        emit('lead-updated', lead.value)
        clearPendingStageChange()

        try {
            const response = await api.post(`/leads/${leadId}/change-stage`, {
                ...payload,
                ...(additionalData.activity_title && { activity_title: additionalData.activity_title }),
                ...(additionalData.activity_reminder_date && { activity_reminder_date: additionalData.activity_reminder_date }),
                ...(additionalData.activity_reminders && { activity_reminders: additionalData.activity_reminders }),
            })

            const mergeMeta = response.data?.meta || {}
            if (mergeMeta.lead_absorbed) {
                emit('lead-updated', {
                    id: leadId,
                    auto_merged_lead_ids: mergeMeta.auto_merged_lead_ids || [leadId],
                    lead_absorbed: true,
                    auto_merge_primary_id: mergeMeta.auto_merge_primary_id,
                    auto_merge_primary_stage_id: mergeMeta.auto_merge_primary_stage_id,
                })
                if (motionArmed || converting) cancelLeadMotion(leadId)
                return
            }
            if (response.data?.data) {
                lead.value = { ...lead.value, ...response.data.data }
                emit('lead-updated', {
                    ...lead.value,
                    auto_merged_lead_ids: mergeMeta.auto_merged_lead_ids || [],
                    auto_merge_primary_id: mergeMeta.auto_merge_primary_id,
                    auto_merge_primary_stage_id: mergeMeta.auto_merge_primary_stage_id,
                })
            } else if (mergeMeta.auto_merged_lead_ids?.length) {
                emit('lead-updated', {
                    ...(lead.value || { id: leadId }),
                    auto_merged_lead_ids: mergeMeta.auto_merged_lead_ids,
                    auto_merge_primary_id: mergeMeta.auto_merge_primary_id,
                    auto_merge_primary_stage_id: mergeMeta.auto_merge_primary_stage_id,
                })
            }
            if (motionArmed) {
                void playLeadMotion(leadId).catch(() => cancelLeadMotion(leadId))
            }

            // Fields saved — now pick the deal type. Opened only after the save so a
            // failed save never leads into a conversion.
            if (converting) {
                selectedLeadForConversion.value = leadId
                selectedLeadData.value = lead.value
                nextTick(() => {
                    convertModalRef.value?.show(leadId, lead.value)
                })
            }

            // Background refresh — do not block the UI
            fetchLead({ silent: true }).catch(() => {})
        } catch (error) {
            if (motionArmed || converting) cancelLeadMotion(leadId)
            console.error('❌ Error in handleStageChangeWithReason:', error)
            const errorMessage = error.response?.data?.message ||
                                error.response?.data?.error ||
                                'Failed to update lead data'
            $showNotification(errorMessage, 'error')
            // Refresh to restore authoritative state after failed optimistic update
            await fetchLead()
            throw error
        }
        
    } catch (error) {
        console.error('❌ Error preparing stage change:', error)
        cancelLeadMotion(leadId)
        throw error
    }
}

const clearPendingStageChange = () => {
    pendingStageChange.value = null
    missingFieldsForLead.value = []
}

let fetchLeadInFlight = null
let fetchLeadInFlightId = null
let fetchLeadGeneration = 0
let portalLinksIdleId = null
let portalLinksTimer = null

function clearScheduledPortalLinks() {
    if (portalLinksTimer != null) {
        clearTimeout(portalLinksTimer)
        portalLinksTimer = null
    }
    if (portalLinksIdleId != null && typeof cancelIdleCallback === 'function') {
        cancelIdleCallback(portalLinksIdleId)
        portalLinksIdleId = null
    }
}

function scheduleCommentPortalLinks(leadIdNum, requestGeneration) {
    clearScheduledPortalLinks()
    const run = () => {
        portalLinksIdleId = null
        portalLinksTimer = null
        if (requestGeneration !== fetchLeadGeneration || Number(props.leadId) !== leadIdNum) return
        api.get(`/leads/${leadIdNum}/comment-portal-links`)
            .then((portalRes) => {
                if (requestGeneration !== fetchLeadGeneration || Number(props.leadId) !== leadIdNum) return
                const links = portalRes?.data?.data
                if (!Array.isArray(links) || !lead.value || Number(lead.value.id) !== leadIdNum) return
                lead.value = { ...lead.value, comment_portal_links: links }
            })
            .catch(() => {})
    }
    if (typeof requestIdleCallback === 'function') {
        portalLinksIdleId = requestIdleCallback(run, { timeout: 1800 })
    } else {
        portalLinksTimer = setTimeout(run, 400)
    }
}

const applyFreshLeadPayload = (fresh, leadIdNum) => {
    if (!fresh) return
    const prev = lead.value
    // Fast show omits duplicate_* — keep kanban seed badges until a full payload arrives.
    lead.value = {
        ...(prev || {}),
        ...fresh,
        duplicate_no: fresh.duplicate_no ?? prev?.duplicate_no,
        duplicate_ids: fresh.duplicate_ids ?? prev?.duplicate_ids,
        has_service_duplicate: fresh.has_service_duplicate ?? prev?.has_service_duplicate,
    }
    if (fresh.stage_id) leadStageId.value = fresh.stage_id
    leadHydrated.value = true
}

const fetchLead = async ({ silent = false } = {}) => {
    console.log('[ViewLeadModal] fetchLead called', { propsLeadId: props.leadId })
    if (!props.leadId) return
    const leadIdNum = Number(props.leadId)

    if (fetchLeadInFlight && fetchLeadInFlightId === leadIdNum) {
        return fetchLeadInFlight
    }

    const requestGeneration = ++fetchLeadGeneration
    fetchLeadInFlightId = leadIdNum
    const switchingLead = !lead.value || Number(lead.value.id) !== leadIdNum
    const seed = props.initialLead
    const seedMatches = seedMatchesLead(seed, leadIdNum)

    // Paint seed/cache first so the modal never flashes empty / "Untitled lead".
    if (seedMatches) {
        paintFromSeed(seed, leadIdNum)
    } else if (switchingLead && !silent) {
        // Only clear when we have nothing to show for the new id.
        leadHydrated.value = false
        lead.value = null
    }

    // Per-user SWR: show a recent full payload immediately (revisit / back-nav).
    const cached = getCachedLead(leadIdNum)
    if (cached?.data) {
        applyFreshLeadPayload(cached.data, leadIdNum)
        leadHydrated.value = true
    }

    // Seed / cache must paint the modal on this frame — never block the click handler.
    const hasPaint = !!lead.value
    if (!silent) {
        isLoadingLead.value = !hasPaint
    }
    if (hasPaint) {
        detailAnimating.value = false
        applyOpenSection()
    }

    const needsNetwork = shouldBackgroundRefresh(leadIdNum) || !cached?.data

    fetchLeadInFlight = (async () => {
        if (requestGeneration !== fetchLeadGeneration || Number(props.leadId) !== leadIdNum) {
            return
        }

        if (!needsNetwork) {
            await nextTick()
            applyOpenSection()
            scheduleCommentPortalLinks(leadIdNum, requestGeneration)
            if (requestGeneration === fetchLeadGeneration && Number(props.leadId) === leadIdNum) {
                isLoadingLead.value = false
            }
            return
        }

        try {
            const fresh = await fetchLeadShow(leadIdNum)
            if (requestGeneration !== fetchLeadGeneration || Number(props.leadId) !== leadIdNum) {
                return
            }
            if (fresh) {
                applyFreshLeadPayload(fresh, leadIdNum)
                await nextTick()
                applyOpenSection()
                // Portal LIKE scan is expensive — never compete with first paint of lead essentials.
                scheduleCommentPortalLinks(leadIdNum, requestGeneration)
            }
        } catch (error) {
            if (requestGeneration !== fetchLeadGeneration || Number(props.leadId) !== leadIdNum) {
                return
            }
            console.error('❌ Error fetching lead:', error)
            if (error?.response?.status === 403) {
                // Never leave a half-populated modal showing (e.g. seeded from a kanban
                // card thumbnail) for a lead this user isn't actually authorized to view.
                invalidateLeadCache(leadIdNum)
                lead.value = null
                leadHydrated.value = false
                $showNotification(
                    error.response?.data?.message || 'You do not have permission to view this lead',
                    'error'
                )
                show.value = false
            } else if (!lead.value) {
                $showNotification('Failed to load lead details', 'error')
            }
        } finally {
            if (requestGeneration === fetchLeadGeneration && Number(props.leadId) === leadIdNum) {
                isLoadingLead.value = false
            }
        }
    })()

    // Do not await the network when we already painted — keeps click→modal under ~1 frame.
    if (hasPaint) {
        fetchLeadInFlight.finally(() => {
            if (fetchLeadInFlightId === leadIdNum) {
                fetchLeadInFlight = null
                fetchLeadInFlightId = null
            }
        })
        return
    }

    try {
        await fetchLeadInFlight
    } finally {
        if (fetchLeadInFlightId === leadIdNum) {
            fetchLeadInFlight = null
            fetchLeadInFlightId = null
        }
    }
}

// Initialize real-time updates for this specific lead
const initializeLeadListener = () => {
    if (!props.leadId) {
        console.log('⚠️ ViewLeadModal: No leadId provided, skipping listener initialization')
        return
    }
    
    const user = JSON.parse(localStorage.getItem('user'))
    if (!user || !window.Echo) {
        console.log('❌ ViewLeadModal: Real-time updates not available')
        return
    }

    try {
        const channel = window.Echo.private(`user.${user.id}`)
        
        echoListener.value = channel.listen('.lead.updated', (event) => {
            const leadData = event.lead?.data || event.lead
            if (leadData && leadData.id === props.leadId) {
                handleLeadUpdate(event, 'updated')
            }
        })
        
        echoAssignedListener.value = channel.listen('.lead.assigned', (event) => {
            const leadData = event.lead?.data || event.lead
            if (leadData && leadData.id === props.leadId) {
                handleLeadUpdate(event, 'assigned')
            }
        })
        
        console.log('✅ ViewLeadModal: Listeners initialized')
    } catch (error) {
        console.error('❌ ViewLeadModal: Failed to initialize Echo listeners:', error)
    }
}

const handleLeadUpdate = (event, eventType = 'unknown') => {
    const leadData = event.lead?.data || event.lead
    
    if (!leadData) return
    
    if (event.action_type === 'deleted') {
        $showNotification('This lead has been deleted', 'warning')
        show.value = false
    } else {
        lead.value = { ...lead.value, ...leadData }
        
        if (leadData.stage_id) {
            leadStageId.value = leadData.stage_id
        }
        
        emit('lead-updated', leadData)

        if (!shouldSuppressLeadUpdateNotification(event)) {
            const userName = event.user_name || 'Someone'
            const notificationMessage = eventType === 'assigned'
                ? `${userName} assigned this lead`
                : `${userName} updated this lead`

            $showNotification(notificationMessage, 'info')
        }
    }
}

const handleResponsiblePersonUpdated = (updatedPerson) => {
    if (!lead.value || !updatedPerson) return
    lead.value = {
        ...lead.value,
        responsible_person_id: updatedPerson.id,
        responsible_person: {
            ...(lead.value.responsible_person || {}),
            id: updatedPerson.id,
            name: updatedPerson.name,
            avatar: updatedPerson.avatar,
            role_name: updatedPerson.role_name || lead.value?.responsible_person?.role_name,
            parent_name: updatedPerson.parent_name,
            manager_name: updatedPerson.manager_name,
            branch_name: updatedPerson.branch_name,
            office_name: updatedPerson.office_name,
        },
    }
    if (lead.value.id) setCachedLead(lead.value.id, lead.value)
}

const handleLeadUpdateFromTab = (updatedLeadData) => {
    console.log('📝 ViewLeadModal: Received lead update from GeneralTab:', updatedLeadData)
    lead.value = updatedLeadData
    if (updatedLeadData?.id) {
        setCachedLead(updatedLeadData.id, updatedLeadData)
    }
    
    if (updatedLeadData.stage_id) {
        leadStageId.value = updatedLeadData.stage_id
    } else if (updatedLeadData.stage?.id) {
        leadStageId.value = updatedLeadData.stage.id
    }
    
    emit('lead-updated', updatedLeadData)
}

const cleanup = () => {
    clearScheduledPortalLinks()
    if (echoListener.value) {
        if (typeof echoListener.value.stopListening === 'function') {
            echoListener.value.stopListening('.lead.updated')
        }
        echoListener.value = null
    }
    
    if (echoAssignedListener.value) {
        if (typeof echoAssignedListener.value.stopListening === 'function') {
            echoAssignedListener.value.stopListening('.lead.assigned')
        }
        echoAssignedListener.value = null
    }
}
const checkUrlForLead = () => {
  console.log('[ViewLeadModal] checkUrlForLead', { syncUrl: props.syncUrl, routeQueryLead: route.query.lead, showValue: show.value, routePath: route.path })
  if (!props.syncUrl) return
  const leadIdFromUrl = route.query.lead
  if (leadIdFromUrl && !show.value) {
    const numericId = Number(leadIdFromUrl)
    if (!isNaN(numericId) && numericId > 0) {
      if (props.leadId !== numericId) {
        emit('update:leadId', numericId)
      }
      show.value = true
      console.log('[ViewLeadModal] checkUrlForLead -> show set true', { numericId })
    }
  }
}

onMounted(() => {
    fetchStageOrders()
    checkUrlForLead()
    document.addEventListener('keydown', blockQualifiedRequirementEscape, true)
    document.addEventListener('visibilitychange', onStageCacheVisibility)
})

const appliedOpenSection = ref(null)

function applyOpenSection({ force = false } = {}) {
    const section = props.openSection
    if (!section || !lead.value?.id) return
    const token = `${lead.value.id}:${section}`
    if (!force && appliedOpenSection.value === token) return
    appliedOpenSection.value = token
    if (section === 'create_deal') {
        openCreateDealForConvertedLead()
        return
    }
    if (section === 'activity' || section === 'comments' || section === 'requirements' || section === 'matching') {
        jumpTo(section)
    }
}

watch(
    () => props.openSection,
    (section) => {
        if (!section || !show.value || !lead.value?.id) return
        applyOpenSection({ force: true })
    }
)

function syncJumpFromScroll() {
    if (jumpTarget) {
        activeJump.value = jumpTarget
        return
    }
    const root = leadModalRoot.value
    const scroller = root?.querySelector('.modal-body-custom')
    if (!root || !scroller) return
    const line = scroller.getBoundingClientRect().top + 88
    let current = 'details'
    ;['details', 'comments', 'activity'].forEach((id) => {
        const node = root.querySelector(`#lead-section-${id}`)
        if (node && node.getBoundingClientRect().top <= line) current = id
    })
    activeJump.value = current
}

function jumpTo(section) {
    activeJump.value = section
    focusSection.value = section
    jumpTarget = section
    let attempts = 0
    const reveal = () => {
        const root = leadModalRoot.value
        const target = root?.querySelector(`#lead-section-${section}`)
        // Matching mounts after preferMatching / idle reveal — retry briefly.
        if (!target) {
            if (section === 'matching' && attempts < 20) {
                attempts += 1
                window.setTimeout(reveal, 100)
                return
            }
            jumpTarget = null
            return
        }
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
        const behavior = reduce ? 'auto' : 'smooth'
        const side = target.closest('.lead-view-side')
        const sideScrolls = side && side.scrollHeight > side.clientHeight + 4
        if (sideScrolls) {
            const top = target.getBoundingClientRect().top - side.getBoundingClientRect().top + side.scrollTop - 8
            side.scrollTo({ top: Math.max(0, top), behavior })
        } else {
            const scroller = root?.querySelector('.modal-body-custom')
            if (!scroller) {
                target.scrollIntoView({ behavior, block: 'start' })
            } else {
                const top = target.getBoundingClientRect().top - scroller.getBoundingClientRect().top + scroller.scrollTop - 8
                scroller.scrollTo({ top: Math.max(0, top), behavior })
            }
        }
        window.clearTimeout(jumpSettleTimer)
        jumpSettleTimer = window.setTimeout(releaseJumpTarget, reduce ? 40 : 1600)
    }
    if (activeTab.value !== 'general') activeTab.value = 'general'
    nextTick(() => nextTick(reveal))
}

function releaseJumpTarget() {
    jumpTarget = null
    syncJumpFromScroll()
}

function onJumpScroll() {
    if (!jumpTarget) {
        syncJumpFromScroll()
        return
    }
    activeJump.value = jumpTarget
    window.clearTimeout(jumpSettleTimer)
    jumpSettleTimer = window.setTimeout(releaseJumpTarget, 140)
}

function bindJumpObserver() {
    const scroller = leadModalRoot.value?.querySelector('.modal-body-custom')
    if (!scroller || scroller === jumpScroller) return
    jumpScroller?.removeEventListener('scroll', onJumpScroll)
    jumpScroller = scroller
    if (!window.matchMedia('(max-width: 768px)').matches) return
    scroller.addEventListener('scroll', onJumpScroll, { passive: true })
}

watch(() => lead.value?.id, () => {
    if (show.value) nextTick(() => bindJumpObserver())
})

onUnmounted(() => {
    jumpScroller?.removeEventListener('scroll', onJumpScroll)
    document.removeEventListener('keydown', blockQualifiedRequirementEscape, true)
    document.removeEventListener('visibilitychange', onStageCacheVisibility)
    stopLeadDetailMotion()
    cleanup()
})

const handleClose = () => {
  // A late @hidden from the previous close — a lead was opened again since; don't shut it.
  if (show.value) return
  detailExitGuard = false
  detailAnimating.value = false
  show.value = false
  if (leadModalRoot.value?.style) {
    leadModalRoot.value.style.opacity = ''
    leadModalRoot.value.style.transform = ''
  }
  if (props.syncUrl && route.query.lead) {
    // No `path` — this modal is embedded on more than one page (Kanban, Lead Pool inside
    // kanban_deal, …), so pushing a query-only location keeps whichever page it's actually
    // on instead of always redirecting to /kanban.
    router.push({
      query: {}
    }).catch(() => {})
  }
}
const showWithLeadId = (leadId) => {
  if (!leadId) return

  const numericId = Number(leadId)
  if (isNaN(numericId) || numericId <= 0) return

  emit('update:leadId', numericId)

  if (props.syncUrl) {
    router.push({
      query: { lead: numericId }
    }).catch(() => {})
  }

  show.value = true
}

const hideModal = async () => {
  if (!(await askEditGuard())) return
  show.value = false

  if (props.syncUrl && route.query.lead) {
    router.push({
      query: {}
    }).catch(() => {})
  }
}

watch(() => route.query.lead, (newLeadId) => {
  console.log('[ViewLeadModal] watch route.query.lead', { syncUrl: props.syncUrl, newLeadId, showValue: show.value, propsLeadId: props.leadId })
  if (!props.syncUrl) return
  if (newLeadId && !show.value) {
    const numericId = Number(newLeadId)
    if (!isNaN(numericId) && numericId > 0) {
      // إذا كان leadId مختلف، قم بتحديثه
      if (props.leadId !== numericId) {
        emit('update:leadId', numericId)
      }
      show.value = true
      console.log('[ViewLeadModal] watch route.query.lead -> show set true', { numericId })
    }
  }
}, { immediate: true })

watch(() => props.modelValue, (val) => {
    show.value = val
})

// openLeadView() while the app-level flag is already true (it missed the last close) doesn't
// change modelValue, so the watcher above never fires — open from the request itself.
watch(leadViewOpenSeq, () => {
    if (props.syncUrl && props.modelValue && !show.value) show.value = true
})

// This modal is embedded on more than one page (Kanban, Lead Pool inside kanban_deal, …).
// Capture whichever path it's actually opened on so the "navigated away entirely" guard
// below compares against reality instead of an assumed fixed host page.
const modalHostPath = ref(route.path)

// Navigating away entirely (e.g. "More properties" / a matching listing card
// inside GeneralTab) should just close the modal — not fight the pending
// navigation with the redirect below (route.query.lead is already gone on the
// new route by the time this fires, so that guard no-ops).
watch(() => route.path, (newPath) => {
    if (show.value && newPath !== modalHostPath.value) {
        show.value = false
    }
})


async function queueLeadDetailEntrance() {
    const token = ++entranceToken
    const hasSeed = !!(
        props.initialLead &&
        Number(props.initialLead.id) === Number(props.leadId)
    )
    // Card seed already paints identity + tabs — never hide them with opacity:0.
    if (prefersReducedMotion() || hasSeed) {
        detailAnimating.value = false
        await nextTick()
        if (token === entranceToken && leadModalRoot.value) {
            resetLeadDetailMotion(leadModalRoot.value)
            takeLeadDetailOrigin()
        }
        return
    }
    await nextTick()
    await new Promise((resolve) => requestAnimationFrame(resolve))
    if (token !== entranceToken || !show.value) return
    const root = leadModalRoot.value
    if (!root) {
        detailAnimating.value = false
        return
    }
    const hasData = !!root.querySelector('.lead-view-main')
    playLeadDetailEntrance(root, takeLeadDetailOrigin(), () => {
        detailAnimating.value = false
    })
    window.setTimeout(() => {
        if (token === entranceToken) detailAnimating.value = false
    }, 900)
    if (!hasData) {
        const stop = watch(() => lead.value?.id, async (id) => {
            if (!id || !show.value) return
            stop()
            await nextTick()
            playLeadDetailData(leadModalRoot.value)
        })
    }
}

async function askEditGuard() {
  const ask = generalTabRef.value?.confirmLeave
  if (typeof ask !== 'function') return true
  return (await ask()) !== false
}

// bootstrap-vue-3 drives the bootstrap Modal instance; show() is a no-op while that instance
// still thinks it is shown/transitioning. After a DOM-level force-hide (or a hide it ignored,
// e.g. right after the nested Responsible modal closed) the next open only changed ?lead=
// in the URL and the modal never appeared.
function resetBootstrapLeadModal() {
    const modal = document.getElementById('view-lead-modal')
    const instance = modal && BsModal.getInstance(modal)
    if (instance) {
        instance._isShown = false
        instance._isTransitioning = false
    }
    return instance
}

function ensureLeadModalVisible() {
    const modal = document.getElementById('view-lead-modal')
    if (!show.value || !modal) return
    if (!(modal.classList.contains('show') && modal.style.display === 'block')) {
        resetBootstrapLeadModal()?.show()
    }
}

// Last-resort check once the entrance should be over: if the content is still hidden by the
// motion class or a leftover inline opacity, show it.
function ensureLeadContentVisible() {
    if (!show.value) return
    const root = leadModalRoot.value
    if (!root) return
    const stuck = detailAnimating.value
        || Number(getComputedStyle(root).opacity) < 0.5
        || [...root.querySelectorAll('[data-motion], .lead-view-main, .lead-view-side')]
            .some((el) => Number(getComputedStyle(el).opacity) < 0.5)
    if (!stuck) return
    resetLeadDetailMotion(root)
    detailAnimating.value = false
}

function forceHideStuckLeadModal() {
    const modal = document.getElementById('view-lead-modal')
    if (!modal || show.value) return
    resetBootstrapLeadModal()
    // After @hide preventDefault, bootstrap-vue can leave .modal.show with an empty
    // white shell when content was torn down or opacity animated to 0.
    if (modal.classList.contains('show') || modal.style.display === 'block') {
        modal.classList.remove('show')
        modal.style.display = 'none'
        modal.setAttribute('aria-hidden', 'true')
        document.body.classList.remove('modal-open')
        document.body.style.removeProperty('padding-right')
        document.body.style.removeProperty('overflow')
        document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
            // bootstrap-vue-3 renders its backdrop INSIDE .modal and Vue owns that node —
            // removing it left the lead modal without a backdrop (no dim, outside click
            // stopped closing it). Only drop orphaned top-level ones.
            if (backdrop.closest('.modal')) return
            // Only remove orphaned backdrops once no other bootstrap modal is open.
            if (!document.querySelector('.modal.show')) backdrop.remove()
        })
    }
    resetLeadDetailMotion(leadModalRoot.value)
}

async function closeWithMotion() {
    if (detailExitGuard) return
    if (!(await askEditGuard())) return
    if (detailExitGuard) return
    detailExitGuard = true
    entranceToken += 1
    detailAnimating.value = false
    const openSeq = leadViewOpenSeq.value
    const closingLeadId = props.leadId
    try {
        // Capped: a killed tween never resolves, which left the modal "open" but invisible
        // and every later lead click did nothing.
        await Promise.race([
            playLeadDetailExit(leadModalRoot.value),
            new Promise((resolve) => setTimeout(resolve, 400)),
        ])
    } catch (_) {
        /* still force-close below */
    }
    // A lead was clicked while the exit played — keep the modal open for it instead of
    // closing over the click.
    if (leadViewOpenSeq.value !== openSeq || props.leadId !== closingLeadId) {
        resetLeadDetailMotion(leadModalRoot.value)
        detailAnimating.value = false
        detailExitGuard = false
        return
    }
    show.value = false
    await nextTick()
    requestAnimationFrame(() => {
        forceHideStuckLeadModal()
        detailExitGuard = false
    })
}

function onDetailHide(event) {
    // Second hide (after closeWithMotion sets show=false) must proceed.
    if (detailExitGuard) return
    if (!event || typeof event.preventDefault !== 'function') return
    event.preventDefault()
    void closeWithMotion()
}

watch(show, (val, oldVal) => {
  if (val) {
    activeJump.value = 'details'
    detailExitGuard = false
    const hasSeed = seedMatchesLead(props.initialLead, props.leadId)
    // Never opacity-hide a seeded open — that looked like a blank page for ~1s.
    detailAnimating.value = false
    if (hasSeed) paintFromSeed(props.initialLead, props.leadId)
    modalHostPath.value = route.path
    if (props.leadId) {
      fetchLead()
      initializeLeadListener()
    }
    void queueLeadDetailEntrance()
    nextTick(() => bindJumpObserver())
    // bootstrap-vue-3 shows on its own nextTick — check after that and recover if it didn't.
    nextTick(() => requestAnimationFrame(ensureLeadModalVisible))
    // setTimeout, not rAF: also runs if the tab was in the background.
    clearTimeout(contentVisibleTimer)
    contentVisibleTimer = setTimeout(ensureLeadContentVisible, 1200)
  } else if (oldVal) {
    jumpScroller?.removeEventListener('scroll', onJumpScroll)
    jumpScroller = null
    detailAnimating.value = false
    if (!detailExitGuard) stopLeadDetailMotion()
    if (pendingStageChange.value?.requirementOnly) {
      showStageChangeModal.value = false
      clearPendingStageChange()
    }
    fetchLeadGeneration++
    cleanup()
    cancelEditName()
    activeTab.value = 'general'
    if (props.syncUrl && route.query.lead) {
      router.push({
        query: {}
      }).catch(() => {})
    }
  }
  emit('update:modelValue', val)
}, { immediate: true })


let ignoreLeadSwitch = false
watch(() => props.leadId, async (newLeadId, oldLeadId) => {
    if (!show.value) return
    if (!newLeadId || newLeadId === oldLeadId) return
    if (ignoreLeadSwitch) {
      ignoreLeadSwitch = false
      return
    }
    if (oldLeadId && !(await askEditGuard())) {
      ignoreLeadSwitch = true
      emit('update:leadId', oldLeadId)
      return
    }
    if (props.syncUrl) {
      // تحديث الرابط عند تغيير leadId
      router.push({
          query: { lead: newLeadId }
      }).catch(() => {})
    }
    fetchLead()
    initializeLeadListener()
    clearTimeout(contentVisibleTimer)
    contentVisibleTimer = setTimeout(ensureLeadContentVisible, 1200)
})

watch(lead, (newLead) => {
    if (lead.value && lead.value.stage_id) {
        leadStageId.value = lead.value.stage_id
    }
}, { immediate: true })

watch(leadStageId, async (newStageId, oldStageId) => {
    if (!isUserAction.value && newStageId !== oldStageId) {
        console.log('External stage update detected:', { newStageId, oldStageId })
    }
}, { immediate: false })

const $showNotification = (message, type = 'info') => {
    if (window.$showNotification) window.$showNotification(message, type)
    else console.log(`${type}: ${message}`)
}
defineExpose({
  show: showWithLeadId,
  hide: hideModal,
  showWithLeadId,
  hideModal,
  open: showWithLeadId,
  close: hideModal
})
</script>

<style scoped>
.view-lead-modal{
        z-index: 1000 !important;
}
.view-lead-modal-content {
    background: #fff;
    border-radius: 18px;
    overflow: hidden;
    font-family: 'Montserrat', sans-serif;
    position: relative;
}

.lead-detail-motion [data-motion],
.lead-detail-motion :deep(.lead-view-main),
.lead-detail-motion :deep(.lead-view-side) {
    opacity: 0;
}

.modal-header-custom {
    display: flex;
    align-items: stretch;
    position: relative;
    padding: 0;
    border-bottom: 1px solid var(--color-border);
    background: var(--color-surface);
    overflow: hidden;
}

.lead-header-accent {
    width: 5px;
    flex: 0 0 5px;
    background: var(--gradient-primary);
}

.lead-header-main {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-width: 0;
    padding: 12px 16px 12px 12px;
}

.lead-header-identity {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    flex: 1 1 auto;
}

.lead-header-mark {
    width: 24px;
    height: 24px;
    flex: 0 0 24px;
    border-radius: 7px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    background: var(--gradient-primary);
    box-shadow: 0 4px 8px rgba(var(--color-primary-rgb), 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.28);
    font-size: 13px;
}

.lead-header-copy {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
}

.lead-header-kicker {
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--color-primary);
    line-height: 1.1;
}

.lead-header-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 0 0 auto;
    margin-left: auto;
}

.lead-header-tools {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex: 0 0 auto;
}

.lead-header-actions + .lead-header-tools {
    margin-left: 0;
}

.lead-header-main > .lead-header-tools:last-child {
    margin-left: 0;
}

.lead-header-main > .lead-header-identity + .lead-header-tools {
    margin-left: auto;
}

.view-lead-modal-content :deep(.stage-selector-wrapper) {
    padding-top: 0;
    padding-bottom: 0;
    background: var(--color-surface);
}

.modal-header-custom.is-above-requirement {
    z-index: 2;
}

.lead-converted-deal-link,
.lead-converted-create-deal {
    flex: 0 1 auto;
    max-width: 280px;
    height: 26px;
    margin: 0;
    padding: 0 10px 0 12px;
    border-radius: 10px;
    border: 1px solid var(--color-purple-light);
    background: #faf5ff;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.lead-converted-deal-kicker {
    flex: 0 0 auto;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--color-primary);
}

.lead-converted-deal-name {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 13px;
    font-weight: 650;
    color: #0B0736;
}

.lead-converted-create-deal {
    justify-content: center;
    padding: 0 14px;
    background: var(--gradient-primary) !important;
    border-color: var(--color-primary);
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 650;
    white-space: nowrap;
}

.lead-converted-deal-kicker {
    flex: 0 0 auto;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--color-primary);
}

.lead-converted-deal-name {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 13px;
    font-weight: 650;
    color: #0B0736;
}

.lead-converted-create-deal {
    justify-content: center;
    background: var(--gradient-primary) !important;
    border-color: var(--color-primary);
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 650;
}

.lead-converted-deal-count {
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    font-size: 11px;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
}

.lead-converted-deal-caret {
    font-size: 14px;
    color: var(--color-primary);
}

.lead-header-actions {
    gap: 8px;
}

.lead-converted-deal-link:hover,
.lead-converted-create-deal:hover {
    filter: brightness(1.06);
}

.complete-requirement-cta {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    margin: 0 0 10px;
    padding: 8px 14px;
    border: none;
    border-radius: 10px;
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 650;
    line-height: 1.2;
    cursor: pointer;
    position: sticky;
    top: 0;
    z-index: 6;
}

.complete-requirement-cta:hover {
    filter: brightness(1.06);
}

.modal-title {
    flex: 1 1 auto;
    min-width: 0;
    font-size: 18px;
    font-weight: 700;
    letter-spacing: -0.015em;
    line-height: 1.2;
    color: var(--color-text-primary);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

@media (max-width: 768px) {
    .modal-header-custom {
        border-bottom: none;
        background:
            radial-gradient(120% 140% at 0% 0%, rgba(var(--color-primary-rgb), 0.16) 0%, rgba(255, 255, 255, 0) 46%),
            linear-gradient(180deg, #faf7fc 0%, #ffffff 100%);
    }

    .lead-header-main {
        gap: 8px;
        padding: 6px 14px 6px 10px;
    }

    .modal-title {
        font-size: 13px;
        letter-spacing: -0.01em;
        line-height: 1.15;
        color: #1c1424;
    }

    .modal-body-custom {
        background: #f7f3f8;
        padding: 8px 8px 10px;
    }
}

/* Inline lead-name edit — mirrors the deal title styles in ViewDealModal */
.lead-title-read-row {
    flex: 1 1 auto;
    min-width: 0;
    padding: 0;
}

.lead-title-read-row .modal-title {
    flex: 0 1 auto;
}

.lead-title-editable {
    cursor: text;
}

.lead-title-edit-btn {
    flex-shrink: 0;
    border: none;
    padding: 0;
    background: transparent;
    cursor: pointer;
    border-radius: 11px;
    line-height: 0;
}

.lead-title-edit-btn-inner {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 9px;
    border: 1px solid #eadff0;
    background: rgba(255, 255, 255, 0.8);
    color: var(--color-primary);
    box-shadow: 0 1px 2px rgba(var(--color-primary-rgb), 0.08);
    transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
}

.lead-title-edit-btn:hover .lead-title-edit-btn-inner {
    background: #fff;
    box-shadow: 0 6px 14px rgba(var(--color-primary-rgb), 0.16);
    transform: translateY(-1px);
}

.lead-title-edit-icon {
    font-size: 14px;
}

.lead-title-input-shell {
    flex: 0 1 auto;
    padding: 2px 0;
    width: min(440px, calc(100vw - 210px));
    max-width: 100%;
}

.view-lead-title-input {
    display: block;
    width: 100%;
    box-sizing: border-box;
    font-size: 16px;
    font-weight: 600;
    font-family: 'Montserrat', sans-serif;
    color: #0B0736;
    line-height: 1.35;
    padding: 6px 14px;
    border-radius: 11px;
    border: 1px solid #e2e8f0;
    background: #fff;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.view-lead-title-input:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
}

.settings-btn, .close-btn, .notification-btn {
    background: none;
    border: none;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.close-btn {
    position: static;
    flex-shrink: 0;
    width: 24px;
    height: 24px;
    margin-left: 0;
    border: 1px solid rgba(var(--color-primary-rgb), 0.16);
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.86);
    color: #5c5366;
    font-size: 14px;
    line-height: 1;
    padding: 0;
    box-shadow: 0 4px 10px rgba(var(--color-primary-rgb), 0.08);
    z-index: 2;
    display: flex;
    justify-content: center;
    align-items: center;
    transition: background 0.15s ease, color 0.15s ease, transform 0.15s ease;
}

.close-btn:hover {
    background: #fff;
    color: var(--color-primary);
    transform: translateY(-1px);
}

.view-lead-delete-btn {
    width: 34px;
    height: 34px;
    margin-right: 8px;
    border: 1px solid rgba(220, 53, 69, 0.28);
    background: #fff;
    color: #dc3545;
    box-shadow: 0 4px 10px rgba(220, 53, 69, 0.12);
}

.view-lead-delete-btn:hover:not(:disabled) {
    background: #dc3545;
    color: #fff;
}

.view-lead-delete-btn:disabled {
    opacity: 0.6;
    cursor: wait;
}

.view-lead-delete-btn .spin {
    animation: view-lead-spin 0.8s linear infinite;
}

@keyframes view-lead-spin {
    to { transform: rotate(360deg); }
}

.view-lead-close-btn {
    width: 34px;
    height: 34px;
    border: 2px solid #fff;
    background: var(--gradient-primary);
    color: #fff;
    box-shadow:
        0 0 0 3px rgba(var(--color-primary-rgb), 0.22),
        0 8px 16px rgba(var(--color-primary-hover-rgb), 0.28);
}

.view-lead-close-btn:hover {
    background: var(--gradient-primary-hover);
    color: #fff;
    box-shadow:
        0 0 0 4px rgba(var(--color-primary-rgb), 0.28),
        0 10px 18px rgba(var(--color-primary-hover-rgb), 0.32);
    transform: scale(1.06);
}

.view-lead-close-btn iconify-icon,
.close-btn iconify-icon {
    width: 18px;
    height: 18px;
    color: inherit;
}

.custom-dropdown-pill :deep(.btn) {
    border-radius: 50px !important;
    border: 1px solid #E5E7EB !important;
    background-color: #fff !important;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s ease;
}

.custom-dropdown-pill :deep(.btn:hover) {
    background-color: #F9FAFB !important;
    border-color: #D1D5DB !important;
}

.custom-dropdown-pill :deep(.btn:focus) {
    box-shadow: none !important;
}

.text-neutral-500 {
    color: #9CA3AF !important;
}

.tabs-container {
    padding: 0 18px;
    background: var(--color-surface);
    border-bottom: 1px solid var(--color-border);
}

.view-lead-tabs {
    display: flex;
    gap: 0;
    width: 100%;
}

.tab-item {
    flex: 1 1 0;
    background: transparent;
    border: none;
    border-bottom: 2px solid transparent;
    border-radius: 0;
    min-height: 42px;
    padding: 10px 8px 12px;
    font-size: 13px;
    font-weight: 600;
    color: var(--color-text-secondary);
    position: relative;
    cursor: pointer;
    white-space: nowrap;
    text-align: center;
    transition: color 0.15s ease, border-color 0.15s ease;
}

.tab-item:hover {
    color: var(--color-primary);
}

.tab-item.active {
    background: transparent !important;
    border-bottom-color: var(--color-primary);
    color: var(--color-primary) !important;
    font-weight: 700;
}

.tab-item.active::after {
    display: none;
}

/* Phone: keep the previous pill tabs */
@media (max-width: 768px) {
    .tabs-container {
        padding: 0 12px 6px;
        background: linear-gradient(180deg, #ffffff 0%, #f7f3f8 100%);
        border-bottom: 1px solid #f0e8f4;
    }

    .view-lead-tabs {
        gap: 6px;
    }

    .tab-item {
        background: #fff;
        border: 1px solid #eadff0;
        border-bottom: 1px solid #eadff0;
        border-radius: 999px;
        min-height: 26px;
        padding: 0 8px;
        font-size: 11px;
        font-weight: 600;
        color: #5c5366;
    }

    .tab-item.active {
        background: var(--gradient-primary) !important;
        border-color: var(--color-primary);
        color: #ffffff !important;
        font-weight: 600;
    }
}

.bg-light-gray {
    background-color: #F8FAFC;
}

.radius-12 { border-radius: 12px; }
.radius-8 { border-radius: 8px; }
.radius-4 { border-radius: 4px; }
.radius-100 { border-radius: 100px; }

.section-title {
    font-size: 14px;
    font-weight: 600;
    color: #0B0736;
}

.info-label {
    display: block;
    font-size: 12px;
    color: #64748B;
    margin-bottom: 2px;
}

.info-value {
    font-size: 13px;
    font-weight: 600;
    color: #0B0736;
}

.info-group {
    margin-bottom: 12px;
}

.responsible-person-box {
    background: #fff;
    border: 1px solid #F3F3F3;
    box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.03);
}

.match-card {
    background: #fff;
    border: 1px solid #F3F3F3;
    box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.03);
}

.btn-toggle {
    background: none;
    border: none;
    font-size: 13px;
    font-weight: 600;
    color: #64748B;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-toggle.active {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
    box-shadow: 0px 4px 8px rgba(1, 6, 44, 0.2);
}

.comment-box {
    background: #fff;
    border: 1px solid #E2E8F0 !important;
}

.btn-primary {
    background: var(--gradient-primary) !important;
    border: none;
    font-weight: 500;
}

.btn-light {
    background: #F1F5F9;
    border: none;
    color: #475569;
    font-weight: 500;
}

.bg-info-soft {
    background-color: #E0F2FE;
}

.text-info {
    color: #0EA5E9;
}

.bg-success-soft {
    background-color: #D1FAE5;
}

.text-success {
    color: #10B981;
}

.bg-warning-soft {
    background-color: #FEF3C7;
}

.bg-primary-soft {
    background-color: #DBEAFE;
}

.text-primary {
    color: #3B82F6;
}

.h-fit-content {
    height: fit-content;
}

.history-content {
    animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.avatar-sm {
    width: 32px;
    height: 32px;
    object-fit: cover;
}

.timeline-date {
    padding-left: 44px;
}

/*
 * Do NOT raise .modal-backdrop above .modal-dialog here.
 * bootstrap-vue-3 nests the backdrop INSIDE .modal (after the dialog), so a high
 * backdrop z-index covers the lead content and makes every lead look dimmed/blurred.
 */

.stage-change-modal-overlay {
    z-index: 14000 !important;
    pointer-events: auto !important;
}




.stage-change-modal-overlay * {
    pointer-events: auto !important;
    user-select: text !important;
}

textarea, input, select {
    pointer-events: auto !important;
    user-select: text !important;
}

:deep(.kanban-mobile-fullscreen-modal .modal-content),
:deep(.kanban-mobile-fullscreen-modal .modal-body),
.modal-body-custom {
    overflow-x: hidden !important;
}

:deep(.kanban-mobile-fullscreen-modal .modal-content) {
    overflow: visible !important;
}

.view-lead-back-btn {
    display: none;
}

.view-lead-edit-btn {
    display: none;
}

@media (max-width: 768px) {
    .close-btn,
    .view-lead-close-btn,
    .view-lead-back-btn,
    .view-lead-delete-btn {
        position: relative !important;
        top: auto !important;
        right: auto !important;
        left: auto !important;
        transform: none;
        width: 28px !important;
        height: 28px !important;
        min-width: 28px !important;
        min-height: 28px !important;
        margin-left: 0;
        padding: 0;
        display: flex !important;
        justify-content: center;
        align-items: center;
        flex-shrink: 0;
        box-shadow: none;
        border-radius: 999px;
        border: none;
        z-index: 10 !important;
    }

    .view-lead-back-btn {
        order: 1;
        background: rgba(15, 23, 42, 0.06) !important;
        color: #0f172a !important;
    }

    /* Section pencils handle edit on mobile — hide header edit */
    .view-lead-edit-btn,
    .view-lead-edit-btn--desktop-only {
        display: none !important;
    }

    .view-lead-delete-btn {
        background: rgba(220, 53, 69, 0.12) !important;
        color: #dc3545 !important;
        border: 1px solid rgba(220, 53, 69, 0.28) !important;
    }

    .view-lead-close-btn {
        display: flex !important;
        background: rgba(var(--color-primary-rgb), 0.12) !important;
        color: var(--color-primary) !important;
        border: 1px solid rgba(var(--color-primary-rgb), 0.22) !important;
        box-shadow: none !important;
    }

    .close-btn iconify-icon,
    .view-lead-back-btn iconify-icon,
    .view-lead-edit-btn iconify-icon,
    .view-lead-delete-btn iconify-icon,
    .view-lead-close-btn iconify-icon,
    .close-btn svg,
    .view-lead-back-btn svg,
    .view-lead-edit-btn svg,
    .view-lead-delete-btn svg,
    .view-lead-close-btn svg {
        width: 16px !important;
        height: 16px !important;
        color: inherit !important;
        fill: currentColor !important;
        stroke: currentColor !important;
    }

    .view-lead-back-btn iconify-icon,
    .view-lead-back-btn svg {
        color: #0f172a !important;
    }

    .view-lead-edit-btn iconify-icon,
    .view-lead-edit-btn svg,
    .view-lead-close-btn iconify-icon,
    .view-lead-close-btn svg {
        color: var(--color-primary) !important;
    }

    .view-lead-delete-btn iconify-icon,
    .view-lead-delete-btn svg {
        color: #dc3545 !important;
    }

    .lead-header-accent {
        display: none;
    }

    .modal-header-custom {
        position: sticky;
        top: 0;
        z-index: 10;
        flex-shrink: 0;
        align-items: stretch;
        width: 100%;
        margin: 0 0 6px;
        padding: 0 !important;
        border-radius: 0;
        border-left: 0;
        border-right: 0;
        background: transparent !important;
        border: 0 !important;
        overflow: visible;
    }

    .lead-header-main {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px 6px;
        width: 100%;
        padding: 4px 8px 6px;
    }

    .lead-header-identity {
        flex: 1 1 0;
        min-width: 0;
        order: 2;
        justify-content: center;
        max-width: none;
    }

    .lead-header-copy {
        width: 100%;
        align-items: center;
        text-align: center;
    }

    .lead-title-read-row {
        justify-content: center;
        width: 100%;
    }

    .lead-header-kicker,
    .lead-header-mark,
    .lead-title-edit-btn--desktop {
        display: none !important;
    }

    .lead-header-actions {
        order: 4;
        flex: 1 1 100%;
        width: 100%;
        margin-left: 0;
        gap: 8px;
    }

    .lead-header-actions:empty {
        display: none;
    }

    .lead-header-tools {
        order: 3;
        margin-left: 0;
        gap: 4px;
    }

    .lead-converted-deal-link,
    .lead-converted-create-deal {
        flex: 1 1 0;
        max-width: none;
        height: 34px;
        justify-content: center;
    }

    .modal-title {
        font-size: 13px;
        line-height: 1.2;
        padding-right: 0;
        text-align: center;
        width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    :deep(.kanban-mobile-fullscreen-modal) {
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        height: 100dvh !important;
    }
    :deep(.kanban-mobile-fullscreen-modal .modal-content) {
        height: 100dvh !important;
        border-radius: 0 !important;
    }
    :deep(.kanban-mobile-fullscreen-modal .modal-body) {
        height: 100dvh !important;
        padding: 0 !important;
    }
    .view-lead-modal-content {
        height: 100dvh;
        max-height: 100dvh;
        border-radius: 0 !important;
        padding: calc(6px + env(safe-area-inset-top, 0px)) 10px calc(10px + env(safe-area-inset-bottom, 0px)) !important;
        display: flex;
        flex-direction: column;
        background: var(--color-background, #f3f2f6);
        overflow: hidden;
    }
    .modal-body-custom,
    .modal-body-custom.is-split-scroll {
        flex: 1 1 auto;
        min-height: 0;
        display: block;
        overflow-y: auto;
        padding: 6px 2px 18px !important;
        background: transparent !important;
    }
    .modal-header-custom,
    .stage-selector-wrapper,
    .tabs-container {
        background: #fff;
        border-radius: 14px;
        border: 1px solid var(--color-border, #e8e6ee);
        padding-left: 10px !important;
        padding-right: 10px !important;
    }

    .modal-header-custom {
        width: 100%;
        margin-left: 0;
        margin-right: 0;
        border-radius: 0;
        border: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        background: transparent !important;
    }
    :deep(.stage-selector-wrapper .stage-text) {
        font-size: 11px !important;
    }
    .stage-selector-wrapper {
        border: 0 !important;
        background: transparent !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-bottom: 6px !important;
    }
    .tabs-container {
        margin-top: 0;
        margin-bottom: 6px;
        padding-top: 4px !important;
        padding-bottom: 4px !important;
        border-radius: 999px !important;
        background: var(--color-surface-muted, #f4f5f7) !important;
        border-color: transparent !important;
    }

    .view-lead-tabs {
        gap: 4px;
    }

    .tab-item {
        min-height: 28px;
        font-size: 11px;
        padding: 0 6px;
        border: 0;
        background: transparent;
        color: var(--color-tab-inactive, #4b4568);
    }

    .tab-item.active {
        background: var(--gradient-primary) !important;
        color: #fff !important;
        box-shadow: 0 4px 10px rgba(var(--color-primary-rgb), 0.22);
    }

    .lead-jump {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 4px;
        flex-shrink: 0;
        margin: 0 0 8px;
        padding: 4px;
        border-radius: 16px;
        background: var(--gradient-primary);
        position: relative;
        z-index: 8;
    }

    .lead-jump__btn {
        min-height: 40px;
        border: 0;
        border-radius: 12px;
        background: transparent;
        color: rgba(255, 255, 255, 0.72);
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.01em;
    }

    .lead-jump__btn.is-active {
        background: #fff;
        color: var(--color-primary);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.16);
    }

    .modal-title {
        font-size: 13px;
        font-weight: 700;
        color: var(--color-text-primary, #171717);
    }

    .stage-selector-wrapper {
        margin-bottom: 6px;
    }
    .details-content,
    .timeline-content,
    .history-content {
        border-radius: 14px;
        border: 1px solid #eef2f7;
        background: #fff;
        padding: 10px !important;
    }
}
/* Outer shell only — dialog/backdrop stacking is fixed in the unscoped block below. */
.modal {
    z-index: 12200 !important;
}

:deep(.view-lead-modal) {
    padding: 0 !important;
    height: 90vh;
    max-height: 90vh;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

/* تعديل الـ modal-content */
:deep(.modal-content) {
    height: 90vh;
    max-height: 90vh;
    border-radius: 20px;
    border: 2px solid transparent;
    background:
        linear-gradient(#fff, #fff) padding-box,
        linear-gradient(145deg, var(--color-primary-muted) 0%, var(--color-primary) 50%, var(--color-primary-glow) 100%) border-box;
    box-shadow:
        0 0 0 5px rgba(var(--color-primary-rgb), 0.08),
        0 28px 70px rgba(0, 80, 55, 0.16);
    overflow: hidden;
}

/* المحتوى الداخلي */
.view-lead-modal-content {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #fff;
    font-family: 'Montserrat', sans-serif;
}

/* الأجزاء الثابتة */
.lead-jump {
    display: none;
}

@media (max-width: 768px) {
    .lead-jump {
        display: grid;
    }
}

.modal-header-custom,
.stage-selector-wrapper,
.tabs-container,
.lead-jump {
    flex-shrink: 0;
}

/* الجزء القابل للسكرول */
.modal-body-custom {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    background: var(--color-background);
    padding: 8px 16px 16px;
}

.modal-body-custom.is-split-scroll {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    min-height: 0;
}

.modal-body-custom.is-split-scroll > * {
    flex: 1 1 auto;
    min-height: 0;
}

@media (max-width: 900px) {
    .modal-body-custom.is-split-scroll {
        display: block;
        overflow-y: auto;
    }

    .modal-body-custom.is-split-scroll > * {
        flex: none;
        min-height: auto;
    }
}

.modal-body-custom::-webkit-scrollbar {
    width: 6px;
}

.modal-body-custom::-webkit-scrollbar-track {
    background: #F1F5F9;
    border-radius: 10px;
}

.modal-body-custom::-webkit-scrollbar-thumb {
    background: #CBD5E1;
    border-radius: 10px;
}

.modal-body-custom::-webkit-scrollbar-thumb:hover {
    background: #94A3B8;
}

/* للشاشات الصغيرة */
@media (max-width: 768px) {
    :deep(.view-lead-modal),
    :deep(.modal-content) {
        height: 100dvh;
        max-height: 100dvh;
        border-radius: 0;
    }
}
</style>
<style>
/* bootstrap-vue-3: backdrop is a sibling AFTER .modal-dialog inside #view-lead-modal.
   Keep the dialog above that nested backdrop or the lead looks permanently dimmed. */
.modal#view-lead-modal {
    z-index: 12200 !important;
}
.modal#view-lead-modal .modal-backdrop {
    z-index: 1 !important;
}
.modal#view-lead-modal .modal-dialog {
    position: relative;
    z-index: 2 !important;
    max-width: min(1240px, 96vw) !important;
    width: min(1240px, 96vw) !important;
    max-height: 90vh !important;
    margin: 3vh auto !important;
}

.modal#view-lead-modal .modal-content {
    border-radius: 20px !important;
    border: 2px solid transparent !important;
    background:
        linear-gradient(#fff, #fff) padding-box,
        linear-gradient(145deg, var(--color-primary-muted) 0%, var(--color-primary) 50%, var(--color-primary-glow) 100%) border-box !important;
    box-shadow:
        0 0 0 5px rgba(var(--color-primary-rgb), 0.08),
        0 28px 70px rgba(0, 80, 55, 0.16) !important;
    overflow: hidden !important;
}

.view-lead-modal {
    padding: 0 !important;
    height: 90vh;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
}

#view-lead-modal .view-lead-close-btn {
    width: 34px;
    height: 34px;
    border: 2px solid #fff;
    border-radius: 50%;
    background: var(--gradient-primary);
    color: #fff;
    box-shadow:
        0 0 0 3px rgba(var(--color-primary-rgb), 0.22),
        0 8px 16px rgba(var(--color-primary-hover-rgb), 0.28);
}

#view-lead-modal .view-lead-close-btn:hover {
    background: var(--gradient-primary-hover);
    color: #fff;
    transform: scale(1.06);
}

#view-lead-modal .view-lead-close-btn iconify-icon,
#view-lead-modal .view-lead-close-btn svg {
    color: #fff;
    width: 18px;
    height: 18px;
}

@media (max-width: 768px) {
    .view-lead-modal {
        height: 100dvh !important;
        max-height: 100dvh !important;
        overflow: hidden !important;
    }

    .modal#view-lead-modal .modal-dialog {
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        height: 100dvh !important;
        max-height: 100dvh !important;
    }

    .modal#view-lead-modal .modal-content {
        height: 100dvh !important;
        max-height: 100dvh !important;
        border-radius: 0 !important;
        border-color: transparent !important;
        background: #fff !important;
        box-shadow: none !important;
        overflow: hidden !important;
    }

    #view-lead-modal .view-lead-back-btn,
    #view-lead-modal .view-lead-delete-btn,
    #view-lead-modal .view-lead-close-btn {
        position: relative !important;
        top: auto !important;
        right: auto !important;
        left: auto !important;
        width: 28px !important;
        height: 28px !important;
        min-width: 28px !important;
        min-height: 28px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 999px !important;
        box-shadow: none !important;
        z-index: 20 !important;
    }

    /* Edit lives on Lead Information / Client Requirement sections on mobile */
    #view-lead-modal .view-lead-edit-btn,
    #view-lead-modal .view-lead-edit-btn--desktop-only {
        display: none !important;
    }

    #view-lead-modal .view-lead-back-btn {
        background: rgba(15, 23, 42, 0.06) !important;
        color: #0f172a !important;
        border: none !important;
    }

    #view-lead-modal .view-lead-delete-btn {
        background: rgba(220, 53, 69, 0.12) !important;
        color: #dc3545 !important;
        border: 1px solid rgba(220, 53, 69, 0.28) !important;
    }

    #view-lead-modal .view-lead-close-btn {
        background: rgba(var(--color-primary-rgb), 0.12) !important;
        color: var(--color-primary) !important;
        border: 1px solid rgba(var(--color-primary-rgb), 0.22) !important;
    }

    #view-lead-modal .view-lead-back-btn iconify-icon,
    #view-lead-modal .view-lead-back-btn svg {
        color: #0f172a !important;
        fill: currentColor !important;
    }

    #view-lead-modal .view-lead-edit-btn iconify-icon,
    #view-lead-modal .view-lead-edit-btn svg,
    #view-lead-modal .view-lead-close-btn iconify-icon,
    #view-lead-modal .view-lead-close-btn svg {
        color: var(--color-primary) !important;
        fill: currentColor !important;
        width: 16px !important;
        height: 16px !important;
    }

    #view-lead-modal .view-lead-delete-btn iconify-icon,
    #view-lead-modal .view-lead-delete-btn svg {
        color: #dc3545 !important;
        fill: currentColor !important;
        width: 16px !important;
        height: 16px !important;
    }

    #view-lead-modal .modal-header-custom {
        display: flex !important;
        align-items: stretch !important;
        width: 100% !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        padding: 0 !important;
        border-radius: 0 !important;
        overflow: visible !important;
        flex-shrink: 0 !important;
        background: transparent !important;
        border: 0 !important;
    }

    #view-lead-modal .lead-header-main {
        flex-wrap: wrap !important;
        align-items: center !important;
    }

    #view-lead-modal .lead-header-identity {
        flex: 1 1 0 !important;
        min-width: 0 !important;
        max-width: none !important;
        justify-content: center !important;
    }

    #view-lead-modal .lead-header-copy,
    #view-lead-modal .lead-title-read-row {
        min-width: 0 !important;
        max-width: 100% !important;
        overflow: hidden !important;
        justify-content: center !important;
        text-align: center !important;
    }

    #view-lead-modal .lead-header-actions {
        flex: 1 1 100% !important;
        width: 100% !important;
        margin-left: 0 !important;
    }

    #view-lead-modal .modal-title {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        max-width: 100% !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    #view-lead-modal .modal-content {
        background: var(--color-background, #f3f2f6) !important;
    }

    /* Hide chat FAB behind lead modal on mobile */
    body:has(#view-lead-modal.show) .chat-floating-btn {
        display: none !important;
    }
}
</style>
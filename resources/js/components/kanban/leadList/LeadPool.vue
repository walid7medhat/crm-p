<template>
    <div class="lead-pool-wrapper" :class="{ 'lead-pool-wrapper--searching': searching }">
        <!-- Lead Pool turned off for this agent (Lead Pool Settings page). -->
        <div v-if="assignmentStatus.enabled === false" class="lead-pool-disabled-notice" role="status">
            Lead Pool is not enabled for your account. Please contact your branch admin.
        </div>
        <!-- Lead Pool tabs: All · Pool · Broker (permitted viewers) · Blacklist. -->
        <div class="lead-pool-tabs" role="tablist" aria-label="Lead Pool lists">
            <button
                v-for="t in visiblePoolTabs"
                :key="t.value"
                type="button"
                role="tab"
                class="pool-tab"
                :class="[`pool-tab--${t.value}`, { active: poolTab === t.value }]"
                :aria-selected="poolTab === t.value"
                :disabled="loading && poolTab !== t.value"
                @click="setPoolTab(t.value)"
            >
                <iconify-icon :icon="t.icon" />
                <span>{{ t.label }}</span>
                <b class="pool-tab__count">{{ tabCounts[t.value] ?? 0 }}</b>
            </button>
            <!-- Export: admins only, once a search is applied. -->
            <button
                v-if="canExportPool && hasExportableSearch"
                type="button"
                class="pool-export"
                :disabled="exporting || loading"
                title="Download the leads matching this search as Excel"
                @click="exportPool"
            >
                <span v-if="exporting" class="spinner-border spinner-border-sm" role="status" aria-hidden="true" />
                <iconify-icon v-else icon="lucide:download" />
                <span>{{ exporting ? 'Exporting…' : 'Export Excel' }}</span>
                <small v-if="exportCount != null">({{ exportCount }})</small>
            </button>
            <button
                v-if="canSeeBrokers && isSuperAdmin"
                type="button"
                class="pool-tab pool-tab--icon"
                title="Broker words & email domains"
                aria-label="Broker words and email domains"
                @click="showBrokerKeywords = true"
            >
                <iconify-icon icon="lucide:settings-2" />
            </button>
        </div>
        <div class="lead-pool-filterbar">
            <span class="lead-pool-filterbar__label">TYPE</span>
            <button
                v-for="t in leadTypeChips"
                :key="t.value"
                type="button"
                class="type-chip"
                :class="[`type-chip--${t.value}`, { active: leadTypeFilter === t.value }]"
                :disabled="loading"
                @click="toggleLeadType(t.value)"
            >
                <iconify-icon :icon="t.icon" />
                <span class="type-chip__name">{{ t.label }}</span>
                <b class="type-chip__count">{{ typeCounts[t.value] }}</b>
            </button>
        </div>
        <div v-if="loading && leads.length === 0" class="lead-pool-loading">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="lead-pool-loading__text">Loading Lead Pool…</p>
        </div>

        <div v-else-if="!loading && leads.length === 0" class="lead-pool-empty-state">
            <p class="lead-pool-empty-state__text">
                {{ hasActivePoolSearch ? 'There are currently no data on this page' : 'No leads found in Lead Pool' }}
            </p>
        </div>

        <template v-else>
        <div class="lead-pool-toolbar">
            <button
                v-if="!selectMode"
                type="button"
                class="lead-pool-toolbar__btn lead-pool-toolbar__btn--primary"
                @click="enterSelectMode"
            >
                <iconify-icon icon="lucide:check-square" />
                <span>Select leads</span>
            </button>

            <template v-else>
                <button
                    type="button"
                    class="lead-pool-toolbar__btn lead-pool-toolbar__btn--ghost"
                    @click="exitSelectMode"
                >
                    <iconify-icon icon="lucide:x" />
                    <span>Done</span>
                </button>

                <label class="lead-pool-toolbar__select-all">
                    <input
                        type="checkbox"
                        :checked="allOnPageSelected"
                        :indeterminate="someOnPageSelected && !allOnPageSelected"
                        @change="onSelectAllChange"
                    />
                    <span>All on page</span>
                </label>

                <span class="lead-pool-toolbar__count">{{ selection.count }} selected</span>

                <button
                    type="button"
                    class="lead-pool-toolbar__btn lead-pool-toolbar__btn--assign"
                    :disabled="!selection.hasSelection.value || isAssigning"
                    @click="handleBulkAssignToMe"
                >
                    <iconify-icon
                        :icon="isAssigning ? 'lucide:loader-2' : 'lucide:user-check'"
                        :class="{ 'lead-pool-toolbar__spin': isAssigning }"
                    />
                    <span>{{ isAssigning ? 'Assigning…' : 'Assign To Me' }}</span>
                </button>

                <button
                    v-if="canAssignToOthers"
                    type="button"
                    class="lead-pool-toolbar__btn lead-pool-toolbar__btn--assign-to"
                    :disabled="!selection.hasSelection.value || isAssigning"
                    @click="openAssignToModal"
                >
                    <iconify-icon icon="lucide:user-plus" />
                    <span>Assign To…</span>
                </button>
            </template>
        </div>

        <p v-if="selectMode" class="lead-pool-toolbar__tip">
            Tap cards to select · Shift+click for range · Esc to cancel
        </p>

        <div class="leads-grid" :class="{ 'leads-grid--select-mode': selectMode }">
            <LeadPoolCard
                v-for="lead in leads"
                :key="lead.id"
                v-memo="[lead.id, selection.isSelected(lead.id), selectMode, lead.merged_count, lead.has_service_duplicate, lead.is_broker, lead.broker_override, lead.stage_id, brokerSaving[lead.id]]"
                :selected="selection.isSelected(lead.id)"
                :select-mode="selectMode"
                @toggle="(e) => selection.handleCardClick(lead.id, e)"
                @open="viewLead(lead)"
            >
                <div class="kanban-card bg-white p-12 radius-12 cursor-pointer lead-card">
                    <div class="task-header d-flex align-items-center justify-content-between gap-2 mb-12">
                        <p class="task-title flex-grow-1 mb-0 min-w-0 text-truncate" :title="lead.lead_name || lead.name">{{ lead.lead_name || lead.name || 'Untitled Lead' }}</p>
                        <span
                            v-if="lead.has_service_duplicate"
                            class="lead-blacklist-badge"
                            title="Blacklisted"
                        >
                            Blacklisted
                        </span>
                        <span
                            v-if="canSeeBrokers && lead.is_broker"
                            class="lead-broker-badge"
                            :title="brokerTitle(lead)"
                        >
                            Broker
                        </span>
                        <span
                            v-if="parkedStageLabel(lead)"
                            class="lead-stage-chip"
                            :title="`Still in ${parkedStageLabel(lead)} — shown here because it is a broker`"
                        >
                            {{ parkedStageLabel(lead) }}
                        </span>
                        <button
                            v-if="canSeeBrokers"
                            type="button"
                            class="lead-broker-toggle"
                            :class="{ 'lead-broker-toggle--on': lead.is_broker }"
                            :disabled="!!brokerSaving[lead.id]"
                            :title="lead.is_broker ? 'Not a broker — remove the Broker label' : 'Mark as broker'"
                            :aria-label="lead.is_broker ? 'Remove broker label' : 'Mark as broker'"
                            @click.stop="setBrokerFlag(lead, !lead.is_broker)"
                            @dblclick.stop
                        >
                            <iconify-icon :icon="lead.is_broker ? 'lucide:briefcase-business' : 'lucide:briefcase'" />
                        </button>
                        <button
                            v-if="Number(lead.merged_count) > 0"
                            type="button"
                            class="merged-flag"
                            aria-label="Show merged leads"
                            @click.stop="openMergedLeadsModal(lead.id, $event.currentTarget)"
                            @pointerenter="mergedHoverOpen(lead.id, $event)"
                            @pointerleave="mergedHoverLeave"
                            @dblclick.stop
                        >
                            <iconify-icon icon="lucide:git-merge" />
                            <span>{{ lead.merged_count }}</span>
                        </button>
                        <div 
                            v-if="canSeeDuplicates && lead.duplicate_no > 0"
                            class="duplicate-badge position-relative cursor-pointer"
                            @click.stop="openDuplicateLeadsModal(lead.id, $event)"
                        >
                            <div class="duplicate-icon-wrapper">
                                <div class="duplicate-rectangle duplicate-rectangle-back"></div>
                                <div class="duplicate-rectangle duplicate-rectangle-front">
                                    <span class="duplicate-number">{{ lead.duplicate_no || 0 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="task-info">
                        <template v-for="field in enabledFieldsForLead(lead)" :key="field.key">
                            <!-- Responsible Person -->
                            <div v-if="field.key === 'responsible_person' && hasResponsiblePerson(lead)" 
                                class="responsible-info d-flex align-items-center justify-content-between mb-12">
                                <div class="d-flex align-items-center gap-2">
                                    <div
                                        class="person-hover-anchor"
                                        @mouseenter.stop="showPersonHoverCard(lead, 'responsible')"
                                        @mouseleave.stop="hidePersonHoverCard"
                                        @click.stop="openPersonProfile(lead, 'responsible', $event)"
                                    >
                                        <img v-if="lead.responsible_person?.avatar" :src="lead.responsible_person.avatar" alt="" class="avatar-sm rounded-circle" />
                                        <div v-else class="avatar-sm rounded-circle bg-neutral-200 d-flex align-items-center justify-content-center">
                                            <iconify-icon icon="solar:user-bold" class="text-neutral-600"></iconify-icon>
                                        </div>
                                        <transition name="person-hover-pop">
                                            <div
                                                v-if="isPersonHoverVisible(lead, 'responsible') && activePersonHover?.data"
                                                class="person-hover-card"
                                                @mouseenter.stop="cancelPersonHoverHide"
                                                @mouseleave.stop="hidePersonHoverCard"
                                                @click.stop="openPersonProfile(lead, 'responsible', $event)"
                                            >
                                                <div class="person-hover-head">
                                                    <img
                                                        v-if="activePersonHover.data.avatar"
                                                        :src="activePersonHover.data.avatar"
                                                        alt=""
                                                        class="person-hover-avatar"
                                                    />
                                                    <div v-else class="person-hover-avatar person-hover-avatar-fallback d-flex align-items-center justify-content-center">
                                                        <iconify-icon icon="solar:user-bold" class="text-neutral-600" />
                                                    </div>
                                                    <div class="person-hover-head-text">
                                                        <div class="person-hover-name">{{ activePersonHover.data.name }}</div>
                                                        <div class="person-hover-role">{{ activePersonHover.data.position }}</div>
                                                    </div>
                                                </div>
                                                <div class="person-hover-line"><span>Reports To</span><b>{{ activePersonHover.data.manager }}</b></div>
                                                <div class="person-hover-line"><span>Branch</span><b>{{ activePersonHover.data.branch }}</b></div>
                                            </div>
                                        </transition>
                                    </div>
                                    <div>
                                        <div class="info-value" 
                                            @mouseenter.stop="showPersonHoverCard(lead, 'responsible')"
                                            @mouseleave.stop="hidePersonHoverCard"  
                                            @click.stop="openPersonProfile(lead, 'responsible', $event)">
                                            {{ lead.responsible_person?.name }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Assigned By -->
                            <div v-else-if="field.key === 'assigned_by' && hasAssignedBy(lead)">
                                <hr class="mb-2 border-neutral-200">
                                <div class="mt-1 d-flex align-items-center justify-content-between assignedBy">
                                    <div class="info-item">
                                        <div class="info-label text-secondary-light text-xs mb-1">Assigned</div>
                                        <div class="info-value">{{ formatDate(lead.assigned_at) }}</div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <div
                                        class="person-hover-anchor"
                                        @mouseenter.stop="showPersonHoverCard(lead, 'assigned')"
                                        @mouseleave.stop="hidePersonHoverCard"
                                        @click.stop="openPersonProfile(lead, 'assigned', $event)"
                                    >
                                        <img v-if="lead.parent?.avatar" :src="lead.parent.avatar" alt="" class="avatar-sm rounded-circle" />
                                        <div v-else class="avatar-sm rounded-circle bg-neutral-200 d-flex align-items-center justify-content-center">
                                            <iconify-icon icon="solar:user-bold" class="text-neutral-600"></iconify-icon>
                                        </div>
                                        <transition name="person-hover-pop">
                                            <div
                                                v-if="isPersonHoverVisible(lead, 'assigned') && activePersonHover?.data"
                                                class="person-hover-card person-hover-card-right"
                                                @mouseenter.stop="cancelPersonHoverHide"
                                                @mouseleave.stop="hidePersonHoverCard"
                                                @click.stop="openPersonProfile(lead, 'assigned', $event)"
                                            >
                                                <div class="person-hover-head">
                                                    <img
                                                        v-if="activePersonHover.data.avatar"
                                                        :src="activePersonHover.data.avatar"
                                                        alt=""
                                                        class="person-hover-avatar"
                                                    />
                                                    <div v-else class="person-hover-avatar person-hover-avatar-fallback d-flex align-items-center justify-content-center">
                                                        <iconify-icon icon="solar:user-bold" class="text-neutral-600" />
                                                    </div>
                                                    <div class="person-hover-head-text">
                                                        <div class="person-hover-name">{{ activePersonHover.data.name }}</div>
                                                        <div class="person-hover-role">{{ activePersonHover.data.position }}</div>
                                                    </div>
                                                </div>
                                                <div class="person-hover-line"><span>Reports To</span><b>{{ activePersonHover.data.manager }}</b></div>
                                                <div class="person-hover-line"><span>Branch</span><b>{{ activePersonHover.data.branch }}</b></div>
                                            </div>
                                        </transition>
                                    </div>
                                    <!-- <LeadSourceMark :source="lead.lead_source" /> -->
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Other fields -->
                            <div v-else-if="field.key === 'created_at'" class="info-item date-info d-flex align-items-center gap-1 mb-8">
                                <span class="text-secondary-light text-xs">Created</span>
                                <span>{{ formatDate(lead.created_at) }}</span>
                            </div>
                            <div v-else-if="field.key === 'created_by'" class="info-item mb-8">
                                <div class="info-label text-secondary-light text-xs">Created By</div>
                                <div class="info-value">{{ lead.added_by_user?.name || lead.added_by || '—' }}</div>
                            </div>
                            <div v-else-if="field.key === 'first_name'" class="info-item mb-8">
                                <div class="info-label text-secondary-light text-xs">Name</div>
                                <div class="info-value">{{ lead.salutation || '' }} {{ lead.first_name }}</div>
                            </div>
                            <div v-else-if="field.key === 'lead_source' && lead.lead_source" class="info-item mb-8">
                                <div class="info-label text-secondary-light text-xs mb-1">Source</div>
                                <div class="info-value">{{ lead.lead_source }}</div>
                            </div>
                            <div v-else-if="field.key === 'lead_branch_source' && lead.lead_branch_source" class="info-item mb-12">
                                <div class="info-label text-secondary-light text-xs mb-1">Lead Branch Source</div>
                                <div class="info-value">{{ lead.lead_branch_source }}</div>
                            </div>
                            <div v-else-if="field.key === 'work_phone' && lead.work_phone" class="info-item mb-8">
                                <div class="info-label text-secondary-light text-xs">Phone</div>
                                <div class="info-value info-value--phone">
                                    <span
                                        v-if="phoneCountryFlag(lead)"
                                        class="phone-country-flag"
                                        :title="phoneCountryTitle(lead)"
                                        aria-hidden="true"
                                    >{{ phoneCountryFlag(lead) }}</span>
                                    <span>{{ lead.work_phone.slice(0,8) + '....' }}</span>
                                </div>
                            </div>
                            <div v-else-if="field.key === 'email' && lead.email" class="info-item mb-8">
                                <div class="info-label text-secondary-light text-xs">Email</div>
                                <div class="info-value">{{ formatMaskedEmail(lead.email) }}</div>
                            </div>
                            <div v-else-if="field.key === 'whatsapp_number' && lead.whatsapp_number" class="info-item mb-8">
                                <div class="info-label text-secondary-light text-xs">WhatsApp</div>
                                <div class="info-value">{{ lead.whatsapp_number }}</div>
                            </div>
                            <div v-else-if="field.key === 'api_first_question' && lead.api_first_question" class="info-item mb-8">
                                <div class="info-label text-secondary-light text-xs">More Information</div>
                                <div class="info-value">{{ formatMaskedQuestion(lead.api_first_question) }}</div>
                            </div>
                            <div v-else-if="hasDynamicFieldValue(lead, field.key)" class="info-item mb-8">
                                <div class="info-label text-secondary-light text-xs">{{ field.label || field.key }}</div>
                                <div class="info-value">{{ getDynamicFieldDisplay(lead, field.key) }}</div>
                            </div>
                        </template>
                        <!-- <div
                            v-if="lead.lead_source && !(hasAssignedBy(lead) && enabledFieldsForLead(lead).some((field) => field.key === 'assigned_by'))"
                            class="d-flex justify-content-end"
                        >
                            <LeadSourceMark :source="lead.lead_source" :lead="lead" />
                        </div> -->
                    </div>
                </div>
            </LeadPoolCard>
        </div>

        <!-- Pagination -->
        <div v-if="lastPage > 1" class="lead-pool-pagination d-flex align-items-center justify-content-center gap-2 mt-3">
            <button
                type="button"
                class="page-btn"
                :disabled="currentPage <= 1 || loading"
                @click="goToPage(currentPage - 1)"
            >
                <iconify-icon icon="lucide:chevron-left" />
            </button>
            <button
                v-for="p in visiblePages"
                :key="p.key"
                type="button"
                class="page-btn page-btn-num"
                :class="{ active: p.value === currentPage, ellipsis: p.value === null }"
                :disabled="p.value === null || loading"
                @click="p.value !== null && goToPage(p.value)"
            >
                {{ p.value === null ? '…' : p.value }}
            </button>
            <button
                type="button"
                class="page-btn"
                :disabled="currentPage >= lastPage || loading"
                @click="goToPage(currentPage + 1)"
            >
                <iconify-icon icon="lucide:chevron-right" />
            </button>
            <span class="page-summary text-secondary-light">
                Page {{ currentPage }} / {{ lastPage }} · {{ total }} total
            </span>
        </div>
        </template>
    </div>

    <!-- Modals -->
    <!-- Lead details open in the single app-wide modal (App.vue), via openLeadView() below. -->

    <DuplicateLeadsModal
        v-model="showDuplicateModal" 
        :leadId="selectedLeadForDuplicates"
        :triggerElement="currentTriggerElement"
        @view-lead="handleViewDuplicateLead"
    />
    <MergedLeadsModal
        v-if="showMergedModal"
        v-model="showMergedModal"
        :lead-id="mergedModalLeadId"
        :trigger-element="mergedTrigger"
        openable
        @hover-enter="cancelMergedClose"
        @hover-leave="mergedHoverLeave"
        @open-lead="openMergedLeadView"
    />
    <!-- Click a lead in the merged popup → same read-only view as the lead modal's "Merged leads". -->
    <MergedLeadViewModal
        v-if="mergedViewChildId"
        v-model="showMergedLeadView"
        :parent-id="mergedViewParentId"
        :merged-id="mergedViewChildId"
        :elevated="canSeeDuplicates"
    />

    <BrokerKeywordsModal
        v-if="isSuperAdmin && showBrokerKeywords"
        @close="showBrokerKeywords = false"
        @changed="onBrokerKeywordsChanged"
    />

    <LeadPoolAssignModal
        v-if="canAssignToOthers"
        v-model="showAssignToModal"
        :count="selection.count.value"
        @select="handleBulkAssignTo"
    />

    <ProfilePopup
        v-if="showProfilePopup && profileUserId"
        v-model="showProfilePopup"
        :user-id="profileUserId"
        @update:model-value="closeProfilePopup"
    />
</template>

<script setup>
import { ref, reactive, onMounted, onUnmounted, computed, defineAsyncComponent } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/plugins/axios'
import { maskQuestionAnswer } from '@/utils/maskPhones'
import { phoneCountryFlagFromPhone, phoneCountryTitleFromPhone } from '@/utils/phoneCountryFlag'
import Swal from 'sweetalert2'
import DuplicateLeadsModal from './DuplicateLeadsModal.vue'
import { openLeadView, onLeadViewUpdated } from '@/composables/useLeadViewModal.js'
import ProfilePopup from '../shared/ProfilePopup.vue'
import LeadPoolCard from './LeadPoolCard.vue'
import LeadPoolAssignModal from './LeadPoolAssignModal.vue'
import LeadSourceMark from './LeadSourceMark.vue'
import { useLeadPoolSelection } from './composables/useLeadPoolSelection.js'
import { useMergedLeadsPopover } from './composables/useMergedLeadsPopover.js'
import { useLeadPoolBulkActions } from './composables/useLeadPoolBulkActions.js'
import {
    isDefaultLeadPoolParams,
    prefetchLeadPool,
    readLeadPoolCache,
    rememberLeadPoolResponse,
} from '@/composables/leadPoolPrefetch.js'

const route = useRoute()

// Emits
const emit = defineEmits(['lead-clicked'])

// State
const leads = ref([])
const loading = ref(true)
const searching = ref(false)

const currentPage = ref(1)
const perPage = ref(24)
const lastPage = ref(1)
const total = ref(0)
// ---- Lead type filter (Rent / Sale) ----
const leadTypeFilter = ref(null) // 'rent' | 'sale' | null
const typeCounts = ref({ rent: 0, sale: 0, none: 0 })
const LEAD_TYPE_CHIPS = [
    { value: 'rent', label: 'Rent', icon: 'lucide:key-round' },
    { value: 'sale', label: 'Sale', icon: 'lucide:tag' },
    { value: 'none', label: 'Not specified', icon: 'lucide:help-circle' },
]
// Rent chip: Sales/Leasing people (own department or their team lead's) — the server decides
// (rent_allowed in the lead list and in the counts). Admins see it right away; others once
// either response confirms it, so a failed counts request no longer hides the chip.
const listRentAllowed = ref(null)
const rentAllowed = computed(() =>
    typeCounts.value.rent_allowed
        ?? listRentAllowed.value
        ?? (isAdminOrSuper || currentUserRoles.includes('branch_admin'))
)
const leadTypeChips = computed(() => LEAD_TYPE_CHIPS.filter((t) => t.value !== 'rent' || rentAllowed.value))

// ---- Lead Pool tabs (the server hides broker leads from viewers without permission) ----
const POOL_TABS = [
    { value: 'all', label: 'All', icon: 'lucide:layers' },
    { value: 'pool', label: 'Lead Pool', icon: 'lucide:inbox' },
    { value: 'broker', label: 'Broker', icon: 'lucide:briefcase' },
    { value: 'blacklist', label: 'Blacklist', icon: 'lucide:ban' },
]
const poolTab = ref('pool')
const visiblePoolTabs = computed(() => POOL_TABS.filter((t) => t.value !== 'broker' || canSeeBrokers))
const tabCounts = computed(() => typeCounts.value.tabs || {})
const brokerSaving = reactive({})
const showBrokerKeywords = ref(false)
const BrokerKeywordsModal = defineAsyncComponent(() => import('./BrokerKeywordsModal.vue'))

// Brokers in Lost / Unqualified keep their stage; the Broker tab labels them.
const PARKED_STAGE_LABELS = { 2: 'Lost', 11: 'Unqualified' }
function parkedStageLabel(lead) {
    return PARKED_STAGE_LABELS[Number(lead?.stage_id)] || ''
}

function setPoolTab(value) {
    if (poolTab.value === value) return
    poolTab.value = value
    currentPage.value = 1
    if (selectMode.value) selection.clear()
    fetchLeadPool()
    fetchTypeCounts()
}

function brokerTitle(lead) {
    if (lead.broker_override === true) return 'Broker — marked by admin'
    return lead.broker_match ? `Broker — matched ${lead.broker_match}` : 'Broker'
}

async function setBrokerFlag(lead, value) {
    if (!lead?.id || brokerSaving[lead.id]) return
    brokerSaving[lead.id] = true
    try {
        const { data } = await api.patch(`/leads/${lead.id}/broker`, { is_broker: value })
        const row = data?.data || {}
        const idx = leads.value.findIndex((l) => l.id === lead.id)
        if (idx !== -1) {
            const updated = { ...leads.value[idx], is_broker: !!row.is_broker, broker_override: row.broker_override ?? null, broker_match: row.broker_match ?? null }
            // The lead leaves the open tab when the label moves it to another list:
            // unmarked in Broker (it returns to Pool / Lost / Unqualified), marked in Pool.
            const leavesTab = (poolTab.value === 'broker' && !updated.is_broker)
                || (poolTab.value === 'pool' && updated.is_broker)
            if (leavesTab) leads.value.splice(idx, 1)
            else leads.value.splice(idx, 1, updated)
        }
        if (!!row.is_broker !== !!lead.is_broker) {
            // Exact totals (blacklist overlap, parked stages) come from the server.
            fetchTypeCounts()
        }
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: row.is_broker ? 'Marked as broker' : 'Broker label removed',
            timer: 1800,
            showConfirmButton: false,
        })
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: e?.response?.data?.message || 'Could not update the broker label', timer: 3000, showConfirmButton: false })
    } finally {
        delete brokerSaving[lead.id]
    }
}

function onBrokerKeywordsChanged() {
    // The server re-checks every lead in the background; refresh shortly after.
    setTimeout(() => {
        fetchLeadPool({ force: true })
        fetchTypeCounts()
    }, 4000)
}

async function fetchTypeCounts() {
    try {
        const { lead_type, page, per_page, ...filters } = currentQuery.value || {}
        const response = await api.get('/leads', {
            params: { ...filters, stage_id: 10, paginate: 1, type_counts_only: 1, pool_tab: poolTab.value },
        })
        typeCounts.value = { rent: 0, sale: 0, none: 0, ...(response?.data?.data ?? {}) }
        if (typeCounts.value.rent_allowed === false && leadTypeFilter.value === 'rent') {
            leadTypeFilter.value = null
            currentPage.value = 1
            fetchLeadPool()
        }
    } catch (e) {
        console.error('Failed to load lead type counts', e)
    }
}

function toggleLeadType(value) {
    leadTypeFilter.value = leadTypeFilter.value === value ? null : value
    currentPage.value = 1
    fetchLeadPool()
}
function applyPoolBody(body) {
    const data = body?.data || []
    if (typeof body?.rent_allowed === 'boolean') listRentAllowed.value = body.rent_allowed
    if (Array.isArray(data) && body?.pagination) {
        leads.value = data
        lastPage.value = Number(body.pagination.last_page) || 1
        total.value = Number(body.pagination.total) || data.length
        perPage.value = Number(body.pagination.per_page) || perPage.value
        currentPage.value = Number(body.pagination.current_page) || currentPage.value
        return
    }
    if (data && data.length > 0 && data[0]?.leads) {
        leads.value = data[0].leads
        lastPage.value = 1
        total.value = leads.value.length
        return
    }
    if (Array.isArray(data)) {
        leads.value = data
        lastPage.value = 1
        total.value = data.length
        return
    }
    leads.value = []
    lastPage.value = 1
    total.value = 0
}

const cachedPool = readLeadPoolCache()
if (cachedPool?.data?.length) {
    applyPoolBody(cachedPool)
    loading.value = false
}

const hasActivePoolSearch = computed(() => {
    const q = currentQuery.value
    return !!(q && typeof q === 'object' && Object.keys(q).length > 0)
})
// Lead Pool export (super_admin / admin / branch_admin), only with a real search applied.
// canExportPool is declared after the role constants (next to canSeeDuplicates).
const EXPORT_IGNORED_KEYS = ['lead_type', 'page', 'per_page', 'paginate', 'stage_id', 'pool_tab']
const hasExportableSearch = computed(() => {
    const q = currentQuery.value || {}
    return Object.entries(q).some(([key, value]) => {
        if (EXPORT_IGNORED_KEYS.includes(key)) return false
        if (Array.isArray(value)) return value.some((v) => v !== null && v !== '')
        return value !== null && value !== undefined && value !== '' && value !== false
    })
})
const exportCount = computed(() => {
    const n = leadTypeFilter.value ? typeCounts.value[leadTypeFilter.value] : tabCounts.value[poolTab.value]
    return Number.isFinite(Number(n)) ? Number(n) : null
})
const exporting = ref(false)
async function exportPool() {
    if (exporting.value) return
    exporting.value = true
    try {
        const { page, per_page, ...params } = buildFetchParams()
        const response = await api.get('/leads', {
            params: { ...params, export_excel: 1 },
            responseType: 'blob',
        })
        const disposition = response.headers?.['content-disposition'] || ''
        const match = disposition.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i)
        const fileName = match ? decodeURIComponent(match[1]) : `lead-pool-${poolTab.value}.xlsx`
        const url = URL.createObjectURL(response.data)
        const link = document.createElement('a')
        link.href = url
        link.download = fileName
        document.body.appendChild(link)
        link.click()
        link.remove()
        setTimeout(() => URL.revokeObjectURL(url), 1000)
        if (exportCount.value != null && exportCount.value > 20000) {
            Swal.fire({ icon: 'info', title: 'Export limited', text: 'The file holds the newest 20,000 leads. Narrow the search to export the rest.' })
        }
    } catch (error) {
        let message = 'Failed to export leads'
        const blob = error?.response?.data
        if (blob instanceof Blob) {
            try { message = JSON.parse(await blob.text())?.message || message } catch (_) { /* not JSON */ }
        }
        Swal.fire({ icon: 'error', title: 'Export failed', text: message })
    } finally {
        exporting.value = false
    }
}
const MergedLeadsModal = defineAsyncComponent(() => import('./MergedLeadsModal.vue'))
const {
    show: showMergedModal,
    leadId: mergedModalLeadId,
    trigger: mergedTrigger,
    open: openMergedLeadsModal,
    scheduleClose: scheduleMergedClose,
    cancelClose: cancelMergedClose,
    hoverOpen: mergedHoverOpen,
    hoverLeave: mergedHoverLeave,
} = useMergedLeadsPopover()

// Merged popup row click → MergedLeadViewModal (as in MergedLeadsSection). The parent id is
// kept here because the popup (and its lead id) closes when a row is opened.
const MergedLeadViewModal = defineAsyncComponent(() => import('../viewLead/MergedLeadViewModal.vue'))
const showMergedLeadView = ref(false)
const mergedViewParentId = ref(null)
const mergedViewChildId = ref(null)
function openMergedLeadView(item) {
    if (!item?.id || !mergedModalLeadId.value) return
    mergedViewParentId.value = Number(mergedModalLeadId.value)
    mergedViewChildId.value = Number(item.id)
    showMergedLeadView.value = true
}

const showDuplicateModal = ref(false)
const selectedLeadForDuplicates = ref(null)
const currentTriggerElement = ref(null)
const showProfilePopup = ref(false)
const profileUserId = ref(null)
const activePersonHover = ref(null)
const personHoverHideTimer = ref(null)

const selectMode = ref(false)
const orderedLeadIds = computed(() => leads.value.map((l) => l.id))
const selection = useLeadPoolSelection(() => orderedLeadIds.value)
const { isAssigning, assignToMe, assignTo } = useLeadPoolBulkActions()
const assignmentStatus = ref({
    enabled: true,
    today_count: 0,
    daily_limit: 40,
    remaining_today: 40,
    batch_limit: 10,
    cooldown_active: false,
    next_available_at: null,
    can_assign: true,
})
// Role gating — comments/activities/"More Information" on lead-pool cards are super_admin-only.
const currentUserRoles = (() => {
    try {
        const raw = localStorage.getItem('user')
        const parsed = raw ? JSON.parse(raw) : null
        return Array.isArray(parsed?.roles) ? parsed.roles : []
    } catch {
        return []
    }
})()
const isSuperAdmin = currentUserRoles.includes('super_admin')
const isAdminOrSuper = isSuperAdmin || currentUserRoles.includes('admin')

// Duplicate badge: super_admin, admin, branch_admin.
const canSeeDuplicates = isAdminOrSuper || currentUserRoles.includes('branch_admin')
const canExportPool = canSeeDuplicates

// "Assign To…" (pick an agent): super_admin or the assign-lead-pool-to-others permission —
// which agents they may pick is decided by the server (LeadPoolAssignmentService::agentsQuery).
const currentUserPermissions = (() => {
    try {
        const raw = localStorage.getItem('user')
        const parsed = raw ? JSON.parse(raw) : null
        return Array.isArray(parsed?.permissions) ? parsed.permissions : []
    } catch {
        return []
    }
})()
const canAssignToOthers = isSuperAdmin || currentUserPermissions.includes('assign-lead-pool-to-others')
// Broker badge / filter / mark button: super_admin, admin, or the view-broker-leads permission
// (same rule as User::canSeeBrokerLeads; the server also hides broker leads from everyone else).
const canSeeBrokers = isAdminOrSuper || currentUserPermissions.includes('view-broker-leads')
const showAssignToModal = ref(false)

function enterSelectMode() {
  selectMode.value = true
}

function exitSelectMode() {
  selectMode.value = false
  selection.clear()
}

const allOnPageSelected = computed(
  () => leads.value.length > 0 && leads.value.every((l) => selection.isSelected(l.id)),
)
const someOnPageSelected = computed(() => leads.value.some((l) => selection.isSelected(l.id)))

function onSelectAllChange(event) {
  if (event.target.checked) selection.selectAllOnPage()
  else selection.clear()
}

async function handleBulkAssignToMe() {
  if (isAssigning.value) return
  const ids = selection.selectedIds.value.map(Number).filter(Boolean)
  if (!ids.length) return
    if (ids.length > 10) {
        window.$showNotification?.(
            'You can assign a maximum of 10 leads at a time.',
            'warning'
        )
        return
    }

  // 5 leads per rolling hour: the requests below run in parallel, so check the
  // remaining slots up front (otherwise each request sees the same count).
  await fetchAssignmentStatus()
  const remainingInHour = assignmentStatus.value?.remaining_in_hour
  if (typeof remainingInHour === 'number' && ids.length > remainingInHour) {
    const status = assignmentStatus.value
    const roundSize = status?.batch_limit ?? 10
    let msg
    if (remainingInHour > 0) {
      msg = `You can assign only ${remainingInHour} more lead(s) before the one-hour break.`
    } else {
      const at = status?.next_available_at ? new Date(status.next_available_at) : null
      const minutes = at ? Math.max(1, Math.ceil((at.getTime() - Date.now()) / 60000)) : null
      msg = at
        ? `You have assigned ${roundSize} leads. You can assign more leads at ${at.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })} (in ${minutes} minutes).`
        : `You have assigned ${roundSize} leads. Please wait one hour.`
    }
    window.$showNotification?.(msg, 'warning')
    return
  }

  // Hide any open toast while assignment is in progress
  window.$hideNotification?.()

  try {
    const { ok, failed } = await assignToMe(ids)
    if (ok.length) {
      window.$showNotification?.(
        ok.length === 1
          ? '1 lead assigned to you and moved to Assigned'
          : `${ok.length} leads assigned to you and moved to Assigned`,
        'success',
      )
      exitSelectMode()
      await fetchLeadPool({ force: true })
      await fetchTypeCounts()
      await fetchAssignmentStatus()

    }
  if (failed.length) {
        // If backend returned a clear reason, always show it.
        const backendMessage = failed.find(
            (item) => item?.message && item.message.trim()
        )?.message

        const msg =
            backendMessage ||
            (failed.length === 1
            ? 'The lead could not be assigned.'
            : `${failed.length} leads could not be assigned.`)

        // Cooldown / rate-limit copy reads better as a warning glass toast
        const isCooldown =
            /assign more leads at/i.test(msg) ||
            /maximum of \d+ leads/i.test(msg) ||
            /before the one-hour break/i.test(msg) ||
            /daily limit/i.test(msg)

        window.$showNotification?.(
            msg,
            isCooldown
                ? 'warning'
                : failed.length === ids.length
                  ? 'error'
                  : 'warning'
        )

        if (ok.length) {
            await fetchLeadPool({ force: true })
        }

        await fetchAssignmentStatus()
        }
  } catch (err) {
    window.$showNotification?.(err?.message || 'Assignment failed', 'error')
  }
}

function openAssignToModal() {
  if (!selection.hasSelection.value || isAssigning.value) return
  showAssignToModal.value = true
}

/** super_admin / admin: assign the selected pool leads to the agent picked in LeadPoolAssignModal. */
async function handleBulkAssignTo(agent) {
  if (isAssigning.value || !agent?.id) return
  const ids = selection.selectedIds.value.map(Number).filter(Boolean)
  if (!ids.length) return

  const leadLabel = ids.length === 1 ? 'lead' : 'leads'
  const moveLabel = ids.length === 1 ? 'it' : 'them'
  const agentName = String(agent.name || 'this agent')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
  const confirmed = await Swal.fire({
    title: 'Assign leads?',
    iconHtml:
      '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>',
    html: `
      <p class="lpa-swal-text">
        Assign <span class="lpa-swal-count">${ids.length}</span> ${leadLabel} to
        <strong class="lpa-swal-agent">${agentName}</strong>
        and move ${moveLabel} to <span class="lpa-swal-stage">Assigned</span>?
      </p>
    `,
    showCancelButton: true,
    showCloseButton: true,
    reverseButtons: true,
    focusConfirm: false,
    heightAuto: false,
    confirmButtonText: 'Assign',
    cancelButtonText: 'Cancel',
    buttonsStyling: false,
    customClass: {
      popup: 'lpa-swal-popup',
      icon: 'lpa-swal-icon',
      title: 'lpa-swal-title',
      htmlContainer: 'lpa-swal-html',
      actions: 'lpa-swal-actions',
      confirmButton: 'lpa-swal-confirm',
      cancelButton: 'lpa-swal-cancel',
      closeButton: 'lpa-swal-close',
    },
  })
  if (!confirmed.isConfirmed) return

  showAssignToModal.value = false
  window.$hideNotification?.()

  try {
    const { ok, failed } = await assignTo(ids, agent.id)
    if (ok.length) {
      window.$showNotification?.(
        `${ok.length} lead${ok.length === 1 ? '' : 's'} assigned to ${agent.name}`,
        'success',
      )
      exitSelectMode()
      await fetchLeadPool({ force: true })
      await fetchTypeCounts()
    }
    if (failed.length) {
      const backendMessage = failed.find((item) => item?.message && item.message.trim())?.message
      const msg =
        backendMessage ||
        (failed.length === 1 ? 'The lead could not be assigned.' : `${failed.length} leads could not be assigned.`)
      const prefix = ok.length ? `${failed.length} not assigned: ` : ''
      window.$showNotification?.(prefix + msg, ok.length ? 'warning' : 'error')
      if (!ok.length) await fetchLeadPool({ force: true })
    }
  } catch (err) {
    window.$showNotification?.(err?.message || 'Assignment failed', 'error')
  }
}

function onLeadPoolKeydown(event) {
  if (showAssignToModal.value) {
    if (event.key === 'Escape') showAssignToModal.value = false
    return
  }
  const tag = event.target?.tagName?.toLowerCase()
  if (tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable) {
    return
  }
  if (event.key === 'Escape') {
    if (selectMode.value) exitSelectMode()
    else selection.clear()
    return
  }
  if (selectMode.value && (event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'a') {
    event.preventDefault()
    selection.selectAllOnPage()
  }
}

// Filters applied from the navbar search modal — merged into every fetch.
const currentQuery = ref({})

let fetchInFlight = null
let fetchDebounceTimer = null
let lastFetchSignature = ''
let fetchAbortController = null
let fetchGeneration = 0

const buildFetchParams = () => {
    const params = {
        stage_id: 10,
        paginate: 1,
        page: currentPage.value,
        per_page: perPage.value,
        ...(currentQuery.value || {}),
    }
    params.stage_id = 10
    if (leadTypeFilter.value) params.lead_type = leadTypeFilter.value
    params.pool_tab = poolTab.value
    return params
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms))

// Numeric pager with ellipsis: always show first/last + a window around current.
const visiblePages = computed(() => {
    const last = lastPage.value
    const curr = currentPage.value
    if (last <= 7) {
        return Array.from({ length: last }, (_, i) => ({ key: `p${i + 1}`, value: i + 1 }))
    }
    const pages = [{ key: 'p1', value: 1 }]
    const start = Math.max(2, curr - 1)
    const end = Math.min(last - 1, curr + 1)
    if (start > 2) pages.push({ key: 'gap-l', value: null })
    for (let i = start; i <= end; i++) pages.push({ key: `p${i}`, value: i })
    if (end < last - 1) pages.push({ key: 'gap-r', value: null })
    pages.push({ key: `p${last}`, value: last })
    return pages
})

// Card fields configuration (you can fetch from API or use default)
const cardFields = ref([
    { key: 'first_name', enabled: true, order: 1, label: 'Name' },
    { key: 'lead_source', enabled: true, order: 2, label: 'Source' },
    { key: 'lead_branch_source', enabled: true, order: 3, label: 'Lead Branch Source' },
    { key: 'work_phone', enabled: true, order: 4, label: 'Phone' },
    { key: 'email', enabled: true, order: 5, label: 'Email' },
    { key: 'whatsapp_number', enabled: true, order: 6, label: 'WhatsApp' },
    { key: 'api_first_question', enabled: true, order: 7, label: 'More Information' }
])

// Fetch leads with stage_id = 10 (Lead Pool), paginated and filtered.
const fetchLeadPool = async ({ force = false } = {}) => {
    const params = buildFetchParams()
    const signature = JSON.stringify(params)

    // Same page + filters already in flight: keep that request.
    // A second call (tab switch + search reset) used to abort it, so the cards
    // never arrived until a full refresh started a single request.
    if (!force && fetchInFlight && lastFetchSignature === signature) {
        return fetchInFlight
    }

    if (fetchAbortController) {
        fetchAbortController.abort()
    }

    lastFetchSignature = signature
    const generation = ++fetchGeneration
    const controller = new AbortController()
    fetchAbortController = controller
    const useSharedFirstPage = isDefaultLeadPoolParams(params)
    if (useSharedFirstPage && leads.value.length === 0) {
        const cached = readLeadPoolCache()
        if (cached?.data?.length) {
            applyPoolBody(cached)
            loading.value = false
        }
    }
    const isFirstLoad = leads.value.length === 0
    if (isFirstLoad) {
        loading.value = true
        window.dispatchEvent(new CustomEvent('kanban-lead-search-loading', { detail: { loading: true } }))
    } else if (!useSharedFirstPage) {
        searching.value = true
        window.dispatchEvent(new CustomEvent('kanban-lead-search-loading', { detail: { loading: true } }))
    }

    const run = (async () => {
        try {
            const response = isDefaultLeadPoolParams(params)
                ? await prefetchLeadPool({ force })
                : await api.get('/leads', {
                    params,
                    signal: controller.signal,
                })
            if (generation !== fetchGeneration) return

            const body = response.data || {}
            applyPoolBody(body)
            if (isDefaultLeadPoolParams(params)) {
                rememberLeadPoolResponse(body)
            }
        } catch (error) {
            if (generation !== fetchGeneration) return
            const canceled = error?.name === 'CanceledError' || error?.name === 'AbortError' || error?.code === 'ERR_CANCELED'
            if (canceled) return
            const status = error?.response?.status
            if (status === 429 && !force) {
                const retryAfter = Number(error?.response?.headers?.['retry-after'])
                const delayMs = Number.isFinite(retryAfter) && retryAfter > 0 ? retryAfter * 1000 : 1200
                await sleep(delayMs)
                if (generation !== fetchGeneration) return
                lastFetchSignature = ''
                fetchInFlight = null
                return fetchLeadPool({ force: true })
            }
            console.error('Error fetching lead pool:', error)
            const isRateLimited = status === 429
            Swal.fire({
                icon: isRateLimited ? 'warning' : 'error',
                title: isRateLimited ? 'Too many requests' : 'Error',
                text: isRateLimited
                    ? 'Lead Pool is loading too quickly. Please wait a moment and try again.'
                    : 'Failed to load Lead Pool',
                timer: 4000,
                showConfirmButton: false,
            })
            if (leads.value.length === 0) {
                leads.value = []
                lastPage.value = 1
                total.value = 0
            }
        } finally {
            if (generation !== fetchGeneration) return
            loading.value = false
            searching.value = false
            if (fetchAbortController === controller) {
                fetchAbortController = null
            }
            window.dispatchEvent(new CustomEvent('kanban-lead-search-loading', { detail: { loading: false } }))
            if (fetchInFlight === run) {
                fetchInFlight = null
            }
        }
    })()

    fetchInFlight = run
    return fetchInFlight
}

const goToPage = (page) => {
    const target = Number(page)
    if (!Number.isFinite(target)) return
    if (target < 1 || target > lastPage.value) return
    if (target === currentPage.value) return
    currentPage.value = target
    fetchLeadPool()
}


// Get enabled fields for lead
const enabledFieldsForLead = (lead) => {
    return cardFields.value
        .filter(field => field.enabled)
        // "More Information" (api_first_question) is super_admin-only in the lead pool.
        .filter(field => field.key !== 'api_first_question' || isSuperAdmin)
        .filter(field => hasDynamicFieldValue(lead, field.key))
        .sort((a, b) => a.order - b.order)
}

// Helper functions for dynamic fields
const hasDynamicFieldValue = (lead, key) => {
    if (key === 'created_by') {
        return !!(lead?.added_by_user?.name || lead?.added_by)
    }
    const value = lead?.[key]
    if (value == null) return false
    if (typeof value === 'string') return value.trim().length > 0
    if (Array.isArray(value)) return value.length > 0
    if (typeof value === 'object') return Object.keys(value).length > 0
    return true
}

const getDynamicFieldDisplay = (lead, key) => {
    if (key === 'created_by') {
        return lead?.added_by_user?.name || lead?.added_by || '—'
    }
    const value = lead?.[key]
    if (value == null) return '—'
    if (key === 'email') return formatMaskedEmail(value)
    if (typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') return String(value)
    if (Array.isArray(value)) return value.map(v => (typeof v === 'object' ? (v?.name || v?.label || JSON.stringify(v)) : String(v))).join(', ')
    if (typeof value === 'object') return value?.name || value?.label || JSON.stringify(value)
    return String(value)
}

const hasResponsiblePerson = (lead) => {
    return !!(lead?.responsible_person?.name || lead?.responsible_person?.avatar)
}

const hasAssignedBy = (lead) => {
    return !!(lead?.assigned_at || lead?.parent?.name || lead?.parent?.avatar)
}

// Person hover card functions
const normalizePersonHoverData = (person, task = {}, type = 'responsible', fallbackName = 'Unknown') => {
    const name = person?.name || person?.full_name || fallbackName
    const position = person?.position || person?.designation || person?.job_title || person?.role_name || person?.role || 'Team Member'
    const manager = person?.manager_name ||
        person?.team_lead_name ||
        person?.reports_to_name ||
        person?.parent_name ||
        person?.manager?.name ||
        person?.team_lead?.name ||
        person?.parent?.name ||
        (type === 'responsible' ? (task?.parent?.name || task?.manager?.name || task?.team_lead?.name) : null) ||
        (type === 'assigned' ? (task?.parent?.manager_name || task?.parent?.manager?.name || task?.manager?.name) : null) ||
        'Not specified'
    const branch = person?.branch_name ||
        person?.branch?.name ||
        person?.office ||
        person?.team ||
        person?.department ||
        person?.location ||
        person?.team_name ||
        task?.lead_branch_source ||
        task?.branch_name ||
        task?.branch?.name ||
        task?.office_branch_name ||
        task?.office_branch ||
        'Not specified'
    const avatar = person?.avatar || person?.image || person?.photo || ''
    return { name, position, manager, branch, avatar }
}

const showPersonHoverCard = (lead, type) => {
    cancelPersonHoverHide()
    const person = type === 'assigned' ? lead?.parent : lead?.responsible_person
    const fallbackName = type === 'assigned' ? (lead?.parent?.name || 'Assigned By') : (lead?.responsible_person?.name || 'Responsible Person')
    activePersonHover.value = {
        leadId: lead?.id,
        type,
        data: normalizePersonHoverData(person, lead, type, fallbackName),
    }
}

const hidePersonHoverCard = () => {
    cancelPersonHoverHide()
    personHoverHideTimer.value = setTimeout(() => {
        activePersonHover.value = null
    }, 90)
}

const cancelPersonHoverHide = () => {
    if (personHoverHideTimer.value) {
        clearTimeout(personHoverHideTimer.value)
        personHoverHideTimer.value = null
    }
}

const isPersonHoverVisible = (lead, type) => {
    return activePersonHover.value?.leadId === lead?.id && activePersonHover.value?.type === type
}

const openPersonProfile = (lead, type, event) => {
    if (event) event.stopPropagation()
    
    const person = type === 'assigned' ? lead?.parent : lead?.responsible_person
    if (!person?.id) return
    
    profileUserId.value = person.id
    showProfilePopup.value = true
}

const closeProfilePopup = () => {
    showProfilePopup.value = false
    profileUserId.value = null
}

// View lead details — opens the single app-wide lead modal (App.vue) via the shared
// composable instead of a separate local <ViewLeadModal> instance. openLeadView() already
// logs the "view" history entry and syncs ?lead= on the URL for refresh-restore, so this
// stays in sync with the exact same open/close/URL behavior as the regular Kanban lead
// modal — no separate local state or URL param needed here. Stage changing is disabled
// from this modal for Lead Pool leads — use the pool's own assign/claim actions instead.
const viewLead = (lead) => {
    if (lead?.id) {
        openLeadView(lead.id, lead, { disableStageChange: true })
    }
}

// Open duplicate leads modal
const openDuplicateLeadsModal = (leadId, event) => {
    selectedLeadForDuplicates.value = leadId
    if (event && event.currentTarget) {
        currentTriggerElement.value = event.currentTarget
    }
    showDuplicateModal.value = true
}

// Handle view duplicate lead
const handleViewDuplicateLead = (leadId) => {
    if (leadId) {
        openLeadView(leadId, null, { disableStageChange: true })
    }
}

// Helper functions
const formatDate = (dateString) => {
    if (!dateString) return ''
    const date = new Date(dateString)
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    })
}

function phoneCountryFlag(lead) {
  return phoneCountryFlagFromPhone(lead?.work_phone)
}

function phoneCountryTitle(lead) {
  return phoneCountryTitleFromPhone(lead?.work_phone)
}

const formatMaskedEmail = (email) => {
    const raw = String(email || '').trim()
    if (!raw) return ''
    if (raw.length <= 8) return `${raw}....`
    return `${raw.slice(0, 8)}....`
}

const formatMaskedQuestion = (questionData) => {
    if (!questionData) return '—'
    if (typeof questionData === 'string') {
        // "Question : answer" — a phone in the answer stays hidden, like the card's Phone.
        const sep = questionData.indexOf(' : ')
        const masked = sep === -1
            ? maskQuestionAnswer('', questionData)
            : questionData.slice(0, sep + 3) + maskQuestionAnswer(questionData.slice(0, sep), questionData.slice(sep + 3))
        let questionText = masked.replace(/_/g, ' ')
        questionText = questionText.replace(/\b\w/g, l => l.toUpperCase())
        if (questionText.length > 30) {
            questionText = questionText.substring(0, 30) + '...'
        }
        return questionText
    }
    return '—'
}
async function fetchAssignmentStatus() {
    try {
        const { fetchLeadPoolAssignmentStatus } = await import('@/composables/leadPoolAssignmentStatus.js')
        const data = await fetchLeadPoolAssignmentStatus()
        assignmentStatus.value = data ?? assignmentStatus.value
    } catch (error) {
        console.error(
            'Failed to load assignment status',
            error
        )
    }
}
// Refresh the pool list when the shared lead modal (opened via openLeadView above) saves
// a change — replaces the old @lead-updated listener from this component's own removed
// local <ViewLeadModal> instance.
const unsubscribeLeadViewUpdated = onLeadViewUpdated(() => {
    fetchLeadPool({ force: true })
})

onMounted(async () => {
    window.addEventListener('keydown', onLeadPoolKeydown)
    fetchLeadPool()
    fetchTypeCounts()
    await fetchAssignmentStatus()

    // Restore the lead modal on a hard refresh while ?lead= is in the URL — same
    // explicit check leads.vue already does for the regular Kanban board, done here
    // too instead of relying only on the global App.vue mount timing.
    const leadIdFromUrl = route.query.lead
    if (leadIdFromUrl) {
        const numericId = Number(leadIdFromUrl)
        if (!isNaN(numericId) && numericId > 0) {
            openLeadView(numericId, null, { disableStageChange: true })
        }
    }
})

onUnmounted(() => {
    window.removeEventListener('keydown', onLeadPoolKeydown)
    unsubscribeLeadViewUpdated()
    if (fetchDebounceTimer) {
        clearTimeout(fetchDebounceTimer)
        fetchDebounceTimer = null
    }
    if (fetchAbortController) {
        fetchAbortController.abort()
        fetchAbortController = null
    }
})

// Expose refresh + a programmatic search-apply for the parent kanban if needed.
defineExpose({
    fetchLeadPool: (options) => fetchLeadPool({ force: true, ...options }),
    setQuery(query) {
        currentQuery.value = query && typeof query === 'object' ? { ...query } : {}
        currentPage.value = 1
        if (fetchDebounceTimer) {
            clearTimeout(fetchDebounceTimer)
            fetchDebounceTimer = null
        }
        // Same filters already loading: do not abort that request.
        fetchLeadPool()
        fetchTypeCounts()

    },
})
</script>

<style scoped>
.lead-pool-disabled-notice {
    margin: 0 0 12px;
    padding: 10px 14px;
    border: 1px solid #f5c2c0;
    border-radius: 10px;
    background: #fdecec;
    color: #b3261e;
    font-size: 13px;
    font-weight: 600;
}
.merged-flag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 22px;
    padding: 0 8px 0 6px;
    border: 0;
    border-radius: 8px 8px 8px 3px;
    background: var(--gradient-primary, var(--color-primary));
    color: #fff !important;
    -webkit-text-fill-color: #fff;
    font-size: 11px;
    font-weight: 700;
    line-height: 1;
    flex-shrink: 0;
    cursor: pointer;
    transform: translateY(-2px);
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.38),
        inset 0 -2px 0 rgba(0, 0, 0, 0.16),
        0 3px 0 color-mix(in srgb, var(--color-primary) 62%, #000),
        0 7px 10px -4px rgba(var(--color-primary-rgb), 0.5);
    transition: transform 0.1s ease, box-shadow 0.1s ease, filter 0.1s ease;
}
.merged-flag iconify-icon { font-size: 13px; color: #fff; }
.merged-flag:hover { filter: brightness(1.06); }
.merged-flag:active {
    transform: translateY(1px);
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.3),
        inset 0 -1px 0 rgba(0, 0, 0, 0.16),
        0 1px 0 color-mix(in srgb, var(--color-primary) 62%, #000);
}
.lead-pool-loading {
    min-height: 280px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.lead-pool-loading__text {
    margin: 0;
    font-size: 15px;
    font-weight: 600;
    color: #1e1b2e;
}

.lead-pool-wrapper {
    padding: 16px 20px 28px;
    position: relative;
    height: auto;
    min-height: 280px;
    max-height: calc(100dvh - 150px);
    overflow-x: hidden;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
}

.lead-pool-empty-state {
    min-height: calc(100vh - 160px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
}

.lead-pool-empty-state__text {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    color: #1e1b2e;
    text-align: center;
    background: rgba(255, 255, 255, 0.92);
    border-radius: 12px;
    padding: 12px 18px;
}

.lead-pool-wrapper--searching .leads-grid {
    opacity: 0.7;
    transition: opacity 0.12s ease;
    pointer-events: none;
}

.leads-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    grid-auto-rows: auto;
    gap: 10px;
    align-items: stretch;
}

.lead-pool-wrapper .lead-card {
    display: flex;
    height: 100%;
    width: 100%;
}

.lead-pool-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    margin-bottom: 8px;
    padding: 10px 12px;
    border-radius: 12px;
    background: #ffffff;
    border: 1px solid rgba(var(--color-primary-rgb), 0.18);
    box-shadow:
        0 1px 0 rgba(255, 255, 255, 0.9) inset,
        0 1px 2px rgba(15, 23, 42, 0.05),
        0 6px 16px rgba(var(--color-primary-rgb), 0.08);
}

.lead-pool-toolbar__btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 8px;
    border: 1px solid transparent;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.2;
    font-family: Montserrat, Inter, system-ui, sans-serif;
    cursor: pointer;
}

.lead-pool-toolbar__btn iconify-icon {
    font-size: 16px;
    line-height: 1;
}

.lead-pool-toolbar__btn--primary {
    color: #fff;
    -webkit-text-fill-color: #fff;
    background: var(--gradient-primary);
    border-color: transparent;
}

.lead-pool-toolbar__btn--ghost {
    color: #0B0736;
    background: #f6f2f9;
    border-color: rgba(var(--color-primary-rgb), 0.28);
}

.lead-pool-toolbar__btn--ghost:hover {
    background: #efe6f5;
    border-color: rgba(var(--color-primary-rgb), 0.42);
}

.lead-pool-toolbar__btn--assign {
    margin-left: auto;
    color: #fff;
    -webkit-text-fill-color: #fff;
    background: var(--gradient-primary);
    border-color: transparent;
}

.lead-pool-toolbar__btn--assign-to {
    color: #0B0736;
    background: #fff;
    border-color: rgba(var(--color-primary-rgb), 0.45);
}

.lead-pool-toolbar__btn--assign-to:hover:not(:disabled) {
    background: #f6f2f9;
}

.lead-pool-toolbar__btn--assign:disabled,
.lead-pool-toolbar__btn--assign-to:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.lead-pool-toolbar__spin {
    animation: lead-pool-spin 0.8s linear infinite;
}

@keyframes lead-pool-spin {
    to { transform: rotate(360deg); }
}

.lead-pool-toolbar__select-all {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    padding: 6px 10px;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    cursor: pointer;
}

.lead-pool-toolbar__select-all input {
    width: 16px;
    height: 16px;
    margin: 0;
    accent-color: var(--color-primary);
    cursor: pointer;
}

.lead-pool-toolbar__count {
    font-size: 12px;
    font-weight: 700;
    color: var(--color-primary);
    background: rgba(var(--color-primary-rgb), 0.1);
    border-radius: 999px;
    padding: 4px 10px;
}

.lead-pool-toolbar__tip {
    display: inline-flex;
    align-items: center;
    margin: 0 0 10px;
    padding: 6px 12px;
    border-radius: 8px;
    background: #ffffff;
    border: 1px solid rgba(var(--color-primary-rgb), 0.14);
    font-size: 12px;
    font-weight: 500;
    line-height: 1.4;
    color: #475569;
}

.leads-grid--select-mode {
    padding: 4px;
    border-radius: 12px;
    outline: 1px dashed rgba(0, 167, 250, 0.25);
}

.lead-pool-wrapper .kanban-card {
    padding: 10px !important;
    border-radius: 11px !important;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    color: #1e293b;
    border: 1.5px solid rgba(var(--color-primary-rgb), 0.16) !important;
    box-shadow:
        0 1px 0 rgba(255, 255, 255, 0.9) inset,
        0 1px 2px rgba(30, 27, 46, 0.04),
        0 4px 14px rgba(var(--color-primary-rgb), 0.07) !important;
    background: linear-gradient(160deg, #ffffff 0%, #fbf7fc 52%, #f5eef8 100%) !important;
    width: 100%;
    display: flex;
    flex-direction: column;
    min-height: 180px;
}

.lead-pool-wrapper .kanban-card .task-info {
    flex: 1 1 auto;
}

.lead-pool-wrapper .kanban-card:hover {
    transform: translateY(-2px);
    border-color: rgba(var(--color-primary-rgb), 0.32) !important;
    background: linear-gradient(160deg, #ffffff 0%, #f8f2fb 50%, #f0e6f7 100%) !important;
    box-shadow:
        0 1px 0 rgba(255, 255, 255, 0.95) inset,
        0 4px 10px rgba(30, 27, 46, 0.08),
        0 8px 22px rgba(var(--color-primary-rgb), 0.14) !important;
}

.lead-pool-wrapper .task-title {
    font-family: Montserrat;
    font-weight: 700;
    font-size: 12px;
    line-height: 1.4;
    letter-spacing: -0.25px;
    color: #0B0736;
}

.lead-pool-wrapper .mb-12 {
    margin-bottom: 8px !important;
}

.lead-pool-wrapper .mb-8 {
    margin-bottom: 6px !important;
}

.lead-pool-wrapper .task-info hr {
    margin: 6px 0 !important;
}

.task-header {
    align-items: flex-start;
}

/* Name keeps at least ~120px; badges (Broker, Unqualified, Blacklisted…) wrap to a
   second row instead of squeezing the name to one letter. */
.lead-pool-wrapper .task-header {
    flex-wrap: wrap;
    row-gap: 6px;
    justify-content: flex-start !important;
}
.lead-pool-wrapper .task-header > .task-title {
    flex: 1 1 120px;
}

.lead-pool-wrapper .info-label {
    color: #979797;
    font-weight: 500;
    font-size: 11px;
}

.lead-pool-wrapper .info-value {
    font-weight: 500;
    font-size: 11px;
    line-height: 1.3;
    color: #353535;
}

.lead-pool-wrapper .info-value--phone {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    min-width: 0;
}

.lead-pool-wrapper .phone-country-flag {
    flex: 0 0 auto;
    font-size: 11px;
    line-height: 1;
    cursor: default;
    user-select: none;
}

.lead-pool-wrapper .avatar-sm {
    width: 28px;
    height: 28px;
    object-fit: cover;
}

.lead-pool-wrapper .assignedBy .avatar-sm {
    width: 26px;
    height: 26px;
}

.lead-pool-wrapper .date-info {
    font-family: Montserrat;
    font-weight: 500;
    font-size: 10px;
    line-height: 1.2;
    color: #64748b;
}

.date-info span {
    color: #1e293b;
}

.border-neutral-200 {
    border-width: 1px;
    border-color: #e5e7eb;
}

/* Duplicate badge */
.duplicate-badge {
    flex-shrink: 0;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.2s ease;
}

.duplicate-badge:hover {
    opacity: 0.7;
}

.duplicate-badge.cursor-pointer {
    cursor: pointer;
}

.lead-pool-wrapper .duplicate-icon-wrapper {
    position: relative;
    width: 22px;
    height: 26px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.lead-pool-wrapper .duplicate-rectangle {
    position: absolute;
    width: 18px;
    height: 22px;
    background-color: #FFFFFF;
    border: 1px solid #D1D5DB;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.lead-pool-wrapper .duplicate-rectangle-back {
    top: 3px;
    left: 3px;
    z-index: 1;
}

.lead-pool-wrapper .duplicate-rectangle-front {
    top: 0;
    left: 0;
    z-index: 2;
}

.lead-pool-wrapper .duplicate-number {
    font-family: Montserrat;
    font-weight: 600;
    font-size: 10px;
    line-height: 1;
    color: #0B0736;
}

/* Same pill as the Leads board card (leads.vue .lead-blacklist-badge). */
.lead-pool-wrapper .lead-blacklist-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    padding: 3px 8px;
    border-radius: 999px;
    font-family: Montserrat, system-ui, sans-serif;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    line-height: 1;
    white-space: nowrap;
    color: #fff;
    background: linear-gradient(135deg, #be6666 0%, #b66262 100%);
    border: 1px solid rgba(127, 29, 29, 0.35);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.12);
}

/* Person hover card styles */
.person-hover-anchor {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.person-hover-card {
    position: absolute;
    top: calc(100% + 8px);
    left: -10px;
    width: 188px;
    z-index: 60;
    border-radius: 11px;
    border: 1px solid #eadff0;
    background: #ffffff;
    box-shadow: 0 12px 28px rgba(76, 29, 110, 0.16);
    backdrop-filter: none;
    padding: 8px 9px 7px;
}

.person-hover-card-right {
    right: -10px;
    left: auto;
}

.person-hover-head {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 6px;
    min-width: 0;
}

.lead-pool-wrapper .person-hover-avatar {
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
    background: #f7f1fa;
    color: var(--color-primary);
    font-size: 13px;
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

.person-hover-pop-enter-active,
.person-hover-pop-leave-active {
    transition: opacity 0.14s ease, transform 0.14s ease;
}

.person-hover-pop-enter-from,
.person-hover-pop-leave-to {
    opacity: 0;
    transform: translateY(4px) scale(0.98);
}

.bg-neutral-200 {
    background-color: #e5e7eb;
}

.radius-12 {
    border-radius: 12px;
}

.lead-pool-wrapper .gap-2 {
    gap: 8px;
}

.cursor-pointer {
    cursor: pointer;
}

/* Pagination */
.lead-pool-pagination {
    flex-wrap: wrap;
    padding: 8px 4px 16px;
}

.lead-pool-pagination .page-btn {
    min-width: 32px;
    height: 32px;
    padding: 0 8px;
    border: 1px solid var(--color-primary-border);
    background: #fff;
    color: var(--color-primary);
    border-radius: 8px;
    font-size: 12px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.lead-pool-pagination .page-btn:hover:not(:disabled):not(.ellipsis) {
    background: var(--color-primary-soft);
    border-color: var(--color-primary);
}

.lead-pool-pagination .page-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.lead-pool-pagination .page-btn.active {
    background: var(--gradient-primary) !important;
    border-color: var(--color-primary);
    color: #ffffff !important;
}

.lead-pool-pagination .page-btn.ellipsis {
    border-color: transparent;
    background: transparent;
    cursor: default;
}

.lead-pool-pagination .page-summary {
    margin-left: 8px;
    font-size: 12px;
    color: #64748b;
}
.lead-pool-filterbar {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    padding: 8px 12px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.6);
    /* Narrow screens: scroll the chips sideways instead of squeezing/wrapping them. */
    overflow-x: auto;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
}
.lead-pool-filterbar::-webkit-scrollbar { display: none; }
.lead-pool-filterbar__label {
    flex-shrink: 0;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: #94a3b8;
    margin-right: 4px;
}
.type-chip {
    flex-shrink: 0;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    border: 1px solid transparent;
    background: #fff;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
    transition: background 0.15s ease, border-color 0.15s ease;
}
.type-chip__count { color: #1e1b2e; font-weight: 700; }
.type-chip:disabled { opacity: 0.6; cursor: not-allowed; }

.type-chip--rent { color: #7c3aed; }
.type-chip--sale { color: #0891b2; }
.type-chip--rent.active { background: #f3e8ff; border-color: #7c3aed; }
.type-chip--sale.active { background: #e0f7fa; border-color: #0891b2; }
.type-chip--none { color: #64748b; }
.type-chip--none.active { background: #f1f5f9; border-color: #64748b; }

/* Lead Pool tabs: All · Pool · Broker · Blacklist */
.lead-pool-tabs {
    display: flex;
    align-items: center;
    gap: 4px;
    margin-bottom: 8px;
    padding: 4px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.6);
    overflow-x: auto;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
}
.lead-pool-tabs::-webkit-scrollbar { display: none; }
.pool-tab {
    flex-shrink: 0;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border: 0;
    border-radius: 9px;
    background: transparent;
    color: #64748b;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}
.pool-tab:hover:not(:disabled) { background: rgba(255, 255, 255, 0.9); color: #1e1b2e; }
.pool-tab:disabled { opacity: 0.6; cursor: not-allowed; }
.pool-tab__count {
    min-width: 22px;
    padding: 1px 7px;
    border-radius: 999px;
    background: #eef2f7;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    text-align: center;
}
.pool-tab.active {
    background: #fff;
    color: var(--color-primary, #733e87);
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12);
}
.pool-tab.active .pool-tab__count { background: var(--color-primary, #733e87); color: #fff; }
.pool-tab--broker.active { color: #b45309; }
.pool-tab--broker.active .pool-tab__count { background: #b45309; }
.pool-tab--blacklist.active { color: #b91c1c; }
.pool-tab--blacklist.active .pool-tab__count { background: #b91c1c; }
.pool-tab--icon { margin-left: auto; padding: 7px 10px; }
.pool-tab--icon:hover { color: #b45309; }
.pool-export {
    margin-left: auto;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 999px;
    border: 1px solid #16a34a;
    background: #16a34a;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    box-shadow: 0 2px 6px rgba(22, 163, 74, 0.25);
    cursor: pointer;
    transition: background 0.15s ease;
}
.pool-export:hover:not(:disabled) { background: #15803d; border-color: #15803d; }
.pool-export:disabled { opacity: 0.7; cursor: default; }
.pool-export small { font-weight: 600; opacity: 0.85; }
.pool-export + .pool-tab--icon { margin-left: 6px; }

/* Broker tab: the lead's real stage when it is parked in Lost / Unqualified. */
.lead-pool-wrapper .lead-stage-chip {
    display: inline-flex;
    align-items: center;
    flex-shrink: 0;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    line-height: 1;
    white-space: nowrap;
    color: #475569;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
}

/* Broker pill — same shape as the Blacklisted pill, amber. */
.lead-pool-wrapper .lead-broker-badge {
    display: inline-flex;
    align-items: center;
    flex-shrink: 0;
    padding: 3px 8px;
    border-radius: 999px;
    font-family: Montserrat, system-ui, sans-serif;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    line-height: 1;
    white-space: nowrap;
    color: #fff;
    background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
    border: 1px solid rgba(120, 53, 15, 0.35);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.12);
    cursor: help;
}
.lead-pool-wrapper .lead-broker-toggle {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    padding: 0;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #94a3b8;
    font-size: 13px;
    cursor: pointer;
    transition: color 0.15s ease, border-color 0.15s ease, background 0.15s ease;
}
.lead-pool-wrapper .lead-broker-toggle:hover { color: #b45309; border-color: #f59e0b; }
.lead-pool-wrapper .lead-broker-toggle--on { color: #b45309; background: #fef3c7; border-color: #f59e0b; }
.lead-pool-wrapper .lead-broker-toggle:disabled { opacity: 0.5; cursor: wait; }

@media (max-width: 768px) {
    .lead-pool-filterbar { gap: 6px; padding: 8px 10px; }
    .type-chip { gap: 4px; padding: 5px 10px; font-size: 12px; }
}
</style>

<!-- Unscoped: SweetAlert mounts on body, outside this component. -->
<style>
.swal2-popup.lpa-swal-popup {
  width: min(380px, 92vw) !important;
  padding: 22px 20px 18px !important;
  border-radius: 16px !important;
  border: 1px solid var(--color-border) !important;
  background: var(--color-surface) !important;
  font-family: Montserrat, Inter, system-ui, sans-serif !important;
  box-shadow:
    0 4px 6px rgba(var(--color-primary-rgb), 0.06),
    0 24px 48px rgba(var(--color-primary-rgb), 0.2) !important;
}

.lpa-swal-popup .swal2-icon.lpa-swal-icon {
  width: 48px !important;
  height: 48px !important;
  margin: 0 auto 12px !important;
  border: none !important;
  border-radius: 12px !important;
  background: var(--gradient-primary) !important;
  color: var(--color-on-primary) !important;
  box-shadow: 0 6px 14px rgba(var(--color-primary-rgb), 0.28);
}

.lpa-swal-popup .swal2-icon.lpa-swal-icon .swal2-icon-content {
  display: flex !important;
  align-items: center;
  justify-content: center;
  font-size: 22px !important;
  color: var(--color-on-primary) !important;
}

.lpa-swal-popup .swal2-title.lpa-swal-title {
  padding: 0 !important;
  margin: 0 0 8px !important;
  font-size: 15px !important;
  font-weight: 600 !important;
  letter-spacing: -0.01em;
  color: var(--color-text-primary) !important;
}

.lpa-swal-popup .swal2-html-container.lpa-swal-html {
  margin: 0 !important;
  padding: 0 !important;
  overflow: visible !important;
}

.lpa-swal-text {
  margin: 0;
  font-size: 12.5px;
  font-weight: 500;
  line-height: 1.55;
  color: var(--color-text-secondary);
}

.lpa-swal-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  margin: 0 1px;
  border-radius: 999px;
  background: var(--color-primary-soft);
  color: var(--color-primary);
  font-size: 11px;
  font-weight: 700;
  vertical-align: -1px;
}

.lpa-swal-agent {
  color: var(--color-primary-ink);
  font-weight: 700;
}

.lpa-swal-stage {
  display: inline-block;
  padding: 1px 7px;
  border-radius: 999px;
  background: var(--color-primary-soft);
  color: var(--color-primary);
  font-size: 11px;
  font-weight: 700;
}

.lpa-swal-popup .swal2-actions.lpa-swal-actions {
  margin: 18px 0 0 !important;
  gap: 8px !important;
  width: 100%;
}

.lpa-swal-popup .lpa-swal-confirm,
.lpa-swal-popup .lpa-swal-cancel {
  margin: 0 !important;
  min-width: 96px;
  padding: 8px 16px !important;
  border-radius: 9px !important;
  border: 0 !important;
  font-family: inherit !important;
  font-size: 12.5px !important;
  font-weight: 600 !important;
  line-height: 1.2 !important;
  cursor: pointer;
  transition: background 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
}

.lpa-swal-popup .lpa-swal-confirm {
  color: var(--color-on-primary) !important;
  background: var(--gradient-primary) !important;
  box-shadow: 0 6px 14px rgba(var(--color-primary-rgb), 0.28);
}

.lpa-swal-popup .lpa-swal-confirm:hover {
  background: var(--gradient-primary-hover) !important;
}

.lpa-swal-popup .lpa-swal-cancel {
  color: var(--color-text-nav) !important;
  background: var(--color-surface-muted) !important;
  border: 1px solid var(--color-border) !important;
}

.lpa-swal-popup .lpa-swal-cancel:hover {
  background: var(--color-primary-soft) !important;
  color: var(--color-primary-ink) !important;
}

.lpa-swal-popup .swal2-close.lpa-swal-close {
  width: 28px !important;
  height: 28px !important;
  top: 12px !important;
  right: 12px !important;
  border-radius: 8px !important;
  font-size: 22px !important;
  color: var(--color-text-muted) !important;
  background: transparent !important;
  box-shadow: none !important;
  transition: background 0.15s ease, color 0.15s ease;
}

.lpa-swal-popup .swal2-close.lpa-swal-close:hover {
  background: var(--color-primary-soft) !important;
  color: var(--color-text-primary) !important;
}
</style>
<template>
    <div class="lead-view-grid" :class="{ 'lead-view-grid--mobile': isMobile }">
        <!-- Left Column: Lead Information → More Information → Client Requirement -->
        <div ref="editSectionAnchorRef" class="lead-view-main">
            <div class="info-card bg-white  radius-12">
                <!-- View Mode (read-only; do not use ViewLead.vue here – it is a full modal and would cause infinite recursion) -->
                <LeadInfoView
                    ref="leadInfoViewRef"
                    v-if="!isEditMode"
                    :lead="lead"
                    :show-responsible-section="false"
                    :can-edit="lead?.can_edit"
                    :show-edit-icon="true"
                    :prefer-matching="focusSection === 'matching'"
                    :hide-contact-section="false"
                    :hide-client-section="false"
                    :hide-matching="isMobile"
                    @edit-section="handleEditSection"
                    @edit-request="toggleEditMode"
                    @lead-updated="handleLeadUpdated"
                >
                    <template #lead-information-extra>
                        <div
                            class="lm-lead-info-top"
                            :class="{ 'lm-lead-info-top--hero': !isMobile }"
                        >
                            <LeadMobileContactCard
                                :lead="lead"
                                :variant="isMobile ? 'compact' : 'hero'"
                            />
                        </div>
                    </template>
                    <template v-if="isMobile" #after-client-requirement>
                        <div class="lm-after-info">
                            <MatchingPropertiesSection
                                v-if="lead?.id && showMobileMatching"
                                compact
                                :lead="lead"
                            />

                            <div
                                v-if="canViewLeadQualificationSection && (qualityStatusBadge || callResultBadge || leadTypeBadge)"
                                class="lm-qualify-pills"
                            >
                                <span
                                    v-if="qualityStatusBadge"
                                    class="lm-qualify-pill"
                                    :class="`lm-qualify-pill--${qualityStatusBadge.tone}`"
                                >{{ qualityStatusBadge.label }}</span>
                                <span
                                    v-if="callResultBadge"
                                    class="lm-qualify-pill"
                                    :class="`lm-qualify-pill--${callResultBadge.tone}`"
                                >{{ callResultBadge.label }}</span>
                                <span
                                    v-if="leadTypeBadge"
                                    class="lm-qualify-pill"
                                    :class="`lm-qualify-pill--${leadTypeBadge.tone}`"
                                >{{ leadTypeBadge.label }}</span>
                            </div>
                        </div>
                    </template>
                </LeadInfoView>

                <!-- Edit Mode (footer Save/Cancel moved to global bottom bar below) -->
                <EditLead 
                    v-else 
                    ref="editLeadRef"
                    :lead="lead"
                    :stage-id="selectedStageId"
                    @updated="handleLeadUpdated"
                    @cancel="handleCancel"
                    @draft-status="editDraftStatus = $event"
                    :show-only-section="editingSection"
                />
            </div>
        </div>

        <!-- Right Column: Activity & Comments -->
        <div class="lead-view-side">
            <div class="activity-card" v-if="!lead?.hide_created_info">
              <div
                v-if="!isMobile && canViewLeadQualificationSection && (qualityStatusBadge || callResultBadge || leadTypeBadge)"
                class="info-section compact-status-section mb-3"
              >
                    <div class="compact-status-head">
                        <div class="info-section-title lead-section-title-match mb-0">Lead Qualification</div>
                    </div>
                    <div class="lq-badge-row">
                        <span
                            v-if="qualityStatusBadge"
                            class="status-badge status-badge--lg"
                            :class="`status-badge--${qualityStatusBadge.tone}`"
                        >{{ qualityStatusBadge.label }}</span>
                        <span
                            v-if="callResultBadge"
                            class="status-badge status-badge--lg"
                            :class="`status-badge--${callResultBadge.tone}`"
                        >{{ callResultBadge.label }}</span>
                        <span
                            v-if="leadTypeBadge"
                            class="status-badge status-badge--lg"
                            :class="`status-badge--${leadTypeBadge.tone}`"
                        >{{ leadTypeBadge.label }}</span>
                    </div>
                </div>

               <ResponsiblePersonSection
                    v-if="lead?.id && !isMobile"
                    :lead="lead"
                    @person-updated="handlePersonUpdated"
                />
              <MergedLeadsSection v-if="lead?.id && showMergedLeads" :lead-id="lead.id" />
              <div
                v-if="canViewCommentsAndActivities"
                :id="activeViewTab === 'activity' ? 'lead-section-activity' : 'lead-section-comments'"
              >
              <div
                v-if="!isMobile"
                class="lead-feed-toolbar d-flex justify-content-between align-items-center mb-2"
              >

                <!-- Activity/Comments Toggle -->
                <div class="d-flex gap-1 p-1 radius-100 w-fit-content toggle-buttons-container">
                      <button 
                        class="btn-toggle d-flex align-items-center gap-2 px-3 py-1 radius-100"
                        :class="{ active: activeViewTab === 'comments' }"
                        @click="activeViewTab = 'comments'"
                    >
                        <iconify-icon icon="lucide:message-square"></iconify-icon>
                        Comments
                    </button>
                    <button 
                        class="btn-toggle d-flex align-items-center gap-2 px-3 py-1 radius-100"
                        :class="{ active: activeViewTab === 'activity' }"
                        @click="activeViewTab = 'activity'"
                    >
                        <iconify-icon icon="lucide:clock-3"></iconify-icon>
                        Activity
                    </button>
                  
                </div>
                    <div v-if="lead?.can_delete" class="admin-controls d-flex gap-2">
                        <button 
                            v-if="activeViewTab === 'comments' && canDeleteAll"
                            class="btn-admin-action btn-delete-all"
                            @click="confirmDeleteAllCommentsActivities"
                            title="Delete all comments"
                        >
                            <iconify-icon icon="lucide:trash-2" width="18" height="18"></iconify-icon>
                            <span>Hide All</span>
                            
                        </button>
                        
                        <button 
                            v-if="activeViewTab === 'activity' && canDeleteAll"
                            class="btn-admin-action btn-delete-all"
                            @click="confirmDeleteAllCommentsActivities"
                            title="Delete all activities"
                        >
                            <iconify-icon icon="lucide:trash-2" width="18" height="18"></iconify-icon>
                            <span>Hide All</span>
                        </button>
                        
                        <!-- <button class="btn-admin-action btn-restore-all">Restore All</button> -->
                    </div>
                </div>

                <div
                    v-else-if="isMobile && lead?.can_delete && canDeleteAll"
                    class="lm-feed-admin"
                >
                    <button
                        class="btn-admin-action btn-delete-all"
                        @click="confirmDeleteAllCommentsActivities"
                        :title="activeViewTab === 'activity' ? 'Delete all activities' : 'Delete all comments'"
                    >
                        <iconify-icon icon="lucide:trash-2" width="16" height="16"></iconify-icon>
                        <span>Hide All</span>
                    </button>
                </div>

                <div class="lm-feed-stack" :class="{ 'lm-feed-stack--mobile': isMobile }">
                    <!-- Activity View -->
                    <ActivitySection
                        v-if="canViewCommentsAndActivities && showCommentsRail && activeViewTab === 'activity'"
                        :lead-id="lead?.id"
                        @activity-created="handleActivityCreated"
                    />

                    <!-- Comments View — input first, comments + timeline below -->
                    <CommentsSection
                        v-if="canViewCommentsAndActivities && showCommentsRail && activeViewTab === 'comments'"
                        :lead-id="lead?.id"
                        :compact="isMobile"
                        @comment-created="handleCommentCreated"
                    />

                    <!-- Keep the side rail visually quiet until ready — no "Loading…" flash. -->
                    <div
                        v-if="canViewCommentsAndActivities && lead?.id && !showCommentsRail"
                        class="lead-feed-deferred lead-feed-deferred--silent"
                        aria-hidden="true"
                    ></div>

                    <!-- Lead Activity List -->
                    <ActivityList
                        v-if="canViewCommentsAndActivities && showCommentsRail && activeViewTab === 'activity'"
                        ref="activityListRef"
                        class="lm-activity-list"
                        :lead-id="lead?.id"
                        :key-delete="activityListKey"
                    />

                    <!-- Comments sit directly under the input on mobile -->
                    <CommentList
                        v-if="canViewCommentsAndActivities && showCommentsRail && activeViewTab === 'comments'"
                        ref="commentListRef"
                        class="lead-comment-list"
                        :lead-id="lead?.id"
                        :key="commentListKey"
                        @comments-loaded="handleCommentsLoaded"
                    />

                    <!-- Modern activity / lead-updated timeline -->
                    <LeadActivityTimeline
                        v-if="canViewCommentsAndActivities && showCommentsRail && activeViewTab === 'comments' && lead?.id && showActivityTimeline"
                        :key="`timeline-${lead?.id}-${lead?.stage_id}-${timelineRefreshKey}`"
                        :lead-id="lead?.id"
                        :modern-mobile="isMobile"
                    />
                </div>
              </div>

            <!-- Lead Created (first section from bottom) -->
            <div v-if="lead?.id" class="lead-created-section">
                <LeadCreatedCard :lead="lead" @source-updated="onSourceUpdated" />
            </div>
            </div>
        </div>

        <!-- Spacer when bar is visible so content isn't hidden behind fixed bar -->
        <div v-if="isEditMode" class="col-12 edit-lead-bar-spacer"></div>

        <!-- Global fixed bottom bar: Save / Cancel when editing lead (centered, fixed on scroll) -->
        <div v-if="isEditMode" class="edit-lead-bottom-bar">
            <span v-if="editDraftStatus" class="edit-draft-status" role="status">{{ editDraftStatus }}</span>
            <div class="edit-lead-bottom-actions">
            <button class="edit-bar-btn edit-bar-cancel" @click="onEditBarCancel">
                Cancel
            </button>
            <button
                class="edit-bar-btn edit-bar-save"
                :disabled="isEditBarSaving"
                @click="onEditBarSave"
            >
                <span v-if="isEditBarSaving">Saving...</span>
                <span v-else>Save</span>
            </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import EditLead from '../editLead/EditLead.vue'
import LeadInfoView from './LeadInfoView.vue'
import LeadCreatedCard from './LeadCreatedCard.vue'
import ActivitySection from './ActivitySection.vue'
import CommentsSection from './CommentsSection.vue'
import ActivityList from './ActivityList.vue'
import CommentList from './CommentList.vue'
import LeadActivityTimeline from './LeadActivityTimeline.vue'
import ResponsiblePersonSection from './ResponsiblePersonSection.vue'
import MergedLeadsSection from './MergedLeadsSection.vue'
import LeadMobileContactCard from './LeadMobileContactCard.vue'
import MatchingPropertiesSection from './MatchingPropertiesSection.vue'

import api from '@/plugins/axios'
import Swal from 'sweetalert2'

const MOBILE_MQ = '(max-width: 768px)'
const isMobile = ref(typeof window !== 'undefined' && window.matchMedia(MOBILE_MQ).matches)
const showMobileMatching = ref(false)
let mobileMq = null
let mobileMatchingTimer = null
let mobileMatchingIdle = null

function onMobileMqChange(e) {
    isMobile.value = e.matches
}

function clearMobileMatchingSchedule() {
    if (mobileMatchingTimer != null) {
        clearTimeout(mobileMatchingTimer)
        mobileMatchingTimer = null
    }
    if (mobileMatchingIdle != null && typeof cancelIdleCallback === 'function') {
        cancelIdleCallback(mobileMatchingIdle)
        mobileMatchingIdle = null
    }
}

function scheduleMobileMatching(leadId) {
    clearMobileMatchingSchedule()
    showMobileMatching.value = false
    if (!leadId || !isMobile.value) return
    const reveal = () => {
        mobileMatchingIdle = null
        mobileMatchingTimer = null
        if (Number(props.lead?.id) !== Number(leadId)) return
        showMobileMatching.value = true
    }
    if (props.focusSection === 'matching') {
        showMobileMatching.value = true
        return
    }
    if (typeof requestIdleCallback === 'function') {
        mobileMatchingIdle = requestIdleCallback(reveal, { timeout: 2000 })
    } else {
        mobileMatchingTimer = setTimeout(reveal, 400)
    }
}
const props = defineProps({
    lead: {
        type: Object,
        default: null
    },
    stageId: {
        type: Number,
        default: null
    },
    focusSection: {
        type: String,
        default: 'details'
    },
    /** False while only kanban seed is painted — delays heavy comments/engagement SQL. */
    leadReady: {
        type: Boolean,
        default: true
    }
})

const emit = defineEmits(['update:lead', 'section-change'])
const editingSection = ref(null)

// Source changed from the "Lead Created" card (PATCH /leads/{id}/source).
function onSourceUpdated(patch) {
    if (!patch || typeof patch !== 'object') return
    const { id, ...fields } = patch
    emit('update:lead', { ...props.lead, ...fields })
}

const isEditMode = ref(false)
const selectedStageId = ref(props.stageId || props.lead?.stage?.id || null)
const activeViewTab = ref('comments')
const showActivityTimeline = ref(false)
const showMergedLeads = ref(false)
let secondaryLoadTimer = null
let secondaryIdleId = null
const commentListRef = ref(null)
const leadInfoViewRef = ref(null)
const activityListRef = ref(null)
const editLeadRef = ref(null)
const editDraftStatus = ref('')
const editSectionAnchorRef = ref(null)
const commentListKey = ref(0)
const activityListKey = ref(0)
const timelineRefreshKey = ref(0)

function clearSecondarySchedule() {
    if (secondaryLoadTimer != null) {
        clearTimeout(secondaryLoadTimer)
        secondaryLoadTimer = null
    }
    if (secondaryIdleId != null && typeof cancelIdleCallback === 'function') {
        cancelIdleCallback(secondaryIdleId)
        secondaryIdleId = null
    }
}

const showCommentsRail = ref(false)
let commentsRailIdleId = null
let commentsRailTimer = null

function clearCommentsRailSchedule() {
    if (commentsRailTimer != null) {
        clearTimeout(commentsRailTimer)
        commentsRailTimer = null
    }
    if (commentsRailIdleId != null && typeof cancelIdleCallback === 'function') {
        cancelIdleCallback(commentsRailIdleId)
        commentsRailIdleId = null
    }
}

/** Comments/activities use heavy engagement SQL — mount after lead essentials paint. */
function scheduleCommentsRail(leadId) {
    clearCommentsRailSchedule()
    showCommentsRail.value = false
    if (!leadId) return
    const reveal = () => {
        commentsRailIdleId = null
        commentsRailTimer = null
        if (Number(props.lead?.id) !== Number(leadId)) return
        showCommentsRail.value = true
    }
    if (typeof requestIdleCallback === 'function') {
        commentsRailIdleId = requestIdleCallback(reveal, { timeout: 500 })
    } else {
        commentsRailTimer = setTimeout(reveal, 120)
    }
}

/** Schedule non-critical right-rail sections after the lead shell paints. */
function scheduleSecondarySections(leadId) {
    clearSecondarySchedule()
    clearCommentsRailSchedule()
    showActivityTimeline.value = false
    showMergedLeads.value = false
    showCommentsRail.value = false
    if (!leadId) return
    scheduleCommentsRail(leadId)
    const reveal = () => {
        secondaryIdleId = null
        secondaryLoadTimer = null
        if (Number(props.lead?.id) !== Number(leadId)) return
        showMergedLeads.value = true
        if (activeViewTab.value === 'comments' && showCommentsRail.value) {
            showActivityTimeline.value = true
        }
    }
    if (typeof requestIdleCallback === 'function') {
        secondaryIdleId = requestIdleCallback(reveal, { timeout: 1200 })
    } else {
        secondaryLoadTimer = setTimeout(reveal, 0)
    }
}

watch(() => props.focusSection, (section) => {
    if (section === 'comments' || section === 'activity') activeViewTab.value = section
}, { immediate: true })

watch(
    () => [props.lead?.id, isMobile.value, props.focusSection],
    ([leadId]) => scheduleMobileMatching(leadId),
    { immediate: true }
)

watch(isMobile, (mobile) => {
    if (!mobile) {
        clearMobileMatchingSchedule()
        showMobileMatching.value = false
    } else if (props.lead?.id) {
        scheduleMobileMatching(props.lead.id)
    }
})
watch(activeViewTab, (section) => {
    if (section === 'comments' || section === 'activity') emit('section-change', section)
    // Timeline only applies to the comments rail — mount it when that tab is chosen.
    if (section === 'comments' && props.lead?.id && showMergedLeads.value && showCommentsRail.value) {
        showActivityTimeline.value = true
    }
    if (section === 'activity') {
        showActivityTimeline.value = false
    }
})

watch(showCommentsRail, (ready) => {
    if (ready && activeViewTab.value === 'comments' && props.lead?.id && showMergedLeads.value) {
        showActivityTimeline.value = true
    }
})

const scrollEditSectionIntoView = async () => {
    await nextTick()
    const modalBody = document.querySelector('#view-lead-modal___BV_modal_body_')
        || document.querySelector('.view-lead-modal')
        || document.querySelector('.modal-body-custom')

    if (modalBody && typeof modalBody.scrollTo === 'function') {
        modalBody.scrollTo({ top: 0, behavior: 'smooth' })
    }

    // Scroll only the left column to its top (scrollIntoView also scrolled the modal,
    // which left an empty band above the edit form).
    if (editSectionAnchorRef.value) {
        editSectionAnchorRef.value.scrollTop = 0
    }
}

const showNotification = (message, type = 'success') => {
    if (window.$showNotification) {
        window.$showNotification(message, type)
    } else {
        console.log(message)
    }
}
const getUserFromStorage = () => {
    try {
        const userData = localStorage.getItem('user')
        return userData ? JSON.parse(userData) : null
    } catch (error) {
        console.error('Error getting user from storage:', error)
        return null
    }
}

const user = ref(getUserFromStorage())
const canDeleteAll = computed(() => {
    if (!user.value) return false

    const isAdminUser = user.value.roles?.includes('super_admin') || user.value.roles?.includes('admin')

    return isAdminUser
})

const isSuperAdminUser = computed(() => user.value?.roles?.includes('super_admin') ?? false)
const isAdminOrSuperAdminUser = computed(() => {
    const roles = user.value?.roles ?? []
    return roles.includes('admin') || roles.includes('super_admin') || roles.includes('branch_admin')
})

// Lead Pool (stage_id = 10) comments/activities are admin, super_admin and branch_admin only.
const isLeadPoolLead = computed(() => Number(props.lead?.stage_id) === 10)
// Quality Status/Call Result/Lead Type badges stay super_admin-only on Lead Pool.
// Kept separate from canViewCommentsAndActivities so the two can diverge.
const canViewLeadQualificationSection = computed(() => {
    if (!isLeadPoolLead.value) return true
    return isSuperAdminUser.value
})
const canViewCommentsAndActivities = computed(() => {
    if (!isLeadPoolLead.value) return true
    return isAdminOrSuperAdminUser.value
})

const requirementHasPropertyDetails = (req) => {
    if (!req || req._kind === 'qualification_meta') return false
    const hasBudget = Number(req.budget_from) > 0 || Number(req.budget_to) > 0 || Number(req.budget) > 0
    return Boolean(
        req.area_label || req.area_id || req.area ||
        req.property_type_label || req.property_type_id || req.property_type ||
        req.lead_type || req.property_status || req.status_lead ||
        (req.bedrooms !== null && req.bedrooms !== undefined && req.bedrooms !== '') ||
        hasBudget || req.purpose_buying
    )
}

const selectedRequirementSource = computed(() => {
    const rows = Array.isArray(props.lead?.extra_client_requirements)
        ? props.lead.extra_client_requirements
        : []
    const extras = rows.filter((item) => item?._kind !== 'qualification_meta')
    const meta = rows.find((item) => item?._kind === 'qualification_meta')
    const source = meta?.source || 'primary'
    if (source !== 'primary') {
        return extras.find((item) => item?.id === source) || null
    }

    const lead = props.lead
    const primaryHasDetails = requirementHasPropertyDetails({
        area: lead?.area,
        area_id: lead?.area_id,
        property_type: lead?.property_type,
        property_type_id: lead?.property_type_id,
        lead_type: lead?.lead_type,
        property_status: lead?.property_status,
        bedrooms: lead?.bedrooms,
        budget_from: lead?.budget_from,
        budget_to: lead?.budget_to,
        budget: lead?.budget,
        purpose_buying: lead?.purpose_buying,
        status_lead: lead?.status_lead,
    })
    const withDetails = extras.filter(requirementHasPropertyDetails)
    if (!primaryHasDetails && withDetails.length === 1) return withDetails[0]
    return null
})
const selectedWhyLostLead = computed(() => {
    if (props.lead?.why_lost_lead) {
        return props.lead.why_lost_lead
    }
    return selectedRequirementSource.value?.why_lost_lead ?? null
})

const selectedStatusLead = computed(() => {
     const currentStageOrder = props.lead?.stage?.order || props.lead?.stage_order || 0
    
    // المرحلة 8 (Lost) - نعرض why_lost_lead
    if (currentStageOrder === 8) {
        const reason = String(selectedWhyLostLead.value || '').toLowerCase().trim()
        return reason;
    }
    
    return selectedRequirementSource.value?.status_lead ?? props.lead?.status_lead
})
const selectedInteractionResult = computed(() => {
    return selectedRequirementSource.value?.interaction_result ?? props.lead?.interaction_result
})

const selectedLeadType = computed(() => {
    return selectedRequirementSource.value?.lead_type ?? props.lead?.lead_type
})

const qualityStatusBadge = computed(() => {
    const status = String(selectedStatusLead.value || '').toLowerCase()
    if (!status) return null
    if (status === 'hot') return { label: 'Hot', tone: 'hot' }
    if (status === 'warm') return { label: 'Warm', tone: 'warm' }
    if (status === 'cold') return { label: 'Cold', tone: 'cold' }
    if (status === 'no_answer') return { label: 'No Answer', tone: 'muted' }
     if (status === 'lost_by_other_company') {
        return { label: 'Lost by Other Company', tone: 'lost' }
    }
    if (status === 'lost_by_our_company') {
        return { label: 'Lost by Our Company', tone: 'lost' }
    }
    if (status === 'already_bought') {
        return { label: 'Already Bought', tone: 'lost' }
    }
    return { label: status.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()), tone: 'neutral' }
})

const callResultBadge = computed(() => {
    const status = String(selectedInteractionResult.value || '').toLowerCase()
    console.log(status);
    if (!status) return null
    if (status === 'no_answer') return { label: 'No Answer', tone: 'muted' }
    return { label: 'Answered', tone: 'ok' }
})

const leadTypeBadge = computed(() => {
    const leadType = String(selectedLeadType.value || '').toLowerCase().trim()
    if (!leadType) return null
    if (leadType === 'sale') return { label: 'Sale', tone: 'sale' }
    if (leadType === 'rent') return { label: 'Rent', tone: 'rent' }
    return { label: leadType.replace(/\b\w/g, c => c.toUpperCase()), tone: 'neutral' }
})
const resetEditMode = () => {
    console.log('🔄 GeneralTab: Resetting edit mode to false')
    isEditMode.value = false
}
const handlePersonUpdated = (updatedPerson) => {
    if (!props.lead) return
    emit('update:lead', {
        ...props.lead,
        responsible_person_id: updatedPerson.id,
        responsible_person: {
            ...(props.lead.responsible_person || {}),
            id: updatedPerson.id,
            name: updatedPerson.name,
            avatar: updatedPerson.avatar,
            role_name: updatedPerson.role_name || props.lead?.responsible_person?.role_name,
            parent_name: updatedPerson.parent_name,
            manager_name: updatedPerson.manager_name,
            branch_name: updatedPerson.branch_name,
            office_name: updatedPerson.office_name,
        }
    })
}

const confirmDeleteAllCommentsActivities = () => {
    Swal.fire({
        title: 'Delete All ?',
        html: `
            <div class="text-center">
                <p class="mb-3">Are you sure you want to delete <strong>ALL comments and activities</strong> for this lead?</p>
                <p class="text-danger small">This action can be reversed by an administrator.</p>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete all!',
        cancelButtonText: 'Cancel',
        showLoaderOnConfirm: true,
        preConfirm: async () => {
            try {
                const response = await api.delete(`/leads/${props.lead.id}/activities_comments/all`)
                return response.data
            } catch (error) {
                window.$swal.showValidationMessage(
                    error.response?.data?.message || 'Failed to delete comments and activities'
                )
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            showNotification(`Successfully deleted ${result.value?.data?.deleted_count || 0} comments and activities`, 'success')
            commentListKey.value++
            
        }
    })
}

const confirmDeleteAllComments = () => {
    Swal.fire({
        title: 'Delete All Comments?',
        html: `
            <div class="text-center">
                <p class="mb-3">Are you sure you want to delete <strong>ALL comments</strong> for this lead?</p>
                <p class="text-danger small">This action can be reversed by an administrator.</p>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete all!',
        cancelButtonText: 'Cancel',
        showLoaderOnConfirm: true,
        preConfirm: async () => {
            try {
                const response = await api.delete(`/leads/${props.lead.id}/comments/all`)
                return response.data
            } catch (error) {
                window.$swal.showValidationMessage(
                    error.response?.data?.message || 'Failed to delete comments'
                )
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            showNotification(`Successfully deleted ${result.value?.data?.deleted_count || 0} comments`, 'success')
            commentListKey.value++
            
        }
    })
}

const confirmDeleteAllActivities = () => {
    Swal.fire({
        title: 'Delete All Activities?',
        html: `
            <div class="text-center">
                <p class="mb-3">Are you sure you want to delete <strong>ALL activities</strong> for this lead?</p>
                <p class="text-danger small">This action can be reversed by an administrator.</p>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete all!',
        cancelButtonText: 'Cancel',
        showLoaderOnConfirm: true,
        preConfirm: async () => {
            try {
                const response = await api.delete(`/leads/${props.lead.id}/activities/all`)
                return response.data
            } catch (error) {
                window.$swal.showValidationMessage(
                    error.response?.data?.message || 'Failed to delete activities'
                )
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            showNotification(`Successfully deleted ${result.value?.data?.deleted_count || 0} activities`, 'success')
            activityListKey.value++
        }
    })
}

const enterEditMode = () => {
    if (!props.lead?.can_edit) return false
    editingSection.value = null
    isEditMode.value = true
    scrollEditSectionIntoView()
    return true
}

defineExpose({
    resetEditMode,
    confirmLeave,
    enterEditMode,
})

// Watch for stageId changes from parent
watch(() => props.stageId, (newStageId) => {
    if (newStageId) {
        selectedStageId.value = newStageId
    }
})

// Watch for lead stage id (for stage selector)
watch(() => props.lead?.stage?.id, (newStageId) => {
    if (newStageId && !props.stageId) {
        selectedStageId.value = newStageId
    }
})

// Watch only lead id to avoid deep reactivity and repeated runs when lead is undefined (fixes SweetAlert2 stack overflow)
watch(() => props.lead?.id, (newId, oldId) => {
    if (newId == null && oldId == null) return
    if (newId && newId !== oldId) {
        isEditMode.value = false
        activeViewTab.value = 'comments'
    }
    const lead = props.lead
    if (lead) {
        if (lead.stage_id) selectedStageId.value = lead.stage_id
        else if (lead.stage?.id) selectedStageId.value = lead.stage.id
    }
})

const toggleEditMode = () => {
    isEditMode.value = true
      editingSection.value = null
    selectedStageId.value = props.stageId || props.lead?.stage?.id || null
    scrollEditSectionIntoView()
}
const handleEditSection = (sectionName) => {
      editingSection.value = sectionName
     selectedStageId.value = props.stageId || props.lead?.stage?.id || null
    isEditMode.value = true
    scrollEditSectionIntoView()
}

const handleCancel = () => {
    isEditMode.value = false
    editDraftStatus.value = ''
}

async function confirmLeave() {
    if (!isEditMode.value) return true
    const ask = editLeadRef.value?.confirmLeave
    if (typeof ask !== 'function') return true
    return (await ask()) !== false
}

const onEditBarCancel = () => {
    editLeadRef.value?.handleCancel?.()
}

const onEditBarSave = () => {
    editLeadRef.value?.handleSave?.()
}

const isEditBarSaving = computed(() => editLeadRef.value?.isSubmitting?.value ?? false)

const handleLeadUpdated = (responseData) => {
    try {
        console.log('✅ Lead updated successfully, received data:', responseData)
        
        // Extract the lead data from response; keep auto-merge meta for Kanban visibility
        const updatedLead = responseData?.data || responseData
        const meta = responseData?.meta || {}
        
        // Emit update event to parent with the latest lead data
        emit('update:lead', {
            ...updatedLead,
            auto_merged_lead_ids: meta.auto_merged_lead_ids || updatedLead?.auto_merged_lead_ids || [],
            auto_merge_primary_id: meta.auto_merge_primary_id ?? updatedLead?.auto_merge_primary_id ?? null,
            auto_merge_primary_stage_id: meta.auto_merge_primary_stage_id ?? updatedLead?.auto_merge_primary_stage_id ?? null,
            lead_absorbed: !!(meta.lead_absorbed || updatedLead?.lead_absorbed),
        })
        
        // Switch back to view mode
        isEditMode.value = false
        
        // Update stage if it changed
        if (updatedLead.stage_id) {
            selectedStageId.value = updatedLead.stage_id
        }
    } catch (error) {
        console.error('Error handling lead update:', error)
    }
}

const handleCommentCreated = (newComment) => {
    if (commentListRef.value && commentListRef.value.addComment) {
        commentListRef.value.addComment(newComment)
    }
    // Remount mobile timeline so the new comment appears in the Figma-style feed.
    if (isMobile.value) timelineRefreshKey.value += 1
}

const handleCommentsLoaded = (rows) => {
    leadInfoViewRef.value?.ingestCommentPortalLinks?.(rows)
}

const handleActivityCreated = (newActivity) => {
    if (activityListRef.value && activityListRef.value.addActivity) {
        activityListRef.value.addActivity(newActivity)
    }
}

onMounted(() => {
    console.log('📝 GeneralTab: Component mounted, isEditMode = false')
    isEditMode.value = false
    if (typeof window !== 'undefined') {
        mobileMq = window.matchMedia(MOBILE_MQ)
        isMobile.value = mobileMq.matches
        mobileMq.addEventListener?.('change', onMobileMqChange)
        // Safari < 14
        mobileMq.addListener?.(onMobileMqChange)
    }
})

onUnmounted(() => {
    clearMobileMatchingSchedule()
    mobileMq?.removeEventListener?.('change', onMobileMqChange)
    mobileMq?.removeListener?.(onMobileMqChange)
    mobileMq = null
})

watch(
    () => [props.lead?.id, props.leadReady],
    ([id, ready], prev = []) => {
        const prevId = prev?.[0]
        if (!id) {
            clearSecondarySchedule()
            clearCommentsRailSchedule()
            showActivityTimeline.value = false
            showMergedLeads.value = false
            showCommentsRail.value = false
            return
        }
        // Wait for GET /leads/{id} (or cache) so engagement SQL never races the critical show path.
        if (!ready) {
            clearSecondarySchedule()
            clearCommentsRailSchedule()
            showActivityTimeline.value = false
            showMergedLeads.value = false
            showCommentsRail.value = false
            return
        }
        // Keep secondary sections mounted when refreshing the same lead.
        if (id === prevId && (showCommentsRail.value || showActivityTimeline.value || showMergedLeads.value)) return
        scheduleSecondarySections(id)
    },
    { immediate: true }
)
</script><style scoped>
.lead-feed-deferred {
    margin: 8px 0 12px;
    padding: 14px 12px;
    border-radius: 10px;
    background: rgba(27, 36, 56, 0.04);
    color: #6b7280;
    font-size: 12px;
    font-weight: 550;
}
.lead-feed-deferred--silent {
    margin: 0;
    padding: 0;
    min-height: 0;
    border: 0;
    background: transparent;
    color: transparent;
    font-size: 0;
}

/* GeneralTab Wrapper Styles */
.lead-view-grid {
    display: grid;
    grid-template-columns: minmax(0, 55fr) minmax(0, 45fr);
    gap: 12px;
    align-items: stretch;
    height: 100%;
    min-height: 0;
}

.lead-view-main,
.lead-view-side {
    min-width: 0;
    min-height: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: #ddd6e4 transparent;
}

.lead-view-main::-webkit-scrollbar,
.lead-view-side::-webkit-scrollbar {
    width: 8px;
}

.lead-view-main::-webkit-scrollbar-thumb,
.lead-view-side::-webkit-scrollbar-thumb {
    background: #ddd6e4;
    border-radius: 999px;
}

.lead-view-side :deep(.activity-timeline) {
    max-height: none;
    overflow: visible;
}

.edit-lead-bar-spacer {
    grid-column: 1 / -1;
}

@media (max-width: 900px) {
    .lead-view-grid {
        grid-template-columns: 1fr;
        height: auto;
        overflow: visible;
    }

    .lead-view-main,
    .lead-view-side {
        overflow: visible;
        max-height: none;
    }
}

.lm-hero {
    display: none;
}

@media (max-width: 768px) {
    .lead-view-grid--mobile {
        display: flex;
        flex-direction: column;
        gap: 8px;
        height: auto;
    }

    .lm-hero {
        display: flex;
        flex-direction: column;
        gap: 8px;
        order: 1;
    }

    /* Figma order: contact → Lead/More/Client Req → matching/pills → comments/activity */
    .lead-view-grid--mobile .lead-view-main {
        order: 2;
    }

    .lead-view-grid--mobile .lead-view-side {
        order: 3;
    }

    .lm-after-info {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: 10px;
        padding: 0 2px;
    }


    .lead-view-grid--mobile .activity-card {
        border: 0;
        background: transparent;
        padding: 0;
        box-shadow: none;
    }

    .lm-qualify-pills {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
        gap: 6px;
    }

    .lm-qualify-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 32px;
        padding: 5px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        border: 1px solid transparent;
        text-align: center;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.75) inset,
            0 4px 10px rgba(15, 23, 42, 0.05);
    }

    .lm-qualify-pill--hot { color: #b91c1c; background: linear-gradient(180deg, #fff5f5 0%, #fef2f2 100%); border-color: #fecaca; }
    .lm-qualify-pill--warm { color: #b45309; background: linear-gradient(180deg, #fffdf5 0%, #fffbeb 100%); border-color: #fde68a; }
    .lm-qualify-pill--cold { color: #0369a1; background: linear-gradient(180deg, #f5fbff 0%, #f0f9ff 100%); border-color: #bae6fd; }
    .lm-qualify-pill--ok { color: #0369a1; background: linear-gradient(180deg, #f0f9ff 0%, #e0f2fe 100%); border-color: #bae6fd; }
    .lm-qualify-pill--sale { color: var(--color-primary); background: linear-gradient(180deg, #faf7fc 0%, rgba(var(--color-primary-rgb), 0.1) 100%); border-color: rgba(var(--color-primary-rgb), 0.22); }
    .lm-qualify-pill--rent { color: #0f766e; background: linear-gradient(180deg, #f3fffb 0%, #f0fdfa 100%); border-color: #99f6e4; }
    .lm-qualify-pill--muted { color: #475569; background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%); border-color: #cbd5e1; }
    .lm-qualify-pill--neutral { color: #334155; background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); border-color: #e2e8f0; }
    .lm-qualify-pill--lost { color: #991b1b; background: linear-gradient(180deg, #fff5f5 0%, #fef2f2 100%); border-color: #fecaca; }

    .lm-feed-admin {
        display: flex;
        justify-content: flex-end;
        margin: 2px 0 8px;
    }

    .lm-feed-admin .btn-delete-all {
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 11px;
        font-weight: 700;
        box-shadow: 0 4px 10px rgba(239, 68, 68, 0.12);
    }

    .lm-feed-stack--mobile {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 12px 10px;
        border-radius: 18px;
        border: 1px solid rgba(var(--color-primary-rgb), 0.12);
        background:
            radial-gradient(120% 90% at 100% 0%, rgba(var(--color-primary-rgb), 0.08) 0%, transparent 50%),
            linear-gradient(180deg, #ffffff 0%, #f8f6fa 100%);
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.9) inset,
            0 12px 28px rgba(var(--color-primary-rgb), 0.1),
            0 2px 6px rgba(15, 23, 42, 0.04);
    }

    .lm-feed-stack--mobile :deep(.comment-input-section),
    .lm-feed-stack--mobile :deep(.lead-comment-list),
    .lm-feed-stack--mobile :deep(.lead-activity-timeline),
    .lm-feed-stack--mobile :deep(.lm-activity-list) {
        margin-top: 0 !important;
    }

    .lead-view-grid--mobile .lead-created-section {
        margin-top: 10px;
        padding: 0;
        border: 0;
        background: transparent;
        box-shadow: none;
        border-radius: 0;
    }

    .lead-view-grid--mobile .lead-created-section :deep(.lead-created-card) {
        border-radius: 14px;
        border: 1px solid rgba(var(--color-primary-rgb), 0.12);
        background: linear-gradient(145deg, #ffffff 0%, #f7f4fa 100%);
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.95) inset,
            0 8px 18px rgba(15, 23, 42, 0.06);
    }
}

.info-card {
    border: none !important;
    box-shadow: none !important;
}

.edit-icon-btn {
    vertical-align: middle !important;  
}

.modal-title {
    font-size: 14px;
    font-weight: 400;
    color: #0B0736;
}

/* Activity/Comment Toggle Styles */
.toggle-buttons-container {
    border: 1px solid #EDEDED;
    box-shadow: 2px 2px 20px 4px #7090B014;
} 

.btn-toggle {
    background: none;
    border: none;
    font-size: 13px;
    font-weight: 400;
    color: #64748B;
    cursor: pointer;
    transition: all 0.2s;
}

.compact-status-section {
    border: 1px solid var(--color-border);
    border-radius: 16px;
    background: var(--color-surface);
    padding: 0 0 12px !important;
    box-shadow: 0 1px 0 rgba(var(--color-primary-rgb), 0.04);
    position: relative;
    top: 0;
    margin-bottom: 10px !important;
    overflow: hidden;
}

.compact-status-head {
    margin: 0 !important;
    padding: 12px 14px 2px;
    background: transparent;
    border-bottom: none;
}

.compact-status-head .info-section-title,
.compact-status-head .lead-section-title-match {
    margin: 0 !important;
    padding: 0 !important;
    border-bottom: none !important;
    background: transparent !important;
}

.lq-badge-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    padding: 4px 14px 0;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: 600;
    border-radius: 999px;
    padding: 2px 6px;
    border: 1px solid transparent;
    line-height: 1.15;
}

.status-badge--lg {
    font-size: 12px;
    font-weight: 700;
    padding: 6px 12px;
    min-height: 28px;
}

.status-badge--hot { color: #b91c1c; background: #fef2f2; border-color: #fecaca; }
.status-badge--warm { color: #b45309; background: #fffbeb; border-color: #fde68a; }
.status-badge--cold { color: #0369a1; background: #f0f9ff; border-color: #bae6fd; }
.status-badge--ok { color: #166534; background: #f0fdf4; border-color: #bbf7d0; }
.status-badge--sale { color: var(--color-primary); background: var(--color-primary-soft); border-color: var(--color-primary-border); }
.status-badge--rent { color: #0f766e; background: #f0fdfa; border-color: #99f6e4; }
.status-badge--muted { color: #475569; background: #f1f5f9; border-color: #cbd5e1; }
.status-badge--neutral { color: #334155; background: #f8fafc; border-color: #e2e8f0; }
.status-badge--lost { 
    color: #991b1b; 
    background: #fef2f2; 
    border-color: #fecaca; 
}
/* Match LeadInfoView section-title typography exactly */
.lead-section-title-match {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 11px !important;
    font-weight: 700 !important;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    line-height: 1.2;
    color: var(--color-text-secondary) !important;
    margin: 0 !important;
    padding: 0 !important;
    border-bottom: none !important;
}

.lead-section-title-match::before {
    display: none;
}

.btn-toggle.active {
    background: var(--color-primary-soft) !important;
    color: var(--color-primary) !important;
    font-weight: 700;
    box-shadow: none;
}

/* Spacer so content can scroll above the fixed bar */
.edit-lead-bar-spacer {
    height: 56px;
    width: 100%;
    flex-shrink: 0;
}

/* Global fixed bottom bar: centered Cancel / Save */
.edit-lead-bottom-bar {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 12px 1rem;
    background: #fff;
    border-top: 1px solid #E2E8F0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.06);
    z-index: 1050;
}

.edit-lead-bottom-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.edit-draft-status {
    color: #64748b;
    font-family: Montserrat, sans-serif;
    font-size: 12px;
    line-height: 1.4;
}

.edit-bar-btn {
    padding: 8px 20px;
    border-radius: 100px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
}

.edit-bar-cancel {
    background: #F4F4F4;
    color: #0B0736;
}

.edit-bar-cancel:hover {
    background: #E2E8F0;
}

.edit-bar-save {
    background: var(--gradient-primary) !important;
    color: #ffffff !important;
}

.edit-bar-save:hover:not(:disabled) {
    background: #060a2b;
}

.edit-bar-save:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.activity-card {
    border: none;
    border-radius: 0;
    background: transparent;
    padding: 0;
    box-shadow: none;
}

.lead-created-section {
    border: 1px solid var(--color-border);
    border-radius: 16px;
    background: var(--color-surface);
    padding: 12px 14px;
    box-shadow: 0 1px 0 rgba(var(--color-primary-rgb), 0.04);
}

.lm-lead-info-top--hero {
    margin-bottom: 4px;
}

.lead-created-section {
    margin-top: 8px;
}

.toggle-buttons-container {
    border: 1px solid var(--color-border) !important;
    background: var(--color-surface-muted);
    box-shadow: none !important;
    border-radius: 999px !important;
    padding: 3px !important;
}

.btn-toggle {
    font-size: 12px;
    font-weight: 600;
    color: var(--color-text-secondary);
    min-height: 30px;
}

@media (max-width: 768px) {
    .toggle-buttons-container {
        border: 1px solid #eadff0 !important;
        background: #fff;
        padding: 4px !important;
    }

    .btn-toggle {
        font-size: 11px;
        min-height: 26px;
    }

    .btn-toggle.active {
        background: var(--gradient-primary) !important;
        color: #ffffff !important;
        font-weight: 600;
        box-shadow: 0px 4px 8px rgba(1, 6, 44, 0.2);
    }

    .activity-card,
    .lead-created-section {
        border: 1px solid #efe4f3;
        border-radius: 10px;
        padding: 8px 10px;
    }
}

/* Utility Classes */
.radius-12 { border-radius: 12px; }
.radius-8 { border-radius: 8px; }
.radius-4 { border-radius: 4px; }
.radius-100 { border-radius: 100px; }

.w-fit-content {
    width: fit-content;
}
.admin-controls {
    position: relative;
}

.btn-admin-action {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: 1px solid transparent;
}

.btn-delete-all {
    background-color: #FEF2F2;
    color: #EF4444;
    border-color: #FEE2E2;
}

.btn-delete-all:hover {
    background-color: #FEE2E2;
    color: #DC2626;
}

.btn-restore-all {
    background-color: #F0F9FF;
    color: #0284C7;
    border-color: #E0F2FE;
}

.btn-restore-all:hover {
    background-color: #E0F2FE;
    color: #0369A1;
}

@media (max-width: 768px) {
    .lead-feed-toolbar {
        width: 100%;
        min-width: 0;
        gap: 8px;
        flex-wrap: wrap;
    }

    .lead-feed-toolbar .toggle-buttons-container {
        flex: 1 1 auto;
        min-width: 0;
        max-width: 100%;
    }

    .lead-feed-toolbar .btn-toggle {
        padding: 4px 10px !important;
        gap: 4px !important;
        font-size: 12px !important;
        white-space: nowrap;
    }

    .lead-feed-toolbar .admin-controls {
        flex: 0 0 auto;
        margin-left: auto;
    }

    .lead-feed-toolbar .btn-delete-all {
        flex-shrink: 0;
        white-space: nowrap;
        padding: 6px 10px;
        font-size: 12px;
        line-height: 1.1;
        border-radius: 12px;
    }

    .edit-lead-bar-spacer {
        height: calc(72px + env(safe-area-inset-bottom, 0px));
    }

    .edit-lead-bottom-bar {
        padding: 10px 12px calc(10px + env(safe-area-inset-bottom, 0px));
    }
}

</style>

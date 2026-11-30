<template v-if="entries.length > 0" >
    <div
        v-if="entries.length > 0"
        class="lead-activity-timeline mt-3"
        :class="{ 'lead-activity-timeline--modern': modernMobile }"
    >
        <div class="activity-timeline-header d-flex justify-content-between align-items-center pb-2 mb-2">
            <span class="modal-title timeline-heading">
                <span v-if="modernMobile" class="timeline-title-mark" aria-hidden="true"></span>
                Activity
            </span>
        </div>

        <div v-if="loading && entries.length === 0" class="loading-state py-5 text-center">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2 text-muted small">Loading activity...</p>
        </div>

        <!--<div v-else-if="entries.length === 0" class="empty-state py-5 text-center text-muted">-->
        <!--    <iconify-icon icon="lucide:history" class="empty-icon"></iconify-icon>-->
        <!--    <p class="mb-0 small">No activity yet for this lead.</p>-->
        <!--</div>-->

        <div v-else-if="entries.length > 0" class="activity-timeline">
            <template v-for="(group, groupIndex) in groupedByDate" :key="group.dateKey">
                <!-- Date header -->
                <div class="timeline-date-header">
                    <div class="timeline-indicator-wrapper">
                        <div class="timeline-dot" :class="group.iconClass"></div>
                    </div>
                    <span class="date-header-text">{{ group.dateLabel }}</span>
                </div>

                <!-- Activity cards for this date -->
                <div class="activity-cards-wrapper">
                    <div
                        v-for="(item, idx) in group.items"
                        :key="item.id || `${group.dateKey}-${idx}`"
                        class="activity-card-item"
                        :class="modernMobile ? `activity-card-item--${item.action || 'default'}` : null"
                    >
                        <div class="activity-card-left">
                            <!-- Show who did the action: user avatar or fallback icon -->
                            <div class="activity-type-icon activity-icon-person" :class="item.iconClass">
                                <!--<img-->
                                <!--    v-if="item.user?.avatar"-->
                                <!--    :src="item.user.avatar"-->
                                <!--    class="activity-icon-avatar"-->
                                <!--    :alt="item.user?.name"-->
                                <!--/>-->
                                <iconify-icon :icon="item.icon" class="activity-type-icon-content"></iconify-icon>
                            </div>
                        </div>
                        <div class="activity-card-body">
                            <div class="activity-card-header">
                                <span class="activity-type-label">{{ item.typeLabel }}</span>
                                <div class="activity-meta">
                                    <span class="activity-time">{{ item.time }}</span>
                                    <img  class="comment-avatar-hover-anchor activity-avatar"
                                            @mouseenter="activeHoverUserId = item.id"
                                            @mouseleave="activeHoverUserId = null"
                                             v-if="item.user?.avatar"
                                            @click.stop="openPersonProfile(item.user.id, $event)"
                                       
                                        :src="item.user.avatar"
                                        
                                        :alt="item.user?.name"
                                     
                                    />
                                    <div v-else class="activity-avatar activity-avatar-placeholder">
                                        <iconify-icon icon="lucide:user"></iconify-icon>
                                    </div>
                                    <transition name="person-card-pop">
                                        <div v-if="activeHoverUserId === item.id" class="person-hover-card">
                                            <div class="person-hover-head">
                                                <img
                                                    v-if="item.user.avatar"
                                                    :src="item.user.avatar"
                                                    alt=""
                                                    class="person-hover-avatar"
                                                />
                                                <div v-else class="person-hover-avatar person-hover-avatar-fallback">
                                                    <iconify-icon icon="lucide:user" class="item-avatar-icon"></iconify-icon>
                                                </div>
                                                <div>
                                                    <div class="person-hover-name">{{ item.user.name || '—' }}</div>
                                                    <div class="person-hover-role">{{ item.user.user_position || item.user.user_role_name || 'Team Member' }}</div>
                                                </div>
                                            </div>
                                            <div class="person-hover-line">
                                                <span>Reports To</span>
                                                <b>{{ item.user.user_parent_name || 'Not specified' }}</b>
                                            </div>
                                            <div class="person-hover-line">
                                                <span>Branch</span>
                                                <b>{{ item.user.user_branch_name || 'Not specified' }}</b>
                                            </div>
                                        </div>
                                    </transition>
                                </div>
                            </div>
                            <div class="activity-details" v-html="item.detailsHtml"></div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Show older -->
        <div v-if="hasMore && !loading" class="show-older-wrapper mt-3 pt-2 border-top">
            <button type="button" class="btn-show-older" @click="loadMore">
                <span>Show older</span>
                <iconify-icon icon="lucide:chevron-down"></iconify-icon>
            </button>
        </div>
        <div v-if="loadingMore" class="text-center py-2">
            <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
        </div>
    </div>
      <ProfilePopup 
        v-model="showProfilePopup"
        :user-id="profileUserId"
        @update:model-value="closeProfilePopup"
    />
</template>

<script setup>
import { ref, computed, watch, onMounted, getCurrentInstance } from 'vue'
import api from '@/plugins/axios'
import ProfilePopup from '../shared/ProfilePopup.vue'

const props = defineProps({
    leadId: {
        type: [Number, String],
        default: null
    },
    /** Mobile-only elevated / 3D timeline treatment. */
    modernMobile: {
        type: Boolean,
        default: false,
    },
})

const instance = getCurrentInstance()
const $showNotification = (msg, type) => {
    if (instance?.appContext?.config?.globalProperties?.$showNotification) {
        instance.appContext.config.globalProperties.$showNotification(msg, type)
    } else if (window.$showNotification) {
        window.$showNotification(msg, type)
    }
}

const entries = ref([])
const loading = ref(false)
const loadingMore = ref(false)
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = 10
const activeHoverUserId = ref(null)

const hasMore = computed(() => currentPage.value < lastPage.value)



const showProfilePopup = ref(false)
const profileUserId = ref(null)
const profileTriggerType = ref(null)


const openPersonProfile = ( user, event) => {
    if (event) event.stopPropagation()
    
    
    profileUserId.value = user
    showProfilePopup.value = true
}


function formatDateLabel(dateStr) {
    const d = new Date(dateStr)
    const months = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC']
    const day = d.getDate()
    const month = months[d.getMonth()]
    const year = d.getFullYear()
    return `${day} ${month}, ${year}`
}

function formatTime(dateStr) {
    const d = new Date(dateStr)
    const hours = d.getHours()
    const mins = d.getMinutes()
    const ampm = hours >= 12 ? 'PM' : 'AM'
    const h = hours % 12 || 12
    const m = mins < 10 ? `0${mins}` : mins
    return `${h}:${m} ${ampm}`
}

function getIconAndClass(action) {
    const map = {
        created: { icon: 'lucide:info', class: 'icon-dark-blue' },
        stage_changed: { icon: 'lucide:check', class: 'icon-dark-blue' },
        assigned: { icon: 'lucide:user-plus', class: 'icon-dark-blue' },
        updated: { icon: 'lucide:pencil', class: 'icon-grey' },
        view: { icon: 'lucide:eye', class: 'icon-grey' },
        revert: { icon: 'lucide:undo', class: 'icon-orange' }
    }
    return map[action] || { icon: 'lucide:circle-dot', class: 'icon-grey' }
}

function getTypeLabel(action) {
    const map = {
        view: 'View',
        revert: 'Revert',
        stage_changed: 'Stage Changed',
        assigned: 'Responsible Person Changed',
        updated: 'Lead Updated',
        created: 'Lead Created'
    }
    return map[action] || (action ? (action.charAt(0).toUpperCase() + action.slice(1).replace(/_/g, ' ')) : 'Activity')
}

function buildDetailsHtml(entry) {
    const changes = entry.changes || {}
    const action = changes.action || entry.action
    if (changes.old_stage && changes.new_stage) {
        return `<div class="detail-stage"><span class="detail-dot"></span><span class="detail-old">${changes.old_stage}</span> <span class="detail-arrow">>></span> <span class="detail-new">${changes.new_stage}</span></div>`
    }
    if (changes.old_person && changes.new_person) {
        return `<div class="detail-stage"><span class="detail-dot"></span><span class="detail-old">${changes.old_person}</span> <span class="detail-arrow">>></span> <span class="detail-new">${changes.new_person}</span></div>`
    }
    if (action === 'created') {
        const leadName = changes.lead_name || entry.lead_name || '—'
        const source = entry.source
        const response = entry.response_person
        const createdBy = entry.createdBy
        console.log(response)
        let html = `<div class="detail-created"><span class="detail-label">Lead Name:</span> ${leadName}</div>`
        if (createdBy) html += `<div class="detail-created"><span class="detail-label">Created By:</span> ${createdBy}</div>`
        if (source) html += `<div class="detail-created"><span class="detail-label">Source:</span> ${source}</div>`
        if (response) html += `<div class="detail-created"><span class="detail-label">Responsible Person:</span> ${response}</div>`
        return html
    }
    if (changes.new_stage) return `<div class="detail-single"><span class="detail-new">${changes.new_stage}</span></div>`
    if (changes.new_person) return `<div class="detail-single"><span class="detail-new">${changes.new_person}</span></div>`
    return ''
}

function transformEntry(entry) {
    console.log(entry)
    const user = entry.user || {}
    let avatar = user.avatar || ''
    if (avatar && !avatar.startsWith('http') && !avatar.startsWith('/')) {
        avatar = `/storage/${avatar}`
    }
    console.log(avatar)
    const action = (entry.changes && entry.changes.action) || entry.action || 'updated'
    const { icon, class: iconClass } = getIconAndClass(action)
    const dateStr = entry.created_at || entry.date
    const detailsHtml = buildDetailsHtml(entry)
    return {
        id: entry.id,
        action,
        dateStr,
        dateLabel: formatDateLabel(dateStr),
        time: formatTime(dateStr),
        typeLabel: getTypeLabel(action),
        icon,
        iconClass,
        detailsHtml: detailsHtml || '<span class="text-muted">—</span>',
        user: { id: user.id, name: user.name || 'System', avatar }
    }
}

function parseResponse(responseData) {
    let list = []
    let pagination = null
    const data = responseData.data
    if (data && typeof data === 'object') {
        if (Array.isArray(data.items)) {
            list = data.items
            pagination = data.pagination
        } else if (data.items && Array.isArray(data.items.data)) {
            list = data.items.data
            pagination = data.pagination
        } else if (Array.isArray(data.data)) {
            list = data.data
            pagination = responseData.meta || data.pagination
        } else if (Array.isArray(data)) {
            list = data
            pagination = responseData.meta
        }
    } else if (Array.isArray(responseData.data)) {
        list = responseData.data
        pagination = responseData.meta
    }
    return { list, pagination }
}

const groupedByDate = computed(() => {
    const groups = {}
    entries.value.forEach((item) => {
        const key = item.dateLabel
        if (!groups[key]) {
            groups[key] = {
                dateKey: key,
                dateLabel: key,
                iconClass: 'dot-default',
                items: []
            }
        }
        groups[key].items.push(item)
    })
    return Object.values(groups).sort((a, b) => {
        const dA = a.items[0]?.dateStr ? new Date(a.items[0].dateStr) : new Date(0)
        const dB = b.items[0]?.dateStr ? new Date(b.items[0].dateStr) : new Date(0)
        return dB - dA
    })
})

async function fetchHistory(page = 1, append = false) {
    const id = props.leadId
    if (!id) return
    try {
        if (append) loadingMore.value = true
        else loading.value = true
        const res = await api.get(`/leads/${id}/history`, {
            params: { page, per_page: perPage }
        })
        const { list, pagination } = parseResponse(res.data)
        const withoutView = list.filter((entry) => {
            const action = (entry.changes && entry.changes.action) ?? entry.action
            return action !== 'view' && action !== 'revert' && action !== 'created'
        })
        const transformed = withoutView.map(transformEntry)
        if (append) {
            entries.value = [...entries.value, ...transformed]
        } else {
            entries.value = transformed
        }
        if (pagination) {
            currentPage.value = parseInt(pagination.current_page) || page
            lastPage.value = parseInt(pagination.last_page) || 1
        }
    } catch (err) {
        console.error('Lead activity fetch error:', err)
        if (!append) entries.value = []
        $showNotification('Failed to load lead activity', 'error')
    } finally {
        loading.value = false
        loadingMore.value = false
    }
}

function loadMore() {
    if (!hasMore.value || loadingMore.value) return
    fetchHistory(currentPage.value + 1, true)
}

watch(
    () => props.leadId,
    (id) => {
        if (id) {
            currentPage.value = 1
            fetchHistory(1)
        } else {
            entries.value = []
        }
    }
)

onMounted(() => {
    if (props.leadId) fetchHistory(1)
})
</script>

<style scoped>
.lead-activity-timeline {
    border: none;
    background: transparent;
    padding: 0;
    box-shadow: none;
    border-radius: 0;
}

.modal-title,
.timeline-heading {
    font-size: 13px;
    font-weight: 700;
    color: var(--color-text-primary);
}

@media (max-width: 768px) {
    .lead-activity-timeline:not(.lead-activity-timeline--modern) {
        border: 1px solid #F3F3F3;
        background: #fff;
        padding: 1rem;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
}

.loading-state .spinner-border {
    width: 2rem;
    height: 2rem;
    border-width: 0.2em;
    color: var(--color-primary);
}

.empty-icon {
    font-size: 32px;
    color: #94A3B8;
    margin-bottom: 8px;
}

/* Timeline structure – compact */
.activity-timeline {
    position: relative;
    padding-left: 20px;
}

.activity-timeline::before {
    content: '';
    position: absolute;
    left: 8px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #E2E8F0;
    border-radius: 1px;
}

.timeline-date-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    position: relative;
}

.timeline-indicator-wrapper {
    position: absolute;
    left: -20px;
    width: 18px;
    height: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #fff;
    z-index: 1;
}

.timeline-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #94A3B8;
}

.timeline-dot.dot-default {
    background: #64748B;
}

.date-header-text {
    font-size: 11px;
    font-weight: 600;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}

.activity-cards-wrapper {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 14px;
}

.activity-card-item {
    display: flex;
    gap: 10px;
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    padding: 10px 12px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    position: relative;
}

.activity-card-item::before {
    content: '';
    position: absolute;
    left: -18px;
    top: 16px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #fff;
    border: 2px solid #E2E8F0;
    z-index: 1;
}

.activity-card-left {
    flex-shrink: 0;
}

.activity-type-icon {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.activity-type-icon.activity-icon-person .activity-icon-avatar {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.activity-type-icon-content {
    font-size: 14px;
    color: #fff;
}

.activity-type-icon.icon-dark-blue {
    background: #1e3a5f;
}

.activity-type-icon.icon-blue {
    background: #1e3a5f;
}

.activity-type-icon.icon-grey {
    background: #64748B;
}

.activity-type-icon.icon-orange {
    background: #F59E0B;
}

.activity-card-body {
    flex: 1;
    min-width: 0;
}

.activity-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 6px;
    margin-bottom: 6px;
}

.activity-type-label {
    font-size: 12px;
    font-weight: 600;
    color: #0B0736;
}

.activity-meta {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}

.activity-time {
    font-size: 11px;
    color: #64748B;
}

.activity-avatar {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    object-fit: cover;
}

.activity-avatar-placeholder {
    background: #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748B;
    font-size: 12px;
}

.activity-details {
    font-size: 11px;
    color: #475569;
    line-height: 1.4;
}

.activity-details :deep(.detail-stage),
.activity-details :deep(.detail-created),
.activity-details :deep(.detail-single) {
    margin-bottom: 2px;
}

.activity-details :deep(.detail-dot) {
    display: inline-block;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #1e3a5f;
    margin-right: 5px;
    vertical-align: middle;
}

.activity-details :deep(.detail-old) {
    color: #64748B;
}

.activity-details :deep(.detail-new) {
    color: #1e3a5f;
    font-weight: 500;
}

.activity-details :deep(.detail-arrow) {
    color: #94A3B8;
    margin: 0 3px;
}

.activity-details :deep(.detail-label) {
    color: #64748B;
    margin-right: 4px;
}

.btn-show-older {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: none;
    border: none;
    padding: 4px 0;
    font-size: 12px;
    color: #1e3a5f;
    cursor: pointer;
    transition: color 0.2s;
}

.btn-show-older:hover {
    color: #0f2744;
}

.btn-show-older iconify-icon {
    font-size: 16px;
}

.radius-12 {
    border-radius: 12px;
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

@media (max-width: 768px) {
    .lead-activity-timeline {
        margin-top: 8px !important;
        padding: 10px !important;
        border-radius: 14px !important;
        border: 1px solid var(--color-border, #e8e6ee);
        box-shadow: none !important;
    }

    .activity-timeline-header {
        margin-bottom: 8px !important;
        padding-bottom: 6px !important;
    }

    .activity-timeline-header .modal-title {
        font-size: 12px;
        font-weight: 700;
    }

    .activity-timeline {
        padding-left: 16px;
    }

    .date-header-text {
        font-size: 10px;
        letter-spacing: 0.04em;
    }

    /* —— Modern 3D mobile timeline —— */
    .lead-activity-timeline--modern {
        position: relative;
        margin-top: 10px !important;
        padding: 14px 12px 12px !important;
        border: 1px solid rgba(var(--color-primary-rgb), 0.14) !important;
        border-radius: 18px !important;
        background:
            radial-gradient(120% 80% at 0% 0%, rgba(var(--color-primary-rgb), 0.1) 0%, transparent 55%),
            linear-gradient(180deg, #ffffff 0%, #faf8fc 100%) !important;
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.9) inset,
            0 10px 28px rgba(var(--color-primary-rgb), 0.12),
            0 2px 6px rgba(15, 23, 42, 0.04) !important;
        overflow: hidden;
    }

    .lead-activity-timeline--modern::before {
        content: '';
        position: absolute;
        inset: 0 0 auto 0;
        height: 3px;
        background: var(--gradient-primary);
        opacity: 0.9;
    }

    .lead-activity-timeline--modern .activity-timeline-header {
        border-bottom: 0 !important;
        margin-bottom: 12px !important;
        padding-bottom: 0 !important;
    }

    .lead-activity-timeline--modern .activity-timeline-header .modal-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 800;
        letter-spacing: -0.01em;
        color: var(--color-text-primary, #171717);
    }

    .timeline-title-mark {
        width: 8px;
        height: 8px;
        border-radius: 3px;
        background: var(--gradient-primary);
        box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.16);
        transform: rotate(45deg);
        flex-shrink: 0;
    }

    .lead-activity-timeline--modern .activity-timeline {
        padding-left: 22px;
    }

    .lead-activity-timeline--modern .activity-timeline::before {
        left: 9px;
        width: 3px;
        background:
            linear-gradient(
                180deg,
                rgba(var(--color-primary-rgb), 0.55) 0%,
                rgba(var(--color-primary-rgb), 0.18) 45%,
                rgba(148, 163, 184, 0.35) 100%
            );
        box-shadow: 0 0 10px rgba(var(--color-primary-rgb), 0.28);
        border-radius: 999px;
    }

    .lead-activity-timeline--modern .timeline-indicator-wrapper {
        left: -22px;
        width: 22px;
        height: 22px;
        background: transparent;
    }

    .lead-activity-timeline--modern .timeline-dot {
        width: 14px;
        height: 14px;
        border: 3px solid #fff;
        background: var(--gradient-primary);
        box-shadow:
            0 0 0 2px rgba(var(--color-primary-rgb), 0.28),
            0 4px 10px rgba(var(--color-primary-rgb), 0.35);
    }

    .lead-activity-timeline--modern .date-header-text {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        color: var(--color-primary);
        text-shadow: 0 1px 0 rgba(255, 255, 255, 0.8);
    }

    .lead-activity-timeline--modern .activity-cards-wrapper {
        gap: 10px;
        margin-bottom: 16px;
    }

    .lead-activity-timeline--modern .activity-card-item {
        gap: 10px;
        padding: 11px 12px;
        border: 1px solid rgba(255, 255, 255, 0.7);
        border-radius: 14px;
        background:
            linear-gradient(145deg, #ffffff 0%, #f7f4fa 100%);
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.95) inset,
            0 8px 18px rgba(15, 23, 42, 0.07),
            0 2px 4px rgba(var(--color-primary-rgb), 0.06);
        transform: translateZ(0);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .lead-activity-timeline--modern .activity-card-item:active {
        transform: translateY(1px) scale(0.995);
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.9) inset,
            0 4px 10px rgba(15, 23, 42, 0.06);
    }

    .lead-activity-timeline--modern .activity-card-item::before {
        left: -20px;
        top: 18px;
        width: 10px;
        height: 10px;
        border: 2px solid #fff;
        background: #fff;
        box-shadow:
            0 0 0 2px rgba(var(--color-primary-rgb), 0.35),
            0 2px 6px rgba(var(--color-primary-rgb), 0.25);
    }

    .lead-activity-timeline--modern .activity-card-item--stage_changed {
        border-color: rgba(var(--color-primary-rgb), 0.22);
        background:
            linear-gradient(145deg, #ffffff 0%, rgba(var(--color-primary-rgb), 0.07) 100%);
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.95) inset,
            0 10px 22px rgba(var(--color-primary-rgb), 0.14),
            0 2px 4px rgba(15, 23, 42, 0.04);
    }

    .lead-activity-timeline--modern .activity-card-item--stage_changed::after {
        content: '';
        position: absolute;
        left: 0;
        top: 10px;
        bottom: 10px;
        width: 3px;
        border-radius: 0 4px 4px 0;
        background: var(--gradient-primary);
        box-shadow: 0 0 8px rgba(var(--color-primary-rgb), 0.35);
    }

    .lead-activity-timeline--modern .activity-card-item--updated {
        background:
            linear-gradient(145deg, #ffffff 0%, #f3f6fb 100%);
    }

    .lead-activity-timeline--modern .activity-type-icon {
        width: 32px;
        height: 32px;
        border-radius: 11px;
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.35) inset,
            0 6px 12px rgba(15, 23, 42, 0.18);
    }

    .lead-activity-timeline--modern .activity-type-icon.icon-dark-blue,
    .lead-activity-timeline--modern .activity-type-icon.icon-blue {
        background: var(--gradient-primary);
    }

    .lead-activity-timeline--modern .activity-type-icon.icon-grey {
        background:
            linear-gradient(145deg, #64748b 0%, #334155 100%);
    }

    .lead-activity-timeline--modern .activity-type-icon.icon-orange {
        background:
            linear-gradient(145deg, #fbbf24 0%, #d97706 100%);
    }

    .lead-activity-timeline--modern .activity-type-icon-content {
        font-size: 15px;
        filter: drop-shadow(0 1px 1px rgba(0, 0, 0, 0.2));
    }

    .lead-activity-timeline--modern .activity-type-label {
        font-size: 12px;
        font-weight: 800;
        color: var(--color-text-primary, #171717);
    }

    .lead-activity-timeline--modern .activity-time {
        font-size: 10px;
        font-weight: 700;
        color: #64748b;
    }

    .lead-activity-timeline--modern .activity-avatar,
    .lead-activity-timeline--modern .activity-avatar-placeholder {
        width: 24px;
        height: 24px;
        box-shadow:
            0 0 0 2px #fff,
            0 3px 8px rgba(15, 23, 42, 0.16);
    }

    .lead-activity-timeline--modern .activity-details {
        font-size: 11px;
        color: #475569;
    }

    .lead-activity-timeline--modern .activity-details :deep(.detail-dot) {
        background: var(--color-primary);
        box-shadow: 0 0 0 2px rgba(var(--color-primary-rgb), 0.18);
    }

    .lead-activity-timeline--modern .activity-details :deep(.detail-new) {
        color: var(--color-primary);
        font-weight: 700;
    }

    .lead-activity-timeline--modern .activity-details :deep(.detail-arrow) {
        color: var(--color-primary);
        font-weight: 800;
        opacity: 0.7;
    }

    .lead-activity-timeline--modern .btn-show-older {
        color: var(--color-primary);
        font-weight: 700;
        padding: 8px 12px;
        border-radius: 999px;
        background: rgba(var(--color-primary-rgb), 0.08);
        border: 1px solid rgba(var(--color-primary-rgb), 0.14);
        box-shadow: 0 4px 10px rgba(var(--color-primary-rgb), 0.1);
    }

    .lead-activity-timeline--modern .show-older-wrapper {
        border-top: 0 !important;
        display: flex;
        justify-content: center;
        padding-top: 4px !important;
    }
}
</style>

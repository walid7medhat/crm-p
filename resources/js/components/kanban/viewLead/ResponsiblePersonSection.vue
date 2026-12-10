<template>
    <div v-if="!shouldHideSection" class="responsible-card" :class="{ 'responsible-card--compact': compact }">
        <!-- Compact mobile card (Figma): tap opens existing Change Responsible Person flow -->
        <button
            v-if="compact"
            type="button"
            class="rp-compact"
            :disabled="isUpdatingPerson"
            :aria-label="`Responsible: ${lead?.responsible_person?.name || 'Unassigned'}. Change`"
            @click="openPersonModal"
        >
            <span class="rp-compact-kicker">
                <span>Responsible</span>
                <iconify-icon icon="lucide:refresh-cw" class="rp-compact-sync" aria-hidden="true" />
            </span>
            <span class="rp-compact-body">
                <img
                    v-if="lead?.responsible_person?.avatar"
                    :src="lead?.responsible_person?.avatar"
                    alt=""
                    class="rp-compact-avatar"
                />
                <span v-else class="rp-compact-avatar rp-compact-avatar--fallback" aria-hidden="true">
                    <iconify-icon icon="lucide:user"></iconify-icon>
                </span>
                <span class="rp-compact-copy min-w-0">
                    <span class="rp-compact-name">{{ lead?.responsible_person?.name || 'Unassigned' }}</span>
                    <span v-if="branchLabel" class="rp-compact-meta">({{ branchLabel }})</span>
                </span>
                <iconify-icon icon="lucide:chevron-down" class="rp-compact-caret" aria-hidden="true" />
            </span>
        </button>

        <div v-else class="info-group">
            <div
                ref="personHoverAnchor"
                class="rp-row person-hover-anchor"
                @mouseenter="openPersonHover"
                @mouseleave="closePersonHover"
            >
                <button type="button" class="rp-person" @click.stop="openPersonProfile(lead, 'responsible', $event)">
                    <img
                        v-if="personAvatar && !avatarBroken"
                        :src="personAvatar"
                        alt=""
                        class="rp-avatar"
                        @error="avatarBroken = true"
                    />
                    <!-- Missing or broken photo: initials, never a broken image. -->
                    <span v-else class="rp-avatar rp-avatar--fallback" aria-hidden="true">
                        <template v-if="personInitials">{{ personInitials }}</template>
                        <iconify-icon v-else icon="lucide:user"></iconify-icon>
                    </span>
                    <span class="rp-copy">
                        <span class="rp-kicker">Responsible</span>
                        <span class="rp-name">
                            <span class="rp-name-text" :class="{ 'rp-name-text--empty': !personName }">{{ personName || 'Unassigned' }}</span>
                            <span v-if="personRole" class="rp-role">{{ personRole }}</span>
                        </span>
                    </span>
                </button>
                <button
                    type="button"
                    class="rp-change"
                    :disabled="isUpdatingPerson"
                    @click="openPersonModal"
                >
                    <iconify-icon icon="lucide:arrow-left-right" aria-hidden="true" />
                    Change
                </button>
            </div>
            <div v-if="reportsToLabel || branchLabel" class="rp-meta">
                <span v-if="reportsToLabel" class="rp-meta-item">
                    <iconify-icon icon="lucide:network" aria-hidden="true" />
                    <span class="rp-meta-key">Reports to</span>
                    <b>{{ reportsToLabel }}</b>
                </span>
                <span v-if="branchLabel" class="rp-meta-item">
                    <iconify-icon icon="lucide:building-2" aria-hidden="true" />
                    <span class="rp-meta-key">Branch</span>
                    <b>{{ branchLabel }}</b>
                </span>
            </div>
            <Teleport to="body">
                <transition name="person-card-pop">
                    <div
                        v-if="showPersonCard"
                        class="person-hover-card"
                        :style="personCardStyle"
                        @mouseenter="openPersonHover"
                        @mouseleave="closePersonHover"
                        @click.stop="openPersonProfile(lead, 'responsible', $event)"
                    >
                        <div class="person-hover-head">
                            <img
                                v-if="lead?.responsible_person?.avatar"
                                :src="lead?.responsible_person?.avatar"
                                alt=""
                                class="person-hover-avatar"
                            />
                            <div v-else class="person-hover-avatar person-hover-avatar-fallback">
                                <iconify-icon icon="lucide:user"></iconify-icon>
                            </div>
                            <div class="person-hover-head-text">
                                <div class="person-hover-name">{{ lead?.responsible_person?.name || '—' }}</div>
                                <div class="person-hover-role">{{ lead?.responsible_person?.position || lead?.responsible_person?.role_name || 'Team Member' }}</div>
                            </div>
                        </div>
                        <div v-if="reportsToLabel" class="person-hover-line">
                            <span>Reports to</span>
                            <b>{{ reportsToLabel }}</b>
                        </div>
                        <div v-if="branchLabel" class="person-hover-line">
                            <span>Branch</span>
                            <b>{{ branchLabel }}</b>
                        </div>
                    </div>
                </transition>
            </Teleport>
        </div>

        <b-modal
            v-model="showPersonModal"
            title="Change Responsible"
            hide-footer
            size="sm"
            modal-class="person-modal"
            content-class="person-modal-sheet"
            :z-index="14500"
            @hidden="resetPersonModal"
        >
            <div class="person-modal-content">
                <div class="search-input-wrapper">
                    <iconify-icon icon="lucide:search" class="person-search-icon" aria-hidden="true" />
                    <b-form-input
                        v-model="personSearchQuery"
                        placeholder="Search name, phone, email"
                        class="person-search-input"
                    />
                </div>

                <div v-if="isLoadingPersons" class="person-loading">
                    <b-spinner small variant="primary" label="Loading..."></b-spinner>
                    <span>Loading…</span>
                </div>

                <div v-else class="person-list-scroll">
                    <button
                        v-for="user in filteredPersons"
                        :key="user.id"
                        type="button"
                        class="person-item"
                        :class="{
                            selected: selectedPersonId === user.id,
                            current: lead?.responsible_person?.id === user.id,
                        }"
                        @click="selectPerson(user)"
                    >
                        <img
                            :src="user.avatar || 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQz_em9Ua12dTx64KMpyFSdH1sbuA2Ud5BKxQ&s'"
                            class="person-item-avatar"
                            alt=""
                        />
                        <div class="person-item-info min-w-0">
                            <div class="person-item-name">
                                <span class="user-item-name">{{ user.name }}</span>
                                <span
                                    v-if="user.position || user.role_name"
                                    class="user-position-badge"
                                >{{ user.position || user.role_name }}</span>
                            </div>
                            <div
                                v-if="user.parent_name || user.branch_name"
                                class="user-item-meta-line"
                            >
                                <span v-if="user.parent_name" class="meta-value">{{ user.parent_name }}</span>
                                <span v-if="user.parent_name && user.branch_name" class="meta-divider">·</span>
                                <span v-if="user.branch_name" class="meta-value">{{ user.branch_name }}</span>
                            </div>
                        </div>
                        <div class="person-item-trail">
                            <span
                                v-if="lead?.responsible_person?.id === user.id"
                                class="current-badge"
                            >Current</span>
                            <span
                                v-if="selectedPersonId === user.id"
                                class="person-check"
                                aria-hidden="true"
                            >
                                <iconify-icon icon="lucide:check" />
                            </span>
                        </div>
                    </button>
                </div>

                <div v-if="personUpdateError" class="person-error">
                    <iconify-icon icon="lucide:alert-circle" />
                    <span>{{ personUpdateError }}</span>
                </div>

                <div class="modal-footer-custom">
                    <button
                        type="button"
                        class="person-btn person-btn--ghost"
                        :disabled="isUpdatingPerson"
                        @click="showPersonModal = false"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        class="person-btn person-btn--primary"
                        :disabled="!selectedPersonId || isUpdatingPerson || selectedPersonId === lead?.responsible_person?.id"
                        @click="updateResponsiblePerson"
                    >
                        <b-spinner v-if="isUpdatingPerson" small></b-spinner>
                        <span v-else>Update</span>
                    </button>
                </div>
            </div>
        </b-modal>
        
        <ProfilePopup 
        v-model="showProfilePopup"
        :user-id="profileUserId"
        @update:model-value="closeProfilePopup"
    />
    </div>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue'
import { BModal, BFormInput, BSpinner } from 'bootstrap-vue-3'
import api from '@/plugins/axios'
import ProfilePopup from '../shared/ProfilePopup.vue'

const props = defineProps({
    lead: Object,
    /** Compact floating card used in the mobile Lead View hero. */
    compact: {
        type: Boolean,
        default: false,
    },
})
const emit = defineEmits(['person-updated'])

// The modal paints first from a lightweight kanban-card seed (has stage_id, not the
// backend-computed hide_responsible_person — that only arrives after the full /leads/{id}
// fetch), so relying on hide_responsible_person alone flashed this section open for a beat
// before it disappeared. Mirror the backend rule (LeadResource::applyVisibilityRules — Lead
// Pool = stage_id 10 is admin/super_admin only) using data available from the first render.
const currentUser = (() => {
    try {
        return JSON.parse(localStorage.getItem('user') || 'null')
    } catch (error) {
        return null
    }
})()
const isAdminOrSuperAdmin = computed(() => {
    const roles = currentUser?.roles || []
    return roles.includes('super_admin') || roles.includes('admin') || roles.includes('branch_admin')
})
const isLeadPoolLead = computed(() => Number(props.lead?.stage_id) === 10)
const shouldHideSection = computed(() => {
    if (props.lead?.hide_responsible_person) return true
    return isLeadPoolLead.value && !isAdminOrSuperAdmin.value
})

function presentLabel(...values) {
    for (const value of values) {
        const text = String(value ?? '').trim()
        if (text && text.toLowerCase() !== 'not specified' && text !== '—') return text
    }
    return ''
}

const personName = computed(() => presentLabel(props.lead?.responsible_person?.name))
const personAvatar = computed(() => props.lead?.responsible_person?.avatar || '')
const personInitials = computed(() => personName.value
    .split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase())
// A photo that fails to load shows initials; reset when the person or photo changes.
const avatarBroken = ref(false)
watch(personAvatar, () => { avatarBroken.value = false })
const personRole = computed(() => presentLabel(props.lead?.responsible_person?.position, props.lead?.responsible_person?.role_name))
const reportsToLabel = computed(() => presentLabel(
    props.lead?.responsible_person?.parent_name,
    props.lead?.responsible_person?.admin_parent_name,
    props.lead?.responsible_person?.team_lead_name,
))
const branchLabel = computed(() => presentLabel(
    props.lead?.responsible_person?.office_name,
    props.lead?.responsible_person?.branch_name,
    props.lead?.lead_branch_source,
))

const showPersonModal = ref(false)
const isLoadingPersons = ref(false)
const isUpdatingPerson = ref(false)
const personSearchQuery = ref('')
const personsList = ref([])
const selectedPersonId = ref(null)
const personUpdateError = ref('')
const showPersonCard = ref(false)
const personHoverAnchor = ref(null)
const personCardStyle = ref({})
let personHoverTimer = null

function placePersonHover() {
    const el = personHoverAnchor.value
    if (!el) return
    const rect = el.getBoundingClientRect()
    const width = 188
    const height = 86
    const gap = 8
    let left = rect.left - width - gap
    let top = rect.top + Math.round((rect.height - height) / 2)
    if (left < 8) {
        left = Math.min(Math.max(8, rect.left), window.innerWidth - width - 8)
        top = rect.top - height - gap
    }
    if (top < 8) top = rect.bottom + gap
    left = Math.max(8, Math.min(left, window.innerWidth - width - 8))
    top = Math.max(8, Math.min(top, window.innerHeight - height - 8))
    personCardStyle.value = {
        position: 'fixed',
        top: `${Math.round(top)}px`,
        left: `${Math.round(left)}px`,
        width: `${width}px`,
        zIndex: 20000,
    }
}

function openPersonHover() {
    if (window.matchMedia('(hover: none)').matches) return
    if (personHoverTimer) clearTimeout(personHoverTimer)
    showPersonCard.value = true
    nextTick(() => placePersonHover())
}

function closePersonHover() {
    if (personHoverTimer) clearTimeout(personHoverTimer)
    personHoverTimer = setTimeout(() => {
        showPersonCard.value = false
    }, 90)
}



const showProfilePopup = ref(false)
const profileUserId = ref(null)
const profileTriggerType = ref(null)


const openPersonProfile = (task, type, event) => {
    if (event) event.stopPropagation()
    
    const person = type === 'assigned' ? task?.parent : task?.responsible_person
    if (!person?.id) return
    
    profileUserId.value = person.id
    profileTriggerType.value = type
    showProfilePopup.value = true
}


const filteredPersons = computed(() => personsList.value)

let personSearchTimer = null

const fetchAvailablePersons = async (search = '') => {
    isLoadingPersons.value = true
    personUpdateError.value = ''
    try {
        const params = { limit: 30 }
        const term = String(search || '').trim()
        if (term) params.search = term
        if (props.lead?.responsible_person?.id) params.selected_id = props.lead.responsible_person.id
        const response = await api.get('/available-responsible-persons', { params })
        personsList.value = response.data.data || response.data || []
    } catch (error) {
        personUpdateError.value = 'Failed to load persons list'
    } finally {
        isLoadingPersons.value = false
    }
}

watch(personSearchQuery, (value) => {
    clearTimeout(personSearchTimer)
    personSearchTimer = setTimeout(() => fetchAvailablePersons(value), 300)
})

const openPersonModal = () => {
    selectedPersonId.value = props.lead?.responsible_person?.id || null
    personSearchQuery.value = ''
    personUpdateError.value = ''
    fetchAvailablePersons()
    showPersonModal.value = true
}

const selectPerson = (person) => {
    selectedPersonId.value = person.id
}

const resetPersonModal = () => {
    selectedPersonId.value = null
    personSearchQuery.value = ''
    personsList.value = []
    personUpdateError.value = ''
}

const updateResponsiblePerson = async () => {
    if (!selectedPersonId.value) return
    isUpdatingPerson.value = true
    personUpdateError.value = ''
    try {
        await api.post(`/leads/${props.lead.id}/assign-responsible-person`, {
            responsible_person_id: selectedPersonId.value
        })
        const selectedPerson = personsList.value.find(p => p.id === selectedPersonId.value)
        emit('person-updated', {
            id: selectedPersonId.value,
            name: selectedPerson?.name,
            avatar: selectedPerson?.avatar,
            role_name: selectedPerson?.role_name,
            position: selectedPerson?.position || null,
            // "Reports To" = direct parent, "Branch" = office (getAvailableResponsiblePersons
            // already resolves branch_name from the office hierarchy, not employeeProfile).
            parent_name: selectedPerson?.parent_name,
            manager_name: selectedPerson?.parent_name,
            office_name: selectedPerson?.branch_name,
            branch_name: selectedPerson?.branch_name,
        })
        window.$showNotification?.('Responsible person updated successfully!', 'success')
        showPersonModal.value = false
    } catch (error) {
        personUpdateError.value = error.response?.data?.message || 'Failed to update responsible person'
        window.$showNotification?.(personUpdateError.value, 'error')
    } finally {
        isUpdatingPerson.value = false
    }
}
</script>

<style scoped>
.responsible-card {
  position: relative;
  margin-bottom: 8px;
  padding: 8px 10px;
  border: 1px solid #efe4f3;
  border-radius: 12px;
  background: #fff;
}

.responsible-card--compact {
  margin: 0;
  padding: 0;
  border: 0;
  background: transparent;
  box-shadow: none;
}

.rp-compact {
  display: flex;
  flex-direction: column;
  gap: 5px;
  width: 100%;
  min-width: 0;
  max-width: 100%;
  padding: 7px 9px 8px;
  border: 1px solid rgba(var(--color-primary-rgb), 0.18);
  border-radius: 12px;
  background:
    linear-gradient(180deg, rgba(var(--color-primary-rgb), 0.06) 0%, #fff 70%);
  box-shadow:
    0 0 0 3px rgba(var(--color-primary-rgb), 0.06),
    0 8px 18px rgba(var(--color-primary-rgb), 0.12);
  text-align: left;
  cursor: pointer;
}

.rp-compact:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.rp-compact-kicker {
  display: inline-flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  width: 100%;
  color: var(--color-primary);
  font-size: 8px;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  line-height: 1;
}

.rp-compact-sync {
  font-size: 10px;
  opacity: 0.85;
  flex-shrink: 0;
}

.rp-compact-body {
  display: flex;
  align-items: center;
  gap: 7px;
  min-width: 0;
  width: 100%;
}

.rp-compact-avatar {
  width: 24px;
  height: 24px;
  flex: 0 0 auto;
  border-radius: 999px;
  object-fit: cover;
}

.rp-compact-avatar--fallback {
  display: grid;
  place-items: center;
  background: rgba(var(--color-primary-rgb), 0.1);
  color: var(--color-primary);
  font-size: 12px;
}

.rp-compact-copy {
  display: flex;
  flex-direction: row;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 3px 5px;
  min-width: 0;
  flex: 1 1 auto;
}

.rp-compact-name {
  font-size: 11px;
  font-weight: 700;
  color: #1c1424;
  line-height: 1.2;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 100%;
}

.rp-compact-meta {
  font-size: 9px;
  font-weight: 600;
  color: #64748b;
  line-height: 1.2;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 100%;
}

.rp-compact-caret {
  flex: 0 0 auto;
  font-size: 14px;
  color: var(--color-primary);
}

.min-w-0 { min-width: 0; }

.responsible-card .info-group {
  position: relative;
}

/* Desktop card: one font (Montserrat, like the rest of the lead view), one size (12px).
   Weight and colour tell the parts apart. */
.responsible-card:not(.responsible-card--compact) {
  padding: 10px 12px;
  margin-bottom: 10px;
  border: 1px solid rgba(var(--color-primary-rgb), 0.14);
  border-radius: 12px;
  background: var(--color-surface, #fff);
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  font-family: 'Montserrat', sans-serif;
  font-size: 12px;
  line-height: 1.3;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.responsible-card:not(.responsible-card--compact):hover {
  border-color: rgba(var(--color-primary-rgb), 0.24);
  box-shadow: 0 4px 14px -8px rgba(var(--color-primary-rgb), 0.3);
}

.rp-row {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.rp-person {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  flex: 1 1 auto;
  padding: 0;
  border: 0;
  background: transparent;
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.rp-avatar {
  width: 32px;
  height: 32px;
  flex: 0 0 auto;
  border-radius: 999px;
  object-fit: cover;
  box-shadow: 0 0 0 2px #fff, 0 0 0 3px rgba(var(--color-primary-rgb), 0.2);
}

.rp-avatar--fallback {
  display: grid;
  place-items: center;
  background: rgba(var(--color-primary-rgb), 0.1);
  color: var(--color-primary);
  font-size: 12px;
  font-weight: 700;
}

.rp-avatar--fallback iconify-icon {
  font-size: 16px;
}

.rp-copy {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.rp-kicker {
  color: #8b8498;
  font-size: 12px;
  font-weight: 600;
}

.rp-name {
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
  font-size: 12px;
}

.rp-name-text {
  min-width: 0;
  color: #1c1424;
  font-weight: 700;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rp-name-text--empty {
  color: #94a3b8;
  font-weight: 600;
}

.rp-role {
  flex: 0 0 auto;
  padding: 1px 7px;
  border-radius: 999px;
  background: rgba(var(--color-primary-rgb), 0.08);
  color: var(--color-primary);
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.rp-change {
  flex: 0 0 auto;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 26px;
  padding: 0 10px;
  border: 1px solid rgba(var(--color-primary-rgb), 0.22);
  border-radius: 999px;
  background: #fff;
  color: var(--color-primary);
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.rp-change iconify-icon {
  font-size: 12px;
}

.rp-change:hover:not(:disabled) {
  background: var(--color-primary);
  border-color: var(--color-primary);
  color: #fff;
}

.rp-change:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.rp-change:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.rp-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 14px;
  margin-top: 8px;
  padding: 8px 0 0 42px;
  border-top: 1px solid rgba(var(--color-primary-rgb), 0.08);
  font-size: 12px;
}

.rp-meta-item {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  min-width: 0;
  max-width: 100%;
}

.rp-meta-item iconify-icon {
  flex: 0 0 auto;
  font-size: 12px;
  color: #a39bb0;
}

.rp-meta-key {
  color: #94a3b8;
  font-weight: 500;
}

.rp-meta-item b {
  min-width: 0;
  color: #334155;
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.info-section-title { font-size: 12px; font-weight: 700; color: var(--color-primary); }
.form-label-custom { font-size: 13px; font-weight: 500; color: #64748B; margin-bottom: 6px; }
.info-value { font-size: 14px; color: #1E293B; }
.avatar-wrapper { width: 48px; height: 48px; flex-shrink: 0; }
.avatar-md { width: 48px; height: 48px; object-fit: cover; }
.avatar-placeholder { width: 48px; height: 48px; border-radius: 50%; background: #F3F4F6; display: flex; align-items: center; justify-content: center; border: 1px solid #E5E7EB; }
.avatar-icon { font-size: 24px; color: #9CA3AF; }
.person-hover-anchor { position: relative; }
.person-hover-card {
    border-radius: 11px;
    border: 1px solid #eadff0;
    background: #fff;
    box-shadow: 0 12px 28px rgba(76, 29, 110, 0.16);
    padding: 8px 9px 7px;
    font-family: 'Montserrat', sans-serif;
    pointer-events: auto;
}
.person-hover-head { display: flex; align-items: center; gap: 7px; margin-bottom: 6px; min-width: 0; }
.person-hover-head-text { min-width: 0; }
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
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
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
.person-hover-line span { color: #94a3b8; font-weight: 600; flex-shrink: 0; }
.person-hover-line b {
    color: #1c1424;
    font-weight: 700;
    text-align: right;
    max-width: 108px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.person-card-pop-enter-active,
.person-card-pop-leave-active { transition: opacity 0.14s ease, transform 0.14s ease; }
.person-card-pop-enter-from,
.person-card-pop-leave-to { opacity: 0; transform: translateY(4px) scale(0.98); }
.edit-person-btn { text-decoration: none; color: var(--color-primary); font-size: 12px; font-weight: 500; display: flex; align-items: center; gap: 4px; }
.edit-icon { font-size: 14px; }
.person-modal-content {
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: transparent;
}

.search-input-wrapper {
    position: relative;
}

.person-search-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 13px;
    color: #94a3b8;
    pointer-events: none;
    z-index: 1;
}

.person-search-input {
    height: 34px;
    border-radius: 10px;
    border: 1px solid rgba(var(--color-primary-rgb), 0.14);
    font-size: 11px !important;
    padding: 0 10px 0 30px !important;
    background: #fff;
    box-shadow: none;
}

.person-search-input:focus {
    border-color: rgba(var(--color-primary-rgb), 0.35);
    box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.12);
}

.person-search-input::placeholder {
    font-size: 10px !important;
    color: #94a3b8;
}

.person-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 88px;
    font-size: 11px;
    color: #64748b;
}

.person-list-scroll {
    max-height: min(42vh, 280px);
    overflow-y: auto;
    padding: 4px;
    border: 1px solid rgba(var(--color-primary-rgb), 0.1);
    border-radius: 12px;
    background:
        linear-gradient(180deg, #ffffff 0%, #faf8fc 100%);
}

.person-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 7px 8px !important;
    margin: 0 0 4px;
    border: 1px solid transparent;
    border-radius: 10px;
    background: transparent;
    text-align: left;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease;
}

.person-item:last-child {
    margin-bottom: 0;
}

.person-item:hover,
.person-item:focus-visible {
    background: rgba(var(--color-primary-rgb), 0.05);
    border-color: rgba(var(--color-primary-rgb), 0.14);
    outline: none;
}

.person-item.selected {
    background: rgba(var(--color-primary-rgb), 0.08);
    border-color: rgba(var(--color-primary-rgb), 0.28);
}

.person-item.current:not(.selected) {
    background: #f8fafc;
}

.person-item-avatar {
    width: 28px;
    height: 28px;
    border-radius: 999px;
    object-fit: cover;
    flex: 0 0 auto;
}

.person-item-info {
    flex: 1 1 auto;
    min-width: 0;
}

.person-item-name {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 4px 6px;
    min-width: 0;
}

.user-item-name {
    font-weight: 650;
    font-size: 11px;
    line-height: 1.2;
    color: #171717;
    text-transform: capitalize;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.user-position-badge {
    background: rgba(15, 23, 42, 0.04);
    border: 1px solid #e2e8f0;
    color: #64748b;
    font-size: 9px;
    font-weight: 650;
    padding: 1px 6px;
    border-radius: 999px;
    line-height: 1.35;
}

.user-item-meta-line {
    margin-top: 2px;
    display: flex;
    align-items: center;
    gap: 4px;
    min-width: 0;
    font-size: 9px;
    color: #94a3b8;
}

.meta-value {
    font-weight: 500;
    color: #64748b;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.meta-divider {
    color: #cbd5e1;
}

.person-item-trail {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    flex: 0 0 auto;
}

.current-badge {
    background: #ecfdf5;
    border: 1px solid #bbf7d0;
    color: #166534;
    font-size: 9px;
    font-weight: 700;
    padding: 1px 6px;
    border-radius: 999px;
}

.person-check {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
    border-radius: 999px;
    background: var(--color-primary);
    color: #fff;
    font-size: 11px;
}

.person-error {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    padding: 7px 9px;
    border-radius: 10px;
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    font-size: 10px;
    line-height: 1.35;
}

.modal-footer-custom {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    border-top: 1px solid rgba(var(--color-primary-rgb), 0.1);
    padding-top: 10px;
}

.person-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 32px;
    padding: 0 14px;
    border-radius: 999px;
    border: 1px solid transparent;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.person-btn:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

.person-btn--ghost {
    background: #f1f5f9;
    border-color: #e2e8f0;
    color: #334155;
}

.person-btn--primary {
    background: var(--color-primary);
    color: #fff;
    min-width: 88px;
}

.min-w-0 {
    min-width: 0;
}
</style>

<style>
/* Teleported modal — above ViewLeadModal (12200) */
.modal.person-modal,
.person-modal.modal {
    z-index: 14500 !important;
}
.modal.person-modal .modal-backdrop,
.person-modal.modal .modal-backdrop {
    z-index: 1 !important;
}
.modal.person-modal .modal-dialog,
.person-modal.modal .modal-dialog {
    position: relative;
    z-index: 2 !important;
    max-width: 380px;
    margin: 1.25rem auto;
}

.person-modal .modal-content,
.person-modal-sheet {
    border: 1px solid rgba(var(--color-primary-rgb, 124, 58, 237), 0.14) !important;
    border-radius: 16px !important;
    box-shadow:
        0 1px 0 rgba(255, 255, 255, 0.95) inset,
        0 18px 40px rgba(15, 23, 42, 0.16) !important;
    overflow: hidden;
    background:
        radial-gradient(120% 80% at 100% 0%, rgba(var(--color-primary-rgb, 124, 58, 237), 0.08) 0%, transparent 55%),
        #fff !important;
}

.person-modal .modal-header {
    padding: 10px 12px !important;
    border-bottom: 1px solid rgba(var(--color-primary-rgb, 124, 58, 237), 0.08) !important;
    background: transparent !important;
}

.person-modal .modal-header h5.modal-title,
.person-modal .modal-title {
    font-size: 12px !important;
    font-weight: 800 !important;
    letter-spacing: 0.02em;
    color: #171717 !important;
    margin: 0 !important;
    line-height: 1.2 !important;
}

.person-modal .btn-close {
    width: 28px !important;
    height: 28px !important;
    border-radius: 999px !important;
    background-color: rgba(var(--color-primary-rgb, 124, 58, 237), 0.12) !important;
    opacity: 1 !important;
    transform: scale(0.78);
}

.person-modal .modal-body {
    padding: 10px 12px 12px !important;
    background: transparent !important;
}

@media (max-width: 768px) {
    .modal.person-modal .modal-dialog,
    .person-modal.modal .modal-dialog {
        max-width: calc(100vw - 28px);
        margin: 12vh auto 16px;
    }

    .person-modal .modal-content,
    .person-modal-sheet {
        border-radius: 18px !important;
    }

    .person-list-scroll {
        max-height: min(38vh, 240px) !important;
    }
}
</style>

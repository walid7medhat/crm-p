<template>
    <b-modal
        v-model="showSelectedFiltersModal"
        title="Selected filters"
        hide-footer
        body-class="p-4"
        header-class="border-0 pb-0"
    >
        <div class="selected-filters-list d-flex flex-column gap-2">
            <div
                v-for="f in activeFilters"
                :key="f.id"
                class="selected-filter-row d-flex align-items-center justify-content-between py-2 px-3 rounded"
            >
                <span class="text-dark">{{ f.label }}: {{ f.value }}</span>
                <iconify-icon icon="lucide:x" class="filter-remove-icon" @click="removeFilter(f)" />
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-3 pt-3 border-top">
            <b-button variant="outline-secondary" @click="showSelectedFiltersModal = false">Close</b-button>
            <b-button variant="primary" @click="showSelectedFiltersModal = false; showSearchModal = true">Edit search</b-button>
        </div>
    </b-modal>

    <b-modal
        v-model="showSettingsHub"
        hide-header
        hide-footer
        body-class="p-0"
        modal-class="settings-hub-bootstrap-modal"
        content-class="settings-hub-bootstrap-modal-content"
        size="xl"
        centered
    >
        <SettingsHub
            v-if="showSettingsHub"
            :initial-section="settingsHubInitialSection"
            @close="onSettingsHubClose"
        />
    </b-modal>

    <CreateLeadModal v-if="showCreateModal" v-model="showCreateModal" @lead-created="handleLeadCreated" />
    <CreateDealModal v-if="showCreateDealModal" v-model="showCreateDealModal" @deal-created="handleDealCreated" :deal-type="currentDealType" />
    <ViewDealModal
        v-if="showDealViewModal"
        v-model="showDealViewModal"
        :deal="dealViewPayload"
        :auto-edit-section="dealViewAutoEditSection"
        @deal-updated="onConvertedDealUpdated"
    />
    <AddStageModal v-if="showAddStageModal" v-model="showAddStageModal"   :stage-type="currentStageType"
        :deal-type="currentDealType"
        @stage-created="handleStageCreated" />
    <div
      class="kanban-main-wrapper kanban-content-area"
      :class="{
        'deal-figma-ui': isDealsView,
        'kanban-shell--mobile': kanbanIsMobile,
        'kanban-content-area--deals-list': isDealsView && isDealsListView,
      }"
    >
        <Deals
            v-if="isDealsView"
            ref="dealsRef"
            @deal-created="(deal) => dealsRef?.openDealModal?.(deal)"
        />
        <Leads
            v-else-if="isLeadsView"
            ref="leadsRef"
            @deal-created="handleDealCreatedFromLeads"
        />
        <LeadPool v-else-if="isLeadPoolView" ref="leadPoolRef" />
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick, provide, inject, defineAsyncComponent, h } from 'vue'
import KanbanBoardSkeleton from './KanbanBoardSkeleton.vue'
import BoardLoadingSkeleton from './BoardLoadingSkeleton.vue'
import { openDealView, useDealViewModal, dealUrlSyncedId, setDealQuery, clearDealQuery } from '@/composables/useDealViewModal.js'
import { readKanbanUrlFilter } from '@/utils/kanbanUrlFilter.js'

const addStage = '/assets/images/kanban/add-stage.svg'
import { BTabs, BTab, BFormInput, BDropdown, BDropdownItem, BModal, BButton } from 'bootstrap-vue-3'
import api from '@/plugins/axios'
import Swal from 'sweetalert2'
import { useRoute, useRouter } from 'vue-router'
import { markKanbanReady } from '@/composables/useKanbanReady.js'
import { prefetchLeadPool } from '@/composables/leadPoolPrefetch.js'
import { rememberCrmSection, CRM_SECTIONS, DEAL_TYPE_KEY } from '@/composables/useLayoutNavigation.js'

// Split board + modals into separate chunks so first open of Leads or Deals
// does not download/parse both boards (~800KB shared bundle before).
// Board-shaped placeholder while a board's code downloads (was a blank page before).
// Desktop gets the board-shaped placeholder (with its head bar, since the board's own head
// isn't loaded yet); mobile keeps the compact one.
const boardLoading = (label, variant) => ({
    setup() {
        const isMobile = inject('kanbanIsMobile', ref(false))
        return () => (isMobile.value
            ? h(KanbanBoardSkeleton, { label })
            : h(BoardLoadingSkeleton, { label, variant, showHead: true, headPills: variant === 'deal' ? 4 : 5 }))
    },
})
const Deals = defineAsyncComponent({
    loader: () => import('./deals/Deals.vue'),
    delay: 0,
    loadingComponent: boardLoading('Loading deals', 'deal'),
})
const Leads = defineAsyncComponent({
    loader: () => import('./leadList/leads.vue'),
    delay: 0,
    loadingComponent: boardLoading('Loading leads', 'lead'),
})
const LeadPool = defineAsyncComponent({
    loader: () => import('./leadList/LeadPool.vue'),
    delay: 0,
    loadingComponent: {
        template: '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-3 mb-0" style="color:#1e1b2e;font-weight:600">Loading Lead Pool…</p></div>',
    },
})
const CreateLeadModal = defineAsyncComponent(() => import('./createLead/CreateLeadModal.vue'))
const CreateDealModal = defineAsyncComponent(() => import('./deals/CreateDealModal.vue'))
const ViewDealModal = defineAsyncComponent(() => import('./deals/ViewDealModal.vue'))
const AddStageModal = defineAsyncComponent(() => import('./stage/AddStageModal.vue'))
const SettingsHub = defineAsyncComponent(() => import('./settings/SettingsHub.vue'))

const KANBAN_ACTIVE_TAB_KEY = 'kanban_active_tab'

// accountant: no Lead Pool tab (Converted-stage leads only).
function storedUserIsAccountant() {
    try {
        return !!JSON.parse(localStorage.getItem('user') || 'null')?.roles?.includes('accountant')
    } catch {
        return false
    }
}

// Lead Pool turned off for this agent (Lead Pool Settings page) → no Lead Pool tab.
function storedUserHasNoLeadPool() {
    try {
        return JSON.parse(localStorage.getItem('user') || 'null')?.lead_pool_enabled === false
    } catch {
        return false
    }
}

function readStoredKanbanTab() {
    try {
        const v = localStorage.getItem(KANBAN_ACTIVE_TAB_KEY)
        if (v === 'integration') return 'leads'
        if (v === 'lead-pool' && (storedUserIsAccountant() || storedUserHasNoLeadPool())) return 'leads'
        if (['deals', 'leads', 'lead-pool'].includes(v)) return v
    } catch {
        /* ignore */
    }
    return null
}

function persistKanbanTab(tabId) {
    try {
        localStorage.setItem(KANBAN_ACTIVE_TAB_KEY, tabId)
    } catch {
        /* ignore */
    }
}

const activeTab = ref(readStoredKanbanTab() ?? 'leads')
const showSearchModal = ref(false)
const showSelectedFiltersModal = ref(false)
const showSettingsHub = ref(false)
const showCreateModal = ref(false)
const showCreateDealModal = ref(false)
const showAddStageModal = ref(false)
const settingsHubInitialSection = ref(null)
const searchInputFocused = ref(false)
const leadsRef = ref(null)
const dealsRef = ref(null)
const exposeDealsRef = () => dealsRef.value;
const exposeLeadsRef = () => leadsRef.value;
const leadPoolRef = ref(null) 
const searchDropdownAnchorRef = ref(null)
const search = ref(null)
const searchDebounceTimer = ref(null)
const SEARCH_DEBOUNCE_MS = 400
// Read the breakpoint now, not in onMounted: starting at false painted the desktop board
// on phones for a moment before it switched to the mobile stage layout.
const kanbanIsMobile = ref(
    typeof window !== 'undefined' && window.matchMedia('(max-width: 768px)').matches
)
const route = useRoute()
const router = useRouter()
const { showDealViewModal, dealViewPayload, dealViewAutoEditSection } = useDealViewModal()

const DEAL_TYPES = ['primary', 'secondary', 'rental']

function resolveDealType(deal) {
    const raw = deal?.deal_type || deal?.type
    return DEAL_TYPES.includes(raw) ? raw : 'primary'
}

async function switchToDealsSection(createdDeal) {
    const dealType = resolveDealType(createdDeal)

    rememberCrmSection(CRM_SECTIONS.DEAL)
    persistKanbanTab('deals')
    try {
        localStorage.setItem(DEAL_TYPE_KEY, dealType)
    } catch {
        /* ignore */
    }

    activeTab.value = 'deals'

    if (route.path !== '/kanban_deal') {
        await router.push('/kanban_deal')
    }

    window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'deals' }))
    window.dispatchEvent(new CustomEvent('kanban-deal-type-change', { detail: dealType }))

    await nextTick()
    return dealType
}

const syncActiveTabWithRoute = () => {
    if (route.path === '/kanban_deal') {
        activeTab.value = 'deals'
        return
    }
    if (route.path === '/kanban') {
        const stored = readStoredKanbanTab()
        activeTab.value = stored === 'lead-pool' ? 'lead-pool' : 'leads'
    }
}

const isDealsView = computed(() => {
    if (route.path === '/kanban_deal') return true
    return route.path === '/kanban' && activeTab.value === 'deals'
})
// Keep shell layout in sync with Deals: kanban is the default for now.
const dealsBoardView = ref('kanban')
try {
    localStorage.setItem('kanban_deals_board_view', 'kanban')
} catch {
    /* ignore */
}
const isDealsListView = computed(() => isDealsView.value && dealsBoardView.value === 'list')
const onDealsBoardViewChange = (e) => {
    dealsBoardView.value = e?.detail === 'list' ? 'list' : 'kanban'
}
const isLeadsView = computed(() => route.path === '/kanban' && activeTab.value === 'leads')
const isLeadPoolView = computed(() => route.path === '/kanban' && activeTab.value === 'lead-pool')

watch(activeTab, (id) => {
    persistKanbanTab(id)
    window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: id }))
    if (id === 'lead-pool') {
        prefetchLeadPool()
        nextTick(() => markKanbanReady())
    }
}, { immediate: true })

watch(() => route.path, () => {
    syncActiveTabWithRoute()
}, { immediate: true })

function updateKanbanMobileBreakpoint() {
    kanbanIsMobile.value = typeof window !== 'undefined' && window.matchMedia('(max-width: 768px)').matches
}
const handleDealCreatedFromLeads = async (createdDeal) => {
    const dealType = await switchToDealsSection(createdDeal)
    const autoEditSection = dealType === 'rental' ? 'tenant_details' : 'buyer_details'

    // Open the deal modal immediately — waiting on the full deals board fetch
    // was delaying Buyer Details ("Loading form...") after lead conversion.
    await nextTick()
    await openDealView(createdDeal, { autoEditSection })

    const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
    if (dealsComponent?.fetchDeals) {
        dealsComponent.fetchDeals(true).catch((e) => {
            console.warn('Deals board refresh after conversion failed', e)
        })
    }
}

function onConvertedDealUpdated() {
    const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
    dealsComponent?.fetchDeals?.(true)
}

async function onKanbanOpenConvertedDeal(event) {
    const deal = event?.detail
    if (!deal) return
    const dealType = await switchToDealsSection(deal)
    const autoEditSection = dealType === 'rental' ? 'tenant_details' : 'buyer_details'
    await openDealView(deal, { autoEditSection })
}

// ================= Shareable deal links (?deal=ID) =================
// A URL with ?deal=ID (shared link, notification, page reload) opens that deal: switch to
// the deals board on the deal's type tab, then open it in view mode. A ?deal the page
// wrote itself when a popup opened (dealUrlSyncedId) is skipped.
async function openDealFromUrl() {
    const id = Number(route.query.deal)
    if (!Number.isFinite(id) || id <= 0) return
    if (id === dealUrlSyncedId.value) return
    if (showDealViewModal.value) return
    dealUrlSyncedId.value = id

    let deal = { id }
    try {
        const res = await api.get(`/deals/${id}`)
        const full = res.data?.data ?? res.data
        if (full && typeof full === 'object') deal = { ...full, id }
    } catch (error) {
        clearDealQuery(router, route)
        Swal.fire({
            icon: 'warning',
            title: 'Deal not available',
            text: error?.response?.status === 403
                ? 'You do not have access to this deal.'
                : 'This deal could not be found.',
        })
        return
    }

    // Board on the right tab; keep ?deal in the URL while switching to /kanban_deal.
    const dealType = resolveDealType(deal)
    rememberCrmSection(CRM_SECTIONS.DEAL)
    persistKanbanTab('deals')
    try {
        localStorage.setItem(DEAL_TYPE_KEY, dealType)
    } catch {
        /* ignore */
    }
    activeTab.value = 'deals'
    if (route.path !== '/kanban_deal') {
        await router.replace({ path: '/kanban_deal', query: { ...route.query, deal: String(id) } })
    }
    window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'deals' }))
    window.dispatchEvent(new CustomEvent('kanban-deal-type-change', { detail: dealType }))

    await nextTick()
    await openDealView(deal, { autoEditSection: false })
}

watch(() => route.query.deal, () => {
    openDealFromUrl()
})

// ================= Filtered links (?filter=…, e.g. from the home dashboard) =================
// See utils/kanbanUrlFilter.js. Switch to the right board / deal type, wait until that
// board component is ready (it loads async — a search sent earlier was lost), apply the
// query, tell the navbar so its filter chips show, and drop ?filter from the URL.
let pendingUrlFilter = null

function tryApplyPendingUrlFilter() {
    const pending = pendingUrlFilter
    if (!pending) return
    const target = pending.board === 'deals' ? dealsRef.value : leadsRef.value
    const component = Array.isArray(target) ? target[0] : target
    const ready = pending.board === 'deals'
        ? typeof component?.fetchDeals === 'function'
        : typeof component?.fetchLeads === 'function'
    if (!ready) return // the leadsRef / dealsRef watcher below retries once it mounts

    pendingUrlFilter = null
    // Short wait after the board mounts: lets its first load and any tab / deal-type
    // announcements from the navbar finish, so nothing reloads it unfiltered afterwards.
    setTimeout(() => {
        const payload = { query: pending.query, activeFilters: pending.chips }
        if (pending.board === 'deals') {
            onDealSearch(payload)
        } else {
            onLeadSearch(payload)
        }
        window.dispatchEvent(new CustomEvent('kanban-url-filter-applied', {
            detail: { board: pending.board, query: pending.query, activeFilters: pending.chips },
        }))
    }, 300)
}

async function applyUrlFilter() {
    const parsed = readKanbanUrlFilter(route)
    if (!parsed) return

    const query = { ...route.query }
    delete query.filter
    router.replace({ query }).catch(() => {})

    if (parsed.board === 'deals') {
        rememberCrmSection(CRM_SECTIONS.DEAL)
        persistKanbanTab('deals')
        if (parsed.dealType) {
            try {
                localStorage.setItem(DEAL_TYPE_KEY, parsed.dealType)
            } catch {
                /* ignore */
            }
        }
        activeTab.value = 'deals'
        window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'deals' }))
        if (parsed.dealType) {
            window.dispatchEvent(new CustomEvent('kanban-deal-type-change', { detail: parsed.dealType }))
        }
    } else {
        persistKanbanTab('leads')
        activeTab.value = 'leads'
        window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: 'leads' }))
    }

    // A tab change makes the navbar reset the search — let that finish first so it
    // can't wipe the filter we're about to apply.
    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 60))

    pendingUrlFilter = parsed
    tryApplyPendingUrlFilter()
}

watch([leadsRef, dealsRef], () => {
    tryApplyPendingUrlFilter()
})

watch(() => route.query.filter, (value) => {
    if (value) applyUrlFilter()
})

// The shared popup (converted deals, links, notifications) keeps ?deal in step too.
watch(showDealViewModal, (isOpen) => {
    if (isOpen && dealViewPayload.value?.id) {
        setDealQuery(router, route, dealViewPayload.value.id)
    } else if (!isOpen) {
        clearDealQuery(router, route)
    }
})
provide('kanbanIsMobile', kanbanIsMobile)
provide('kanbanOpenCreateLead', () => {
    if (storedUserIsAccountant()) return // accountant: no lead creation
    activeTab.value = 'leads'
    showCreateModal.value = true
})

const echoListeners = ref([])
const pollingInterval = ref(null)

const tabs = computed(() => {
    const baseTabs = [
        { id: 'leads', name: 'Leads', hasChevron: false },
        { id: 'deals', name: 'Deals', hasChevron: false },
            { id: 'lead-pool', name: 'Lead Pool', hasChevron: false } 
        // { id: 'inventory', name: 'Inventory', hasChevron: true },
        // { id: 'costumers', name: 'Costumers', hasChevron: true },
        // { id: 'analytics', name: 'Analytics', hasChevron: false }
    ]

    if (user.value?.roles?.includes('accountant') || user.value?.lead_pool_enabled === false) {
        return baseTabs.filter((t) => t.id !== 'lead-pool')
    }
    return baseTabs
})
const currentStageType = computed(() => {
    return activeTab.value === 'deals' ? 'deal' : 'lead'
})

const currentDealType = computed(() => {
    if (activeTab.value === 'deals') {
      
        if (dealsRef.value) {
            const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
            return dealsComponent?.currentDealType || 'primary'
        }
    }
    return null
})



const activeTabName = computed(() => {
    return tabs.value.find(t => t.id === activeTab.value)?.name || ''
})

const searchInputPlaceholder = computed(() => {
    if (activeTab.value === 'deals') return 'Search deals'
    return 'Search'
})
// Get user from storage (same pattern as header/index.vue)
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

// Applied search params (from search modal, not from URL)
const appliedSearchParams = ref(null)

// Check if user is admin or super_admin (same pattern as header/index.vue)
const isSuperAdmin = computed(() => {
    if (!user.value) return false
    
    const isAdminUser = user.value.roles?.includes('super_admin') || user.value.roles?.includes('admin') 
    
    return isAdminUser
})
const hasCreateStagePermission = computed(() => {
    if (!user.value) return false
    
    return user.value.permissions?.includes('stages-create')
})
function applySearchToApi() {
    const base = lastQuery.value && Object.keys(lastQuery.value).length ? { ...lastQuery.value } : {}
    const term = (search.value || '').trim()
    const query = term ? { ...base, search: term } : base
    if (activeTab.value === 'deals') {
        if (!dealsRef.value) return
        const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
        if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
            dealsComponent.fetchDeals(true, Object.keys(query).length ? query : null)
        }
        return
    }
    if (!leadsRef.value) return
    const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
    if (leadsComponent && typeof leadsComponent.fetchLeads === 'function') {
        leadsComponent.fetchLeads(true, Object.keys(query).length ? query : null)
    }
}

watch(search, () => {
    if (searchDebounceTimer.value) {
        clearTimeout(searchDebounceTimer.value)
        searchDebounceTimer.value = null
    }
    searchDebounceTimer.value = setTimeout(() => {
        searchDebounceTimer.value = null
        applySearchToApi()
    }, SEARCH_DEBOUNCE_MS)
})

watch(showSearchModal, (isOpen) => {
    if (!isOpen) {
        if (searchBlurTimeout) clearTimeout(searchBlurTimeout)
        searchInputFocused.value = false
    }
})

function onDocumentClick(e) {
    if (!showSearchModal.value) return
    if (e.target.closest && e.target.closest('.modal')) return
    const el = searchDropdownAnchorRef.value
    if (el && !el.contains(e.target)) {
        showSearchModal.value = false
    }
}
const onKanbanTabChangeEvent = (e) => {
    activeTab.value = e.detail
}

const onKanbanCreateNewEvent = (e) => {
    const tab = e.detail
    if (tab === 'deals') {
        showCreateDealModal.value = true
    } else if (tab === 'integration') {
        settingsHubInitialSection.value = 'integrations'
        showSettingsHub.value = true
    } else if (!storedUserIsAccountant()) {
        showCreateModal.value = true
    }
}

const onKanbanLeadSearchEvent = (e) => {
    onLeadSearch(e.detail)
}

const onKanbanDealSearchEvent = (e) => {
    onDealSearch(e.detail)
}

const setupKanbanListeners = () => {
    window.addEventListener('kanban-tab-change', onKanbanTabChangeEvent)
    window.addEventListener('kanban-create-new', onKanbanCreateNewEvent)
    window.addEventListener('kanban-lead-search', onKanbanLeadSearchEvent)
    window.addEventListener('kanban-lead-search-update', onKanbanLeadSearchEvent)
    window.addEventListener('kanban-deal-search', onKanbanDealSearchEvent)
    window.addEventListener('kanban-deals-board-view', onDealsBoardViewChange)
}


// The stored user is written at login only — re-check Lead Pool access (Lead Pool Settings
// page) so turning it on/off for an agent takes effect on the next page load.
async function syncLeadPoolAccess() {
    try {
        const { fetchLeadPoolAssignmentStatus } = await import('@/composables/leadPoolAssignmentStatus.js')
        const status = await fetchLeadPoolAssignmentStatus()
        const enabled = status?.enabled
        if (typeof enabled !== 'boolean' || !user.value) return
        if (user.value.lead_pool_enabled === enabled) return

        user.value = { ...user.value, lead_pool_enabled: enabled }
        try {
            const stored = JSON.parse(localStorage.getItem('user') || 'null')
            if (stored) {
                stored.lead_pool_enabled = enabled
                localStorage.setItem('user', JSON.stringify(stored))
            }
        } catch {
            /* ignore */
        }
        if (!enabled && activeTab.value === 'lead-pool') {
            activeTab.value = 'leads'
        }
        window.dispatchEvent(new CustomEvent('lead-pool-access-changed', { detail: enabled }))
    } catch {
        /* ignore — the server still enforces access */
    }
}

onMounted(() => {
       setupKanbanListeners()
    syncLeadPoolAccess()
    if (activeTab.value === 'integration') {
        activeTab.value = 'leads'
    }
    syncActiveTabWithRoute()
    window.dispatchEvent(new CustomEvent('kanban-tab-change', { detail: activeTab.value }))
    updateKanbanMobileBreakpoint()
    window.addEventListener('resize', updateKanbanMobileBreakpoint)
    window.addEventListener('echo-ready', onEchoReady)
    setTimeout(() => {
        initializeStageUpdates()
    }, 1000)
    document.addEventListener('click', onDocumentClick)
    // Opened straight from a shared deal link / reload with ?deal=ID.
    openDealFromUrl()
    // Opened from a filtered link (?filter=…, e.g. home dashboard numbers).
    applyUrlFilter()
   window.addEventListener('kanban-open-settings', onKanbanOpenSettings)
      // Refs declared on components inside a v-for are arrays in Vue 3 — unwrap so
      // external callers (navbar search handlers) get the actual component instance.
      window.__kanbanDealsRef = () => Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value;
    window.__kanbanLeadsRef = () => Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value;
    
    window.addEventListener('kanban-leads-board-refresh', onKanbanLeadsBoardRefresh);
    window.addEventListener('kanban-open-converted-deal', onKanbanOpenConvertedDeal);

    // Open Settings System when navigated from dashboard (or elsewhere) gear icon
    try {
        const raw = sessionStorage.getItem('open_settings_hub')
        if (raw) {
            sessionStorage.removeItem('open_settings_hub')
            const parsed = JSON.parse(raw)
            settingsHubInitialSection.value = parsed?.section ?? null
            nextTick(() => {
                showSettingsHub.value = true
            })
        }
    } catch {
        /* ignore */
    }

})

async function onKanbanLeadsBoardRefresh() {
    try {
        const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
        if (leadsComponent && typeof leadsComponent.fetchLeads === 'function') {
            await leadsComponent.fetchLeads(true, null)
        }
        const poolComponent = Array.isArray(leadPoolRef.value) ? leadPoolRef.value[0] : leadPoolRef.value
        if (poolComponent && typeof poolComponent.fetchLeadPool === 'function') {
            await poolComponent.fetchLeadPool()
        }
    } catch (error) {
        console.error('Error refreshing leads board after pool assign:', error)
    }
}

// في Kanban.vue
watch(activeTab, async (newTab, oldTab) => {
    // Clear any lingering search state when moving between lead-side tabs so each tab
    // shows its own data instead of whatever the other tab filtered to.
    const movedAmongLeadTabs =
        (newTab === 'leads' || newTab === 'lead-pool') &&
        (oldTab === 'leads' || oldTab === 'lead-pool') &&
        newTab !== oldTab

    if (movedAmongLeadTabs) {
        activeFilter.value = null
        activeFilters.value = []
        lastQuery.value = null
    }

    if (newTab === 'lead-pool') {
        await nextTick()
        try {
            const poolComponent = Array.isArray(leadPoolRef.value) ? leadPoolRef.value[0] : leadPoolRef.value
            if (typeof poolComponent?.setQuery === 'function') {
                poolComponent.setQuery({})
            }
        } catch (error) {
            console.error('Error loading lead pool:', error)
        }
    }

    if (newTab === 'leads' && leadsRef.value) {
        try {
            // Re-fetch the leads board so switching back from lead-pool surfaces fresh data
            // (lead-pool searches don't touch the leads component, and the cached page can
            // look empty if the user expected the unfiltered list to come back).
            const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
            if (leadsComponent && typeof leadsComponent.fetchLeads === 'function') {
                await leadsComponent.fetchLeads(true, null)
            }
        } catch (error) {
            console.error('Error reloading leads board:', error)
        }
    }
})
watch(
    () => route.path,
    () => {
        syncActiveTabWithRoute()
    },
)

onUnmounted(() => {
    window.removeEventListener('resize', updateKanbanMobileBreakpoint)
    window.removeEventListener('echo-ready', onEchoReady)
    document.removeEventListener('click', onDocumentClick)
    if (searchDebounceTimer.value) {
        clearTimeout(searchDebounceTimer.value)
        searchDebounceTimer.value = null
    }
    cleanup()
    window.removeEventListener('kanban-tab-change', onKanbanTabChangeEvent)
    window.removeEventListener('kanban-create-new', onKanbanCreateNewEvent)
    window.removeEventListener('kanban-lead-search', onKanbanLeadSearchEvent)
    window.removeEventListener('kanban-lead-search-update', onKanbanLeadSearchEvent)
    window.removeEventListener('kanban-deal-search', onKanbanDealSearchEvent)
    window.removeEventListener('kanban-deals-board-view', onDealsBoardViewChange)
      window.removeEventListener('kanban-open-settings', onKanbanOpenSettings)
      window.removeEventListener('kanban-open-converted-deal', onKanbanOpenConvertedDeal)
        delete window.__kanbanDealsRef;
    delete window.__kanbanLeadsRef;

})

const onEchoReady = () => {
    initializeStageUpdates()
}

// Initialize real-time updates for stages
const initializeStageUpdates = () => {
    if (echoListeners.value.length > 0) {
        return
    }

    const user = JSON.parse(localStorage.getItem('user'))
    if (!user || !window.Echo) {
        console.log('❌ Real-time stage updates not available, using polling...')
        startPolling()
        return
    }

    stopPolling()

    console.log('🔔 Kanban: Initializing real-time stage updates for user:', user.id)

    try {
        const listener = window.Echo.private(`user.${user.id}`)
            .listen('.stage.updated', (event) => {
                console.log('🎉 Kanban: Stage update received:', event)
                handleStageUpdate(event)
            })
            .error((error) => {
                console.error('❌ Echo error for stages:', error)
                startPolling()
            })

        echoListeners.value.push(listener)
    } catch (error) {
        console.error('❌ Failed to initialize Echo for stages:', error)
        startPolling()
    }
}
const openSearchModal = () => {
    showSearchModal.value = true
    searchInputFocused.value = true
    // Focus on input after modal opens
    nextTick(() => {
        const searchInput = document.querySelector('.search-input')
        if (searchInput) {
            searchInput.focus()
        }
    })
}

const handleStageUpdate = (event) => {
    console.log('📊 Handling stage update:', event.action_type)
    
    // Only refresh if it's a structural change (created/deleted/reordered)
    // For updates, the real-time lead updates will handle individual lead changes
    if (event.action_type === 'created' || event.action_type === 'deleted' || event.action_type === 'reordered') {
        if (leadsRef.value && typeof leadsRef.value.fetchLeads === 'function') {
            const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
            if (leadsComponent) {
                // Immediate execution for real-time events
                leadsComponent.fetchLeads(true)
            }
        }
    }
    
    showStageNotification(event)
}

const showStageNotification = (event) => {
    const stageData = event.stage?.data || event.stage
    const stageName = stageData?.name || 'Unknown Stage'
    const userName = event.user_name || 'Someone'

    let title = ''
    let icon = 'info'

    switch (event.action_type) {
        case 'created':
            title = `📝 New Stage: ${stageName}`
            icon = 'success'
            break
        case 'updated':
            title = `✏️ ${userName} updated stage: ${stageName}`
            icon = 'info'
            break
        case 'deleted':
            title = `🗑️ ${userName} deleted stage: ${stageName}`
            icon = 'error'
            break
        case 'reordered':
            title = `🔄 ${userName} reordered stages`
            icon = 'info'
            break
        default:
            title = `📊 Stage updated: ${stageName}`
    }

    const text = event.message || 'Stage has been updated'
    const message = text ? `${title}\n${text}` : title
    // Defer so SweetAlert2 never runs in same turn as Bootstrap modal focus (avoids stack overflow)
    setTimeout(() => {
        if (window.$showNotification) {
            window.$showNotification(message, icon)
        }
    }, 200)
}

const stopPolling = () => {
    if (pollingInterval.value) {
        clearInterval(pollingInterval.value)
        pollingInterval.value = null
    }
}

const startPolling = () => {
    // Only start polling if not already polling
    if (pollingInterval.value) {
        return
    }
    
    console.log('🔄 Kanban: Starting polling for stages every 30 seconds')
    pollingInterval.value = setInterval(() => {
        // Fallback only (live push unavailable). Hidden tabs skip — no one is looking.
        if (document.visibilityState === 'hidden') return
        if (leadsRef.value && typeof leadsRef.value.fetchLeads === 'function') {
            const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
            if (leadsComponent) {
                leadsComponent.fetchLeads()
            }
        }
    }, 30000)
}

const cleanup = () => {
    echoListeners.value.forEach(listener => {
        if (listener && typeof listener.stopListening === 'function') {
            listener.stopListening('.stage.updated')
        }
    })
    echoListeners.value = []

    if (pollingInterval.value) {
        clearInterval(pollingInterval.value)
        pollingInterval.value = null
    }
}

const defaultFilter = { id: 'leads-in-progress', label: 'Leads In Progress' }
// const activeFilter = ref({ ...defaultFilter })
const activeFilter = ref(null)
const activeFilters = ref([])
const lastQuery = ref(null)


const dropLinkedQueryKeys = (query, queryKey) => {
    if (!query || !queryKey) return
    delete query[queryKey]

    if (queryKey === 'created_at') {
        delete query.created_from
        delete query.created_to
        return
    }
    if (queryKey === 'end_date') {
        delete query.from_date
        delete query.to_date
        return
    }
    if (queryKey === 'assigned_at') {
                delete query.assigned_from
                delete query.assigned_to
                return
            }

    if (queryKey === 'office_branch') {
        delete query.lead_branch_source
        return
    }

    if (queryKey === 'source') {
        delete query.source_website
        return
    }

    if (queryKey === 'budget_from' || queryKey === 'budget_to') {
        delete query.budget_from
        delete query.budget_to
    }
}

const hasAnySearchCriteria = computed(() => {
    const hasTextSearch = search.value != null && String(search.value).trim() !== ''
    const hasPills = Array.isArray(activeFilters.value) && activeFilters.value.length > 0
    const hasQuery = !!(lastQuery.value && Object.keys(lastQuery.value).length)
    return hasTextSearch || hasPills || hasQuery
})

/**
 * Text debounce lives upstream (LeadSearchModal / navbar ~350ms).
 * Always route immediately here so we do not stack a second 350ms timer in leads.vue.
 * In-flight fingerprint dedupe in leads.vue coalesces duplicate watcher emits.
 */
// في Kanban.vue، أضف console.log للتتبع
const onLeadSearch = (payload) => {
    console.log('📥 Kanban.onLeadSearch received:', payload)

    // Resolve the active component to forward the search to.
    // - 'leads' tab → leadsRef (kanban board)
    // - 'lead-pool' tab → leadPoolRef (paginated grid)
    const routeToActiveLeadComponent = (query, { force = false } = {}) => {
        if (activeTab.value === 'lead-pool') {
            const poolComponent = Array.isArray(leadPoolRef.value) ? leadPoolRef.value[0] : leadPoolRef.value
            if (poolComponent && typeof poolComponent.setQuery === 'function') {
                poolComponent.setQuery(query && typeof query === 'object' ? query : {})
            }
            return
        }
        if (leadsRef.value) {
            const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
            if (leadsComponent && typeof leadsComponent.fetchLeads === 'function') {
                leadsComponent.fetchLeads(true, query || null, { force: !!force })
            }
        }
    }

    if (payload === null || payload?.query === null) {
        activeFilter.value = null
        activeFilters.value = []
        lastQuery.value = null
        routeToActiveLeadComponent(null, { force: true })
        return
    }
    const query = payload?.query !== undefined ? payload.query : payload
    const force = !!payload?.force

    const pill = payload?.activePill
    if (pill) {
        activeFilter.value = { id: pill.id, label: pill.label }
    } else if (!activeFilter.value) {
        activeFilter.value = { ...defaultFilter }
    }
    activeFilters.value = Array.isArray(payload?.activeFilters) ? payload.activeFilters : []
    lastQuery.value = query && Object.keys(query).length ? { ...query } : null
    routeToActiveLeadComponent(query, { force })
}

const onDealSearch = (payload) => {
    if (payload === null || payload?.query === null) {
        activeFilter.value = null
        activeFilters.value = []
        lastQuery.value = null
        if (dealsRef.value) {
            const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
            if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
                dealsComponent.fetchDeals(true, null)
            }
        }
        return
    }

    const query = payload?.query !== undefined ? payload.query : payload
    activeFilters.value = Array.isArray(payload?.activeFilters) ? payload.activeFilters : []
    lastQuery.value = query && Object.keys(query).length ? { ...query } : null

    if (dealsRef.value) {
        const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
        if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
            dealsComponent.fetchDeals(true, query || null)
        }
    }
}

const visibleFilterPills = computed(() => {
    const list = activeFilters.value || []
    return list.slice(0, 2)
})

const moreFiltersCount = computed(() => {
    const n = (activeFilters.value || []).length - 2
    return n > 0 ? n : 0
})

const removeFilter = (f) => {
    if (!lastQuery.value) return
    const nextQuery = { ...lastQuery.value }
    dropLinkedQueryKeys(nextQuery, f.queryKey)

    activeFilters.value = activeFilters.value.filter(x => x.id !== f.id)
    lastQuery.value = Object.keys(nextQuery).length ? nextQuery : null
    if (!Object.keys(nextQuery).length) {
        activeFilter.value = null
        activeFilters.value = []
        lastQuery.value = null
        search.value = ''
    }

    if (activeTab.value === 'deals') {
        if (dealsRef.value) {
            const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
            if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
                dealsComponent.fetchDeals(true, Object.keys(nextQuery).length ? nextQuery : null)
            }
        }
        return
    }
    if (leadsRef.value) {
        const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
        if (leadsComponent && typeof leadsComponent.fetchLeads === 'function') {
            leadsComponent.fetchLeads(true, Object.keys(nextQuery).length ? nextQuery : null)
        }
    }
}

const clearMoreFilters = () => {
    const list = activeFilters.value || []
    if (list.length <= 2) return
    const keep = list.slice(0, 2)
    const remove = list.slice(2)
    const nextQuery = lastQuery.value ? { ...lastQuery.value } : {}

    remove.forEach(f => {
        dropLinkedQueryKeys(nextQuery, f.queryKey)
    })

    activeFilters.value = keep
    lastQuery.value = Object.keys(nextQuery).length ? nextQuery : null
    if (!Object.keys(nextQuery).length) {
        activeFilter.value = null
        activeFilters.value = []
        lastQuery.value = null
        search.value = ''
    }
    if (activeTab.value === 'deals') {
        if (dealsRef.value) {
            const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
            if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
                dealsComponent.fetchDeals(true, Object.keys(nextQuery).length ? nextQuery : null)
            }
        }
        return
    }
    if (leadsRef.value) {
        const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
        if (leadsComponent && typeof leadsComponent.fetchLeads === 'function') {
            leadsComponent.fetchLeads(true, Object.keys(nextQuery).length ? nextQuery : null)
        }
    }
}
const clearSearchFilter = () => {
    activeFilter.value = null
    activeFilters.value = []
    lastQuery.value = null
    search.value = ''
        showSearchModal.value = false

    if (activeTab.value === 'deals') {
        if (dealsRef.value) {
            const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
            if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
                dealsComponent.fetchDeals(true, null)
            }
        }
        return
    }
    onLeadSearch(null)
}

let searchBlurTimeout = null
function onSearchFocus() {
    if (searchBlurTimeout) {
        clearTimeout(searchBlurTimeout)
        searchBlurTimeout = null
    }
    searchInputFocused.value = true
    showSearchModal.value = true
}
function onSearchBlur() {
    searchBlurTimeout = setTimeout(() => {
        searchInputFocused.value = false
        searchBlurTimeout = null
    }, 200)
}

const handleCreateNew = () => {
    if (activeTab.value === 'deals') {
        showCreateDealModal.value = true
    } else if (!storedUserIsAccountant()) {
        showCreateModal.value = true
    }
}

function onKanbanOpenSettings(event) {
    const section = event?.detail?.section ?? null
    settingsHubInitialSection.value = section
    showSettingsHub.value = true
}

function onSettingsHubClose() {
    showSettingsHub.value = false
    settingsHubInitialSection.value = null
}

const handleDealCreated = (payload) => {
    if (window.$showNotification) {
        setTimeout(() => window.$showNotification('Deal created successfully!', 'success'), 200)
    }
}

const handleLeadCreated = async (lead) => {
    console.log('🎯 handleLeadCreated triggered', lead)

    // Wait for DOM to update
    await nextTick()

    // Insert the new lead into the board locally — no full refetch/refresh.
    // Soft-merged duplicates leave their columns via auto_merged_lead_ids meta.
    // Pusher will also deliver a 'created' event for other viewers, but
    // handleNewLead() dedupes by id so this is safe either way.
    const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
    if (leadsComponent && typeof leadsComponent.applyAutoMergeVisibility === 'function') {
        leadsComponent.applyAutoMergeVisibility({
            auto_merged_lead_ids: lead?.auto_merged_lead_ids || [],
            auto_merge_primary_id: lead?.auto_merge_primary_id,
            auto_merge_primary_stage_id: lead?.auto_merge_primary_stage_id,
        }, lead)
    }
    if (leadsComponent && lead?.id && typeof leadsComponent.handleNewLead === 'function') {
        leadsComponent.handleNewLead(lead)
    } else if (leadsComponent && typeof leadsComponent.fetchLeads === 'function') {
        // Fallback if the created lead payload is missing for any reason
        await leadsComponent.fetchLeads(true)
    }

    // Created "into" Converted: the lead was saved in the first stage; pick the deal type
    // now — the conversion moves it to Converted (cancel/failure leaves it where it is).
    if (lead?.pending_conversion && lead?.id) {
        if (typeof leadsComponent?.openConvertLeadModal === 'function') {
            leadsComponent.openConvertLeadModal(lead, { dealName: lead.deal_name || '' })
        } else {
            Swal.fire({
                icon: 'info',
                title: 'Lead created',
                text: 'Move it to Converted on the Leads board to create its deal.',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4000,
            })
        }
    }
}

const handleStageCreated = async (stageData) => {
    console.log('🎯 handleStageCreated triggered')
    console.log('New stage created:', stageData)
    
    // التحقق من نوع المرحلة
    const stageType = stageData?.stage_type || currentStageType.value
    
    console.log('Stage type:', stageType)
    
    if (stageType === 'deal') {
        // تحديث Deals
        if (dealsRef.value) {
            const dealsComponent = Array.isArray(dealsRef.value) ? dealsRef.value[0] : dealsRef.value
            
            if (dealsComponent && typeof dealsComponent.fetchDeals === 'function') {
                console.log('✅ Calling fetchDeals after stage creation')
                await dealsComponent.fetchDeals(true)
            } else {
                console.log('⚠️ fetchDeals method not found on deals component')
            }
        } else {
            console.log('⚠️ dealsRef is not available')
        }
    } else {
        // تحديث Leads (السلوك الافتراضي)
        if (leadsRef.value) {
            const leadsComponent = Array.isArray(leadsRef.value) ? leadsRef.value[0] : leadsRef.value
            
            if (leadsComponent && typeof leadsComponent.fetchLeads === 'function') {
                console.log('✅ Calling fetchLeads after stage creation')
                await leadsComponent.fetchLeads(true)
            }
        }
    }
    
    $showNotification('Stage created successfully!', 'success')
}

// Notification helper – always use global deferred to avoid SweetAlert2 stack overflow
const $showNotification = (message, type = 'info') => {
    if (window.$showNotification) {
        window.$showNotification(message, type)
    } else {
        console.log(`${type}: ${message}`)
    }
}
</script>

<style scoped>
.kanban-main-wrapper {
    flex: 1 1 auto;
    min-height: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    background-color: transparent !important;
    border-radius: 16px;
}
:deep(.nav-tabs){
    display: none;
}
:deep(.kanban-tabs-container),
:deep(.kanban-tabs-container .nav),
:deep(.kanban-tabs-container > .nav-tabs) {
    border-bottom: none !important;
    box-shadow: none !important;
}
/* Bootstrap Tabs Customization – tighter section spacing and left/right */
:deep(.kanban-tabs-container > .nav-tabs) {
    background: transparent;
    height: 56px;
    flex-shrink: 0;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: nowrap;
}

:deep(.kanban-tabs-container .nav-item) {
    height: 100%;
    display: flex;
    align-items: center;
    margin-bottom: 0; /* Override bootstrap default */
}

:deep(.kanban-tabs-container .nav-link) {
    border: none !important;
    border-bottom: none !important;
    background: transparent !important;
    padding: 10px 14px !important;
    height: 100%;
    display: flex;
    align-items: center;
    border-radius: 0;
    position: relative;
    margin-bottom: 0 !important;
    text-decoration: none;
    color: #fff;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
    font-size: 15px;
    font-weight: 600;
    transition: all 0.2s ease;
}

:deep(.kanban-tabs-container .nav-link:hover) {
    color: #fff;
}

:deep(.kanban-tabs-container .nav-link.active) {
    color: #fff !important;
    font-weight: 700;
}

:deep(.kanban-tabs-container .nav-link .active-indicator) {
    display: none;
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 3px;
    background: #F2994A;
    border-radius: 4px 4px 4px 4px;
}

:deep(.kanban-tabs-container .nav-link.active .active-indicator) {
    display: block;
}

.kanban-content-area {
    flex-grow: 1;
    padding: 0;
    overflow: visible;
    background: transparent;
}

/* The list sizes itself to the viewport (DealListView fitToViewport), so these wrappers
   just wrap it. A forced viewport min-height here made the list overflow below the fold
   (rows clipped, no scroll, bottom pager cut off). */
.kanban-content-area--deals-list {
    flex: 0 0 auto;
    min-height: 0;
    height: auto;
    overflow: hidden !important;
    display: flex;
    flex-direction: column;
    padding-bottom: 0 !important;
}

.kanban-content-area--deals-list :deep(.deals-tab-content--list) {
    flex: 0 0 auto;
    min-height: 0;
    height: auto;
    max-height: none;
    padding-bottom: 0;
}
.btn-create-new-icon {
    color: #ffffff;
    opacity: 0.95;
}

.btn-create-new {
     border-radius: 999px;
    padding: 4px 14px;
    min-height: 30px;
    background: var(--gradient-primary);
    border: 1px solid var(--color-primary-hover);
    box-shadow: 0 2px 6px rgba(var(--color-primary-rgb), 0.45);
    transition: all 0.2s ease;
}

.btn-create-new:hover {
   background: var(--gradient-primary-hover);
    border-color: var(--color-primary-active);
}

.action-icon-btn {
 background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.55) !important;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    transition: all 0.2s ease;
    color: rgba(255, 255, 255, 0.95);
}

.action-icon-btn:hover {
    background: rgba(255, 255, 255, 0.22);
    border-color: rgba(255, 255, 255, 0.7) !important;
    color: #fff;
}

.action-icon-btn:focus {
    outline: none !important;
    box-shadow: none !important;
}

:deep(.action-icon-btn-dropdown .action-icon-btn) {
        color: rgba(255, 255, 255, 0.95) !important;
}

.radius-circle {
    border-radius: 50%;
}

.btn-create-new-text {
    font-style: Medium;
    font-size: 14px;
    font-weight: 600;
    color: #ffffff;
    margin: 2px;
}

/* Utility Classes */
.text-warning-600 {
    color: rgba(255, 255, 255, 0.9) !important;
}

.text-s {
    font-size: 12px;
}
.more-options-wrapper {
    margin-right: 28px;
}

/* Search Input Styles */
.search-area-column {
    align-items: flex-end;
}

.lead-search-dropdown-outer {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 6px;
    z-index: 1050;
    width: 1140px;
    max-width: calc(100vw - 32px);
}

.search-wrapper {
    background: rgba(255, 255, 255, 0.95);
  border: 1px solid #e5e7eb;
    border-radius: 999px;
    height: 36px;
    min-height: 36px;
    gap: 8px;
    padding: 4px 12px 4px 10px;
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    width: max-content;
    max-width: 560px;
    min-width: 460px;
  box-shadow: 0 6px 18px rgba(2, 6, 23, 0.06);
    transition: max-width 0.35s cubic-bezier(0.25, 0.1, 0.25, 1), min-width 0.35s cubic-bezier(0.25, 0.1, 0.25, 1);
    cursor: text;
}

.search-wrapper-focused,
.search-wrapper-tall {
    max-width: 600px;
    min-width: 480px;
    height: 36px;
    min-height: 36px;
    padding: 4px 12px 4px 10px;
    border-radius: 999px;
  box-shadow: 0 8px 20px rgba(2, 6, 23, 0.08);
}

.search-wrapper-expanded {
    max-width: 900px;
    min-width: 300px;
}

.search-filters-pills {
    flex: 1 1 0;
    min-width: 0;
    gap: 6px 8px;
    flex-wrap: nowrap;
    overflow: hidden;
}

.search-tag-more {
    flex-shrink: 0;
}

.search-tag-more-text {
    cursor: pointer;
    user-select: none;
}

.selected-filter-row {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
}

.filter-remove-icon {
    font-size: 16px;
    color: #64748B;
    cursor: pointer;
}

.filter-remove-icon:hover {
    color: #1E293B;
}

.search-tag {
    background: rgba(59, 130, 246, 0.45);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 999px;
    padding: 5px 12px;
    font-size: 13px;
    font-weight: 500;
    color: #fff;
    white-space: nowrap;
    width: fit-content;
}

.close-tag-icon {
    font-size: 12px;
    cursor: pointer;
    color: rgba(255, 255, 255, 0.9);
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    width: 18px;
    height: 18px;
    padding: 2px;
    display: flex;
    align-items: center;
    justify-content: center;
}


.search-input-container {
    color: #1e293b;
    height: 26px;
    min-height: 26px;
    display: flex;
    align-items: center;
    flex: 1 1 auto;
    min-width: 80px;
    width: 100%;
    max-width: 160px;
    transition: min-width 0.35s cubic-bezier(0.25, 0.1, 0.25, 1), max-width 0.35s cubic-bezier(0.25, 0.1, 0.25, 1);
}

.search-wrapper-focused,
.search-wrapper-tall {
    max-width: 560px;
    min-width: 280px;
    height: 36px;
    min-height: 36px;
    padding: 4px 12px 4px 10px;
    border-radius: 999px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.search-wrapper-focused .search-input-container-tall,
.search-wrapper-tall .search-input-container-tall {
    min-width: 540px;
    max-width: 100%;
}

.search-magnify-icon {
    color: #64748b;
    font-size: 18px;
    flex-shrink: 0;
    margin-right: 4px;
}
.search-plus-icon {
    font-size: 18px;
    color: #64748b;
    margin-right: 6px;
    margin-bottom: 0;
    flex-shrink: 0;
}

.search-input,
.search-input:focus,
:deep(.search-input-container input),
:deep(.search-input-container input:focus) {
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
    background: transparent !important;
    color: #1e293b !important;
}
.search-input {
    width: 100%;
    font-size: 14px;
    font-weight: 500;
    color: #1e293b !important;
    padding: 0 4px !important;
    height: 100% !important;
    min-height: 26px;
    display: flex;
    align-items: center;
    caret-color: #1e293b;
}

.search-input-container-tall .search-input {
    min-height: 26px;
    font-size: 14px;
}

.search-input::placeholder {
    color: #94A3B8;
    font-size: 14px;
}

.clear-search-icon {
    color: #64748b;
    font-size: 18px;
    cursor: pointer;
    margin-right: 4px;
    flex-shrink: 0;
    min-width: 18px;
    min-height: 18px;
}

/* Dropdown Styles */
:deep(.action-icon-btn-dropdown) {
    background: transparent !important;
    border: none !important;
    padding: 0 !important;
    box-shadow: none !important;
    color: inherit !important;
}

:deep(.action-icon-btn-dropdown:hover),
:deep(.action-icon-btn-dropdown:focus),
:deep(.action-icon-btn-dropdown:active),
:deep(.action-icon-btn-dropdown.show) {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    color: inherit !important;
}

:deep(.action-icon-btn-dropdown::after) {
    display: none !important;
}

:deep(.stage-dropdown-menu) {
    background: rgba(255, 255, 255, 0.95);
    -webkit-backdrop-filter: blur(12px);
  backdrop-filter: blur(12px);
  border: 1px solid #e5e7eb;
    border-radius: 12px;
  box-shadow: 0 10px 24px rgba(2, 6, 23, 0.08);
    padding: 8px;
    min-width: 220px;
    margin-top: 8px !important;
}

:deep(.dropdown-item-custom) {
    display: flex !important;
    align-items: center;
    gap: 12px;
    padding: 8px 12px !important;
    border-radius: 10px;
    transition: all 0.2s;
    border: none !important;
    background: transparent !important;
}

:deep(.dropdown-item-custom:hover) {
    background: #F8FAFC !important;
}

:deep(.dropdown-item-custom .dropdown-icon) {
    font-size: 18px;
    color: #666666;
    vertical-align: middle !important;
    margin-right: 10px;
}

/* Mobile shell (active route: kanban_deal.vue) */
.kanban-shell--mobile.kanban-main-wrapper {
    min-height: calc(100dvh - 56px);
    border-radius: 0;
    margin: 0 -4px;
}

/* Mobile deal list: the min-height above would stretch the wrapper past the list. */
.kanban-shell--mobile.kanban-content-area--deals-list {
    min-height: 0;
}

.kanban-shell--mobile :deep(.kanban-tabs-container > .nav-tabs) {
    flex-wrap: wrap;
    padding: 8px 8px 0;
    gap: 8px;
}

.kanban-shell--mobile :deep(.header-actions) {
    width: 100%;
    flex-wrap: nowrap;
    justify-content: flex-start !important;
    margin-left: 0 !important;
    margin-top: 0;
    padding: 0 4px 8px;
    gap: 8px !important;
}

.kanban-shell--mobile .search-area-column {
    display: flex !important;
    flex: 1 1 auto;
    width: 100%;
    align-items: stretch !important;
}

.kanban-shell--mobile .search-wrapper {
    width: 100%;
    max-width: none !important;
    min-width: 0 !important;
    border-radius: 20px !important;
    min-height: 44px;
    padding: 7px 12px;
    border: 1px solid #e8edf5 !important;
    box-shadow: none !important;
}

.kanban-shell--mobile .search-input-container {
    max-width: none !important;
    min-width: 0 !important;
}

.kanban-shell--mobile .search-plus-icon {
    display: none !important;
}

.kanban-shell--mobile .search-input {
    font-size: 14px !important;
    font-weight: 500;
}

.kanban-shell--mobile .search-input::placeholder {
    color: #94a3b8 !important;
    font-size: 14px !important;
}

.kanban-shell--mobile .btn-create-new,
.kanban-shell--mobile .more-options-wrapper {
    display: none !important;
}
</style>

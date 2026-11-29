<template>
  <div id="app">
    <MaintenanceScreen v-if="shouldBlockUi" />
    <template v-if="!shouldBlockUi">
    <button
      v-if="impersonatorUser"
      type="button"
      class="impersonation-pill"
      :title="`Signed in as this account — originally ${impersonatorUser.name}`"
      @click="returnToSuperAdmin"
    >
      <iconify-icon icon="lucide:user-round-cog" width="16" height="16" />
      <span>{{ impersonatorUser.roles?.includes('super_admin') ? 'Return to Super Admin' : 'Return to my account' }}</span>
    </button>
    <NavProgressBar :show="isNavigating" />
    <LoginWelcomeSplash v-if="showLayout" />
    <AppLoader :show="isAppLoading" label="Loading" @hidden="onLoaderHidden" />
    <BirthdayCelebrationLayer :enabled="showLayout && !isAppLoading" />
    <SystemCampaignPopup v-if="showLayout" />
    <ShortcutDock v-if="showLayout && !isAppLoading">
      <ChatFloatingButton
        v-if="canUseChat"
        :show="!chatOpen"
        :chat-open="chatOpen"
        @open="openChatInbox"
      />
    </ShortcutDock>
    <DailyEdgeLayer v-if="showLayout && !isAppLoading" />
    <SalesActionCenter v-if="showLayout && !isAppLoading && canUseNextActions && shellExtrasReady" />
    <MatchQuickPanel v-if="showLayout && !isAppLoading && canUseNextActions && shellExtrasReady" />
    <UserAnimationPlayer v-if="showLayout && !isAppLoading" />
    <MobilePushToggle v-if="showLayout" auto-only />
    <Header v-if="showLayout" />
    <main :class="showLayout ? 'dashboard-main' : 'auth-page-main'">
      <Navbar v-if="showLayout" />
      <div
        :class="[
          showLayout ? 'dashboard-main-router' : '',
          { 'dashboard-main-router--loading': isAppLoading && showLayout },
          { 'dashboard-main-router--home': showLayout && isDashboardHome },
        ]"
      >
        <router-view />
      </div>
      <Footer v-if="showLayout" />
    </main>
    <ChatPopup
      v-if="canUseChat"
      :show="chatOpen"
      :start-with-agent="chatAgent"
      :start-with-listing-id="chatListingId"
      :start-with-context="chatContext"
      @close="closeChat"
    />
    <ViewLeadModal
      v-if="showLayout"
      v-model="showLeadViewModal"
      :leadId="leadViewModalId"
      :initialLead="leadViewModalSeed"
      :disableStageChange="leadViewModalDisableStageChange"
      :openSection="leadViewOpenSection"
      :z-index="12200"
      @update:leadId="(v) => { leadViewModalId = v }"
      @lead-updated="notifyLeadViewUpdated"
    />
    <MatchAlertToast v-if="showLayout && !isAppLoading" />
    <!-- Mount even while the app loader is visible so mobile PWA does not miss Echo/push cards. -->
    <DealConvertedPremiumCard v-if="showLayout" />
    <LiveWatchOnlineAlert v-if="showLayout && !isAppLoading" />
    <ForeignAccessAlert v-if="showLayout && !isAppLoading" />
    <OfferPdfHost v-if="offerPdfJobs.length" />
    <PropertyCompareDock v-if="showLayout && !isAppLoading" />
    <PropertyDetailsModal v-if="showLayout" />
    <ProjectDetailsModal v-if="showLayout" />
    <SmartSearchDialog v-if="showLayout && isDashboardHome" />
    </template>
  </div>
</template>

<script>
import { computed, ref, onMounted, onUnmounted, watch, defineAsyncComponent } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { startLocationTracking, stopLocationTracking } from '@/composables/useLocationTracking'
import { startLiveWatchClient, stopLiveWatchClient } from '@/composables/useLiveWatchClient'
import Header from './components/layout/header/index.vue'
import Navbar from './components/layout/navbar/index.vue'
import Footer from './components/layout/footer/index.vue'
import ChatFloatingButton from './components/chat/ChatFloatingButton.vue'
import AppLoader from './components/layout/AppLoader.vue'
import NavProgressBar from './components/layout/NavProgressBar.vue'
// Off the first-paint bundle: these mount (hidden) right after the shell renders, so
// their chunks download in parallel with the page's own API calls instead of
// blocking the first paint on a cold/incognito load.
const ChatPopup = defineAsyncComponent(() => import('./components/chat/ChatPopup.vue'))
const BirthdayCelebrationLayer = defineAsyncComponent(() => import('./components/layout/BirthdayCelebrationLayer.vue'))
const LoginWelcomeSplash = defineAsyncComponent(() => import('./components/layout/LoginWelcomeSplash.vue'))
const MobilePushToggle = defineAsyncComponent(() => import('./components/layout/MobilePushToggle.vue'))
const PropertyDetailsModal = defineAsyncComponent(() => import('./components/listings/PropertyDetailsModal.vue'))
const PropertyCompareDock = defineAsyncComponent(() => import('./components/listings/PropertyCompareDock.vue'))
const ProjectDetailsModal = defineAsyncComponent(() => import('./components/projects/ProjectDetailsModal.vue'))
// Same module preloadLeadViewModal() warms; it mounts with the shell (hidden), so the
// chunk is fetched straight after first paint — long before the first card click.
const ViewLeadModal = defineAsyncComponent(() => import('./components/kanban/viewLead/ViewLeadModal.vue'))
const SystemCampaignPopup = defineAsyncComponent(() => import('./components/layout/SystemCampaignPopup.vue'))
const DailyEdgeLayer = defineAsyncComponent(() => import('./components/daily-motivation/DailyEdgeLayer.vue'))
const SalesActionCenter = defineAsyncComponent(() => import('./components/sales-action/SalesActionCenter.vue'))
const UserAnimationPlayer = defineAsyncComponent(() => import('./components/animation/UserAnimationPlayer.vue'))
const SmartSearchDialog = defineAsyncComponent(() => import('./components/search/SmartSearchDialog.vue'))
const MatchAlertToast = defineAsyncComponent(() => import('./components/matches/MatchAlertToast.vue'))
const DealConvertedPremiumCard = defineAsyncComponent(() => import('./components/notifications/DealConvertedPremiumCard.vue'))
const LiveWatchOnlineAlert = defineAsyncComponent(() => import('./components/live-watch/LiveWatchOnlineAlert.vue'))
const ForeignAccessAlert = defineAsyncComponent(() => import('./components/foreign-access/ForeignAccessAlert.vue'))
const MatchQuickPanel = defineAsyncComponent(() => import('./components/matches/MatchQuickPanel.vue'))
// Loaded only while a Send offer is building its PDF (pulls in BlogOne's offer generator).
const OfferPdfHost = defineAsyncComponent(() => import('./components/matches/OfferPdfHost.vue'))
import { offerPdfJobs } from './composables/useOfferPdf.js'
import { useAppLoader } from './composables/useAppLoader.js'
import { useNavProgress } from './composables/useNavProgress.js'
import { resetSidebarLayout } from './composables/useSidebar.js'
import { useBackground } from './composables/useBackground.js'
import ShortcutDock from './components/layout/ShortcutDock.vue'
import { canUseNextActions } from './composables/useSalesActionCenter.js'
import { chatPanelOpen, claimShortcutPanel } from './composables/useShortcutPanels.js'
import { useLeadViewModal, initLeadViewModal, checkUrlForLead, preloadLeadViewModal } from './composables/useLeadViewModal.js'
import {
  catchUpDealConvertedCard,
  consumePendingDealConvertedCard,
  hydrateDealConvertedFromUrl,
  showDealConvertedPremiumCard,
  startDealConvertedResumeWatch,
} from './composables/useDealConvertedCard.js'
import { useImpersonation } from './composables/useImpersonation.js'
import MaintenanceScreen from './components/maintenance/MaintenanceScreen.vue'
import { useMaintenanceMode } from './composables/useMaintenanceMode.js'
import {
  isLeadBoardPriorityHeld,
  waitForLeadBoardPriority,
} from './composables/leadBoardPriority.js'

export default {
  name: 'App',
  components: {
    AppLoader,
    NavProgressBar,
    LoginWelcomeSplash,
    BirthdayCelebrationLayer,
    MaintenanceScreen,
    SystemCampaignPopup,
    DailyEdgeLayer,
    SalesActionCenter,
    ShortcutDock,
    UserAnimationPlayer,
    MobilePushToggle,
    PropertyDetailsModal,
    PropertyCompareDock,
    ProjectDetailsModal,
    SmartSearchDialog,
    MatchAlertToast,
    DealConvertedPremiumCard,
    LiveWatchOnlineAlert,
    ForeignAccessAlert,
    MatchQuickPanel,
    OfferPdfHost,
    Header,
    Navbar,
    Footer,
    ChatPopup,
    ChatFloatingButton,
    ViewLeadModal,
  },
  setup() {
    const route = useRoute()
    const router = useRouter()
    // Gives openLeadView()/closeLeadView() (used app-wide, e.g. LeadPool.vue) access to
    // the router so their own ?lead= URL sync actually runs instead of silently no-op'ing.
    initLeadViewModal(router, route)
    const { isAppLoading, onLoaderHidden } = useAppLoader()
    const { isNavigating } = useNavProgress()
    const { loadFromCache: loadBackgroundFromCache } = useBackground()
    const {
      showLeadViewModal,
      leadViewModalId,
      leadViewModalSeed,
      leadViewModalDisableStageChange,
      leadViewOpenSection,
      openLeadView,
      notifyLeadViewUpdated,
    } = useLeadViewModal()
    const { impersonatorUser, returnToSuperAdmin } = useImpersonation()
    const { shouldBlockUi } = useMaintenanceMode()
    const showLayout = computed(() => route.meta.layout !== false)
    const isDashboardHome = computed(() => !!route.meta?.dashboardHome)
    const chatOpen = chatPanelOpen
    const chatAgent = ref(null)
    const chatListingId = ref(null)
    const chatContext = ref(null)
    // SAC / MatchQuickPanel hit /sales-action-center (~6s). Defer on Kanban until the
    // board priority hold clears so they do not compete with stages-with-leads / lead open.
    const shellExtrasReady = ref(route.path !== '/kanban')
    let shellExtrasTimer = null
    async function scheduleShellExtras() {
      if (shellExtrasTimer) {
        clearTimeout(shellExtrasTimer)
        shellExtrasTimer = null
      }
      if (route.path !== '/kanban') {
        shellExtrasReady.value = true
        return
      }
      shellExtrasReady.value = false
      if (isLeadBoardPriorityHeld()) {
        await waitForLeadBoardPriority()
      }
      if (route.path !== '/kanban') {
        shellExtrasReady.value = true
        return
      }
      const arm = () => {
        if (route.path === '/kanban') shellExtrasReady.value = true
      }
      if (typeof requestIdleCallback === 'function') {
        requestIdleCallback(arm, { timeout: 2500 })
      } else {
        shellExtrasTimer = setTimeout(arm, 1200)
      }
    }
    const canUseChat = computed(() => {
      try {
        const raw = localStorage.getItem('user')
        if (!raw) return false
        const u = JSON.parse(raw)
        // No chat while signed in through "Switch account" (for user #30 the API
        // blocks it too — BlockChatForSalesSwitcher).
        if (impersonatorUser.value) return false
        const roles = Array.isArray(u?.roles) ? u.roles : []
          return true
        // return roles.includes('super_admin') || roles.includes('admin') || u?.is_listing_team
      
      } catch {
        return false
      }
    })

    function openPropertyChat(agent, listingId, context = null) {
      if (!canUseChat.value) return
      claimShortcutPanel('chat')
      chatAgent.value = agent
      chatListingId.value = listingId != null ? Number(listingId) : null
      chatContext.value = context || null
      chatOpen.value = true
    }

    function openChatInbox() {
      if (!canUseChat.value) return
      claimShortcutPanel('chat')
      chatAgent.value = null
      chatListingId.value = null
      chatContext.value = null
      chatOpen.value = true
    }

    function closeChat() {
      chatOpen.value = false
    }

    function syncVideoBgClass() {
      document.body.classList.toggle('app-has-video-bg', showLayout.value)
    }

    onMounted(() => {
      window.__openPropertyChat = openPropertyChat
      window.__openLeadView = openLeadView
      loadBackgroundFromCache()
      syncVideoBgClass()
      if (!showLayout.value) {
        resetSidebarLayout()
      }
      // Kanban: warm the modal chunk immediately so the first card click is sync.
      // Elsewhere: idle preload so dashboard stats stay first paint.
      const onKanban = route.path === '/kanban' || !!route.query.lead
      if (onKanban) {
        preloadLeadViewModal()
      } else if (typeof requestIdleCallback === 'function') {
        requestIdleCallback(preloadLeadViewModal, { timeout: 4000 })
      } else {
        setTimeout(preloadLeadViewModal, 2000)
      }
      // Auto-open the lead modal on a hard refresh with ?lead= in the URL.
      // Done once here (page-agnostic) instead of per-page, so tabs like
      // Lead Pool that never duplicated this check get it too.
      checkUrlForLead()
      startDealConvertedResumeWatch()
      // Cold-start / tap from a Deal Converted push: always show the premium in-app card.
      hydrateDealConvertedFromUrl().then((leadId) => {
        if (leadId > 0) openLeadView(leadId)
      }).catch(() => {
        consumePendingDealConvertedCard().then((pending) => {
          if (!pending) return
          showDealConvertedPremiumCard(pending)
          const pendingLeadId = Number(pending.lead_id)
          if (pendingLeadId > 0) openLeadView(pendingLeadId)
        })
      })
      // iOS/Android may resume with a stashed push while Echo was suspended.
      catchUpDealConvertedCard()
      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', (event) => {
          const leadId = Number(event.data?.lead_id)
          const type = event.data?.type
          if (type === 'deal_converted_card') {
            showDealConvertedPremiumCard(event.data, { force: true })
            if (leadId > 0) openLeadView(leadId)
            return
          }
          if ((type === 'lead_assignment' || type === 'deal_converted') && leadId > 0) {
            openLeadView(leadId)
          }
        })
      }
    })
    onUnmounted(() => {
      window.__openPropertyChat = null
      window.__openLeadView = null
      document.body.classList.remove('app-has-video-bg')
    })

    watch(showLayout, (visible) => {
      syncVideoBgClass()
      if (!visible) {
        resetSidebarLayout()
        stopLocationTracking()
        stopLiveWatchClient()
        return
      }
      // Foreground-only: polls while CRM is open/visible; pauses when the tab is hidden.
      startLocationTracking()
      startLiveWatchClient(router)
    }, { immediate: true })

    watch(
      () => [route.path, route.query.lead],
      ([path, leadId]) => {
        if (path === '/kanban' || leadId) preloadLeadViewModal()
        scheduleShellExtras()
      },
      { immediate: true },
    )

    return {
      isAppLoading,
      isNavigating,
      onLoaderHidden,
      showLayout,
      isDashboardHome,
      chatOpen,
      chatAgent,
      chatListingId,
      chatContext,
      canUseChat,
      canUseNextActions,
      shellExtrasReady,
      openChatInbox,
      closeChat,
      showLeadViewModal,
      leadViewModalId,
      leadViewModalSeed,
      leadViewModalDisableStageChange,
      leadViewOpenSection,
      notifyLeadViewUpdated,
      impersonatorUser,
      returnToSuperAdmin,
      shouldBlockUi,
      offerPdfJobs,
    }
  }
}
</script>

<!-- Global layout: keeps every routed page below the glass top navbar (sidebar is separate). -->
<style>
#app {
  --app-topbar-height: 2.75rem;
  --app-header-below-gap: 0.5rem;
  overflow-x: hidden;
  max-width: 100%;
  min-height: 100vh;
  min-height: 100dvh;
}

/* Super-admin "switch account" indicator — floating so it never collides with
   the app's fixed header/navbar layout. Mirrors ChatFloatingButton's bottom-right
   pattern but on the opposite corner. */
.impersonation-pill {
  position: fixed;
  left: 24px;
  bottom: 24px;
  z-index: 99999;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  border: none;
  border-radius: 999px;
  background: var(--gradient-primary) !important;
  color: #ffffff !important;
  font-size: 13px;
  font-weight: 600;
  box-shadow: 0 8px 24px rgba(11, 7, 54, 0.35);
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.impersonation-pill:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 28px rgba(11, 7, 54, 0.45);
}

@media (max-width: 768px) {
  .impersonation-pill {
    left: 12px;
    bottom: calc(76px + env(safe-area-inset-bottom, 0px));
    padding: 8px 12px;
    font-size: 12px;
  }

  .impersonation-pill span {
    display: none;
  }
}

/* Auth pages: fill viewport; allow scroll so the form is never trapped */
#app main.auth-page-main {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  min-height: 100dvh;
  height: 100vh;
  height: 100dvh;
  padding: 0;
  margin: 0;
  overflow: hidden;
}

#app main.auth-page-main > * {
  flex: 1 1 auto;
  display: flex;
  flex-direction: column;
  min-height: 0;
  width: 100%;
  height: 100%;
}

html:has(#app main.auth-page-main),
html:has(#app main.auth-page-main) body {
  overflow: hidden;
  height: 100%;
  max-height: 100dvh;
  background-color: #f7f5fb !important;
  background-image: none !important;
}

html:has(#app main.auth-page-main) #app {
  height: 100dvh;
  min-height: 100dvh;
  max-height: 100dvh;
  overflow: hidden;
}

@media (max-width: 768px) {
  #app main.auth-page-main {
    height: auto;
    min-height: 100dvh;
    max-height: none;
    overflow-x: hidden;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
  }

  #app main.auth-page-main > * {
    height: auto;
    min-height: 100dvh;
    flex: 0 0 auto;
  }

  html:has(#app main.auth-page-main),
  html:has(#app main.auth-page-main) body {
    overflow-x: hidden;
    overflow-y: auto;
    max-height: none;
    height: auto;
    min-height: 100dvh;
  }
}

/* Auth screens: never show app sidebar / mobile dock (e.g. after logout) */
html:has(#app main.auth-page-main) .sidebar,
html:has(#app main.auth-page-main) .mobile-sidebar-dock,
html:has(#app main.auth-page-main) .mobile-core-dock,
html:has(#app main.auth-page-main) .mobile-tab-bar,
html:has(#app main.auth-page-main) .mobile-create-sheet,
html:has(#app main.auth-page-main) .mobile-more-sheet,
html:has(#app main.auth-page-main) .mobile-dock-sheet-overlay,
html:has(#app main.auth-page-main) .mobile-sidebar-overlay {
  display: none !important;
  visibility: hidden !important;
  pointer-events: none !important;
}

html:has(#app main.auth-page-main) #app main.dashboard-main,
html:has(#app main.auth-page-main) .dashboard-main.active {
  margin-inline-start: 0 !important;
}

#app main.dashboard-main {
  display: flex !important;
  flex-direction: column !important;
  flex-wrap: nowrap !important;
  position: relative;
  box-sizing: border-box;
  min-height: 100vh;
  padding-top: 0 !important;
  overflow-x: hidden;
  max-width: 100%;
}

#app main.dashboard-main > .dashboard-main-router {
  flex: 1 1 auto;
  min-height: 0;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  padding-top: var(--app-header-below-gap, 0.5rem) !important;
  overflow-x: hidden;
  overflow-y: visible;
  display: flex;
  flex-direction: column;
}

html.page-natural-scroll #app main.dashboard-main > .dashboard-main-router:has(.org-chart-page),
body.app-has-video-bg #app main.dashboard-main > .dashboard-main-router:has(.org-chart-page),
#app main.dashboard-main > .dashboard-main-router:has(.org-chart-page) {
  overflow: hidden !important;
  min-height: 0 !important;
  height: calc(100dvh - var(--app-topbar-height, 2.75rem) - var(--app-header-below-gap, 0.5rem)) !important;
  max-height: calc(100dvh - var(--app-topbar-height, 2.75rem) - var(--app-header-below-gap, 0.5rem)) !important;
  padding-bottom: 0 !important;
}

/* Deals list view needs a bounded flex height so DealListView can scroll
   internally. Without this, height:100% + overflow:hidden collapses to blank. */
#app main.dashboard-main > .dashboard-main-router:has(.kanban-content-area--deals-list) {
  overflow: hidden !important;
  min-height: 0 !important;
  height: calc(100dvh - var(--app-topbar-height, 2.75rem) - var(--app-header-below-gap, 0.5rem)) !important;
  max-height: calc(100dvh - var(--app-topbar-height, 2.75rem) - var(--app-header-below-gap, 0.5rem)) !important;
  padding-bottom: 0 !important;
}

#app main.dashboard-main > .dashboard-main-router:has(.property-form-page),
#app main.dashboard-main > .dashboard-main-router:has(.property-show-page),
#app main.dashboard-main > .dashboard-main-router:has(.property-show-inner),
#app main.dashboard-main > .dashboard-main-router:has(.project-show-page) {
  flex: 0 0 auto;
  display: block;
  min-height: auto;
  height: auto;
  max-height: none;
  overflow: visible;
}

#app main.dashboard-main:has(.project-show-page),
#app main.dashboard-main:has(.property-show-page),
#app main.dashboard-main:has(.property-show-inner),
#app main.dashboard-main:has(.property-form-page) {
  height: auto;
  max-height: none;
  min-height: 100dvh;
  overflow-x: hidden;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
}

/* Route mounts behind loader; keep layout stable without flashing old page */
#app main.dashboard-main > .dashboard-main-router--loading {
  visibility: hidden;
  pointer-events: none;
}

body.mobile-nav-open {
  overflow: hidden;
}

@media (max-width: 768px) {
  #app {
    --app-topbar-height: 3.25rem;
    --app-header-below-gap: 0.5rem;
  }

  #app main.dashboard-main > .dashboard-main-router {
    padding-bottom: calc(88px + env(safe-area-inset-bottom, 0px));
    overflow-x: hidden;
  }

  #app main.dashboard-main > .dashboard-main-router:has(.property-show-page) {
    padding-top: 0 !important;
    padding-bottom: calc(168px + env(safe-area-inset-bottom, 0px));
  }
}
</style>
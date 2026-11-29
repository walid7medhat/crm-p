import { createApp, h, markRaw } from 'vue'
import App from './App.vue'
import router from './router.js'
import SearchableSelect from './components/ui/SearchableSelect.vue'
import 'vue-select/dist/vue-select.css'
import { Icon, addCollection } from '@iconify/vue'
import Swal from 'sweetalert2'
import api, { getAppOrigin, getApiBaseUrl, resolveAuthToken, forceInactiveLogout } from './plugins/axios.js'
import { startMaintenanceWatch } from './composables/useMaintenanceMode.js'

// Load lucide/heroicons as a separate chunk (not in main) so the CRM stops
// calling api.iconify.design for those packs without bloating first paint.
;(function loadLocalIconCollections() {
  const run = () => {
    Promise.all([
      import('@iconify-json/lucide/icons.json'),
      import('@iconify-json/heroicons/icons.json'),
    ])
      .then(([lucideMod, heroMod]) => {
        addCollection(lucideMod.default || lucideMod)
        addCollection(heroMod.default || heroMod)
      })
      .catch((e) => console.warn('Iconify local collections failed to load', e))
  }
  if (typeof window !== 'undefined' && typeof window.requestIdleCallback === 'function') {
    window.requestIdleCallback(run, { timeout: 1500 })
  } else {
    setTimeout(run, 0)
  }
})()

// CSS imports
import '../css/app.css'
import 'bootstrap/dist/css/bootstrap.min.css'
import 'bootstrap'

/* Phone widget CSS loads with CrmPhoneInput, not on the first board paint. */
import '../css/crm-phone-flags.css'

import 'vue-select/dist/vue-select.css'
import vSelect from 'vue-select'
import '../css/vue-select-overrides.css'
import '../css/form-placeholders.css'
import '../css/kanban-layout.css'
import '../css/crm-background.css'
import '../css/dashboard-home.css'
import '../css/listify-dashboard.css'
import '../css/analytics-premium.css'
import '../css/dashboard-light-shell.css'
import '../css/agent-performance.css'
import '../css/dashboard-ai.css'
import '../css/roi-calculator.css'
import '../css/background-settings.css'
import '../css/mobile-layout.css'
import '../css/mobile-listings.css'
import '../css/mobile-property-show.css'
import '../css/mobile-sidebar.css'
import '../css/sidebar-motion.css'
import '../css/mobile-header-select.css'
import '../css/mobile-hr.css'
import '../css/view-profile.css'
import '../css/sweetalert-zindex.css'
import '../css/crm-toast.css'
import '../css/project-page.css'
import '../css/auth-landing.css'
import './components/Authentication/auth-glass-shared.css'
import '../css/popup-close.css'
import { syncMobileViewport } from './composables/useMobileNavigation.js'
import { holdBackgroundApis, releaseBackgroundApis, releaseBackgroundApisAfterBoard } from './composables/leadBoardPriority.js'
import { prefetchLeadBoard } from './composables/leadBoardPrefetch.js'
import { initLeadViewModal, leadIdFromNotification, openLeadFromNotification } from '@/composables/useLeadViewModal.js'
import { dealIdFromNotification, openDealFromNotification } from '@/composables/useDealViewModal.js'
import { marketingFromNotification, openMarketingFromNotification, photoBookingFromNotification } from '@/composables/useMarketingNotification.js'

syncMobileViewport()
initLeadViewModal(router, router.currentRoute)

// Host brand is injected by Blade before Vue boots — keep document title aligned.
try {
  const brandTitle = window.__BRAND__?.document_title
  if (brandTitle) document.title = brandTitle
} catch (_) {}

const addCSS = (url) => {
  const link = document.createElement('link')
  link.rel = 'stylesheet'
  link.href = url
  document.head.appendChild(link)
}
// Legacy theme sheet (still required). Bump ?v= when the file changes.
addCSS('/assets/css/style14.css?v=20261119a')
// Local Remix Icon (same glyphs as CDN; long-cache via /assets/ + no third-party DNS).
addCSS('/assets/css/remixicon.css?v=20261119a')

// Single shared API client (token + /api base URL) for the whole app
window.axios = api

const initialToken = resolveAuthToken()

// Start the Lead board request and its chunk before the rest of startup.
// The document head may already have fired the request; prefetchLeadBoard() adopts it.
if (window.location.pathname === '/kanban' && initialToken) {
  const params = new URLSearchParams(window.location.search)
  const hasBoardQuery = [...params.keys()].some((key) => key !== 'lead' && params.get(key))
  import('./pages/kanban.vue')
  import('./components/kanban/leadList/leads.vue')
  import('./components/kanban/leadList/LeadPool.vue')
  if (!hasBoardQuery) {
    // Hold until the board request finishes, then keep shell quiet ~1.2s so the
    // first lead click is not buried under SAC/notifications/config.
    holdBackgroundApis()
    prefetchLeadBoard().finally(() => releaseBackgroundApisAfterBoard(1200))
  }
}

function getStoredUserId() {
  try {
    const raw = localStorage.getItem('user')
    if (!raw) return null
    const parsed = JSON.parse(raw)
    return parsed?.id || null
  } catch (_) {
    return null
  }
}

// super_admin / admin / branch_admin: lead pop-ups hidden (they still go to the bell).
function isStoredAdminOrSuperAdmin() {
  try {
    const roles = JSON.parse(localStorage.getItem('user') || '{}')?.roles || []
    return roles.includes('super_admin') || roles.includes('admin') || roles.includes('branch_admin')
  } catch (_) {
    return false
  }
}

// LeadUpdatedNotification / LeadRevertWarningNotification / DealUpdatedNotification —
// `type` is the class name. Matched by class only: activity reminders and @mentions
// (CommentMention, DealCommentMention) are personal, so they still pop up.
function isLeadNotification(notification) {
  return /\\(Lead\w*|DealUpdated)Notification$/.test(String(notification?.type || ''))
}

function isAssignmentAlert(notification) {
  const type = String(notification?.type || '')
  return type.includes('AssignmentPocNotification') || type.includes('DubaiNewLeadAlertNotification')
}

function isDealConvertedAlert(notification) {
  const type = String(notification?.type || '')
  return type.includes('DealConvertedAlertNotification')
    || notification?.action_type === 'deal_converted'
}

async function raiseHomeIconAlert(notification) {
  if (!isAssignmentAlert(notification) && !isDealConvertedAlert(notification)) return

  const isDealConverted = isDealConvertedAlert(notification)

  // Deal Converted: while the CRM is visible (laptop or mobile PWA), only the
  // premium in-app card should show — never a duplicate system banner.
  // OS banners cannot render the custom card; they are a background-only fallback.
  if (isDealConverted && !document.hidden) {
    try {
      if (typeof navigator.setAppBadge === 'function') {
        await navigator.setAppBadge(1)
      }
    } catch (_) {
      /* Badge is unsupported on this browser. */
    }
    return
  }

  try {
    if (typeof navigator.setAppBadge === 'function') {
      await navigator.setAppBadge(1)
    }
  } catch (_) {
    /* Badge is unsupported on this browser. */
  }
  const mobile = window.matchMedia('(max-width: 768px)').matches
  if (!mobile && !document.hidden) return
  if (typeof Notification === 'undefined' || Notification.permission !== 'granted') return
  try {
    const registration = await navigator.serviceWorker?.getRegistration?.()
    if (!registration) return
    const isDubaiNewLead = String(notification?.type || '').includes('DubaiNewLeadAlertNotification')
    const title = notification?.title
      || (isDealConverted ? 'New Lead Converted!' : (isDubaiNewLead ? 'You have a new lead' : 'New Lead Assigned'))
    const body = notification?.body || notification?.message || (isDealConverted
      ? 'New Lead Converted!'
      : (isDubaiNewLead
        ? 'You have a new lead'
        : 'You have a new lead assigned to you.'))
    const leadId = notification?.lead_id || notification?.lead?.id
    const options = {
      body,
      icon: '/assets/images/pwa/icon-192.png',
      badge: '/assets/images/pwa/icon-192.png',
      tag: isDealConverted
        ? (leadId ? `deal-converted-${leadId}` : 'deal-converted')
        : (isDubaiNewLead ? 'dubai-new-lead' : 'lead-assignment'),
      renotify: true,
      data: {
        url: leadId ? `/?lead=${leadId}` : '/',
        lead_id: leadId || null,
        type: isDealConverted ? 'deal_converted' : (isDubaiNewLead ? 'dubai_new_lead' : 'lead_assignment'),
      },
    }
    if (isDealConverted) {
      options.data.card = {
        lead_id: leadId || null,
        deal_id: notification?.deal_id || null,
        headline: notification?.headline || 'New Lead Converted!',
        client_name: notification?.client_name || null,
        flag: notification?.flag || '',
        nationality: notification?.nationality || null,
        location: notification?.location || null,
        bedrooms: notification?.bedrooms || null,
        amount: notification?.amount || null,
        campaign: notification?.campaign || null,
        agent_name: notification?.agent_name || null,
        branch: notification?.branch || null,
        url: leadId ? `/?lead=${leadId}` : '/',
        action_type: 'deal_converted',
        type: 'DealConvertedAlertNotification',
      }
      if (Number(Notification.maxActions || 0) >= 2) {
        options.actions = [
          { action: 'view_lead', title: 'View Lead' },
          { action: 'dismiss', title: 'Dismiss' },
        ]
      }
    }
    await registration.showNotification(title, options)
  } catch (_) {
    /* The in-app toast still shows when the system banner cannot. */
  }
}

const app = createApp(App)
app.component('SearchableSelect', SearchableSelect)
app.config.devtools = import.meta.env.DEV

app.config.errorHandler = (err, instance, info) => {
  console.error('[Vue Error]', info, err)
  if (import.meta.env.DEV && instance && instance.type) {
    console.error('[Vue Error] Component:', instance.type.__name || instance.type.name || instance.type)
  }
}

// Global components – wrap Icon so we pass a plain (markRaw) props object to avoid Iconify's mergeCustomisations + Vue reactivity causing "Maximum call stack size exceeded"
app.component('iconify-icon', {
  name: 'IconifyIconSafe',
  props: {
    icon: { type: [String, Object], default: '' },
    width: { type: [String, Number], default: undefined },
    height: { type: [String, Number], default: undefined },
    color: { type: String, default: undefined },
    flip: { type: String, default: undefined },
    rotate: { type: [String, Number], default: undefined },
    inline: { type: Boolean, default: undefined },
    mode: { type: String, default: undefined },
    ariaLabel: { type: String, default: undefined },
    ariaHidden: { type: [Boolean, String], default: undefined },
    class: { type: [String, Object, Array], default: undefined },
    style: { type: [String, Object], default: undefined }
  },
  setup (props) {
    return () => {
      const icon = props.icon != null ? String(props.icon) : ''
      const plain = { icon }
      if (props.width !== undefined) plain.width = props.width
      if (props.height !== undefined) plain.height = props.height
      if (props.color !== undefined) plain.color = props.color
      if (props.flip !== undefined) plain.flip = props.flip
      if (props.rotate !== undefined) plain.rotate = props.rotate
      if (props.inline !== undefined) plain.inline = props.inline
      if (props.mode !== undefined) plain.mode = props.mode
      if (props.ariaLabel !== undefined) plain.ariaLabel = props.ariaLabel
      if (props.ariaHidden !== undefined) plain.ariaHidden = props.ariaHidden
      if (props.class !== undefined) plain.class = props.class
      if (props.style !== undefined) plain.style = props.style
      return h(Icon, markRaw(plain))
    }
  }
})

// Plugins
// ApexCharts is NOT registered globally — chart pages/components import
// vue3-apexcharts (or apexcharts) locally so login and non-chart routes
// do not pay the full chart library cost in the initial bundle.
app.use(router)

// Global properties
app.config.globalProperties.$apiBaseUrl = getApiBaseUrl()
app.config.globalProperties.$axios = api

// SweetAlert configuration (legacy mixin kept for any direct Toast.fire callers)
const Toast = Swal.mixin({
  toast: true,
  position: 'top-end',
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true,
  background: '#fff',
  color: '#333',
  didOpen: (toast) => {
    toast.addEventListener('mouseenter', Swal.stopTimer)
    toast.addEventListener('mouseleave', Swal.resumeTimer)
  }
})

const CRM_TOAST_ICONS = {
  warning: `<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" stroke="none" d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line class="crm-glass-toast__mark" x1="12" y1="9" x2="12" y2="13"/><line class="crm-glass-toast__mark" x1="12" y1="17" x2="12.01" y2="17"/></svg>`,
  error: `<svg viewBox="0 0 24 24" aria-hidden="true"><circle fill="currentColor" stroke="none" cx="12" cy="12" r="10"/><line class="crm-glass-toast__mark" x1="12" y1="8" x2="12" y2="12"/><line class="crm-glass-toast__mark" x1="12" y1="16" x2="12.01" y2="16"/></svg>`,
  success: `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>`,
  info: `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.22-8.56"/><path d="M21 3v5h-5"/><path d="M16 8a9 9 0 0 0-9 9"/></svg>`,
}

function escapeToastHtml(value) {
  return String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}

/** Highlight times / key numbers inside toast copy (e.g. "4:44 PM"). */
function formatGlassToastMessage(message) {
  const escaped = escapeToastHtml(message)
  return escaped
    .replace(
      /(\d{1,2}:\d{2}\s*(?:AM|PM|am|pm)?)/g,
      '<b class="crm-glass-toast__highlight">$1</b>',
    )
    .replace(
      /(\(in\s+\d+\s+minutes?\))/gi,
      '<span class="crm-glass-toast__highlight">$1</span>',
    )
}

function closeGlassToast() {
  try {
    if (typeof Swal.close === 'function') {
      Swal.close()
    }
  } catch (_) {
    /* ignore */
  }

  document.querySelectorAll('.swal2-container').forEach((el) => {
    if (el.querySelector('.crm-glass-toast-popup, .crm-glass-toast')) {
      el.remove()
    }
  })

  document.body.classList.remove(
    'swal2-shown',
    'swal2-toast-shown',
    'swal2-height-auto',
    'swal2-no-backdrop',
  )
}

/** @param {Function|null} onClick  optional — makes the toast clickable (e.g. open the lead/deal). */
function fireGlassToast(message, type = 'info', onClick = null) {
  const toastType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info'
  const iconHtml = CRM_TOAST_ICONS[toastType] || CRM_TOAST_ICONS.info
  const filledIcon = toastType === 'warning' || toastType === 'error'
  const duration = toastType === 'error' || toastType === 'warning' ? 5500 : 3500

  // Replace any existing toast so loading/new actions never leave a stuck one
  closeGlassToast()

  let fallbackTimer = null

  Swal.fire({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    showCloseButton: false,
    allowOutsideClick: false,
    allowEscapeKey: true,
    timer: duration,
    timerProgressBar: true,
    background: 'transparent',
    customClass: {
      popup: 'crm-glass-toast-popup',
      timerProgressBar: 'crm-glass-toast-progress',
      htmlContainer: 'crm-glass-toast-html',
    },
    html: `
      <div class="crm-glass-toast crm-glass-toast--${toastType}">
        <div class="crm-glass-toast__icon${filledIcon ? ' crm-glass-toast__icon--filled' : ''}">${iconHtml}</div>
        <div class="crm-glass-toast__body">
          <p class="crm-glass-toast__title">${formatGlassToastMessage(message)}</p>
        </div>
        <button type="button" class="crm-glass-toast__close" aria-label="Dismiss" data-crm-toast-close>
          <svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>
    `,
    didOpen: (popup) => {
      popup.style.pointerEvents = 'all'

      const forceClose = (event) => {
        event?.preventDefault?.()
        event?.stopPropagation?.()
        if (fallbackTimer) {
          clearTimeout(fallbackTimer)
          fallbackTimer = null
        }
        closeGlassToast()
      }

      const closeBtn = popup.querySelector('[data-crm-toast-close]')
      if (closeBtn) {
        closeBtn.style.pointerEvents = 'all'
        // mousedown is more reliable than click when toast opens under the cursor
        closeBtn.addEventListener('mousedown', forceClose, true)
        closeBtn.addEventListener('click', forceClose, true)
      }

      // Clickable toast (lead / deal notifications): clicking anywhere but ✕ opens it.
      if (typeof onClick === 'function') {
        popup.style.cursor = 'pointer'
        popup.title = 'Click to open'
        popup.addEventListener('click', (event) => {
          if (closeBtn && closeBtn.contains(event.target)) return
          forceClose(event)
          try {
            onClick()
          } catch (e) {
            console.warn('Toast click handler failed:', e)
          }
        })
      }

      // Hard auto-dismiss fallback if SweetAlert's timer is paused/stuck
      fallbackTimer = window.setTimeout(() => {
        closeGlassToast()
      }, duration + 250)
    },
    willClose: () => {
      if (fallbackTimer) {
        clearTimeout(fallbackTimer)
        fallbackTimer = null
      }
    },
  })
}

// Global notification – always defer so SweetAlert2 never runs in same turn as a closing Bootstrap modal (avoids focus-trap stack overflow)
function showNotificationDeferred(message, type = 'info', onClick = null) {
  const msg = typeof message === 'string' ? message : String(message)
  const delay = 80
  setTimeout(() => {
    try {
      fireGlassToast(msg, type, onClick)
    } catch (e) {
      console.warn('Toast fire failed:', e)
      try {
        Toast.fire({
          icon: ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info',
          title: msg,
        })
      } catch (_) {
        /* ignore */
      }
    }
  }, delay)
}
app.config.globalProperties.$showNotification = showNotificationDeferred
window.$showNotification = showNotificationDeferred
app.config.globalProperties.$hideNotification = closeGlassToast
window.$hideNotification = closeGlassToast

document.addEventListener('visibilitychange', () => {
  if (document.visibilityState !== 'visible') return
  if (typeof navigator.clearAppBadge === 'function') {
    navigator.clearAppBadge().catch(() => {})
  }
  // iOS/Android PWAs suspend Pusher; refresh JWT on the connector when visible again.
  try {
    const token = resolveAuthToken()
    if (token && window.Echo) {
      if (window.Echo.options?.auth?.headers) {
        window.Echo.options.auth.headers.Authorization = `Bearer ${token}`
      }
      const pusher = window.Echo.connector?.pusher
      if (pusher?.config?.auth?.headers) {
        pusher.config.auth.headers.Authorization = `Bearer ${token}`
      }
      const state = pusher?.connection?.state
      if (state === 'disconnected' || state === 'failed' || state === 'unavailable') {
        pusher.connect()
      }
    }
  } catch (_) {
    /* best-effort reconnect */
  }
})

function scheduleEchoInit() {
  if (!initialToken || !import.meta.env.VITE_PUSHER_APP_KEY) return

  const run = async () => {
    try {
      const [{ default: Echo }, { default: Pusher }] = await Promise.all([
        import('laravel-echo'),
        import('pusher-js/dist/web/pusher'),
      ])
      if (import.meta.env.DEV) {
        Pusher.logToConsole = true
      }
      window.Pusher = Pusher
      window.Echo = new Echo({
        broadcaster: 'pusher',
        key: import.meta.env.VITE_PUSHER_APP_KEY,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
        forceTLS: true,
        authEndpoint: `${getAppOrigin()}/broadcasting/auth`,
        auth: {
          headers: {
            // Prefer live token — iOS PWAs can outlive the boot-time JWT.
            Authorization: `Bearer ${resolveAuthToken() || initialToken}`,
            Accept: 'application/json',
          },
        },
      })
      // Keep private-channel auth fresh when the token rotates after login/refresh.
      try {
        const pusher = window.Echo.connector?.pusher
        if (pusher?.config?.auth) {
          const originalHeaders = pusher.config.auth.headers || {}
          Object.defineProperty(pusher.config.auth, 'headers', {
            configurable: true,
            enumerable: true,
            get() {
              const token = resolveAuthToken() || initialToken
              return {
                ...originalHeaders,
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
              }
            },
          })
        }
      } catch (_) {
        /* optional */
      }

      try {
        window.Echo.private('crm-campaigns')
          .listen('.maintenance.updated', (e) => {
            import('./composables/useMaintenanceMode.js').then((mod) => {
              mod.applyPayload?.({
                enabled: !!e?.enabled,
                title: e?.title,
                message: e?.message,
                estimated_return: e?.estimated_return,
              })
            })
          })
      } catch (e) {
        console.warn('Maintenance Echo channel failed', e)
      }

      const currentUserId = getStoredUserId()
      if (currentUserId) {
        import('./composables/dealConvertedDiagnostics.js').then(({ dccLog, dccEchoSnapshot }) => {
          dccLog('echo.init_user_channel', { userId: currentUserId, ...dccEchoSnapshot() })
        }).catch(() => {})

        window.Echo.private(`user.${currentUserId}`)
          .listen('.account.deactivated', (e) => {
            forceInactiveLogout(e?.message)
          })

        window.Echo.private(`user.${currentUserId}`)
          .notification((notification) => {
            if (import.meta.env.DEV) {
              console.log('[Notification]', notification)
            }
            if (isDealConvertedAlert(notification)) {
              import('./composables/dealConvertedDiagnostics.js').then(({ dccLog, dccEchoSnapshot }) => {
                dccLog('echo.deal_converted_received', {
                  lead_id: notification?.lead_id || notification?.lead?.id || null,
                  type: String(notification?.type || '').slice(-48),
                  action_type: notification?.action_type || null,
                  ...dccEchoSnapshot(),
                })
              }).catch(() => {})
            }
            raiseHomeIconAlert(notification)

            // Deal Converted: drive the shared premium-card store (works even if the
            // Vue listener mounts a tick later — critical on iPhone PWA).
            if (isDealConvertedAlert(notification)) {
              import('./composables/useDealConvertedCard.js')
                .then((mod) => mod.showDealConvertedPremiumCard(notification, { force: true }))
                .catch(() => {})
              return
            }

            const type = String(notification.type || '').includes('status')
              ? (notification.status === 'approved' ? 'success' : 'error')
              : 'info'
            // Super admins / admins see every lead, so lead pop-ups would never stop for them.
            // They still land in the bell via the 'app-notification' event below.
            // Match alerts get their own toast (MatchAlertToast.vue) from the 'app-notification' event below.
            const skipGenericToast = notification.type === 'lead_matches'
              || (isLeadNotification(notification) && isStoredAdminOrSuperAdmin())
            if (!skipGenericToast) {
              // Lead / deal notifications: clicking the pop-up opens that lead / deal.
              let onClick = null
              if (leadIdFromNotification(notification)) {
                onClick = () => openLeadFromNotification(notification)
              } else if (dealIdFromNotification(notification)) {
                onClick = () => openDealFromNotification(notification)
              } else if (marketingFromNotification(notification) || photoBookingFromNotification(notification)) {
                onClick = () => openMarketingFromNotification(notification)
              }
              showNotificationDeferred(notification.message || 'New notification', type, onClick)
            }

            if (notification.type === 'leave_request_parent_status') {
              window.dispatchEvent(new CustomEvent('app-notification', {
                detail: {
                  ...notification,
                  isParentStatus: true,
                },
              }))
            } else {
              window.dispatchEvent(new CustomEvent('app-notification', { detail: notification }))
            }
          })
      }

      window.dispatchEvent(new CustomEvent('echo-ready'))
    } catch (error) {
      console.warn('Echo init failed', error)
    }
  }

  if (typeof requestIdleCallback === 'function') {
    requestIdleCallback(run, { timeout: 3000 })
  } else {
    setTimeout(run, 0)
  }
}

// Global confirmation function
import showConfirmation from './composables/useConfirmation'
app.config.globalProperties.$showConfirmation = showConfirmation
window.$showConfirmation = showConfirmation

// Permission check function
app.config.globalProperties.$hasPermission = function(permission) {
  try {
    const userData = localStorage.getItem('user')
    if (!userData) return false
    const user = JSON.parse(userData)
    const permissions = user.permissions || []
    return permissions.includes(permission)
  } catch (error) {
    console.error("Error checking permissions:", error)
    return false
  }
}

app.config.globalProperties.$swal = Swal

// Time formatting mixin
app.mixin({
  methods: {
    $formatDubaiTime(timestamp) {
      if (!timestamp) return 'unknown time';
      
      try {
        const date = new Date(timestamp);
        const dubaiTime = new Date(date.toLocaleString("en-US", {timeZone: "Asia/Dubai"}));
        const now = new Date();
        
        const diff = now - dubaiTime;
        const mins = Math.floor(diff / 60000);
        const hours = Math.floor(diff / 3600000);
        const days = Math.floor(diff / 86400000);

        if (mins < 1) return 'Just now';
        if (mins < 60) return `${mins} minutes ago`;
        if (hours < 24) return `${hours} hours ago`;
        if (days < 7) return `${days} days ago`;
        
        return dubaiTime.toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric'
        });
      } catch (error) {
        return 'unknown time';
      }
    },
    
    $formatDubaiDateTime(timestamp) {
      if (!timestamp) return 'unknown time';
      
      try {
        const date = new Date(timestamp);
        return date.toLocaleString('en-US', {
          timeZone: 'Asia/Dubai',
          year: 'numeric',
          month: 'short',
          day: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        });
      } catch (error) {
        return 'unknown time';
      }
    }
  }
})
// vue-select appends its menu to document.body and only measures the field once.
// On a tablet the qualified-stage popup then shifts, so the options land below
// the input. Keep the menu fixed to the field and raise it above the popup.
function placeVueSelectMenu(dropdownList, component, width) {
  const toggle = component?.$refs?.toggle
  if (!toggle) return
  const rect = toggle.getBoundingClientRect()
  const viewport = window.visualViewport
  const offsetTop = viewport ? viewport.offsetTop : 0
  const offsetLeft = viewport ? viewport.offsetLeft : 0
  const viewportHeight = viewport ? viewport.height : window.innerHeight
  const spaceBelow = viewportHeight - rect.bottom
  const openAbove = spaceBelow < 180 && rect.top > spaceBelow
  dropdownList.style.position = 'fixed'
  dropdownList.style.zIndex = '13000'
  dropdownList.style.width = width
  dropdownList.style.left = `${Math.max(8, rect.left + offsetLeft)}px`
  dropdownList.style.right = 'auto'
  dropdownList.style.margin = '0'
  if (openAbove) {
    dropdownList.style.top = 'auto'
    dropdownList.style.bottom = `${Math.max(8, viewportHeight - rect.top + 4)}px`
  } else {
    dropdownList.style.bottom = 'auto'
    dropdownList.style.top = `${rect.bottom + offsetTop}px`
  }
}

vSelect.props.calculatePosition.default = function (dropdownList, component, { width }) {
  const update = () => placeVueSelectMenu(dropdownList, component, width)
  update()
  requestAnimationFrame(update)
  const onMove = () => update()
  window.addEventListener('scroll', onMove, true)
  window.addEventListener('resize', onMove)
  const viewport = window.visualViewport
  if (viewport) {
    viewport.addEventListener('scroll', onMove)
    viewport.addEventListener('resize', onMove)
  }
  return () => {
    window.removeEventListener('scroll', onMove, true)
    window.removeEventListener('resize', onMove)
    if (viewport) {
      viewport.removeEventListener('scroll', onMove)
      viewport.removeEventListener('resize', onMove)
    }
  }
}

let ignoreSelectCloseUntil = 0
document.addEventListener('pointerdown', (event) => {
  const target = event.target
  if (target && typeof target.closest === 'function' && target.closest('.v-select, .vs__dropdown-menu')) {
    ignoreSelectCloseUntil = Date.now() + 700
  }
}, true)

window.addEventListener('scroll', (event) => {
  if (Date.now() < ignoreSelectCloseUntil) return
  const openSelect = document.querySelector('.v-select.vs--open')
  if (!openSelect) return
  const menu = document.querySelector('.vs__dropdown-menu')
  if (menu && (event.target === menu || menu.contains(event.target))) return
  const toggle = openSelect.querySelector('.vs__dropdown-toggle')
  if (!toggle) return
  const rect = toggle.getBoundingClientRect()
  const offScreen = rect.bottom < 8 || rect.top > window.innerHeight - 8
  if (!offScreen) return
  const searchInput = openSelect.querySelector('.vs__search')
  if (searchInput) searchInput.blur()
}, true)

// After a new deploy, cached index.html may reference old lazy chunks — reload once.
const STALE_CHUNK_RELOAD_KEY = 'crm-stale-chunk-reload-at'
const STALE_CHUNK_ERROR =
  /Failed to fetch dynamically imported module|Importing a module script failed|Loading chunk|Loading CSS chunk/i

function reloadOnceForStaleChunk() {
  const now = Date.now()
  const last = Number(sessionStorage.getItem(STALE_CHUNK_RELOAD_KEY) || 0)
  if (last && now - last < 15000) return
  sessionStorage.setItem(STALE_CHUNK_RELOAD_KEY, String(now))
  window.location.reload()
}

window.addEventListener('vite:preloadError', (event) => {
  event.preventDefault()
  reloadOnceForStaleChunk()
})

// in main.js, after app creation, before app.mount
window.addEventListener('unhandledrejection', (event) => {
  const message = String(event.reason?.message || event.reason || '')
  if (message.includes('Element not found')) {
    // Known benign ApexCharts race when a chart's container unmounts mid-update
    event.preventDefault()
    return
  }
  if (STALE_CHUNK_ERROR.test(message)) {
    event.preventDefault()
    reloadOnceForStaleChunk()
  }
})
// Global maintenance: poll + Echo so logged-in users are blocked immediately.
startMaintenanceWatch()

// Mount app
app.mount('#app')
const bootSplash = document.getElementById('boot-splash')
if (bootSplash) {
  requestAnimationFrame(() => {
    bootSplash.classList.add('is-done')
    window.setTimeout(() => bootSplash.remove(), 240)
  })
}
scheduleEchoInit()
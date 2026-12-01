import axios from 'axios'
import Swal from 'sweetalert2'
import {
  getBackgroundAbortSignal,
  waitForLeadBoardPriority,
} from '../composables/leadBoardPriority.js'
import { getApiBaseUrl, getAppOrigin } from '../config/apiBaseUrl.js'
import { attachRequestDiagnostics } from '../utils/requestDiagnostics.js'

export { getApiBaseUrl, getAppOrigin }

export function resolveAuthToken() {
  let token =
    localStorage.getItem('token') ||
    localStorage.getItem('access_token') ||
    sessionStorage.getItem('token')

  if (!token && typeof document !== 'undefined') {
    const cookies = document.cookie.split('; ')
    const tokenCookie = cookies.find((row) => row.startsWith('token='))
    const accessTokenCookie = cookies.find((row) => row.startsWith('access_token='))
    const raw = tokenCookie?.split('=').slice(1).join('=') || accessTokenCookie?.split('=').slice(1).join('=')
    token = raw ? decodeURIComponent(raw) : null
  }

  return token?.trim() || null
}

export function setAuthToken(token) {
  if (!token) return
  const value = String(token).trim()
  localStorage.setItem('token', value)
  sessionStorage.setItem('token', value)
}

export function clearAuthToken() {
  localStorage.removeItem('token')
  localStorage.removeItem('access_token')
  sessionStorage.removeItem('token')
}

let handlingUnauthorized = false

function requestHadAuthHeader(config) {
  const headers = config?.headers || {}
  const auth = headers.Authorization || headers.authorization || headers.get?.('Authorization')
  return Boolean(auth && String(auth).startsWith('Bearer '))
}

function isAuthEndpoint(url = '') {
  const path = String(url)
  return (
    path.includes('/auth/login') ||
    path.includes('/auth/register') ||
    path.includes('/auth/forgot') ||
    path.includes('/auth/reset')
  )
}

function isPublicAuthPage() {
  if (typeof window === 'undefined') return false
  const path = window.location.pathname || ''
  return (
    path.startsWith('/sign-in') ||
    path.startsWith('/sign-up') ||
    path.startsWith('/forgot-password') ||
    path.startsWith('/reset-password')
  )
}

async function handleUnauthorized(error) {
  if (handlingUnauthorized || isPublicAuthPage()) {
    return Promise.reject(error)
  }
  handlingUnauthorized = true

  // Always a plain-language message — the API's own text ("Unauthenticated.",
  // "Token has expired") means nothing to the user.
  try {
    await Swal.fire({
      iconHtml: '<iconify-icon icon="lucide:clock-alert" style="font-size:34px;color:var(--color-primary)"></iconify-icon>',
      customClass: { icon: 'crm-session-icon' },
      title: 'Your session has ended',
      html: 'For your security, you were signed out because your login session finished.<br><strong>Please log in again to continue.</strong>',
      confirmButtonText: 'Log in again',
      allowOutsideClick: false,
      allowEscapeKey: false,
    })
    const { resetSidebarLayout } = await import('../composables/useSidebar.js')
    resetSidebarLayout()
    localStorage.clear()
    sessionStorage.clear()
    // Tell the sign-in page why the user landed there.
    try { sessionStorage.setItem('authNotice', 'session_expired') } catch { /* ignore */ }
    window.location.href = '/sign-in'
  } finally {
    handlingUnauthorized = false
  }

  return Promise.reject(error)
}

let handlingInactive = false

/**
 * The account was set inactive / blocked: log out now. Used by the live
 * `.account.deactivated` event (main.js) and by the API's 403 "Account inactive".
 */
export async function forceInactiveLogout(message) {
  if (handlingInactive || isPublicAuthPage()) return
  handlingInactive = true
  // Drop the token first so nothing else keeps calling the API behind the popup.
  clearAuthToken()
  try {
    await Swal.fire({
      icon: 'warning',
      title: 'Account Inactive',
      text: message || 'Your account has been deactivated. Please contact your administrator.',
      confirmButtonText: 'OK',
      allowOutsideClick: false,
    })
  } finally {
    try {
      const { resetSidebarLayout } = await import('../composables/useSidebar.js')
      resetSidebarLayout()
    } catch {
      // ignore
    }
    localStorage.clear()
    sessionStorage.clear()
    try { sessionStorage.setItem('authNotice', 'account_inactive') } catch { /* ignore */ }
    window.location.href = '/sign-in'
  }
}

const INTERCEPTOR_FLAG = '__crmAuthInterceptorsAttached'

export const BRANCH_VIEW_STORAGE_KEY = 'crm.branchView'

function readBranchView() {
  try {
    const v = localStorage.getItem(BRANCH_VIEW_STORAGE_KEY)
    return v === 'abu_dhabi' || v === 'dubai' ? v : ''
  } catch {
    return ''
  }
}

function attachAuthInterceptor(client) {
  if (client[INTERCEPTOR_FLAG]) return
  client[INTERCEPTOR_FLAG] = true

  client.interceptors.request.use(async (config) => {
    const url = String(config?.url || '')
    const params = config?.params || {}
    const isLeadPoolPage = String(params.paginate) === '1' && String(params.stage_id) === '10'
    // Lead open must never sit behind the board priority hold — users click a card
    // while stages-with-leads is still running (often multi-second on production).
    const isLeadOpenCritical =
      /\/leads\/\d+(?:\/|$|\?)/.test(url) ||
      /\/leads\/get\/duplicate\//.test(url) ||
      /\/leads\/\d+\/history\//.test(url) ||
      /\/leads\/\d+\/comment-portal-links/.test(url) ||
      (/\/stages(?:\?|$)/.test(url) && !url.includes('stages-with-leads'))
    // Global / smart search must stay interactive while the kanban board is loading.
    const isSmartSearch = url.includes('smart-search')
    // Card field settings are part of painting the board (without them cards are title-only).
    const isBoardCardSettings = /\/settings\/kanban(?:\?|$)/.test(url)
    // Stage badge totals + temp/call chips: one request fired right after the board —
    // queuing it behind the post-board shell flood left the chips empty for seconds.
    const isBoardStageCounts = url.includes('/stages/kanban/stage-counts')
    // National Day status is one small request. Lead-open must not cancel it,
    // or the celebration never appears on a lead that opens with the page.
    const isCelebrationStatus = url.includes('/celebrations/uae-national-day/status')
    // The pool list must not wait behind the kanban board request, or the cards
    // stay blank until that board call finishes (often only after a refresh).
    const isDeferrableShell =
      !url.includes('stages-with-leads') &&
      !isLeadPoolPage &&
      !isLeadOpenCritical &&
      !isSmartSearch &&
      !isBoardCardSettings &&
      !isBoardStageCounts &&
      !isCelebrationStatus
    if (isDeferrableShell) {
      await waitForLeadBoardPriority()
      // Allow prioritizeLeadOpen() to free HTTP slots occupied by SAC/dashboard/config.
      const bgSignal = getBackgroundAbortSignal()
      if (bgSignal) {
        if (!config.signal) {
          config.signal = bgSignal
        } else if (typeof AbortSignal !== 'undefined' && typeof AbortSignal.any === 'function') {
          config.signal = AbortSignal.any([config.signal, bgSignal])
        }
      }
    }
    const token = resolveAuthToken()
    if (token) {
      config.headers = config.headers || {}
      config.headers.Authorization = `Bearer ${token}`
    }
    // OIA Abu Dhabi / Dubai view switch (super admin + #30). Server ignores it for others.
    const branchView = readBranchView()
    if (branchView) {
      config.headers = config.headers || {}
      config.headers['X-Branch-View'] = branchView
    }
    return config
  })

  client.interceptors.response.use(
    (response) => response,
    (error) => {
      const status = error.response?.status
      const url = error.config?.url || ''

      // JwtAuthMiddleware: account was set inactive while logged in.
      if (status === 403 && String(error?.response?.data?.message || '') === 'Account inactive') {
        forceInactiveLogout()
        return Promise.reject(error)
      }

      // Global maintenance — block CRM UI immediately for non–super_admin sessions.
      if (status === 503 && (error?.response?.data?.maintenance === true || error?.response?.data?.data?.enabled === true)) {
        import('../composables/useMaintenanceMode.js')
          .then((mod) => mod.applyFromApiError?.(error))
          .catch(() => {})
      }

      if (status === 401 && !isAuthEndpoint(url) && !isPublicAuthPage()) {
        const sentToken = requestHadAuthHeader(error.config)
        const storedToken = resolveAuthToken()
        const serverMessage = String(error?.response?.data?.message || '').toLowerCase()

        // Only force re-login when a token was sent but rejected (expired/invalid).
        if (sentToken && storedToken && !serverMessage.includes('not provided')) {
          return handleUnauthorized(error)
        }
      }

      return Promise.reject(error)
    }
  )
}

const api = axios.create({
  baseURL: getApiBaseUrl(),
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

attachAuthInterceptor(api)
attachRequestDiagnostics(api)

// Keep the default axios singleton in sync for legacy `import axios from 'axios'`.
axios.defaults.baseURL = getApiBaseUrl()
axios.defaults.headers.common['Accept'] = 'application/json'
axios.defaults.headers.common['Content-Type'] = 'application/json'
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'
attachAuthInterceptor(axios)
attachRequestDiagnostics(axios)

export function getApiErrorMessage(error, fallback = 'Request failed') {
  return error?.response?.data?.message || error?.message || fallback
}

export default api

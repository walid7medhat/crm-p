import { shallowRef } from 'vue'
import api, { resolveAuthToken } from '@/plugins/axios'

const DEAL_CONVERTED_CACHE = 'altcrm-deal-converted'
const DEAL_CONVERTED_PENDING = '/__deal_converted_pending__'
const DEAL_CONVERTED_TYPE = 'App\\Notifications\\DealConvertedAlertNotification'

/** Shared payload so the card can render even if it mounts after the Echo event. */
export const dealConvertedCardPayload = shallowRef(null)

const shownKeys = new Set()
let resumeWatchStarted = false
let catchUpInFlight = false

function normalizeCard(detail) {
  if (!detail || typeof detail !== 'object') return null
  const nested = detail.card && typeof detail.card === 'object' ? detail.card : null
  const source = nested || detail
  const leadId = Number(source.lead_id || detail.lead_id || detail.lead?.id) || null
  if (!leadId && !source.client_name && !source.headline) return null

  return {
    headline: source.headline || 'New Lead Converted!',
    client_name: source.client_name || null,
    flag: source.flag || '',
    nationality: source.nationality || null,
    location: source.location || null,
    bedrooms: source.bedrooms || null,
    amount: source.amount || null,
    campaign: source.campaign || null,
    agent_name: source.agent_name || null,
    branch: source.branch || null,
    lead_id: leadId,
    deal_id: source.deal_id || detail.deal_id || null,
    url: source.url || detail.url || (leadId ? `/?lead=${leadId}&deal_converted=1` : null),
    action_type: 'deal_converted',
    type: 'DealConvertedAlertNotification',
    timestamp: source.timestamp || detail.timestamp || null,
    _shown_at: Date.now(),
  }
}

function dedupeKey(card) {
  return `${card.lead_id || 0}:${card.deal_id || 0}:${card.client_name || ''}`
}

/**
 * Show the premium in-app Deal Converted card (OS banners cannot render this UI).
 */
export function showDealConvertedPremiumCard(detail, { force = false } = {}) {
  const card = normalizeCard(detail)
  if (!card) return

  const key = dedupeKey(card)
  if (!force && shownKeys.has(key)) return
  shownKeys.add(key)
  // Bound memory for long-lived PWA sessions.
  if (shownKeys.size > 40) {
    const first = shownKeys.values().next().value
    shownKeys.delete(first)
  }

  dealConvertedCardPayload.value = card
  window.dispatchEvent(new CustomEvent('app-notification', {
    detail: {
      ...card,
      action_type: 'deal_converted',
      type: 'DealConvertedAlertNotification',
    },
  }))
}

export function clearDealConvertedPremiumCard() {
  dealConvertedCardPayload.value = null
}

/** Read + clear a card stashed by the service worker for cold starts. */
export async function consumePendingDealConvertedCard() {
  if (typeof caches === 'undefined') return null
  try {
    const cache = await caches.open(DEAL_CONVERTED_CACHE)
    const response = await cache.match(DEAL_CONVERTED_PENDING)
    if (!response) return null
    await cache.delete(DEAL_CONVERTED_PENDING)
    const data = await response.json()
    return data && typeof data === 'object' ? data : null
  } catch (_) {
    return null
  }
}

/** Fallback when opening from ?deal_converted=1 or resuming after iOS suspension. */
export async function fetchLatestDealConvertedCard(preferredLeadId = null, { maxAgeMs = 5 * 60 * 1000 } = {}) {
  try {
    const res = await api.get('/auth/notifications', {
      params: { type: DEAL_CONVERTED_TYPE },
    })
    const items = Array.isArray(res?.data?.data) ? res.data.data : []
    if (!items.length) return null

    const preferred = preferredLeadId
      ? items.find((n) => Number(n?.data?.lead_id) === Number(preferredLeadId))
      : null
    const item = preferred || items[0]
    const data = item?.data
    if (!data || typeof data !== 'object') return null

    const createdMs = item.created_at ? Date.parse(String(item.created_at).replace(' ', 'T')) : NaN
    if (Number.isFinite(createdMs) && Date.now() - createdMs > maxAgeMs) {
      return null
    }

    return {
      ...data,
      lead_id: Number(data.lead_id) || Number(preferredLeadId) || null,
      timestamp: data.timestamp || item.created_at || null,
      action_type: 'deal_converted',
      type: 'DealConvertedAlertNotification',
    }
  } catch (_) {
    return null
  }
}

/**
 * Opened from a Deal Converted push (?deal_converted=1): show premium card.
 */
export async function hydrateDealConvertedFromUrl() {
  const params = new URLSearchParams(window.location.search || '')
  if (params.get('deal_converted') !== '1') return null

  const leadId = Number(params.get('lead')) || null
  let card = await consumePendingDealConvertedCard()
  if (!card) {
    card = await fetchLatestDealConvertedCard(leadId, { maxAgeMs: 30 * 60 * 1000 })
  }
  if (card) {
    showDealConvertedPremiumCard(card, { force: true })
  }

  try {
    params.delete('deal_converted')
    const next = params.toString()
    const url = `${window.location.pathname}${next ? `?${next}` : ''}${window.location.hash || ''}`
    window.history.replaceState({}, '', url)
  } catch (_) {
    /* ignore */
  }

  return Number(card?.lead_id) || leadId || null
}

/** Keep Pusher auth headers current after long iOS/Android PWA suspensions. */
export function refreshEchoAuthHeaders() {
  const token = resolveAuthToken()
  if (!token || !window.Echo) return

  try {
    if (window.Echo.options?.auth?.headers) {
      window.Echo.options.auth.headers.Authorization = `Bearer ${token}`
      window.Echo.options.auth.headers.Accept = 'application/json'
    }
    const pusher = window.Echo.connector?.pusher
    if (pusher?.config?.auth?.headers) {
      pusher.config.auth.headers.Authorization = `Bearer ${token}`
      pusher.config.auth.headers.Accept = 'application/json'
    }
    const state = pusher?.connection?.state
    if (state === 'disconnected' || state === 'failed' || state === 'unavailable') {
      pusher.connect()
    }
  } catch (_) {
    /* best-effort */
  }
}

/**
 * After iOS/Android resumes the PWA, recover any Deal Converted card missed while
 * Echo/Pusher was suspended. OS Web Push may already have shown; this shows the
 * in-app premium card once the CRM is visible again.
 */
export async function catchUpDealConvertedCard() {
  if (catchUpInFlight) return null
  catchUpInFlight = true
  try {
    refreshEchoAuthHeaders()

    const pending = await consumePendingDealConvertedCard()
    if (pending) {
      showDealConvertedPremiumCard(pending)
      return pending
    }

    const latest = await fetchLatestDealConvertedCard(null, { maxAgeMs: 5 * 60 * 1000 })
    if (latest) {
      showDealConvertedPremiumCard(latest)
      return latest
    }
    return null
  } finally {
    catchUpInFlight = false
  }
}

/** Idempotent resume watchers for mobile PWA lifecycle. */
export function startDealConvertedResumeWatch() {
  if (resumeWatchStarted || typeof document === 'undefined') return
  resumeWatchStarted = true

  const onVisible = () => {
    if (document.visibilityState && document.visibilityState !== 'visible') return
    catchUpDealConvertedCard()
  }

  document.addEventListener('visibilitychange', onVisible)
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) onVisible()
  })
  window.addEventListener('focus', () => {
    // Soft resume when switching back to the installed PWA.
    refreshEchoAuthHeaders()
  })
}

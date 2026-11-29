import { shallowRef } from 'vue'
import api, { resolveAuthToken } from '@/plugins/axios'
import { dccEchoSnapshot, dccLog } from '@/composables/dealConvertedDiagnostics.js'

const DEAL_CONVERTED_CACHE = 'altcrm-deal-converted'
const DEAL_CONVERTED_PENDING = '/__deal_converted_pending__'
const DEAL_CONVERTED_TYPE = 'App\\Notifications\\DealConvertedAlertNotification'

/** Shared payload so the card can render even if it mounts after the Echo event. */
export const dealConvertedCardPayload = shallowRef(null)

const shownKeys = new Set()
let resumeWatchStarted = false
let catchUpInFlight = false

/**
 * Laravel stores timestamps in UTC (APP_TIMEZONE default UTC).
 * Parsing "Y-m-d H:i:s" as local time on iPhone (UTC+4) made recent rows look hours old
 * and catch-up discarded them — a primary mobile failure mode.
 */
export function parseServerDateMs(value) {
  if (!value) return NaN
  const s = String(value).trim()
  if (/Z$|[+-]\d{2}:?\d{2}$/.test(s)) {
    return Date.parse(s)
  }
  if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(\.\d+)?$/.test(s)) {
    return Date.parse(s.replace(' ', 'T') + 'Z')
  }
  return Date.parse(s)
}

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
  return `${card.lead_id || 0}:${card.deal_id || 0}`
}

/**
 * Show the premium in-app Deal Converted card (OS banners cannot render this UI).
 */
export function showDealConvertedPremiumCard(detail, { force = false } = {}) {
  const card = normalizeCard(detail)
  if (!card) {
    dccLog('show.skip_normalize', { force })
    return
  }

  const key = dedupeKey(card)
  if (!force && shownKeys.has(key)) {
    dccLog('show.skip_dedupe', { lead_id: card.lead_id, deal_id: card.deal_id, force })
    return
  }
  shownKeys.add(key)
  if (shownKeys.size > 40) {
    const first = shownKeys.values().next().value
    shownKeys.delete(first)
  }

  dealConvertedCardPayload.value = card
  dccLog('show.apply', {
    lead_id: card.lead_id,
    deal_id: card.deal_id,
    force,
    has_payload_ref: true,
  })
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
  dccLog('show.clear')
}

/** Read + clear a card stashed by the service worker for cold starts. */
export async function consumePendingDealConvertedCard() {
  if (typeof caches === 'undefined') {
    dccLog('stash.unavailable')
    return null
  }
  try {
    const cache = await caches.open(DEAL_CONVERTED_CACHE)
    const response = await cache.match(DEAL_CONVERTED_PENDING)
    if (!response) {
      dccLog('stash.miss')
      return null
    }
    await cache.delete(DEAL_CONVERTED_PENDING)
    const data = await response.json()
    dccLog('stash.hit', { lead_id: data?.lead_id || null })
    return data && typeof data === 'object' ? data : null
  } catch (error) {
    dccLog('stash.error', { error: error?.name || 'error' })
    return null
  }
}

/** Fallback when opening from ?deal_converted=1 or resuming after iOS suspension. */
export async function fetchLatestDealConvertedCard(preferredLeadId = null, { maxAgeMs = 30 * 60 * 1000 } = {}) {
  try {
    const res = await api.get('/auth/notifications', {
      params: { type: DEAL_CONVERTED_TYPE },
    })
    const items = Array.isArray(res?.data?.data) ? res.data.data : []
    dccLog('api.list', {
      count: items.length,
      preferredLeadId,
      maxAgeMs,
    })
    if (!items.length) return null

    const preferred = preferredLeadId
      ? items.find((n) => Number(n?.data?.lead_id) === Number(preferredLeadId))
      : null
    // Prefer newest unread, else newest overall.
    const unread = items.find((n) => !n.is_read && n?.data?.action_type === 'deal_converted')
    const item = preferred || unread || items[0]
    const data = item?.data
    if (!data || typeof data !== 'object') return null

    const createdMs = parseServerDateMs(item.created_at || data.timestamp)
    const ageMs = Number.isFinite(createdMs) ? Date.now() - createdMs : null
    // Unread rows are eligible longer; read rows still allowed within maxAgeMs.
    const ageLimit = item.is_read ? maxAgeMs : Math.max(maxAgeMs, 60 * 60 * 1000)
    if (ageMs !== null && ageMs > ageLimit) {
      dccLog('api.skip_age', {
        lead_id: data.lead_id || null,
        ageMs,
        ageLimit,
        is_read: !!item.is_read,
        created_at: item.created_at || null,
      })
      return null
    }

    dccLog('api.hit', {
      lead_id: data.lead_id || null,
      ageMs,
      is_read: !!item.is_read,
    })

    return {
      ...data,
      lead_id: Number(data.lead_id) || Number(preferredLeadId) || null,
      timestamp: data.timestamp || item.created_at || null,
      action_type: 'deal_converted',
      type: 'DealConvertedAlertNotification',
    }
  } catch (error) {
    dccLog('api.error', { error: error?.name || 'error' })
    return null
  }
}

/**
 * Opened from a Deal Converted push (?deal_converted=1): show premium card.
 */
export async function hydrateDealConvertedFromUrl() {
  const params = new URLSearchParams(window.location.search || '')
  if (params.get('deal_converted') !== '1') return null

  dccLog('hydrate.url_start', { lead: params.get('lead') })
  const leadId = Number(params.get('lead')) || null
  let card = await consumePendingDealConvertedCard()
  if (!card) {
    card = await fetchLatestDealConvertedCard(leadId, { maxAgeMs: 60 * 60 * 1000 })
  }
  if (card) {
    showDealConvertedPremiumCard(card, { force: true })
  } else {
    dccLog('hydrate.url_empty')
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
  if (!token || !window.Echo) {
    dccLog('echo.refresh_skip', { hasToken: !!token, hasEcho: !!window.Echo, ...dccEchoSnapshot() })
    return
  }

  try {
    if (window.Echo.options?.auth?.headers) {
      window.Echo.options.auth.headers.Authorization = `Bearer ${token}`
      window.Echo.options.auth.headers.Accept = 'application/json'
    }
    const pusher = window.Echo.connector?.pusher
    // Avoid assigning through a getter-only headers proxy; resolveAuthToken is used on read.
    const state = pusher?.connection?.state
    dccLog('echo.refresh', { state, ...dccEchoSnapshot() })
    if (state === 'disconnected' || state === 'failed' || state === 'unavailable') {
      pusher.connect()
    }
  } catch (error) {
    dccLog('echo.refresh_error', { error: error?.name || 'error' })
  }
}

/**
 * After iOS/Android resumes the PWA, recover any Deal Converted card missed while
 * Echo/Pusher was suspended. OS Web Push may already have shown; this shows the
 * in-app premium card once the CRM is visible again.
 */
export async function catchUpDealConvertedCard() {
  if (catchUpInFlight) {
    dccLog('catchup.busy')
    return null
  }
  catchUpInFlight = true
  try {
    dccLog('catchup.start', dccEchoSnapshot())
    refreshEchoAuthHeaders()

    const pending = await consumePendingDealConvertedCard()
    if (pending) {
      // force: stash means a push arrived while JS was suspended — always show.
      showDealConvertedPremiumCard(pending, { force: true })
      dccLog('catchup.from_stash', { lead_id: pending.lead_id || null })
      return pending
    }

    const latest = await fetchLatestDealConvertedCard(null, { maxAgeMs: 30 * 60 * 1000 })
    if (latest) {
      showDealConvertedPremiumCard(latest, { force: true })
      dccLog('catchup.from_api', { lead_id: latest.lead_id || null })
      return latest
    }
    dccLog('catchup.empty')
    return null
  } finally {
    catchUpInFlight = false
  }
}

/** Idempotent resume watchers for mobile PWA lifecycle. */
export function startDealConvertedResumeWatch() {
  if (resumeWatchStarted || typeof document === 'undefined') return
  resumeWatchStarted = true
  dccLog('resume.watch_started', dccEchoSnapshot())

  const onVisible = () => {
    if (document.visibilityState && document.visibilityState !== 'visible') return
    dccLog('resume.visible', dccEchoSnapshot())
    catchUpDealConvertedCard()
  }

  document.addEventListener('visibilitychange', onVisible)
  window.addEventListener('pageshow', (event) => {
    dccLog('resume.pageshow', { persisted: !!event.persisted })
    onVisible()
  })
  window.addEventListener('focus', () => {
    dccLog('resume.focus')
    refreshEchoAuthHeaders()
    // iOS often fires focus without a useful visibility flip after notification tap.
    catchUpDealConvertedCard()
  })
}

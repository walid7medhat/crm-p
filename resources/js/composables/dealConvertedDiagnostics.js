/**
 * Temporary Deal Converted diagnostics.
 * Enable with: localStorage.setItem('dcc_debug', '1') then reload
 * or open CRM with ?dcc_debug=1
 *
 * Logs never include client phone/email/name — only ids, channel, and lifecycle flags.
 */

function enabled() {
  try {
    if (typeof window === 'undefined') return false
    if (import.meta.env.DEV) return true
    if (new URLSearchParams(window.location.search).get('dcc_debug') === '1') return true
    return localStorage.getItem('dcc_debug') === '1'
  } catch (_) {
    return false
  }
}

function platformInfo() {
  const ua = typeof navigator !== 'undefined' ? navigator.userAgent : ''
  const standalone = typeof window !== 'undefined' && (
    window.matchMedia?.('(display-mode: standalone)')?.matches
    || window.navigator?.standalone === true
  )
  return {
    standalone: !!standalone,
    hidden: typeof document !== 'undefined' ? document.hidden : null,
    visibility: typeof document !== 'undefined' ? document.visibilityState : null,
    ios: /iPhone|iPad|iPod/i.test(ua),
    android: /Android/i.test(ua),
    mobile: /Mobi|Android|iPhone|iPad|iPod/i.test(ua),
    w: typeof window !== 'undefined' ? window.innerWidth : null,
    h: typeof window !== 'undefined' ? window.innerHeight : null,
  }
}

export function dccLog(stage, details = {}) {
  if (!enabled()) return
  const safe = { ...details }
  // Strip accidental PII keys if callers pass full payloads.
  for (const key of ['client_name', 'flag', 'nationality', 'location', 'campaign', 'agent_name', 'branch', 'body', 'message', 'title', 'headline']) {
    if (key in safe) delete safe[key]
  }
  // eslint-disable-next-line no-console
  console.info('[DCC]', stage, {
    t: new Date().toISOString(),
    ...platformInfo(),
    ...safe,
  })
}

export function dccEchoSnapshot() {
  try {
    const pusher = window.Echo?.connector?.pusher
    const state = pusher?.connection?.state || 'no-echo'
    const socketId = pusher?.connection?.socket_id || null
    const channels = pusher?.channels?.channels
      ? Object.keys(pusher.channels.channels)
      : []
    return { state, socketId, channels }
  } catch (_) {
    return { state: 'error', socketId: null, channels: [] }
  }
}

/**
 * UAE National Day viewer state.
 *
 * One fetch when the CRM shell opens, then Echo on crm-campaigns
 * (`.uae-national-day.updated`) for global start/stop. No interval polling.
 * Preview is per admin and is never broadcast.
 *
 * Mirrors the birthday celebration: a shared module ref, one decorative layer,
 * and a header badge that only reads this state.
 */
import { computed, ref } from 'vue'
import api, { resolveAuthToken } from '@/plugins/axios'

const globalActive = ref(false)
const preview = ref(false)
const settings = ref(null)
const revision = ref('')

let seq = 0
let fetchedForToken = ''
let echoBound = false
let echoReadyHooked = false
let visibilityBound = false
let lastFetchAt = 0

const VISIBLE_REFETCH_MS = 10 * 60 * 1000

export const uaeNationalDayActive = computed(() => (globalActive.value || preview.value) && !!settings.value)

export const uaeNationalDayBadgeVisible = computed(
  () => uaeNationalDayActive.value && settings.value?.show_badge !== false,
)

export function useUaeNationalDay() {
  return {
    globalActive,
    preview,
    settings,
    revision,
    active: uaeNationalDayActive,
    badgeVisible: uaeNationalDayBadgeVisible,
    status: computed(() => {
      if (preview.value && !globalActive.value) return 'preview'
      if (globalActive.value) return 'active'
      return 'inactive'
    }),
  }
}

function normalizeSettings(raw) {
  if (!raw || typeof raw !== 'object') return null
  const intensity = ['subtle', 'normal', 'festive'].includes(raw.intensity) ? raw.intensity : 'subtle'
  const message = typeof raw.welcome_message === 'string' ? raw.welcome_message.slice(0, 180) : ''
  return {
    show_flags: raw.show_flags !== false,
    show_badge: raw.show_badge !== false,
    show_decorations: raw.show_decorations !== false,
    intensity,
    welcome_message: message,
  }
}

function syncRoot() {
  if (typeof document === 'undefined') return
  const on = (globalActive.value || preview.value) && !!settings.value
  document.documentElement.classList.toggle('uae-national-day-on', on)
  if (!on) document.documentElement.classList.remove('uae-nd-paused')
}

function applyViewer(data) {
  if (!data || typeof data !== 'object') return
  globalActive.value = !!data.global_active
  preview.value = !!data.preview
  if (data.revision) revision.value = String(data.revision)
  settings.value = data.active ? normalizeSettings(data.settings || {}) : null
  syncRoot()
}

/** Keep the open shell in sync when the control center loads or saves. */
export function adoptUaeNationalDayAdmin(data) {
  if (!data?.viewer) return
  seq += 1
  applyViewer(data.viewer)
}

export function applyUaeNationalDayBroadcast(payload) {
  if (!payload || typeof payload !== 'object') return
  seq += 1
  globalActive.value = !!payload.global_active
  if (payload.revision) revision.value = String(payload.revision)
  if (globalActive.value) {
    settings.value = normalizeSettings(payload.settings || {})
  } else if (!preview.value) {
    settings.value = null
  }
  syncRoot()
  // Broadcasts do not include a private preview. Re-read status so a preview
  // that was still loading is not thrown away with the global-off event.
  if (!globalActive.value && !preview.value && resolveAuthToken()) {
    fetchUaeNationalDayStatus()
  }
}

export function resetUaeNationalDay() {
  seq += 1
  fetchedForToken = ''
  globalActive.value = false
  preview.value = false
  settings.value = null
  revision.value = ''
  clearFallback()
  syncRoot()
}

export async function fetchUaeNationalDayStatus() {
  if (!resolveAuthToken()) return null
  const my = ++seq
  lastFetchAt = Date.now()
  try {
    const res = await api.get('/celebrations/uae-national-day/status')
    if (my !== seq) return null
    const data = res?.data?.data ?? null
    applyViewer(data)
    return data
  } catch (error) {
    if (my !== seq) return null
    if (error?.response?.status === 401) {
      fetchedForToken = ''
      return null
    }
    // A cancelled background request must not leave the shell dark for the session.
    if (!error?.response && resolveAuthToken()) {
      await new Promise((resolve) => setTimeout(resolve, 700))
      if (my !== seq || !resolveAuthToken()) return null
      try {
        const res = await api.get('/celebrations/uae-national-day/status')
        if (my !== seq) return null
        const data = res?.data?.data ?? null
        applyViewer(data)
        return data
      } catch {
        fetchedForToken = ''
      }
    }
    return null
  }
}

async function mutate(path, method) {
  seq += 1
  const res = method === 'delete'
    ? await api.delete(path)
    : await api.post(path)
  seq += 1
  const data = res?.data?.data ?? null
  if (data?.viewer) applyViewer(data.viewer)
  return data
}

export function startUaeNationalDay() {
  return mutate('/celebrations/uae-national-day/start', 'post')
}

export function stopUaeNationalDay() {
  return mutate('/celebrations/uae-national-day/stop', 'post')
}

export function previewUaeNationalDay() {
  return mutate('/celebrations/uae-national-day/preview', 'post')
}

export function endUaeNationalDayPreview() {
  return mutate('/celebrations/uae-national-day/preview', 'delete')
}

let fallbackTimer = null
const FALLBACK_MS = 90_000

function clearFallback() {
  if (fallbackTimer) {
    clearInterval(fallbackTimer)
    fallbackTimer = null
  }
}

/** Only when Echo is unavailable. Live push does not poll. */
function armFallback() {
  if (fallbackTimer || echoBound || typeof window === 'undefined') return
  fallbackTimer = window.setInterval(() => {
    if (echoBound) {
      clearFallback()
      return
    }
    if (typeof document !== 'undefined' && document.hidden) return
    if (!resolveAuthToken()) return
    fetchUaeNationalDayStatus()
  }, FALLBACK_MS)
}

function bindEcho() {
  if (echoBound || typeof window === 'undefined' || !window.Echo) return
  try {
    window.Echo.private('crm-campaigns').listen('.uae-national-day.updated', (payload) => {
      applyUaeNationalDayBroadcast(payload)
    })
    echoBound = true
    clearFallback()
  } catch {
    /* push is optional; the slow fallback still corrects state */
  }
}

function ensureEcho() {
  bindEcho()
  if (echoBound || echoReadyHooked || typeof window === 'undefined') return
  echoReadyHooked = true
  window.addEventListener('echo-ready', bindEcho)
}

function ensureVisibility() {
  if (visibilityBound || typeof document === 'undefined') return
  visibilityBound = true
  document.addEventListener('visibilitychange', () => {
    const hidden = document.hidden
    if ((globalActive.value || preview.value) && settings.value) {
      document.documentElement.classList.toggle('uae-nd-paused', hidden)
    }
    if (hidden) return
    if (!resolveAuthToken()) return
    if (Date.now() - lastFetchAt < VISIBLE_REFETCH_MS) return
    fetchUaeNationalDayStatus()
  })
}

/** Idempotent. Call when the authenticated shell is on screen. */
export function startUaeNationalDayWatch() {
  const token = resolveAuthToken()
  if (!token) return
  ensureEcho()
  ensureVisibility()
  armFallback()
  if (fetchedForToken === token) return
  fetchedForToken = token
  fetchUaeNationalDayStatus()
}

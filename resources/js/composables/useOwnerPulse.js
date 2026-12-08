import { ref } from 'vue'
import api from '@/plugins/axios'

const HOUR_MS = 60 * 60 * 1000

const available = ref(false)
const pendingCount = ref(0)
const open = ref(false)
const loading = ref(false)
const closing = ref(false)
const error = ref('')
const briefing = ref(null)

let running = false
let prompted = false
let initialRetryUsed = false
let timer = 0
let lastFetchAt = 0
let onVisible = null

function readUser() {
  try {
    return JSON.parse(localStorage.getItem('user') || 'null')
  } catch {
    return null
  }
}

function eligibility() {
  const user = readUser()
  if (!user?.id) return 'no'
  const roles = Array.isArray(user.roles) ? user.roles : []
  const roleName = String(user.role_name || '').toLowerCase().replace(/\s+/g, '_')
  const permissions = Array.isArray(user.permissions) ? user.permissions : []
  if (
    user.can_owner_pulse === true
    || Number(user.id) === 30
    // Branch viewers: same modal, own branch's leads only (scoped server-side).
    || permissions.includes('view-branch-activity-update')
    || roles.includes('super_admin')
    || roleName === 'super_admin'
  ) {
    return 'yes'
  }
  return 'no'
}

export function useOwnerPulse() {
  return {
    available,
    pendingCount,
    open,
    loading,
    closing,
    error,
    briefing,
    openPulse,
    closePulse,
    reloadBriefing,
    loadMore,
  }
}

export function startOwnerPulse() {
  if (running || eligibility() === 'no') return
  running = true
  prompted = false
  initialRetryUsed = false
  refreshPending({ autoOpen: true })
  timer = window.setInterval(() => refreshPending({ autoOpen: false }), HOUR_MS)
  onVisible = () => {
    if (document.visibilityState !== 'visible') return
    if (Date.now() - lastFetchAt >= HOUR_MS) refreshPending({ autoOpen: false })
  }
  document.addEventListener('visibilitychange', onVisible)
}

export function stopOwnerPulse() {
  running = false
  prompted = false
  open.value = false
  available.value = false
  pendingCount.value = 0
  briefing.value = null
  if (timer) window.clearInterval(timer)
  timer = 0
  if (onVisible) document.removeEventListener('visibilitychange', onVisible)
  onVisible = null
}

async function refreshPending({ autoOpen }) {
  if (eligibility() === 'no') {
    available.value = false
    pendingCount.value = 0
    return
  }

  try {
    const { data } = await api.get('/owner-pulse/pending')
    lastFetchAt = Date.now()
    available.value = true
    pendingCount.value = Number(data?.data?.count || 0)
    error.value = ''
    if (autoOpen) {
      prompted = true
      if (pendingCount.value > 0) await openPulse()
    }
  } catch (err) {
    const status = err?.response?.status
    if (status === 401 || status === 403) {
      available.value = false
      pendingCount.value = 0
      prompted = true
      return
    }
    if (autoOpen && !initialRetryUsed) {
      initialRetryUsed = true
      window.setTimeout(() => {
        if (running && !prompted) refreshPending({ autoOpen: true })
      }, 15000)
    }
  }
}

export async function openPulse() {
  open.value = true
  await reloadBriefing()
}

export async function reloadBriefing() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/owner-pulse')
    briefing.value = data?.data || null
    if (briefing.value && typeof briefing.value.pending_count === 'number') {
      pendingCount.value = Math.max(pendingCount.value, briefing.value.pending_count)
    }
  } catch (err) {
    error.value = err?.response?.data?.message || 'Could not load this update.'
  } finally {
    loading.value = false
  }
}

export async function loadMore(section) {
  const snapshot = briefing.value
  const last = section?.items?.[section.items.length - 1]
  if (!snapshot?.snapshot_at || !last?.id) return
  const { data } = await api.get('/owner-pulse/events', {
    params: {
      category: section.key,
      before_id: last.id,
      snapshot_at: snapshot.snapshot_at,
      through_event_id: snapshot.through_event_id,
    },
  })
  const page = data?.data || {}
  const existing = new Set(section.items.map((item) => item.id))
  for (const item of page.items || []) {
    if (!existing.has(item.id)) section.items.push(item)
  }
  section.has_more = !!page.has_more
}

export async function closePulse() {
  const snapshot = briefing.value
  if (!snapshot?.snapshot_at) {
    open.value = false
    return
  }
  closing.value = true
  error.value = ''
  try {
    const { data } = await api.post('/owner-pulse/acknowledge', {
      snapshot_at: snapshot.snapshot_at,
      through_event_id: snapshot.through_event_id || 0,
    })
    pendingCount.value = Number(data?.data?.count || 0)
    open.value = false
    briefing.value = null
  } catch (err) {
    error.value = err?.response?.data?.message || 'Could not save this briefing. It is still here.'
  } finally {
    closing.value = false
  }
}

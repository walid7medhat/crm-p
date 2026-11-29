/* Push-only service worker. No fetch handler, so it does not cache or change CRM assets. */
const ALT_CRM_ICON = '/assets/images/pwa/icon-192.png'

function leadViewPath(data) {
  const rawUrl = data && typeof data.url === 'string' ? data.url : ''
  const leadId = Number(data && data.lead_id)
  if (!Number.isInteger(leadId) || leadId < 1) return ''

  try {
    const parsed = new URL(rawUrl || ('/?lead=' + leadId), self.location.origin)
    if (parsed.origin !== self.location.origin) return ''
    if (parsed.pathname !== '/' && parsed.pathname !== '') return ''
    const urlLead = Number(parsed.searchParams.get('lead'))
    if (urlLead !== leadId) return ''
    return '/?lead=' + leadId
  } catch (_) {
    return '/?lead=' + leadId
  }
}

function notificationType(parsed) {
  return typeof parsed?.type === 'string' && parsed.type ? parsed.type : 'lead_assignment'
}

self.addEventListener('push', (event) => {
  const fallback = {
    title: 'New Lead Assigned',
    body: 'A new lead has been assigned to you.',
  }

  let payload = fallback
  let leadPath = ''
  let leadId = null
  let type = 'lead_assignment'
  try {
    if (event.data) {
      const parsed = event.data.json()
      type = notificationType(parsed)
      leadId = Number(parsed.lead_id) || null
      leadPath = leadViewPath({ ...parsed, type })
      payload = {
        title: typeof parsed.title === 'string' && parsed.title ? parsed.title : fallback.title,
        body: typeof parsed.body === 'string' && parsed.body ? parsed.body : fallback.body,
      }
    }
  } catch (_) {
    payload = fallback
  }

  event.waitUntil((async () => {
    const existing = await self.registration.getNotifications()
    const count = existing.length + 1
    const tag = leadId
      ? (type === 'deal_converted' ? `deal-converted-${leadId}` : `lead-assignment-${leadId}`)
      : `${type}-${Date.now()}`

    const options = {
      body: payload.body,
      icon: ALT_CRM_ICON,
      badge: ALT_CRM_ICON,
      tag,
      renotify: type === 'deal_converted',
      data: { url: leadPath, lead_id: leadId, type, count },
    }

    // Android Chrome: up to 2 actions. iOS Safari ignores actions.
    const maxActions = Number(self.Notification?.maxActions || 0)
    if (type === 'deal_converted' && maxActions >= 2) {
      options.actions = [
        { action: 'view_lead', title: 'View Lead' },
        { action: 'dismiss', title: 'Dismiss' },
      ]
    }

    await self.registration.showNotification(payload.title, options)
    if (typeof navigator.setAppBadge === 'function') {
      await navigator.setAppBadge(count)
    }
  })())
})

self.addEventListener('notificationclick', (event) => {
  const data = event.notification.data || {}
  const action = event.action || ''

  event.notification.close()

  if (action === 'dismiss') {
    event.waitUntil((async () => {
      if (typeof navigator.clearAppBadge === 'function') {
        await navigator.clearAppBadge()
      }
    })())
    return
  }

  const path = leadViewPath(data)
  if (!path) return
  const target = new URL(path, self.location.origin).href
  const messageType = data.type === 'deal_converted' ? 'deal_converted' : 'lead_assignment'

  event.waitUntil((async () => {
    if (typeof navigator.clearAppBadge === 'function') {
      await navigator.clearAppBadge()
    }

    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    for (const client of windows) {
      if (!client.url.startsWith(self.location.origin)) continue
      if ('focus' in client) await client.focus()
      if ('navigate' in client) {
        try {
          await client.navigate(target)
          return
        } catch (_) {
          /* Fall through to a message the open CRM can handle. */
        }
      }
      client.postMessage({ type: messageType, lead_id: Number(data.lead_id), url: path })
      return
    }

    if (self.clients.openWindow) {
      await self.clients.openWindow(target)
    }
  })())
})

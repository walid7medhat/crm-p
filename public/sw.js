/* Push-only service worker. No fetch handler, so it does not cache or change CRM assets. */
const ALT_CRM_ICON = '/assets/images/pwa/icon-192.png'
const DEAL_CONVERTED_CACHE = 'altcrm-deal-converted'
const DEAL_CONVERTED_PENDING = '/__deal_converted_pending__'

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
    const dealConverted = parsed.searchParams.get('deal_converted') === '1'
      || data.type === 'deal_converted'
    return dealConverted
      ? ('/?lead=' + leadId + '&deal_converted=1')
      : ('/?lead=' + leadId)
  } catch (_) {
    return '/?lead=' + leadId
  }
}

function notificationType(parsed) {
  return typeof parsed?.type === 'string' && parsed.type ? parsed.type : 'lead_assignment'
}

function readCard(parsed) {
  if (!parsed || typeof parsed.card !== 'object' || parsed.card === null) return null
  return parsed.card
}

async function stashDealConvertedCard(card, leadId) {
  if (!card || typeof card !== 'object') return
  try {
    const payload = {
      ...card,
      lead_id: Number(card.lead_id || leadId) || null,
      action_type: 'deal_converted',
      type: 'DealConvertedAlertNotification',
    }
    const cache = await caches.open(DEAL_CONVERTED_CACHE)
    await cache.put(
      DEAL_CONVERTED_PENDING,
      new Response(JSON.stringify(payload), {
        headers: { 'Content-Type': 'application/json' },
      })
    )
  } catch (_) {
    /* Cache is best-effort for cold-start opens. */
  }
}

async function broadcastDealConvertedCard(card, leadId, url) {
  if (!card) return
  const message = {
    type: 'deal_converted_card',
    lead_id: Number(leadId) || Number(card.lead_id) || null,
    url: url || card.url || '',
    card: {
      ...card,
      lead_id: Number(card.lead_id || leadId) || null,
      action_type: 'deal_converted',
      type: 'DealConvertedAlertNotification',
    },
  }
  const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
  for (const client of windows) {
    if (!client.url.startsWith(self.location.origin)) continue
    client.postMessage(message)
  }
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
  let card = null
  try {
    if (event.data) {
      const parsed = event.data.json()
      type = notificationType(parsed)
      leadId = Number(parsed.lead_id) || null
      leadPath = leadViewPath({ ...parsed, type })
      card = readCard(parsed)
      payload = {
        title: typeof parsed.title === 'string' && parsed.title ? parsed.title : fallback.title,
        body: typeof parsed.body === 'string' && parsed.body ? parsed.body : fallback.body,
      }
    }
  } catch (_) {
    payload = fallback
  }

  event.waitUntil((async () => {
    if (type === 'deal_converted' && card) {
      await stashDealConvertedCard(card, leadId)
      await broadcastDealConvertedCard(card, leadId, leadPath)

      // If ALT CRM is already open, prefer the in-app premium card.
      const openClients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
      const crmOpen = openClients.some((client) => {
        if (!client.url.startsWith(self.location.origin)) return false
        if (client.focused) return true
        return client.visibilityState === 'visible'
      })
      if (crmOpen) {
        if (typeof navigator.setAppBadge === 'function') {
          const existing = await self.registration.getNotifications()
          await navigator.setAppBadge(existing.length + 1)
        }
        return
      }
    }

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
      data: { url: leadPath, lead_id: leadId, type, count, card },
    }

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
  const card = data.card && typeof data.card === 'object' ? data.card : null

  event.waitUntil((async () => {
    if (typeof navigator.clearAppBadge === 'function') {
      await navigator.clearAppBadge()
    }

    if (data.type === 'deal_converted' && card) {
      await stashDealConvertedCard(card, data.lead_id)
    }

    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    for (const client of windows) {
      if (!client.url.startsWith(self.location.origin)) continue
      if ('focus' in client) await client.focus()
      if (data.type === 'deal_converted' && card) {
        client.postMessage({
          type: 'deal_converted_card',
          lead_id: Number(data.lead_id),
          url: path,
          card: {
            ...card,
            lead_id: Number(data.lead_id) || Number(card.lead_id) || null,
            action_type: 'deal_converted',
            type: 'DealConvertedAlertNotification',
          },
        })
      }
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
      const newClient = await self.clients.openWindow(target)
      if (newClient && data.type === 'deal_converted' && card) {
        try {
          newClient.postMessage({
            type: 'deal_converted_card',
            lead_id: Number(data.lead_id),
            url: path,
            card: {
              ...card,
              lead_id: Number(data.lead_id) || Number(card.lead_id) || null,
              action_type: 'deal_converted',
              type: 'DealConvertedAlertNotification',
            },
          })
        } catch (_) {
          /* Stash covers clients that are not ready for postMessage yet. */
        }
      }
    }
  })())
})

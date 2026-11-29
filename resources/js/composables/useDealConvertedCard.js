import api from '@/plugins/axios'

const DEAL_CONVERTED_CACHE = 'altcrm-deal-converted'
const DEAL_CONVERTED_PENDING = '/__deal_converted_pending__'
const DEAL_CONVERTED_TYPE = 'App\\Notifications\\DealConvertedAlertNotification'

/**
 * Show the premium in-app Deal Converted card (OS banners cannot render this UI).
 */
export function showDealConvertedPremiumCard(detail) {
  if (!detail || typeof detail !== 'object') return
  const leadId = Number(detail.lead_id || detail.lead?.id || detail.card?.lead_id) || null
  const card = detail.card && typeof detail.card === 'object' ? detail.card : detail
  window.dispatchEvent(new CustomEvent('app-notification', {
    detail: {
      ...card,
      lead_id: leadId || card.lead_id || null,
      action_type: 'deal_converted',
      type: 'DealConvertedAlertNotification',
    },
  }))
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

/** Fallback when opening from ?deal_converted=1 without a stashed SW card. */
export async function fetchLatestDealConvertedCard(preferredLeadId = null) {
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

    return {
      ...data,
      lead_id: Number(data.lead_id) || Number(preferredLeadId) || null,
      action_type: 'deal_converted',
      type: 'DealConvertedAlertNotification',
    }
  } catch (_) {
    return null
  }
}

/**
 * Opened from a Deal Converted push (?deal_converted=1): show premium card.
 * Returns the lead id when known.
 */
export async function hydrateDealConvertedFromUrl() {
  const params = new URLSearchParams(window.location.search || '')
  if (params.get('deal_converted') !== '1') return null

  const leadId = Number(params.get('lead')) || null
  let card = await consumePendingDealConvertedCard()
  if (!card) {
    card = await fetchLatestDealConvertedCard(leadId)
  }
  if (card) {
    showDealConvertedPremiumCard(card)
  }

  // Clean the flag so a refresh does not keep reopening the card.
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

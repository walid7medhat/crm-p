const DEAL_CONVERTED_CACHE = 'altcrm-deal-converted'
const DEAL_CONVERTED_PENDING = '/__deal_converted_pending__'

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

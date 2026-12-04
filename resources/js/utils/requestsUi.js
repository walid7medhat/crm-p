// Display-only helpers for the request pages (All Requests, My Requests).
// They only choose icons and labels; no request logic lives here.

const TYPE_ICONS = {
  viewing: 'ri-eye-line',
  unit_number: 'ri-hashtag',
  owner_data: 'ri-user-star-line',
}

export const requestTypeIcon = (type) => TYPE_ICONS[type] || 'ri-file-list-3-line'

/**
 * How long a request has waited for a reply, e.g. { label: '5h', level: 'fresh' }.
 * Levels: fresh (< 12h), slow (12-24h), late (1-7 days), stale (a week or more).
 */
export const waitingInfo = (createdAt) => {
  const start = createdAt ? new Date(createdAt).getTime() : NaN
  if (!Number.isFinite(start)) return { label: '', level: 'fresh' }
  const minutes = Math.max(0, Math.floor((Date.now() - start) / 60000))
  const hours = Math.floor(minutes / 60)
  const days = Math.floor(hours / 24)
  let label
  if (minutes < 1) label = 'just now'
  else if (minutes < 60) label = `${minutes}m`
  else if (hours < 48) label = `${hours}h`
  else label = `${days} days`
  const level = days >= 7 ? 'stale' : hours >= 24 ? 'late' : hours >= 12 ? 'slow' : 'fresh'
  return { label, level }
}

const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

/**
 * A viewing's calendar tile: { mon: 'Mar', day: '24', time: '02:00 PM', rel: 'In 3 days', state }.
 * state: today | upcoming | past (unknown dates count as upcoming).
 */
export const viewingInfo = (fullDatetime, formattedDate, formattedTime) => {
  const raw = fullDatetime ? String(fullDatetime).replace(' ', 'T') : ''
  const when = raw ? new Date(raw) : null
  if (!when || Number.isNaN(when.getTime())) {
    const parts = String(formattedDate || '').split(' ')
    return { day: parts[0] || '', mon: parts[1] || '', wd: '', time: formattedTime || '', rel: '', state: 'upcoming' }
  }
  const startOf = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime()
  const dayDiff = Math.round((startOf(when) - startOf(new Date())) / 86400000)
  let rel
  if (dayDiff === 0) rel = 'Today'
  else if (dayDiff === 1) rel = 'Tomorrow'
  else if (dayDiff === -1) rel = 'Yesterday'
  else if (dayDiff > 1) rel = `In ${dayDiff} days`
  else rel = `${-dayDiff} days ago`
  return {
    day: String(when.getDate()).padStart(2, '0'),
    mon: MONTHS[when.getMonth()],
    wd: WEEKDAYS[when.getDay()],
    time: formattedTime || when.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }),
    rel,
    state: dayDiff === 0 ? 'today' : dayDiff > 0 ? 'upcoming' : 'past',
  }
}

/** "2 min ago", "5h ago", "yesterday", "3 days ago", or a short date. */
export const timeAgo = (value) => {
  const time = value ? new Date(value).getTime() : NaN
  if (!Number.isFinite(time)) return ''
  const minutes = Math.max(0, Math.floor((Date.now() - time) / 60000))
  if (minutes < 1) return 'just now'
  if (minutes < 60) return `${minutes} min ago`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return `${hours}h ago`
  const days = Math.floor(hours / 24)
  if (days === 1) return 'yesterday'
  if (days < 7) return `${days} days ago`
  return new Date(time).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })
}

const TILE_COLORS = [
  ['#7c5cc4', '#733e87'], ['#f59e0b', '#d97706'], ['#10b981', '#0f766e'], ['#0ea5e9', '#0369a1'],
  ['#ec4899', '#be185d'], ['#6366f1', '#4338ca'], ['#84cc16', '#4d7c0f'], ['#f97316', '#c2410c'],
]

/** Gradient for a property's house tile. The same area name always gets the same colour. */
export const tileStyle = (name) => {
  const text = String(name || '')
  let hash = 0
  for (let i = 0; i < text.length; i += 1) hash = (hash * 31 + text.charCodeAt(i)) >>> 0
  const [a, b] = TILE_COLORS[hash % TILE_COLORS.length]
  return { background: `linear-gradient(135deg, ${a}, ${b})` }
}

/** "AED 2.9M", "AED 165K" (empty when there is no price). */
export const compactPrice = (price) => {
  const value = Number(price)
  if (!value) return ''
  if (value >= 1e6) return `AED ${(value / 1e6).toFixed(value >= 1e7 ? 0 : 1).replace(/\.0$/, '')}M`
  if (value >= 1e3) return `AED ${Math.round(value / 1e3)}K`
  return `AED ${Math.round(value)}`
}

/** "1,400 sqft" or "130 sqm" (empty when there is no size). */
export const sizeLabel = (listing) => {
  const sqft = Number(listing?.size_sqft)
  if (sqft) return `${new Intl.NumberFormat().format(sqft)} sqft`
  const sqm = Number(listing?.size_sqmt)
  if (sqm) return `${new Intl.NumberFormat().format(sqm)} sqm`
  return ''
}

/** "Sara Ahmed" -> "SA" (for people without a photo). */
export const initials = (name) => {
  const parts = String(name || '').trim().split(/\s+/).filter(Boolean)
  return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || '?'
}

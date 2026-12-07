/**
 * Agent QR card — social platforms shared by the admin settings page and its
 * live preview. Mirrors resources/views/qr-card/_icon.blade.php (public page).
 * Icon markup is static (never user input), so it is safe for v-html.
 */

export const PLATFORMS = {
  whatsapp: {
    name: 'WhatsApp', bg: '#25D366', tint: '#25D366', soft: '#25D366',
    placeholder: 'wa.me/9715XXXXXXXX or +971 5X XXX XXXX',
    svg: '<svg viewBox="0 0 24 24" fill="#fff"><path d="M12 2a10 10 0 00-8.6 15l-1.4 5 5.1-1.3A10 10 0 1012 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2s-1 .3-3.4-.7a11.6 11.6 0 01-4.6-4.1 5 5 0 01-1-2.7 3 3 0 011-2.2.9.9 0 01.6-.3h.5c.2 0 .4 0 .6.5l.8 2a.5.5 0 010 .5l-.4.6-.4.4c-.1.2-.3.3-.1.6a8.6 8.6 0 001.6 2 7.8 7.8 0 002.3 1.4c.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3a2.4 2.4 0 01-.2 1.3z"/></svg>',
  },
  instagram: {
    name: 'Instagram', bg: '#ffffff', tint: '#d6249f', soft: '#fde7f3',
    placeholder: 'instagram.com/yourpage',
    svg: '<svg viewBox="0 0 24 24" fill="none" stroke="#d6249f" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="#d6249f"/></svg>',
  },
  facebook: {
    name: 'Facebook', bg: '#1877F2', tint: '#1877F2', soft: '#1877F2',
    placeholder: 'facebook.com/yourpage',
    svg: '<svg viewBox="0 0 24 24" fill="#fff"><path d="M14 8h3V4h-3a4 4 0 00-4 4v2H8v4h2v8h4v-8h3l1-4h-4V8.5a.5.5 0 01.5-.5z"/></svg>',
  },
  tiktok: {
    name: 'TikTok', bg: '#000000', tint: '#111111', soft: '#000000',
    placeholder: 'tiktok.com/@yourpage',
    svg: '<svg viewBox="0 0 24 24" fill="#fff"><path d="M16 3a5 5 0 004 4v3a8 8 0 01-4-1.3V15a6 6 0 11-6-6v3.2A2.8 2.8 0 1013 15V3z"/></svg>',
  },
  youtube: {
    name: 'YouTube', bg: '#ffffff', tint: '#FF0000', soft: '#ffecec',
    placeholder: 'youtube.com/@yourchannel',
    svg: '<svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="4" fill="#FF0000"/><path d="M10 9l5 3-5 3z" fill="#fff"/></svg>',
  },
  linkedin: {
    name: 'LinkedIn', bg: '#0A66C2', tint: '#0A66C2', soft: '#0A66C2',
    placeholder: 'linkedin.com/company/yourpage',
    svg: '<svg viewBox="0 0 24 24" fill="#fff"><path d="M5 9h3v11H5zM6.5 4a1.75 1.75 0 110 3.5 1.75 1.75 0 010-3.5zM10 9h3v1.6c.5-.9 1.7-1.8 3.4-1.8 3.3 0 3.6 2.2 3.6 5V20h-3v-5.3c0-1.3 0-2.9-1.8-2.9s-2.2 1.4-2.2 2.8V20h-3z"/></svg>',
  },
  x: {
    name: 'X (Twitter)', bg: '#000000', tint: '#111111', soft: '#000000',
    placeholder: 'x.com/yourpage',
    svg: '<svg viewBox="0 0 24 24" fill="#fff"><path d="M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z"/></svg>',
  },
  snapchat: {
    name: 'Snapchat', bg: '#FFFC00', tint: '#e6c700', soft: '#FFFC00',
    placeholder: 'snapchat.com/add/yourpage',
    svg: '<svg viewBox="0 0 24 24" fill="#fff" stroke="#000" stroke-width="1.3"><path d="M12 3c3 0 5 2.2 5 5v2.3l1.6-.5c.6 0 .9.7.3 1l-1.8.9c.6 2 2 3.3 3.6 3.7-.3.8-1.6 1-2.6 1.2l-.4 1.2c-1.2-.2-2.3.1-3.2.8-.9.6-1.6.9-2.5.9s-1.6-.3-2.5-.9c-.9-.7-2-1-3.2-.8l-.4-1.2c-1-.2-2.3-.4-2.6-1.2 1.6-.4 3-1.7 3.6-3.7l-1.8-.9c-.6-.3-.3-1 .3-1l1.6.5V8c0-2.8 2-5 5-5z"/></svg>',
  },
  telegram: {
    name: 'Telegram', bg: '#229ED9', tint: '#229ED9', soft: '#229ED9',
    placeholder: 't.me/yourchannel',
    svg: '<svg viewBox="0 0 24 24" fill="#fff"><path d="M21.5 4.3L18.4 19c-.2 1-.8 1.3-1.7.8l-4.6-3.4-2.2 2.1c-.2.2-.4.4-.9.4l.3-4.7 8.6-7.8c.4-.3-.1-.5-.6-.2L6.7 12.9 2.2 11.5c-1-.3-1-1 .2-1.5L20.2 3.2c.8-.3 1.6.2 1.3 1.1z"/></svg>',
  },
  website: {
    name: 'Website / other', bg: '#733E87', tint: '#733E87', soft: '#733E87',
    placeholder: 'yourwebsite.com',
    svg: '<svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/></svg>',
  },
}

export function platformOf(key) {
  return PLATFORMS[key] || PLATFORMS.website
}

/** Mirrors QrCardService::normalizeUrl closely enough for the live preview. */
export function normalizeUrl(platform, url) {
  let u = String(url || '').trim()
  if (!u) return ''
  if (platform === 'whatsapp' && /^\+?[\d\s()-]{7,20}$/.test(u)) {
    let d = u.replace(/\D+/g, '')
    if (d.startsWith('00')) d = d.slice(2)
    return `https://wa.me/${d}`
  }
  if (!/^[a-z][a-z0-9+.-]*:\/\//i.test(u)) u = `https://${u.replace(/^\/+/, '')}`
  return /^https?:\/\//i.test(u) ? u : ''
}

/** Short handle under a link label: @page, a phone number or the host. */
export function handleOf(url) {
  const s = String(url || '')
  const wa = s.match(/wa\.me\/(\d+)/)
  if (wa) {
    const d = wa[1]
    return d.startsWith('971') && d.length === 12
      ? `+971 ${d.slice(3, 5)} ${d.slice(5, 8)} ${d.slice(8)}`
      : `+${d}`
  }
  try {
    const p = new URL(s)
    const host = p.hostname.replace(/^www\./, '')
    const parts = p.pathname.split('/').filter(Boolean)
    if (!parts.length) return host
    const last = parts[parts.length - 1]
    return last.startsWith('@') ? last : `@${last}`
  } catch {
    return s
  }
}

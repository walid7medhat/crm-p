// Accountant page — shared API calls + formatting.
import api from '@/plugins/axios'

export const CATEGORIES = [
  { value: 'commission_received', label: 'Commission received', type: 'credit' },
  { value: 'broker_payout', label: 'Broker payout', type: 'debit' },
  { value: 'referral_payout', label: 'Referral payout', type: 'debit' },
  { value: 'expense', label: 'Expense', type: 'debit' },
  { value: 'other', label: 'Other', type: 'credit' },
]

export const STATUS = {
  uncollected: { label: 'Uncollected', cls: 'warn' },
  owed: { label: 'Owed to broker', cls: 'bad' },
  settled: { label: 'Settled', cls: 'ok' },
}

const data = (res) => res?.data?.data

export const accountingApi = {
  options: () => api.get('/accounting/options').then(data),
  deals: (params) => api.get('/accounting/deals', { params }).then(data),
  deal: (id) => api.get(`/accounting/deals/${id}`).then(data),
  entries: (params) => api.get('/accounting/entries', { params }).then(data),
  agent: (id, params) => api.get(`/accounting/agents/${id}`, { params }).then(data),
  create: (body) => api.post('/accounting/entries', body).then(data),
  update: (id, body) => api.put(`/accounting/entries/${id}`, body).then(data),
  remove: (id) => api.delete(`/accounting/entries/${id}`).then(data),
  restore: (id) => api.post(`/accounting/entries/${id}/restore`).then(data),
  exportDeals: (params) => api.get('/accounting/deals/export', { params, responseType: 'blob' }),
  exportEntries: (params) => api.get('/accounting/entries/export', { params, responseType: 'blob' }),
  exportAgent: (id, params) => api.get(`/accounting/agents/${id}/export`, { params, responseType: 'blob' }),
}

export function apiError(e, fallback = 'Something went wrong') {
  return e?.response?.data?.message || fallback
}

export function money(n) {
  const v = Number(n || 0)
  return v.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 })
}

export function short(n) {
  const v = Number(n || 0)
  const a = Math.abs(v)
  if (a >= 1e6) return (v / 1e6).toFixed(2) + 'M'
  if (a >= 1e3) return Math.round(v / 1e3).toLocaleString('en-US') + 'k'
  return money(v)
}

export function pct(fraction, digits = 1) {
  if (fraction === null || fraction === undefined) return '—'
  return (Math.round(Number(fraction) * 100 * 10 ** digits) / 10 ** digits) + '%'
}

export function shortDate(s) {
  if (!s) return '—'
  const [y, m, d] = String(s).slice(0, 10).split('-').map(Number)
  return new Date(y, m - 1, d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: '2-digit' })
}

export function monthLabel(ym) {
  const [y, m] = String(ym).split('-').map(Number)
  return new Date(y, m - 1, 1).toLocaleDateString('en-GB', { month: 'short', year: 'numeric' })
}

export function today() {
  const n = new Date()
  return `${n.getFullYear()}-${String(n.getMonth() + 1).padStart(2, '0')}-${String(n.getDate()).padStart(2, '0')}`
}

export function initials(name) {
  return String(name || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase()
}

export function downloadBlob(blob, filename) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

/** "Deal name · Unit 123" (same as AccountingLedger::dealLabel on the server). */
export function dealLabel(d) {
  if (!d) return ''
  const parts = [String(d.deal_name || '').trim(), d.unit_no ? `Unit ${d.unit_no}` : ''].filter(Boolean)
  return parts.length ? parts.join(' · ') : (d.deal_number || `Deal #${d.id}`)
}

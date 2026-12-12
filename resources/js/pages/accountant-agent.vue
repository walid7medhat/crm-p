<template>
  <div class="acc-page">
    <div v-if="loading && !data" class="acc-loading">Loading agent account…</div>
    <div v-else-if="error" class="acc-loading">{{ error }} <button class="acc-btn acc-btn--sm" @click="load">Retry</button></div>

    <div v-else-if="data" class="aa-layout">
      <!-- ===== Info card (same look as Users → user detail) ===== -->
      <aside class="aa-card aa-profile">
        <div class="aa-cover">
          <span class="aa-eyebrow"><i class="ri-user-star-line"></i>Agent account</span>
          <span class="aa-pill" :title="'Company owes ' + p.name"><i class="ri-wallet-3-line"></i>AED {{ short(s.balance) }} due</span>
        </div>

        <div class="aa-head">
          <div class="aa-avatar">
            <img v-if="p.avatar && !avatarFailed" :src="p.avatar" alt="" @error="avatarFailed = true">
            <span v-else>{{ initials(p.name) }}</span>
          </div>
          <h2 class="aa-name">{{ p.name }}</h2>
          <div class="aa-chips">
            <span v-if="p.role" class="aa-chip aa-chip--brand"><i class="ri-shield-user-line"></i>{{ p.role }}</span>
            <span class="aa-chip" :class="p.status === 'active' ? 'aa-chip--ok' : 'aa-chip--bad'"><span class="aa-dot"></span>{{ p.status === 'active' ? 'Active' : 'Inactive' }}</span>
          </div>
        </div>

        <div class="aa-actions">
          <button class="aa-btn aa-btn--icon" title="Back" @click="back"><i class="ri-arrow-left-line"></i></button>
          <button class="aa-btn aa-btn--primary" @click="addEntry({ category: 'broker_payout', type: 'debit' })"><i class="ri-add-line"></i><span>Add entry</span></button>
          <button class="aa-btn aa-btn--soft" @click="$router.push(`/users/${p.id}`)"><i class="ri-user-line"></i><span>Profile</span></button>
          <button class="aa-btn aa-btn--icon" title="Export statement (Excel)" :disabled="exporting" @click="exportStatement"><i :class="exporting ? 'ri-loader-4-line' : 'ri-file-excel-2-line'"></i></button>
        </div>

        <div class="aa-stats">
          <div class="aa-stat"><span class="aa-stat__value">{{ s.won_deals }}</span><span class="aa-stat__label">Won deals</span></div>
          <div class="aa-stat"><span class="aa-stat__value">{{ short(s.broker_share) }}</span><span class="aa-stat__label">Earned</span></div>
          <div class="aa-stat aa-stat--due"><span class="aa-stat__value">{{ short(s.balance) }}</span><span class="aa-stat__label">Owed now</span></div>
        </div>

        <ul class="aa-info">
          <li v-if="p.email"><span class="aa-info__icon"><i class="ri-mail-line"></i></span><span class="aa-info__text"><span class="aa-info__label">Email</span><a :href="`mailto:${p.email}`" class="aa-info__value" :title="p.email">{{ p.email }}</a></span></li>
          <li v-if="p.phone"><span class="aa-info__icon"><i class="ri-phone-line"></i></span><span class="aa-info__text"><span class="aa-info__label">Phone</span><a :href="`tel:${p.phone}`" class="aa-info__value">{{ p.phone }}</a></span></li>
          <li v-if="p.branch"><span class="aa-info__icon"><i class="ri-building-2-line"></i></span><span class="aa-info__text"><span class="aa-info__label">Branch</span><span class="aa-info__value">{{ p.branch }}</span></span></li>
          <li><span class="aa-info__icon"><i class="ri-user-follow-line"></i></span><span class="aa-info__text"><span class="aa-info__label">Team leader</span><span class="aa-info__value">{{ p.team_leader || '—' }}</span></span></li>
          <li><span class="aa-info__icon"><i class="ri-percent-line"></i></span><span class="aa-info__text"><span class="aa-info__label">Profile commission</span><span class="aa-info__value">{{ p.commission_percentage !== null ? p.commission_percentage + '%' : '—' }}</span></span></li>
          <li v-if="p.employee_code"><span class="aa-info__icon"><i class="ri-id-card-line"></i></span><span class="aa-info__text"><span class="aa-info__label">Employee code</span><span class="aa-info__value">{{ p.employee_code }}</span></span></li>
          <li v-if="p.joined"><span class="aa-info__icon"><i class="ri-calendar-line"></i></span><span class="aa-info__text"><span class="aa-info__label">Joined</span><span class="aa-info__value">{{ shortDate(p.joined) }}</span></span></li>
          <li v-if="a.rank"><span class="aa-info__icon"><i class="ri-trophy-line"></i></span><span class="aa-info__text"><span class="aa-info__label">Rank by broker share</span><span class="aa-info__value">#{{ a.rank }} of {{ a.rank_of }}</span></span></li>
        </ul>
      </aside>

      <!-- ===== Balance, analytics, deals, statement ===== -->
      <div class="aa-main">
        <!-- Where is the agent's money? Plain words + one bar. -->
        <section class="acc-card">
          <h3>{{ firstName }}'s commission from won deals</h3>
          <div class="ax-big"><b>{{ aed(s.broker_share) }}</b><span>is {{ firstName }}'s share of {{ s.won_deals }} won {{ s.won_deals === 1 ? 'deal' : 'deals' }}. Here is where it is now:</span></div>
          <div class="ax-flow" role="img" :aria-label="`Paid ${aed(flow.paid)}, ready to pay ${aed(flow.ready)}, waiting for the client ${aed(flow.wait)}`">
            <i :style="{ width: flowW(flow.paid), background: 'var(--ax-paid)' }"></i>
            <i :style="{ width: flowW(flow.ready), background: 'var(--ax-ready)' }"></i>
            <i :style="{ width: flowW(flow.wait), background: 'var(--ax-wait)' }"></i>
          </div>
          <div class="ax-parts">
            <div class="ax-part" style="border-color: var(--ax-paid)"><strong>Already paid to {{ firstName }}</strong><b>{{ aed(flow.paid) }}</b><small>{{ flowPct(flow.paid) }} · done</small></div>
            <div class="ax-part" style="border-color: var(--ax-ready)"><strong>Ready to pay now</strong><b>{{ aed(flow.ready) }}</b><small>{{ flowPct(flow.ready) }} · the client paid, {{ firstName }} not yet</small></div>
            <div class="ax-part" style="border-color: var(--ax-wait)"><strong>Waiting for the client</strong><b>{{ aed(flow.wait) }}</b><small>{{ flowPct(flow.wait) }} · payable once the developer / client pays</small></div>
          </div>
          <div class="ax-owe">
            <i class="ri-hand-coin-line"></i>
            <template v-if="s.balance >= 0"><span>The company owes {{ firstName }} now</span><b>{{ aed(s.balance) }}</b></template>
            <template v-else><span>{{ firstName }} was paid ahead of collection by</span><b>{{ aed(-s.balance) }}</b></template>
          </div>
        </section>

        <div class="ax-facts">
          <div class="ax-fact">
            <i class="ri-bank-line"></i>
            <div>
              <b>{{ a.collection_rate === null ? 'Nothing yet' : pct(a.collection_rate, 0) + ' collected' }}</b>
              <span>{{ a.collection_rate === null ? 'No commission to collect yet.' : `Clients and developers paid ${pct(a.collection_rate, 0)} of the commission so far.` }}</span>
              <div class="ax-meter"><i :style="{ width: meterW(a.collection_rate) }"></i></div>
            </div>
          </div>
          <div class="ax-fact">
            <i class="ri-checkbox-circle-line"></i>
            <div>
              <b>{{ a.payout_rate === null ? 'Nothing to pay yet' : pct(a.payout_rate, 0) + ' paid out' }}</b>
              <span>{{ a.payout_rate === null ? 'No money collected on these deals yet.' : `Of the money already collected, ${firstName} received ${pct(a.payout_rate, 0)} of their share.` }}</span>
              <div class="ax-meter"><i :style="{ width: meterW(a.payout_rate) }"></i></div>
            </div>
          </div>
          <div class="ax-fact">
            <i class="ri-time-line"></i>
            <div>
              <b>{{ a.avg_days_to_payout === null ? 'No payments yet' : a.avg_days_to_payout + (a.avg_days_to_payout === 1 ? ' day' : ' days') }}</b>
              <span>{{ a.avg_days_to_payout === null ? `Shows once ${firstName} gets a first payment on a deal.` : `On average from winning a deal to ${firstName}'s first payment.` }}</span>
            </div>
          </div>
        </div>

        <div class="acc-grid2">
          <section class="acc-card">
            <h3>Each month</h3>
            <p class="acc-note ax-sub">What {{ firstName }} earned from deals won that month, and what was paid.</p>
            <template v-if="a.monthly.length">
              <div v-for="m in a.monthly" :key="m.month" class="ax-month">
                <span>{{ monthLabel(m.month) }}</span>
                <div class="ax-bars">
                  <div><i :style="{ width: barW(m.earned), background: 'var(--ax-paid)' }"></i>{{ money(Math.round(m.earned)) }} earned</div>
                  <div><i :style="{ width: barW(m.paid), background: 'var(--ax-ready)' }"></i>{{ money(Math.round(m.paid)) }} paid</div>
                </div>
              </div>
            </template>
            <p v-else class="acc-note">No won deals or payments yet.</p>
          </section>

          <section class="acc-card">
            <h3>Where the money comes from</h3>
            <p class="acc-note ax-sub">
              <template v-if="topType">Most of {{ firstName }}'s commission comes from <b>{{ topType }}</b> deals.</template>
              <template v-else>No won deals yet.</template>
            </p>
            <div v-for="t in typeRows" :key="t.type" class="ax-type">
              <div class="ax-type__row"><span>{{ t.type }} · {{ t.deals }} {{ t.deals === 1 ? 'deal' : 'deals' }}</span><b>{{ t.broker_share > 0 ? aed(t.broker_share) + ' · ' + mixPct(t.broker_share) : '—' }}</b></div>
              <div class="ax-meter ax-meter--lg"><i :style="{ width: mixW(t.broker_share) }"></i></div>
            </div>
            <p class="acc-note ax-foot">
              Average deal {{ a.avg_deal_size !== null ? 'AED ' + short(a.avg_deal_size) : '—' }}<template v-if="a.rank"> · ranks <b>#{{ a.rank }} of {{ a.rank_of }}</b> agents by commission</template>.
            </p>
          </section>
        </div>

        <section class="acc-sec">
          <h3>Won deals</h3>
          <AccountingDealsTable :rows="data.deals" :totals="data.totals" :hide="['agent', 'team_leader', 'branch']" @pay="recordPayment" @open-deal="openDeal" />
        </section>

        <section class="acc-sec">
          <div class="acc-bar" style="margin-bottom:8px">
            <h3 style="margin:0;font-size:1rem">Statement · debit, credit, balance</h3>
            <span class="grow"></span>
            <button class="acc-btn" :disabled="exporting" @click="exportStatement"><i :class="exporting ? 'ri-loader-4-line' : 'ri-file-excel-2-line'"></i>Export statement</button>
            <button class="acc-btn acc-btn--pri" @click="addEntry({ category: 'broker_payout', type: 'debit' })"><i class="ri-add-line"></i>Add entry for {{ firstName }}</button>
          </div>
          <AccountingLedgerTable :items="data.entries" :show-agent="false" @edit="editEntry" @delete="undoDelete.remove" @open-deal="openDeal" />
        </section>
      </div>
    </div>

    <AccountingEntryModal
      v-model="modal.open"
      :entry="modal.entry"
      :preset="modal.preset"
      :deals="agentDeals"
      :agents="agentOptions"
      @saved="load"
    />

    <div v-if="undoDelete.pending.value" class="acc-undo" role="status">
      Entry deleted <button @click="undoDelete.undo">Undo</button>
    </div>

    <ViewDealModal
      v-if="showDealViewModal"
      v-model="showDealViewModal"
      :deal="dealViewPayload"
      :auto-edit-section="dealViewAutoEditSection"
      @deal-updated="load"
    />
  </div>
</template>

<script setup>
import { computed, defineAsyncComponent, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { openDealView, useDealViewModal } from '@/composables/useDealViewModal.js'
import AccountingDealsTable from '@/components/accounting/AccountingDealsTable.vue'
import AccountingLedgerTable from '@/components/accounting/AccountingLedgerTable.vue'
import AccountingEntryModal from '@/components/accounting/AccountingEntryModal.vue'
import { useUndoDelete } from '@/components/accounting/useUndoDelete.js'
import { accountingApi, apiError, downloadBlob, initials, money, monthLabel, pct, short, shortDate, today } from '@/components/accounting/accounting.js'
import { showCrmToast } from '@/utils/crmToast.js'
import '@/components/accounting/accounting.css'

const ViewDealModal = defineAsyncComponent(() => import('@/components/kanban/deals/ViewDealModal.vue'))
const { showDealViewModal, dealViewPayload, dealViewAutoEditSection } = useDealViewModal()


const route = useRoute()
const router = useRouter()
const data = ref(null)
const loading = ref(false)
const error = ref('')
const avatarFailed = ref(false)
const modal = reactive({ open: false, entry: null, preset: {} })

const p = computed(() => data.value?.profile || {})
const s = computed(() => data.value?.summary || {})
const a = computed(() => data.value?.analytics || { monthly: [], type_mix: [] })
const firstName = computed(() => String(p.value.name || '').split(' ')[0])
const agentOptions = computed(() => (p.value.id ? [{ id: p.value.id, name: p.value.name }] : []))
const agentDeals = computed(() => (data.value?.deals || []).map((r) => ({
  id: r.id,
  label: `${r.unit_no || r.deal_number || '#' + r.id} · ${r.deal_type_label}`,
  agent_id: p.value.id,
})))

const aed = (n) => 'AED ' + Math.round(Number(n || 0)).toLocaleString('en-US')

// Agent's share split three ways: paid · ready to pay (client paid, agent not yet) · waiting for the client.
const flow = computed(() => ({
  paid: Math.max(0, Number(s.value.paid || 0)),
  ready: Math.max(0, Number(s.value.balance || 0)),
  wait: Math.max(0, Number(s.value.bs_not_received || 0)),
}))
const flowTotal = computed(() => flow.value.paid + flow.value.ready + flow.value.wait)
const flowW = (v) => `${flowTotal.value ? (v / flowTotal.value) * 100 : 0}%`
const flowPct = (v) => `${flowTotal.value ? Math.round((v / flowTotal.value) * 100) : 0}%`
const meterW = (fraction) => `${fraction === null || fraction === undefined ? 0 : Math.min(100, Math.max(0, fraction * 100))}%`

// Always list the three deal types, so a missing type reads as "0 deals".
const typeRows = computed(() => {
  const byType = Object.fromEntries((a.value.type_mix || []).map((t) => [t.type, t]))
  const rows = ['Primary', 'Resale', 'Rental'].map((type) => byType[type] || { type, broker_share: 0, deals: 0 })
  const extra = (a.value.type_mix || []).filter((t) => !['Primary', 'Resale', 'Rental'].includes(t.type))
  return [...rows, ...extra].sort((x, y) => y.broker_share - x.broker_share)
})
const topType = computed(() => (typeRows.value[0]?.broker_share > 0 ? typeRows.value[0].type : null))

const monthMax = computed(() => Math.max(1, ...a.value.monthly.flatMap((m) => [m.earned, m.paid])))
const barW = (v) => `${Math.min(100, (v / monthMax.value) * 100)}%`
const mixTotal = computed(() => a.value.type_mix.reduce((x, t) => x + t.broker_share, 0))
const mixW = (v) => `${mixTotal.value ? (v / mixTotal.value) * 100 : 0}%`
const mixPct = (v) => `${mixTotal.value ? Math.round((v / mixTotal.value) * 100) : 0}%`

let seq = 0
async function load() {
  const id = Number(route.params.id)
  if (!id) return
  const mine = ++seq
  loading.value = true
  error.value = ''
  try {
    const res = await accountingApi.agent(id)
    if (mine === seq) {
      data.value = res
      avatarFailed.value = false
    }
  } catch (e) {
    if (mine === seq) error.value = apiError(e, 'Could not load this agent.')
  } finally {
    if (mine === seq) loading.value = false
  }
}
const undoDelete = useUndoDelete(load)

function back() {
  if (window.history.length > 1) router.back()
  else router.push('/accountant')
}
function addEntry(preset = {}) {
  modal.entry = null
  modal.preset = { user_id: p.value.id, entry_date: today(), ...preset }
  modal.open = true
}
function editEntry(entry) {
  modal.entry = entry
  modal.preset = {}
  modal.open = true
}
function recordPayment(r) {
  const base = { deal_id: r.id, user_id: p.value.id, entry_date: today() }
  if (r.outstanding > 0.005) addEntry({ ...base, category: 'commission_received', type: 'credit', amount: r.outstanding })
  else addEntry({ ...base, category: 'broker_payout', type: 'debit', amount: Math.max(0, r.balance) })
}
const exporting = ref(false)
async function exportStatement() {
  if (!p.value.id) return
  exporting.value = true
  try {
    const res = await accountingApi.exportAgent(p.value.id)
    const slug = String(p.value.name || 'agent').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'agent'
    downloadBlob(res.data, `statement-${slug}-${today()}.xlsx`)
  } catch (e) {
    showCrmToast({ kind: 'deleted', headline: 'Could not export the statement.' })
  } finally {
    exporting.value = false
  }
}

function openDeal(d) {
  openDealView({ id: d.id, deal_type: d.deal_type }, { autoEditSection: false })
}

watch(() => route.params.id, load, { immediate: true })
</script>

<style scoped>
/* Info card — mirrors pages/users/UserDetail.vue (.ud-profile). */
.aa-layout { display: grid; grid-template-columns: 300px minmax(0, 1fr); gap: 16px; align-items: start; }
.aa-main { display: flex; flex-direction: column; gap: 14px; min-width: 0; }
.aa-card { background: var(--color-surface, #fff); border: 1px solid var(--color-border, #e7dcec); border-radius: 14px; box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 6px 20px rgba(var(--color-primary-rgb, 115, 62, 135), 0.06); }
.aa-profile { overflow: hidden; position: sticky; top: 12px; }
.aa-cover { position: relative; display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; height: 88px; padding: 10px 12px; color: var(--color-on-primary, #fff); background: radial-gradient(circle at 90% -40%, rgba(212, 175, 55, 0.6), transparent 50%), radial-gradient(circle at 0% 140%, rgba(255, 255, 255, 0.22), transparent 45%), var(--gradient-primary, linear-gradient(135deg, #733E87, #9d5cb5)); }
.aa-cover::after { content: ''; position: absolute; inset: 0; background-image: radial-gradient(rgba(255, 255, 255, 0.18) 1px, transparent 1px); background-size: 14px 14px; -webkit-mask-image: linear-gradient(to left, #000, transparent 70%); mask-image: linear-gradient(to left, #000, transparent 70%); pointer-events: none; }
.aa-eyebrow, .aa-pill { position: relative; z-index: 1; }
.aa-eyebrow { display: inline-flex; align-items: center; gap: 5px; font-size: 0.6875rem; font-weight: 600; letter-spacing: 0.08em; line-height: 1.6; text-transform: uppercase; opacity: 0.92; }
.aa-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 0.6875rem; font-weight: 600; background: rgba(255, 255, 255, 0.16); border: 1px solid rgba(255, 255, 255, 0.28); }
.aa-head { position: relative; z-index: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; margin-top: -48px; padding: 0 14px 12px; text-align: center; }
.aa-avatar { padding: 3px; border-radius: 50%; background: conic-gradient(from 210deg, var(--color-primary-glow, #e2b6f0), var(--color-primary, #733E87), var(--color-primary-bright, #b06fd0), var(--color-primary-glow, #e2b6f0)); box-shadow: 0 8px 20px rgba(var(--color-primary-rgb, 115, 62, 135), 0.25); }
.aa-avatar img, .aa-avatar span { display: grid; place-items: center; width: 92px; height: 92px; object-fit: cover; border-radius: 50%; border: 3px solid var(--color-surface, #fff); background: var(--color-primary-soft, #f7f2f8); color: var(--color-primary, #733E87); font-size: 1.75rem; font-weight: 800; }
.aa-name { margin: 4px 0 0 !important; font-size: 1.125rem !important; font-weight: 700; line-height: 1.25 !important; color: var(--color-primary-ink, #3f2148); word-break: break-word; }
.aa-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: 5px; }
.aa-chip { display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 999px; font-size: 0.6875rem; font-weight: 600; text-transform: capitalize; color: var(--color-text-nav, #4b4458); background: var(--color-surface-muted, #faf8fb); border: 1px solid var(--color-border, #e7dcec); }
.aa-chip--brand { color: var(--color-on-primary, #fff); background: var(--gradient-primary, linear-gradient(135deg, #733E87, #9d5cb5)); border-color: transparent; }
.aa-chip--ok { color: #166534; background: #dcfce7; border-color: #bbf7d0; }
.aa-chip--bad { color: #991b1b; background: #fee2e2; border-color: #fecaca; }
.aa-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.aa-actions { display: flex; gap: 6px; padding: 0 14px 12px; }
.aa-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; flex: 1; height: 34px; padding: 0 12px; border-radius: 9px; border: 1px solid transparent; font-size: 0.8125rem; font-weight: 600; white-space: nowrap; cursor: pointer; transition: background 0.2s, transform 0.2s; }
.aa-btn i { font-size: 1rem; }
.aa-btn--icon { flex: 0 0 34px; padding: 0; color: var(--color-text-nav, #4b4458); background: var(--color-surface, #fff); border-color: var(--color-border, #e7dcec); }
.aa-btn--icon:hover { color: var(--color-primary, #733E87); background: var(--color-primary-soft, #f7f2f8); }
.aa-btn--soft { color: var(--color-primary, #733E87); background: var(--color-primary-soft, #f7f2f8); border-color: var(--color-primary-border, #e7dcec); }
.aa-btn--primary { color: var(--color-on-primary, #fff); background: var(--gradient-primary, linear-gradient(135deg, #733E87, #9d5cb5)); box-shadow: 0 6px 14px rgba(var(--color-primary-rgb, 115, 62, 135), 0.22); }
.aa-btn--primary:hover { transform: translateY(-1px); }
.aa-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; padding: 0 14px 12px; }
.aa-stat { display: flex; flex-direction: column; align-items: center; padding: 7px 4px; border-radius: 10px; background: var(--color-primary-soft, #f7f2f8); border: 1px solid var(--color-primary-border, #e7dcec); text-align: center; }
.aa-stat__value { font-size: 1.0625rem; font-weight: 700; line-height: 1.2; color: var(--color-primary, #733E87); }
.aa-stat--due .aa-stat__value { color: #b3261e; }
.aa-stat__label { font-size: 0.6875rem; color: var(--color-text-muted, #8b8798); }
.aa-info { display: flex; flex-direction: column; gap: 2px; margin: 0; padding: 6px; list-style: none; border-top: 1px solid var(--color-border, #e7dcec); }
.aa-info li { display: flex; align-items: center; gap: 10px; min-width: 0; padding: 7px 8px; }
.aa-info li + li { border-top: 1px dashed var(--color-border, #e7dcec); }
.aa-info__icon { display: inline-flex; justify-content: center; flex-shrink: 0; width: 18px; font-size: 1rem; color: var(--color-primary, #733E87); }
.aa-info__text { display: flex; flex-direction: column; min-width: 0; }
.aa-info__label { font-size: 0.625rem; font-weight: 600; line-height: 1.4; letter-spacing: 0.05em; text-transform: uppercase; color: var(--color-text-muted, #8b8798); }
.aa-info__value { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.8125rem; font-weight: 600; color: var(--color-primary-ink, #3f2148); text-decoration: none; }
a.aa-info__value:hover { color: var(--color-primary, #733E87); }

/* Analytics — plain words: where is the agent's money? */
.aa-main { --ax-paid: #733E87; --ax-ready: #e0457b; --ax-wait: #d9c7e1; }
.ax-big { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 10px; margin-bottom: 10px; }
.ax-big b { font-size: 24px; letter-spacing: -0.02em; color: var(--color-primary-ink, #3f2148); }
.ax-big span { color: var(--color-text-muted, #8b8798); }
.ax-flow { display: flex; height: 24px; border-radius: 8px; overflow: hidden; background: var(--color-primary-soft, #f7f2f8); }
.ax-flow i { display: block; height: 100%; }
.ax-parts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 12px; }
.ax-part { border-radius: 12px; padding: 10px 12px; background: var(--color-primary-soft, #f7f2f8); border-left: 5px solid; min-width: 0; }
.ax-part strong { display: block; font-size: 12.5px; }
.ax-part b { display: block; font-size: 17px; color: var(--color-primary-ink, #3f2148); }
.ax-part small { color: var(--color-text-muted, #8b8798); font-size: 11.5px; }
.ax-owe { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px; margin-top: 12px; padding: 10px 12px; border-radius: 12px; background: var(--gradient-primary, linear-gradient(135deg, #733E87, #9d5cb5)); color: #fff; }
.ax-owe i { font-size: 20px; }
.ax-owe span { opacity: 0.92; }
.ax-owe b { font-size: 19px; }
.ax-facts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
.ax-fact { display: flex; gap: 10px; align-items: flex-start; background: var(--color-surface, #fff); border: 1px solid var(--color-primary-border, #e7dcec); border-radius: 14px; padding: 12px; min-width: 0; }
.ax-fact > i { flex: none; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; font-size: 19px; color: var(--color-primary, #733E87); background: var(--color-primary-soft, #f7f2f8); }
.ax-fact b { display: block; font-size: 16px; color: var(--color-primary-ink, #3f2148); }
.ax-fact span { font-size: 12.5px; color: var(--color-text-secondary, #6b6678); }
.ax-meter { height: 6px; border-radius: 3px; background: var(--color-primary-soft, #f7f2f8); margin-top: 6px; overflow: hidden; }
.ax-meter--lg { height: 10px; border-radius: 5px; }
.ax-meter i { display: block; height: 100%; background: var(--ax-paid); border-radius: inherit; }
.ax-sub { margin: -4px 0 10px !important; }
.ax-month { display: grid; grid-template-columns: 5.5em minmax(0, 1fr); gap: 8px; align-items: center; margin: 8px 0; font-size: 12.5px; }
.ax-bars div { display: flex; align-items: center; gap: 6px; font-size: 12px; white-space: nowrap; }
.ax-bars div + div { margin-top: 3px; }
.ax-bars i { display: block; height: 12px; border-radius: 4px; min-width: 2px; flex: none; max-width: 70%; }
.ax-type { margin: 8px 0; }
.ax-type__row { display: flex; justify-content: space-between; gap: 8px; font-size: 12.5px; margin-bottom: 3px; }
.ax-foot { margin: 10px 0 0 !important; }

@media (max-width: 991px) {
  .aa-layout { grid-template-columns: minmax(0, 1fr); }
  .aa-profile { position: static; }
}
@media (max-width: 760px) {
  .ax-parts, .ax-facts { grid-template-columns: minmax(0, 1fr); }
}
@media (prefers-reduced-motion: reduce) { .aa-btn { transition: none; } }
</style>

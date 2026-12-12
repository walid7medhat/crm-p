<template>
  <!-- Deal → commission section, WON deals only: accounting figures for super_admin / view-accountant-page.
       Calculated values are read-only; Received (Q) and Paid to broker (S) are ledger entries
       that can be added / edited / deleted here (they write to the Accountant ledger). -->
  <div v-if="isSuperAdmin && dealId && maybeWon && loaded && row" class="dab">
    <header class="dab__head">
      <span><i class="ri-calculator-line"></i> Accounting</span>
      <small>Grey = calculated, green = entered</small>
      <router-link class="dab__link" to="/accountant">Open accountant <i class="ri-arrow-right-up-line"></i></router-link>
    </header>

    <template v-if="row">
        <div class="dab__line"><span>After referral (N)</span><b>{{ money(row.net_commission) }}</b><em>calculated</em></div>
        <div class="dab__line"><span>Broker % (P) <small>{{ row.broker_pct_source === 'split' ? 'from agent split' : 'from agent profile' }}</small></span><b>{{ pct(row.broker_pct) }}</b><em>calculated</em></div>
        <div class="dab__line"><span>Broker share (O)</span><b>{{ money(row.broker_share) }}</b><em>calculated</em></div>

      <!-- Q: entered -->
      <div class="dab__line dab__line--w">
        <span>Amount received (Q) <small>{{ received.length }} {{ received.length === 1 ? 'entry' : 'entries' }}</small></span>
        <b class="dab-in">{{ money(row.received) }}</b>
        <button type="button" class="dab-btn" :aria-expanded="open.q" @click="open.q = !open.q">{{ open.q ? 'Hide' : 'Show' }}</button>
      </div>
      <div v-if="open.q" class="dab__sub">
        <div v-for="e in received" :key="e.id" class="dab__e">
          <span class="dab__d">{{ shortDate(e.entry_date) }}</span><b class="dab-in">{{ money(e.amount) }}</b>
          <span class="dab__r">{{ [e.reference, e.note].filter(Boolean).join(' · ') }}</span>
          <button type="button" class="dab-btn" title="Edit" @click="edit(e)"><i class="ri-edit-line"></i></button>
          <button type="button" class="dab-btn" title="Delete" @click="undoDelete.remove(e)"><i class="ri-delete-bin-line"></i></button>
        </div>
        <button type="button" class="dab-btn dab-btn--pri" @click="add('commission_received')"><i class="ri-add-line"></i>Add amount received</button>
      </div>

      <div class="dab__line"><span>BS on received (R)</span><b>{{ money(row.bs_received) }}</b><em>calculated</em></div>

      <!-- S: entered -->
      <div class="dab__line dab__line--w">
        <span>Paid to broker (S) <small>{{ paid.length }} {{ paid.length === 1 ? 'entry' : 'entries' }}</small></span>
        <b class="dab-out">{{ money(row.paid_to_broker) }}</b>
        <button type="button" class="dab-btn" :aria-expanded="open.s" @click="open.s = !open.s">{{ open.s ? 'Hide' : 'Show' }}</button>
      </div>
      <div v-if="open.s" class="dab__sub">
        <div v-for="e in paid" :key="e.id" class="dab__e">
          <span class="dab__d">{{ shortDate(e.entry_date) }}</span><b class="dab-out">{{ money(e.amount) }}</b>
          <span class="dab__r">{{ [e.agent?.name, e.reference, e.note].filter(Boolean).join(' · ') }}</span>
          <button type="button" class="dab-btn" title="Edit" @click="edit(e)"><i class="ri-edit-line"></i></button>
          <button type="button" class="dab-btn" title="Delete" @click="undoDelete.remove(e)"><i class="ri-delete-bin-line"></i></button>
        </div>
        <button type="button" class="dab-btn dab-btn--pri" @click="add('broker_payout')"><i class="ri-add-line"></i>Add payment to broker</button>
      </div>

        <div class="dab__line dab__line--total"><span>Balance (T)</span><b :class="{ 'dab-out': row.balance > 0.005 }">{{ money(row.balance) }}</b><em>calculated</em></div>
        <div class="dab__line"><span>BS not received yet (U)</span><b>{{ money(row.bs_not_received) }}</b><em>calculated</em></div>
        <div class="dab__line"><span>Still to collect</span><b>{{ money(row.outstanding) }}</b><span class="dab-tag" :class="STATUS[row.status]?.cls">{{ STATUS[row.status]?.label }}</span></div>
    </template>

    <div v-if="undoDelete.pending.value" class="dab__undo" role="status">Entry deleted <button type="button" @click="undoDelete.undo">Undo</button></div>

    <AccountingEntryModal
      v-model="modal.open"
      :entry="modal.entry"
      :preset="modal.preset"
      :deals="[]"
      :agents="agents"
      lock-deal
      @saved="load"
    />
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import AccountingEntryModal from '@/components/accounting/AccountingEntryModal.vue'
import { useUndoDelete } from '@/components/accounting/useUndoDelete.js'
import { canSeeAccountantFromStorage } from '@/utils/accountantAccess.js'
import { STATUS, accountingApi, apiError, dealLabel as labelOf, money, pct, shortDate, today } from '@/components/accounting/accounting.js'

const props = defineProps({
  dealId: { type: [Number, String], default: null },
  /** Shown in the entry form's deal field. */
  dealLabel: { type: String, default: '' },
  /** The deal's stage name, when known: a stage without "won" skips the request. */
  stageName: { type: String, default: null },
})

// Only won deals (server rule: deal stage whose name contains "won"; the API is the final check).
const maybeWon = computed(() => props.stageName === null || /won/i.test(props.stageName))

// super_admin, or the view-accountant-page permission (same rule as the server).
const isSuperAdmin = canSeeAccountantFromStorage()

const row = ref(null)
const received = ref([])
const paid = ref([])
const loaded = ref(false)
const loading = ref(false)
const error = ref('')
const open = reactive({ q: false, s: false })
const modal = reactive({ open: false, entry: null, preset: {} })

const agents = computed(() => (row.value?.agent ? [row.value.agent] : []))

let seq = 0
async function load() {
  if (!isSuperAdmin || !props.dealId || !maybeWon.value) return
  const mine = ++seq
  loading.value = true
  error.value = ''
  try {
    const res = await accountingApi.deal(props.dealId)
    if (mine !== seq) return
    row.value = res.row
    received.value = res.received_entries || []
    paid.value = res.paid_entries || []
    loaded.value = true
  } catch (e) {
    if (mine === seq) error.value = apiError(e, 'Could not load accounting.')
  } finally {
    if (mine === seq) loading.value = false
  }
}
const undoDelete = useUndoDelete(load)

function add(category) {
  const isQ = category === 'commission_received'
  const suggested = row.value ? (isQ ? row.value.outstanding : row.value.balance) : 0
  modal.entry = null
  modal.preset = {
    category,
    type: isQ ? 'credit' : 'debit',
    deal_id: Number(props.dealId),
    deal_label: row.value ? labelOf(row.value) : (props.dealLabel || `Deal #${props.dealId}`),
    user_id: row.value?.agent?.id ?? null,
    user_name: row.value?.agent?.name,
    entry_date: today(),
    amount: suggested > 0.005 ? suggested : '',
  }
  modal.open = true
}
function edit(e) {
  modal.entry = e
  modal.preset = {}
  modal.open = true
}

watch([() => props.dealId, maybeWon], () => { loaded.value = false; row.value = null; load() }, { immediate: true })
</script>

<style scoped>
.dab { margin-top: 12px; border: 2px solid var(--color-primary, #733E87); border-radius: 14px; overflow: hidden; background: var(--color-surface, #fff); color: var(--color-text-primary, #1e1b2e); font-size: 0.84rem; }
.dab__head { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; padding: 9px 12px; background: var(--gradient-primary, linear-gradient(135deg, #733E87, #9d5cb5)); color: #fff; font-weight: 700; }
.dab__head small { font-weight: 500; opacity: 0.85; }
.dab__link { margin-inline-start: auto; color: #fff; font-weight: 600; font-size: 0.78rem; text-decoration: underline; text-underline-offset: 3px; }
.dab__note { padding: 10px 12px; margin: 0; color: var(--color-text-muted, #8b8798); }
.dab__line { display: grid; grid-template-columns: minmax(0, 1fr) auto 5.5em; gap: 10px; align-items: center; padding: 8px 12px; border-top: 1px solid var(--color-primary-border, #e7dcec); }
.dab__line:first-of-type { border-top: 0; }
.dab__line span small { display: block; font-size: 0.72rem; color: var(--color-text-muted, #8b8798); }
.dab__line b { font-variant-numeric: tabular-nums; text-align: end; }
.dab__line em { font-style: normal; font-size: 0.72rem; color: var(--color-text-muted, #8b8798); text-align: end; }
.dab__line--w { background: rgba(232, 246, 238, 0.65); }
.dab__line--total { background: var(--color-primary-soft, #f7f2f8); font-weight: 700; }
.dab__sub { padding: 6px 12px 10px 24px; border-top: 1px dashed var(--color-primary-border, #e7dcec); background: rgba(232, 246, 238, 0.3); }
.dab__e { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 5px 0; border-bottom: 1px dashed var(--color-primary-border, #e7dcec); }
.dab__d { color: var(--color-text-muted, #8b8798); width: 6.5em; }
.dab__r { flex: 1; min-width: 80px; color: var(--color-text-secondary, #6b6678); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.dab__sub > .dab-btn--pri { margin-top: 8px; }
.dab-btn { display: inline-flex; align-items: center; justify-content: center; gap: 4px; min-height: 30px; padding: 0 10px; border-radius: 8px; border: 1px solid var(--color-primary-border, #e7dcec); background: var(--color-surface, #fff); color: inherit; font-weight: 600; font-size: 0.78rem; cursor: pointer; }
.dab-btn:hover { background: var(--color-primary-soft, #f7f2f8); color: var(--color-primary, #733E87); }
.dab-btn--pri { background: var(--gradient-primary, linear-gradient(135deg, #733E87, #9d5cb5)); color: #fff; border-color: transparent; }
.dab-btn--pri:hover { color: #fff; }
.dab-in { color: #1d7a4c; }
.dab-out { color: #b3261e; }
.dab-tag { justify-self: end; padding: 2px 8px; border-radius: 99px; font-size: 0.7rem; font-weight: 600; background: var(--color-primary-soft, #f7f2f8); }
.dab-tag.ok { background: #e8f6ee; color: #1d7a4c; }
.dab-tag.bad { background: #fdecec; color: #b3261e; }
.dab-tag.warn { background: #fff4e0; color: #9a5b00; }
.dab__undo { display: flex; align-items: center; gap: 10px; padding: 8px 12px; background: #1e1b2e; color: #fff; font-weight: 600; }
.dab__undo button { background: none; border: 0; color: #e2b6f0; font-weight: 700; text-decoration: underline; cursor: pointer; }
</style>

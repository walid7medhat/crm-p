<template>
  <div class="acc-page">
    <div class="acc-head">
      <div>
        <h1>Accountant</h1>
        <small>Won deals, broker commissions and the company ledger</small>
      </div>
      <nav class="acc-tabs" aria-label="Accountant sections">
        <button :class="{ on: tab === 'deals' }" @click="setTab('deals')"><i class="ri-trophy-line"></i>Won deals</button>
        <button :class="{ on: tab === 'ledger' }" @click="setTab('ledger')"><i class="ri-book-2-line"></i>Ledger</button>
      </nav>
    </div>

    <!-- ===== Won deals ===== -->
    <template v-if="tab === 'deals'">
      <div class="acc-kpis">
        <div class="acc-kpi"><b>{{ short(totals.net_commission) }}</b><span>Commission after referral</span></div>
        <div class="acc-kpi"><b class="in">{{ short(totals.received) }}</b><span>Received</span></div>
        <div class="acc-kpi"><b>{{ short(totals.outstanding) }}</b><span>Still to collect</span></div>
        <div class="acc-kpi"><b>{{ short(totals.broker_share) }}</b><span>Broker share</span></div>
        <div class="acc-kpi"><b class="out">{{ short(totals.paid_to_broker) }}</b><span>Paid to brokers</span></div>
        <div class="acc-kpi hi"><b>{{ short(totals.balance) }}</b><span>Owed to brokers now</span></div>
        <div class="acc-kpi"><b>{{ short(totals.bs_not_received) }}</b><span>BS on uncollected</span></div>
      </div>

      <div class="acc-bar">
        <input id="acc-search" v-model="f.search" class="grow" placeholder="Search unit, buyer, seller, agent, deal no." @input="debouncedLoad">
        <AccDate id="acc-from" v-model="f.from" placeholder="Won from" title="Won from" @change="loadDeals" />
        <AccDate id="acc-to" v-model="f.to" placeholder="Won to" title="Won to" @change="loadDeals" />
        <AccSelect id="acc-type" v-model="f.deal_type" :options="typeOpts" icon="ri-home-4-line" search-placeholder="Search types…" @change="loadDeals" />
        <AccSelect v-if="options.branches.length" id="acc-branch" v-model="f.branch_id" :options="branchOpts" icon="ri-building-line" search-placeholder="Search branches…" @change="loadDeals" />
        <AccSelect id="acc-agent" v-model="f.agent_id" :options="agentOpts" icon="ri-user-line" search-placeholder="Search agents…" @change="loadDeals" />
        <AccSelect id="acc-status" v-model="f.status" :options="statusOpts" icon="ri-checkbox-circle-line" search-placeholder="Search statuses…" @change="loadDeals" />
        <button class="acc-btn" :disabled="exporting" @click="exportExcel"><i class="ri-file-excel-2-line"></i>Export Excel</button>
      </div>

      <div v-if="loadingDeals && !rows.length" class="acc-loading">Loading won deals…</div>
      <AccountingDealsTable v-else :rows="rows" :totals="totals" @pay="recordPayment" @open-agent="openAgent" @open-deal="openDeal" />
    </template>

    <!-- ===== Ledger ===== -->
    <template v-else>
      <div class="acc-kpis">
        <div class="acc-kpi"><b class="in">{{ short(ledger.summary.credits) }}</b><span>Credits · money in</span></div>
        <div class="acc-kpi"><b class="out">{{ short(ledger.summary.debits) }}</b><span>Debits · money out</span></div>
        <div class="acc-kpi hi"><b>{{ short(ledger.summary.balance) }}</b><span>Balance</span></div>
      </div>

      <div class="acc-bar">
        <input id="acc-l-search" v-model="lf.search" class="grow" placeholder="Search reference or note" @input="debouncedLedger">
        <AccDate id="acc-l-from" v-model="lf.from" placeholder="From date" title="From" @change="loadLedger(1)" />
        <AccDate id="acc-l-to" v-model="lf.to" placeholder="To date" title="To" @change="loadLedger(1)" />
        <AccSelect id="acc-l-type" v-model="lf.type" :options="entryTypeOpts" icon="ri-arrow-up-down-line" @change="loadLedger(1)" />
        <AccSelect id="acc-l-cat" v-model="lf.category" :options="categoryOpts" icon="ri-price-tag-3-line" search-placeholder="Search categories…" @change="loadLedger(1)" />
        <AccSelect id="acc-l-agent" v-model="lf.agent_id" :options="agentOpts" icon="ri-user-line" search-placeholder="Search agents…" @change="loadLedger(1)" />
        <button class="acc-btn" :disabled="exportingLedger" @click="exportLedger"><i :class="exportingLedger ? 'ri-loader-4-line' : 'ri-file-excel-2-line'"></i>Export Excel</button>
        <button class="acc-btn acc-btn--pri" @click="addEntry()"><i class="ri-add-line"></i>Add entry</button>
      </div>

      <div v-if="loadingLedger && !ledger.items.length" class="acc-loading">Loading ledger…</div>
      <AccountingLedgerTable v-else :items="ledger.items" @edit="editEntry" @delete="undoDelete.remove" @open-agent="openAgent" @open-deal="openDeal" />

      <div v-if="ledger.meta.last_page > 1" class="acc-bar" style="justify-content:flex-end">
        <span class="acc-note">Page {{ ledger.meta.page }} of {{ ledger.meta.last_page }} · {{ ledger.meta.total }} entries</span>
        <button class="acc-btn acc-btn--sm" :disabled="ledger.meta.page <= 1" @click="loadLedger(ledger.meta.page - 1)">Previous</button>
        <button class="acc-btn acc-btn--sm" :disabled="ledger.meta.page >= ledger.meta.last_page" @click="loadLedger(ledger.meta.page + 1)">Next</button>
      </div>
    </template>

    <AccountingEntryModal
      v-model="modal.open"
      :entry="modal.entry"
      :preset="modal.preset"
      :deals="options.deals"
      :agents="options.agents"
      @saved="refreshAll"
    />

    <div v-if="undoDelete.pending.value" class="acc-undo" role="status">
      Entry deleted <button @click="undoDelete.undo">Undo</button>
    </div>

    <ViewDealModal
      v-if="showDealViewModal"
      v-model="showDealViewModal"
      :deal="dealViewPayload"
      :auto-edit-section="dealViewAutoEditSection"
      @deal-updated="refreshAll"
    />
  </div>
</template>

<script setup>
import { computed, defineAsyncComponent, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { showCrmToast } from '@/utils/crmToast.js'
import { openDealView, useDealViewModal } from '@/composables/useDealViewModal.js'
import AccountingDealsTable from '@/components/accounting/AccountingDealsTable.vue'
import AccountingLedgerTable from '@/components/accounting/AccountingLedgerTable.vue'
import AccountingEntryModal from '@/components/accounting/AccountingEntryModal.vue'
import AccSelect from '@/components/accounting/AccSelect.vue'
import AccDate from '@/components/accounting/AccDate.vue'
import { useUndoDelete } from '@/components/accounting/useUndoDelete.js'
import { CATEGORIES, STATUS, accountingApi, apiError, downloadBlob, short, today } from '@/components/accounting/accounting.js'
import '@/components/accounting/accounting.css'

const ViewDealModal = defineAsyncComponent(() => import('@/components/kanban/deals/ViewDealModal.vue'))
const { showDealViewModal, dealViewPayload, dealViewAutoEditSection } = useDealViewModal()

const route = useRoute()
const router = useRouter()

const tab = ref(route.query.tab === 'ledger' ? 'ledger' : 'deals')
const options = reactive({ agents: [], branches: [], deals: [] })

// Options for the searchable filter selects ('' = no filter).
const typeOpts = [{ value: '', label: 'All types' }, { value: 'primary', label: 'Primary' }, { value: 'secondary', label: 'Resale' }, { value: 'rental', label: 'Rental' }]
const statusOpts = [{ value: '', label: 'All statuses' }, ...Object.entries(STATUS).map(([k, s]) => ({ value: k, label: s.label }))]
const entryTypeOpts = [{ value: '', label: 'Debit & credit' }, { value: 'credit', label: 'Credits (money in)' }, { value: 'debit', label: 'Debits (money out)' }]
const categoryOpts = [{ value: '', label: 'All categories' }, ...CATEGORIES.map((c) => ({ value: c.value, label: c.label }))]
const agentOpts = computed(() => [{ value: '', label: 'All agents' }, ...options.agents.map((a) => ({ value: a.id, label: a.name }))])
const branchOpts = computed(() => [{ value: '', label: 'All branches' }, ...options.branches.map((b) => ({ value: b.id, label: b.name }))])

const f = reactive({ search: '', from: '', to: '', deal_type: '', branch_id: '', agent_id: '', status: '' })
const rows = ref([])
const totals = ref({})
const loadingDeals = ref(false)
const exporting = ref(false)

const lf = reactive({ search: '', from: '', to: '', type: '', category: '', agent_id: '' })
const ledger = reactive({ items: [], summary: { credits: 0, debits: 0, balance: 0 }, meta: { page: 1, last_page: 1, total: 0 } })
const loadingLedger = ref(false)

const modal = reactive({ open: false, entry: null, preset: {} })

const clean = (o) => Object.fromEntries(Object.entries(o).filter(([, v]) => v !== '' && v !== null))

async function loadOptions() {
  try {
    Object.assign(options, await accountingApi.options())
  } catch (e) {
    showCrmToast({ kind: 'deleted', headline: apiError(e, 'Could not load filters.') })
  }
}

let dealsSeq = 0
async function loadDeals() {
  const seq = ++dealsSeq
  loadingDeals.value = true
  try {
    const res = await accountingApi.deals(clean(f))
    if (seq !== dealsSeq) return
    rows.value = res.rows || []
    totals.value = res.totals || {}
  } catch (e) {
    showCrmToast({ kind: 'deleted', headline: apiError(e, 'Could not load won deals.') })
  } finally {
    if (seq === dealsSeq) loadingDeals.value = false
  }
}

let ledgerSeq = 0
async function loadLedger(page = ledger.meta.page || 1) {
  const seq = ++ledgerSeq
  loadingLedger.value = true
  try {
    const res = await accountingApi.entries({ ...clean(lf), page, per_page: 50 })
    if (seq !== ledgerSeq) return
    Object.assign(ledger, res)
  } catch (e) {
    showCrmToast({ kind: 'deleted', headline: apiError(e, 'Could not load the ledger.') })
  } finally {
    if (seq === ledgerSeq) loadingLedger.value = false
  }
}

function debounce(fn, ms = 300) {
  let t
  return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms) }
}
const debouncedLoad = debounce(loadDeals)
const debouncedLedger = debounce(() => loadLedger(1))

async function refreshAll() {
  await Promise.all([loadDeals(), loadLedger()])
}
const undoDelete = useUndoDelete(refreshAll)

function setTab(t) {
  tab.value = t
  router.replace({ query: { ...route.query, tab: t === 'deals' ? undefined : t } }).catch(() => {})
}

function addEntry(preset = {}) {
  modal.entry = null
  modal.preset = preset
  modal.open = true
}
function editEntry(entry) {
  modal.entry = entry
  modal.preset = {}
  modal.open = true
}
/** Money still to collect → record it received; otherwise pay the broker what is owed. */
function recordPayment(r) {
  const base = { deal_id: r.id, user_id: r.agent?.id ?? null, entry_date: today() }
  if (r.outstanding > 0.005) addEntry({ ...base, category: 'commission_received', type: 'credit', amount: r.outstanding })
  else addEntry({ ...base, category: 'broker_payout', type: 'debit', amount: Math.max(0, r.balance) })
}

function openAgent(id) {
  router.push(`/accountant/agents/${id}`)
}
function openDeal(d) {
  openDealView({ id: d.id, deal_type: d.deal_type }, { autoEditSection: false })
}

async function exportExcel() {
  exporting.value = true
  try {
    const res = await accountingApi.exportDeals(clean(f))
    downloadBlob(res.data, `accountant-deals-${today()}.xlsx`)
  } catch (e) {
    showCrmToast({ kind: 'deleted', headline: 'Could not export.' })
  } finally {
    exporting.value = false
  }
}

const exportingLedger = ref(false)
async function exportLedger() {
  exportingLedger.value = true
  try {
    const res = await accountingApi.exportEntries(clean(lf))
    downloadBlob(res.data, `ledger-${today()}.xlsx`)
  } catch (e) {
    showCrmToast({ kind: 'deleted', headline: 'Could not export the ledger.' })
  } finally {
    exportingLedger.value = false
  }
}

onMounted(() => {
  loadOptions()
  loadDeals()
  loadLedger(1)
})
</script>

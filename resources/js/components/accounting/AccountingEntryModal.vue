<template>
  <Teleport to="body">
    <div v-if="modelValue" class="acm-backdrop" @mousedown.self="close">
      <form class="acm" role="dialog" aria-modal="true" :aria-label="title" @submit.prevent="save">
        <header class="acm__head">
          <h3>{{ title }}</h3>
          <button type="button" class="acm__x" aria-label="Close" @click="close"><i class="ri-close-line"></i></button>
        </header>

        <div class="acm__seg">
          <label :class="{ on: form.type === 'credit' }"><input v-model="form.type" type="radio" value="credit"> <i class="ri-arrow-down-circle-line"></i> Credit · money in</label>
          <label :class="{ on: form.type === 'debit' }"><input v-model="form.type" type="radio" value="debit"> <i class="ri-arrow-up-circle-line"></i> Debit · money out</label>
        </div>

        <div class="acm__grid">
          <label>Date<AccDate id="acm-date" v-model="form.entry_date" placeholder="Entry date" :clearable="false" /></label>
          <label>Amount (AED)<MoneyInput id="acm-amount" v-model="form.amount" placeholder="0.00" required /></label>
          <label class="full">Category
            <AccSelect id="acm-category" v-model="form.category" :options="categorySelect" icon="ri-price-tag-3-line" search-placeholder="Search categories…" @change="onCategory" />
          </label>
          <label>Deal (optional)
            <AccSelect id="acm-deal" v-model="form.deal_id" :options="dealSelect" :disabled="lockDeal" icon="ri-home-4-line" placeholder="— none —" :search-placeholder="dealSearchPh" @change="onDeal" />
          </label>
          <label>Agent (optional)
            <AccSelect id="acm-agent" v-model="form.user_id" :options="agentSelect" icon="ri-user-line" placeholder="— none —" search-placeholder="Search agents…" @change="onAgent" />
          </label>
          <label>Reference<input id="acm-ref" v-model="form.reference" maxlength="120" placeholder="Cheque / transfer no."></label>
          <label>Note<input id="acm-note" v-model="form.note" maxlength="2000"></label>
        </div>

        <p class="acm__hint"><i class="ri-information-line"></i> {{ hint }}</p>
        <p v-if="error" class="acm__err">{{ error }}</p>

        <footer class="acm__foot">
          <button type="button" class="acm-btn" @click="close">Cancel</button>
          <button class="acm-btn acm-btn--pri" :disabled="saving">
            <i :class="saving ? 'ri-loader-4-line acm-spin' : 'ri-check-line'"></i>{{ entry ? 'Save changes' : 'Save entry' }}
          </button>
        </footer>
      </form>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { showCrmToast } from '@/utils/crmToast.js'
import { CATEGORIES, accountingApi, apiError, today } from './accounting.js'
import MoneyInput from '@/components/common/MoneyInput.vue'
import AccSelect from './AccSelect.vue'
import AccDate from './AccDate.vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  /** Existing entry to edit (from the API), or null to add. */
  entry: { type: Object, default: null },
  /** Prefill for a new entry: { type, category, deal_id, user_id, amount }. */
  preset: { type: Object, default: () => ({}) },
  deals: { type: Array, default: () => [] },
  agents: { type: Array, default: () => [] },
  lockDeal: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue', 'saved'])

const form = reactive({})
const saving = ref(false)
const error = ref('')

const title = computed(() => (props.entry ? 'Edit ledger entry' : 'Add ledger entry'))

// The entry's own deal / agent stay selectable even when not in the passed lists
// (e.g. a deal that is no longer "won", or a statement filtered to one agent).
const dealOptions = computed(() => {
  const list = [...props.deals]
  const d = props.entry?.deal
  if (d && !list.some((x) => x.id === d.id)) list.unshift({ id: d.id, label: d.label || `#${d.id}`, agent_id: props.entry?.agent?.id ?? null })
  if (props.preset?.deal_id && !list.some((x) => x.id === props.preset.deal_id)) list.unshift({ id: props.preset.deal_id, label: props.preset.deal_label || `Deal #${props.preset.deal_id}`, agent_id: props.preset.user_id ?? null })
  return list
})
const agentOptions = computed(() => {
  const list = [...props.agents]
  const a = props.entry?.agent
  if (a && !list.some((x) => x.id === a.id)) list.unshift({ id: a.id, name: a.name })
  if (props.preset?.user_id && !list.some((x) => x.id === props.preset.user_id)) list.unshift({ id: props.preset.user_id, name: props.preset.user_name || `User #${props.preset.user_id}` })
  return list
})
// Options for the searchable selects (hint = second line, also searched).
const categorySelect = CATEGORIES.map((c) => ({ value: c.value, label: c.label, hint: c.type === 'credit' ? 'Credit · money in' : 'Debit · money out' }))
const agentName = (id) => agentOptions.value.find((a) => a.id === id)?.name || ''
// With an agent chosen, the Deal list shows only that agent's deals (the chosen deal always stays).
const sameId = (a, b) => a != null && b != null && String(a) === String(b)
const visibleDeals = computed(() => (form.user_id == null || form.user_id === ''
  ? dealOptions.value
  : dealOptions.value.filter((d) => sameId(d.agent_id, form.user_id) || sameId(d.id, form.deal_id))))
const dealSearchPh = computed(() => (form.user_id ? `Search ${agentName(form.user_id) || 'this agent'}'s deals…` : 'Search deal name, unit or agent…'))
const dealSelect = computed(() => [{ value: null, label: visibleDeals.value.length ? '— none —' : '— no won deals for this agent —' }, ...visibleDeals.value.map((d) => ({ value: d.id, label: d.label, hint: d.hint || agentName(d.agent_id) }))])
const agentSelect = computed(() => [{ value: null, label: '— none —' }, ...agentOptions.value.map((a) => ({ value: a.id, label: a.name }))])
const hint = computed(() => {
  if (form.category === 'commission_received' && form.deal_id) return "Adds to this deal's Amount received (Q)."
  if (form.category === 'broker_payout' && form.deal_id) return "Adds to this deal's Paid to broker (S) and the agent's statement."
  if (form.category === 'broker_payout') return "Shows on the agent's statement."
  return 'Only moves the company balance.'
})

function reset() {
  const e = props.entry
  const p = props.preset || {}
  const category = e?.category || p.category || 'commission_received'
  Object.assign(form, {
    entry_date: e?.entry_date || p.entry_date || today(),
    type: e?.type || p.type || CATEGORIES.find((c) => c.value === category)?.type || 'credit',
    category,
    amount: e?.amount ?? (p.amount > 0 ? Math.round(p.amount * 100) / 100 : ''),
    deal_id: e?.deal?.id ?? p.deal_id ?? null,
    user_id: e?.agent?.id ?? p.user_id ?? null,
    reference: e?.reference || '',
    note: e?.note || '',
  })
  error.value = ''
}

watch(() => props.modelValue, (open) => {
  if (open) {
    reset()
    nextTick(() => document.getElementById('acm-amount')?.focus())
  }
}, { immediate: true })

function onCategory() {
  form.type = CATEGORIES.find((c) => c.value === form.category)?.type || form.type
}
function onAgent() {
  // Picked another agent: drop a deal that belongs to someone else (unless the deal is locked).
  if (props.lockDeal || form.deal_id == null || !form.user_id) return
  const d = dealOptions.value.find((x) => sameId(x.id, form.deal_id))
  if (d?.agent_id && !sameId(d.agent_id, form.user_id)) form.deal_id = null
}
function onDeal() {
  const d = dealOptions.value.find((x) => x.id === form.deal_id)
  if (d?.agent_id && !form.user_id) form.user_id = d.agent_id
}

function close() {
  emit('update:modelValue', false)
}

async function save() {
  if (!(Number(form.amount) > 0)) {
    error.value = 'Enter an amount above 0.'
    return
  }
  saving.value = true
  error.value = ''
  try {
    const body = { ...form, amount: Number(form.amount) }
    const saved = props.entry ? await accountingApi.update(props.entry.id, body) : await accountingApi.create(body)
    showCrmToast({ kind: props.entry ? 'updated' : 'created', headline: props.entry ? 'Entry updated' : 'Entry added', subtitle: `${form.type === 'credit' ? 'Credit' : 'Debit'} · AED ${Number(form.amount).toLocaleString('en-US')}` })
    emit('saved', saved)
    close()
  } catch (e) {
    error.value = apiError(e, 'Could not save the entry.')
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.acm-backdrop { position: fixed; inset: 0; z-index: 50000; display: grid; place-items: center; padding: 16px; background: rgba(30, 15, 40, 0.45); }
.acm { font-size: 13px; width: min(520px, 100%); max-height: calc(100vh - 32px); overflow: auto; background: var(--color-surface, #fff); color: var(--color-text-primary, #1e1b2e); border-radius: 18px; box-shadow: 0 20px 60px rgba(40, 10, 60, 0.35); padding: 16px 18px; }
.acm__head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.acm__head h3 { margin: 0 !important; font-size: 17px !important; line-height: 1.3 !important; font-weight: 700; color: var(--color-primary, #733E87); }
.acm__x { border: 0; background: none; font-size: 20px; color: var(--color-text-muted, #8b8798); cursor: pointer; width: 36px; height: 36px; border-radius: 10px; }
.acm__x:hover { background: var(--color-primary-soft, #f7f2f8); }
.acm__seg { display: flex; border: 1px solid var(--color-primary-border, #e7dcec); border-radius: 12px; overflow: hidden; margin-bottom: 12px; }
.acm__seg label { flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 8px; cursor: pointer; font-weight: 600; font-size: 13px; margin: 0; }
.acm__seg input { position: absolute; opacity: 0; pointer-events: none; }
.acm__seg label.on { background: var(--color-primary, #733E87); color: #fff; }
.acm__grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 10px; }
.acm__grid label { display: grid; gap: 4px; font-size: 12px; font-weight: 600; color: var(--color-text-secondary, #6b6678); margin: 0; }
.acm__grid label.full { grid-column: 1 / -1; }
.acm__grid .accs, .acm__grid .accd { width: 100%; }
.acm__grid input, .acm__grid select { font-size: 13px; min-height: 36px; padding: 8px 10px; border: 1px solid var(--color-primary-border, #e7dcec); border-radius: 10px; background: var(--color-surface, #fff); color: inherit; width: 100%; }
.acm__grid input:focus, .acm__grid select:focus { outline: 3px solid rgba(115, 62, 135, 0.25); border-color: var(--color-primary, #733E87); }
.acm__hint { margin: 10px 0 0; font-size: 12px; color: var(--color-text-muted, #8b8798); }
.acm__err { margin: 8px 0 0; color: #b3261e; font-weight: 600; font-size: 12px; }
.acm__foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
.acm-btn { display: inline-flex; align-items: center; gap: 6px; min-height: 36px; padding: 0 14px; font-size: 13px; border-radius: 10px; border: 1px solid var(--color-primary-border, #e7dcec); background: var(--color-surface, #fff); font-weight: 600; cursor: pointer; color: inherit; }
.acm-btn--pri { background: var(--gradient-primary, linear-gradient(135deg, #733E87, #9d5cb5)); color: #fff; border-color: transparent; }
.acm-btn:disabled { opacity: 0.6; cursor: default; }
.acm-spin { animation: acm-spin 0.8s linear infinite; }
@keyframes acm-spin { to { transform: rotate(360deg); } }
@media (max-width: 560px) { .acm__grid { grid-template-columns: minmax(0, 1fr); } .acm__grid input, .acm__grid select { font-size: 16px; } }
@media (prefers-reduced-motion: reduce) { .acm-spin { animation: none; } }
</style>

<template>
  <div class="acc-scroll">
    <table class="acc-table">
      <thead>
        <tr>
          <th v-for="c in cols" :key="c.key" :class="{ n: c.num }">{{ c.label }}<small v-if="c.hint">{{ c.hint }}</small></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="r in rows" :key="r.id">
          <td v-for="c in cols" :key="c.key" :class="{ n: c.num, ed: c.key === 'received' || c.key === 'paid_to_broker' }">
            <template v-if="c.key === 'date'">{{ shortDate(r.date) }}</template>
            <template v-else-if="c.key === 'agent'">
              <button v-if="r.agent" class="acc-lk acc-cut" :title="r.agent.name" @click="$emit('open-agent', r.agent.id)">{{ r.agent.name }}</button>
              <span v-else>—</span>
            </template>
            <template v-else-if="c.key === 'unit_no'">
              <button class="acc-lk acc-deal" :title="dealLabel(r) + (r.deal_number ? ' · ' + r.deal_number : '')" @click="$emit('open-deal', r)">
                <span class="acc-cut">{{ r.deal_name || r.deal_number || ('#' + r.id) }}</span>
                <small v-if="r.unit_no" class="acc-cut">Unit {{ r.unit_no }}</small>
              </button>
            </template>
            <template v-else-if="c.key === 'rate'">{{ pct(r.rate / 100, 2) }}</template>
            <template v-else-if="c.key === 'broker_pct'">
              <span :title="r.broker_pct_source === 'split' ? 'From the deal\'s commission split' : 'From the agent\'s profile %'">{{ pct(r.broker_pct) }}</span>
            </template>
            <template v-else-if="c.key === 'received'"><span class="acc-in">{{ money(r.received) }}</span></template>
            <template v-else-if="c.key === 'paid_to_broker'"><span class="acc-out">{{ money(r.paid_to_broker) }}</span></template>
            <template v-else-if="c.key === 'balance'"><b v-if="r.balance > 0.005" class="acc-out">{{ money(r.balance) }}</b><span v-else>{{ money(r.balance) }}</span></template>
            <template v-else-if="c.key === 'status'"><span class="acc-tag" :class="STATUS[r.status]?.cls">{{ STATUS[r.status]?.label }}</span></template>
            <template v-else-if="c.num">{{ money(r[c.key]) }}</template>
            <span v-else class="acc-cut" :title="r[c.key] || ''">{{ r[c.key] || '—' }}</span>
          </td>
          <td><button class="acc-btn acc-btn--sm acc-btn--pri" @click="$emit('pay', r)"><i class="ri-add-line"></i>Record payment</button></td>
        </tr>
        <tr v-if="!rows.length"><td :colspan="cols.length + 1" class="acc-empty">No won deals match these filters.</td></tr>
      </tbody>
      <tfoot v-if="rows.length && totals">
        <tr>
          <td v-for="(c, i) in cols" :key="c.key" :class="{ n: c.num }">
            <template v-if="i === 0">Total ({{ totals.count }})</template>
            <template v-else-if="TOTAL_KEYS.includes(c.key)">{{ money(totals[c.key]) }}</template>
          </td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { STATUS, dealLabel, money, pct, shortDate } from './accounting.js'

const props = defineProps({
  rows: { type: Array, default: () => [] },
  totals: { type: Object, default: null },
  hide: { type: Array, default: () => [] },
})
defineEmits(['pay', 'open-agent', 'open-deal'])

const TOTAL_KEYS = ['price', 'commission', 'referral', 'net_commission', 'broker_share', 'received', 'bs_received', 'paid_to_broker', 'balance', 'bs_not_received', 'outstanding']

const ALL = [
  { key: 'date', label: 'Date' },
  { key: 'deal_type_label', label: 'Type' },
  { key: 'branch', label: 'Branch' },
  { key: 'team_leader', label: 'Team leader' },
  { key: 'agent', label: 'Agent' },
  { key: 'seller', label: 'Seller' },
  { key: 'buyer', label: 'Buyer' },
  { key: 'unit_no', label: 'Deal / unit' },
  { key: 'price', label: 'Unit price', num: true },
  { key: 'rate', label: 'Comm. %', num: true },
  { key: 'commission', label: 'Commission', num: true, hint: 'J × K' },
  { key: 'referral', label: 'Referral', num: true },
  { key: 'net_commission', label: 'After referral', num: true, hint: 'L − M' },
  { key: 'broker_pct', label: 'Broker %', num: true },
  { key: 'broker_share', label: 'Broker share', num: true, hint: 'N × P' },
  { key: 'received', label: 'Received', num: true, hint: 'from ledger' },
  { key: 'bs_received', label: 'BS on received', num: true, hint: 'Q × P' },
  { key: 'paid_to_broker', label: 'Paid to broker', num: true, hint: 'from ledger' },
  { key: 'balance', label: 'Balance', num: true, hint: 'R − S' },
  { key: 'bs_not_received', label: 'BS not received', num: true, hint: '(N − Q) × P' },
  { key: 'outstanding', label: 'To collect', num: true, hint: 'N − Q' },
  { key: 'status', label: 'Status' },
]

const cols = computed(() => ALL.filter((c) => !props.hide.includes(c.key)))
</script>

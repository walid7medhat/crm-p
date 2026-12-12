<template>
  <div class="acc-scroll">
    <table class="acc-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Category</th>
          <th>Deal / unit</th>
          <th v-if="showAgent">Agent</th>
          <th>Reference</th>
          <th>Note</th>
          <th class="n">Debit</th>
          <th class="n">Credit</th>
          <th class="n">Balance</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="e in items" :key="e.id">
          <td>{{ shortDate(e.entry_date) }}</td>
          <td><span class="acc-cut" :title="e.category_label">{{ e.category_label }}</span></td>
          <td>
            <button v-if="e.deal" class="acc-lk acc-deal" :title="e.deal.label + (e.deal.deal_number ? ' · ' + e.deal.deal_number : '')" @click="$emit('open-deal', e.deal)">
              <span class="acc-cut">{{ e.deal.deal_name || e.deal.deal_number || ('#' + e.deal.id) }}</span>
              <small v-if="e.deal.unit_no" class="acc-cut">Unit {{ e.deal.unit_no }}</small>
            </button>
            <span v-else>—</span>
          </td>
          <td v-if="showAgent">
            <button v-if="e.agent" class="acc-lk acc-cut" :title="e.agent.name" @click="$emit('open-agent', e.agent.id)">{{ e.agent.name }}</button>
            <span v-else>—</span>
          </td>
          <td><span class="acc-cut" :title="e.reference || ''">{{ e.reference || '—' }}</span></td>
          <td><span class="acc-cut acc-cut--wide" :title="e.note || ''">{{ e.note || '' }}</span></td>
          <td class="n acc-out">{{ e.type === 'debit' ? money(e.amount) : '' }}</td>
          <td class="n acc-in">{{ e.type === 'credit' ? money(e.amount) : '' }}</td>
          <td class="n"><b>{{ money(e.running_balance) }}</b></td>
          <td>
            <button class="acc-btn acc-btn--sm" title="Edit" @click="$emit('edit', e)"><i class="ri-edit-line"></i></button>
            <button class="acc-btn acc-btn--sm" title="Delete" @click="$emit('delete', e)"><i class="ri-delete-bin-line"></i></button>
          </td>
        </tr>
        <tr v-if="!items.length"><td :colspan="showAgent ? 10 : 9" class="acc-empty">No entries yet.</td></tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { money, shortDate } from './accounting.js'

defineProps({
  items: { type: Array, default: () => [] },
  showAgent: { type: Boolean, default: true },
})
defineEmits(['edit', 'delete', 'open-agent', 'open-deal'])
</script>

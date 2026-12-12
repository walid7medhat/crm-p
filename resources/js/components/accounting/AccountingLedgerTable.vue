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
          <td>{{ e.category_label }}</td>
          <td>
            <button v-if="e.deal" class="acc-lk" @click="$emit('open-deal', e.deal)">{{ e.deal.unit_no || e.deal.deal_number || ('#' + e.deal.id) }}</button>
            <span v-else>—</span>
          </td>
          <td v-if="showAgent">
            <button v-if="e.agent" class="acc-lk" @click="$emit('open-agent', e.agent.id)">{{ e.agent.name }}</button>
            <span v-else>—</span>
          </td>
          <td>{{ e.reference || '—' }}</td>
          <td class="wrap">{{ e.note || '' }}</td>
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

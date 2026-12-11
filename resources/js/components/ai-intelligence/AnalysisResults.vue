<template>
  <section v-if="run" class="ai-results">
    <div class="ai-metrics">
      <article class="ai-metric">
        <span class="ai-metric__n">{{ run.total_scanned }}</span>
        <span class="ai-metric__l">Scanned</span>
      </article>
      <article class="ai-metric ai-metric--match">
        <span class="ai-metric__n">{{ run.total_matched }}</span>
        <span class="ai-metric__l">Matching</span>
      </article>
      <article class="ai-metric">
        <span class="ai-metric__n">{{ run.total_unmatched }}</span>
        <span class="ai-metric__l">Not matching</span>
      </article>
      <article class="ai-metric ai-metric--review">
        <span class="ai-metric__n">{{ run.total_review }}</span>
        <span class="ai-metric__l">Needs review</span>
      </article>
      <article class="ai-metric">
        <span class="ai-metric__n">{{ run.match_percentage }}%</span>
        <span class="ai-metric__l">Match rate</span>
      </article>
    </div>

    <p v-if="run.request_count" class="ai-note">
      Actual API usage: {{ run.input_tokens ?? 'not reported' }} input tokens,
      {{ run.output_tokens ?? 'not reported' }} output tokens,
      {{ run.request_count }} request{{ run.request_count === 1 ? '' : 's' }}.
      <template v-if="!run.usage_complete"> Totals are incomplete because the API omitted usage on at least one request.</template>
      <template v-else-if="run.cost_is_estimate"> Estimated cost ${{ run.estimated_cost_usd }} from configured rates. This is not an invoice.</template>
    </p>

    <div v-if="run.truncated" class="ai-note">
      This run stopped at the configured lead cap. Narrow the date range to scan the rest.
    </div>

    <div class="ai-breakdown">
      <div>
        <p class="ai-breakdown__title">Classification</p>
        <ul>
          <li><span>Match</span><strong>{{ summary.classification?.match || 0 }}</strong></li>
          <li><span>No match</span><strong>{{ summary.classification?.no_match || 0 }}</strong></li>
          <li><span>Review</span><strong>{{ summary.classification?.review || 0 }}</strong></li>
        </ul>
      </div>
      <div>
        <p class="ai-breakdown__title">Branches</p>
        <ul>
          <li v-for="(count, label) in summary.branches || {}" :key="label">
            <span>{{ label }}</span><strong>{{ count }}</strong>
          </li>
          <li v-if="!Object.keys(summary.branches || {}).length"><span>No rows yet</span></li>
        </ul>
      </div>
      <div>
        <p class="ai-breakdown__title">Expressions</p>
        <ul>
          <li v-for="item in summary.keywords || []" :key="item.label">
            <span>{{ item.label }}</span><strong>{{ item.count }}</strong>
          </li>
          <li v-if="!(summary.keywords || []).length"><span>None recorded</span></li>
        </ul>
      </div>
      <div>
        <p class="ai-breakdown__title">Why they matched</p>
        <ul>
          <li v-for="item in summary.match_reasons || []" :key="item.label">
            <span>{{ item.label }}</span><strong>{{ item.count }}</strong>
          </li>
          <li v-if="!(summary.match_reasons || []).length"><span>None recorded</span></li>
        </ul>
      </div>
    </div>

    <div class="ai-toolbar">
      <div class="ai-filters" role="tablist">
        <button
          v-for="filter in filters"
          :key="filter.id"
          type="button"
          class="ai-filter"
          :class="{ 'is-on': classification === filter.id }"
          @click="$emit('filter', filter.id)"
        >
          {{ filter.label }}
        </button>
      </div>
      <button type="button" class="ai-btn" @click="$emit('export')">Export CSV</button>
    </div>

    <div class="ai-table-wrap">
      <table class="ai-table">
        <thead>
          <tr>
            <th>Lead</th>
            <th>Classification</th>
            <th>Confidence</th>
            <th>Reason</th>
            <th>Evidence</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!results.length">
            <td colspan="5" class="ai-empty">No rows for this filter.</td>
          </tr>
          <tr v-for="row in results" :key="row.id">
            <td>
              <button type="button" class="ai-lead" @click="openLead(row)">{{ row.lead_name || 'Lead' }}</button>
              <div class="ai-sub">#{{ row.lead_id }} · {{ row.stage_name || 'Stage' }} · {{ row.branch_label || 'Branch' }}</div>
            </td>
            <td>
              <span class="ai-pill" :class="`ai-pill--${row.classification}`">{{ label(row.classification) }}</span>
              <div v-if="row.reused" class="ai-sub">Reused previous result</div>
            </td>
            <td>{{ row.confidence }}%</td>
            <td class="ai-reason">{{ row.reason || '—' }}</td>
            <td>
              <ul class="ai-evidence">
                <li v-for="(item, index) in exactQuotes(row)" :key="index">
                  <span class="ai-kind is-confirmed">Exact quote</span>
                  <span>{{ item.source }}: {{ item.quote }}</span>
                </li>
                <li v-if="!exactQuotes(row).length" class="ai-sub">No exact source quote.</li>
              </ul>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="meta.last_page > 1" class="ai-pager">
      <button type="button" class="ai-btn" :disabled="meta.current_page <= 1" @click="$emit('page', meta.current_page - 1)">Previous</button>
      <span>{{ meta.current_page }} / {{ meta.last_page }}</span>
      <button type="button" class="ai-btn" :disabled="meta.current_page >= meta.last_page" @click="$emit('page', meta.current_page + 1)">Next</button>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { openLeadView } from '@/composables/useLeadViewModal.js'

const props = defineProps({
  run: { type: Object, default: null },
  results: { type: Array, default: () => [] },
  meta: { type: Object, default: () => ({ current_page: 1, last_page: 1, total: 0 }) },
  classification: { type: String, default: '' },
})

defineEmits(['filter', 'export', 'page'])

const filters = [
  { id: '', label: 'All' },
  { id: 'match', label: 'Matching' },
  { id: 'no_match', label: 'Not matching' },
  { id: 'review', label: 'Needs review' },
]

const summary = computed(() => props.run?.summary || {})

function label(value) {
  if (value === 'match') return 'Match'
  if (value === 'no_match') return 'No match'
  return 'Review'
}

function exactQuotes(row) {
  return (row.evidence || []).filter((item) => item?.kind === 'confirmed' && String(item.quote || '').trim() !== '')
}

function openLead(row) {
  if (!row?.lead_id) return
  openLeadView(row.lead_id)
}
</script>

<style scoped>
.ai-results { display: flex; flex-direction: column; gap: 14px; }
.ai-metrics, .ai-breakdown { display: grid; gap: 10px; }
.ai-metrics { grid-template-columns: repeat(5, minmax(0, 1fr)); }
.ai-breakdown { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.ai-metric, .ai-breakdown > div {
  background: var(--base, #fff);
  border: 1px solid rgba(var(--color-primary-rgb, 11, 7, 54), 0.12);
  border-radius: 12px;
  padding: 12px;
}
.ai-metric__n { display: block; font-size: 16px; font-weight: 700; line-height: 1.2; color: var(--color-primary, #0b0736); }
.ai-metric__l, .ai-sub { color: var(--neutral-600, #667085); font-size: 12px; }
.ai-metric--match .ai-metric__n { color: #067647; }
.ai-metric--review .ai-metric__n { color: #b54708; }
.ai-breakdown__title { margin: 0 0 8px; font-size: 13px; font-weight: 700; line-height: 1.3; color: var(--color-primary, #0b0736); }
.ai-breakdown ul { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px; }
.ai-breakdown li { display: flex; justify-content: space-between; gap: 8px; font-size: 12px; }
.ai-note, .ai-empty { font-size: 12px; color: var(--neutral-700, #475467); }
.ai-toolbar, .ai-pager { display: flex; justify-content: space-between; gap: 8px; align-items: center; flex-wrap: wrap; }
.ai-filters { display: flex; gap: 6px; flex-wrap: wrap; }
.ai-filter, .ai-btn {
  border: 1px solid rgba(var(--color-primary-rgb, 11, 7, 54), 0.16);
  background: transparent;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 12px;
  cursor: pointer;
}
.ai-filter.is-on, .ai-btn { background: var(--color-primary, #0b0736); color: #fff; border-color: transparent; }
.ai-btn:disabled { opacity: 0.45; cursor: not-allowed; }
.ai-table-wrap { overflow-x: auto; border: 1px solid rgba(var(--color-primary-rgb, 11, 7, 54), 0.12); border-radius: 12px; }
.ai-table { width: 100%; min-width: 720px; border-collapse: collapse; font-size: 13px; }
.ai-table th, .ai-table td { padding: 10px 12px; text-align: left; vertical-align: top; border-bottom: 1px solid rgba(var(--color-primary-rgb, 11, 7, 54), 0.08); }
.ai-table th { font-size: 11px; letter-spacing: 0.04em; text-transform: uppercase; color: var(--neutral-600, #667085); }
.ai-lead {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--color-primary, #0b0736);
  font: inherit;
  font-weight: 650;
  text-align: left;
  cursor: pointer;
}
.ai-reason { max-width: 280px; }
.ai-pill { display: inline-flex; border-radius: 999px; padding: 2px 8px; font-size: 11px; font-weight: 650; }
.ai-pill--match { background: #e7f8ef; color: #067647; }
.ai-pill--no_match { background: #f2f4f7; color: #475467; }
.ai-pill--review { background: #fff4e5; color: #b54708; }
.ai-evidence { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px; }
.ai-kind { display: inline-flex; margin-right: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
.ai-kind.is-confirmed { color: #067647; }
.ai-kind.is-inferred { color: #b54708; }
@media (max-width: 900px) {
  .ai-metrics, .ai-breakdown { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 640px) {
  .ai-metrics, .ai-breakdown { grid-template-columns: 1fr; }
}
</style>

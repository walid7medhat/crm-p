<template>
  <div class="dashboard-main-body ai-page">
    <header class="ai-head">
      <div>
        <p class="ai-title" role="heading" aria-level="1">AI Intelligence</p>
        <p>Read-only lead analysis for Super Admin review. Results never change lead stage, status, or assignment.</p>
      </div>
      <span v-if="status" class="ai-model">{{ status.model }}</span>
    </header>

    <div v-if="status && !status.enabled" class="ai-banner">
      AI Intelligence is turned off. Set OPENAI_ENABLED=true on the server after the API key is configured.
    </div>
    <div v-else-if="status && !status.configured" class="ai-banner">
      The module is enabled, but the server has no OpenAI API key yet.
    </div>
    <div v-if="error" class="ai-banner ai-banner--err">{{ error }}</div>

    <form v-if="status?.enabled" class="ai-card" @submit.prevent="startRun">
      <div class="ai-grid">
        <label>
          Stage
          <select v-model="form.stage_id">
            <option value="">All stages</option>
            <option v-for="stage in options.stages" :key="stage.id" :value="String(stage.id)">{{ stage.name }}</option>
          </select>
        </label>
        <label>
          Branch
          <select v-model="form.branch_key">
            <option v-for="branch in options.branches" :key="branch.key" :value="branch.key">{{ branch.label }}</option>
          </select>
        </label>
        <label>
          From
          <input v-model="form.date_from" type="date" required />
        </label>
        <label>
          To
          <input v-model="form.date_to" type="date" required />
        </label>
        <label class="ai-span-2">
          Analysis type
          <select v-model="form.analysis_type" @change="applyPreset">
            <option v-for="type in options.analysis_types" :key="type.key" :value="type.key">{{ type.label }}</option>
          </select>
        </label>
      </div>

      <fieldset class="ai-sections">
        <legend>Lead data to include</legend>
        <div v-for="section in options.sections" :key="section.key" class="ai-section">
          <button type="button" class="ai-section__title" @click="toggleSection(section)">
            {{ section.label }}
          </button>
          <label v-for="field in section.fields" :key="field.key" class="ai-check">
            <input
              type="checkbox"
              :checked="selected(section.key, field.key)"
              @change="toggleField(section.key, field.key)"
            />
            {{ field.label }}
          </label>
        </div>
      </fieldset>

      <label class="ai-instruction">
        Search instruction
        <textarea
          v-model="form.instruction"
          rows="4"
          maxlength="2000"
          placeholder="Describe who to find. Arabic, English, and Arabizi are all understood."
        />
      </label>

      <div class="ai-actions">
        <button type="submit" class="ai-submit" :disabled="submitting">
          {{ submitting ? 'Queuing…' : 'Run analysis' }}
        </button>
        <button v-if="current?.status === 'queued' || current?.status === 'running'" type="button" class="ai-text" @click="cancelRun">
          Cancel
        </button>
        <button v-if="current?.status === 'failed' || current?.status === 'cancelled'" type="button" class="ai-text" @click="retryRun">
          Retry
        </button>
      </div>
    </form>

    <section v-if="current" class="ai-card">
      <div class="ai-progress-head">
        <strong>{{ current.stage_label }} · {{ branchLabel(current.branch_key) }}</strong>
        <span>{{ current.status }} · {{ current.progress_percent }}%</span>
      </div>
      <div class="ai-bar" aria-hidden="true">
        <span :style="{ width: `${current.progress_percent || 0}%` }" />
      </div>
      <p class="ai-progress-copy">
        {{ current.processed_count }} of {{ current.total_eligible }} leads processed.
        <span v-if="current.error_message"> {{ current.error_message }}</span>
      </p>
      <p class="ai-instruction-preview">{{ current.instruction }}</p>

      <AnalysisResults
        :run="current"
        :results="current.results || []"
        :meta="current.results_meta || { current_page: 1, last_page: 1, total: 0 }"
        :classification="classification"
        @filter="setFilter"
        @page="setPage"
        @export="exportRun"
      />
    </section>

    <section v-if="runs.length" class="ai-card">
      <p class="ai-card__title">Recent analyses</p>
      <button
        v-for="run in runs"
        :key="run.id"
        type="button"
        class="ai-history"
        :class="{ 'is-on': current?.id === run.id }"
        @click="openRun(run.id)"
      >
        <span>{{ run.stage_label }} · {{ run.analysis_type }}</span>
        <span>{{ run.status }} · {{ run.total_matched }}/{{ run.total_scanned }}</span>
      </button>
    </section>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import api from '@/plugins/axios'
import AnalysisResults from '@/components/ai-intelligence/AnalysisResults.vue'

const status = ref(null)
const options = ref({ stages: [], branches: [], analysis_types: [], sections: [] })
const runs = ref([])
const current = ref(null)
const error = ref('')
const submitting = ref(false)
const classification = ref('')
const page = ref(1)
let pollTimer = null

const form = reactive({
  stage_id: '',
  branch_key: 'all',
  date_from: daysAgo(30),
  date_to: daysAgo(0),
  analysis_type: 'custom',
  instruction: '',
  sections: {},
})

onMounted(async () => {
  await loadStatus()
  if (status.value?.enabled) {
    await Promise.all([loadOptions(), loadRuns()])
  }
})

onBeforeUnmount(() => stopPoll())

function daysAgo(days) {
  const date = new Date()
  date.setDate(date.getDate() - days)
  return date.toISOString().slice(0, 10)
}

async function loadStatus() {
  const { data } = await api.get('/admin/ai-intelligence/status')
  status.value = data.data
}

async function loadOptions() {
  const { data } = await api.get('/admin/ai-intelligence/options')
  options.value = data.data
  const preset = {}
  for (const section of options.value.sections || []) {
    preset[section.key] = section.fields.filter((field) => field.default).map((field) => field.key)
  }
  form.sections = preset
}

async function loadRuns() {
  const { data } = await api.get('/admin/ai-intelligence/runs')
  runs.value = data.data.runs || []
}

function selected(section, field) {
  return (form.sections[section] || []).includes(field)
}

function toggleField(section, field) {
  const currentFields = new Set(form.sections[section] || [])
  if (currentFields.has(field)) currentFields.delete(field)
  else currentFields.add(field)
  form.sections = { ...form.sections, [section]: [...currentFields] }
}

function toggleSection(section) {
  const on = (form.sections[section.key] || []).length > 0
  form.sections = {
    ...form.sections,
    [section.key]: on ? [] : section.fields.map((field) => field.key),
  }
}

function applyPreset() {
  const type = (options.value.analysis_types || []).find((item) => item.key === form.analysis_type)
  if (type?.instruction && !form.instruction.trim()) {
    form.instruction = type.instruction
  }
}

function payloadSections() {
  const sections = {}
  Object.entries(form.sections).forEach(([key, fields]) => {
    if (fields.length) sections[key] = fields
  })
  return sections
}

async function startRun() {
  error.value = ''
  submitting.value = true
  try {
    const { data } = await api.post('/admin/ai-intelligence/runs', {
      stage_id: form.stage_id ? Number(form.stage_id) : null,
      branch_key: form.branch_key,
      date_from: form.date_from,
      date_to: form.date_to,
      analysis_type: form.analysis_type,
      instruction: form.instruction,
      sections: payloadSections(),
    })
    current.value = data.data
    classification.value = ''
    page.value = 1
    await loadRuns()
    watchRun()
  } catch (exception) {
    error.value = exception?.response?.data?.message || 'The analysis could not be started.'
  } finally {
    submitting.value = false
  }
}

async function openRun(id, nextPage = 1) {
  page.value = nextPage
  const { data } = await api.get(`/admin/ai-intelligence/runs/${id}`, {
    params: { classification: classification.value || undefined, page: page.value },
  })
  current.value = data.data
  watchRun()
}

function watchRun() {
  stopPoll()
  if (!current.value || !['queued', 'running'].includes(current.value.status)) return
  pollTimer = window.setInterval(() => openRun(current.value.id, page.value), 2500)
}

function stopPoll() {
  if (pollTimer) window.clearInterval(pollTimer)
  pollTimer = null
}

function setFilter(value) {
  classification.value = value
  if (current.value) openRun(current.value.id, 1)
}

function setPage(value) {
  if (current.value) openRun(current.value.id, value)
}

async function cancelRun() {
  if (!current.value) return
  await api.post(`/admin/ai-intelligence/runs/${current.value.id}/cancel`)
  await openRun(current.value.id, page.value)
}

async function retryRun() {
  if (!current.value) return
  await api.post(`/admin/ai-intelligence/runs/${current.value.id}/retry`)
  await openRun(current.value.id, page.value)
}

async function exportRun() {
  if (!current.value) return
  const response = await api.get(`/admin/ai-intelligence/runs/${current.value.id}/export`, {
    params: { classification: classification.value || undefined },
    responseType: 'blob',
  })
  const url = URL.createObjectURL(response.data)
  const link = document.createElement('a')
  link.href = url
  link.download = `ai-intelligence-${current.value.id}.csv`
  link.click()
  URL.revokeObjectURL(url)
}

function branchLabel(key) {
  return (options.value.branches || []).find((branch) => branch.key === key)?.label || key
}
</script>

<style scoped>
.ai-page { display: flex; flex-direction: column; gap: 16px; padding-bottom: 32px; font-size: 13px; line-height: 1.4; }
.ai-head { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
.ai-head .ai-title { margin: 0; font-size: 16px !important; font-weight: 700; line-height: 1.2; color: var(--color-primary, #0b0736); }
.ai-head p, .ai-progress-copy, .ai-instruction-preview { margin: 4px 0 0; color: var(--neutral-600, #667085); font-size: 12px; }
.ai-model { font-size: 12px; border-radius: 999px; padding: 4px 8px; background: rgba(var(--color-primary-rgb, 11, 7, 54), 0.08); }
.ai-card {
  background: var(--base, #fff);
  border: 1px solid rgba(var(--color-primary-rgb, 11, 7, 54), 0.12);
  border-radius: 16px;
  padding: 16px;
}
.ai-banner { border-radius: 12px; padding: 12px 14px; background: #fff8eb; color: #8a5a00; }
.ai-banner--err { background: #fdecec; color: #b3261e; }
.ai-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.ai-span-2 { grid-column: span 2; }
.ai-grid label, .ai-instruction { display: flex; flex-direction: column; gap: 6px; font-size: 12px; font-weight: 650; }
.ai-grid select, .ai-grid input, .ai-instruction textarea, .ai-submit, .ai-text, .ai-section__title, .ai-history {
  font-size: 13px;
  line-height: 1.3;
}
.ai-grid select, .ai-grid input, .ai-instruction textarea {
  border: 1px solid rgba(var(--color-primary-rgb, 11, 7, 54), 0.16);
  border-radius: 10px;
  padding: 8px 10px;
  font-weight: 450;
  background: transparent;
  color: inherit;
}
.ai-sections { border: 0; margin: 16px 0; padding: 0; display: grid; gap: 12px; }
.ai-sections legend { font-size: 13px; font-weight: 700; margin-bottom: 8px; line-height: 1.3; }
.ai-section { display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; }
.ai-section__title {
  border: 0;
  background: rgba(var(--color-primary-rgb, 11, 7, 54), 0.08);
  color: var(--color-primary, #0b0736);
  border-radius: 999px;
  padding: 4px 10px;
  font-weight: 700;
  cursor: pointer;
}
.ai-check { display: inline-flex; gap: 6px; align-items: center; font-size: 12px; font-weight: 500; }
.ai-actions { display: flex; gap: 12px; align-items: center; }
.ai-submit, .ai-text { border: 0; cursor: pointer; }
.ai-submit {
  background: var(--color-primary, #0b0736);
  color: #fff;
  border-radius: 999px;
  padding: 10px 16px;
}
.ai-submit:disabled { opacity: 0.6; }
.ai-text { background: transparent; color: var(--color-primary, #0b0736); }
.ai-progress-head, .ai-history { display: flex; justify-content: space-between; gap: 8px; }
.ai-bar { height: 8px; border-radius: 999px; background: rgba(var(--color-primary-rgb, 11, 7, 54), 0.08); overflow: hidden; margin-top: 8px; }
.ai-bar span { display: block; height: 100%; background: var(--color-primary, #0b0736); }
.ai-history {
  width: 100%;
  margin-top: 8px;
  border: 1px solid rgba(var(--color-primary-rgb, 11, 7, 54), 0.12);
  background: transparent;
  border-radius: 10px;
  padding: 8px 10px;
  cursor: pointer;
  text-align: left;
}
.ai-history.is-on { border-color: var(--color-primary, #0b0736); }
.ai-card__title { margin: 0 0 8px; font-size: 14px; font-weight: 700; line-height: 1.3; color: var(--color-primary, #0b0736); }
@media (max-width: 900px) {
  .ai-grid, .ai-span-2 { grid-template-columns: 1fr 1fr; }
  .ai-span-2 { grid-column: span 2; }
}
@media (max-width: 640px) {
  .ai-grid, .ai-span-2 { grid-template-columns: 1fr; }
  .ai-span-2 { grid-column: auto; }
  .ai-head { flex-direction: column; }
}
</style>

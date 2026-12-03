<template>
  <Teleport to="body">
    <div v-if="open" class="op-overlay" @keydown.esc.prevent="closePulse">
      <div
        class="op-sheet"
        role="dialog"
        aria-modal="true"
        aria-labelledby="owner-pulse-title"
      >
        <header class="op-head">
          <div>
            <h2 id="owner-pulse-title" class="op-title">
              <span class="op-title__mark" aria-hidden="true">
                <iconify-icon icon="lucide:activity" />
              </span>
              <span>Activity Update</span>
            </h2>
            <p class="op-period">
              {{ briefing?.period_label || 'Since your last briefing' }}
              <span v-if="updatedLabel"> · Updated {{ updatedLabel }}</span>
            </p>
          </div>
          <button type="button" class="op-close" aria-label="Close" :disabled="closing" @click="closePulse">
            <iconify-icon icon="lucide:x" />
          </button>
        </header>

        <div class="op-tabs" role="tablist" aria-label="Activity stages">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            role="tab"
            class="op-tab"
            :class="{ 'is-active': filter === tab.key }"
            :aria-selected="filter === tab.key"
            @click="selectTab(tab.key)"
          >
            <span>{{ tab.label }}</span>
            <strong>{{ tab.count }}</strong>
          </button>
        </div>

        <div v-if="filter" class="op-all">
          <button type="button" @click="filter = ''">All activity</button>
        </div>

        <div ref="scroller" class="op-body">
          <p v-if="error" class="op-state">
            {{ error }}
            <button v-if="!briefing" type="button" class="op-retry" @click="reloadBriefing">Retry</button>
          </p>
          <p v-if="loading && !briefing" class="op-state">Loading activity…</p>
          <p v-else-if="briefing && !visibleSections.length" class="op-state">
            {{ filter ? 'No activity in this stage.' : 'Nothing new since your last briefing.' }}
          </p>

          <section v-for="section in visibleSections" :key="section.key" class="op-section">
            <header class="op-section__head">
              <h3>{{ section.label }}</h3>
              <span>{{ section.count }}</span>
            </header>
            <OwnerPulseCard
              v-for="item in section.items"
              :key="item.id"
              :item="item"
              :expanded="expanded[section.key] === item.id"
              :detail="details[item.lead_id]"
              :detail-loading="detailLoading === item.lead_id"
              :detail-error="detailErrors[item.lead_id] || ''"
              :comments-loading="commentLoading === item.lead_id"
              @toggle="toggle(section.key, item)"
              @retry="loadDetail(item.lead_id, true)"
              @open-lead="openLead(item)"
              @more-comments="loadComments(item.lead_id)"
            />
            <button v-if="section.has_more" type="button" class="op-more" @click="more(section)">
              Show more
            </button>
          </section>

          <p v-if="newerCount > 0" class="op-newer">
            {{ newerCount }} newer {{ newerCount === 1 ? 'update is' : 'updates are' }} waiting for the next briefing.
          </p>
        </div>

        <footer class="op-foot">
          <button type="button" class="op-done" :disabled="closing" @click="closePulse">
            {{ closing ? 'Saving…' : 'Close' }}
          </button>
        </footer>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import OwnerPulseCard from './OwnerPulseCard.vue'
import api from '@/plugins/axios'
import { openLeadView } from '@/composables/useLeadViewModal.js'
import { closePulse, loadMore, reloadBriefing, useOwnerPulse } from '@/composables/useOwnerPulse.js'

const { open, loading, closing, error, briefing, pendingCount } = useOwnerPulse()
const filter = ref('')
const expanded = reactive({ new: null, contacted: null, qualified: null, converted: null })
const details = reactive({})
const detailErrors = reactive({})
const detailLoading = ref(0)
const commentLoading = ref(0)
const scroller = ref(null)

const tabs = computed(() => {
  const counts = briefing.value?.counts || {}
  return [
    { key: 'new', label: 'New Lead', count: counts.new || 0 },
    { key: 'contacted', label: 'Contacted', count: counts.contacted || 0 },
    { key: 'qualified', label: 'Qualified', count: counts.qualified || 0 },
    { key: 'converted', label: 'Converted', count: counts.converted || 0 },
  ]
})

const visibleSections = computed(() => {
  const sections = briefing.value?.sections || []
  if (!filter.value) return sections
  return sections.filter((section) => section.key === filter.value)
})

const shownCount = computed(() =>
  (briefing.value?.sections || []).reduce((sum, section) => sum + (section.count || 0), 0)
)

const newerCount = computed(() => Math.max(0, pendingCount.value - shownCount.value))

const updatedLabel = computed(() => {
  const raw = briefing.value?.snapshot_at
  if (!raw) return ''
  const date = new Date(raw)
  if (Number.isNaN(date.getTime())) return ''
  return date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })
})

watch(open, (isOpen) => {
  document.documentElement.classList.toggle('owner-pulse-open', isOpen)
  if (!isOpen) {
    filter.value = ''
  }
})

function selectTab(key) {
  filter.value = filter.value === key ? '' : key
  if (scroller.value) scroller.value.scrollTop = 0
}

async function toggle(sectionKey, item) {
  if (expanded[sectionKey] === item.id) {
    expanded[sectionKey] = null
    return
  }
  expanded[sectionKey] = item.id
  if (!details[item.lead_id]) await loadDetail(item.lead_id)
}

async function loadDetail(leadId, force = false) {
  if (!force && details[leadId]) return
  detailLoading.value = leadId
  detailErrors[leadId] = ''
  try {
    const { data } = await api.get(`/owner-pulse/leads/${leadId}`)
    details[leadId] = data?.data || null
  } catch (err) {
    detailErrors[leadId] = err?.response?.data?.message || 'Could not load this lead.'
  } finally {
    detailLoading.value = 0
  }
}

async function loadComments(leadId) {
  const detail = details[leadId]
  const last = detail?.comments?.[detail.comments.length - 1]
  if (!last) return
  commentLoading.value = leadId
  try {
    const { data } = await api.get(`/owner-pulse/leads/${leadId}/comments`, {
      params: { before_id: last.id },
    })
    const page = data?.data || {}
    const seen = new Set(detail.comments.map((comment) => comment.id))
    for (const comment of page.items || []) {
      if (!seen.has(comment.id)) detail.comments.push(comment)
    }
    detail.comments_has_more = !!page.has_more
  } finally {
    commentLoading.value = 0
  }
}

async function more(section) {
  try {
    await loadMore(section)
  } catch {
    error.value = 'Could not load more activity.'
  }
}

function openLead(item) {
  openLeadView(item.lead_id, { id: item.lead_id, lead_name: item.client_name })
}
</script>

<style scoped>
.op-overlay {
  position: fixed;
  inset: 0;
  z-index: 12100;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: rgba(23, 23, 23, 0.32);
}

.op-sheet {
  display: flex;
  flex-direction: column;
  width: min(560px, 100%);
  max-height: min(720px, 86vh);
  overflow: hidden;
  border: 1px solid var(--color-border, #e8e6ee);
  border-radius: 16px;
  background: var(--color-surface, #fff);
  color: var(--color-text, #171717);
  box-shadow: 0 18px 48px rgba(23, 23, 23, 0.16);
  animation: op-in 180ms ease;
}

@keyframes op-in {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: none; }
}

.op-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 14px 8px;
}

.op-title {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin: 0;
  height: 16px;
  padding: 0 6px 0 2px;
  border: 1px solid color-mix(in srgb, var(--color-primary, #733e87) 16%, #fff);
  border-radius: 999px;
  background: var(--color-primary-soft, #f7f2f8);
  color: var(--color-primary, #733e87);
  font-size: 11px !important;
  font-weight: 600;
  letter-spacing: 0;
  line-height: 1;
}

.op-title__mark {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 12px;
  height: 12px;
  border-radius: 999px;
  background: var(--color-primary, #733e87);
  color: var(--color-on-primary, #fff);
  font-size: 8px;
}

.op-period {
  margin: 2px 0 0;
  font-size: 11px;
  color: var(--color-text-muted, #6b6775);
}

.op-close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: 1px solid var(--color-border, #e8e6ee);
  border-radius: 999px;
  background: var(--color-surface, #fff);
  color: var(--color-text, #171717);
  flex: none;
}

.op-tabs {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 6px;
  padding: 4px 14px 8px;
}

.op-tab {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 1px;
  min-width: 0;
  padding: 7px 8px;
  border: 1px solid var(--color-border, #e8e6ee);
  border-radius: 10px;
  background: var(--color-surface, #fff);
  color: var(--color-text-muted, #6b6775);
}

.op-tab span {
  max-width: 100%;
  overflow: hidden;
  font-size: 10px;
  font-weight: 650;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.op-tab strong {
  font-size: 13px;
  font-weight: 700;
  color: var(--color-text, #171717);
}

.op-tab.is-active {
  border-color: var(--color-primary, #733e87);
  background: var(--color-primary-soft, #f7f2f8);
  color: var(--color-primary, #733e87);
}

.op-tab.is-active strong {
  color: var(--color-primary, #733e87);
}

.op-all {
  padding: 0 14px 6px;
}

.op-all button,
.op-more,
.op-retry {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--color-primary, #733e87);
  font-size: 12px;
  font-weight: 650;
}

.op-body {
  flex: 1;
  overflow: auto;
  padding: 4px 14px 12px;
  -webkit-overflow-scrolling: touch;
}

.op-section + .op-section {
  margin-top: 12px;
}

.op-section__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  margin-bottom: 6px;
}

.op-section__head h3 {
  margin: 0;
  font-size: 11px !important;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--color-text-muted, #6b6775);
}

.op-section__head span {
  font-size: 11px;
  font-weight: 700;
  color: var(--color-text, #171717);
}

.op-section :deep(.op-card) + :deep(.op-card),
.op-section .op-card + .op-card {
  margin-top: 6px;
}

.op-more {
  margin-top: 8px;
}

.op-state,
.op-newer {
  margin: 8px 0;
  font-size: 12px;
  line-height: 1.4;
  color: var(--color-text-muted, #6b6775);
}

.op-foot {
  padding: 8px 14px calc(10px + env(safe-area-inset-bottom));
  border-top: 1px solid var(--color-border, #e8e6ee);
}

.op-done {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 40px;
  border: 0;
  border-radius: 10px;
  background: var(--color-primary, #733e87);
  color: var(--color-on-primary, #fff);
  font-size: 13px;
  font-weight: 650;
  line-height: 1;
  text-align: center;
}

.op-done:disabled,
.op-close:disabled {
  opacity: 0.6;
}

@media (max-width: 1024px) {
  .op-overlay {
    align-items: flex-end;
    bottom: calc(74px + env(safe-area-inset-bottom, 0px));
    padding: 0;
  }

  .op-sheet {
    width: 100%;
    max-height: 100%;
    border-radius: 18px 18px 0 0;
    animation-name: op-up;
  }

  .op-foot {
    padding-bottom: 10px;
  }

  @keyframes op-up {
    from { transform: translateY(16px); }
    to { transform: none; }
  }
}
</style>

<style>
html.owner-pulse-open,
html.owner-pulse-open body {
  overflow: hidden;
}
</style>

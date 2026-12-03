<template>
  <article class="op-card" :class="{ 'is-open': expanded, 'is-converted': item.category === 'converted' }">
    <button type="button" class="op-card__main" @click="$emit('toggle')">
      <span class="op-card__id">#{{ item.lead_id }}</span>
      <span class="op-card__body">
        <span class="op-card__name">{{ item.client_name }}</span>
        <span class="op-card__meta">
          <span v-if="item.stage" class="op-pill">{{ item.stage }}</span>
          <span v-if="item.contact_outcome" class="op-pill op-pill--outcome">{{ item.contact_outcome }}</span>
          <span v-if="item.agent">{{ item.agent }}</span>
          <span v-if="item.branch">{{ item.branch }}</span>
          <span v-if="showBudget && item.budget">{{ item.budget }}</span>
          <span v-if="item.deal_number">{{ item.deal_number }}</span>
          <span v-if="item.deal_value">{{ item.deal_value }}</span>
          <span v-if="item.occurred_at">{{ when }}</span>
        </span>
        <span v-if="item.category === 'qualified' && item.requirement_summary" class="op-card__summary">
          {{ item.requirement_summary }}
        </span>
      </span>
      <iconify-icon :icon="expanded ? 'lucide:chevron-up' : 'lucide:chevron-down'" class="op-card__chevron" />
    </button>

    <div v-if="expanded" class="op-detail">
      <p v-if="detailLoading" class="op-note">Loading lead…</p>
      <p v-else-if="detailError" class="op-note">
        {{ detailError }}
        <button type="button" class="op-link" @click="$emit('retry')">Retry</button>
      </p>
      <template v-else-if="detail">
        <dl class="op-facts">
          <template v-for="fact in facts" :key="fact.label">
            <div>
              <dt>{{ fact.label }}</dt>
              <dd>{{ fact.value }}</dd>
            </div>
          </template>
        </dl>

        <section v-if="detail.requirement_text" class="op-sub">
          <button type="button" class="op-sub__toggle" @click="reqOpen = !reqOpen">
            <span>Client requirement</span>
            <iconify-icon :icon="reqOpen ? 'lucide:minus' : 'lucide:plus'" />
          </button>
          <div v-if="reqOpen" class="op-sub__body">
            <p class="op-copy">{{ requirementShown }}</p>
            <button v-if="requirementLong" type="button" class="op-link" @click="reqMore = !reqMore">
              {{ reqMore ? 'View less' : 'View more' }}
            </button>
          </div>
        </section>

        <section class="op-sub">
          <button type="button" class="op-sub__toggle" @click="commentsOpen = !commentsOpen">
            <span>Comments</span>
            <iconify-icon :icon="commentsOpen ? 'lucide:minus' : 'lucide:plus'" />
          </button>
          <div v-if="commentsOpen" class="op-sub__body">
            <p v-if="!detail.comments?.length" class="op-note">No comments yet.</p>
            <article v-for="comment in detail.comments" :key="comment.id" class="op-comment">
              <header>
                <strong>{{ comment.author || 'Team' }}</strong>
                <time v-if="comment.at">{{ formatWhen(comment.at) }}</time>
              </header>
              <p class="op-copy">{{ commentShown(comment) }}</p>
              <button
                v-if="(comment.body || '').length > previewLimit"
                type="button"
                class="op-link"
                @click="toggleComment(comment.id)"
              >
                {{ openComments[comment.id] ? 'View less' : 'View more' }}
              </button>
            </article>
            <button
              v-if="detail.comments_has_more"
              type="button"
              class="op-link"
              :disabled="commentsLoading"
              @click="$emit('more-comments')"
            >
              {{ commentsLoading ? 'Loading…' : 'View more' }}
            </button>
          </div>
        </section>

        <button type="button" class="op-open" @click="$emit('open-lead')">Open lead</button>
      </template>
    </div>
  </article>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'

const props = defineProps({
  item: { type: Object, required: true },
  expanded: { type: Boolean, default: false },
  detail: { type: Object, default: null },
  detailLoading: { type: Boolean, default: false },
  detailError: { type: String, default: '' },
  commentsLoading: { type: Boolean, default: false },
})

defineEmits(['toggle', 'retry', 'open-lead', 'more-comments'])

const previewLimit = 140
const reqOpen = ref(false)
const reqMore = ref(false)
const commentsOpen = ref(false)
const openComments = reactive({})

const showBudget = computed(() => props.item.category === 'qualified' || props.item.category === 'converted')

const facts = computed(() => {
  const detail = props.detail
  if (!detail) return []
  return [
    ['Client', detail.client_name],
    ['Phone', detail.phone],
    ['Lead', detail.lead_id ? `#${detail.lead_id}` : null],
    ['Stage', detail.stage],
    ['Agent', detail.agent],
    ['Branch', detail.branch],
    ['Source', detail.source],
    ['Budget', detail.budget],
    ['Latest activity', detail.latest_activity?.title],
    ['Activity time', detail.latest_activity?.at ? formatWhen(detail.latest_activity.at) : null],
  ]
    .filter(([, value]) => value)
    .map(([label, value]) => ({ label, value }))
})

const requirementLong = computed(() => (props.detail?.requirement_text || '').length > previewLimit)
const requirementShown = computed(() => {
  const text = props.detail?.requirement_text || ''
  if (reqMore.value || text.length <= previewLimit) return text
  return `${text.slice(0, previewLimit).trim()}…`
})

const when = computed(() => formatWhen(props.item.occurred_at))

function commentShown(comment) {
  const text = comment.body || ''
  if (openComments[comment.id] || text.length <= previewLimit) return text
  return `${text.slice(0, previewLimit).trim()}…`
}

function toggleComment(id) {
  openComments[id] = !openComments[id]
}

function formatWhen(value) {
  if (!value) return ''
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return ''
  return date.toLocaleString(undefined, {
    day: 'numeric',
    month: 'short',
    hour: 'numeric',
    minute: '2-digit',
  })
}
</script>

<style scoped>
.op-card {
  border: 1px solid var(--color-border, #e8e6ee);
  border-radius: 12px;
  background: var(--color-surface, #fff);
}

.op-card.is-converted {
  border-color: color-mix(in srgb, var(--color-primary-glow, #d4af37) 55%, var(--color-border, #e8e6ee));
  box-shadow: inset 2px 0 0 var(--color-primary-glow, #d4af37);
}

.op-card__main {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  width: 100%;
  padding: 10px 12px;
  border: 0;
  background: transparent;
  text-align: left;
  color: inherit;
}

.op-card__id {
  flex: none;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.01em;
  color: var(--color-primary, #733e87);
}

.op-card__body {
  min-width: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.op-card__name {
  font-size: 13px;
  font-weight: 600;
  line-height: 1.3;
  color: var(--color-text, #171717);
}

.op-card__meta,
.op-card__summary {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 8px;
  font-size: 11px;
  line-height: 1.35;
  color: var(--color-text-muted, #6b6775);
}

.op-pill {
  display: inline-flex;
  align-items: center;
  height: 18px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--color-primary-soft, #f7f2f8);
  color: var(--color-primary, #733e87);
  font-size: 10px;
  font-weight: 650;
}

.op-pill--outcome {
  background: color-mix(in srgb, var(--color-primary-glow, #d4af37) 22%, white);
  color: var(--color-primary-ink, #3f2148);
}

.op-card__chevron {
  flex: none;
  margin-top: 2px;
  font-size: 14px;
  color: var(--color-text-muted, #6b6775);
}

.op-detail {
  padding: 0 12px 12px;
  border-top: 1px solid var(--color-border, #e8e6ee);
}

.op-facts {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px 12px;
  margin: 10px 0;
}

.op-facts dt {
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--color-text-muted, #6b6775);
}

.op-facts dd {
  margin: 1px 0 0;
  font-size: 12px;
  line-height: 1.35;
  color: var(--color-text, #171717);
}

.op-sub {
  border-top: 1px solid var(--color-border, #e8e6ee);
}

.op-sub__toggle {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  padding: 8px 0;
  border: 0;
  background: transparent;
  color: var(--color-text, #171717);
  font-size: 12px;
  font-weight: 650;
}

.op-sub__body {
  padding-bottom: 8px;
}

.op-copy,
.op-note {
  margin: 0;
  font-size: 12px;
  line-height: 1.45;
  color: var(--color-text, #171717);
  white-space: pre-wrap;
}

.op-note {
  color: var(--color-text-muted, #6b6775);
}

.op-comment {
  padding: 6px 0;
}

.op-comment header {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 2px;
  font-size: 11px;
}

.op-comment time {
  color: var(--color-text-muted, #6b6775);
  font-weight: 500;
}

.op-link,
.op-open {
  margin-top: 4px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--color-primary, #733e87);
  font-size: 12px;
  font-weight: 650;
}

.op-open {
  display: inline-flex;
  margin-top: 8px;
}

@media (max-width: 420px) {
  .op-facts {
    grid-template-columns: 1fr;
  }
}
</style>

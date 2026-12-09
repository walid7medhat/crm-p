<template>
  <div class="dashboard-main-body osint-page">
    <div class="osint-shell">
      <div class="osint-top">
        <div>
          <div class="osint-title">OSINT Search</div>
          <p class="osint-hint">
            Public check by username or email.
            Results are potential matches, not verified identities.
          </p>
        </div>
      </div>

      <div v-if="toolMissing" class="osint-banner osint-banner--warn">
        {{ toolMissing }}
      </div>

      <div class="osint-filters" role="tablist" aria-label="Search type">
        <button
          type="button"
          class="osint-filter"
          :class="{ 'is-active': mode === 'username' }"
          :disabled="searching"
          @click="mode = 'username'"
        >
          Username
        </button>
        <button
          type="button"
          class="osint-filter"
          :class="{ 'is-active': mode === 'email' }"
          :disabled="searching"
          @click="mode = 'email'"
        >
          Email
        </button>
      </div>

      <form class="osint-search" @submit.prevent="startSearch">
        <label class="osint-field">
          <span>{{ mode === 'email' ? 'Email' : 'Username' }}</span>
          <input
            v-model="username"
            class="osint-input"
            type="text"
            :name="mode"
            autocomplete="off"
            :maxlength="mode === 'email' ? 254 : 32"
            :placeholder="mode === 'email' ? 'name@example.com' : 'walidmedhat'"
            :disabled="searching"
          />
        </label>
        <button type="submit" class="osint-btn osint-btn--primary" :disabled="searching || !username.trim()">
          <iconify-icon v-if="searching" icon="lucide:loader-2" class="osint-spin" width="14" height="14" />
          <iconify-icon v-else icon="lucide:search" width="14" height="14" />
          Search
        </button>
      </form>

      <p class="osint-note">{{ current?.disclaimer || disclaimer }}</p>

      <div v-if="error" class="osint-banner osint-banner--err">{{ error }}</div>

      <div v-if="searching" class="osint-loading" role="status">
        <span class="osint-spinner" aria-hidden="true" />
        <span>{{ statusLabel }}</span>
      </div>

      <template v-if="current && current.status === 'completed'">
        <div class="osint-metrics">
          <div class="osint-metric">
            <span class="osint-metric__n">{{ current.summary.platforms_checked }}</span>
            <span class="osint-metric__l">Platforms checked</span>
          </div>
          <div class="osint-metric osint-metric--match">
            <span class="osint-metric__n">{{ current.summary.matches_found }}</span>
            <span class="osint-metric__l">Potential matches</span>
          </div>
          <div class="osint-metric">
            <span class="osint-metric__n">{{ current.summary.not_found }}</span>
            <span class="osint-metric__l">Not found</span>
          </div>
        </div>

        <div class="osint-filters" role="tablist" aria-label="Result filter">
          <button
            v-for="tab in filters"
            :key="tab.id"
            type="button"
            class="osint-filter"
            :class="{ 'is-active': filter === tab.id }"
            @click="filter = tab.id"
          >
            {{ tab.label }}
          </button>
        </div>

        <p v-if="!visibleResults.length" class="osint-empty">No rows for this filter.</p>

        <ul v-else class="osint-list">
          <li v-for="row in visibleResults" :key="`${row.platform}-${row.status}`" class="osint-row">
            <span class="osint-mark" aria-hidden="true">
              <img
                v-if="row.url && !row.iconFailed"
                :src="favicon(row.url)"
                alt=""
                width="16"
                height="16"
                referrerpolicy="no-referrer"
                @error="row.iconFailed = true"
              />
              <iconify-icon v-else icon="lucide:globe" width="14" height="14" />
            </span>
            <span class="osint-row__name">{{ row.platform }}</span>
            <span class="osint-status" :class="row.status === 'found' ? 'is-found' : 'is-missing'">
              {{ statusText(row.status) }}
            </span>
            <a
              v-if="safeUrl(row.url)"
              class="osint-url"
              :href="safeUrl(row.url)"
              target="_blank"
              rel="noopener noreferrer"
            >{{ safeUrl(row.url) }}</a>
            <span v-else class="osint-url osint-url--empty">No public URL</span>
            <a
              v-if="safeUrl(row.url)"
              class="osint-open"
              :href="safeUrl(row.url)"
              target="_blank"
              rel="noopener noreferrer"
            >{{ current.query_type === 'email' ? 'Open site' : 'Open profile' }}</a>
          </li>
        </ul>
      </template>

      <div v-else-if="current && current.status === 'failed'" class="osint-banner osint-banner--err">
        {{ current.error_message || 'The search could not be completed.' }}
      </div>

      <section v-if="history.length" class="osint-history">
        <div class="osint-history__title">Recent searches</div>
        <button
          v-for="item in history"
          :key="item.id"
          type="button"
          class="osint-history__item"
          :class="{ 'is-active': current && current.id === item.id }"
          @click="openHistory(item)"
        >
          <span>{{ item.username }}</span>
          <span class="osint-history__meta">{{ historyMeta(item) }}</span>
        </button>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import api from '@/plugins/axios'

const disclaimer = 'These are potential matches on public websites, not verified identities.'

const mode = ref('username')
const username = ref('')
const searching = ref(false)
const error = ref('')
const current = ref(null)
const history = ref([])
const availability = ref(null)
const filter = ref('found')

const filters = [
  { id: 'found', label: 'Potential matches' },
  { id: 'not_found', label: 'Not found' },
  { id: 'all', label: 'All reported' },
]

let pollTimer = null

const statusLabel = computed(() => {
  if (current.value?.status === 'running') {
    return current.value?.query_type === 'email' ? 'Checking public sites for this email…' : 'Searching public profiles…'
  }
  return 'Waiting for the queue…'
})

const toolMissing = computed(() => {
  if (!availability.value) return ''
  if (mode.value === 'email') return availability.value.holehe ? '' : (availability.value.email_message || 'Holehe is not installed on this server.')
  return availability.value.sherlock === false || availability.value.installed === false
    ? (availability.value.message || 'Sherlock is not installed on this server.')
    : ''
})

function statusText(status) {
  const email = (current.value?.query_type || mode.value) === 'email'
  if (status === 'found') return email ? 'Registered' : 'Found'
  return email ? 'Not registered' : 'Not found'
}

const visibleResults = computed(() => {
  const rows = current.value?.results || []
  if (filter.value === 'all') return rows
  return rows.filter((row) => row.status === filter.value)
})

function safeUrl(url) {
  try {
    const parsed = new URL(url)
    if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') return ''
    if (parsed.username || parsed.password) return ''
    return url
  } catch {
    return ''
  }
}

function favicon(url) {
  const safe = safeUrl(url)
  if (!safe) return ''
  try {
    const host = new URL(safe).hostname
    return `https://www.google.com/s2/favicons?domain=${encodeURIComponent(host)}&sz=32`
  } catch {
    return ''
  }
}

function historyMeta(item) {
  if (item.status === 'completed') {
    return `${item.summary?.matches_found ?? 0} potential`
  }
  if (item.status === 'failed') return 'Failed'
  if (item.status === 'running') return 'Running'
  return 'Queued'
}

function stopPoll() {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

function startPoll(id) {
  stopPoll()
  pollTimer = setInterval(() => refresh(id), 2500)
}

async function loadAvailability() {
  try {
    const { data } = await api.get('/admin/osint-searches/availability')
    availability.value = data?.data || null
  } catch {
    availability.value = null
  }
}

async function loadHistory() {
  try {
    const { data } = await api.get('/admin/osint-searches')
    history.value = data?.data?.searches || []
  } catch {
    history.value = []
  }
}

async function refresh(id) {
  try {
    const { data } = await api.get(`/admin/osint-searches/${id}`)
    current.value = data?.data || null
    if (current.value && (current.value.status === 'completed' || current.value.status === 'failed')) {
      searching.value = false
      stopPoll()
      await loadHistory()
    }
  } catch (err) {
    searching.value = false
    stopPoll()
    error.value = err?.response?.data?.message || 'Could not load this search.'
  }
}

async function startSearch() {
  error.value = ''
  const name = username.value.trim()
  if (!name) return

  searching.value = true
  current.value = null
  filter.value = 'found'

  try {
    const { data } = await api.post('/admin/osint-searches', { username: name, query_type: mode.value })
    current.value = data?.data || null
    if (current.value?.id) startPoll(current.value.id)
    else searching.value = false
  } catch (err) {
    searching.value = false
    error.value = err?.response?.status === 403
      ? 'Forbidden — Super Admin only'
      : (err?.response?.data?.message || 'The search could not be started.')
  }
}

async function openHistory(item) {
  error.value = ''
  username.value = item.username
  mode.value = item.query_type === 'email' ? 'email' : 'username'
  filter.value = 'found'
  searching.value = item.status === 'queued' || item.status === 'running'
  await refresh(item.id)
  if (searching.value && current.value?.id) startPoll(current.value.id)
}

onMounted(() => {
  loadAvailability()
  loadHistory()
})

onBeforeUnmount(stopPoll)
</script>

<style scoped>
.osint-page {
  background: #fff !important;
  min-height: 100vh;
  padding: 10px 12px;
  font-size: 12px;
  color: #2a3142;
}
.osint-shell {
  border: 1px solid #e3e7ef;
  border-radius: 10px;
  padding: 12px;
  background: #fff;
  max-width: 920px;
}
.osint-top { margin-bottom: 10px; }
.osint-title {
  font-size: 13px;
  font-weight: 650;
  color: #151a2b;
  margin-bottom: 2px;
}
.osint-hint, .osint-note {
  margin: 0;
  font-size: 11px;
  color: #8b93a7;
  line-height: 1.35;
}
.osint-note { margin: 6px 0 10px; }
.osint-search {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  max-width: 460px;
}
.osint-field {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 11px;
  color: #5c6578;
}
.osint-input {
  height: 32px;
  border: 1px solid #e3e7ef;
  border-radius: 6px;
  padding: 0 10px;
  font-size: 12px;
  color: #151a2b;
  background: #fff;
}
.osint-input:focus {
  outline: none;
  border-color: #b7c0d4;
}
.osint-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 32px;
  padding: 0 12px;
  border-radius: 6px;
  border: 1px solid #e3e7ef;
  background: #fff;
  color: #2a3142;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
}
.osint-btn--primary {
  background: #151a2b;
  border-color: #151a2b;
  color: #fff;
}
.osint-btn:disabled { opacity: 0.55; cursor: not-allowed; }
.osint-banner {
  border-radius: 8px;
  padding: 8px 10px;
  margin-bottom: 10px;
  font-size: 11px;
}
.osint-banner--err {
  background: #fdecec;
  color: #b3261e;
  border: 1px solid #f5c2c0;
}
.osint-banner--warn {
  background: #fff8eb;
  color: #8a5a00;
  border: 1px solid #f3e0b5;
}
.osint-loading {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #5c6578;
  margin-bottom: 10px;
}
.osint-spinner {
  width: 14px;
  height: 14px;
  border: 2px solid #e3e7ef;
  border-top-color: #151a2b;
  border-radius: 50%;
  animation: osint-spin 0.7s linear infinite;
}
.osint-spin { animation: osint-spin 0.7s linear infinite; }
@keyframes osint-spin { to { transform: rotate(360deg); } }
.osint-metrics {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 10px;
}
.osint-metric {
  min-width: 120px;
  padding: 8px 10px;
  border: 1px solid #e3e7ef;
  border-radius: 8px;
  background: #fafbfd;
}
.osint-metric__n {
  display: block;
  font-size: 16px;
  font-weight: 650;
  color: #151a2b;
  line-height: 1.1;
}
.osint-metric__l {
  display: block;
  margin-top: 2px;
  font-size: 10px;
  color: #8b93a7;
}
.osint-metric--match { border-color: #d7eadb; background: #f4fbf6; }
.osint-filters { display: flex; gap: 4px; margin-bottom: 8px; }
.osint-filter {
  height: 26px;
  padding: 0 8px;
  border-radius: 6px;
  border: 1px solid #e3e7ef;
  background: #fff;
  color: #5c6578;
  font-size: 11px;
  cursor: pointer;
}
.osint-filter.is-active {
  background: #151a2b;
  border-color: #151a2b;
  color: #fff;
}
.osint-empty { color: #8b93a7; margin: 8px 0; }
.osint-list {
  list-style: none;
  margin: 0;
  padding: 0;
  border: 1px solid #e3e7ef;
  border-radius: 8px;
  overflow: hidden;
}
.osint-row {
  display: grid;
  grid-template-columns: 18px minmax(90px, 160px) 92px minmax(0, 1fr) auto;
  gap: 8px;
  align-items: center;
  padding: 7px 10px;
  border-top: 1px solid #eef1f6;
}
.osint-row:first-child { border-top: 0; }
.osint-mark {
  display: flex;
  align-items: center;
  justify-content: center;
  color: #8b93a7;
}
.osint-mark img { display: block; border-radius: 3px; }
.osint-row__name {
  font-weight: 600;
  color: #151a2b;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.osint-status {
  font-size: 10px;
  font-weight: 650;
  letter-spacing: 0.01em;
}
.osint-status.is-found { color: #1d7a3a; }
.osint-status.is-missing { color: #8b93a7; }
.osint-url {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #3d4d73;
  text-decoration: none;
}
.osint-url:hover { text-decoration: underline; }
.osint-url--empty { color: #b0b6c4; }
.osint-open {
  color: #151a2b;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
}
.osint-open:hover { text-decoration: underline; }
.osint-history { margin-top: 14px; }
.osint-history__title {
  font-size: 11px;
  font-weight: 650;
  color: #151a2b;
  margin-bottom: 4px;
}
.osint-history__item {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  width: 100%;
  padding: 5px 0;
  border: 0;
  border-top: 1px solid #eef1f6;
  background: transparent;
  color: #2a3142;
  font-size: 11px;
  text-align: left;
  cursor: pointer;
}
.osint-history__item.is-active { color: #151a2b; font-weight: 650; }
.osint-history__meta { color: #8b93a7; font-weight: 500; }
@media (max-width: 720px) {
  .osint-search { flex-direction: column; align-items: stretch; max-width: none; }
  .osint-row {
    grid-template-columns: 18px 1fr auto;
    grid-template-areas:
      "mark name status"
      "url url url"
      "open open open";
  }
  .osint-mark { grid-area: mark; }
  .osint-row__name { grid-area: name; }
  .osint-status { grid-area: status; justify-self: end; }
  .osint-url { grid-area: url; }
  .osint-open { grid-area: open; }
}
</style>

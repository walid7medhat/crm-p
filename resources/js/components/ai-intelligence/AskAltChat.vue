<template>
  <!-- On body, so the page wrapper's low layer and the phone tab bar can't cover it. -->
  <Teleport to="body">
  <div v-if="allowed">
    <button
      v-show="!open"
      type="button"
      class="ask-launcher"
      aria-label="Open Ask ALT"
      @click="openAskAlt"
    >
      <span class="ask-orb" aria-hidden="true">
        <span class="ask-orb__pulse" />
        <span class="ask-orb__pulse ask-orb__pulse--late" />
        <span class="ask-orb__spin" />
        <iconify-icon icon="lucide:sparkles" />
      </span>
    </button>

    <div v-if="open" class="ask-shade" @click="closeAskAlt" />
    <section v-if="open" class="ask-panel" role="dialog" aria-label="Ask ALT">
      <svg class="ask-silk" viewBox="0 0 400 800" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
          <linearGradient id="askSilkPink" x1="0" y1="0" x2="0.8" y2="1">
            <stop offset="0" stop-color="#ffd6ea" />
            <stop offset="0.45" stop-color="#f7c4e2" />
            <stop offset="1" stop-color="#f3e4ff" stop-opacity="0.15" />
          </linearGradient>
          <linearGradient id="askSilkBlue" x1="1" y1="0" x2="0.2" y2="1">
            <stop offset="0" stop-color="#d9e9ff" />
            <stop offset="1" stop-color="#f7f5ff" stop-opacity="0" />
          </linearGradient>
          <filter id="askSilkBlur" x="-30%" y="-30%" width="160%" height="160%">
            <feGaussianBlur stdDeviation="22" />
          </filter>
        </defs>
        <rect width="400" height="800" fill="#f6f4ff" />
        <g filter="url(#askSilkBlur)">
          <path fill="url(#askSilkPink)" d="M-80-20C40 30 10 180 90 280c70 90-40 150 20 280 50 110-30 200 10 300H-80V-20z" />
          <path fill="#ffe7f3" d="M-40 60c90-20 70 120 130 210 50 80-20 140 30 250 40 90-10 180 20 280H-40V60z" />
          <path fill="#fff" opacity="0.85" d="M20 140c70-40 80 80 140 150 40 50 10 120 50 200-20 90 10 160 30 250H20V140z" />
          <path fill="url(#askSilkBlue)" d="M200-40c80 90 40 180 120 270 70 80-20 170 40 280 50 90 10 180 40 290h80V-40H200z" />
          <path fill="#e7f0ff" opacity="0.9" d="M250 80c60 70 20 150 90 230 40 50 0 140 40 220 30 70 0 150 20 250h90V80H250z" />
        </g>
      </svg>
      <header class="ask-head">
        <button v-if="view !== 'home'" type="button" class="ask-round" aria-label="Back" @click="leaveView">
          <iconify-icon icon="lucide:chevron-left" />
        </button>
        <span v-else class="ask-avatar" aria-hidden="true">
          <iconify-icon icon="lucide:sparkles" />
        </span>
        <p v-if="view !== 'home'" class="ask-title">{{ view === 'report' ? 'Report' : view === 'voice' ? 'Listening' : 'Ask ALT' }}</p>
        <div class="ask-head__tools">
          <button type="button" class="ask-round" aria-label="New chat" @click="startNew">
            <iconify-icon icon="lucide:square-pen" />
          </button>
          <button type="button" class="ask-round" aria-label="Close" @click="closeAskAlt">
            <iconify-icon icon="lucide:x" />
          </button>
        </div>
      </header>

      <div v-if="view === 'home'" class="ask-home">
        <p class="ask-hello" :dir="ownerWelcome ? 'rtl' : 'ltr'">
          {{ ownerWelcome ? 'أهلاً بالباشا بتاعنا' : 'How can I help you today?' }}
        </p>

        <div class="ask-grid">
          <button type="button" class="ask-tile ask-tile--talk" @click="startTalk">
            <svg class="ask-wave" viewBox="0 0 240 220" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
              <defs>
                <linearGradient id="askAltWave" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#d7f0ff" />
                  <stop offset="0.4" stop-color="#5aa2ff" />
                  <stop offset="1" stop-color="#1a3ec8" />
                </linearGradient>
              </defs>
              <path fill="url(#askAltWave)" d="M-40 78c48-62 92-18 132-42 36-22 62-8 108 18 18 10 28 28 40 46v40c-36 28-78-8-120 6-46 16-78 8-120-16-28-16-48-8-40-52z" />
              <path fill="#9fd4ff" opacity="0.85" d="M-30 118c54-36 96-6 140-24 34-14 70 4 120 22v36c-44 10-78-18-124-4-42 12-84 6-136-18v-12z" />
              <path fill="#eaf6ff" opacity="0.95" d="M-20 154c60-24 100-4 150-16 28-6 58 6 90 16v28H-20v-28z" />
            </svg>
            <span class="ask-tile__icon"><iconify-icon icon="lucide:mic" /></span>
            <span class="ask-tile__label">Talk with ALT</span>
          </button>
          <button type="button" class="ask-tile ask-tile--chat" @click="focusComposer">
            <span class="ask-tile__icon"><iconify-icon icon="lucide:list" /></span>
            <span class="ask-tile__label">Chat with ALT</span>
          </button>
          <button type="button" class="ask-tile ask-tile--find" @click="openReport">
            <span class="ask-tile__icon"><iconify-icon icon="lucide:chart-column" /></span>
            <span class="ask-tile__label">Generate report</span>
          </button>
        </div>

        <p class="ask-kicker">Recent queries</p>
        <div class="ask-recents">
          <button v-for="(text, index) in recents" :key="text" type="button" class="ask-recent" @click="submit(text)">
            <span class="ask-recent__icon" :class="index === 1 ? 'is-blue' : 'is-lilac'">
              <iconify-icon :icon="index === 1 ? 'lucide:mic' : 'lucide:message-circle'" />
            </span>
            <span dir="auto">{{ text }}</span>
          </button>
        </div>
      </div>

      <div v-else-if="view === 'report'" class="ask-report">
        <div class="ask-report__top">
          <p class="ask-hello">Generate a report</p>
          <button type="button" class="ask-download" :disabled="!reportMessage" aria-label="Download report" @click="downloadReport">
            <iconify-icon icon="lucide:download" />
          </button>
        </div>
        <p v-if="!reportMessage && !sending" class="ask-report__hint">Ask about leads, a count, an agent, or attendance. The answer comes back as a table you can download.</p>
        <div class="ask-report__ideas" v-if="!reportMessage && !sending">
          <button v-for="idea in reportIdeas" :key="idea" type="button" @click="submit(idea)">{{ idea }}</button>
        </div>
        <template v-if="reportMessage">
          <p class="ask-report__q" dir="auto">{{ reportQuestion }}</p>
          <p class="ask-report__summary" dir="auto">{{ reportMessage.body }}</p>
          <div v-for="table in reportTables" :key="table.title" class="ask-table-wrap">
            <p class="ask-kicker">{{ table.title }}</p>
            <table>
              <thead>
                <tr><th v-for="col in table.columns" :key="col.key">{{ col.label }}</th></tr>
              </thead>
              <tbody>
                <tr v-for="(row, index) in table.rows" :key="index">
                  <td v-for="col in table.columns" :key="col.key" dir="auto">{{ row[col.key] }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
        <p v-if="sending" class="ask-typing" aria-label="Ask ALT is searching"><span /><span /><span /></p>
        <p v-if="error" class="ask-error">{{ error }}</p>
      </div>

      <div v-else-if="view === 'voice'" class="ask-voice">
        <p class="ask-voice__text" :class="{ 'is-error': voiceError }" dir="auto">{{ voiceError || heard || 'Listening…' }}</p>
        <div v-if="!voiceError" class="ask-bars" aria-hidden="true"><span /><span /><span /><span /><span /></div>
        <div class="ask-voice__bar">
          <button type="button" class="ask-voice__side" aria-label="Type instead" @click="typeInstead">
            <iconify-icon icon="lucide:keyboard" />
          </button>
          <button type="button" class="ask-voice__mic" aria-label="Send what I said" @click="stopTalk(true)">
            <iconify-icon icon="lucide:mic" />
          </button>
          <button type="button" class="ask-voice__side" aria-label="Cancel" @click="stopTalk(false)">
            <iconify-icon icon="lucide:x" />
          </button>
        </div>
      </div>

      <div v-else-if="view === 'chat'" ref="scroller" class="ask-log">
        <p v-if="ownerWelcome" class="ask-welcome-bar" dir="rtl">
          <iconify-icon icon="lucide:crown" aria-hidden="true" />
          أهلاً بالباشا بتاعنا رياض مجدي
        </p>
        <p v-if="!messages.length && !sending" class="ask-prompt" dir="auto">Ask about a lead, an agent, a deal, or attendance.</p>

        <article
          v-for="message in messages"
          :key="message.id"
          class="ask-msg"
          :class="message.role === 'user' ? 'is-user' : 'is-assistant'"
        >
          <p dir="auto">{{ message.body }}</p>
          <div v-if="message.people?.length" class="ask-leads">
            <div v-for="person in message.people" :key="`person-${person.id}`" class="ask-person" :class="{ 'is-owner': person.owner }">
              <span class="ask-lead__name">{{ person.name }}</span>
              <span v-if="person.owner" class="ask-owner">Company owner</span>
              <span class="ask-lead__meta">
                <template v-if="person.role">{{ person.role }}</template>
                <template v-if="person.designation"> · {{ person.designation }}</template>
                <template v-if="person.department"> · {{ person.department }}</template>
              </span>
              <span v-if="person.phone" class="ask-lead__meta">{{ person.phone }}</span>
              <span v-if="person.birthday" class="ask-lead__meta">Birthday {{ person.birthday }}</span>
              <span v-if="person.attendance" class="ask-lead__why">{{ person.attendance }}</span>
            </div>
          </div>
          <div v-if="message.leads?.length" class="ask-leads">
            <button
              v-for="lead in message.leads"
              :key="lead.id"
              type="button"
              class="ask-lead"
              @click="openLeadView(lead.id)"
            >
              <span class="ask-lead__name">{{ lead.name || 'Lead' }}</span>
              <span class="ask-lead__meta">#{{ lead.id }}<template v-if="lead.stage"> · {{ lead.stage }}</template><template v-if="lead.source"> · {{ lead.source }}</template></span>
              <span v-if="lead.reason" class="ask-lead__why">{{ lead.reason }}</span>
            </button>
          </div>
          <div v-if="message.records?.length" class="ask-leads">
            <button
              v-for="record in message.records"
              :key="record.kind + record.id"
              type="button"
              class="ask-record ask-lead"
              @click="openRecord(record)"
            >
              <span class="ask-record__head">
                <span class="ask-record__tag" :class="record.kind === 'deal' ? 'is-deal' : 'is-listing'">{{ record.kind === 'deal' ? 'Deal' : 'Listing' }}</span>
                <span class="ask-lead__name" dir="auto">{{ record.name || (record.kind === 'deal' ? 'Deal' : 'Listing') }}</span>
              </span>
              <span v-if="record.meta" class="ask-lead__meta" dir="auto">{{ record.meta }}</span>
              <span v-if="record.reason" class="ask-lead__why" dir="auto">{{ record.reason }}</span>
            </button>
          </div>
          <div
            v-if="message.id === lastAssistantId && !sending && message.suggestions?.length"
            class="ask-next"
            dir="auto"
          >
            <button v-for="text in message.suggestions" :key="text" type="button" @click="submit(text)">
              <iconify-icon icon="lucide:corner-down-left" />
              <span dir="auto">{{ text }}</span>
            </button>
          </div>
        </article>

        <article v-if="sending" class="ask-msg is-assistant">
          <p class="ask-typing" aria-label="Ask ALT is searching"><span /><span /><span /></p>
        </article>
        <p v-if="error" class="ask-error">{{ error }}</p>
      </div>

      <form v-if="view === 'chat' || view === 'report'" class="ask-dock ask-dock--type" @submit.prevent="submit(draft)">
        <button type="button" class="ask-mic" aria-label="Talk" @click="startTalk">
          <iconify-icon icon="lucide:mic" />
        </button>
        <textarea
          ref="composer"
          v-model="draft"
          rows="1"
          dir="auto"
          :placeholder="view === 'report' ? 'Leads, counts, agents, attendance...' : 'Ask about a lead, area, budget...'"
          :disabled="sending"
          @keydown.enter.exact.prevent="submit(draft)"
        />
        <button type="submit" class="ask-go" :disabled="sending || !draft.trim()" aria-label="Send">
          <iconify-icon icon="lucide:arrow-up" />
        </button>
      </form>
      <div v-else-if="view === 'home'" class="ask-dock">
        <button type="button" class="ask-start" @click="startNew">
          <span>Start new chat</span>
          <span class="ask-go" aria-hidden="true"><iconify-icon icon="lucide:arrow-right" /></span>
        </button>
      </div>
    </section>
  </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { openLeadView } from '@/composables/useLeadViewModal.js'
import { openPropertyDetails } from '@/composables/usePropertyDetailsModal.js'
import { clearAskAlt, closeAskAlt, loadAskAlt, openAskAlt, sendAskAlt, useAskAlt } from '@/composables/useAskAlt.js'

const { open, messages, sending, error, ownerWelcome } = useAskAlt()
const ownerChips = [
  'الديلز اللي اتقفلت الشهر ده',
  'مين اتأخر النهارده؟',
  'أحسن إيجنت الشهر ده',
]
const chips = [
  'Leads who want to rent',
  'Attendance this week',
  'Brokers in the notes',
]
const draft = ref('')
const scroller = ref(null)
const composer = ref(null)
const allowed = ref(false)
const view = ref('home')
const reportFrom = ref(0)
const listening = ref(false)
const heard = ref('')
const voiceError = ref('')
const router = useRouter()
let recognition = null
let keepListening = false
let voiceReturn = 'home'
const reportIdeas = [
  'How many leads came in this month?',
  'Leads who want to rent',
  'Who was late today?',
]

const recents = computed(() => {
  const seen = new Set()
  const out = []
  for (let i = (messages.value || []).length - 1; i >= 0 && out.length < 3; i -= 1) {
    const row = messages.value[i]
    if (row.role !== 'user') continue
    const text = String(row.body || '').trim()
    if (!text || seen.has(text.toLowerCase())) continue
    seen.add(text.toLowerCase())
    out.push(text)
  }
  if (out.length) return out
  return (ownerWelcome.value ? ownerChips : chips).slice(0, 3)
})

const reportSlice = computed(() => (messages.value || []).slice(reportFrom.value))
const reportMessage = computed(() => [...reportSlice.value].reverse().find((row) => row.role === 'assistant') || null)
const reportQuestion = computed(() => reportSlice.value.find((row) => row.role === 'user')?.body || '')
const reportTables = computed(() => tablesFor(reportMessage.value))

const lastAssistantId = computed(() => {
  const list = messages.value || []
  return list.length && list[list.length - 1].role === 'assistant' ? list[list.length - 1].id : null
})

const isSuperAdmin = computed(() => {
  try {
    return JSON.parse(localStorage.getItem('user') || '{}')?.roles?.includes('super_admin') === true
  } catch {
    return false
  }
})

function openRecord(record) {
  if (!record?.id) return
  if (record.kind === 'listing') {
    openPropertyDetails(record.id)
    return
  }
  closeAskAlt()
  const current = router.currentRoute.value
  const onBoard = current.path === '/kanban_deal'
  const location = { path: '/kanban_deal', query: { ...(onBoard ? current.query : {}), deal: String(record.id) } }
  ;(onBoard ? router.replace(location) : router.push(location)).catch(() => {})
}

function tablesFor(message) {
  if (!message) return []
  const tables = []
  if (message.leads?.length) {
    tables.push({
      title: 'Leads',
      columns: [
        { key: 'name', label: 'Name' },
        { key: 'stage', label: 'Stage' },
        { key: 'source', label: 'Source' },
        { key: 'reason', label: 'Note' },
      ],
      rows: message.leads.map((lead) => ({
        name: lead.name || 'Lead',
        stage: lead.stage || '',
        source: lead.source || '',
        reason: lead.reason || '',
      })),
    })
  }
  if (message.people?.length) {
    tables.push({
      title: 'People',
      columns: [
        { key: 'name', label: 'Name' },
        { key: 'role', label: 'Role' },
        { key: 'phone', label: 'Phone' },
        { key: 'birthday', label: 'Birthday' },
      ],
      rows: message.people.map((person) => ({
        name: person.name || '',
        role: [person.role, person.designation, person.department].filter(Boolean).join(' · '),
        phone: person.phone || '',
        birthday: person.birthday || '',
      })),
    })
  }
  if (message.records?.length) {
    tables.push({
      title: 'Deals and listings',
      columns: [
        { key: 'kind', label: 'Type' },
        { key: 'name', label: 'Name' },
        { key: 'meta', label: 'Details' },
      ],
      rows: message.records.map((record) => ({
        kind: record.kind === 'deal' ? 'Deal' : 'Listing',
        name: record.name || '',
        meta: record.meta || record.reason || '',
      })),
    })
  }
  return tables
}

function focusComposer() {
  view.value = 'chat'
  nextTick(() => composer.value?.focus())
}

function openReport() {
  reportFrom.value = (messages.value || []).length
  view.value = 'report'
  nextTick(() => composer.value?.focus())
}

function leaveView() {
  if (view.value === 'voice') {
    stopTalk(false)
    return
  }
  view.value = 'home'
}

function downloadReport() {
  const message = reportMessage.value
  if (!message) return
  const tables = tablesFor(message)
  const cell = (value) => String(value ?? '').replace(/[&<>]/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[char]))
  const tableHtml = tables.map((table) => `
    <h2>${cell(table.title)}</h2>
    <table>
      <thead><tr>${table.columns.map((col) => `<th>${cell(col.label)}</th>`).join('')}</tr></thead>
      <tbody>${table.rows.map((row) => `<tr>${table.columns.map((col) => `<td>${cell(row[col.key])}</td>`).join('')}</tr>`).join('')}</tbody>
    </table>`).join('')
  const html = `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Ask ALT report</title>
    <style>
      body{margin:0;padding:40px 48px;color:#1a1d26;font-family:"Plus Jakarta Sans",Cairo,Inter,sans-serif;background:#f7f5ff}
      h1{margin:0;font-size:28px;letter-spacing:-.04em}
      h2{margin:28px 0 8px;font-size:13px;letter-spacing:.04em;text-transform:uppercase;color:#6d4ed6}
      .meta{color:#6d7280;font-size:13px}
      .q{margin-top:22px;font-size:18px;font-weight:650}
      .summary{white-space:pre-wrap;line-height:1.6}
      table{width:100%;border-collapse:collapse;background:#fff;border-radius:16px;overflow:hidden}
      th{text-align:left;background:#f3f0ff;padding:12px 14px;font-size:12px}
      td{padding:12px 14px;border-top:1px solid #eeeaf8;font-size:14px}
    </style></head><body>
    <h1>Ask ALT report</h1>
    <p class="meta">${cell(new Date().toLocaleString())}</p>
    <p class="q">${cell(reportQuestion.value)}</p>
    <p class="summary">${cell(message.body)}</p>
    ${tableHtml}
    </body></html>`
  const blob = new Blob([html], { type: 'text/html;charset=utf-8' })
  const link = document.createElement('a')
  link.href = URL.createObjectURL(blob)
  link.download = `ask-alt-report-${new Date().toISOString().slice(0, 10)}.html`
  link.click()
  URL.revokeObjectURL(link.href)
}

async function startNew() {
  stopTalk(false)
  if ((messages.value || []).length) await clearAskAlt()
  focusComposer()
}

function startTalk() {
  voiceReturn = view.value === 'chat' || view.value === 'report' ? view.value : 'home'
  view.value = 'voice'
  voiceError.value = ''
  heard.value = ''
  const Ctor = window.SpeechRecognition || window.webkitSpeechRecognition
  listening.value = true
  if (!Ctor || !window.isSecureContext) {
    keepListening = false
    voiceError.value = 'Voice needs Chrome or Edge on this site. You can type instead.'
    return
  }
  try {
    recognition?.abort()
  } catch { /* already stopped */ }
  const rec = new Ctor()
  rec.continuous = true
  rec.interimResults = true
  rec.lang = 'ar-AE'
  rec.maxAlternatives = 1
  rec.onresult = (event) => {
    let finalText = ''
    let interim = ''
    for (let i = 0; i < event.results.length; i += 1) {
      const piece = event.results[i][0]?.transcript || ''
      if (event.results[i].isFinal) finalText += `${piece} `
      else interim += piece
    }
    heard.value = `${finalText}${interim}`.replace(/\s+/g, ' ').trim()
  }
  rec.onerror = (event) => {
    const code = event?.error || ''
    if (code === 'aborted' || code === 'no-speech') return
    keepListening = false
    voiceError.value = code === 'not-allowed'
      ? 'Allow the microphone for this site, then tap the mic again.'
      : 'The microphone did not start. You can type instead.'
  }
  rec.onend = () => {
    if (!keepListening) return
    try {
      rec.start()
    } catch { /* Chrome restarts after a short pause */ }
  }
  recognition = rec
  keepListening = true
  try {
    rec.start()
  } catch {
    keepListening = false
    voiceError.value = 'The microphone did not start. You can type instead.'
  }
}

function stopTalk(send) {
  keepListening = false
  const text = heard.value.trim()
  const rec = recognition
  recognition = null
  if (rec) {
    rec.onend = null
    rec.onerror = null
    try {
      send ? rec.stop() : rec.abort()
    } catch { /* already stopped */ }
  }
  listening.value = false
  voiceError.value = ''
  heard.value = ''
  if (send && text) {
    submit(text)
    return
  }
  if (view.value === 'voice') view.value = voiceReturn
}

function typeInstead() {
  draft.value = heard.value
  stopTalk(false)
  focusComposer()
}

onMounted(() => {
  allowed.value = !!localStorage.getItem('token') && isSuperAdmin.value
})

onUnmounted(() => stopTalk(false))

watch(messages, async () => {
  await nextTick()
  if (scroller.value) scroller.value.scrollTop = scroller.value.scrollHeight
}, { deep: true })

watch(open, (visible) => {
  if (!visible) {
    stopTalk(false)
    return
  }
  view.value = (messages.value || []).length ? 'chat' : 'home'
  loadAskAlt()
})

async function submit(text) {
  const value = String(text || '').trim()
  if (!value || sending.value) return
  draft.value = ''
  const fromReport = view.value === 'report' || (view.value === 'voice' && voiceReturn === 'report')
  voiceReturn = 'home'
  view.value = fromReport ? 'report' : 'chat'
  await sendAskAlt(value)
}
</script>

<style scoped>
.ask-launcher {
  position: fixed;
  z-index: 1450;
  left: 20px;
  bottom: 20px;
  width: 64px;
  height: 64px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: transparent;
  cursor: pointer;
}
.ask-orb {
  position: relative;
  width: 64px;
  height: 64px;
  display: grid;
  place-items: center;
}
.ask-orb__spin {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  background: conic-gradient(#7c5cff, #49d2ff, #c084fc, #7c5cff);
  animation: ask-spin 2.2s linear infinite;
}
.ask-orb__spin::after {
  content: '';
  position: absolute;
  inset: 3px;
  border-radius: 50%;
  background: radial-gradient(circle at 32% 28%, #3a4270, #10131f 68%);
}
.ask-orb iconify-icon {
  position: relative;
  z-index: 1;
  color: #fff;
  font-size: 26px;
  animation: ask-spark 1.35s ease-in-out infinite;
}
.ask-orb__pulse {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 2px solid rgba(124, 92, 255, 0.45);
  animation: ask-pulse 1.8s ease-out infinite;
}
.ask-orb__pulse--late { animation-delay: 0.9s; }
@keyframes ask-spin { to { transform: rotate(360deg); } }
@keyframes ask-spark {
  0%, 100% { transform: scale(1) rotate(0deg); }
  50% { transform: scale(1.16) rotate(12deg); }
}
@keyframes ask-pulse {
  70% { transform: scale(1.55); opacity: 0; }
}
.ask-panel {
  position: fixed;
  z-index: 1460;
  left: 16px;
  bottom: 16px;
  width: min(400px, calc(100vw - 24px));
  height: min(760px, calc(100vh - 24px));
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border-radius: 36px;
  background: #f6f4ff;
  border: 1px solid rgba(17, 17, 17, 0.06);
  box-shadow: 0 30px 80px rgba(20, 20, 40, 0.22);
  color: #1a1d26;
  font-family: "Plus Jakarta Sans", Cairo, Inter, system-ui, sans-serif;
  font-optical-sizing: auto;
  -webkit-font-smoothing: antialiased;
  text-rendering: optimizeLegibility;
  transform-origin: left bottom;
  animation: ask-in 0.24s cubic-bezier(0.16, 0.84, 0.32, 1);
}
.ask-silk {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  z-index: 0;
  pointer-events: none;
}
.ask-shade {
  position: fixed;
  inset: 0;
  z-index: 1455;
  background: transparent;
}
.ask-head,
.ask-home,
.ask-log,
.ask-dock,
.ask-voice,
.ask-report {
  position: relative;
  z-index: 1;
}
.ask-panel button,
.ask-panel textarea,
.ask-panel p {
  font-family: "Plus Jakarta Sans", Cairo, Inter, system-ui, sans-serif;
}
@keyframes ask-in {
  from { opacity: 0; transform: translateY(18px) scale(0.94); }
  to { opacity: 1; transform: none; }
}
.ask-tile { animation: ask-rise 0.28s cubic-bezier(0.16, 0.84, 0.32, 1) both; }
.ask-tile--chat { animation-delay: 0.04s; }
.ask-tile--find { animation-delay: 0.08s; }
@keyframes ask-rise {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: none; }
}
.ask-head {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 18px 18px 6px;
}
.ask-title {
  margin: 0;
  flex: 1;
  text-align: center;
  font-size: 16px !important;
  font-weight: 650;
  letter-spacing: -0.02em;
}
.ask-avatar,
.ask-round {
  width: 42px;
  height: 42px;
  flex: none;
  display: grid;
  place-items: center;
  border-radius: 50%;
  border: 0;
  background: #f3f3f5;
  color: #1c1c1e;
  cursor: pointer;
}
.ask-avatar {
  background: linear-gradient(160deg, #d7ecff, #c9b6ff);
  color: #1a1a2e;
  font-size: 18px;
}
.ask-round iconify-icon { font-size: 20px; }
.ask-head__tools { display: flex; gap: 8px; }
.ask-home {
  flex: 1;
  overflow-y: auto;
  padding: 18px 18px 8px;
}
.ask-hello {
  margin: 8px 0 18px;
  font-size: 32px !important;
  line-height: 1.12;
  font-weight: 700;
  letter-spacing: -0.045em;
  color: #12141c;
}
.ask-grid {
  display: grid;
  grid-template-columns: 1.15fr 0.9fr;
  grid-template-rows: 132px 132px;
  gap: 12px;
}
.ask-tile {
  position: relative;
  overflow: hidden;
  border: 0;
  border-radius: 28px;
  text-align: left;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 16px;
  color: #1c1c1e;
}
.ask-tile--talk { grid-row: 1 / span 2; background: linear-gradient(180deg, #f7fbff 0%, #e7f2ff 100%); }
.ask-tile--chat { background: #eadcfb; }
.ask-tile--find { background: #d9e7ff; }
.ask-tile__icon {
  width: 36px;
  height: 36px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.72);
  font-size: 18px;
}
.ask-tile--talk .ask-tile__icon { background: rgba(255, 255, 255, 0.82); }
.ask-tile__label {
  position: relative;
  z-index: 1;
  font-size: 16px;
  font-weight: 650;
  letter-spacing: -0.02em;
}
.ask-wave {
  position: absolute;
  left: -8%;
  right: -8%;
  top: 18%;
  width: 116%;
  height: 58%;
  pointer-events: none;
}
.ask-kicker {
  margin: 22px 2px 10px;
  font-size: 13px;
  color: #8d93a0;
}
.ask-recents { display: flex; flex-direction: column; gap: 4px; }
.ask-recent {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  width: 100%;
  border: 0;
  background: transparent;
  text-align: left;
  padding: 8px 2px;
  font: inherit;
  font-size: 15px;
  font-weight: 600;
  line-height: 1.35;
  letter-spacing: -0.02em;
  color: #2c3142;
  cursor: pointer;
  border-radius: 12px;
}
.ask-recent:hover { background: #f7f7f9; }
.ask-recent__icon {
  width: 34px;
  height: 34px;
  flex: none;
  display: grid;
  place-items: center;
  border-radius: 50%;
  font-size: 16px;
}
.ask-recent__icon.is-lilac { background: #f0e4ff; color: #7a4dff; }
.ask-recent__icon.is-blue { background: #e3f1ff; color: #2f6fed; }
.ask-log {
  flex: 1;
  overflow-y: auto;
  padding: 8px 18px 8px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.ask-prompt {
  margin: auto 0;
  font-size: 28px !important;
  line-height: 1.2;
  font-weight: 650;
  letter-spacing: -0.04em;
  color: #c5c7ce;
}
.ask-welcome-bar {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  margin: 0;
  padding: 8px 12px;
  border-radius: 14px;
  background: #f7f2ff;
  color: #5b3cc4;
  font-size: 13px;
  font-weight: 700;
}
.ask-msg { max-width: 100%; display: flex; flex-direction: column; gap: 8px; }
.ask-msg p { margin: 0; white-space: pre-wrap; font-size: 15.5px; line-height: 1.6; letter-spacing: -0.011em; }
.ask-msg.is-user { align-self: flex-end; max-width: 86%; }
.ask-msg.is-user p { background: #f3f1f8; color: #1a1d26; border-radius: 18px; padding: 11px 14px; font-weight: 500; }
.ask-msg.is-assistant { align-self: stretch; }
.ask-msg.is-assistant > p { color: #1a1d26; padding: 2px 2px 0; font-weight: 400; }
.ask-leads { display: flex; flex-direction: column; gap: 8px; }
.ask-lead,
.ask-person {
  width: 100%;
  text-align: left;
  border: 0;
  background: #f6f7fb;
  border-radius: 18px;
  padding: 12px 14px;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.ask-person { cursor: default; }
.ask-person.is-owner { background: #f7f2ff; }
.ask-owner { font-size: 11px; font-weight: 700; color: #6d4ed6; }
.ask-lead__name { font-size: 14px; font-weight: 700; color: #1c1c1e; }
.ask-lead__meta, .ask-lead__why { font-size: 12px; color: #6d7280; }
.ask-record__head { display: flex; align-items: center; gap: 8px; }
.ask-record__tag { flex: none; font-size: 10.5px; font-weight: 700; padding: 2px 6px; border-radius: 6px; }
.ask-record__tag.is-deal { background: #eadcfb; color: #5b3cc4; }
.ask-record__tag.is-listing { background: #d9e7ff; color: #1d4ed8; }
.ask-next { display: flex; flex-direction: column; gap: 6px; }
.ask-next button {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  border: 0;
  background: #f6f7fb;
  color: #2c3142;
  border-radius: 14px;
  padding: 10px 12px;
  font: inherit;
  font-size: 13.5px;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
}
.ask-next button:hover { background: #eadcfb; }
.ask-typing { display: inline-flex !important; gap: 5px; align-items: center; min-width: 52px; }
.ask-typing span {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #b7b4c9;
  animation: ask-bounce 1s infinite ease-in-out;
}
.ask-typing span:nth-child(2) { animation-delay: 0.15s; }
.ask-typing span:nth-child(3) { animation-delay: 0.3s; }
@keyframes ask-bounce {
  0%, 80%, 100% { transform: translateY(0); opacity: 0.4; }
  40% { transform: translateY(-3px); opacity: 1; }
}
.ask-error { margin: 0; font-size: 12px; color: #b3261e; }
.ask-dock {
  margin: 8px 14px 14px;
  min-height: 62px;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 6px 6px 18px;
  border-radius: 999px;
  background: #111;
}
.ask-start {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  border: 0;
  background: transparent;
  color: #fff;
  font: inherit;
  font-size: 16px;
  font-weight: 600;
  letter-spacing: -0.02em;
  cursor: pointer;
  padding: 0;
}
.ask-dock--type {
  background: #fff;
  border: 1px solid rgba(17, 17, 17, 0.1);
  box-shadow: 0 10px 28px rgba(20, 20, 40, 0.08);
  padding-left: 8px;
}
.ask-mic {
  width: 40px;
  height: 40px;
  flex: none;
  border: 0;
  border-radius: 50%;
  background: #f3f0ff;
  color: #5b3cc4;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 18px;
}
.ask-dock--type textarea,
.ask-dock--type textarea:focus,
.ask-dock--type textarea:active {
  flex: 1;
  resize: none;
  border: 0 !important;
  outline: none;
  box-shadow: none !important;
  background: transparent !important;
  color: #16161d !important;
  caret-color: #16161d;
  font: inherit;
  font-family: "Plus Jakarta Sans", Cairo, Inter, system-ui, sans-serif !important;
  font-size: 15.5px !important;
  font-weight: 500;
  line-height: 1.45;
  letter-spacing: -0.011em;
  max-height: 96px;
  padding: 8px 0;
}
.ask-dock--type textarea::placeholder {
  color: #8d93a0 !important;
  font-size: 15px !important;
}
.ask-go {
  width: 46px;
  height: 46px;
  flex: none;
  border: 0;
  border-radius: 50%;
  background: #2a2a2e;
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 18px;
}
.ask-go:disabled { opacity: 0.45; cursor: default; }
.ask-report {
  flex: 1;
  overflow-y: auto;
  padding: 8px 18px 12px;
}
.ask-report__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.ask-report .ask-hello { font-size: 26px !important; margin-bottom: 8px; }
.ask-download {
  width: 42px;
  height: 42px;
  flex: none;
  border: 0;
  border-radius: 50%;
  background: #111;
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 18px;
}
.ask-download:disabled { opacity: 0.35; cursor: default; }
.ask-report__hint { margin: 0 0 12px; color: #4b5160; font-size: 14px; line-height: 1.5; }
.ask-report__ideas { display: flex; flex-direction: column; gap: 8px; }
.ask-report__ideas button {
  border: 0;
  background: rgba(255, 255, 255, 0.72);
  border-radius: 14px;
  padding: 10px 12px;
  text-align: left;
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}
.ask-report__q { margin: 0 0 6px; font-size: 13px; color: #6d7280; }
.ask-report__summary { margin: 0 0 12px; font-size: 15px; line-height: 1.55; white-space: pre-wrap; }
.ask-table-wrap { overflow-x: auto; margin-bottom: 14px; background: rgba(255, 255, 255, 0.82); border-radius: 16px; }
.ask-table-wrap table { width: 100%; border-collapse: collapse; }
.ask-table-wrap th, .ask-table-wrap td { text-align: left; padding: 10px 12px; font-size: 12.5px; }
.ask-table-wrap th { color: #5b3cc4; font-weight: 700; }
.ask-table-wrap td { border-top: 1px solid rgba(17, 17, 17, 0.06); }
.ask-voice {
  flex: 1;
  display: flex;
  flex-direction: column;
  padding: 12px 22px 18px;
  background: transparent;
}
.ask-voice__title {
  margin: 8px 0 0;
  text-align: center;
  font-size: 16px !important;
  font-weight: 650;
}
.ask-voice__text {
  margin: auto 0;
  font-size: 32px !important;
  line-height: 1.2;
  font-weight: 650;
  letter-spacing: -0.04em;
  color: #1c1c1e;
}
.ask-voice__text.is-error { font-size: 18px !important; line-height: 1.4; }
.ask-bars { display: flex; justify-content: center; align-items: flex-end; gap: 5px; height: 28px; margin-bottom: 18px; }
.ask-bars span {
  width: 4px;
  height: 8px;
  border-radius: 99px;
  background: #1c1c1e;
  animation: ask-bar 0.8s ease-in-out infinite;
}
.ask-bars span:nth-child(2) { animation-delay: 0.1s; }
.ask-bars span:nth-child(3) { animation-delay: 0.2s; }
.ask-bars span:nth-child(4) { animation-delay: 0.3s; }
.ask-bars span:nth-child(5) { animation-delay: 0.4s; }
@keyframes ask-bar {
  0%, 100% { height: 8px; opacity: 0.4; }
  50% { height: 26px; opacity: 1; }
}
.ask-voice__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 8px 8px;
}
.ask-voice__side {
  width: 44px;
  height: 44px;
  border: 0;
  background: transparent;
  color: #3a3a3c;
  display: grid;
  place-items: center;
  font-size: 22px;
  cursor: pointer;
}
.ask-voice__mic {
  width: 74px;
  height: 74px;
  border: 0;
  border-radius: 50%;
  background: #111;
  color: #fff;
  display: grid;
  place-items: center;
  font-size: 28px;
  cursor: pointer;
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2);
}
@media (max-width: 1024px) {
  .ask-launcher {
    left: 14px;
    bottom: calc(76px + env(safe-area-inset-bottom, 0px));
    z-index: 12065;
  }
  .ask-shade { z-index: 12068; }
  .ask-panel { z-index: 12070; }
}
@media (max-width: 640px) {
  .ask-panel { left: 0; bottom: 0; width: 100vw; height: 100dvh; border-radius: 0; }
}
</style>

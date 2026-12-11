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
      <iconify-icon icon="lucide:sparkles" />
      <span>Ask ALT</span>
    </button>

    <section v-if="open" class="ask-panel" role="dialog" aria-label="Ask ALT">
      <header class="ask-head">
        <div class="ask-brand">
          <span class="ask-mark" aria-hidden="true">
            <iconify-icon icon="lucide:sparkles" />
          </span>
          <div>
            <strong>Ask ALT</strong>
            <p>Leads, deals, listings, and HR</p>
          </div>
        </div>
        <div class="ask-head__actions">
          <button type="button" class="ask-icon" aria-label="New chat" title="New chat" @click="clearAskAlt">
            <iconify-icon icon="lucide:square-pen" />
          </button>
          <button type="button" class="ask-icon" aria-label="Close Ask ALT" @click="closeAskAlt">
            <iconify-icon icon="lucide:x" />
          </button>
        </div>
      </header>

      <div ref="scroller" class="ask-log">
        <div v-if="!messages.length && !sending && ownerWelcome" class="ask-empty" dir="rtl">
          <span class="ask-crown"><iconify-icon icon="lucide:crown" aria-hidden="true" />Owner</span>
          <h2 class="ask-welcome">أهلاً بالباشا بتاعنا<br>رياض مجدي</h2>
          <p>نورت يا باشا. تحب تعرف إيه النهارده؟</p>
          <div class="ask-chips">
            <button v-for="chip in ownerChips" :key="chip" type="button" @click="submit(chip)">{{ chip }}</button>
          </div>
        </div>
        <div v-else-if="!messages.length && !sending" class="ask-empty">
          <h2>What are you looking for?</h2>
          <p>Ask in Arabic or English about a lead, an agent, attendance, a birthday, or a phone number.</p>
          <div class="ask-chips">
            <button v-for="chip in chips" :key="chip" type="button" @click="submit(chip)">{{ chip }}</button>
          </div>
        </div>
        <p v-else-if="ownerWelcome" class="ask-welcome-bar" dir="rtl">
          <iconify-icon icon="lucide:crown" aria-hidden="true" />
          أهلاً بالباشا بتاعنا رياض مجدي، نورت يا باشا
        </p>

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
              class="ask-lead ask-record"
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

      <form class="ask-compose" @submit.prevent="submit(draft)">
        <textarea
          v-model="draft"
          rows="1"
          dir="auto"
          placeholder="Ask about a lead, area, budget, rent, sale..."
          :disabled="sending"
          @keydown.enter.exact.prevent="submit(draft)"
        />
        <button type="submit" class="ask-send" :disabled="sending || !draft.trim()" aria-label="Send">
          <iconify-icon icon="lucide:arrow-up" />
        </button>
      </form>
    </section>
  </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { openLeadView } from '@/composables/useLeadViewModal.js'
import { openPropertyDetails } from '@/composables/usePropertyDetailsModal.js'
import { clearAskAlt, closeAskAlt, loadAskAlt, openAskAlt, sendAskAlt, useAskAlt } from '@/composables/useAskAlt.js'

const { open, messages, sending, error, ownerWelcome } = useAskAlt()
const ownerChips = [
  'الديلز اللي اتقفلت الشهر ده',
  'مين اتأخر النهارده؟',
  'أحسن إيجنت الشهر ده',
  'ليدات محدش كلمها من أسبوع',
]
const draft = ref('')
const scroller = ref(null)
const allowed = ref(false)
const router = useRouter()

function openRecord(record) {
  if (!record?.id) return
  if (record.kind === 'listing') {
    openPropertyDetails(record.id)
    return
  }
  // The deal popup lives on the deals board, under this panel: go there with the deal open.
  closeAskAlt()
  const current = router.currentRoute.value
  const onBoard = current.path === '/kanban_deal'
  const location = { path: '/kanban_deal', query: { ...(onBoard ? current.query : {}), deal: String(record.id) } }
  ;(onBoard ? router.replace(location) : router.push(location)).catch(() => {})
}

const chips = [
  'Leads who want to rent',
  'رياض مجدي',
  'Attendance this week',
  'Brokers in the notes',
]

// Follow-up chips show only under ALT's latest reply.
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

onMounted(() => {
  allowed.value = !!localStorage.getItem('token') && isSuperAdmin.value
})

watch(messages, async () => {
  await nextTick()
  if (scroller.value) scroller.value.scrollTop = scroller.value.scrollHeight
}, { deep: true })

watch(open, (visible) => {
  if (visible) loadAskAlt()
})

async function submit(text) {
  const value = String(text || '').trim()
  if (!value) return
  draft.value = ''
  await sendAskAlt(value)
}
</script>

<style scoped>
.ask-launcher {
  position: fixed;
  z-index: 1450;
  left: 20px;
  bottom: 20px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 52px;
  padding: 0 16px 0 14px;
  border: 0;
  border-radius: 999px;
  background: linear-gradient(180deg, #2a2460 0%, #0b0736 100%);
  color: #fff;
  font-size: 14px;
  font-weight: 700;
  letter-spacing: -0.01em;
  box-shadow: 0 14px 34px rgba(11, 7, 54, 0.35);
  cursor: pointer;
}
.ask-launcher iconify-icon { font-size: 18px; }
.ask-panel {
  position: fixed;
  z-index: 1460;
  left: 16px;
  bottom: 16px;
  width: min(420px, calc(100vw - 32px));
  height: min(680px, calc(100vh - 32px));
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border-radius: 24px;
  background: #f7f6fb;
  border: 1px solid rgba(11, 7, 54, 0.08);
  box-shadow: 0 24px 70px rgba(20, 12, 48, 0.28);
}
.ask-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
  padding: 14px 14px 12px;
  background: linear-gradient(180deg, #241c55 0%, #0b0736 100%);
  color: #fff;
}
.ask-brand { display: flex; gap: 10px; align-items: center; min-width: 0; }
.ask-brand strong { display: block; font-size: 15px; font-weight: 700; line-height: 1.2; }
.ask-brand p { margin: 2px 0 0; font-size: 11px; color: rgba(255, 255, 255, 0.72); }
.ask-mark {
  width: 34px;
  height: 34px;
  display: grid;
  place-items: center;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.12);
  font-size: 18px;
}
.ask-head__actions { display: flex; gap: 6px; }
.ask-icon {
  width: 32px;
  height: 32px;
  display: grid;
  place-items: center;
  border: 0;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
  cursor: pointer;
}
.ask-log {
  flex: 1;
  overflow-y: auto;
  padding: 16px 14px 8px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.ask-empty { margin: auto 0; text-align: center; padding: 12px 8px 20px; }
.ask-empty h2 { margin: 0; font-size: 18px !important; line-height: 1.25; color: #0b0736; }
.ask-empty p { margin: 8px 0 0; font-size: 13px; color: #667085; }
.ask-crown { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 4px 12px; background: #fffaf0; border: 1px solid #c9a227; color: #8a6508; font-size: 12px; font-weight: 700; }
.ask-crown iconify-icon { font-size: 14px; }
.ask-empty h2.ask-welcome { margin-top: 14px; font-size: 20px !important; line-height: 1.35; }
.ask-empty .ask-crown + h2 + p { font-size: 14px; line-height: 1.5; color: #5b5875; }
.ask-welcome-bar { display: flex; align-items: center; justify-content: center; gap: 6px; margin: 0; padding: 8px 12px; border-radius: 12px; background: #fffaf0; border: 1px solid #c9a227; color: #8a6508; font-size: 12.5px; font-weight: 700; }
.ask-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-top: 16px; }
.ask-chips button {
  border: 1px solid rgba(11, 7, 54, 0.12);
  background: #fff;
  color: #0b0736;
  border-radius: 999px;
  padding: 7px 12px;
  font-size: 12px;
  cursor: pointer;
}
.ask-msg { max-width: 88%; display: flex; flex-direction: column; gap: 8px; }
.ask-msg p { margin: 0; white-space: pre-wrap; font-size: 14px; line-height: 1.45; }
.ask-msg.is-user { align-self: flex-end; }
.ask-msg.is-user p { background: #0b0736; color: #fff; border-radius: 16px 16px 4px 16px; padding: 10px 12px; }
.ask-msg.is-assistant { align-self: flex-start; }
.ask-msg.is-assistant > p { background: #fff; color: #1d1933; border-radius: 16px 16px 16px 4px; padding: 10px 12px; box-shadow: 0 1px 0 rgba(11, 7, 54, 0.04); }
.ask-leads { display: flex; flex-direction: column; gap: 6px; }
.ask-lead {
  width: 260px;
  max-width: 100%;
  text-align: left;
  border: 1px solid rgba(11, 7, 54, 0.1);
  background: #fff;
  border-radius: 14px;
  padding: 10px 12px;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.ask-person {
  width: 280px;
  max-width: 100%;
  display: flex;
  flex-direction: column;
  gap: 2px;
  border: 1px solid rgba(11, 7, 54, 0.1);
  background: #fff;
  border-radius: 14px;
  padding: 10px 12px;
}
.ask-person.is-owner { border-color: #c9a227; background: #fffaf0; }
.ask-owner { font-size: 11px; font-weight: 700; color: #8a6508; }
.ask-lead__name { font-size: 13px; font-weight: 700; color: #0b0736; }
.ask-lead__meta, .ask-lead__why { font-size: 11px; color: #667085; }
.ask-record { width: 290px; gap: 3px; }
.ask-record__head { display: flex; align-items: center; gap: 8px; }
.ask-record__tag { flex: none; font-size: 10.5px; font-weight: 700; padding: 2px 6px; border-radius: 6px; }
.ask-record__tag.is-deal { background: #ece8fb; color: #3b2a8f; }
.ask-record__tag.is-listing { background: #e3f1ec; color: #1f5f4a; }
.ask-next { display: flex; flex-wrap: wrap; gap: 6px; }
.ask-next button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  min-height: 34px;
  border: 1px solid rgba(11, 7, 54, 0.18);
  background: #fff;
  color: #0b0736;
  border-radius: 999px;
  padding: 6px 12px;
  font: inherit;
  font-size: 12.5px;
  cursor: pointer;
}
.ask-next button:hover { background: #0b0736; color: #fff; border-color: #0b0736; }
.ask-next button:focus-visible { outline: 2px solid #2a2460; outline-offset: 2px; }
.ask-next iconify-icon { font-size: 13px; }
.ask-typing { display: inline-flex !important; gap: 5px; align-items: center; min-width: 52px; }
.ask-typing span {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #9a94b8;
  animation: ask-bounce 1s infinite ease-in-out;
}
.ask-typing span:nth-child(2) { animation-delay: 0.15s; }
.ask-typing span:nth-child(3) { animation-delay: 0.3s; }
@keyframes ask-bounce {
  0%, 80%, 100% { transform: translateY(0); opacity: 0.4; }
  40% { transform: translateY(-3px); opacity: 1; }
}
.ask-error { margin: 0; font-size: 12px; color: #b3261e; }
.ask-compose {
  display: flex;
  gap: 8px;
  align-items: flex-end;
  padding: 10px;
  background: #fff;
  border-top: 1px solid rgba(11, 7, 54, 0.06);
}
.ask-compose textarea {
  flex: 1;
  resize: none;
  border: 1px solid rgba(11, 7, 54, 0.12);
  border-radius: 16px;
  padding: 10px 12px;
  font: inherit;
  font-size: 14px;
  line-height: 1.4;
  max-height: 120px;
  background: #f7f6fb;
  color: #1d1933;
}
.ask-send {
  width: 38px;
  height: 38px;
  flex: none;
  border: 0;
  border-radius: 50%;
  background: #0b0736;
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
}
.ask-send:disabled { opacity: 0.4; cursor: default; }
/* Phones and iPads have the bottom tab bar (z-index 12060, 52px tall, 10–12px up). */
@media (max-width: 1024px) {
  .ask-launcher {
    left: 14px;
    bottom: calc(76px + env(safe-area-inset-bottom, 0px));
    z-index: 12065;
  }
  .ask-panel { z-index: 12070; }
}
@media (max-width: 640px) {
  .ask-panel { left: 0; bottom: 0; width: 100vw; height: 100dvh; border-radius: 0; }
}
</style>

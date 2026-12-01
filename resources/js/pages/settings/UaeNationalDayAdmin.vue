<template>
  <div class="nd">
    <header class="nd__header">
      <div>
        <p class="nd__eyebrow">System</p>
        <p class="nd__title" role="heading" aria-level="1">UAE National Day</p>
        <p class="nd__sub">
          Preview it privately, then start or stop it for everyone in the CRM.
          The celebration stays off until you start it.
        </p>
      </div>
      <div class="nd__status" :class="statusClass">
        <span class="nd__dot" />
        {{ statusLabel }}
      </div>
    </header>

    <p v-if="notice" class="nd__notice" :class="{ 'is-error': noticeError }" role="status">{{ notice }}</p>

    <section class="nd__panel">
      <p class="nd__label">Celebration</p>
      <p class="nd__help">
        Test Celebration is visible only to you. Start and Stop apply to every signed-in user,
        including people who sign in while it is on.
      </p>
      <div class="nd__actions">
        <button type="button" class="btn btn-sm btn-primary" :disabled="busy || globalActive" @click="onStart">
          Start Celebration
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="busy || !globalActive" @click="onStop">
          Stop Celebration
        </button>
        <button type="button" class="btn btn-sm btn-outline-primary" :disabled="busy || globalActive || preview" @click="onPreview">
          Test Celebration
        </button>
        <button v-if="preview && !globalActive" type="button" class="btn btn-sm btn-outline-secondary" :disabled="busy" @click="onEndPreview">
          End preview
        </button>
      </div>
      <p v-if="globalActive" class="nd__help">Active for everyone. Stop it before using a private preview.</p>
      <p v-else-if="preview" class="nd__help">Preview mode is private. Other users still see the CRM without the celebration.</p>
    </section>

    <section class="nd__panel">
      <p class="nd__label">Appearance</p>
      <p class="nd__help">Normal is the celebration across the CRM. Festive adds more flags, fireworks, and a stronger flag. Subtle keeps the same scene lighter.</p>
      <div class="nd__checks">
        <label class="nd__check"><input v-model="form.show_flags" type="checkbox" :disabled="busy" /> Falling flags</label>
        <label class="nd__check"><input v-model="form.show_badge" type="checkbox" :disabled="busy" /> Header badge</label>
        <label class="nd__check"><input v-model="form.show_decorations" type="checkbox" :disabled="busy" /> Background pattern</label>
      </div>
      <label class="nd__field">
        <span>Intensity</span>
        <select v-model="form.intensity" class="form-select form-select-sm" :disabled="busy">
          <option value="subtle">Subtle</option>
          <option value="normal">Normal</option>
          <option value="festive">Festive</option>
        </select>
      </label>
      <label class="nd__field">
        <span>Welcome message</span>
        <input
          v-model="form.welcome_message"
          type="text"
          maxlength="180"
          class="form-control form-control-sm"
          placeholder="Leave empty to skip the welcome note"
          :disabled="busy"
        />
      </label>
    </section>

    <section class="nd__panel">
      <p class="nd__label">Schedule</p>
      <p class="nd__help">
        Dates use Asia/Dubai and are inclusive (MM-DD). National Day is 2 December.
        Manual start and stop override this until you choose Follow schedule.
      </p>
      <label class="nd__check">
        <input v-model="form.schedule_enabled" type="checkbox" :disabled="busy" />
        Enable automatic schedule
      </label>
      <div class="nd__dates">
        <label class="nd__field">
          <span>Starts</span>
          <input v-model="form.season_start" type="text" maxlength="5" class="form-control form-control-sm" placeholder="12-02" :disabled="busy" />
        </label>
        <label class="nd__field">
          <span>Ends</span>
          <input v-model="form.season_end" type="text" maxlength="5" class="form-control form-control-sm" placeholder="12-02" :disabled="busy" />
        </label>
      </div>
      <p class="nd__help">
        Timezone: {{ timezone }}.
        <template v-if="manualOverride === 'start'">Manual start is on, so the schedule cannot turn it off.</template>
        <template v-else-if="manualOverride === 'stop'">Manual stop is on, so the schedule cannot turn it on.</template>
        <template v-else>No manual override. The schedule decides.</template>
        <template v-if="inSeason"> Today is inside the scheduled dates.</template>
      </p>
      <div class="nd__actions">
        <button type="button" class="btn btn-sm btn-primary" :disabled="busy" @click="onSave">
          Save settings
        </button>
        <button
          v-if="manualOverride"
          type="button"
          class="btn btn-sm btn-outline-secondary"
          :disabled="busy"
          @click="onFollowSchedule"
        >
          Follow schedule
        </button>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import Swal from 'sweetalert2'
import api from '@/plugins/axios'
import {
  adoptUaeNationalDayAdmin,
  endUaeNationalDayPreview,
  previewUaeNationalDay,
  startUaeNationalDay,
  stopUaeNationalDay,
  useUaeNationalDay,
} from '@/composables/useUaeNationalDay'

const { globalActive, preview, status } = useUaeNationalDay()

const busy = ref(false)
const notice = ref('')
const noticeError = ref(false)
const timezone = ref('Asia/Dubai')
const manualOverride = ref(null)
const inSeason = ref(false)

const form = reactive({
  show_flags: true,
  show_badge: true,
  show_decorations: true,
  intensity: 'subtle',
  welcome_message: '',
  schedule_enabled: false,
  season_start: '12-02',
  season_end: '12-02',
})

const statusLabel = computed(() => {
  if (status.value === 'preview') return 'Preview Mode'
  if (status.value === 'active') return 'Active Globally'
  return 'Inactive'
})

const statusClass = computed(() => {
  if (status.value === 'preview') return 'is-preview'
  if (status.value === 'active') return 'is-on'
  return 'is-off'
})

function applyAdmin(data) {
  if (!data) return
  adoptUaeNationalDayAdmin(data)
  manualOverride.value = data.manual_override ?? null
  inSeason.value = !!data.in_season
  timezone.value = data.timezone || 'Asia/Dubai'
  const settings = data.settings || {}
  form.show_flags = settings.show_flags !== false
  form.show_badge = settings.show_badge !== false
  form.show_decorations = settings.show_decorations !== false
  form.intensity = settings.intensity || 'subtle'
  form.welcome_message = settings.welcome_message || ''
  form.schedule_enabled = !!data.schedule_enabled
  form.season_start = data.season_start || '12-02'
  form.season_end = data.season_end || '12-02'
}

function showNotice(text, isError = false) {
  notice.value = text
  noticeError.value = isError
}

async function load() {
  const res = await api.get('/celebrations/uae-national-day')
  applyAdmin(res?.data?.data)
}

async function run(action, success) {
  busy.value = true
  notice.value = ''
  try {
    const data = await action()
    applyAdmin(data)
    showNotice(success)
  } catch (error) {
    const message = error?.response?.data?.message || 'The celebration could not be updated.'
    showNotice(message, true)
  } finally {
    busy.value = false
  }
}

async function confirmAction(title, text, confirmButtonText) {
  const result = await Swal.fire({
    title,
    text,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText,
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#0b0736',
    reverseButtons: true,
  })
  return !!result.isConfirmed
}

async function onStart() {
  const ok = await confirmAction(
    'Start the celebration?',
    'Everyone currently in the CRM will see it, and so will anyone who signs in while it stays on.',
    'Start for everyone',
  )
  if (!ok) return
  await run(startUaeNationalDay, 'The celebration is active for everyone.')
}

async function onStop() {
  const ok = await confirmAction(
    'Stop the celebration?',
    'Decorative effects will disappear for everyone, including people who are signed in now.',
    'Stop for everyone',
  )
  if (!ok) return
  await run(stopUaeNationalDay, 'The celebration is stopped.')
}

async function onPreview() {
  await run(previewUaeNationalDay, 'Preview is on for you only. Other users are unchanged.')
}

async function onEndPreview() {
  await run(endUaeNationalDayPreview, 'Preview ended.')
}

function settingsPayload(extra = {}) {
  return {
    show_flags: !!form.show_flags,
    show_badge: !!form.show_badge,
    show_decorations: !!form.show_decorations,
    intensity: form.intensity,
    welcome_message: form.welcome_message,
    schedule_enabled: !!form.schedule_enabled,
    season_start: String(form.season_start || '').trim(),
    season_end: String(form.season_end || '').trim(),
    ...extra,
  }
}

async function onSave() {
  if (!manualOverride.value && form.schedule_enabled) {
    const ok = await confirmAction(
      'Save the schedule?',
      'With no manual override, the celebration turns on for everyone when today in Asia/Dubai falls inside these dates.',
      'Save settings',
    )
    if (!ok) return
  }
  await run(
    () => api.put('/celebrations/uae-national-day/settings', settingsPayload()).then((res) => res?.data?.data),
    'Settings saved.',
  )
}

async function onFollowSchedule() {
  const willActivate = !!form.schedule_enabled && inSeason.value
  const text = willActivate
    ? 'Today is inside the scheduled dates, so the celebration will turn on for everyone.'
    : 'Manual start and stop will be cleared. The schedule will decide from now on.'
  const ok = await confirmAction('Follow the schedule?', text, 'Follow schedule')
  if (!ok) return
  await run(
    () => api.put('/celebrations/uae-national-day/settings', settingsPayload({ follow_schedule: true })).then((res) => res?.data?.data),
    'The celebration now follows the schedule.',
  )
}

onMounted(async () => {
  try {
    await load()
  } catch (error) {
    showNotice(error?.response?.data?.message || 'Unable to load celebration settings.', true)
  }
})
</script>

<style scoped>
.nd {
  max-width: 760px;
  margin: 0 auto;
  padding: 1.25rem 1rem 2.5rem;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.nd__header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
}

.nd__eyebrow {
  margin: 0 0 4px;
  font-size: 11px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #6b657f;
}

.nd__title {
  margin: 0;
  font-size: 1.35rem;
  font-weight: 700;
  color: #0b0736;
}

.nd__sub,
.nd__help {
  margin: 6px 0 0;
  color: #4b4568;
  font-size: 13px;
  line-height: 1.45;
}

.nd__status {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  flex: 0 0 auto;
  padding: 6px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  background: #f4f5f8;
  color: #4b4568;
}

.nd__dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #9aa0b4;
}

.nd__status.is-on {
  background: rgba(0, 151, 57, 0.1);
  color: #0b6b32;
}

.nd__status.is-on .nd__dot {
  background: #009739;
}

.nd__status.is-preview {
  background: rgba(201, 162, 39, 0.16);
  color: #7a5b10;
}

.nd__status.is-preview .nd__dot {
  background: #c9a227;
}

.nd__panel {
  padding: 16px;
  border-radius: 14px;
  background: #fff;
  border: 1px solid #e8eaef;
  box-shadow: 0 2px 10px rgba(30, 27, 46, 0.04);
}

.nd__label {
  margin: 0;
  font-size: 14px;
  font-weight: 700;
  color: #0b0736;
}

.nd__actions,
.nd__checks,
.nd__dates {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 12px;
}

.nd__check {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 13px;
  color: #0b0736;
}

.nd__field {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 140px;
  flex: 1 1 160px;
  margin-top: 12px;
  font-size: 12px;
  font-weight: 650;
  color: #4b4568;
}

.nd__notice {
  margin: 0;
  padding: 10px 12px;
  border-radius: 10px;
  background: rgba(0, 151, 57, 0.1);
  color: #0b6b32;
  font-size: 13px;
}

.nd__notice.is-error {
  background: #fff1f1;
  color: #9b1c1c;
}

@media (max-width: 640px) {
  .nd__header {
    flex-direction: column;
  }
}
</style>

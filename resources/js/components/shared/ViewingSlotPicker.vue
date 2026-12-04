<template>
  <div class="vsp">
    <!-- Day -->
    <div class="vsp__label">
      <span>Day <span v-if="required" class="text-danger">*</span></span>
      <button type="button" class="vsp__link" @click="showMonth = !showMonth">
        <i class="ri-calendar-2-line" aria-hidden="true"></i>{{ showMonth ? 'Hide month' : 'Full month' }}
      </button>
    </div>

    <div v-if="showMonth" class="vsp__month">
      <div class="vsp__month-head">
        <button type="button" :disabled="!canGoBack" aria-label="Previous month" @click="shiftMonth(-1)">‹</button>
        <strong>{{ MONTHS_LONG[view.getMonth()] }} {{ view.getFullYear() }}</strong>
        <button type="button" aria-label="Next month" @click="shiftMonth(1)">›</button>
      </div>
      <div class="vsp__grid">
        <span v-for="w in WEEKDAYS" :key="w" class="vsp__wd">{{ w[0] }}</span>
        <span v-for="n in monthLead" :key="`lead-${n}`"></span>
        <button
          v-for="d in monthDays"
          :key="d.iso"
          type="button"
          :disabled="d.disabled"
          :class="{ 'is-on': d.iso === date, 'is-today': d.iso === todayIso }"
          @click="pickDate(d.iso)"
        >{{ d.day }}</button>
      </div>
    </div>

    <div ref="stripEl" class="vsp__days">
      <button
        v-for="d in strip"
        :key="d.iso"
        type="button"
        class="vsp__day"
        :class="{ 'is-on': d.iso === date, 'is-today': d.iso === todayIso, 'is-weekend': d.weekend }"
        @click="pickDate(d.iso)"
      >
        <small>{{ d.top }}</small>
        <strong>{{ d.day }}</strong>
        <em>{{ d.mon }}</em>
      </button>
    </div>

    <!-- Time -->
    <div class="vsp__label">
      <span>Time <span v-if="required" class="text-danger">*</span></span>
      <button v-if="allowCustomTime" type="button" class="vsp__link" @click="customTime = !customTime">
        <i class="ri-time-line" aria-hidden="true"></i>{{ customTime ? 'Use time slots' : 'Other time' }}
      </button>
    </div>
    <div v-if="customTime" class="vsp__custom">
      <input type="time" class="form-control" :value="time" @input="$emit('update:time', $event.target.value)" />
    </div>
    <div v-else class="vsp__slots">
      <template v-for="group in groups" :key="group.name">
        <div class="vsp__group"><span aria-hidden="true">{{ group.icon }}</span> {{ group.name }}</div>
        <div class="vsp__slot-row">
          <button
            v-for="slot in group.slots"
            :key="slot.value"
            type="button"
            class="vsp__slot"
            :class="{ 'is-on': sameTime(slot.value, time) }"
            @click="$emit('update:time', slot.value)"
          >{{ slot.label }}</button>
        </div>
      </template>
    </div>

    <!-- Summary -->
    <div class="vsp__sum" :class="{ 'is-empty': !(date && time) }">
      <template v-if="date && time">
        <span class="vsp__cal" aria-hidden="true"><b>{{ summary.mon }}</b><strong>{{ summary.day }}</strong></span>
        <span>
          <b class="vsp__sum-title">{{ summary.wd }}, {{ summary.day }} {{ summary.mon }} · {{ timeLabel(time) }}</b>
          <span>{{ summary.rel }}<template v-if="note"> · {{ note }}</template></span>
        </span>
      </template>
      <template v-else>{{ date ? 'Now pick a time.' : time ? 'Now pick a day.' : 'Pick a day and a time.' }}</template>
    </div>
  </div>
</template>

<script setup>
// Day strip + month + time slots for viewings. Emits the same values the old inputs did:
// date "YYYY-MM-DD" (v-model:date) and time "HH:MM" (v-model:time).
import { computed, nextTick, ref, watch } from 'vue'

const props = defineProps({
  date: { type: String, default: '' },
  time: { type: String, default: '' },
  /** Earliest pickable day, "YYYY-MM-DD" (defaults to today). Empty string = no limit. */
  min: { type: String, default: null },
  /** [{ value: 'HH:MM', label }]; defaults to 9 AM - 10 PM hourly. */
  slots: { type: Array, default: null },
  /** Show an "Other time" box for times that are not a slot. */
  allowCustomTime: { type: Boolean, default: false },
  required: { type: Boolean, default: true },
  note: { type: String, default: '' },
  stripDays: { type: Number, default: 21 },
})
const emit = defineEmits(['update:date', 'update:time'])

const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
const MONTHS_LONG = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']

const pad = (n) => String(n).padStart(2, '0')
const isoOf = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const parseIso = (iso) => {
  const [y, m, d] = String(iso || '').split('-').map(Number)
  return y && m && d ? new Date(y, m - 1, d) : null
}

const today = new Date()
today.setHours(0, 0, 0, 0)
const todayIso = isoOf(today)
const minIso = computed(() => (props.min === null ? todayIso : props.min))

const timeLabel = (value) => {
  const [h, m] = String(value || '').split(':').map(Number)
  if (Number.isNaN(h)) return value
  const hh = h % 12 || 12
  return `${pad(hh)}:${pad(m || 0)} ${h >= 12 ? 'PM' : 'AM'}`
}
const sameTime = (a, b) => String(a || '').slice(0, 5) === String(b || '').slice(0, 5)

const defaultSlots = Array.from({ length: 14 }, (_, i) => {
  const value = `${pad(9 + i)}:00`
  return { value, label: timeLabel(value) }
})
const slotList = computed(() => (props.slots?.length ? props.slots : defaultSlots))
const groups = computed(() => {
  const hourOf = (s) => Number(String(s.value).split(':')[0])
  return [
    { name: 'Morning', icon: '☀', slots: slotList.value.filter((s) => hourOf(s) < 12) },
    { name: 'Afternoon', icon: '🌤', slots: slotList.value.filter((s) => hourOf(s) >= 12 && hourOf(s) < 17) },
    { name: 'Evening', icon: '🌙', slots: slotList.value.filter((s) => hourOf(s) >= 17) },
  ].filter((g) => g.slots.length)
})

// A time that is not one of the slots opens the "Other time" box so it is not lost.
const customTime = ref(false)
watch(() => props.time, (value) => {
  if (props.allowCustomTime && value && !slotList.value.some((s) => sameTime(s.value, value))) customTime.value = true
}, { immediate: true })

const strip = computed(() => {
  const start = parseIso(minIso.value) && parseIso(minIso.value) > today ? parseIso(minIso.value) : today
  return Array.from({ length: props.stripDays }, (_, i) => {
    const d = new Date(start)
    d.setDate(start.getDate() + i)
    const iso = isoOf(d)
    return {
      iso,
      day: d.getDate(),
      mon: MONTHS[d.getMonth()],
      top: iso === todayIso ? 'Today' : (d - today) === 86400000 ? 'Tmrw' : WEEKDAYS[d.getDay()],
      weekend: d.getDay() === 5 || d.getDay() === 6,
    }
  })
})

const showMonth = ref(false)
const view = ref(new Date(today.getFullYear(), today.getMonth(), 1))
const canGoBack = computed(() => {
  const min = parseIso(minIso.value)
  if (!min) return true
  return view.value > new Date(min.getFullYear(), min.getMonth(), 1)
})
const shiftMonth = (step) => {
  view.value = new Date(view.value.getFullYear(), view.value.getMonth() + step, 1)
}
const monthLead = computed(() => new Date(view.value.getFullYear(), view.value.getMonth(), 1).getDay())
const monthDays = computed(() => {
  const y = view.value.getFullYear()
  const m = view.value.getMonth()
  const count = new Date(y, m + 1, 0).getDate()
  return Array.from({ length: count }, (_, i) => {
    const iso = isoOf(new Date(y, m, i + 1))
    return { iso, day: i + 1, disabled: Boolean(minIso.value) && iso < minIso.value }
  })
})

const stripEl = ref(null)
const pickDate = (iso) => {
  emit('update:date', iso)
  const d = parseIso(iso)
  if (d) view.value = new Date(d.getFullYear(), d.getMonth(), 1)
  nextTick(() => stripEl.value?.querySelector('.vsp__day.is-on')?.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' }))
}
watch(() => props.date, (iso) => {
  const d = parseIso(iso)
  if (d) {
    view.value = new Date(d.getFullYear(), d.getMonth(), 1)
    // A date outside the strip (e.g. editing a far-off viewing) opens the month.
    if (!strip.value.some((s) => s.iso === iso)) showMonth.value = true
  }
}, { immediate: true })

const summary = computed(() => {
  const d = parseIso(props.date)
  if (!d) return { wd: '', day: '', mon: '', rel: '' }
  const diff = Math.round((d - today) / 86400000)
  const rel = diff === 0 ? 'Today' : diff === 1 ? 'Tomorrow' : diff > 1 ? `In ${diff} days` : diff === -1 ? 'Yesterday' : `${-diff} days ago`
  return { wd: WEEKDAYS[d.getDay()], day: d.getDate(), mon: MONTHS[d.getMonth()], rel }
})
</script>

<style scoped>
.vsp { --vsp: var(--color-primary, #733e87); font-family: inherit; }
.vsp__label { display: flex; align-items: center; justify-content: space-between; margin: 4px 0 8px; font-size: 13px; font-weight: 700; color: #4b4458; }
.vsp__link { display: inline-flex; align-items: center; gap: 4px; border: 0; background: none; padding: 0; color: var(--vsp); font: inherit; font-size: 12.5px; cursor: pointer; }
.vsp__days { display: flex; gap: 8px; overflow-x: auto; padding: 4px 2px 10px; scroll-snap-type: x mandatory; scrollbar-width: none; }
.vsp__days::-webkit-scrollbar { display: none; }
.vsp__day { position: relative; flex: none; width: 56px; padding: 7px 0 9px; border: 1px solid #ebe6f0; border-radius: 16px; background: #fff; color: #1c1730; text-align: center; cursor: pointer; scroll-snap-align: start; transition: transform 0.15s ease, border-color 0.2s ease, background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease; }
.vsp__day:hover { transform: translateY(-2px); border-color: var(--vsp); }
.vsp__day small { display: block; font-size: 10px; font-weight: 700; color: #8a8494; text-transform: uppercase; letter-spacing: 0.05em; }
.vsp__day strong { display: block; font-size: 19px; line-height: 1.15; }
.vsp__day em { display: block; font-size: 10px; font-style: normal; font-weight: 700; color: #8a8494; }
.vsp__day.is-weekend small { color: #b45309; }
.vsp__day.is-today::after { content: ""; position: absolute; left: 50%; bottom: 4px; width: 5px; height: 5px; margin-left: -2.5px; border-radius: 50%; background: #d4a72c; }
.vsp__day.is-on { transform: translateY(-2px); border-color: transparent; background: linear-gradient(160deg, #8b5cf6, var(--vsp)); color: #fff; box-shadow: 0 10px 20px -10px rgba(115, 62, 135, 0.8); }
.vsp__day.is-on small, .vsp__day.is-on em { color: #f3e5f8; }
.vsp__month { margin-bottom: 10px; padding: 10px; border: 1px solid #ebe6f0; border-radius: 18px; animation: vspDrop 0.3s cubic-bezier(0.3, 1.3, 0.5, 1); }
.vsp__month-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; font-weight: 800; }
.vsp__month-head button { width: 30px; height: 30px; border: 0; border-radius: 50%; background: #f6f0f9; color: #1c1730; cursor: pointer; }
.vsp__month-head button:disabled { opacity: 0.35; cursor: not-allowed; }
.vsp__grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; text-align: center; }
.vsp__wd { padding: 2px 0; font-size: 10.5px; font-weight: 700; color: #8a8494; }
.vsp__grid button { aspect-ratio: 1; border: 0; border-radius: 10px; background: none; color: #1c1730; font-weight: 600; cursor: pointer; }
.vsp__grid button:hover:not(:disabled) { background: #f6f0f9; }
.vsp__grid button:disabled { color: #cbd5e1; cursor: not-allowed; }
.vsp__grid button.is-today { box-shadow: inset 0 0 0 2px #d4a72c; }
.vsp__grid button.is-on { background: var(--vsp); color: #fff; }
.vsp__group { display: flex; align-items: center; gap: 6px; margin: 10px 0 6px; font-size: 11px !important; line-height: 1.2; font-weight: 700; color: #8a8494; text-transform: uppercase; letter-spacing: 0.08em; }
.vsp__group span { font-size: 12px; }
.vsp__slot-row { display: flex; flex-wrap: wrap; gap: 6px; }
.vsp__slot { padding: 7px 12px; border: 1px solid #ebe6f0; border-radius: 999px; background: #fff; color: #1c1730; font-size: 12.5px; font-weight: 700; cursor: pointer; transition: transform 0.15s ease, background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease; }
.vsp__slot:hover { transform: translateY(-1px); border-color: var(--vsp); }
.vsp__slot.is-on { background: var(--vsp); border-color: var(--vsp); color: #fff; animation: vspPop 0.35s cubic-bezier(0.3, 1.6, 0.5, 1); }
.vsp__custom .form-control { border-radius: 12px; }
.vsp__sum { display: flex; align-items: center; gap: 12px; min-height: 56px; margin: 14px 0 4px; padding: 10px 12px; border: 1px dashed #93c5fd; border-radius: 16px; background: #eff6ff; color: #1d4ed8; font-size: 12.5px; }
.vsp__sum.is-empty { border-color: #ebe6f0; background: #f6f0f9; color: #8a8494; font-size: 13px; }
.vsp__sum-title { display: block; font-size: 14px; color: #1e3a8a; }
.vsp__cal { width: 36px; flex: none; overflow: hidden; border-radius: 8px; background: #fff; box-shadow: 0 5px 10px -6px rgba(30, 20, 60, 0.45); text-align: center; line-height: 1; }
.vsp__cal b { display: block; padding: 3px 0 2px; background: linear-gradient(135deg, #60a5fa, #2563eb); color: #fff; font-size: 8px; letter-spacing: 0.08em; text-transform: uppercase; }
.vsp__cal strong { display: block; padding: 3px 0 4px; font-size: 14px; color: #1c1730; }
@keyframes vspDrop { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }
@keyframes vspPop { from { transform: scale(0.85); } to { transform: none; } }
@media (prefers-reduced-motion: reduce) {
  .vsp__month, .vsp__slot.is-on { animation: none; }
  .vsp__day, .vsp__slot { transition: none; }
}
</style>

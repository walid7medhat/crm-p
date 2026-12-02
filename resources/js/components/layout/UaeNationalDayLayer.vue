<template>
  <Teleport to="#app #app">
    <div
      v-if="showDecorations"
      class="uae-nd-bg"
      :class="'uae-nd-bg--' + intensity"
      data-celebration="uae-national-day-bg"
      aria-hidden="true"
    >
      <div class="uae-nd__glow" />
      <div class="uae-nd__hero">
        <div class="uae-nd__hero-flag">
          <span class="uae-nd__hero-hoist" />
          <span class="uae-nd__hero-stripes">
            <i /><i /><i />
          </span>
          <span class="uae-nd__hero-shine" />
        </div>
      </div>
      <div class="uae-nd__skyline" />
    </div>
  </Teleport>

  <Teleport to="body">
    <div
      v-if="showStage"
      class="uae-nd"
      :class="'uae-nd--' + intensity"
      data-celebration="uae-national-day"
      aria-hidden="true"
    >
      <template v-if="showDecorations">
        <span
          v-for="item in fireworks"
          :key="'f-' + item.id"
          class="uae-nd__burst"
          :style="item.style"
        />
        <span
          v-for="item in confetti"
          :key="'c-' + item.id"
          class="uae-nd__bit"
          :style="item.style"
        />
        <span
          v-for="item in ribbons"
          :key="'r-' + item.id"
          class="uae-nd__ribbon"
          :style="item.style"
        />
      </template>

      <template v-if="showFlags">
        <span
          v-for="flag in flags"
          :key="'g-' + flag.id"
          class="uae-nd__flag"
          :class="'is-' + flag.size"
          :style="flag.style"
        />
      </template>
    </div>
  </Teleport>

  <Teleport to="body">
    <div v-if="showWelcome" class="uae-nd-welcome" role="status">
      <span class="uae-nd-welcome__flag" aria-hidden="true" />
      <p class="uae-nd-welcome__text">{{ welcomeText }}</p>
      <button type="button" class="uae-nd-welcome__close" @click="dismissWelcome">
        Close
      </button>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { useUaeNationalDay } from '@/composables/useUaeNationalDay'

const INTENSITY = {
  subtle: { flags: 6, confetti: 0, ribbons: 0, fireworks: 0, duration: 18 },
  normal: { flags: 8, confetti: 6, ribbons: 2, fireworks: 0, duration: 16 },
  festive: { flags: 12, confetti: 10, ribbons: 4, fireworks: 3, duration: 14 },
}

const BURST_COLORS = ['#ce1126', '#009739', '#f4d35e', '#ffffff', '#ff7aa2', '#7dcea0']
const BIT_COLORS = ['#ce1126', '#009739', '#ffffff', '#1a1a1a', '#e0b33a', '#f6e7a4', '#ff8fab']

const { active, settings, revision } = useUaeNationalDay()
const welcomeDismissed = ref(false)
let welcomeTimer = null

const intensity = computed(() => settings.value?.intensity || 'normal')
const profile = computed(() => INTENSITY[intensity.value] || INTENSITY.normal)
const showFlags = computed(() => active.value && settings.value?.show_flags !== false)
const showDecorations = computed(() => active.value && settings.value?.show_decorations !== false)
const showStage = computed(() => showFlags.value || showDecorations.value)
const welcomeText = computed(() => (settings.value?.welcome_message || '').trim())
const welcomeKey = computed(() => `uae_nd_welcome:${revision.value || 'on'}`)

function readDismissed() {
  try {
    return sessionStorage.getItem(welcomeKey.value) === '1'
  } catch {
    return false
  }
}

const showWelcome = computed(
  () => active.value && welcomeText.value !== '' && !welcomeDismissed.value,
)

function dismissWelcome() {
  welcomeDismissed.value = true
  try {
    sessionStorage.setItem(welcomeKey.value, '1')
  } catch {
    /* private mode */
  }
}

function clearWelcomeTimer() {
  if (welcomeTimer) {
    clearTimeout(welcomeTimer)
    welcomeTimer = null
  }
}

watch(welcomeKey, () => {
  welcomeDismissed.value = readDismissed()
}, { immediate: true })

watch(showWelcome, (on) => {
  clearWelcomeTimer()
  if (!on) return
  welcomeTimer = setTimeout(dismissWelcome, 9000)
})

let modalObserver = null

function syncOverModal() {
  if (typeof document === 'undefined') return
  const over = !!document.querySelector('.modal.show')
  document.documentElement.classList.toggle('uae-nd-over-modal', over)
  const stage = document.querySelector('.uae-nd')
  if (stage) stage.style.zIndex = over ? '12230' : ''
}

function watchModalNode(node) {
  if (!modalObserver || node?.nodeType !== 1 || !node.classList?.contains('modal')) return
  modalObserver.observe(node, { attributes: true, attributeFilter: ['class'] })
}

function stopModalWatch() {
  modalObserver?.disconnect()
  modalObserver = null
  if (typeof document !== 'undefined') {
    document.documentElement.classList.remove('uae-nd-over-modal')
    const stage = document.querySelector('.uae-nd')
    if (stage) stage.style.zIndex = ''
  }
}

function watchModals() {
  if (modalObserver || typeof document === 'undefined') return
  modalObserver = new MutationObserver((records) => {
    for (const record of records) {
      if (record.type !== 'childList') continue
      record.addedNodes.forEach(watchModalNode)
    }
    syncOverModal()
  })
  modalObserver.observe(document.body, { childList: true })
  document.body.querySelectorAll(':scope > .modal').forEach(watchModalNode)
  syncOverModal()
}

watch(showStage, (on) => {
  if (on) watchModals()
  else stopModalWatch()
}, { immediate: true })

function scatter(count, step) {
  return Array.from({ length: count }, (_, i) => {
    const left = 2 + ((i * step) % 96)
    const delay = -((i * 0.85) % 12)
    return { i, left, delay }
  })
}

const flags = computed(() => {
  if (!showFlags.value) return []
  const { flags: count, duration } = profile.value
  return scatter(count, 17).map(({ i, left, delay }) => {
    const size = i % 7 === 0 ? 'lg' : i % 3 === 0 ? 'md' : 'sm'
    const drift = (i % 2 === 0 ? 1 : -1) * (28 + (i % 5) * 14)
    return {
      id: i,
      size,
      style: {
        left: `${left}%`,
        '--uae-delay': `${delay}s`,
        '--uae-duration': `${duration + (i % 5) * 1.7}s`,
        '--uae-drift': `${drift}px`,
        '--uae-rot': `${(i % 2 === 0 ? -18 : 14) + (i % 4) * 6}deg`,
      },
    }
  })
})

const confetti = computed(() => {
  if (!showDecorations.value) return []
  return scatter(profile.value.confetti, 11).map(({ i, left, delay }) => ({
    id: i,
    style: {
      left: `${(left + 3) % 98}%`,
      background: BIT_COLORS[i % BIT_COLORS.length],
      '--uae-delay': `${delay * 0.7}s`,
      '--uae-duration': `${7 + (i % 6) * 0.8}s`,
      '--uae-drift': `${(i % 2 === 0 ? 20 : -26) + (i % 4) * 8}px`,
      '--uae-rot': `${(i * 47) % 360}deg`,
      width: `${5 + (i % 3) * 2}px`,
      height: `${9 + (i % 4) * 3}px`,
    },
  }))
})

const ribbons = computed(() => {
  if (!showDecorations.value) return []
  return scatter(profile.value.ribbons, 23).map(({ i, left, delay }) => ({
    id: i,
    style: {
      left: `${(left + 8) % 94}%`,
      '--uae-delay': `${delay}s`,
      '--uae-duration': `${11 + (i % 4) * 2}s`,
      '--uae-drift': `${(i % 2 === 0 ? 36 : -30)}px`,
      background: i % 2 === 0
        ? 'linear-gradient(180deg, #ce1126, #ffffff 45%, #009739)'
        : 'linear-gradient(180deg, #009739, #ffffff 40%, #1a1a1a)',
    },
  }))
})

const fireworks = computed(() => {
  if (!showDecorations.value) return []
  const spots = [
    ['8%', '12%'], ['88%', '10%'], ['18%', '28%'], ['78%', '24%'],
    ['6%', '58%'], ['92%', '52%'], ['50%', '8%'], ['72%', '70%'],
  ]
  return spots.slice(0, profile.value.fireworks).map(([left, top], i) => ({
    id: i,
    style: {
      left,
      top,
      '--c': BURST_COLORS[i % BURST_COLORS.length],
      '--uae-delay': `${(i * 0.45) % 3}s`,
    },
  }))
})

onUnmounted(() => {
  clearWelcomeTimer()
  stopModalWatch()
})
</script>

<style scoped>
.uae-nd {
  --uae-flag-art: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 6'%3E%3Crect width='3' height='6' fill='%23FF0000'/%3E%3Crect x='3' width='9' height='2' fill='%23009739'/%3E%3Crect x='3' y='2' width='9' height='2' fill='%23fff'/%3E%3Crect x='3' y='4' width='9' height='2' fill='%23000'/%3E%3C/svg%3E");
  position: fixed;
  inset: 0;
  z-index: 6;
  pointer-events: none;
  overflow: hidden;
  contain: paint;
}

.uae-nd-bg {
  position: fixed;
  inset: 0;
  z-index: 0;
  pointer-events: none;
  overflow: hidden;
}

.uae-nd-bg--subtle { --uae-hero: 0.1; --uae-sky: 0.22; }
.uae-nd-bg--normal { --uae-hero: 0.14; --uae-sky: 0.28; }
.uae-nd-bg--festive { --uae-hero: 0.2; --uae-sky: 0.34; }

.uae-nd--subtle { --uae-flag: 0.9; }
.uae-nd--normal { --uae-flag: 1; }
.uae-nd--festive { --uae-flag: 1; }

/* Cards sit in a perspective context, which would otherwise paint under this layer.
   Lifting that list keeps card text clear while the flag stays in the gaps. */
:global(html.uae-national-day-on .tasks-list),
:global(html.uae-national-day-on .crm-dashboard-home) {
  position: relative;
  z-index: 1;
}

/* Listing cards and the create-listing form. Lead and deal lists stay on the rule above. */
:global(html.uae-national-day-on .property-listing-card),
:global(html.uae-national-day-on .ml-card),
:global(html.uae-national-day-on .property-form-page) {
  position: relative;
  z-index: 1;
}

/* Search menus open out of this bar. It has to sit above the cards or they cover every popup. */
:global(html.uae-national-day-on .top-search-toolbar) {
  position: relative;
  z-index: 5;
}

/* Marketing board, calendar, bookings, and analytics. */
:global(html.uae-national-day-on .mk-page) {
  position: relative;
  z-index: 1;
}

/* Phone scroll areas trap card z-index, so the whole page content sits above the flag. */
@media (max-width: 768px) {
  :global(html.uae-national-day-on #app main.dashboard-main) {
    position: relative;
    z-index: 1;
  }

  /* The centered page title sits under the badge. Hide it only while the event is on. */
  :global(html.uae-national-day-on .kanban-mob-lead-select-wrap--title) {
    visibility: hidden;
  }
}

.uae-nd__glow {
  position: absolute;
  inset: 0;
  background:
    radial-gradient(ellipse at 50% 46%, rgba(255, 255, 255, 0.2), transparent 42%),
    radial-gradient(ellipse at 12% 8%, rgba(206, 17, 38, 0.16), transparent 28%),
    radial-gradient(ellipse at 88% 12%, rgba(0, 151, 57, 0.16), transparent 30%),
    radial-gradient(ellipse at 70% 80%, rgba(224, 179, 58, 0.14), transparent 26%);
}

.uae-nd__hero {
  position: absolute;
  left: 50%;
  top: 44%;
  width: min(70vw, 820px);
  aspect-ratio: 1.9 / 1;
  transform: translate(-50%, -50%);
  opacity: var(--uae-hero, 0.22);
  -webkit-mask-image: radial-gradient(ellipse at 50% 46%, #000 46%, transparent 78%);
  mask-image: radial-gradient(ellipse at 50% 46%, #000 46%, transparent 78%);
}

.uae-nd--festive .uae-nd__hero {
  width: min(86vw, 1040px);
}

.uae-nd__hero-flag {
  position: relative;
  display: flex;
  width: 100%;
  height: 100%;
  overflow: hidden;
  border-radius: 8px;
  box-shadow: 0 0 0 2px rgba(224, 179, 58, 0.28);
  animation: uae-wave 9s ease-in-out infinite;
  transform-origin: 50% 60%;
}

.uae-nd__hero-hoist {
  width: 25%;
  background: #ff0000;
}

.uae-nd__hero-stripes {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.uae-nd__hero-stripes i {
  flex: 1;
}

.uae-nd__hero-stripes i:nth-child(1) { background: #009739; }
.uae-nd__hero-stripes i:nth-child(2) { background: #ffffff; }
.uae-nd__hero-stripes i:nth-child(3) { background: #000000; }

.uae-nd__hero-shine {
  position: absolute;
  inset: 0;
  background: linear-gradient(115deg, transparent 36%, rgba(255, 255, 255, 0.12) 50%, transparent 64%);
}

.uae-nd__skyline {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: min(24vh, 210px);
  opacity: var(--uae-sky, 0.6);
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 180' preserveAspectRatio='none'%3E%3Cpath fill='%23c6a15a' d='M0 180V130h28V88h22v42h34V40h8l18 28 18-28h8v90h30V96h24v34h40V34h28v96h18v-70l22-24 22 24v70h26v-40h40v40h22V52h30v78h36V100h20V48l16-20 16 20v52h24v30h48V78h26v52h34V110h22V70h40v40h70V96h80v84H0z'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-size: 100% 100%;
}

.uae-nd__flag {
  position: absolute;
  top: -14vh;
  width: 36px;
  height: 18px;
  border-radius: 1px;
  opacity: var(--uae-flag, 0.95);
  background: var(--uae-flag-art) center / 100% 100% no-repeat;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.28);
  animation: uae-fall var(--uae-duration, 16s) var(--uae-delay, 0s) linear infinite;
}

.uae-nd__flag.is-md { width: 54px; height: 27px; }
.uae-nd__flag.is-lg { width: 78px; height: 39px; }

.uae-nd__bit {
  position: absolute;
  top: -8vh;
  border-radius: 1px;
  opacity: 0.9;
  animation: uae-fall var(--uae-duration, 8s) var(--uae-delay, 0s) linear infinite;
}

.uae-nd__ribbon {
  position: absolute;
  top: -12vh;
  width: 10px;
  height: 46px;
  border-radius: 8px;
  opacity: 0.88;
  animation: uae-fall var(--uae-duration, 12s) var(--uae-delay, 0s) linear infinite;
}

.uae-nd__burst {
  position: absolute;
  width: 5px;
  height: 5px;
  margin: -2px 0 0 -2px;
  border-radius: 50%;
  background: var(--c, #f4d35e);
  box-shadow:
    0 -28px 0 0 var(--c),
    20px -20px 0 0 var(--c),
    28px 0 0 0 var(--c),
    0 26px 0 0 var(--c),
    -28px 0 0 0 var(--c),
    -20px -20px 0 0 var(--c);
  animation: uae-burst 2.8s var(--uae-delay, 0s) ease-out infinite;
}

@keyframes uae-wave {
  0%, 100% { transform: rotate(-6deg); }
  50% { transform: rotate(5deg); }
}

@keyframes uae-fall {
  0% {
    transform: translate3d(0, 0, 0) rotate(var(--uae-rot, 0deg));
    opacity: 0;
  }
  8% { opacity: 1; }
  100% {
    transform: translate3d(var(--uae-drift, 24px), 118vh, 0) rotate(calc(var(--uae-rot, 0deg) + 80deg));
    opacity: 0.15;
  }
}

@keyframes uae-burst {
  0% { transform: scale(0.25); opacity: 0; }
  10% { transform: scale(1); opacity: 1; }
  42% { transform: scale(1.2); opacity: 0.95; }
  100% { transform: scale(1.5); opacity: 0; }
}

:global(html.uae-nd-over-modal .uae-nd) {
  z-index: 12230 !important;
}

:global(html.uae-nd-paused) .uae-nd,
:global(html.uae-nd-paused) .uae-nd * {
  animation-play-state: paused !important;
}

@media (max-width: 768px) {
  .uae-nd__hero {
    width: min(104vw, 560px);
    top: 42%;
  }

  .uae-nd__flag.is-lg { width: 58px; height: 29px; }
}

@media (prefers-reduced-motion: reduce) {
  .uae-nd__flag,
  .uae-nd__bit,
  .uae-nd__ribbon,
  .uae-nd__burst,
  .uae-nd__hero-shine {
    animation: none;
    display: none;
  }

  .uae-nd__hero-flag {
    animation: none;
    transform: rotate(-6deg);
  }
}

.uae-nd-welcome {
  --uae-flag-art: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 6'%3E%3Crect width='3' height='6' fill='%23FF0000'/%3E%3Crect x='3' width='9' height='2' fill='%23009739'/%3E%3Crect x='3' y='2' width='9' height='2' fill='%23fff'/%3E%3Crect x='3' y='4' width='9' height='2' fill='%23000'/%3E%3C/svg%3E");
  position: fixed;
  top: 74px;
  left: 50%;
  z-index: 90;
  display: flex;
  align-items: center;
  gap: 10px;
  width: min(420px, calc(100vw - 28px));
  margin: 0;
  padding: 12px 12px 12px 14px;
  border-radius: 16px;
  border: 1px solid rgba(224, 179, 58, 0.75);
  background:
    linear-gradient(90deg, rgba(206, 17, 38, 0.12), transparent 18%),
    linear-gradient(#fff, #fff);
  box-shadow: 0 16px 40px rgba(11, 7, 54, 0.2);
  transform: translateX(-50%);
  pointer-events: auto;
}

.uae-nd-welcome__flag {
  flex: 0 0 auto;
  width: 34px;
  height: 17px;
  border-radius: 2px;
  background: var(--uae-flag-art) center / 100% 100% no-repeat;
  box-shadow: 0 0 0 1px rgba(11, 7, 54, 0.2);
}

.uae-nd-welcome__text {
  flex: 1 1 auto;
  min-width: 0;
  margin: 0;
  color: #0b0736;
  font-size: 15px;
  font-weight: 700;
  line-height: 1.3;
}

.uae-nd-welcome__close {
  flex: 0 0 auto;
  border: 0;
  background: transparent;
  color: #4b4568;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}

@media (max-width: 768px) {
  .uae-nd-welcome {
    top: auto;
    bottom: calc(128px + env(safe-area-inset-bottom, 0px));
  }
}
</style>

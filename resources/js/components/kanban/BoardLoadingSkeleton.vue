<template>
  <!--
    Desktop loading placeholder for the leads and deals boards: same shape as the finished
    board (head bar, 252px stage columns, stage-coloured headers, cards laid out like the real
    ones), with one light sweep across it. Mobile keeps KanbanBoardSkeleton.vue.
    Self-contained styles: it also renders as an async loadingComponent before a board chunk loads.
  -->
  <div class="bls" :class="`bls--${view}`" role="status" aria-live="polite" :aria-label="label">
    <div v-if="showHead" class="bls-head" aria-hidden="true">
      <div class="bls-bar">
        <span v-for="n in headPills" :key="'pill-' + n" class="bls-pill" />
      </div>
      <div class="bls-switch"><i /><i /></div>
    </div>

    <div v-if="view === 'list'" class="bls-list" aria-hidden="true">
      <div class="bls-list__head">
        <i v-for="n in 5" :key="'lh-' + n" />
      </div>
      <div v-for="(row, i) in listRows" :key="'row-' + i" class="bls-list__row">
        <div class="bls-r">
          <span class="bls-av bls-av--md" />
          <span class="bls-l bls-l--title" :style="{ width: row.name + '%' }" />
        </div>
        <div class="bls-r">
          <span class="bls-dot" :style="{ background: row.dot }" />
          <span class="bls-l" style="width: 60%" />
        </div>
        <span class="bls-l" :style="{ width: row.mid + '%' }" />
        <span class="bls-l" style="width: 55%" />
        <div class="bls-r">
          <span class="bls-av bls-av--sm" />
          <span class="bls-l" style="width: 50%" />
        </div>
      </div>
    </div>

    <div v-else class="bls-cols" aria-hidden="true">
      <div v-for="(col, ci) in shownColumns" :key="'col-' + ci" class="bls-col">
        <div class="bls-col__head" :style="headStyle(col)">
          <span class="bls-col__dot" />
          <span v-if="col.title" class="bls-col__title">{{ col.title }}</span>
          <span v-else class="bls-col__bar" />
          <span class="bls-col__count" />
        </div>
        <div class="bls-col__body">
          <div
            v-for="k in cards"
            :key="'card-' + ci + '-' + k"
            class="bls-card"
            :style="{ animationDelay: ((k - 1) % 4) * 0.1 + 's' }"
          >
            <div class="bls-r">
              <span class="bls-l bls-l--title" :style="{ width: width(ci + k) + '%' }" />
              <span v-if="variant === 'deal'" class="bls-chip" />
            </div>
            <span class="bls-l" :style="{ width: width(ci + k + 3) - 18 + '%' }" />
            <span class="bls-l bls-l--thin" :style="{ width: width(ci + k + 5) - 8 + '%' }" />
            <span class="bls-sep" />
            <div class="bls-r">
              <span class="bls-l bls-l--thin" style="width: 38%" />
              <span class="bls-l bls-l--thin" style="width: 30%" />
            </div>
            <span class="bls-sep" />
            <div class="bls-r">
              <span class="bls-av" />
              <span class="bls-l" style="width: 44%" />
              <span class="bls-l bls-l--thin bls-push" style="width: 16%" />
              <span class="bls-sq" />
            </div>
          </div>
        </div>
      </div>
    </div>

    <span class="bls-sweep" aria-hidden="true" />
    <span class="bls-sr">{{ label }}…</span>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  label: { type: String, default: 'Loading' },
  // A number of columns, or [{ title, color, solid }] remembered from the last visit.
  // `solid` (hex) wins over `color`, which may be a CSS gradient (deal stage shells).
  columns: { type: [Number, Array], default: 6 },
  cards: { type: Number, default: 4 },
  /** 'deal' adds the price chip beside the card title. */
  variant: { type: String, default: 'lead' },
  view: { type: String, default: 'kanban' },
  /** Head bar (stat pills + Kanban/List switch) — off when the board already shows its own. */
  showHead: { type: Boolean, default: false },
  headPills: { type: Number, default: 4 },
})

const NEUTRAL = ['#c9c4d3', '#d3cfdb', '#cdc8d6', '#d6d2de', '#cbc6d4', '#d1ccd9']
const WIDTHS = [78, 64, 86, 70, 58, 82, 74, 66]

const shownColumns = computed(() =>
  Array.isArray(props.columns) && props.columns.length
    ? props.columns
    : Array.from({ length: Number(props.columns) || 6 }, (_, i) => ({ title: '', solid: NEUTRAL[i % NEUTRAL.length] })),
)

const listRows = computed(() => {
  const cols = shownColumns.value
  return Array.from({ length: 9 }, (_, i) => {
    const col = cols[i % cols.length] || {}
    return {
      name: WIDTHS[i % 8] - 10,
      mid: WIDTHS[(i + 2) % 8] - 20,
      dot: hexOf(col) || NEUTRAL[i % NEUTRAL.length],
    }
  })
})

function width(i) {
  return WIDTHS[i % WIDTHS.length]
}

function hexOf(col) {
  const raw = String(col?.solid || col?.color || '').trim()
  return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(raw) ? raw : ''
}

function rgbOf(hex) {
  const raw = hex.replace('#', '')
  const full = raw.length === 3 ? raw.split('').map((c) => c + c).join('') : raw
  return [0, 2, 4].map((i) => parseInt(full.slice(i, i + 2), 16))
}

/** Same rule as the real stage header: stage colour at 92%, dark or white text by lightness. */
function headStyle(col) {
  const hex = hexOf(col)
  if (!hex) {
    const css = String(col?.color || '').trim()
    return { background: css || '#d6d2de', color: '#1c1730' }
  }
  const [r, g, b] = rgbOf(hex)
  const light = (0.299 * r + 0.587 * g + 0.114 * b) / 255 > 0.62
  return { background: `rgba(${r}, ${g}, ${b}, 0.92)`, color: light ? '#1c1730' : '#ffffff' }
}
</script>

<style scoped>
.bls {
  position: relative;
  width: max-content;
  min-width: 100%;
  min-height: calc(100dvh - 240px);
  padding: 0 2px 12px;
  overflow: hidden;
  font-family: Montserrat, Inter, system-ui, sans-serif;
}

.bls--list {
  width: 100%;
}

/* Head bar */
.bls-head {
  display: flex;
  align-items: center;
  gap: 12px;
  height: 60px;
  padding: 0 8px 10px;
}

.bls-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 50px;
  padding: 0 12px;
  border: 1px solid rgba(226, 224, 236, 0.9);
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.82);
}

.bls-pill {
  position: relative;
  width: 96px;
  height: 32px;
  border-radius: 999px;
  border: 1px solid #eceaf1;
  background: #fff;
  animation: bls-pulse 1.6s ease-in-out infinite;
}

.bls-pill::after {
  content: '';
  position: absolute;
  left: 12px;
  top: 12px;
  width: 56px;
  height: 8px;
  border-radius: 999px;
  background: #ece9f0;
}

.bls-switch {
  display: flex;
  gap: 4px;
  margin-left: auto;
  padding: 4px;
  border-radius: 999px;
  border: 1px solid rgba(226, 232, 240, 0.9);
  background: rgba(255, 255, 255, 0.92);
}

.bls-switch i {
  width: 34px;
  height: 34px;
  border-radius: 999px;
  background: #efedf2;
}

.bls-switch i:first-child {
  background: rgba(var(--color-primary-rgb, 115, 62, 135), 0.35);
}

/* Kanban */
.bls-cols {
  display: flex;
  gap: 14px;
}

.bls-col {
  display: flex;
  flex-direction: column;
  flex: 0 0 252px;
  width: 252px;
  height: calc(100dvh - 240px);
  min-height: 420px;
  border-radius: 18px;
  overflow: hidden;
}

.bls-col__head {
  display: flex;
  align-items: center;
  gap: 8px;
  min-height: 36px;
  padding: 7px 12px;
  border-radius: 18px 18px 0 0;
}

.bls-col__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
  background: currentColor;
  opacity: 0.9;
}

.bls-col__title {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  font-size: 13px;
  font-weight: 600;
  letter-spacing: -0.01em;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.bls-col__bar {
  flex: 0 0 46%;
  height: 9px;
  border-radius: 999px;
  background: currentColor;
  opacity: 0.3;
}

.bls-col__count {
  width: 26px;
  height: 8px;
  margin-left: auto;
  border-radius: 999px;
  background: currentColor;
  opacity: 0.35;
}

.bls-col__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 10px;
  padding: 8px;
  overflow: hidden;
  border-radius: 0 0 18px 18px;
  background: rgba(255, 255, 255, 0.62);
}

.bls-card {
  display: flex;
  flex-direction: column;
  gap: 7px;
  flex-shrink: 0;
  margin: 0 2px;
  padding: 13px 13px 11px;
  border: 1px solid #ececec;
  border-radius: 12px;
  background: #fff;
  animation: bls-pulse 1.6s ease-in-out infinite;
}

/* Shared bits */
.bls-r {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}

.bls-l {
  display: block;
  height: 8px;
  border-radius: 999px;
  background: #eeecf1;
}

.bls-l--title {
  height: 10px;
  background: #e4e1e8;
}

.bls-l--thin {
  height: 6px;
}

.bls-push {
  margin-left: auto;
}

.bls-chip {
  flex: none;
  width: 46px;
  height: 16px;
  border-radius: 6px;
  background: #f2f1f4;
}

.bls-sep {
  display: block;
  height: 1px;
  margin: 2px 0;
  background: #f2f2f2;
}

.bls-av {
  flex: none;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #ebe8ee;
}

.bls-av--md {
  width: 28px;
  height: 28px;
}

.bls-av--sm {
  width: 20px;
  height: 20px;
}

.bls-sq {
  flex: none;
  width: 18px;
  height: 18px;
  border-radius: 5px;
  background: #ebe8ee;
}

.bls-dot {
  flex: none;
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

/* List */
.bls-list {
  overflow: hidden;
  border: 1px solid #ececf0;
  border-radius: 14px;
  background: #fff;
}

.bls-list__head,
.bls-list__row {
  display: grid;
  grid-template-columns: 2.2fr 1.4fr 1.2fr 1fr 1fr;
  align-items: center;
  gap: 16px;
  padding: 12px 16px;
}

.bls-list__head {
  background: #faf9fb;
  border-bottom: 1px solid #f0eef3;
}

.bls-list__head i {
  width: 60%;
  height: 8px;
  border-radius: 999px;
  background: #e4e1e8;
}

.bls-list__row {
  border-bottom: 1px solid #f4f3f6;
  animation: bls-pulse 1.6s ease-in-out infinite;
}

.bls-list__row:nth-child(odd) {
  animation-delay: 0.12s;
}

/* One light sweep across the whole board, so every block shimmers in step. */
.bls-sweep {
  position: absolute;
  inset: 0;
  pointer-events: none;
  background: linear-gradient(100deg, transparent 30%, rgba(255, 255, 255, 0.75) 50%, transparent 70%);
  background-size: 220% 100%;
  mix-blend-mode: soft-light;
  animation: bls-sweep 1.6s ease-in-out infinite;
}

.bls-sr {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
}

@keyframes bls-sweep {
  0% { background-position: 120% 0; }
  100% { background-position: -120% 0; }
}

@keyframes bls-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.72; }
}

@media (prefers-reduced-motion: reduce) {
  .bls-sweep,
  .bls-card,
  .bls-pill,
  .bls-list__row {
    animation: none;
  }
}
</style>

<style>
/* Dark theme (unscoped: the theme attribute sits on the root element). */
[data-theme='dark'] .bls-card,
[data-theme='dark'] .bls-list,
[data-theme='dark'] .bls-bar,
[data-theme='dark'] .bls-pill {
  background: #1e293b;
  border-color: #334155;
}

[data-theme='dark'] .bls-col__body {
  background: rgba(15, 23, 42, 0.55);
}

[data-theme='dark'] .bls-l,
[data-theme='dark'] .bls-av,
[data-theme='dark'] .bls-sq,
[data-theme='dark'] .bls-chip {
  background: #334155;
}
</style>

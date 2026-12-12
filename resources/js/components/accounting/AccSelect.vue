<template>
  <div class="accs" :class="{ 'accs--open': open, 'accs--disabled': disabled, 'accs--set': hasValue }">
    <button
      :id="id"
      ref="trigger"
      type="button"
      class="accs__trigger"
      :disabled="disabled"
      aria-haspopup="listbox"
      :aria-expanded="open"
      :title="selectedLabel"
      @click="toggle"
      @keydown.down.prevent="openMenu"
      @keydown.up.prevent="openMenu"
    >
      <i v-if="icon" :class="['accs__icon', icon]"></i>
      <span class="accs__value" :class="{ 'accs__value--ph': !selected }">{{ selectedLabel }}</span>
      <i class="ri-arrow-down-s-line accs__caret"></i>
    </button>

    <Teleport to="body">
      <div
        v-if="open"
        ref="menu"
        class="accs__menu"
        :style="menuStyle"
        role="listbox"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter.prevent="pickActive"
        @keydown.esc.prevent.stop="close(true)"
        @keydown.tab="close(false)"
      >
        <div class="accs__search">
          <i class="ri-search-line"></i>
          <input
            ref="search"
            v-model="q"
            type="text"
            :placeholder="searchPlaceholder"
            autocomplete="off"
            @input="active = 0"
          >
          <button v-if="q" type="button" class="accs__clear" aria-label="Clear search" @click="q = ''; $refs.search.focus()">
            <i class="ri-close-line"></i>
          </button>
        </div>
        <ul ref="list" class="accs__list">
          <li
            v-for="(o, i) in filtered"
            :key="String(o.value)"
            role="option"
            :aria-selected="same(o.value, modelValue)"
            :class="['accs__opt', { 'accs__opt--on': same(o.value, modelValue), 'accs__opt--active': i === active, 'accs__opt--empty': o.value === null || o.value === '' }]"
            @mouseenter="active = i"
            @mousedown.prevent="pick(o)"
          >
            <span class="accs__opt-text">
              <span class="accs__opt-label">{{ o.label }}</span>
              <small v-if="o.hint">{{ o.hint }}</small>
            </span>
            <i v-if="same(o.value, modelValue)" class="ri-check-line accs__tick"></i>
          </li>
          <li v-if="!filtered.length" class="accs__none">No match for “{{ q }}”</li>
        </ul>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
/**
 * Searchable select for the Accountant pages. options: [{ value, label, hint? }].
 * The menu is teleported to <body> (fixed position) so it is never clipped by a modal
 * or a scrolling table, and sits above the entry modal (z-index 50000).
 */
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
  modelValue: { type: [String, Number, null], default: null },
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: 'Select…' },
  searchPlaceholder: { type: String, default: 'Search…' },
  icon: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
  id: { type: String, default: undefined },
});
const emit = defineEmits(['update:modelValue', 'change']);

const open = ref(false);
const q = ref('');
const active = ref(0);
const trigger = ref(null);
const menu = ref(null);
const search = ref(null);
const list = ref(null);
const menuStyle = ref({});

const same = (a, b) => (a === null || a === undefined || a === '' ? b === null || b === undefined || b === '' : String(a) === String(b));
const selected = computed(() => props.options.find((o) => same(o.value, props.modelValue)) || null);
const selectedLabel = computed(() => selected.value?.label ?? props.placeholder);
const hasValue = computed(() => !(props.modelValue === null || props.modelValue === undefined || props.modelValue === ''));

const norm = (s) => String(s ?? '').toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '');
const filtered = computed(() => {
  const term = norm(q.value).trim();
  if (!term) return props.options;
  const words = term.split(/\s+/);
  return props.options.filter((o) => {
    const hay = norm(`${o.label} ${o.hint ?? ''}`);
    return words.every((w) => hay.includes(w));
  });
});

function place() {
  const el = trigger.value;
  if (!el) return;
  const r = el.getBoundingClientRect();
  const width = Math.max(r.width, 220);
  const left = Math.min(r.left, window.innerWidth - width - 8);
  const below = window.innerHeight - r.bottom;
  const maxH = 320;
  const up = below < Math.min(maxH, 200) && r.top > below;
  menuStyle.value = {
    left: `${Math.max(8, left)}px`,
    width: `${width}px`,
    ...(up ? { bottom: `${window.innerHeight - r.top + 4}px` } : { top: `${r.bottom + 4}px` }),
    maxHeight: `${Math.min(maxH, (up ? r.top : below) - 12)}px`,
  };
}

function openMenu() {
  if (props.disabled || open.value) return;
  q.value = '';
  active.value = Math.max(0, props.options.findIndex((o) => same(o.value, props.modelValue)));
  place();
  open.value = true;
  nextTick(() => {
    search.value?.focus();
    scrollActive();
  });
}
function close(refocus) {
  open.value = false;
  if (refocus) trigger.value?.focus();
}
const toggle = () => (open.value ? close(false) : openMenu());

function pick(o) {
  const changed = !same(o.value, props.modelValue);
  emit('update:modelValue', o.value);
  close(true);
  if (changed) nextTick(() => emit('change', o.value));
}
function pickActive() {
  const o = filtered.value[active.value];
  if (o) pick(o);
}
function move(d) {
  const n = filtered.value.length;
  if (!n) return;
  active.value = (active.value + d + n) % n;
  scrollActive();
}
function scrollActive() {
  nextTick(() => list.value?.children[active.value]?.scrollIntoView({ block: 'nearest' }));
}

function onDocDown(e) {
  if (!open.value) return;
  if (trigger.value?.contains(e.target) || menu.value?.contains(e.target)) return;
  close(false);
}
function onReflow(e) {
  if (!open.value) return;
  if (e?.type === 'scroll' && menu.value?.contains(e.target)) return;
  place();
}

watch(open, (v) => {
  const m = v ? 'addEventListener' : 'removeEventListener';
  document[m]('mousedown', onDocDown, true);
  window[m]('resize', onReflow);
  window[m]('scroll', onReflow, true);
});
onBeforeUnmount(() => {
  document.removeEventListener('mousedown', onDocDown, true);
  window.removeEventListener('resize', onReflow);
  window.removeEventListener('scroll', onReflow, true);
});
</script>

<style>
.accs { position: relative; display: inline-flex; min-width: 0; max-width: 100%; }
.accs__trigger {
  display: inline-flex; align-items: center; gap: 8px; width: 100%; min-height: 36px; padding: 0 10px 0 12px;
  border: 1px solid var(--color-primary-border, #e7dcec); border-radius: 10px; background: var(--color-surface, #fff);
  color: var(--color-text-primary, #1e1b2e); font-size: 13px; font-weight: 500; text-align: start; cursor: pointer;
  transition: border-color .15s, box-shadow .15s, background .15s;
}
.accs__trigger:hover:not(:disabled) { border-color: rgba(115, 62, 135, 0.45); background: #fdfbfe; }
.accs__trigger:focus-visible, .accs--open .accs__trigger { outline: none; border-color: var(--color-primary, #733E87); box-shadow: 0 0 0 3px rgba(115, 62, 135, 0.16); }
.accs__trigger:disabled { opacity: .6; cursor: default; background: #f6f4f8; }
.accs__icon { color: var(--color-primary, #733E87); font-size: 15px; }
.accs__value { flex: 1 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.accs__value--ph { color: var(--color-text-muted, #8b8798); }
.accs--set .accs__value { color: var(--color-primary-ink, #3f2148); font-weight: 600; }
.accs__caret { color: var(--color-text-muted, #8b8798); font-size: 17px; transition: transform .18s; }
.accs--open .accs__caret { transform: rotate(180deg); color: var(--color-primary, #733E87); }

.accs__menu {
  position: fixed; z-index: 50100; display: flex; flex-direction: column; overflow: hidden;
  background: #fff; border: 1px solid #e7dcec; border-radius: 12px;
  box-shadow: 0 18px 40px rgba(40, 20, 50, 0.16), 0 2px 6px rgba(40, 20, 50, 0.06);
  font-size: 13px; color: #1e1b2e; animation: accs-in .12s ease-out;
}
@keyframes accs-in { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
.accs__search { display: flex; align-items: center; gap: 6px; padding: 8px 10px; border-bottom: 1px solid #f0e8f3; color: #8b8798; }
.accs__search input { flex: 1; min-width: 0; border: 0; outline: 0; background: none; font-size: 13px; color: #1e1b2e; padding: 4px 0; min-height: 0; box-shadow: none; }
.accs__clear { border: 0; background: #f3edf6; color: #733E87; width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; cursor: pointer; padding: 0; }
.accs__list { list-style: none; margin: 0; padding: 6px; overflow-y: auto; scrollbar-width: thin; scrollbar-color: rgba(115, 62, 135, 0.3) transparent; }
.accs__list::-webkit-scrollbar { width: 6px; }
.accs__list::-webkit-scrollbar-thumb { background: rgba(115, 62, 135, 0.28); border-radius: 999px; }
.accs__opt { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 8px; cursor: pointer; line-height: 1.3; }
.accs__opt-text { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.accs__opt-label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.accs__opt small { color: #8b8798; font-size: 11.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.accs__opt--empty .accs__opt-label { color: #8b8798; }
.accs__opt--active { background: #f7f2f8; }
.accs__opt--on { color: #733E87; font-weight: 700; }
.accs__tick { color: #733E87; font-size: 16px; }
.accs__none { padding: 14px 10px; text-align: center; color: #8b8798; font-size: 12.5px; }
@media (max-width: 560px) { .accs__search input { font-size: 16px; } }
@media (prefers-reduced-motion: reduce) { .accs__menu { animation: none; } .accs__caret { transition: none; } }
</style>

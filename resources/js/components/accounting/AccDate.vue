<template>
  <div class="accd" :class="{ 'accd--set': !!modelValue, 'accd--disabled': disabled }">
    <button :id="id" type="button" class="accd__trigger" :disabled="disabled" :title="title || placeholder" @click="open">
      <i class="ri-calendar-2-line accd__icon"></i>
      <span class="accd__value" :class="{ 'accd__value--ph': !modelValue }">{{ text }}</span>
    </button>
    <button v-if="clearable && modelValue && !disabled" type="button" class="accd__clear" :aria-label="'Clear ' + (title || placeholder)" @click="set('')">
      <i class="ri-close-line"></i>
    </button>

    <!-- The app's calendar (same one as the deal stage forms). -->
    <DateTimePicker
      :show="show"
      :model-value="pickerDate"
      date-only
      dob-layout
      :block-future-dates="false"
      @update:show="show = $event"
      @apply="onApply"
      @cancel="show = false"
    />
  </div>
</template>

<script setup>
/** Date field for the Accountant pages: v-model is 'YYYY-MM-DD' or ''. */
import { computed, nextTick, ref } from 'vue'
import DateTimePicker from '@/components/kanban/shared/DateTimePicker.vue'
import { parseToDate, toDateOnlyApiString } from '@/composables/useAdvancedDateModel'

const props = defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'Select date' },
  title: { type: String, default: '' },
  clearable: { type: Boolean, default: true },
  disabled: { type: Boolean, default: false },
  id: { type: String, default: undefined },
})
const emit = defineEmits(['update:modelValue', 'change'])

const show = ref(false)
const pickerDate = computed(() => parseToDate(props.modelValue) || new Date())
const text = computed(() => {
  const d = parseToDate(props.modelValue)
  return d ? d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : props.placeholder
})

function open() {
  if (!props.disabled) show.value = true
}
function set(v) {
  if ((v || '') === (props.modelValue || '')) return
  emit('update:modelValue', v)
  nextTick(() => emit('change', v))
}
function onApply(date) {
  show.value = false
  if (date instanceof Date && !Number.isNaN(date.getTime())) set(toDateOnlyApiString(date))
}
</script>

<style>
.accd { position: relative; display: inline-flex; align-items: center; min-width: 0; max-width: 100%; }
.accd__trigger {
  display: inline-flex; align-items: center; gap: 8px; width: 100%; min-height: 36px; padding: 0 30px 0 12px;
  border: 1px solid var(--color-primary-border, #e7dcec); border-radius: 10px; background: var(--color-surface, #fff);
  color: var(--color-text-primary, #1e1b2e); font-size: 13px; font-weight: 500; text-align: start; cursor: pointer;
  transition: border-color .15s, box-shadow .15s, background .15s; white-space: nowrap;
}
.accd__trigger:hover:not(:disabled) { border-color: rgba(115, 62, 135, 0.45); background: #fdfbfe; }
.accd__trigger:focus-visible { outline: none; border-color: var(--color-primary, #733E87); box-shadow: 0 0 0 3px rgba(115, 62, 135, 0.16); }
.accd__trigger:disabled { opacity: .6; cursor: default; background: #f6f4f8; }
.accd__icon { color: var(--color-primary, #733E87); font-size: 15px; }
.accd__value { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; }
.accd__value--ph { color: var(--color-text-muted, #8b8798); }
.accd--set .accd__value { color: var(--color-primary-ink, #3f2148); font-weight: 600; }
.accd__clear {
  position: absolute; inset-inline-end: 7px; top: 50%; transform: translateY(-50%);
  width: 20px; height: 20px; border-radius: 50%; border: 0; padding: 0; display: grid; place-items: center;
  background: #f3edf6; color: #733E87; cursor: pointer; font-size: 13px;
}
.accd__clear:hover { background: #e9dcef; }
</style>

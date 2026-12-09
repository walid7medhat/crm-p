<template>
  <Teleport to="body">
    <transition name="mqm-fade">
      <div v-if="modelValue" class="mqm-backdrop" role="dialog" aria-modal="true" aria-label="Scan QR" @click.self="close">
        <div class="mqm-panel">
          <button type="button" class="mqm-close" aria-label="Close" @click="close">
            <iconify-icon icon="lucide:x" />
          </button>
          <p class="mqm-title">Scan QR</p>
          <p class="mqm-sub">Clients scan it to see your details and save your number.</p>
          <MyQrCard />
        </div>
      </div>
    </transition>
  </Teleport>
</template>

<script setup>
import { onBeforeUnmount, watch } from 'vue'
import MyQrCard from './MyQrCard.vue'

const props = defineProps({ modelValue: { type: Boolean, default: false } })
const emit = defineEmits(['update:modelValue'])

function close() {
  emit('update:modelValue', false)
}

function onKey(e) {
  if (e.key === 'Escape') close()
}

watch(
  () => props.modelValue,
  (open) => {
    if (open) document.addEventListener('keydown', onKey)
    else document.removeEventListener('keydown', onKey)
  }
)

onBeforeUnmount(() => document.removeEventListener('keydown', onKey))
</script>

<style scoped>
.mqm-backdrop { position: fixed; inset: 0; z-index: 20000; display: grid; place-items: center; padding: 16px; background: rgba(11, 7, 54, .55); backdrop-filter: blur(4px); overflow-y: auto; }
.mqm-panel { position: relative; width: 100%; max-width: 400px; background: #fff; border-radius: 24px; padding: 22px 18px 20px; box-shadow: 0 30px 60px -30px rgba(0, 0, 0, .5); max-height: calc(100dvh - 32px); overflow-y: auto; }
.mqm-close { position: absolute; top: 12px; right: 12px; width: 40px; height: 40px; border-radius: 50%; border: 0; background: #f3f0f6; color: #3f2148; display: grid; place-items: center; cursor: pointer; font-size: 18px; }
.mqm-title { margin: 0; font-weight: 800; font-size: 18px; color: #171717; }
.mqm-sub { margin: 2px 44px 16px 0; font-size: 13px; color: #6b6380; }
.mqm-fade-enter-active, .mqm-fade-leave-active { transition: opacity .2s; }
.mqm-fade-enter-from, .mqm-fade-leave-to { opacity: 0; }
@media (prefers-reduced-motion: reduce) { .mqm-fade-enter-active, .mqm-fade-leave-active { transition: none; } }
</style>

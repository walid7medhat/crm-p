<template>
  <button
    v-if="available"
    type="button"
    class="op-entry"
    aria-label="Activity Update"
    @click="openPulse"
  >
    <iconify-icon icon="lucide:activity" aria-hidden="true" />
    <span class="op-entry__label">Updates</span>
    <span v-if="pendingCount > 0" class="op-entry__badge">{{ badge }}</span>
  </button>
</template>

<script setup>
import { computed } from 'vue'
import { openPulse, useOwnerPulse } from '@/composables/useOwnerPulse.js'

const { available, pendingCount } = useOwnerPulse()
const badge = computed(() => (pendingCount.value > 99 ? '99+' : String(pendingCount.value)))
</script>

<style scoped>
.op-entry {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 34px;
  min-width: 34px;
  padding: 0 8px;
  border: 1px solid var(--color-border, #e8e6ee);
  border-radius: 999px;
  background: var(--color-surface, #fff);
  color: var(--color-primary, #733e87);
  box-shadow: none;
  flex-shrink: 0;
}

.op-entry iconify-icon {
  font-size: 16px;
}

.op-entry__label {
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.01em;
  line-height: 1;
}

/* Same corner badge as the notification bell */
.op-entry__badge {
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 15px;
  height: 15px;
  padding: 0 4px;
  border: 2px solid #fff;
  border-radius: 999px;
  background: #ef4444;
  color: #fff;
  font-size: 9px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

@media (max-width: 767px) {
  .op-entry {
    width: 34px;
    padding: 0;
  }

  .op-entry__label {
    display: none;
  }
}
</style>

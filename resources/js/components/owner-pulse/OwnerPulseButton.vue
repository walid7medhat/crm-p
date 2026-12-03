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

.op-entry__badge {
  min-width: 16px;
  height: 16px;
  padding: 0 4px;
  border-radius: 999px;
  background: var(--color-primary, #733e87);
  color: var(--color-on-primary, #fff);
  font-size: 10px;
  font-weight: 700;
  line-height: 16px;
  text-align: center;
}

@media (max-width: 767px) {
  .op-entry {
    width: 34px;
    padding: 0;
  }

  .op-entry__label {
    display: none;
  }

  .op-entry__badge {
    position: absolute;
    top: -4px;
    right: -4px;
  }
}
</style>

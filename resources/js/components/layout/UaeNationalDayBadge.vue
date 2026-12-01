<template>
  <div
    v-if="badgeVisible"
    class="uae-badge"
    role="status"
    aria-label="Eid Al Etihad, 2 December"
  >
    <img
      class="uae-badge__mark"
      :src="mark"
      alt=""
      aria-hidden="true"
    >
  </div>
</template>

<script setup>
import { useUaeNationalDay } from '@/composables/useUaeNationalDay'

const { badgeVisible } = useUaeNationalDay()
const mark = '/assets/images/celebrations/eid-al-etihad-55.png'
</script>

<style scoped>
.uae-badge {
  display: inline-flex;
  align-items: center;
  flex: 0 0 auto;
  height: 36px;
  padding: 0;
  border-radius: 10px;
  overflow: hidden;
  background: #7a3410;
  box-shadow:
    0 0 0 1px rgba(212, 168, 74, 0.72),
    0 8px 16px rgba(90, 36, 8, 0.16);
}

.uae-badge__mark {
  display: block;
  height: 100%;
  width: auto;
  max-width: none;
  object-fit: cover;
  object-position: center;
}

@media (max-width: 768px) {
  .uae-badge {
    height: 30px;
    border-radius: 8px;
  }
}

@media (max-width: 420px) {
  .uae-badge {
    height: 26px;
    border-radius: 7px;
  }
}
</style>

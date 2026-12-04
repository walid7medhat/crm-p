<template>
  <div class="lcs" :class="mobile ? 'lcs--mobile' : 'lcs--desktop'" aria-hidden="true">
    <div class="lcs__photo lcs__bone"></div>
    <div class="lcs__body">
      <div class="lcs__bone lcs__line" style="width: 72%"></div>
      <div class="lcs__bone lcs__line lcs__line--price" style="width: 46%"></div>
      <div class="lcs__bone lcs__line" style="width: 60%"></div>
      <div class="lcs__chips">
        <span class="lcs__bone"></span>
        <span class="lcs__bone"></span>
        <span v-if="!mobile" class="lcs__bone"></span>
      </div>
      <div v-if="!mobile" class="lcs__agent">
        <span class="lcs__bone"></span>
        <div class="lcs__bone lcs__line"></div>
      </div>
    </div>
  </div>
</template>

<script setup>
// Grey placeholder in the shape of a listing card, shown while results load.
// The shimmer only moves a transform, so it costs nothing on the main thread.
defineProps({
  mobile: { type: Boolean, default: false },
})
</script>

<style scoped>
.lcs {
  background: #fff;
  border: 1px solid #ebe4f2;
  border-radius: 18px;
  overflow: hidden;
}
.lcs--mobile {
  display: flex;
  gap: 12px;
  padding: 10px;
  margin-bottom: 12px;
}
.lcs--mobile .lcs__photo {
  width: 108px;
  height: 132px;
  flex: 0 0 108px;
  border-radius: 14px;
}
.lcs--mobile .lcs__body {
  flex: 1;
  padding-top: 4px;
}
.lcs--desktop .lcs__photo {
  height: 196px;
  border-radius: 0;
}
.lcs--desktop .lcs__body {
  padding: 16px 16px 18px;
}
.lcs__bone {
  position: relative;
  overflow: hidden;
  background: #eeeaf2;
}
.lcs__bone::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.75), transparent);
  transform: translateX(-100%);
  animation: lcsShimmer 1.3s ease-in-out infinite;
  will-change: transform;
}
.lcs__line {
  height: 12px;
  border-radius: 6px;
  margin-bottom: 10px;
}
.lcs__line--price {
  height: 16px;
}
.lcs__chips {
  display: flex;
  gap: 6px;
  margin-top: 14px;
}
.lcs__chips span {
  width: 54px;
  height: 18px;
  border-radius: 999px;
}
.lcs__agent {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 14px;
}
.lcs__agent span {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  flex: none;
}
.lcs__agent .lcs__line {
  width: 40%;
  margin: 0;
}
@keyframes lcsShimmer {
  to { transform: translateX(100%); }
}
@media (prefers-reduced-motion: reduce) {
  .lcs__bone::after { animation: none; }
}
</style>

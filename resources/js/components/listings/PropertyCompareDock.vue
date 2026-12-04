<template>
  <Teleport to="body">
    <div v-if="visible" ref="dockEl" class="property-compare-dock" :class="{ 'is-empty': !selected.length }" role="region" aria-label="Selected listings">
      <div class="property-compare-dock__main">
        <div class="property-compare-dock__count">
          <strong ref="countEl">{{ selected.length }}</strong>
          <span>/ {{ maxCompare }}</span>
        </div>
        <span class="property-compare-dock__tip">{{ phoneTip }}</span>
        <p class="property-compare-dock__hint" :class="{ 'is-notice': notice }">
          {{ notice || marketHint }}
        </p>
        <div class="property-compare-dock__actions">
          <button type="button" class="property-compare-dock__cancel" @click="cancelCompare">Cancel</button>
          <button ref="goEl" type="button" class="property-compare-dock__go" :disabled="selected.length < 2" @click="openResults">
            Compare<span class="property-compare-dock__go-now"> Now</span>
          </button>
        </div>
      </div>
      <TransitionGroup v-if="selected.length" tag="ul" name="compare-pick" class="property-compare-dock__picks">
        <li v-for="item in selected" :key="item.id" :data-id="item.id" :class="{ 'is-landing': landingIds.includes(item.id) }">
          <img v-if="item.image" :src="item.image" alt="" />
          <span>{{ item.title }}</span>
          <button type="button" class="property-compare-dock__remove" :aria-label="`Remove ${item.title}`" @click="removeListing(item.id)">×</button>
        </li>
      </TransitionGroup>
    </div>
    <PropertyCompareResults />
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import PropertyCompareResults from '@/pages/listings/property-compare.vue'
import { canUsePropertyCompare, listingPurpose, usePropertyCompareSelection } from '@/composables/propertyCompareSelection'
import { findListingCardImage, flyToCompare, restartClass } from '@/utils/listingFx'

const route = useRoute()
const {
  compareMode,
  selected,
  resultOpen,
  notice,
  maxCompare,
  removeListing,
  openResults,
  cancelCompare,
  startPropertyCompare,
} = usePropertyCompareSelection()

const visible = computed(() => canUsePropertyCompare() && (compareMode.value || selected.value.length > 0 || resultOpen.value))

const marketHint = computed(() => {
  const market = selected.value.map(listingPurpose).find(Boolean)
  if (market === 'sale') return 'For sale only. Add other sale listings.'
  if (market === 'rent') return 'For rent only. Add other rent listings.'
  return 'Sale with sale, or rent with rent. Up to 3 active units.'
})

// Phone pill label (the full hint is shown on wider screens).
const phoneTip = computed(() => {
  const n = selected.value.length
  if (!n) return 'Tap to pick'
  if (n === 1) return 'Pick 1 more'
  return `${n} selected`
})

watch(visible, (on) => {
  document.body.classList.toggle('property-compare-active', on)
}, { immediate: true })

// Feedback: a new pick's photo flies from its card into the dock, the count bumps,
// "Compare Now" lights up when it becomes available, and the dock shakes on a warning.
const dockEl = ref(null)
const countEl = ref(null)
const goEl = ref(null)
const landingIds = ref([])

watch(selected, async (now, before) => {
  const beforeIds = new Set((before || []).map((item) => item.id))
  const added = now.filter((item) => !beforeIds.has(item.id))
  const becameReady = now.length >= 2 && (before?.length ?? 0) < 2
  if (!added.length && !becameReady) {
    if (now.length !== (before?.length ?? 0)) restartClass(countEl.value, 'is-bump')
    return
  }
  const flights = added.map((item) => ({ item, from: findListingCardImage(item.id) }))
  landingIds.value = flights.filter((f) => f.from && f.item.image).map((f) => f.item.id)
  await nextTick()
  await Promise.all(flights.map(async ({ item, from }) => {
    const slot = dockEl.value?.querySelector(`.property-compare-dock__picks li[data-id="${item.id}"]`)
    if (from && item.image && slot) await flyToCompare(from, slot.querySelector('img') || slot)
    landingIds.value = landingIds.value.filter((id) => id !== item.id)
    restartClass(slot, 'is-landed')
  }))
  restartClass(countEl.value, 'is-bump')
  if (becameReady) restartClass(goEl.value, 'is-ready')
})

watch(notice, (message) => {
  if (message) restartClass(dockEl.value, 'is-shake')
})

watch(() => route.fullPath, () => {
  try {
    if (sessionStorage.getItem('open_property_compare') === '1') {
      sessionStorage.removeItem('open_property_compare')
      startPropertyCompare()
    }
  } catch {
    /* ignore */
  }
}, { immediate: true })

onBeforeUnmount(() => {
  document.body.classList.remove('property-compare-active')
})
</script>

<style>
.property-compare-dock {
  position: fixed;
  z-index: 1100;
  left: 50%;
  bottom: calc(5.4rem + env(safe-area-inset-bottom, 0px));
  transform: translateX(-50%);
  width: min(880px, calc(100% - 1.5rem));
  padding: 0.7rem 0.75rem 0.7rem 0.85rem;
  border-radius: 18px;
  background: var(--bg-card, #fff);
  color: var(--text-primary, #0f172a);
  border: 1px solid color-mix(in srgb, var(--color-primary, #6d28d9) 16%, #e2e8f0);
  box-shadow: 0 16px 40px color-mix(in srgb, #0f172a 16%, transparent);
}
@media (min-width: 992px) {
  .property-compare-dock {
    bottom: 1.25rem;
  }
}
.property-compare-dock__main {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}
.property-compare-dock__count {
  display: inline-flex;
  align-items: baseline;
  gap: 0.15rem;
  flex: 0 0 auto;
  padding: 0.35rem 0.7rem;
  border-radius: 999px;
  background: color-mix(in srgb, var(--color-primary, #6d28d9) 12%, #fff);
  color: var(--color-primary, #6d28d9);
  line-height: 1;
}
.property-compare-dock__count strong {
  font-size: 1.05rem;
  font-weight: 750;
}
.property-compare-dock__count span {
  font-size: 0.85rem;
  font-weight: 650;
  opacity: 0.75;
}
.property-compare-dock__hint {
  flex: 1;
  min-width: 0;
  margin: 0;
  color: var(--text-secondary, #64748b);
  font-size: 0.95rem;
  line-height: 1.35;
  white-space: nowrap;
}
.property-compare-dock__hint.is-notice {
  color: #b45309;
  font-weight: 650;
}
.property-compare-dock__actions {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex: 0 0 auto;
}
.property-compare-dock__cancel,
.property-compare-dock__go,
.property-compare-dock__remove {
  font: inherit;
  cursor: pointer;
}
.property-compare-dock__cancel {
  border: 0;
  background: transparent;
  color: var(--text-secondary, #64748b);
  padding: 0.45rem 0.7rem;
  border-radius: 999px;
  font-size: 0.95rem;
  font-weight: 650;
}
.property-compare-dock__cancel:hover {
  color: var(--text-primary, #0f172a);
  background: color-mix(in srgb, var(--text-secondary, #64748b) 10%, transparent);
}
.property-compare-dock__go {
  border: 0;
  border-radius: 999px;
  padding: 0.62rem 1.15rem;
  background: var(--color-primary, #6d28d9);
  color: #fff;
  font-size: 0.98rem;
  font-weight: 700;
}
.property-compare-dock__go:disabled {
  background: color-mix(in srgb, var(--color-primary, #6d28d9) 28%, #fff);
  color: color-mix(in srgb, var(--color-primary, #6d28d9) 55%, #fff);
  cursor: not-allowed;
}
.property-compare-dock__picks {
  list-style: none;
  display: flex;
  gap: 0.45rem;
  margin: 0.65rem 0 0;
  padding: 0.65rem 0 0;
  border-top: 1px solid var(--border-color, #e2e8f0);
}
.property-compare-dock__picks li {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.28rem 0.35rem 0.28rem 0.28rem;
  border-radius: 999px;
  background: color-mix(in srgb, var(--color-primary, #6d28d9) 8%, #fff);
}
.property-compare-dock__picks img {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  object-fit: cover;
  flex: 0 0 auto;
}
.property-compare-dock__picks span {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 0.9rem;
  font-weight: 650;
}
.property-compare-dock__remove {
  width: 1.4rem;
  height: 1.4rem;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--text-secondary, #64748b);
  font-size: 1.05rem;
  line-height: 1;
  flex: 0 0 auto;
}
.property-compare-dock__remove:hover {
  background: #fff;
  color: var(--text-primary, #0f172a);
}
@media (max-width: 1024px) {
  .property-compare-dock {
    width: min(720px, calc(100% - 1.25rem));
  }
  .property-compare-dock__hint {
    white-space: normal;
  }
}
@media (max-width: 767px) {
  .property-compare-dock {
    width: calc(100% - 1rem);
    bottom: calc(4.75rem + env(safe-area-inset-bottom, 0px));
    padding: 0.65rem 0.7rem;
  }
  .property-compare-dock__main {
    flex-wrap: wrap;
    gap: 0.55rem;
  }
  .property-compare-dock__hint {
    order: 3;
    flex-basis: 100%;
  }
  .property-compare-dock__actions {
    margin-left: auto;
  }
  .property-compare-dock__go,
  .property-compare-dock__cancel {
    min-height: 2.25rem;
  }
  .property-compare-dock__picks {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
  .property-compare-dock__picks li {
    flex: 0 0 auto;
    max-width: 16rem;
  }
}
body.property-compare-active {
  padding-bottom: 8.5rem;
}
@media (max-width: 767px) {
  body.property-compare-active {
    padding-bottom: 13rem;
  }
}
.property-compare-mark {
  position: absolute;
  left: 50%;
  bottom: 0.75rem;
  z-index: 4;
  transform: translateX(-50%);
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.38rem 0.85rem 0.38rem 0.4rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.96);
  color: #1e1b4b;
  font-size: 0.95rem;
  font-weight: 700;
  line-height: 1;
  white-space: nowrap;
  border: 1px solid rgba(255, 255, 255, 0.9);
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.18);
  pointer-events: none;
}
.property-compare-mark__box {
  width: 1.15rem;
  height: 1.15rem;
  border-radius: 50%;
  border: 2px solid var(--color-primary, #6d28d9);
  background: #fff;
  display: grid;
  place-items: center;
  flex: 0 0 auto;
}
.property-compare-mark.is-on {
  background: var(--color-primary, #6d28d9);
  color: #fff;
  border-color: transparent;
}
.property-compare-mark.is-on .property-compare-mark__box {
  border-color: #fff;
  background: #fff;
}
.property-compare-mark.is-on .property-compare-mark__box::after {
  content: "";
  width: 0.28rem;
  height: 0.5rem;
  margin-top: -0.12rem;
  border: solid var(--color-primary, #6d28d9);
  border-width: 0 2px 2px 0;
  transform: rotate(45deg);
}
.property-listing-card.is-compare-selected .property-card,
.ml-card.is-compare-selected {
  outline: 2px solid var(--color-primary, #6d28d9);
  outline-offset: 2px;
}
.is-compare-armed {
  cursor: pointer;
}
/* Feedback animations (transform/opacity only) */
.property-compare-mark.is-on .property-compare-mark__box {
  animation: compareStamp 0.35s cubic-bezier(0.3, 1.6, 0.5, 1);
}
.property-compare-dock__picks li.is-landing img {
  opacity: 0;
}
.property-compare-dock__picks li.is-landed img {
  animation: compareLand 0.4s cubic-bezier(0.3, 1.6, 0.5, 1);
}
.property-compare-dock__count strong {
  display: inline-block;
}
.property-compare-dock__count strong.is-bump {
  animation: compareBump 0.4s cubic-bezier(0.3, 1.6, 0.5, 1);
}
.property-compare-dock__go {
  position: relative;
  overflow: hidden;
}
.property-compare-dock__go.is-ready {
  animation: compareReady 1.2s ease-out;
}
.property-compare-dock__go.is-ready::after {
  content: "";
  position: absolute;
  top: 0;
  bottom: 0;
  left: -40%;
  width: 35%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.7), transparent);
  transform: skewX(-20deg);
  animation: compareShine 0.9s ease-out 0.1s both;
}
.property-compare-dock.is-shake {
  animation: compareShake 0.45s;
}
.compare-pick-leave-active {
  transition: transform 0.25s ease-in, opacity 0.25s ease-in;
}
.compare-pick-leave-to {
  transform: scale(0.6);
  opacity: 0;
}
@keyframes compareStamp { 0% { transform: scale(0) rotate(-30deg); } 100% { transform: scale(1) rotate(0); } }
@keyframes compareLand { 0% { transform: scale(1.5); } 100% { transform: scale(1); } }
@keyframes compareBump { 0% { transform: scale(1); } 40% { transform: scale(1.6); } 100% { transform: scale(1); } }
@keyframes compareReady { 0% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--color-primary, #6d28d9) 55%, transparent); } 100% { box-shadow: 0 0 0 14px color-mix(in srgb, var(--color-primary, #6d28d9) 0%, transparent); } }
@keyframes compareShine { from { transform: skewX(-20deg) translateX(0); } to { transform: skewX(-20deg) translateX(460%); } }
@keyframes compareShake {
  0%, 100% { transform: translateX(-50%); }
  20% { transform: translateX(calc(-50% - 8px)); }
  40% { transform: translateX(calc(-50% + 7px)); }
  60% { transform: translateX(calc(-50% - 5px)); }
  80% { transform: translateX(calc(-50% + 3px)); }
}
@media (prefers-reduced-motion: reduce) {
  .property-compare-mark.is-on .property-compare-mark__box,
  .property-compare-dock__picks li.is-landed img,
  .property-compare-dock__count strong.is-bump,
  .property-compare-dock__go.is-ready,
  .property-compare-dock__go.is-ready::after,
  .property-compare-dock.is-shake {
    animation: none;
  }
}
.ml-card__image-wrap {
  position: relative;
}
.property-compare-dock__tip {
  display: none;
}
/* Phones: the dock is a compact floating pill. Photos of the picks sit on the
   left; tap a card again to remove it. Warnings show as a bubble above. */
@media (max-width: 767px) {
  .property-compare-dock {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    width: auto;
    max-width: calc(100% - 1rem);
    padding: 0.35rem 0.4rem 0.35rem 0.45rem;
    border: 0;
    border-radius: 999px;
    background: var(--color-primary, #733e87);
    color: #fff;
    box-shadow: 0 10px 26px color-mix(in srgb, var(--color-primary, #733e87) 45%, transparent);
  }
  .property-compare-dock.is-empty {
    padding-left: 0.9rem;
  }
  .property-compare-dock__picks {
    order: -1;
    flex: 0 0 auto;
    margin: 0;
    padding: 0;
    border: 0;
    gap: 0;
    overflow: visible;
  }
  .property-compare-dock__picks li {
    flex: 0 0 auto;
    max-width: none;
    margin-left: -10px;
    padding: 0;
    background: none;
  }
  .property-compare-dock__picks li:first-child {
    margin-left: 0;
  }
  .property-compare-dock__picks img {
    width: 34px;
    height: 34px;
    border: 2px solid var(--color-primary, #733e87);
    background: #fff;
  }
  .property-compare-dock__picks span,
  .property-compare-dock__go-now,
  .property-compare-dock__remove,
  .property-compare-dock__count {
    display: none;
  }
  .property-compare-dock__main {
    flex-wrap: nowrap;
    gap: 0.35rem;
    min-width: 0;
  }
  .property-compare-dock__tip {
    display: block;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.9rem;
    font-weight: 700;
  }
  .property-compare-dock__hint {
    display: none;
  }
  .property-compare-dock__hint.is-notice {
    display: block;
    position: absolute;
    left: 50%;
    bottom: calc(100% + 8px);
    width: max-content;
    max-width: calc(100vw - 2rem);
    transform: translateX(-50%);
    padding: 0.45rem 0.8rem;
    border-radius: 12px;
    background: #1a1220;
    color: #fff;
    font-size: 0.85rem;
    white-space: normal;
    text-align: center;
    box-shadow: 0 8px 18px rgba(15, 23, 42, 0.25);
  }
  .property-compare-dock__actions {
    margin-left: 0.25rem;
    gap: 0.15rem;
  }
  .property-compare-dock__cancel {
    min-height: 2.1rem;
    padding: 0.3rem 0.55rem;
    color: rgba(255, 255, 255, 0.85);
    font-size: 0.85rem;
  }
  .property-compare-dock__cancel:hover {
    color: #fff;
    background: rgba(255, 255, 255, 0.12);
  }
  .property-compare-dock__go {
    min-height: 2.1rem;
    padding: 0.4rem 0.95rem;
    background: #fff;
    color: var(--color-primary, #733e87);
    font-size: 0.9rem;
  }
  .property-compare-dock__go:disabled {
    background: rgba(255, 255, 255, 0.28);
    color: rgba(255, 255, 255, 0.8);
  }
  body.property-compare-active {
    padding-bottom: 8rem;
  }
}
</style>

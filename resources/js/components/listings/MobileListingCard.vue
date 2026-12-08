<template>
  <article class="ml-card" :class="{ 'is-compare-selected': isCompareSelected(property.id) }">
    <a
      :href="`/property-details/${property.id}`"
      class="ml-card__link"
      :data-compare-market="listingPurpose(property) || undefined"
      :class="{ 'is-compare-armed': compareMode }"
      @click="onCardClick"
    >
      <div class="ml-card__top">
        <div class="ml-card__image-wrap">
          <span v-if="compareMode" class="property-compare-mark" :class="{ 'is-on': isCompareSelected(property.id) }">
            <span class="property-compare-mark__box" aria-hidden="true"></span>
            {{ isCompareSelected(property.id) ? 'Selected' : 'Select' }}
          </span>
          <div
            ref="slidesEl"
            class="ml-card__slides"
            @scroll.passive="onSlidesScroll"
            @touchstart.passive="loadMorePhotos"
            @pointerdown.passive="loadMorePhotos"
          >
            <template v-for="n in photoTotal" :key="n">
              <img
                v-if="photos[n - 1]"
                :src="photos[n - 1]"
                :alt="n === 1 ? (property.title || 'Property') : ''"
                class="ml-card__image"
                :class="{ 'is-current': n - 1 === photoIndex }"
                loading="lazy"
                draggable="false"
                @error="onImageError(n - 1)"
              />
              <span v-else class="ml-card__slide-wait" aria-hidden="true"></span>
            </template>
          </div>
          <span v-if="purpose" class="ml-card__photo-purpose">
            {{ purpose === 'sale' ? 'For Sale' : 'For Rent' }}
          </span>
          <template v-if="photoTotal > 1">
            <button type="button" class="ml-card__nav ml-card__nav--prev" aria-label="Previous photo" @click.stop.prevent="stepPhoto(-1)">
              <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M10 3.5 5.5 8l4.5 4.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </button>
            <button type="button" class="ml-card__nav ml-card__nav--next" aria-label="Next photo" @click.stop.prevent="stepPhoto(1)">
              <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M6 3.5 10.5 8 6 12.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </button>
          </template>
          <span v-if="photoTotal > 1 && photoTotal <= 5" class="ml-card__dots" aria-hidden="true">
            <i v-for="n in photoTotal" :key="n" :class="{ 'is-on': n - 1 === photoIndex }"></i>
          </span>
          <span v-else-if="photoTotal > 5" class="ml-card__photo-count">
            <i class="ri-camera-line" aria-hidden="true"></i>{{ photoIndex + 1 }}/{{ photoTotal }}
          </span>
        </div>
        <div class="ml-card__body">
          <p class="ml-card__title">{{ property.title || 'Untitled property' }}</p>
          <p class="ml-card__price">
            <small>AED</small>{{ formattedPrice }}
            <span v-if="purpose === 'rent'" class="ml-card__price-unit">/ year</span>
          </p>
          <p v-if="locationLabel" class="ml-card__location">
            <svg class="ml-card__pin" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-6.1-6.5-11.2A6.5 6.5 0 0 1 12 3.3a6.5 6.5 0 0 1 6.5 6.5C18.5 14.9 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="9.8" r="2.3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
            <span>{{ locationLabel }}</span>
          </p>
          <p v-if="specsLine" class="ml-card__specs-line">{{ specsLine }}</p>
          <div class="ml-card__badges">
            <span v-if="typeLabel" class="ml-card__badge ml-card__badge--type">{{ typeLabel }}</span>
            <span v-if="property.completion_status === 'Under Construction'" class="ml-card__badge ml-card__badge--offplan">
              Off Plan
            </span>
            <span v-else-if="property.completion_status === 'Completed'" class="ml-card__badge ml-card__badge--ready">
              Ready
            </span>
            <span
              v-if="property.occupancy_status && property.completion_status !== 'Under Construction' && !isPlot"
              class="ml-card__badge ml-card__badge--occupancy"
            >
              {{ property.occupancy_status }}
            </span>
            <span v-if="property.status === 'converted'" class="ml-card__badge ml-card__badge--sold">Sold</span>
            <span v-if="property.status === 'rented'" class="ml-card__badge ml-card__badge--sold">Rented</span>
            <span v-if="property.is_hot_deal === 'Yes'" class="ml-card__badge ml-card__badge--hot">Hot Deal</span>
          </div>
        </div>
      </div>
      <div v-if="property.agent || property.created_at" class="ml-card__foot">
        <span v-if="property.agent" class="ml-card__initials" aria-hidden="true">{{ agentInitials }}</span>
        <span class="ml-card__foot-text">
          <template v-if="property.created_at">Listed {{ listedDate }}</template>
          <template v-if="property.created_at && property.agent"> · </template>
          <template v-if="property.agent">by {{ agentName }}</template>
        </span>
        <i class="ri-arrow-right-s-line ml-card__foot-go" aria-hidden="true"></i>
      </div>
    </a>
    <button
      ref="heartEl"
      type="button"
      class="ml-card__heart"
      :class="{ 'is-saved': saved }"
      :aria-label="saved ? 'Open saved listings' : 'Save listing'"
      @click.stop.prevent="onHeart"
    >
      <i :class="saved ? 'ri-heart-fill' : 'ri-heart-line'" aria-hidden="true"></i>
    </button>
  </article>
</template>

<script setup>
import { hidesBedsBaths, isPlotType } from "@/composables/listingPropertyType"
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/plugins/axios'
import { openPropertyDetailsFromClick } from '@/composables/usePropertyDetailsModal'
import { listingPurpose, usePropertyCompareSelection } from '@/composables/propertyCompareSelection'
import { isListingSaved, loadSavedListingIds, rememberSavedListing } from '@/composables/savedListings'
import { playSaveFx } from '@/utils/listingFx'
import { fetchListingPhotos, listingPhotoTotal, mergeListingPhotos } from '@/utils/listingPhotos'

const props = defineProps({
  property: { type: Object, required: true },
  fallbackImage: { type: String, default: '/assets/images/a.jpeg' },
})

const { compareMode, isSelected: isCompareSelected, toggleListing } = usePropertyCompareSelection()

// Save (heart): same behaviour as the desktop card. Tap to save; when it is
// already saved, the heart opens the saved listings page.
const router = useRouter()
const heartEl = ref(null)
const saved = ref(false)
const saving = ref(false)

async function syncSaved() {
  if (!props.property?.id) return
  try {
    await loadSavedListingIds()
    saved.value = isListingSaved(props.property.id)
  } catch {
    saved.value = false
  }
}

async function onHeart() {
  if (saving.value || !props.property?.id) return
  if (saved.value) {
    router.push('/saved-listings')
    return
  }
  saving.value = true
  try {
    const response = await api.post(`/listings/saved/${props.property.id}`)
    saved.value = !!response?.data?.data?.saved
    rememberSavedListing(props.property.id, saved.value)
    // Effects go on the card (the photo is too narrow for the "Saved" pill).
    playSaveFx(heartEl.value, saved.value, {
      host: heartEl.value?.closest('.ml-card'),
      onView: () => router.push('/saved-listings'),
    })
  } finally {
    saving.value = false
  }
}

onMounted(syncSaved)
watch(() => props.property?.id, syncSaved)

function onCardClick(event) {
  if (!compareMode.value) {
    openPropertyDetailsFromClick(event, props.property.id)
    return
  }
  event.preventDefault()
  toggleListing(props.property)
}

// Main photo first, then the gallery, swiped through on the card (up to 10).
// The grid sends only the main photo and a count: empty slides stand in for the
// rest, and the photos load the first time the strip is touched.
// A photo that fails to load is dropped; with none left, the fallback shows.
const brokenPhotos = ref([])
const extraPhotos = ref(null)
const photos = computed(() => {
  const list = mergeListingPhotos(props.property, extraPhotos.value || []).filter((src) => !brokenPhotos.value.includes(src))
  return list.length ? list : [props.fallbackImage]
})
const photoTotal = computed(() => {
  if (extraPhotos.value) return photos.value.length
  return Math.max(listingPhotoTotal(props.property) - brokenPhotos.value.length, photos.value.length)
})
let photosRequested = false
async function loadMorePhotos() {
  if (photosRequested || extraPhotos.value || photoTotal.value <= photos.value.length) return
  photosRequested = true
  const id = props.property.id
  let gallery = []
  try {
    gallery = await fetchListingPhotos(id)
  } catch {
    gallery = []
  }
  if (props.property.id === id) extraPhotos.value = gallery
}

const slidesEl = ref(null)
const photoIndex = ref(0)
let scrollFrame = 0
function onSlidesScroll() {
  if (scrollFrame) return
  scrollFrame = requestAnimationFrame(() => {
    scrollFrame = 0
    const el = slidesEl.value
    if (el?.clientWidth) photoIndex.value = Math.min(photoTotal.value - 1, Math.max(0, Math.round(el.scrollLeft / el.clientWidth)))
  })
}
// Arrow taps scroll the strip; the scroll handler then updates the dots.
function stepPhoto(step) {
  loadMorePhotos()
  const el = slidesEl.value
  const total = photoTotal.value
  if (!el?.clientWidth || total < 2) return
  const next = (photoIndex.value + step + total) % total
  const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
  el.scrollTo({ left: next * el.clientWidth, behavior: reduce ? 'auto' : 'smooth' })
}

watch(() => props.property?.id, () => {
  photoIndex.value = 0
  brokenPhotos.value = []
  extraPhotos.value = null
  photosRequested = false
  if (slidesEl.value) slidesEl.value.scrollLeft = 0
})

const formattedPrice = computed(() => {
  const price = Number(props.property.price) || 0
  return new Intl.NumberFormat().format(price)
})

const typeLabel = computed(() => props.property.property_type || '')

const typeName = computed(() => typeLabel.value.toLowerCase())

const locationLabel = computed(() => props.property.area || '')

// Plot / land / office: no beds or baths (listingPropertyType.js).
const isLand = computed(() => hidesBedsBaths(typeLabel.value))
// Plots / land are sale-only: shown as For Sale, without occupancy.
const isPlot = computed(() => isPlotType(typeLabel.value))
const purpose = computed(() => (isPlot.value ? 'sale' : props.property.listing_status))

const isStudio = computed(() => {
  if (isLand.value) return false
  const n = props.property.number_of_bedrooms
  return n === 0 || n === '0'
})

const bedsLabel = computed(() => {
  if (isLand.value || isStudio.value) return null
  const n = props.property.number_of_bedrooms
  if (n === null || n === undefined || n === '') return null
  return String(n)
})

const bathsLabel = computed(() => {
  if (isLand.value) return null
  const n = props.property.number_of_bathrooms
  if (!n) return null
  return String(n)
})

const sizeLabel = computed(() => {
  const sqft = props.property.size_sqft
  const sqmt = props.property.size_sqmt
  if (sqft) return `${sqft} Sqft`
  if (sqmt) return `${sqmt} sqm`
  return null
})

// "4 beds · 7 baths · 9,203 sqft" (the property type is shown as a badge).
const specsLine = computed(() => {
  const parts = []
  if (isStudio.value) parts.push('Studio')
  else if (bedsLabel.value) parts.push(`${bedsLabel.value} ${bedsLabel.value === '1' ? 'bed' : 'beds'}`)
  if (bathsLabel.value) parts.push(`${bathsLabel.value} ${bathsLabel.value === '1' ? 'bath' : 'baths'}`)
  const sqft = Number(props.property.size_sqft)
  const sqm = Number(props.property.size_sqmt)
  if (sqft) parts.push(`${new Intl.NumberFormat().format(sqft)} sqft`)
  else if (sqm) parts.push(`${new Intl.NumberFormat().format(sqm)} sqm`)
  return parts.join(' · ')
})

const agentInitials = computed(() => {
  const parts = agentName.value.replace('…', '').split(/\s+/).filter(Boolean)
  return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || 'A'
})

const purposeClass = computed(() =>
  purpose.value === 'rent' ? 'ml-card__badge--rent' : 'ml-card__badge--sale',
)

const agentName = computed(() => {
  const agent = props.property.agent
  if (!agent) return ''
  const name = agent.name || [agent.first_name, agent.last_name].filter(Boolean).join(' ')
  return name.length > 22 ? `${name.slice(0, 22)}…` : name
})

const listedDate = computed(() => {
  if (!props.property.created_at) return ''
  try {
    return new Date(props.property.created_at).toLocaleDateString('en-GB', {
      day: '2-digit', month: 'short', year: 'numeric',
    })
  } catch {
    return ''
  }
})

function onImageError(index) {
  const src = photos.value[index]
  if (src && src !== props.fallbackImage) brokenPhotos.value = [...brokenPhotos.value, src]
}
</script>

<style scoped>
.ml-card {
  position: relative;
}

/* Heart: on the photo's top-right corner (photo = 12px card padding + 108px wide). */
.ml-card__heart {
  position: absolute;
  top: 18px;
  left: 86px;
  z-index: 3;
  width: 28px;
  height: 28px;
  padding: 0;
  border-radius: 999px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #fff;
  color: #4b5563;
  border: 0;
  box-shadow: 0 3px 8px rgba(15, 23, 42, 0.18);
  font-size: 15px;
  line-height: 1;
  cursor: pointer;
}
.ml-card__heart i {
  display: block;
  line-height: 1;
}
.ml-card__heart.is-saved {
  color: var(--color-primary, #733e87);
}

.ml-card__photo-purpose {
  position: absolute;
  left: 6px;
  top: 6px;
  max-width: 64px;
  padding: 2px 7px;
  border-radius: 999px;
  background: rgba(26, 18, 32, 0.72);
  color: #fff;
  font-size: 9.5px;
  font-weight: 700;
  line-height: 1.4;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
/* Photo strip: swipe left and right through the listing's photos. */
.ml-card__slides {
  position: absolute;
  inset: 0;
  display: flex;
  overflow-x: auto;
  overflow-y: hidden;
  scroll-snap-type: x mandatory;
  overscroll-behavior-x: contain;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;
}
.ml-card__slides::-webkit-scrollbar {
  display: none;
}
.ml-card__slides .ml-card__image {
  position: static;
  flex: 0 0 100%;
  width: 100%;
  height: 100%;
  object-fit: cover;
  scroll-snap-align: center;
  scroll-snap-stop: always;
  -webkit-user-drag: none;
}
.ml-card__slide-wait {
  flex: 0 0 100%;
  height: 100%;
  scroll-snap-align: center;
  scroll-snap-stop: always;
  background: linear-gradient(110deg, #e7e2ec 30%, #f4f1f7 50%, #e7e2ec 70%) 0 0 / 300% 100%;
}
/* Glass arrows, small enough for the thumbnail. Always shown on touch screens. */
.ml-card__nav {
  position: absolute;
  top: 50%;
  z-index: 3;
  width: 24px;
  height: 24px;
  margin-top: -12px;
  padding: 0;
  border: 1px solid rgba(255, 255, 255, 0.35);
  border-radius: 50%;
  display: grid;
  place-items: center;
  color: #fff;
  background: rgba(20, 12, 28, 0.38);
  -webkit-backdrop-filter: blur(8px);
  backdrop-filter: blur(8px);
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.25s ease, transform 0.3s cubic-bezier(0.3, 1.4, 0.5, 1), background-color 0.2s ease;
}
.ml-card__nav--prev {
  left: 4px;
  transform: translateX(-8px);
}
.ml-card__nav--next {
  right: 4px;
  transform: translateX(8px);
}
.ml-card__image-wrap:hover .ml-card__nav,
.ml-card__nav:focus-visible {
  opacity: 1;
  transform: none;
}
.ml-card__nav:active {
  background: rgba(20, 12, 28, 0.6);
  transform: scale(0.9);
}
.ml-card__nav svg {
  display: block;
  width: 12px;
  height: 12px;
}
@media (hover: none) {
  .ml-card__nav {
    opacity: 1;
    transform: none;
  }
}
@media (prefers-reduced-motion: reduce) {
  .ml-card__nav { transition: none; }
}
.ml-card__dots {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 6px;
  display: flex;
  justify-content: center;
  gap: 3px;
  pointer-events: none;
}
.ml-card__dots i {
  width: 5px;
  height: 5px;
  border-radius: 3px;
  background: rgba(255, 255, 255, 0.55);
  box-shadow: 0 0 2px rgba(0, 0, 0, 0.35);
  transition: transform 0.2s ease, background-color 0.2s ease;
}
.ml-card__dots i.is-on {
  background: #fff;
  transform: scale(1.35);
}
@media (prefers-reduced-motion: reduce) {
  .ml-card__dots i { transition: none; }
}

.ml-card__photo-count {
  position: absolute;
  right: 6px;
  bottom: 6px;
  display: inline-flex;
  align-items: center;
  gap: 3px;
  padding: 1px 6px;
  border-radius: 999px;
  background: rgba(26, 18, 32, 0.6);
  color: #fff;
  font-size: 9.5px;
  font-weight: 700;
  line-height: 1.5;
}

/* Title first, then price, location, specs, badges. */
.ml-card__title {
  margin: 0 0 2px !important;
  font-size: 13.5px !important;
  font-weight: 700 !important;
  color: #1c1730 !important;
}
.ml-card__price small {
  margin-right: 3px;
  font-size: 11px;
  font-weight: 700;
  color: #7b6f86;
  letter-spacing: 0;
}
.ml-card__location {
  color: #7b6f86 !important;
}
.ml-card__pin {
  width: 13px;
  height: 13px;
  flex: 0 0 auto;
  color: var(--color-primary, #733e87);
}
.ml-card__specs-line {
  margin: 4px 0 0;
  font-size: 11.5px;
  font-weight: 600;
  color: #3f3a4d;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ml-card__badges {
  margin: 6px 0 0 !important;
}
.ml-card__badge--type {
  background: #f1edf6 !important;
  color: #5a2f6b !important;
  -webkit-text-fill-color: #5a2f6b !important;
}

/* Footer: "Listed 01 Dec 2026 · by Agent" with initials. */
.ml-card__foot {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 -12px -12px;
  padding: 8px 12px;
  border-top: 1px solid #f1edf6;
  background: #faf8fc;
  font-size: 11px;
  color: #64748b;
}
.ml-card__initials {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(var(--color-primary-rgb, 115, 62, 135), 0.14);
  color: var(--color-primary, #733e87);
  font-size: 9px;
  font-weight: 800;
}
.ml-card__foot-text {
  flex: 1;
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ml-card__foot-go {
  font-size: 16px;
  color: #b4a7c0;
}
</style>

<template>
  <div class="saved-page">
    <header class="saved-bar">
      <span class="saved-mark" aria-hidden="true">
        <i class="ri-heart-fill"></i>
      </span>
      <div class="saved-copy">
        <span class="saved-title">Saved listings</span>
        <span class="saved-note">Properties you kept with the heart.</span>
      </div>
      <span v-if="!loading" class="saved-count">{{ properties.length }}</span>
    </header>

    <div v-if="loading" class="row g-3">
      <span class="visually-hidden" role="status">Loading your saved listings</span>
      <div v-for="n in 4" :key="n" class="col-12 col-md-6 col-lg-4 col-xl-3">
        <ListingCardSkeleton />
      </div>
    </div>

    <div v-else-if="!properties.length" class="saved-empty">
      <svg class="saved-empty__art" viewBox="0 0 120 96" aria-hidden="true">
        <ellipse cx="60" cy="88" rx="40" ry="5" fill="#efe8f4" />
        <path d="M22 44 60 14l38 30v42H22z" fill="#f4eef8" />
        <path d="M14 48 60 10l46 38" fill="none" stroke="var(--color-primary, #733e87)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
        <rect x="76" y="16" width="9" height="18" rx="2" fill="var(--color-primary, #733e87)" />
        <g class="saved-empty__heart">
          <path d="M60 76s-17-10.5-17-22a9 9 0 0 1 17-4.2A9 9 0 0 1 77 54c0 11.5-17 22-17 22z" fill="var(--color-primary, #733e87)" />
          <path d="M51 50a5 5 0 0 1 5-3" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" opacity=".7" />
        </g>
        <path class="saved-empty__spark" d="M100 22l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z" fill="#d4a72c" />
      </svg>
      <p>No saved homes yet</p>
      <span>Tap the heart on any listing to keep it here.</span>
      <router-link to="/alllisting" class="saved-go">Browse listings</router-link>
    </div>

    <TransitionGroup v-else tag="div" name="saved-card" class="row g-3">
      <div
        v-for="property in properties"
        :key="property.id"
        class="col-12 col-md-6 col-lg-4 col-xl-3"
      >
        <PropertyListingCard
          :property="property"
          saved-page
          @open="onOpen"
          @unsaved="onUnsaved"
        />
      </div>
    </TransitionGroup>
  </div>
</template>

<script>
import api from '@/plugins/axios'
import PropertyListingCard from '@/components/listings/PropertyListingCard.vue'
import ListingCardSkeleton from '@/components/listings/ListingCardSkeleton.vue'
import { openPropertyDetailsFromClick } from '@/composables/usePropertyDetailsModal'

export default {
  name: 'SavedListings',
  components: { PropertyListingCard, ListingCardSkeleton },
  data() {
    return {
      loading: true,
      properties: [],
    }
  },
  mounted() {
    this.load()
  },
  methods: {
    async load() {
      this.loading = true
      try {
        const response = await api.get('/listings/saved')
        this.properties = response?.data?.data || []
      } finally {
        this.loading = false
      }
    },
    onOpen(event, property) {
      openPropertyDetailsFromClick(event, property.id)
    },
    onUnsaved(property) {
      this.properties = this.properties.filter((item) => item.id !== property.id)
    },
  },
}
</script>

<style scoped>
.saved-page {
  padding: 8px 4px 24px;
}

.saved-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  width: fit-content;
  max-width: 100%;
  margin-bottom: 12px;
  padding: 5px 8px 5px 5px;
  background: #fff;
  border: 1px solid #ebe6f0;
  border-radius: 12px;
}

.saved-mark {
  width: 22px;
  height: 22px;
  border-radius: 7px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: var(--gradient-primary, linear-gradient(135deg, #8b5cf6, #733e87));
  color: #fff;
  font-size: 11px;
}

.saved-copy {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.saved-title {
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  color: #1c1730;
}

.saved-note {
  font-size: 10px;
  line-height: 1.3;
  color: #8a8494;
}

.saved-count {
  margin-left: 6px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #f4eef8;
  color: var(--color-primary, #733e87);
  font-size: 10px;
  font-weight: 600;
}

.saved-empty {
  width: min(360px, 100%);
  margin: 28px auto 0;
  padding: 28px 22px 22px;
  text-align: center;
  background: #fff;
  border: 1px solid #ebe6f0;
  border-radius: 18px;
  box-shadow: 0 10px 24px -18px rgba(80, 30, 110, 0.45);
}

.saved-empty__art {
  display: block;
  width: 120px;
  height: 96px;
  margin: 0 auto 12px;
  animation: savedEmptyIn 0.5s cubic-bezier(0.3, 1.4, 0.5, 1) both;
}

.saved-empty__heart {
  transform-box: fill-box;
  transform-origin: 50% 60%;
  animation: savedHeartBeat 2.4s ease-in-out 0.6s infinite;
}

.saved-empty__spark {
  transform-box: fill-box;
  transform-origin: center;
  animation: savedSpark 2.4s ease-in-out infinite;
}

/* A removed card slides right and fades; the others then move into place. */
.saved-card-leave-active {
  transition: transform 0.35s ease-in, opacity 0.35s ease-in;
}

.saved-card-leave-to {
  transform: translateX(40px) scale(0.92);
  opacity: 0;
}

.saved-card-move {
  transition: transform 0.35s ease;
}

@keyframes savedEmptyIn {
  from { transform: translateY(10px) scale(0.9); opacity: 0; }
  to { transform: none; opacity: 1; }
}

@keyframes savedHeartBeat {
  0%, 30%, 100% { transform: scale(1); }
  10% { transform: scale(1.14); }
  20% { transform: scale(0.97); }
}

@keyframes savedSpark {
  0%, 100% { transform: scale(0.6) rotate(0); opacity: 0.4; }
  50% { transform: scale(1.1) rotate(45deg); opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
  .saved-empty__art,
  .saved-empty__heart,
  .saved-empty__spark { animation: none; }
  .saved-card-leave-active,
  .saved-card-move { transition: none; }
}

.saved-empty p {
  margin: 0;
  font-size: 15px;
  font-weight: 600;
  color: #1c1730;
}

.saved-empty span {
  display: block;
  margin-top: 4px;
  font-size: 12px;
  line-height: 1.45;
  color: #8a8494;
}

.saved-go {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 30px;
  margin-top: 14px;
  padding: 0 14px;
  border-radius: 999px;
  background: var(--gradient-primary, linear-gradient(135deg, #8b5cf6, #733e87));
  color: #fff;
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
}
</style>

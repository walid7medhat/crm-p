<template>
  <Teleport to="body">
    <transition name="dcc">
      <div
        v-if="card"
        class="dcc-root"
        role="presentation"
      >
        <button
          type="button"
          class="dcc-backdrop"
          aria-label="Dismiss notification"
          @click="dismiss"
        />

        <div
          class="dcc"
          role="dialog"
          aria-modal="true"
          aria-live="polite"
          aria-label="Deal converted"
        >
          <div class="dcc__glow" aria-hidden="true" />

          <header class="dcc__header">
            <div class="dcc__brand">
              <img
                class="dcc__logo"
                :src="logoUrl"
                width="28"
                height="28"
                alt="ALT CRM"
              >
              <div class="min-w-0">
                <div class="dcc__brand-name">ALT CRM</div>
                <div class="dcc__kicker">Deal Converted</div>
              </div>
            </div>
            <div class="dcc__now">
              <span class="dcc__dot" aria-hidden="true" />
              Just now
            </div>
          </header>

          <div class="dcc__body">
            <div class="dcc__headline">
              <span class="dcc__check" aria-hidden="true">
                <iconify-icon icon="lucide:check" width="11" height="11" />
              </span>
              {{ card.headline || 'New Lead Converted!' }}
            </div>

            <div v-if="clientLine" class="dcc__client">
              <span>{{ card.client_name || 'Converted lead' }}</span>
              <span v-if="displayFlag" class="dcc__flag" :title="card.nationality || ''">{{ displayFlag }}</span>
            </div>

            <div v-if="metaParts.length" class="dcc__meta">
              <div
                v-for="(part, index) in metaParts"
                :key="part.key"
                class="dcc__meta-item"
                :class="{ 'dcc__meta-item--divider': index > 0 }"
              >
                <iconify-icon :icon="part.icon" width="12" height="12" class="dcc__meta-icon" :style="{ color: part.color }" />
                <div class="min-w-0">
                  <div class="dcc__meta-value">{{ part.value }}</div>
                  <div v-if="part.sub" class="dcc__meta-sub">{{ part.sub }}</div>
                </div>
              </div>
            </div>

            <div v-if="card.campaign" class="dcc__campaign">
              <iconify-icon icon="lucide:megaphone" width="11" height="11" />
              <span>{{ card.campaign }}</span>
            </div>

            <div v-if="footerParts.length" class="dcc__footer">
              <div
                v-for="(part, index) in footerParts"
                :key="part.key"
                class="dcc__footer-item"
                :class="{ 'dcc__footer-item--divider': index > 0 }"
              >
                <iconify-icon :icon="part.icon" width="11" height="11" :style="{ color: part.color }" />
                <span>{{ part.value }}</span>
              </div>
            </div>
          </div>

          <div class="dcc__actions">
            <button type="button" class="dcc__btn dcc__btn--view" @click="viewLead">
              <iconify-icon icon="lucide:eye" width="13" height="13" />
              View Lead
            </button>
            <button type="button" class="dcc__btn dcc__btn--dismiss" @click="dismiss">
              <iconify-icon icon="lucide:x" width="13" height="13" />
              Dismiss
            </button>
          </div>
        </div>
      </div>
    </transition>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { nationalityOptions } from '@/utils/nationalities'
import { flagEmojiFromIso } from '@/utils/phoneCountryFlag'
import { openLeadFromNotification } from '@/composables/useLeadViewModal.js'
import {
  clearDealConvertedPremiumCard,
  dealConvertedCardPayload,
} from '@/composables/useDealConvertedCard.js'
import { dccLog } from '@/composables/dealConvertedDiagnostics.js'

const PURPLE = '#733E87'
const GOLD = '#d4af37'
/** Public PWA icon — runtime URL so Vite does not try to bundle it. */
const logoUrl = '/assets/images/pwa/icon-192.png'

const card = ref(null)
let hideTimer = null

const displayFlag = computed(() => {
  const raw = card.value?.flag
  if (typeof raw === 'string' && raw.trim()) return raw.trim()
  const nationality = card.value?.nationality
  if (!nationality) return ''
  const match = nationalityOptions.find(
    (o) => o.text.toLowerCase() === String(nationality).toLowerCase()
      || o.code === String(nationality).toLowerCase()
  )
  return match ? flagEmojiFromIso(match.code) : ''
})

const clientLine = computed(() => !!(card.value?.client_name || displayFlag.value))

const metaParts = computed(() => {
  const c = card.value
  if (!c) return []
  const parts = []
  if (c.location) {
    const [primary, ...rest] = String(c.location).split(',').map((s) => s.trim()).filter(Boolean)
    parts.push({
      key: 'location',
      icon: 'lucide:map-pin',
      color: PURPLE,
      value: primary || c.location,
      sub: rest.length ? rest.join(', ') : null,
    })
  }
  if (c.bedrooms) {
    parts.push({
      key: 'bedrooms',
      icon: 'lucide:bed-double',
      color: PURPLE,
      value: c.bedrooms,
      sub: null,
    })
  }
  if (c.amount) {
    parts.push({
      key: 'amount',
      icon: 'lucide:coins',
      color: GOLD,
      value: c.amount,
      sub: null,
    })
  }
  return parts
})

const footerParts = computed(() => {
  const c = card.value
  if (!c) return []
  const parts = []
  if (c.agent_name) {
    parts.push({
      key: 'agent',
      icon: 'lucide:user',
      color: PURPLE,
      value: `Agent: ${c.agent_name}`,
    })
  }
  if (c.branch) {
    parts.push({
      key: 'branch',
      icon: 'lucide:building-2',
      color: GOLD,
      value: c.branch,
    })
  }
  return parts
})

function applyCard(payload) {
  if (!payload) return
  card.value = {
    headline: payload.headline || 'New Lead Converted!',
    client_name: payload.client_name || null,
    flag: payload.flag || '',
    nationality: payload.nationality || null,
    location: payload.location || null,
    bedrooms: payload.bedrooms || null,
    amount: payload.amount || null,
    campaign: payload.campaign || null,
    agent_name: payload.agent_name || null,
    branch: payload.branch || null,
    lead_id: payload.lead_id || payload.lead?.id || null,
    deal_id: payload.deal_id || null,
    url: payload.url || null,
  }
  dccLog('vue.card_mounted_visible', {
    lead_id: card.value.lead_id,
    deal_id: card.value.deal_id,
  })
  window.clearTimeout(hideTimer)
  hideTimer = window.setTimeout(dismiss, 25000)
}

function isDealConvertedNotification(n) {
  if (!n) return false
  const type = String(n.type || '')
  return type.includes('DealConvertedAlertNotification')
    || n.action_type === 'deal_converted'
    || n.type === 'deal_converted'
}

function onNotification(event) {
  const n = event?.detail
  if (!isDealConvertedNotification(n)) return
  applyCard(n)
}

function dismiss() {
  window.clearTimeout(hideTimer)
  card.value = null
  if (dealConvertedCardPayload.value) {
    clearDealConvertedPremiumCard()
  }
}

function viewLead() {
  const n = card.value
  dismiss()
  if (!n) return
  openLeadFromNotification({
    lead_id: n.lead_id,
    url: n.url,
    data: { lead_id: n.lead_id },
  })
}

watch(dealConvertedCardPayload, (payload) => {
  if (payload) applyCard(payload)
}, { immediate: true })

onMounted(() => {
  dccLog('vue.component_mounted', {
    has_pending_payload: !!dealConvertedCardPayload.value,
  })
  window.addEventListener('app-notification', onNotification)
})
onBeforeUnmount(() => {
  dccLog('vue.component_unmounted')
  window.removeEventListener('app-notification', onNotification)
  window.clearTimeout(hideTimer)
})
</script>

<style scoped>
.dcc-root {
  position: fixed;
  inset: 0;
  z-index: 12600;
  display: flex;
  align-items: flex-start;
  justify-content: flex-end;
  padding:
    calc(64px + env(safe-area-inset-top, 0px))
    max(12px, env(safe-area-inset-right, 0px))
    12px
    max(12px, env(safe-area-inset-left, 0px));
  pointer-events: none;
}

.dcc-backdrop {
  pointer-events: auto;
  position: absolute;
  inset: 0;
  border: 0;
  padding: 0;
  background: rgba(6, 4, 14, 0.38);
  cursor: pointer;
  -webkit-tap-highlight-color: transparent;
}

.dcc {
  --dcc-purple: #733e87;
  --dcc-gold: #d4af37;
  --dcc-navy: #0b0a14;
  --dcc-navy-2: #16122a;
  pointer-events: auto;
  position: relative;
  width: min(320px, calc(100vw - 24px));
  max-height: calc(100dvh - 80px - env(safe-area-inset-top, 0px) - env(safe-area-inset-bottom, 0px));
  overflow: auto;
  -webkit-overflow-scrolling: touch;
  border-radius: 16px;
  border: 1px solid rgba(115, 62, 135, 0.55);
  background:
    radial-gradient(120% 80% at 10% 0%, rgba(115, 62, 135, 0.35) 0%, transparent 55%),
    radial-gradient(90% 70% at 100% 100%, rgba(212, 175, 55, 0.12) 0%, transparent 50%),
    linear-gradient(160deg, var(--dcc-navy-2) 0%, var(--dcc-navy) 55%, #08070f 100%);
  box-shadow:
    0 0 0 1px rgba(212, 175, 55, 0.08),
    0 14px 32px rgba(8, 5, 18, 0.5);
  color: #fff;
}

.dcc__glow {
  pointer-events: none;
  position: absolute;
  inset: -40% -20% auto auto;
  width: 140px;
  height: 140px;
  background: radial-gradient(circle, rgba(115, 62, 135, 0.32) 0%, transparent 70%);
  filter: blur(8px);
}

.dcc__header {
  position: relative;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 8px;
  padding: 10px 12px 0;
}

.dcc__brand {
  display: flex;
  align-items: center;
  gap: 7px;
  min-width: 0;
}

.dcc__logo {
  flex: none;
  width: 28px;
  height: 28px;
  border-radius: 8px;
  object-fit: cover;
  box-shadow: 0 0 0 1px rgba(115, 62, 135, 0.65);
}

.dcc__brand-name {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.02em;
  line-height: 1.15;
}

.dcc__kicker {
  margin-top: 1px;
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 0.07em;
  text-transform: uppercase;
  color: rgba(255, 255, 255, 0.55);
}

.dcc__now {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  flex: none;
  margin-top: 2px;
  font-size: 9px;
  color: rgba(255, 255, 255, 0.5);
}

.dcc__dot {
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: var(--dcc-gold);
  box-shadow: 0 0 6px rgba(212, 175, 55, 0.7);
}

.dcc__body {
  position: relative;
  padding: 8px 12px 2px;
}

.dcc__headline {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 800;
  color: #fff;
}

.dcc__check {
  display: inline-grid;
  place-items: center;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: rgba(212, 175, 55, 0.18);
  color: var(--dcc-gold);
  box-shadow: 0 0 0 1px rgba(212, 175, 55, 0.35);
}

.dcc__client {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 5px;
  font-size: 15px;
  font-weight: 800;
  line-height: 1.2;
  letter-spacing: -0.02em;
  word-break: break-word;
}

.dcc__flag {
  font-size: 14px;
  line-height: 1;
}

.dcc__meta {
  display: flex;
  align-items: stretch;
  gap: 0;
  margin-top: 8px;
  padding: 7px 0;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.dcc__meta-item {
  flex: 1;
  display: flex;
  align-items: flex-start;
  gap: 5px;
  min-width: 0;
  padding: 0 6px;
}

.dcc__meta-item:first-child {
  padding-left: 0;
}

.dcc__meta-item--divider {
  border-left: 1px solid rgba(255, 255, 255, 0.1);
}

.dcc__meta-icon {
  flex: none;
  margin-top: 1px;
}

.dcc__meta-value {
  font-size: 11px;
  font-weight: 700;
  line-height: 1.25;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dcc__meta-sub {
  margin-top: 1px;
  font-size: 9px;
  color: rgba(255, 255, 255, 0.5);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dcc__campaign {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: 8px;
  max-width: 100%;
  padding: 4px 8px;
  border-radius: 999px;
  background: rgba(115, 62, 135, 0.22);
  color: rgba(255, 255, 255, 0.88);
  font-size: 10px;
  font-weight: 600;
}

.dcc__campaign span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dcc__footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px 0;
  margin-top: 8px;
  color: rgba(255, 255, 255, 0.82);
  font-size: 10.5px;
  font-weight: 600;
}

.dcc__footer-item {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  min-width: 0;
  max-width: 100%;
  padding: 0 8px;
}

.dcc__footer-item:first-child {
  padding-left: 0;
}

.dcc__footer-item--divider {
  border-left: 1px solid rgba(255, 255, 255, 0.12);
}

.dcc__footer-item span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dcc__actions {
  position: relative;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 7px;
  padding: 10px 12px 12px;
}

.dcc__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  min-height: 34px;
  height: 34px;
  border-radius: 10px;
  border: 1px solid transparent;
  font-size: 11.5px;
  font-weight: 700;
  cursor: pointer;
  -webkit-tap-highlight-color: transparent;
  touch-action: manipulation;
  transition: transform 0.15s ease, background 0.15s ease, border-color 0.15s ease;
}

.dcc__btn:active {
  transform: scale(0.98);
}

.dcc__btn--view {
  background: rgba(255, 255, 255, 0.04);
  border-color: rgba(115, 62, 135, 0.75);
  color: #fff;
}

.dcc__btn--view:hover {
  background: rgba(115, 62, 135, 0.22);
}

.dcc__btn--dismiss {
  background: linear-gradient(135deg, #8f5aa3 0%, var(--dcc-purple) 100%);
  color: #fff;
  box-shadow: 0 6px 14px rgba(115, 62, 135, 0.3);
}

.dcc__btn--dismiss:hover {
  background: linear-gradient(135deg, #9a67ad 0%, #5c3270 100%);
}

.dcc-enter-active {
  transition: opacity 0.28s ease;
}
.dcc-enter-active .dcc {
  transition: transform 0.45s cubic-bezier(0.2, 0.9, 0.25, 1.15), opacity 0.28s ease;
}
.dcc-leave-active,
.dcc-leave-active .dcc {
  transition: transform 0.2s ease, opacity 0.2s ease;
}
.dcc-enter-from,
.dcc-leave-to {
  opacity: 0;
}
.dcc-enter-from .dcc,
.dcc-leave-to .dcc {
  opacity: 0;
  transform: translateY(-14px) scale(0.97);
}

@media (max-width: 640px) {
  .dcc-root {
    justify-content: center;
    align-items: flex-start;
    padding:
      calc(12px + env(safe-area-inset-top, 0px))
      max(10px, env(safe-area-inset-right, 0px))
      calc(12px + env(safe-area-inset-bottom, 0px))
      max(10px, env(safe-area-inset-left, 0px));
  }

  .dcc-backdrop {
    background: rgba(6, 4, 14, 0.5);
  }

  .dcc {
    width: 100%;
    max-width: 340px;
    border-radius: 16px;
  }

  .dcc__client {
    font-size: 14px;
  }

  .dcc__meta {
    flex-wrap: nowrap;
  }

  .dcc__meta-item {
    flex: 1 1 0;
    padding: 0 4px;
  }

  .dcc__meta-value {
    font-size: 10.5px;
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }

  .dcc__btn {
    min-height: 36px;
    height: 36px;
  }

  .dcc__actions {
    position: sticky;
    bottom: 0;
    background: linear-gradient(180deg, transparent 0%, rgba(11, 10, 20, 0.92) 28%);
    padding-top: 8px;
  }
}

@media (orientation: landscape) and (max-height: 480px) {
  .dcc-root {
    align-items: center;
  }

  .dcc {
    max-height: calc(100dvh - 20px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .dcc-enter-active,
  .dcc-enter-active .dcc,
  .dcc-leave-active,
  .dcc-leave-active .dcc,
  .dcc__btn {
    transition: none;
  }
}
</style>

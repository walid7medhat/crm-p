<template>
  <!-- The signed-in agent's business card with their personal QR (profile page + sidebar popup). -->
  <div class="mqc">
    <div v-if="loading" class="mqc-card mqc-card--loading" aria-busy="true">
      <span class="mqc-spinner" />
    </div>

    <div v-else-if="error" class="mqc-card mqc-card--error">
      <p>{{ error }}</p>
      <button type="button" class="mqc-btn" @click="load">Try again</button>
    </div>

    <div v-else class="mqc-card" :style="themeVars">
      <span class="mqc-arc mqc-arc--1" />
      <span class="mqc-arc mqc-arc--2" />
      <span class="mqc-wave" />

      <div class="mqc-top">
        <div class="mqc-ph">
          <img v-if="profile.avatar && !avatarBroken" :src="profile.avatar" alt="" @error="avatarBroken = true" />
          <span v-else>{{ profile.initials }}</span>
        </div>
        <img v-if="profile.logo" class="mqc-logo" :src="profile.logo" :alt="profile.company" />
      </div>

      <div class="mqc-who">
        <p class="mqc-nm">{{ profile.name }}</p>
        <p v-if="profile.title" class="mqc-tt">{{ profile.title }}</p>
      </div>

      <div class="mqc-scan">
        <b>SCAN ME</b>
        <div class="mqc-qr" v-html="qrSvg" />
      </div>
    </div>

    <div v-if="!loading && !error && !previewUrl" class="mqc-actions">
      <button type="button" class="mqc-btn" @click="downloadQr">
        <iconify-icon icon="lucide:download" /> Download QR
      </button>
      <button type="button" class="mqc-btn" @click="copyLink">
        <iconify-icon :icon="copied ? 'lucide:check' : 'lucide:link'" /> {{ copied ? 'Copied' : 'Copy link' }}
      </button>
      <button v-if="canShare" type="button" class="mqc-btn" @click="share">
        <iconify-icon icon="lucide:share-2" /> Share
      </button>
      <a class="mqc-btn" :href="url" target="_blank" rel="noopener">
        <iconify-icon icon="lucide:external-link" /> Open page
      </a>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import QRCode from 'qrcode'
import api from '@/plugins/axios'

// Settings preview passes these to show a card without calling /qr-card/me
// (which is 403 while the QR card is switched off).
const props = defineProps({
  previewProfile: { type: Object, default: null },
  previewUrl: { type: String, default: '' },
  previewQrUrl: { type: String, default: '' },
  previewQrText: { type: String, default: '' },
})

// The QR opens the phone's "Add contact" screen; Copy link / Share / Open page use the agent page.
const qrUrl = ref('')

const loading = ref(true)
const error = ref('')
const url = ref('')
const profile = ref({})
const qrSvg = ref('')
const copied = ref(false)
const avatarBroken = ref(false)
const canShare = typeof navigator !== 'undefined' && typeof navigator.share === 'function'

const themeVars = computed(() => ({
  '--mqc-navy': profile.value.colors?.secondary || '#0B0736',
  '--mqc-pur': profile.value.colors?.primary || '#733E87',
  '--mqc-gold': profile.value.colors?.accent || '#d4af37',
}))

async function load() {
  loading.value = true
  error.value = ''
  try {
    const data = props.previewUrl
      ? { url: props.previewUrl, qr_url: props.previewQrUrl, qr_text: props.previewQrText, profile: props.previewProfile || {} }
      : (await api.get('/qr-card/me')).data
    url.value = data.url
    // The QR holds the contact itself (camera shows "Add contact" on Android and iPhone).
    qrUrl.value = data.qr_text || data.qr_url || data.url
    profile.value = data.profile || {}
    // Library output (generated from our own URL), not user markup.
    qrSvg.value = await QRCode.toString(qrUrl.value, { type: 'svg', margin: 0, errorCorrectionLevel: 'M', color: { dark: '#0b0736', light: '#ffffff' } })
  } catch (e) {
    error.value = 'Could not load your QR card.'
  } finally {
    loading.value = false
  }
}

async function downloadQr() {
  const png = await QRCode.toDataURL(qrUrl.value, { width: 1024, margin: 2, errorCorrectionLevel: 'M', color: { dark: '#0b0736', light: '#ffffff' } })
  const a = document.createElement('a')
  a.href = png
  a.download = `${(profile.value.name || 'my').replace(/[^A-Za-z0-9]+/g, '-')}-qr-card.png`
  document.body.appendChild(a)
  a.click()
  a.remove()
}

async function copyLink() {
  try {
    await navigator.clipboard.writeText(url.value)
  } catch {
    const t = document.createElement('textarea')
    t.value = url.value
    document.body.appendChild(t)
    t.select()
    document.execCommand('copy')
    t.remove()
  }
  copied.value = true
  setTimeout(() => { copied.value = false }, 1800)
}

async function share() {
  try {
    await navigator.share({ title: profile.value.name, text: `${profile.value.name} · ${profile.value.company}`, url: url.value })
  } catch {
    /* user cancelled */
  }
}

onMounted(load)
</script>

<style scoped>
.mqc { display: grid; gap: 14px; justify-items: center; }
.mqc-card { position: relative; width: 100%; max-width: 340px; aspect-ratio: 340 / 560; border-radius: 26px; overflow: hidden; color: #fff; background: radial-gradient(120% 70% at 110% 0%, color-mix(in srgb, var(--mqc-pur) 45%, transparent) 0, transparent 60%), var(--mqc-navy, #0B0736); box-shadow: 0 24px 48px -24px rgba(11, 7, 54, .6); font-family: Lato, system-ui, -apple-system, sans-serif; }
.mqc-card--loading, .mqc-card--error { display: grid; place-items: center; align-content: center; gap: 12px; background: #0B0736; text-align: center; padding: 24px; }
.mqc-spinner { width: 34px; height: 34px; border-radius: 50%; border: 3px solid #ffffff30; border-top-color: #d4af37; animation: mqc-spin .8s linear infinite; }
@keyframes mqc-spin { to { transform: rotate(360deg); } }
.mqc-arc { position: absolute; border-radius: 50%; border: 1px solid #ffffff14; pointer-events: none; }
.mqc-arc--1 { width: 150%; aspect-ratio: 1; right: -75%; top: -20%; }
.mqc-arc--2 { width: 110%; aspect-ratio: 1; right: -55%; top: -8%; }
.mqc-wave { position: absolute; left: -30%; right: -10%; bottom: -36%; height: 70%; border-radius: 50% 50% 0 0; background: linear-gradient(160deg, var(--mqc-pur), color-mix(in srgb, var(--mqc-pur) 60%, #000)); }
.mqc-wave::before { content: ""; position: absolute; inset: -14px 6% auto -4%; height: 100%; border-radius: inherit; border-top: 2px solid var(--mqc-gold); opacity: .7; }
.mqc-top { position: relative; display: flex; justify-content: space-between; align-items: flex-start; padding: 26px 22px 0; }
.mqc-ph { width: 116px; height: 116px; border-radius: 50%; padding: 5px; border: 2px solid var(--mqc-gold); }
.mqc-ph img, .mqc-ph span { width: 100%; height: 100%; border-radius: 50%; display: grid; place-items: center; object-fit: cover; background: linear-gradient(140deg, #cbb6d6, var(--mqc-pur)); font-weight: 900; font-size: 40px; color: #fff; }
.mqc-logo { height: 32px; width: auto; max-width: 120px; object-fit: contain; }
.mqc-who { position: relative; padding: 0 22px; }
.mqc-nm { font-weight: 900; font-size: 22px; line-height: 1.15; margin: 14px 0 2px; color: #fff; }
.mqc-tt { margin: 0; opacity: .85; font-size: 15px; color: #fff; }
.mqc-scan { position: absolute; left: 0; right: 0; bottom: 26px; display: grid; justify-items: center; gap: 8px; z-index: 1; }
.mqc-scan b { letter-spacing: .04em; font-size: 14px; }
.mqc-qr { width: 46%; aspect-ratio: 1; background: #fff; border-radius: 16px; padding: 10px; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, .55); }
.mqc-qr :deep(svg) { width: 100%; height: 100%; display: block; }
.mqc-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; }
.mqc-btn { display: inline-flex; align-items: center; gap: 6px; min-height: 40px; padding: 0 14px; border-radius: 999px; border: 1px solid var(--primary-border, #e7dcec); background: #fff; color: var(--primary-ink, #3f2148); font-weight: 700; font-size: 13px; cursor: pointer; text-decoration: none; }
.mqc-btn:hover { background: var(--primary-soft, #f7f2f8); }
.mqc-btn:focus-visible { outline: 2px solid var(--brand-primary, #733E87); outline-offset: 2px; }
@media (prefers-reduced-motion: reduce) { .mqc-spinner { animation-duration: 2s; } }
</style>

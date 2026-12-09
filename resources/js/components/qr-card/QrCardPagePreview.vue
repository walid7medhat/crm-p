<template>
  <!-- Live preview of the public /card/{token} page (resources/views/qr-card/show.blade.php). -->
  <div class="qpp-phone">
    <div class="qpp-screen" :style="themeVars">
      <!-- Company links page (/links) -->
      <div v-if="view === 'company'" class="qpp-scroll qpp-co-page">
        <header class="qpp-cp-top">
          <div class="qpp-cp-logo">
            <img v-if="profile.logo" :src="profile.logo" alt="" />
            <span v-else>{{ (profile.company || 'C').charAt(0) }}</span>
          </div>
          <p class="qpp-cp-nm">{{ profile.company }}</p>
          <span v-if="(settings.company_email || '').trim()" class="qpp-cp-mail">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7l9 6 9-6" /></svg>
            <span>{{ settings.company_email.trim() }}</span>
          </span>
        </header>
        <div v-if="visibleLinks.length" class="qpp-cards">
          <a
            v-for="l in visibleLinks"
            :key="l.id"
            class="qpp-pill"
            :href="l.href"
            target="_blank"
            rel="noopener"
          >
            <i class="qpp-gl" v-html="platformOf(l.platform).svg" />
            <span class="qpp-pill__txt"><b>{{ l.label || platformOf(l.platform).name }}</b><small>{{ handleOf(l.href) }}</small></span>
            <span class="qpp-go"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8" /></svg></span>
          </a>
        </div>
        <p v-else class="qpp-empty">Links are coming soon.</p>
        <p class="qpp-foot">© {{ year }} {{ profile.company }}</p>
      </div>

      <!-- Agent scan page (/card/{token}) -->
      <div v-else class="qpp-scroll">
        <div v-if="settings.show_company_link" class="qpp-topbar">
          <img v-if="profile.logo" :src="profile.logo" alt="" />
          <b>{{ profile.company }}</b>
          <em><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8" /></svg></em>
        </div>
        <section class="qpp-hero">
          <div class="qpp-ph">
            <img v-if="profile.avatar && !avatarBroken" :src="profile.avatar" alt="" @error="avatarBroken = true" />
            <span v-else>{{ profile.initials }}</span>
          </div>
          <p class="qpp-nm">{{ profile.name }}</p>
          <p v-if="profile.title" class="qpp-tt">{{ profile.title }}</p>
          <div v-if="settings.show_branch && profile.branch" class="qpp-co">
            <span>{{ profile.branch }}</span>
          </div>

          <div class="qpp-acts">
            <span v-if="settings.show_mobile && profile.mobile_digits" class="qpp-ic" title="Call">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2" /></svg>
            </span>
            <span v-if="settings.show_whatsapp && profile.mobile_digits" class="qpp-ic qpp-ic--wa" title="WhatsApp" v-html="PLATFORMS.whatsapp.svg" />
            <span v-if="settings.show_email && profile.email" class="qpp-ic" title="Email">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7l9 6 9-6" /></svg>
            </span>
            <span v-if="settings.show_save_contact" class="qpp-ic qpp-ic--sv" title="Save contact">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="10" cy="8" r="4" /><path d="M2 21a8 8 0 0116 0M19 8v6M16 11h6" /></svg>
            </span>
            <span class="qpp-ic" title="Share">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3" /><circle cx="6" cy="12" r="3" /><circle cx="18" cy="19" r="3" /><path d="M8.6 10.5l6.8-4M8.6 13.5l6.8 4" /></svg>
            </span>
          </div>
        </section>

        <section v-if="showInfo" class="qpp-info">
          <div v-if="settings.show_mobile && profile.mobile"><small>Mobile</small>{{ profile.mobile }}</div>
          <div v-if="settings.show_email && profile.email"><small>Email</small>{{ profile.email }}</div>
          <div v-if="settings.show_branch && profile.branch"><small>Branch</small>{{ profile.branch }}</div>
        </section>

        <div v-if="settings.show_company_link" class="qpp-cobtn">
          <img v-if="profile.logo" :src="profile.logo" alt="" />
          <b>{{ profile.company }}</b>
          <em><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8" /></svg></em>
        </div>

        <template v-if="settings.show_social_links === false" />
        <template v-else-if="visibleLinks.length">
          <p class="qpp-h3">Follow {{ profile.company }}</p>
          <div v-if="settings.link_style === 'cards'" class="qpp-cards">
            <a
              v-for="l in visibleLinks"
              :key="l.id"
              class="qpp-pill"
              :href="l.href"
              target="_blank"
              rel="noopener"
            >
              <i class="qpp-gl" v-html="platformOf(l.platform).svg" />
              <span class="qpp-pill__txt"><b>{{ l.label || platformOf(l.platform).name }}</b><small>{{ handleOf(l.href) }}</small></span>
              <span class="qpp-go"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8" /></svg></span>
            </a>
          </div>
          <div v-else class="qpp-icons">
            <a
              v-for="l in visibleLinks"
              :key="l.id"
              :href="l.href"
              target="_blank"
              rel="noopener"
              class="qpp-gl"
              :title="l.label"
              :aria-label="l.label"
              v-html="platformOf(l.platform).svg"
            />
          </div>
        </template>
        <p v-else class="qpp-empty">No social links switched on</p>

        <p class="qpp-foot">© {{ year }} {{ profile.company }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { PLATFORMS, platformOf, normalizeUrl, handleOf } from './qrCardPlatforms.js'

const props = defineProps({
  profile: { type: Object, required: true },
  settings: { type: Object, required: true },
  /** 'agent' = agent scan page, 'company' = company links page */
  view: { type: String, default: 'agent' },
})

const avatarBroken = ref(false)
const year = new Date().getFullYear()

const themeVars = computed(() => ({
  '--qpp-navy': props.profile.colors?.secondary || '#0B0736',
  '--qpp-pur': props.profile.colors?.primary || '#733E87',
  '--qpp-gold': props.profile.colors?.accent || '#d4af37',
}))

const visibleLinks = computed(() =>
  (props.settings.links || [])
    .filter((l) => l.enabled)
    .map((l) => ({ ...l, href: normalizeUrl(l.platform, l.url) }))
    .filter((l) => l.href)
)

const showActs = computed(() => {
  const s = props.settings
  const p = props.profile
  return ((s.show_mobile || s.show_whatsapp) && p.mobile_digits) || (s.show_email && p.email)
})

const showInfo = computed(() => {
  const s = props.settings
  const p = props.profile
  return (s.show_mobile && p.mobile) || (s.show_email && p.email) || (s.show_branch && p.branch)
})
</script>

<style scoped>
.qpp-phone { width: 100%; max-width: 330px; margin: 0 auto; border-radius: 38px; padding: 10px; background: #16122a; box-shadow: 0 1px 0 #ffffff22 inset, 0 20px 40px -20px rgba(0, 0, 0, .4); }
.qpp-screen { border-radius: 30px; overflow: hidden; height: 660px; color: #fff; background: radial-gradient(90% 40% at 50% 0%, color-mix(in srgb, var(--qpp-pur) 55%, transparent) 0, transparent 75%), var(--qpp-navy); font-family: Lato, system-ui, -apple-system, sans-serif; }
.qpp-scroll { height: 100%; overflow-y: auto; scrollbar-width: none; }
.qpp-scroll::-webkit-scrollbar { display: none; }
.qpp-hero { padding: 26px 16px 4px; text-align: center; }
.qpp-ph { width: 88px; height: 88px; margin: 0 auto; border-radius: 50%; padding: 3px; border: 2px solid var(--qpp-gold); }
.qpp-ph img, .qpp-ph span { width: 100%; height: 100%; border-radius: 50%; display: grid; place-items: center; object-fit: cover; background: linear-gradient(140deg, #cbb6d6, var(--qpp-pur)); font-weight: 900; font-size: 30px; color: #fff; }
.qpp-nm { font-weight: 900; font-size: 18px; line-height: 1.2; margin: 10px 0 2px; color: #fff; }
.qpp-tt { margin: 0; opacity: .8; font-size: 12px; }
.qpp-co { display: inline-flex; align-items: center; gap: 6px; margin-top: 5px; font-size: 11px; opacity: .7; }
.qpp-acts { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin: 14px 0 0; }
.qpp-ic { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; background: #ffffff18; border: 1px solid #ffffff33; color: #fff; }
.qpp-ic :deep(svg), .qpp-ic svg { width: 16px; height: 16px; }
.qpp-ic--wa { background: #25D366; border-color: #25D366; }
.qpp-ic--sv { color: var(--qpp-gold); border-color: color-mix(in srgb, var(--qpp-gold) 60%, transparent); }
.qpp-info { margin: 16px 16px 0; border-radius: 12px; background: #ffffff0f; border: 1px solid #ffffff1a; }
.qpp-info div { padding: 8px 12px; font-size: 12px; overflow-wrap: anywhere; }
.qpp-info div + div { border-top: 1px solid #ffffff14; }
.qpp-info small { display: block; opacity: .6; font-size: 10px; }
.qpp-h3 { margin: 18px 16px 10px; font-weight: 700; font-size: 12px; opacity: .85; text-align: center; }
.qpp-icons { display: flex; flex-wrap: wrap; justify-content: center; gap: 9px; padding: 0 16px; }
.qpp-icons a { width: 36px; height: 36px; }
.qpp-icons a :deep(svg) { width: 16px; height: 16px; }
.qpp-gl { display: grid; place-items: center; border-radius: 50%; background: #ffffff14; border: 1.5px solid color-mix(in srgb, var(--qpp-gold) 60%, transparent); color: #fff; box-sizing: border-box; }
.qpp-gl :deep([fill]:not([fill="none"])) { fill: #fff; }
.qpp-gl :deep([stroke]) { stroke: #fff; }
.qpp-gl :deep(rect[fill="#FF0000"][x]) { fill: none; stroke: #fff; stroke-width: 2; }
.qpp-cards { display: grid; gap: 7px; padding: 0 16px; }
.qpp-pill { display: grid; grid-template-columns: 32px minmax(0, 1fr) 14px; gap: 9px; align-items: center; padding: 6px 10px 6px 6px; border-radius: 12px; background: #ffffff0f; border: 1px solid #ffffff1f; color: #fff; text-decoration: none; }
.qpp-pill i { width: 32px; height: 32px; }
.qpp-pill i :deep(svg) { width: 14px; height: 14px; }
.qpp-pill__txt { min-width: 0; text-align: left; }
.qpp-pill b { display: block; font-size: 12px; line-height: 1.25; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qpp-pill small { display: block; font-size: 10px; color: #ffffffa0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qpp-go { display: grid; place-items: center; color: var(--qpp-gold); }
.qpp-empty { text-align: center; opacity: .6; font-size: 13px; margin: 22px 16px 0; }
.qpp-topbar { position: sticky; top: 0; z-index: 3; display: flex; align-items: center; gap: 8px; padding: 7px 12px; background: color-mix(in srgb, var(--qpp-navy) 82%, transparent); backdrop-filter: blur(10px); border-bottom: 1px solid #ffffff1a; }
.qpp-topbar img { height: 16px; width: auto; max-width: 90px; object-fit: contain; }
.qpp-topbar b { flex: 1; font-size: 12px; }
.qpp-topbar em, .qpp-cobtn em { width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; background: var(--qpp-gold); color: #1b1206; font-style: normal; flex: none; }
.qpp-topbar em svg, .qpp-cobtn em svg { width: 11px; height: 11px; }
.qpp-topbar + .qpp-hero { padding-top: 20px; }
.qpp-cobtn { display: flex; align-items: center; gap: 9px; margin: 10px 16px 0; padding: 7px 9px 7px 7px; border-radius: 12px; background: var(--qpp-pur); border: 1px solid color-mix(in srgb, var(--qpp-gold) 40%, transparent); }
.qpp-cobtn img { width: 28px; height: 28px; border-radius: 50%; object-fit: contain; padding: 5px; background: #ffffff26; flex: none; }
.qpp-cobtn b { flex: 1; font-size: 13px; }
.qpp-co-page { background: radial-gradient(120% 45% at 50% -5%, color-mix(in srgb, var(--qpp-pur) 75%, transparent) 0, transparent 70%); }
.qpp-cp-top { position: relative; text-align: center; padding: 32px 16px 18px; }
.qpp-cp-logo { position: relative; width: 76px; height: 76px; margin: 0 auto; border-radius: 50%; display: grid; place-items: center; background: var(--qpp-pur); box-shadow: 0 0 0 3px var(--qpp-navy), 0 0 0 4.5px var(--qpp-gold); }
.qpp-cp-logo img { width: 66%; height: auto; max-height: 66%; object-fit: contain; }
.qpp-cp-logo span { font-weight: 900; font-size: 28px; }
.qpp-cp-nm { position: relative; font-weight: 900; font-size: 18px; line-height: 1.15; margin: 12px 0 7px; color: #fff; }
.qpp-cp-mail { position: relative; display: inline-flex; align-items: center; gap: 6px; padding: 4px 11px; border-radius: 999px; background: #ffffff14; border: 1px solid #ffffff2e; font-size: 11px; max-width: 100%; }
.qpp-cp-mail span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qpp-foot { padding: 22px 16px 22px; text-align: center; font-size: 10px; opacity: .55; margin: 0; }
</style>

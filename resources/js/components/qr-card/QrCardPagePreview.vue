<template>
  <!-- Live preview of the public /card/{token} page (resources/views/qr-card/show.blade.php). -->
  <div class="qpp-phone">
    <div class="qpp-screen" :style="themeVars">
      <!-- Company links page (/links) -->
      <div v-if="view === 'company'" class="qpp-scroll qpp-co-page">
        <header class="qpp-cp-top">
          <span class="qpp-ring" /><span class="qpp-ring qpp-ring--2" />
          <div class="qpp-cp-logo">
            <img v-if="profile.logo" :src="profile.logo" alt="" />
            <span v-else>{{ (profile.company || 'C').charAt(0) }}</span>
          </div>
          <p class="qpp-cp-nm">{{ profile.company }}</p>
          <span v-if="(settings.company_email || '').trim()" class="qpp-cp-mail">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7l9 6 9-6" /></svg>
            <span>{{ settings.company_email.trim() }}</span>
          </span>
        </header>
        <div v-if="visibleLinks.length" class="qpp-cards qpp-cards--company">
          <a
            v-for="l in visibleLinks"
            :key="l.id"
            class="qpp-pill qpp-pill--edge"
            :href="l.href"
            target="_blank"
            rel="noopener"
            :style="{ '--c': platformOf(l.platform).tint }"
          >
            <i :style="tileStyle(l.platform)" v-html="platformOf(l.platform).svg" />
            <span class="qpp-pill__txt"><b>{{ l.label || platformOf(l.platform).name }}</b><small>{{ handleOf(l.href) }}</small></span>
            <span class="qpp-go"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8" /></svg></span>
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
          <div class="qpp-co">
            <img v-if="profile.logo" :src="profile.logo" alt="" />
            <span>{{ profile.company }}<template v-if="settings.show_branch && profile.branch"> · {{ profile.branch }}</template></span>
          </div>

          <div v-if="showActs" class="qpp-acts">
            <span v-if="settings.show_mobile && profile.mobile_digits" class="qpp-ic" title="Call">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2" /></svg>
            </span>
            <span v-if="settings.show_whatsapp && profile.mobile_digits" class="qpp-ic qpp-ic--wa" title="WhatsApp" v-html="PLATFORMS.whatsapp.svg" />
            <span v-if="settings.show_email && profile.email" class="qpp-ic" title="Email">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7l9 6 9-6" /></svg>
            </span>
          </div>

          <div v-if="settings.show_save_contact" class="qpp-save">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="10" cy="8" r="4" /><path d="M2 21a8 8 0 0116 0M19 8v6M16 11h6" /></svg>
            Save contact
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
              :style="{ '--c': platformOf(l.platform).tint }"
            >
              <i :style="tileStyle(l.platform)" v-html="platformOf(l.platform).svg" />
              <span class="qpp-pill__txt"><b>{{ l.label || platformOf(l.platform).name }}</b><small>{{ handleOf(l.href) }}</small></span>
              <span class="qpp-go"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8" /></svg></span>
            </a>
          </div>
          <div v-else class="qpp-icons">
            <a
              v-for="l in visibleLinks"
              :key="l.id"
              :href="l.href"
              target="_blank"
              rel="noopener"
              :title="l.label"
              :aria-label="l.label"
              :style="{ background: platformOf(l.platform).bg }"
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

function tileStyle(platform) {
  const bg = platformOf(platform).bg
  return { background: bg, boxShadow: bg === '#ffffff' ? '0 0 0 1px #eee inset' : 'none' }
}
</script>

<style scoped>
.qpp-phone { width: 100%; max-width: 330px; margin: 0 auto; border-radius: 38px; padding: 10px; background: #16122a; box-shadow: 0 1px 0 #ffffff22 inset, 0 20px 40px -20px rgba(0, 0, 0, .4); }
.qpp-screen { border-radius: 30px; overflow: hidden; height: 660px; color: #fff; background: radial-gradient(90% 40% at 50% 0%, color-mix(in srgb, var(--qpp-pur) 55%, transparent) 0, transparent 75%), var(--qpp-navy); font-family: Lato, system-ui, -apple-system, sans-serif; }
.qpp-scroll { height: 100%; overflow-y: auto; scrollbar-width: none; }
.qpp-scroll::-webkit-scrollbar { display: none; }
.qpp-hero { padding: 32px 18px 20px; text-align: center; }
.qpp-ph { width: 120px; height: 120px; margin: 0 auto; border-radius: 50%; padding: 5px; border: 2px solid var(--qpp-gold); }
.qpp-ph img, .qpp-ph span { width: 100%; height: 100%; border-radius: 50%; display: grid; place-items: center; object-fit: cover; background: linear-gradient(140deg, #cbb6d6, var(--qpp-pur)); font-weight: 900; font-size: 40px; color: #fff; }
.qpp-nm { font-weight: 900; font-size: 22px; line-height: 1.15; margin: 14px 0 2px; color: #fff; }
.qpp-tt { margin: 0; opacity: .85; font-size: 15px; }
.qpp-co { display: inline-flex; align-items: center; gap: 8px; margin-top: 10px; font-size: 13px; opacity: .85; }
.qpp-co img { height: 18px; width: auto; }
.qpp-acts { display: flex; justify-content: center; gap: 14px; margin: 18px 0 4px; }
.qpp-ic { width: 50px; height: 50px; border-radius: 50%; display: grid; place-items: center; background: #ffffff18; border: 1px solid #ffffff30; color: #fff; }
.qpp-ic :deep(svg), .qpp-ic svg { width: 22px; height: 22px; }
.qpp-ic--wa { background: #25D366; border-color: #25D366; }
.qpp-save { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 16px; height: 48px; border-radius: 14px; background: var(--qpp-gold); color: #1b1206; font-weight: 900; font-size: 15px; }
.qpp-info { margin: 4px 16px 0; border-radius: 18px; background: #ffffff10; border: 1px solid #ffffff1c; }
.qpp-info div { padding: 11px 14px; font-size: 14px; overflow-wrap: anywhere; }
.qpp-info div + div { border-top: 1px solid #ffffff14; }
.qpp-info small { display: block; opacity: .65; font-size: 12px; }
.qpp-h3 { margin: 22px 18px 12px; font-weight: 900; font-size: 14px; opacity: .9; text-align: center; }
.qpp-icons { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; padding: 0 16px; }
.qpp-icons a { width: 52px; height: 52px; border-radius: 16px; display: grid; place-items: center; box-shadow: 0 8px 18px -8px rgba(0, 0, 0, .65); }
.qpp-icons a :deep(svg) { width: 27px; height: 27px; }
.qpp-cards { display: grid; gap: 10px; padding: 0 16px; }
.qpp-pill { position: relative; display: grid; grid-template-columns: 46px minmax(0, 1fr) 30px; gap: 10px; align-items: center; min-height: 62px; padding: 7px 9px 7px 7px; border-radius: 18px; background: #fff; color: #1a1430; text-decoration: none; overflow: hidden; box-shadow: 0 10px 24px -14px rgba(0, 0, 0, .8); }
.qpp-pill::before { content: ""; position: absolute; inset: 0 auto 0 0; width: 76px; background: linear-gradient(90deg, var(--c), transparent); opacity: .16; }
.qpp-pill i { position: relative; width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; }
.qpp-pill i :deep(svg) { width: 25px; height: 25px; }
.qpp-pill__txt { min-width: 0; text-align: left; }
.qpp-pill b { display: block; font-size: 14px; line-height: 1.2; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qpp-pill small { display: block; font-size: 12px; color: #6b6380; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qpp-go { width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; background: #f2eef6; color: var(--qpp-pur); }
.qpp-empty { text-align: center; opacity: .6; font-size: 13px; margin: 22px 16px 0; }
.qpp-topbar { position: sticky; top: 0; z-index: 3; display: flex; align-items: center; gap: 10px; padding: 10px 14px; background: color-mix(in srgb, var(--qpp-navy) 82%, transparent); backdrop-filter: blur(10px); border-bottom: 1px solid #ffffff1a; }
.qpp-topbar img { height: 20px; width: auto; max-width: 110px; object-fit: contain; }
.qpp-topbar b { flex: 1; font-size: 14px; }
.qpp-topbar em, .qpp-cobtn em { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; background: var(--qpp-gold); color: #1b1206; font-style: normal; flex: none; }
.qpp-topbar + .qpp-hero { padding-top: 24px; }
.qpp-cobtn { display: flex; align-items: center; gap: 12px; margin: 12px 16px 0; padding: 9px 11px 9px 9px; border-radius: 16px; background: linear-gradient(135deg, var(--qpp-pur), color-mix(in srgb, var(--qpp-pur) 60%, #000)); border: 1px solid color-mix(in srgb, var(--qpp-gold) 45%, transparent); }
.qpp-cobtn img { width: 42px; height: 42px; border-radius: 50%; object-fit: contain; padding: 8px; background: #ffffff1f; flex: none; }
.qpp-cobtn b { flex: 1; font-size: 15px; }
.qpp-co-page { background: radial-gradient(120% 45% at 50% -5%, color-mix(in srgb, var(--qpp-pur) 75%, transparent) 0, transparent 70%); }
.qpp-cp-top { position: relative; text-align: center; padding: 44px 18px 24px; overflow: hidden; }
.qpp-ring { position: absolute; left: 50%; top: -140px; width: 400px; height: 400px; margin-left: -200px; border-radius: 50%; border: 1px solid #ffffff12; pointer-events: none; }
.qpp-ring--2 { top: -90px; width: 300px; height: 300px; margin-left: -150px; border-color: color-mix(in srgb, var(--qpp-gold) 18%, transparent); }
.qpp-cp-logo { position: relative; width: 104px; height: 104px; margin: 0 auto; border-radius: 50%; display: grid; place-items: center; background: linear-gradient(150deg, color-mix(in srgb, var(--qpp-pur) 80%, #fff), color-mix(in srgb, var(--qpp-pur) 60%, #000)); box-shadow: 0 0 0 3px var(--qpp-navy), 0 0 0 5px var(--qpp-gold), 0 18px 40px -14px rgba(0, 0, 0, .8); }
.qpp-cp-logo img { width: 68%; height: auto; max-height: 68%; object-fit: contain; }
.qpp-cp-logo span { font-weight: 900; font-size: 38px; }
.qpp-cp-nm { position: relative; font-weight: 900; font-size: 23px; line-height: 1.1; margin: 16px 0 10px; color: #fff; }
.qpp-cp-mail { position: relative; display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border-radius: 999px; background: #ffffff14; border: 1px solid #ffffff26; font-size: 13px; max-width: 100%; }
.qpp-cp-mail span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qpp-cards--company { padding-top: 4px; }
.qpp-pill--edge::before { display: none; }
.qpp-pill--edge::after { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--c); }
.qpp-foot { padding: 26px 16px 30px; text-align: center; font-size: 12px; opacity: .6; margin: 0; }
</style>

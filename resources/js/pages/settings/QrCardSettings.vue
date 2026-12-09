<template>
  <div class="qcs">
    <header class="qcs__header">
      <div>
        <!-- Not <h1>: global CRM CSS forces h1 font-size -->
        <p class="qcs__title" role="heading" aria-level="1">QR card</p>
        <p class="qcs__sub">What clients see when they scan an agent's QR. Applies to every agent of {{ company || 'this company' }}.</p>
      </div>
      <div class="qcs__head-actions">
        <span v-if="dirty" class="qcs__unsaved">Unsaved changes</span>
        <button type="button" class="qcs__btn qcs__btn--ghost" :disabled="!dirty || saving" @click="reset">Undo changes</button>
        <button type="button" class="qcs__btn qcs__btn--primary" :disabled="!dirty || saving" @click="save">
          {{ saving ? 'Saving…' : 'Save changes' }}
        </button>
      </div>
    </header>

    <p v-if="notice" class="qcs__notice" :class="{ 'is-error': noticeError }" role="status">{{ notice }}</p>

    <div v-if="loading" class="qcs__loading">Loading…</div>

    <div v-else class="qcs__body">
      <div class="qcs__form">
        <section class="qcs__panel qcs__master" :class="{ 'is-on': form.is_enabled }">
          <label class="qcs__switch-row qcs__switch-row--master" for="qcs-is_enabled">
            <span>
              <b>QR card active</b>
              <small>{{ form.is_enabled
                ? 'Agents see their QR card in the sidebar, profile menu and profile page, and the public pages work.'
                : 'Off: agents don\'t see the QR card and the public pages show "not available". Set everything up, then switch it on.' }}</small>
            </span>
            <input id="qcs-is_enabled" v-model="form.is_enabled" class="qcs__toggle" type="checkbox" />
          </label>
        </section>

        <section class="qcs__panel">
          <p class="qcs__label">Link style</p>
          <div class="qcs__seg" role="radiogroup" aria-label="Link style">
            <button
              v-for="o in styleOptions"
              :key="o.value"
              type="button"
              role="radio"
              :aria-checked="form.link_style === o.value"
              :class="{ 'is-on': form.link_style === o.value }"
              @click="form.link_style = o.value"
            >
              <iconify-icon :icon="o.icon" /> {{ o.label }}
            </button>
          </div>
          <p class="qcs__help">{{ form.link_style === 'icons' ? 'Each link is a round icon; tapping it opens the link.' : 'Each link is a card with its icon, name and handle.' }}</p>
        </section>

        <section class="qcs__panel">
          <p class="qcs__label">Agent scan page shows</p>
          <label v-for="f in detailFields" :key="f.key" class="qcs__switch-row" :for="`qcs-${f.key}`">
            <span>{{ f.label }}</span>
            <input :id="`qcs-${f.key}`" v-model="form[f.key]" class="qcs__toggle" type="checkbox" />
          </label>
          <p class="qcs__help">Details come from each agent's profile; empty ones are hidden automatically. The company button opens the company links page, at the top and after the agent's details.</p>
        </section>

        <section class="qcs__panel">
          <p class="qcs__label">Company links page</p>
          <p class="qcs__help" style="margin: 0 0 10px">
            Public page with the logo, company name and all active links. It's the "homepage" in every agent's saved contact.
            <a :href="linksUrl" target="_blank" rel="noopener">{{ linksUrl }}</a>
          </p>
          <label class="qcs__field-label" for="qcs-company-email">Company email (optional)</label>
          <input id="qcs-company-email" v-model="form.company_email" class="qcs__input qcs__input--lg" type="email" maxlength="190" placeholder="info@company.com" />
          <p class="qcs__help">Leave empty to hide it.</p>
        </section>

        <section class="qcs__panel">
          <div class="qcs__panel-head">
            <p class="qcs__label">Social links</p>
            <span class="qcs__count">{{ form.links.filter((l) => l.enabled).length }} shown · {{ form.links.length }} total</span>
          </div>

          <p v-if="!form.links.length" class="qcs__empty">No links yet. Add WhatsApp, Instagram, your website and more.</p>

          <div v-for="(l, i) in form.links" :key="l.id" class="qcs__link" :class="{ 'is-off': !l.enabled }">
            <i class="qcs__link-icon" :style="iconStyle(l.platform)" v-html="platformOf(l.platform).svg" />
            <div class="qcs__link-fields">
              <input v-model="l.label" class="qcs__input qcs__input--name" type="text" maxlength="60" :aria-label="`Name of link ${i + 1}`" :placeholder="platformOf(l.platform).name" />
              <input v-model="l.url" class="qcs__input" type="text" maxlength="500" :aria-label="`Address of link ${i + 1}`" :placeholder="platformOf(l.platform).placeholder" />
              <small v-if="l.url && !normalizeUrl(l.platform, l.url)" class="qcs__bad">This link is not valid and won't be shown.</small>
            </div>
            <div class="qcs__link-ctl">
              <button type="button" class="qcs__icon-btn" :disabled="i === 0" aria-label="Move up" @click="move(i, -1)"><iconify-icon icon="lucide:chevron-up" /></button>
              <button type="button" class="qcs__icon-btn" :disabled="i === form.links.length - 1" aria-label="Move down" @click="move(i, 1)"><iconify-icon icon="lucide:chevron-down" /></button>
              <button type="button" class="qcs__icon-btn qcs__icon-btn--del" :aria-label="`Delete ${l.label || platformOf(l.platform).name}`" @click="remove(i)"><iconify-icon icon="lucide:trash-2" /></button>
              <input v-model="l.enabled" class="qcs__toggle" type="checkbox" :aria-label="`Show ${l.label || platformOf(l.platform).name}`" />
            </div>
          </div>

          <form v-if="adding" class="qcs__add" @submit.prevent="addLink">
            <label for="qcs-new-platform">Platform</label>
            <select id="qcs-new-platform" v-model="draft.platform" class="qcs__input">
              <option v-for="p in platforms" :key="p" :value="p">{{ platformOf(p).name }}</option>
            </select>
            <label for="qcs-new-label">Name shown on the page</label>
            <input id="qcs-new-label" v-model="draft.label" class="qcs__input" type="text" maxlength="60" :placeholder="`e.g. Dubai · ${platformOf(draft.platform).name}`" />
            <label for="qcs-new-url">Link</label>
            <input id="qcs-new-url" v-model="draft.url" class="qcs__input" type="text" maxlength="500" required :placeholder="platformOf(draft.platform).placeholder" />
            <small v-if="draft.url && !normalizeUrl(draft.platform, draft.url)" class="qcs__bad">Enter a web address (https://…) or, for WhatsApp, a phone number.</small>
            <div class="qcs__add-actions">
              <button type="submit" class="qcs__btn qcs__btn--primary" :disabled="!normalizeUrl(draft.platform, draft.url)">Add link</button>
              <button type="button" class="qcs__btn qcs__btn--ghost" @click="adding = false">Cancel</button>
            </div>
          </form>
          <button v-else type="button" class="qcs__btn qcs__btn--add" :disabled="form.links.length >= 30" @click="startAdd">
            <iconify-icon icon="lucide:plus" /> Add link
          </button>
        </section>
      </div>

      <aside class="qcs__preview">
        <p class="qcs__live"><span class="qcs__dot" />Live preview · what visitors see</p>
        <div class="qcs__seg qcs__seg--preview" role="tablist" aria-label="Preview page">
          <button type="button" role="tab" :aria-selected="previewView === 'agent'" :class="{ 'is-on': previewView === 'agent' }" @click="previewView = 'agent'">Agent page</button>
          <button type="button" role="tab" :aria-selected="previewView === 'company'" :class="{ 'is-on': previewView === 'company' }" @click="previewView = 'company'">Company page</button>
          <button type="button" role="tab" :aria-selected="previewView === 'qr'" :class="{ 'is-on': previewView === 'qr' }" @click="previewView = 'qr'">QR card</button>
        </div>
        <MyQrCard v-if="previewView === 'qr' && previewUrl" :preview-profile="previewProfile" :preview-url="previewUrl" :preview-qr-url="previewQrUrl" :preview-qr-text="previewQrText" />
        <QrCardPagePreview v-else :profile="previewProfile" :settings="form" :view="previewView === 'qr' ? 'agent' : previewView" />
        <p class="qcs__help qcs__help--center">
          {{ previewView === 'qr' ? 'The QR card agents open from "Scan QR". Scanning it saves the agent as a contact on the client’s phone.' : 'Shown with your own profile. Each agent sees their own details.' }}
        </p>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import api from '@/plugins/axios'
import QrCardPagePreview from '@/components/qr-card/QrCardPagePreview.vue'
import MyQrCard from '@/components/qr-card/MyQrCard.vue'
import { platformOf, normalizeUrl } from '@/components/qr-card/qrCardPlatforms.js'
import { refreshQrCardStatus } from '@/composables/useQrCardStatus.js'

const loading = ref(true)
const saving = ref(false)
const notice = ref('')
const noticeError = ref(false)
const company = ref('')
const platforms = ref([])
const previewProfile = ref({})
const previewUrl = ref('')
const previewQrUrl = ref('')
const previewQrText = ref('')
const saved = ref('')
const adding = ref(false)
const previewView = ref('agent')
const linksUrl = computed(() => previewProfile.value.links_url || `${window.location.origin}/links`)

const form = reactive({
  is_enabled: false,
  show_social_links: true,
  show_company_link: true,
  company_email: '',
  link_style: 'icons',
  show_mobile: true,
  show_whatsapp: true,
  show_email: true,
  show_branch: true,
  show_save_contact: true,
  links: [],
})
const draft = reactive({ platform: 'whatsapp', label: '', url: '' })

const styleOptions = [
  { value: 'icons', label: 'Icons only', icon: 'lucide:layout-grid' },
  { value: 'cards', label: 'Icon + label', icon: 'lucide:rows-3' },
]
const detailFields = [
  { key: 'show_mobile', label: 'Mobile number & call button' },
  { key: 'show_whatsapp', label: 'WhatsApp button' },
  { key: 'show_email', label: 'Email' },
  { key: 'show_branch', label: 'Branch' },
  { key: 'show_save_contact', label: 'Save contact button' },
  { key: 'show_social_links', label: 'Social links' },
  { key: 'show_company_link', label: 'Company links page button' },
]

const snapshot = () => JSON.stringify(form)
const dirty = computed(() => !loading.value && snapshot() !== saved.value)

function apply(s) {
  Object.assign(form, {
    is_enabled: !!s.is_enabled,
    show_social_links: s.show_social_links !== false,
    show_company_link: s.show_company_link !== false,
    company_email: s.company_email || '',
    link_style: s.link_style || 'icons',
    show_mobile: !!s.show_mobile,
    show_whatsapp: !!s.show_whatsapp,
    show_email: !!s.show_email,
    show_branch: !!s.show_branch,
    show_save_contact: !!s.show_save_contact,
    links: (s.links || []).map((l) => ({ id: l.id, platform: l.platform, label: l.label || '', url: l.url || '', enabled: !!l.enabled })),
  })
  saved.value = snapshot()
}

function flash(msg, isError = false) {
  notice.value = msg
  noticeError.value = isError
  setTimeout(() => { if (notice.value === msg) notice.value = '' }, 4000)
}

async function load() {
  loading.value = true
  try {
    const { data } = await api.get('/qr-card/settings')
    platforms.value = data.platforms || []
    previewProfile.value = data.preview_profile || {}
    previewUrl.value = data.preview_url || ''
    previewQrUrl.value = data.preview_qr_url || ''
    previewQrText.value = data.preview_qr_text || ''
    company.value = data.company || ''
    apply(data.settings || {})
  } catch {
    flash('Could not load QR card settings.', true)
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  try {
    const { data } = await api.put('/qr-card/settings', { ...form, links: form.links.map(({ platform, label, url, enabled, id }) => ({ id, platform, label, url, enabled })) })
    apply(data.settings || {})
    refreshQrCardStatus()
    const state = form.is_enabled ? 'QR card is active for every agent.' : 'QR card is off — agents don\'t see it.'
    flash(data.dropped ? `Saved. ${data.dropped} invalid link(s) were removed. ${state}` : `Saved. ${state}`)
  } catch (e) {
    flash(e?.response?.data?.message || 'Could not save. Please check the links and try again.', true)
  } finally {
    saving.value = false
  }
}

function reset() {
  apply(JSON.parse(saved.value))
  adding.value = false
}

function move(i, dir) {
  const j = i + dir
  if (j < 0 || j >= form.links.length) return
  const [item] = form.links.splice(i, 1)
  form.links.splice(j, 0, item)
}

function remove(i) {
  form.links.splice(i, 1)
}

function startAdd() {
  Object.assign(draft, { platform: 'whatsapp', label: '', url: '' })
  adding.value = true
}

function addLink() {
  if (!normalizeUrl(draft.platform, draft.url)) return
  form.links.push({
    id: Math.random().toString(36).slice(2, 12),
    platform: draft.platform,
    label: draft.label.trim(),
    url: draft.url.trim(),
    enabled: true,
  })
  adding.value = false
}

function iconStyle(platform) {
  const p = platformOf(platform)
  return { background: p.soft }
}

function beforeUnload(e) {
  if (dirty.value) {
    e.preventDefault()
    e.returnValue = ''
  }
}

onBeforeRouteLeave(() => (dirty.value ? window.confirm('You have unsaved QR card changes. Leave without saving?') : true))
onMounted(() => {
  load()
  window.addEventListener('beforeunload', beforeUnload)
})
onBeforeUnmount(() => window.removeEventListener('beforeunload', beforeUnload))
</script>

<style scoped>
.qcs { padding: 20px clamp(12px, 2.5vw, 28px) 40px; max-width: 1240px; }
.qcs__header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 14px; margin-bottom: 18px; }
.qcs__title { margin: 0; font-size: 28px; font-weight: 800; color: #171717; line-height: 1.1; }
.qcs__sub { margin: 4px 0 0; color: #6b6380; font-size: 14px; max-width: 62ch; }
.qcs__head-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.qcs__unsaved { font-size: 13px; font-weight: 700; color: #b45309; }
.qcs__btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 42px; padding: 0 16px; border-radius: 12px; font-weight: 700; font-size: 14px; cursor: pointer; border: 1px solid transparent; }
.qcs__btn:disabled { opacity: .5; cursor: not-allowed; }
.qcs__btn--primary { background: var(--brand-primary, #733E87); color: #fff; }
.qcs__btn--ghost { background: #fff; border-color: #e7dcec; color: #3f2148; }
.qcs__btn--add { width: 100%; margin-top: 12px; background: var(--primary-soft, #f7f2f8); color: var(--brand-primary, #733E87); border: 1px dashed #d4c0de; }
.qcs__notice { margin: 0 0 14px; padding: 10px 14px; border-radius: 12px; background: #ecfdf3; color: #067647; font-size: 14px; font-weight: 600; }
.qcs__notice.is-error { background: #fef3f2; color: #b42318; }
.qcs__loading { padding: 40px; text-align: center; color: #6b6380; }
.qcs__body { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 22px; align-items: start; }
@media (max-width: 1000px) { .qcs__body { grid-template-columns: minmax(0, 1fr); } }
.qcs__form { display: grid; gap: 14px; }
.qcs__panel { background: #fff; border: 1px solid #ece6f0; border-radius: 18px; padding: 16px 18px; }
.qcs__panel-head { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; }
.qcs__label { margin: 0 0 10px; font-weight: 800; font-size: 15px; color: #171717; }
.qcs__count { font-size: 13px; color: #6b6380; }
.qcs__help { margin: 8px 0 0; font-size: 13px; color: #6b6380; }
.qcs__help--center { text-align: center; }
.qcs__seg { display: grid; grid-template-columns: 1fr 1fr; padding: 4px; border-radius: 12px; background: #f3eff6; max-width: 420px; }
.qcs__seg button { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 40px; border: 0; border-radius: 9px; background: transparent; color: #6b6380; font-weight: 700; font-size: 14px; cursor: pointer; }
.qcs__seg button.is-on { background: var(--brand-primary, #733E87); color: #fff; }
.qcs__switch-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 0; font-size: 14px; color: #262140; cursor: pointer; }
.qcs__switch-row + .qcs__switch-row { border-top: 1px solid #f3eff6; }
.qcs__toggle { appearance: none; -webkit-appearance: none; flex: none; width: 44px; height: 26px; border-radius: 13px; background: #d9d3df; position: relative; cursor: pointer; margin: 0; transition: background .2s; }
.qcs__toggle::after { content: ""; position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; transition: left .2s; box-shadow: 0 1px 2px rgba(0, 0, 0, .2); }
.qcs__toggle:checked { background: var(--brand-primary, #733E87); }
.qcs__toggle:checked::after { left: 21px; }
.qcs__toggle:focus-visible, .qcs__btn:focus-visible, .qcs__icon-btn:focus-visible, .qcs__seg button:focus-visible { outline: 2px solid #d4af37; outline-offset: 2px; }
.qcs__empty { margin: 0; padding: 14px; border-radius: 12px; background: #faf8fb; color: #6b6380; font-size: 14px; text-align: center; }
.qcs__link { display: grid; grid-template-columns: 40px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 10px 0; }
.qcs__link + .qcs__link { border-top: 1px solid #f3eff6; }
.qcs__link.is-off .qcs__link-icon, .qcs__link.is-off .qcs__link-fields { opacity: .5; }
.qcs__link-icon { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; }
.qcs__link-icon :deep(svg) { width: 22px; height: 22px; }
.qcs__link-fields { display: grid; gap: 4px; min-width: 0; }
.qcs__input { width: 100%; min-height: 36px; font-size: 14px; border: 1px solid #e2dbe8; border-radius: 9px; padding: 6px 10px; color: #262140; background: #fff; }
.qcs__input:focus { outline: none; border-color: var(--brand-primary, #733E87); box-shadow: 0 0 0 3px rgba(115, 62, 135, .12); }
.qcs__input--name { font-weight: 700; border-color: transparent; padding-left: 2px; }
.qcs__input--name:hover, .qcs__input--name:focus { border-color: #e2dbe8; padding-left: 10px; }
.qcs__bad { color: #b42318; font-size: 12px; }
.qcs__link-ctl { display: flex; align-items: center; gap: 4px; }
.qcs__icon-btn { width: 32px; height: 32px; border-radius: 9px; border: 1px solid #ece6f0; background: #fff; color: #6b6380; display: grid; place-items: center; cursor: pointer; font-size: 15px; }
.qcs__icon-btn:hover:not(:disabled) { color: var(--brand-primary, #733E87); }
.qcs__icon-btn:disabled { opacity: .35; cursor: default; }
.qcs__icon-btn--del:hover { color: #b42318 !important; }
.qcs__add { display: grid; gap: 4px; margin-top: 12px; padding: 14px; border-radius: 14px; background: #faf8fb; border: 1px solid #ece6f0; }
.qcs__add label { font-size: 13px; color: #6b6380; margin-top: 6px; }
.qcs__add .qcs__input { font-size: 16px; min-height: 42px; }
.qcs__add-actions { display: flex; gap: 8px; margin-top: 10px; }
.qcs__preview { position: sticky; top: 84px; padding: 16px; border-radius: 20px; background: #f4f1f6; border: 1px solid #ece6f0; }
@media (max-width: 1000px) { .qcs__preview { position: static; } }
.qcs__master { border-width: 2px; border-color: #f1d9a8; background: #fffbf2; }
.qcs__master.is-on { border-color: #a6e4c1; background: #f1fbf5; }
.qcs__switch-row--master { padding: 2px 0; }
.qcs__switch-row--master b { display: block; font-size: 16px; color: #171717; }
.qcs__switch-row--master small { display: block; margin-top: 2px; font-size: 13px; color: #6b6380; max-width: 60ch; }
.qcs__field-label { display: block; font-size: 13px; font-weight: 700; color: #3f2148; margin-bottom: 4px; }
.qcs__input--lg { font-size: 16px; min-height: 42px; max-width: 420px; }
.qcs__seg--preview { margin: 0 auto 12px; max-width: 300px; }
.qcs__live { display: flex; align-items: center; gap: 8px; margin: 0 0 12px; font-size: 13px; font-weight: 700; color: #6b6380; }
.qcs__dot { width: 8px; height: 8px; border-radius: 50%; background: #1fbf6a; box-shadow: 0 0 0 4px rgba(31, 191, 106, .2); }
@media (max-width: 560px) {
  .qcs__link { grid-template-columns: 36px minmax(0, 1fr); }
  .qcs__link-ctl { grid-column: 1 / -1; justify-content: flex-end; }
}
@media (prefers-reduced-motion: reduce) { .qcs__toggle, .qcs__toggle::after { transition: none; } }
</style>

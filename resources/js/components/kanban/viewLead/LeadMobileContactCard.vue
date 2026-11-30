<template>
    <div
        class="lm-contact-card"
        :class="{
            'lm-contact-card--hero': variant === 'hero',
            'lm-contact-card--compact': variant !== 'hero',
        }"
    >
        <div class="lm-avatar" aria-hidden="true">{{ initials }}</div>

        <div class="lm-body min-w-0">
            <div class="lm-name-row">
                <span v-if="lead?.salutation" class="lm-salutation">{{ lead.salutation }}</span>
                <div class="lm-name">{{ displayName }}</div>
            </div>

            <!-- Primary phone -->
            <div v-if="lead?.work_phone" class="lm-meta-line">
                <span class="lm-flag" aria-hidden="true">{{ phoneFlag(lead.work_phone) }}</span>
                <span v-if="variant === 'hero'" class="lm-meta-label">Primary</span>
                <a
                    v-if="canView"
                    :href="'tel:' + lead.work_phone"
                    class="lm-meta-text"
                >{{ lead.work_phone }}</a>
                <span v-else class="lm-meta-text">
                    {{ lead.work_phone?.slice(0, 3) || '' }}
                    <span class="blurred-stars">{{ maskValue(lead.work_phone?.slice(3)) }}</span>
                </span>
                <!-- Compact/mobile keeps inline actions; hero uses the large buttons on the right -->
                <template v-if="canView && variant !== 'hero'">
                    <a
                        :href="'tel:' + lead.work_phone"
                        class="lm-action lm-action--call"
                        title="Call"
                        aria-label="Call"
                    >
                        <iconify-icon icon="lucide:phone" width="12" height="12" />
                    </a>
                    <a
                        v-if="whatsappUrl(lead.work_phone)"
                        :href="whatsappUrl(lead.work_phone)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="lm-action lm-action--wa"
                        title="Chat on WhatsApp"
                        aria-label="Chat on WhatsApp"
                    >
                        <iconify-icon icon="logos:whatsapp-icon" width="13" height="13" />
                    </a>
                </template>
            </div>

            <!-- Secondary phone -->
            <div v-if="lead?.work_phone_2" class="lm-meta-line">
                <span class="lm-flag" aria-hidden="true">{{ phoneFlag(lead.work_phone_2) }}</span>
                <span v-if="variant === 'hero'" class="lm-meta-label">Secondary</span>
                <a
                    v-if="canView"
                    :href="'tel:' + lead.work_phone_2"
                    class="lm-meta-text"
                >{{ lead.work_phone_2 }}</a>
                <span v-else class="lm-meta-text">
                    {{ lead.work_phone_2?.slice(0, 3) || '' }}
                    <span class="blurred-stars">{{ maskValue(lead.work_phone_2?.slice(3)) }}</span>
                </span>
                <template v-if="canView && variant !== 'hero'">
                    <a
                        :href="'tel:' + lead.work_phone_2"
                        class="lm-action lm-action--call"
                        title="Call"
                        aria-label="Call secondary"
                    >
                        <iconify-icon icon="lucide:phone" width="12" height="12" />
                    </a>
                    <a
                        v-if="whatsappUrl(lead.work_phone_2)"
                        :href="whatsappUrl(lead.work_phone_2)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="lm-action lm-action--wa"
                        title="Chat on WhatsApp"
                        aria-label="Chat on WhatsApp secondary"
                    >
                        <iconify-icon icon="logos:whatsapp-icon" width="13" height="13" />
                    </a>
                </template>
            </div>

            <!-- Primary email -->
            <div v-if="lead?.email" class="lm-meta-line">
                <iconify-icon icon="lucide:mail" class="lm-meta-icon" aria-hidden="true" />
                <span v-if="variant === 'hero'" class="lm-meta-label">Email</span>
                <a
                    v-if="canView"
                    :href="'mailto:' + lead.email"
                    class="lm-meta-text"
                >{{ lead.email }}</a>
                <span v-else class="lm-meta-text">
                    {{ lead.email?.slice(0, 3) || '' }}
                    <span class="blurred-stars">{{ maskValue(lead.email?.slice(3)) }}</span>
                </span>
            </div>

            <!-- Secondary email -->
            <div v-if="lead?.secondary_email" class="lm-meta-line">
                <iconify-icon icon="lucide:mail" class="lm-meta-icon" aria-hidden="true" />
                <span v-if="variant === 'hero'" class="lm-meta-label">Alt email</span>
                <a
                    v-if="canView"
                    :href="'mailto:' + lead.secondary_email"
                    class="lm-meta-text"
                >{{ lead.secondary_email }}</a>
                <span v-else class="lm-meta-text">
                    {{ lead.secondary_email?.slice(0, 3) || '' }}
                    <span class="blurred-stars">{{ maskValue(lead.secondary_email?.slice(3)) }}</span>
                </span>
            </div>

            <!-- WhatsApp username -->
            <div v-if="lead?.whatsapp_username" class="lm-meta-line">
                <iconify-icon icon="logos:whatsapp-icon" class="lm-meta-icon" width="14" height="14" aria-hidden="true" />
                <span v-if="variant === 'hero'" class="lm-meta-label">WhatsApp</span>
                <a
                    v-if="canView"
                    :href="whatsappUsernameUrl(lead.whatsapp_username)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="lm-meta-text"
                >@{{ lead.whatsapp_username }}</a>
                <span v-else class="lm-meta-text">
                    @{{ lead.whatsapp_username.slice(0, 3) }}
                    <span class="blurred-stars">{{ maskValue(lead.whatsapp_username.slice(3)) }}</span>
                </span>
            </div>
        </div>

        <div v-if="variant === 'hero' && canView && lead?.work_phone" class="lm-hero-actions">
            <a
                :href="'tel:' + lead.work_phone"
                class="lm-hero-action lm-hero-action--call"
                title="Call"
                aria-label="Call"
            >
                <iconify-icon icon="lucide:phone" width="20" height="20" />
            </a>
            <a
                v-if="whatsappUrl(lead.work_phone)"
                :href="whatsappUrl(lead.work_phone)"
                target="_blank"
                rel="noopener noreferrer"
                class="lm-hero-action lm-hero-action--wa"
                title="Chat on WhatsApp"
                aria-label="Chat on WhatsApp"
            >
                <iconify-icon icon="logos:whatsapp-icon" width="22" height="22" />
            </a>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
    lead: { type: Object, default: null },
    /** compact = mobile inline actions; hero = desktop contact card with right actions */
    variant: { type: String, default: 'compact' },
})

const user = ref((() => {
    try {
        return JSON.parse(localStorage.getItem('user') || '{}')
    } catch {
        return {}
    }
})())

const canView = computed(() => {
    if (!user.value?.roles) return false
    const isAdmin =
        user.value.roles.includes('super_admin') ||
        user.value.roles.includes('admin') ||
        user.value.roles.includes('branch_admin')
    const isResponsible = Number(props.lead?.responsible_person_id) === Number(user.value.id)
    return isAdmin || isResponsible
})

const displayName = computed(() => {
    const first = String(props.lead?.first_name || '').trim()
    const last = String(props.lead?.last_name || '').trim()
    const full = [first, last].filter(Boolean).join(' ')
    const name = full || props.lead?.lead_name || '—'
    // Phone compact view kept the previous lowercase style
    return props.variant === 'hero' ? name : String(name).toLowerCase()
})

const initials = computed(() => {
    const first = String(props.lead?.first_name || '').trim()
    const last = String(props.lead?.last_name || '').trim()
    const toCase = (value) => (props.variant === 'hero' ? value.toUpperCase() : value.toLowerCase())
    if (first || last) {
        const chars = `${first.charAt(0)}${last.charAt(0)}` || first.slice(0, 2)
        return toCase(chars)
    }
    const name = String(props.lead?.lead_name || '').trim()
    const parts = name.split(/\s+/).filter(Boolean)
    if (parts.length >= 2) return toCase(`${parts[0].charAt(0)}${parts[1].charAt(0)}`)
    return toCase(name.slice(0, 2) || '?')
})

function phoneFlag(phone) {
    const digits = String(phone || '').replace(/\D/g, '')
    if (digits.startsWith('971') || digits.startsWith('00971')) return '🇦🇪'
    if (digits.startsWith('966')) return '🇸🇦'
    if (digits.startsWith('974')) return '🇶🇦'
    if (digits.startsWith('965')) return '🇰🇼'
    if (digits.startsWith('973')) return '🇧🇭'
    if (digits.startsWith('968')) return '🇴🇲'
    if (digits.startsWith('20')) return '🇪🇬'
    if (digits.startsWith('90')) return '🇹🇷'
    if (digits.startsWith('91')) return '🇮🇳'
    if (digits.startsWith('44')) return '🇬🇧'
    if (digits.startsWith('1')) return '🇺🇸'
    return '🇦🇪'
}

function whatsappUrl(phone) {
    if (!phone) return ''
    const digits = String(phone).replace(/\D/g, '')
    if (!digits) return ''
    return `https://wa.me/${digits}`
}

function whatsappUsernameUrl(username) {
    if (!username) return '#'
    return `https://wa.me/${encodeURIComponent(String(username).replace(/^@/, ''))}`
}

function maskValue(value) {
    if (!value) return ''
    return '*'.repeat(Math.min(String(value).length, 8))
}
</script>

<style scoped>
.lm-contact-card {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 2px 0 0;
}

.lm-contact-card--hero {
    align-items: flex-start;
    gap: 16px;
    padding: 16px 18px;
    border: 1px solid var(--color-border);
    border-radius: 14px;
    background:
        radial-gradient(120% 90% at 0% 0%, rgba(var(--color-primary-rgb), 0.07) 0%, transparent 55%),
        var(--color-surface);
    box-shadow:
        0 1px 0 rgba(255, 255, 255, 0.95) inset,
        0 6px 18px rgba(var(--color-primary-rgb), 0.06);
}

.lm-avatar {
    flex: 0 0 auto;
    width: 44px;
    height: 44px;
    border-radius: 999px;
    display: grid;
    place-items: center;
    background: var(--color-primary-soft);
    color: var(--color-primary);
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 0.01em;
    line-height: 1;
}

.lm-contact-card--hero .lm-avatar {
    width: 58px;
    height: 58px;
    font-size: 18px;
    margin-top: 2px;
    background: var(--gradient-primary);
    color: var(--color-on-primary);
    box-shadow: 0 8px 18px rgba(var(--color-primary-rgb), 0.28);
}

.lm-body {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding-top: 1px;
}

.lm-contact-card--hero .lm-body {
    gap: 7px;
    padding-top: 0;
}

.lm-name-row {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 6px 8px;
    min-width: 0;
    margin-bottom: 2px;
}

.lm-name {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.25;
    color: var(--color-text-primary);
    word-break: break-word;
}

.lm-contact-card--compact .lm-name {
    text-transform: lowercase;
}

.lm-contact-card--hero .lm-name {
    font-size: 14px;
    font-weight: 700;
    letter-spacing: -0.01em;
    line-height: 1.2;
    text-transform: none;
}

.lm-salutation {
    flex: 0 0 auto;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--color-text-secondary);
    line-height: 1.2;
}

.lm-contact-card--hero .lm-salutation {
    font-size: 11px;
    color: var(--color-primary);
}

.lm-contact-card--compact .lm-avatar {
    text-transform: lowercase;
}

.lm-meta-line {
    display: flex;
    align-items: center;
    gap: 6px;
    min-width: 0;
}

.lm-flag {
    flex: 0 0 auto;
    font-size: 12px;
    line-height: 1;
}

.lm-meta-icon {
    flex: 0 0 auto;
    font-size: 13px;
    color: var(--color-text-secondary);
}

.lm-meta-label {
    flex: 0 0 auto;
    min-width: 62px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--color-text-muted);
}

.lm-meta-text {
    flex: 0 1 auto;
    min-width: 0;
    font-size: 12.5px;
    font-weight: 500;
    line-height: 1.3;
    color: var(--color-text-secondary);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    text-decoration: none;
}

.lm-contact-card--hero .lm-meta-text {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--color-text-primary);
}

a.lm-meta-text:hover {
    color: var(--color-primary);
}

.lm-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 999px;
    flex-shrink: 0;
    text-decoration: none;
    margin-left: 1px;
}

.lm-action--call {
    background: rgba(var(--color-primary-rgb), 0.1);
    color: var(--color-primary);
}

.lm-action--wa {
    background: rgba(37, 211, 102, 0.12);
}

.lm-hero-actions {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    flex: 0 0 auto;
    margin-left: auto;
    padding-top: 4px;
}

.lm-hero-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 999px;
    text-decoration: none;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.lm-hero-action:hover {
    transform: translateY(-1px);
}

.lm-hero-action--call {
    background: var(--color-primary-soft);
    color: var(--color-primary);
    box-shadow: 0 4px 12px rgba(var(--color-primary-rgb), 0.12);
}

.lm-hero-action--wa {
    background: rgba(37, 211, 102, 0.14);
    box-shadow: 0 4px 12px rgba(37, 211, 102, 0.16);
}

.blurred-stars {
    letter-spacing: 1px;
    filter: blur(2px);
    user-select: none;
}

.min-w-0 {
    min-width: 0;
}
</style>

<template>
    <div class="lm-contact-card">
        <div class="lm-avatar" aria-hidden="true">{{ initials }}</div>

        <div class="lm-body min-w-0">
            <div class="lm-name">{{ displayName }}</div>

            <div v-if="lead?.work_phone" class="lm-meta-line">
                <span class="lm-flag" aria-hidden="true">{{ phoneFlag(lead.work_phone) }}</span>
                <a
                    v-if="canView"
                    :href="'tel:' + lead.work_phone"
                    class="lm-meta-text"
                >{{ lead.work_phone }}</a>
                <span v-else class="lm-meta-text">
                    {{ lead.work_phone?.slice(0, 3) || '' }}
                    <span class="blurred-stars">{{ maskValue(lead.work_phone?.slice(3)) }}</span>
                </span>
                <template v-if="canView">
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

            <div v-if="lead?.email" class="lm-meta-line">
                <iconify-icon icon="lucide:mail" class="lm-meta-icon" aria-hidden="true" />
                <span v-if="canView" class="lm-meta-text">{{ lead.email }}</span>
                <span v-else class="lm-meta-text">
                    {{ lead.email?.slice(0, 3) || '' }}
                    <span class="blurred-stars">{{ maskValue(lead.email?.slice(3)) }}</span>
                </span>
            </div>

            <div v-if="lead?.work_phone_2" class="lm-meta-line">
                <span class="lm-flag" aria-hidden="true">{{ phoneFlag(lead.work_phone_2) }}</span>
                <a
                    v-if="canView"
                    :href="'tel:' + lead.work_phone_2"
                    class="lm-meta-text"
                >{{ lead.work_phone_2 }}</a>
                <span v-else class="lm-meta-text">
                    {{ lead.work_phone_2?.slice(0, 3) || '' }}
                    <span class="blurred-stars">{{ maskValue(lead.work_phone_2?.slice(3)) }}</span>
                </span>
                <template v-if="canView">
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

            <div v-if="lead?.secondary_email" class="lm-meta-line">
                <iconify-icon icon="lucide:mail" class="lm-meta-icon" aria-hidden="true" />
                <span v-if="canView" class="lm-meta-text">{{ lead.secondary_email }}</span>
                <span v-else class="lm-meta-text">
                    {{ lead.secondary_email?.slice(0, 3) || '' }}
                    <span class="blurred-stars">{{ maskValue(lead.secondary_email?.slice(3)) }}</span>
                </span>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
    lead: { type: Object, default: null },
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
    return (full || props.lead?.lead_name || '—').toLowerCase()
})

const initials = computed(() => {
    const first = String(props.lead?.first_name || '').trim()
    const last = String(props.lead?.last_name || '').trim()
    if (first || last) {
        return `${first.charAt(0)}${last.charAt(0)}`.toLowerCase() || first.slice(0, 2).toLowerCase()
    }
    const name = String(props.lead?.lead_name || '').trim()
    const parts = name.split(/\s+/).filter(Boolean)
    if (parts.length >= 2) return `${parts[0].charAt(0)}${parts[1].charAt(0)}`.toLowerCase()
    return name.slice(0, 2).toLowerCase() || '?'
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

.lm-avatar {
    flex: 0 0 auto;
    width: 44px;
    height: 44px;
    border-radius: 999px;
    display: grid;
    place-items: center;
    background: #efeaf7;
    color: #5b2d8e;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 0.01em;
    text-transform: lowercase;
    line-height: 1;
}

.lm-body {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding-top: 1px;
}

.lm-name {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.25;
    color: #1a1a1a;
    word-break: break-word;
    text-transform: lowercase;
}

.lm-meta-line {
    display: flex;
    align-items: center;
    gap: 5px;
    min-width: 0;
}

.lm-flag {
    flex: 0 0 auto;
    font-size: 12px;
    line-height: 1;
}

.lm-meta-icon {
    flex: 0 0 auto;
    font-size: 12px;
    color: #8b8b8b;
}

.lm-meta-text {
    flex: 0 1 auto;
    min-width: 0;
    font-size: 12.5px;
    font-weight: 450;
    line-height: 1.3;
    color: #8b8b8b;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    text-decoration: none;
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
    background: rgba(91, 45, 142, 0.1);
    color: #5b2d8e;
}

.lm-action--wa {
    background: rgba(37, 211, 102, 0.12);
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

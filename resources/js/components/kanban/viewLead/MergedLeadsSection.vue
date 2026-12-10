<template>
    <!-- Same frame and type as the Responsible card above; the whole strip opens the details popup. -->
    <button
        v-if="count"
        type="button"
        class="ml"
        :class="{ 'is-open': popover.show.value }"
        :aria-label="`Show ${count} merged lead${count === 1 ? '' : 's'}`"
        @click.stop="popover.open(leadId, $event.currentTarget)"
        @pointerenter="popover.hoverOpen(leadId, $event)"
        @pointerleave="popover.hoverLeave"
    >
        <span class="ml__icon" aria-hidden="true">
            <iconify-icon icon="lucide:git-merge" />
        </span>
        <span class="ml__copy">
            <span class="ml__label">Merged leads</span>
            <span class="ml__text">{{ count }} lead{{ count === 1 ? '' : 's' }} merged into this one</span>
        </span>
        <span class="ml__count">{{ count }}</span>
        <iconify-icon icon="lucide:chevron-right" class="ml__chev" aria-hidden="true" />
    </button>

    <MergedLeadsModal
        v-model="popover.show.value"
        :lead-id="popover.leadId.value"
        :trigger-element="popover.trigger.value"
        :z-index="12500"
        openable
        @hover-enter="popover.cancelClose"
        @hover-leave="popover.hoverLeave"
        @open-lead="open"
    />

    <MergedLeadViewModal
        v-model="showView"
        :parent-id="leadId"
        :merged-id="selectedId"
        :elevated="elevated"
    />
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import api from '@/plugins/axios'
import MergedLeadViewModal from './MergedLeadViewModal.vue'
import MergedLeadsModal from '../leadList/MergedLeadsModal.vue'
import { useMergedLeadsPopover } from '../leadList/composables/useMergedLeadsPopover'

const props = defineProps({ leadId: { type: Number, required: true } })

const ELEVATED_ROLES = ['super_admin', 'admin', 'branch_admin']

const popover = useMergedLeadsPopover()
const count = ref(0)
const elevatedFromApi = ref(null)
const showView = ref(false)
const selectedId = ref(null)

const elevatedLocal = computed(() => {
    try {
        const user = JSON.parse(localStorage.getItem('user') || '{}')
        const roles = Array.isArray(user.roles)
            ? user.roles.map((r) => (typeof r === 'string' ? r : r?.name)).filter(Boolean)
            : []
        return roles.some((r) => ELEVATED_ROLES.includes(r))
    } catch {
        return false
    }
})

/** Prefer server flag so UI cannot elevate itself. */
const elevated = computed(() => (
    elevatedFromApi.value === null ? elevatedLocal.value : !!elevatedFromApi.value
))

function open(item) {
    if (!item?.id) return
    selectedId.value = item.id
    showView.value = true
}

async function load() {
    count.value = 0
    elevatedFromApi.value = null
    popover.show.value = false
    if (!props.leadId) return
    try {
        const res = await api.get(`/leads/${props.leadId}/merged-leads`)
        count.value = (res.data?.data || []).length
        if (typeof res.data?.meta?.elevated_merged_view === 'boolean') {
            elevatedFromApi.value = res.data.meta.elevated_merged_view
        }
    } catch {
        count.value = 0
    }
}

watch(() => props.leadId, load, { immediate: true })
defineExpose({ reload: load })
</script>

<style scoped>
/* Matches the Responsible card: Montserrat 12px, same frame; only weight and colour vary. */
.ml {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    margin: 0 0 10px;
    padding: 9px 12px;
    border: 1px solid rgba(var(--color-primary-rgb), 0.14);
    border-radius: 12px;
    background: var(--color-surface, #fff);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    font-family: 'Montserrat', sans-serif;
    font-size: 12px;
    line-height: 1.3;
    text-align: left;
    cursor: pointer;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.ml:hover,
.ml.is-open {
    border-color: rgba(var(--color-primary-rgb), 0.28);
    box-shadow: 0 4px 14px -8px rgba(var(--color-primary-rgb), 0.3);
}

.ml:focus-visible {
    outline: 2px solid var(--color-primary);
    outline-offset: 2px;
}

.ml__icon {
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    width: 32px;
    height: 32px;
    border-radius: 999px;
    background: rgba(var(--color-primary-rgb), 0.08);
    color: var(--color-primary);
    font-size: 15px;
}

.ml__copy {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}

.ml__label {
    color: #8b8498;
    font-weight: 600;
}

.ml__text {
    overflow: hidden;
    color: #1c1424;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.ml__count {
    flex: 0 0 auto;
    padding: 1px 8px;
    border-radius: 999px;
    background: rgba(var(--color-primary-rgb), 0.08);
    color: var(--color-primary);
    font-weight: 700;
}

.ml__chev {
    flex: 0 0 auto;
    font-size: 14px;
    color: #b9b0c3;
}
</style>

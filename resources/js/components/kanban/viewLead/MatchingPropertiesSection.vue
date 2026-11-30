<template>
    <div
        v-if="lead?.id"
        id="lead-section-matching"
        class="matching-properties-section info-section"
        :class="{ 'matching-properties-section--compact': compact }"
    >
        <div v-if="!compact" class="info-section-title">Matching Property</div>

        <div v-if="loading" class="matching-empty-hint">Loading matches…</div>
        <div v-else-if="resolvingIntegration" class="matching-empty-hint">Loading project from integration…</div>
        <div v-else-if="error" class="matching-empty-hint">{{ error }}</div>
        <div v-else-if="integrationMissingProject && !scoredMode && !listings.length" class="matching-empty-hint">...</div>
        <div v-else-if="!hasSearchCriteria && !scoredMode && !listings.length" class="matching-empty-hint">Add budget, area or bedrooms to see matching homes.</div>
        <div v-else-if="!listings.length" class="matching-empty-hint">No matching listings found.</div>

        <template v-else-if="compact && primaryListing">
            <a
                :href="`/property-details/${primaryListing.id}`"
                class="matching-compact-card matching-card-link"
                :data-listing-id="primaryListing.id"
                @click.stop="onMatchingCardClick($event, primaryListing)"
            >
                <div class="matching-compact-copy min-w-0">
                    <div class="matching-compact-title">{{ compactTitle(primaryListing) }}</div>
                    <div class="matching-compact-meta">{{ compactMeta(primaryListing) }}</div>
                    <div class="matching-compact-price">
                        {{ formatPrice(primaryListing.price) }}
                        <span class="matching-currency">AED</span>
                    </div>
                </div>
                <div class="matching-compact-media">
                    <img
                        v-if="primaryListing.main_image"
                        :src="primaryListing.main_image"
                        alt=""
                        class="matching-compact-img"
                        loading="lazy"
                        @error="onImgError"
                    />
                    <div v-else class="matching-compact-img matching-card-img--placeholder">
                        <iconify-icon icon="lucide:image-off" width="16" height="16"></iconify-icon>
                    </div>
                    <span
                        v-if="primaryListing.match_score != null"
                        class="matching-compact-score"
                    >{{ primaryListing.match_score }}% Match</span>
                </div>
            </a>
            <div class="matching-more-wrap matching-more-wrap--compact">
                <router-link :to="moreRoute" class="matching-btn-more">More properties ></router-link>
            </div>
        </template>

        <template v-else>
            <!-- Native scroll-snap strip (avoids vue3-carousel + Bootstrap .carousel class conflicts that collapsed slides). -->
            <div class="matching-carousel-wrap">
                <button
                    type="button"
                    class="matching-nav matching-nav--prev"
                    aria-label="Previous listings"
                    :disabled="!canScrollPrev"
                    @click="scrollMatching(-1)"
                >
                    <span class="matching-nav__inner" aria-hidden="true">
                        <iconify-icon icon="lucide:chevron-left" class="matching-nav__icon" width="20" height="20"></iconify-icon>
                    </span>
                </button>
                <div
                    ref="matchingScrollEl"
                    class="matching-scroll"
                    @scroll="onMatchingScroll"
                >
                    <div
                        v-for="item in listings"
                        :key="item.id"
                        class="matching-card-slide"
                        :class="{
                            'matching-card-slide--highlight': isHighlighted(item),
                            'matching-card-slide--new': item.showNew,
                        }"
                        :data-listing-id="item.id"
                    >
                        <span
                            v-if="item.match_score != null || item.showNew"
                            class="matching-card-slide-chips"
                        >
                            <span v-if="item.showNew" class="matching-slide-chip matching-slide-chip--new">New</span>
                            <span v-if="item.match_score != null" class="matching-slide-chip matching-slide-chip--score">{{ item.match_score }}% match</span>
                        </span>
                        <PropertyListingCard
                            :property="normalizeForCard(item)"
                            @open="onMatchingCardOpen"
                        />
                    </div>
                </div>
                <button
                    type="button"
                    class="matching-nav matching-nav--next"
                    aria-label="Next listings"
                    :disabled="!canScrollNext"
                    @click="scrollMatching(1)"
                >
                    <span class="matching-nav__inner" aria-hidden="true">
                        <iconify-icon icon="lucide:chevron-right" class="matching-nav__icon" width="20" height="20"></iconify-icon>
                    </span>
                </button>
                <div v-if="dotCount > 1" class="matching-dots" role="tablist" aria-label="Listing pages">
                    <button
                        v-for="i in dotCount"
                        :key="i"
                        type="button"
                        class="matching-dot"
                        :class="{ 'matching-dot--active': activeDot === i - 1 }"
                        :aria-label="`Go to page ${i}`"
                        :aria-current="activeDot === i - 1 ? 'true' : undefined"
                        @click="goToDot(i - 1)"
                    />
                </div>
            </div>

            <div class="matching-more-wrap">
                <router-link :to="moreRoute" class="matching-btn-more">More properties</router-link>
            </div>
        </template>
    </div>
</template>

<script setup>
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import api from '@/plugins/axios'
import { openPropertyDetailsFromClick } from '@/composables/usePropertyDetailsModal'
import { leadViewHighlightListingId } from '@/composables/useLeadViewModal.js'
import PropertyListingCard from '@/components/listings/PropertyListingCard.vue'

function onMatchingCardClick(event, item) {
    const id = Number(item?.id)
    if (!id) return
    // Opens the global property popup above the lead modal (z-index 15050).
    openPropertyDetailsFromClick(event, id)
}

function onMatchingCardOpen(event, property) {
    onMatchingCardClick(event, property)
}

/** Shape matching rows for PropertyListingCard (same as All Listing cards). */
function normalizeForCard(item) {
    if (!item) return {}
    const statusRaw = item.listing_status
    let listingStatus = statusRaw
    if (statusRaw != null && statusRaw !== '') {
        const s = String(statusRaw).toLowerCase()
        if (s.includes('rent') || s.includes('lease')) listingStatus = 'rent'
        else if (s.includes('sale') || s.includes('sell') || s.includes('buy')) listingStatus = 'sale'
    }
    const area = typeof item.area === 'object' && item.area
        ? (item.area.name || item.area.title || '')
        : (item.area || '')
    const completion = item.completion_status
    let completionStatus = completion
    if (completion != null && completion !== '') {
        const c = String(completion).toLowerCase()
        if (c.includes('under') || c.includes('off') || c.includes('construction')) {
            completionStatus = 'Under Construction'
        } else if (c.includes('ready') || c.includes('completed')) {
            completionStatus = 'Completed'
        }
    }
    return {
        ...item,
        title: item.title || item.reference_number || `Property #${item.id}`,
        area,
        listing_status: listingStatus,
        completion_status: completionStatus,
        number_of_bedrooms: item.number_of_bedrooms ?? item.bedrooms,
        number_of_bathrooms: item.number_of_bathrooms ?? item.bathrooms,
        property_type: item.property_type
            || item.propertyType?.name
            || item.type
            || null,
        is_active: item.is_active !== false,
        agent: item.agent || null,
        updated_at: item.updated_at || item.created_at || null,
    }
}

const WEEK_MS = 7 * 24 * 60 * 60 * 1000

/** Parse API dates (ISO preferred; also "Y-m-d H:i:s" or "M d, Y"). */
function listingCreatedAtMs(item) {
    const raw = item?.created_at_iso || item?.created_at || item?.createdAt
    if (!raw) return 0
    if (typeof raw === 'number' && Number.isFinite(raw)) return raw
    const ts = new Date(raw).getTime()
    return Number.isFinite(ts) ? ts : 0
}

/** "New" only when the listing itself was created within the last week. */
function isListingCreatedThisWeek(item) {
    const ts = listingCreatedAtMs(item)
    if (!ts) return false
    return Date.now() - ts <= WEEK_MS
}

/** Week-new homes first (newest among them), then highest match score. */
function sortMatchingListings(rows) {
    return [...rows].sort((a, b) => {
        const aNew = !!a.showNew
        const bNew = !!b.showNew
        if (aNew !== bNew) return aNew ? -1 : 1
        if (aNew && bNew) {
            const byDate = listingCreatedAtMs(b) - listingCreatedAtMs(a)
            if (byDate) return byDate
        }
        return (Number(b.match_score) || 0) - (Number(a.match_score) || 0)
    })
}

const matchingScrollEl = ref(null)
const canScrollPrev = ref(false)
const canScrollNext = ref(false)
const activeDot = ref(0)
const dotCount = ref(1)

// ==================== Priority Requirement Logic ====================
const QUAL_META_ID = '__qualification_meta__'
const QUAL_META_KIND = 'qualification_meta'

const getExtraClientRequirements = (task) => {
    if (!task?.extra_client_requirements) return []
    return task.extra_client_requirements.filter(item => item?._kind !== QUAL_META_KIND)
}

const getQualificationSourceId = (task) => {
    if (!task) return 'primary'
    const extraReqs = task?.extra_client_requirements || []
    const meta = extraReqs.find(item => item?._kind === QUAL_META_KIND)
    const source = meta?.source || 'primary'
    if (source === 'primary') return 'primary'
    const exists = getExtraClientRequirements(task).some(req => req.id === source)
    return exists ? source : 'primary'
}

const getPriorityRequirement = (task) => {
    if (!task) return null
    const sourceId = getQualificationSourceId(task)
    
    if (sourceId === 'primary') {
        return {
            area_id: task.area_id,
            area_label: task.area,
            property_type_id: task.property_type_id,
            property_type_label: task.property_type,
            lead_type: task.lead_type,
            property_status: task.property_status,
            bedrooms: task.bedrooms,
            budget_from: task.budget_from,
            budget_to: task.budget_to,
            purpose_buying: task.purpose_buying,
            status_lead: task.status_lead,
            isPrimary: true
        }
    }
    
    const extraReqs = getExtraClientRequirements(task)
    const priorityReq = extraReqs.find(req => req.id === sourceId)
    return priorityReq || null
}

// ==================== Helper Functions ====================

function getCardScrollStep() {
    const el = matchingScrollEl.value
    if (!el) return 280
    const card = el.querySelector('.matching-card-slide')
    if (!card) return Math.max(160, el.clientWidth * 0.92)
    const gap = 12
    return card.offsetWidth + gap
}

function updateScrollUi() {
    const el = matchingScrollEl.value
    if (!el) return
    const n = listings.value.length
    dotCount.value = Math.min(24, Math.max(1, n))
    const { scrollLeft, scrollWidth, clientWidth } = el
    const max = Math.max(0, scrollWidth - clientWidth)
    const eps = 4
    canScrollPrev.value = scrollLeft > eps
    canScrollNext.value = scrollLeft < max - eps
    if (max <= 0 || n <= 1) {
        activeDot.value = 0
        return
    }
    const step = getCardScrollStep()
    activeDot.value = Math.min(
        dotCount.value - 1,
        Math.max(0, Math.round((scrollLeft + step * 0.15) / step))
    )
}

function onMatchingScroll() {
    updateScrollUi()
}

function scrollMatching(direction) {
    const el = matchingScrollEl.value
    if (!el) return
    const step = getCardScrollStep() * direction
    el.scrollBy({ left: step, behavior: 'smooth' })
}

function goToDot(index) {
    const el = matchingScrollEl.value
    if (!el || dotCount.value <= 1) return
    const step = getCardScrollStep()
    el.scrollTo({ left: step * index, behavior: 'smooth' })
}

function bindScrollResize() {
    nextTick(() => {
        updateScrollUi()
    })
}

onMounted(() => {
    window.addEventListener('resize', updateScrollUi)
})

onUnmounted(() => {
    window.removeEventListener('resize', updateScrollUi)
    window.clearTimeout(highlightScrollTimer)
    clearSoftRefreshTimer()
    if (matchWatchTimer != null) {
        window.clearTimeout(matchWatchTimer)
        matchWatchTimer = null
    }
})

const props = defineProps({
    lead: {
        type: Object,
        default: null
    },
    /** Horizontal Figma-style card for mobile Lead View. */
    compact: {
        type: Boolean,
        default: false,
    },
})

const listings = ref([])
const loading = ref(false)
const error = ref('')
const resolvedProjectId = ref(null)
const resolvingIntegration = ref(false)
/** True when cards come from /leads/{id}/matches (scored Match Studio rows). */
const scoredMode = ref(false)
let highlightScrollTimer = null
let softRefreshTimer = null
let matchWatchTimer = null

function clearSoftRefreshTimer() {
    if (softRefreshTimer != null) {
        window.clearTimeout(softRefreshTimer)
        softRefreshTimer = null
    }
}

function isHighlighted(item) {
    const id = Number(leadViewHighlightListingId.value)
    return id > 0 && Number(item?.id) === id
}

function scrollToHighlighted() {
    const id = Number(leadViewHighlightListingId.value)
    if (!id) return
    nextTick(() => {
        const el = matchingScrollEl.value
        const card = el?.querySelector(`[data-listing-id="${id}"]`)
        if (!card || !el) return
        const left = card.offsetLeft - Math.max(0, (el.clientWidth - card.offsetWidth) / 2)
        el.scrollTo({ left: Math.max(0, left), behavior: 'smooth' })
        updateScrollUi()
    })
}

/** Project id from the lead JSON (integration_project_id, nested integration, or lead.project_id). */
function listingScopeProjectIdFromLead(lead) {
    if (!lead) return null
    const fromIntegration = lead.integration_project_id ?? lead.integration?.project_id
    if (fromIntegration != null && fromIntegration !== '') return Number(fromIntegration)
    if (lead.project_id != null && lead.project_id !== '') return Number(lead.project_id)
    return null
}

/** Effective project for API: lead fields first, then resolver response. */
const effectiveProjectId = computed(() => {
    const fromLead = listingScopeProjectIdFromLead(props.lead)
    if (fromLead != null) return fromLead
    if (resolvedProjectId.value != null) return resolvedProjectId.value
    return null
})

const integrationMissingProject = computed(() => {
    const l = props.lead
    if (!l?.integration_id || resolvingIntegration.value) return false
    return effectiveProjectId.value == null
})

// helper: true only for a real, positive budget value
function isRealBudgetValue(v) {
    if (v == null || v === '') return false
    const n = Number(v)
    return Number.isFinite(n) && n > 0
}

const hasSearchCriteria = computed(() => {
    const l = props.lead
    if (!l) return false
    if (resolvingIntegration.value) return false
    if (effectiveProjectId.value != null) return true
    if (l.integration_id) return false

    const priorityReq = getPriorityRequirement(l)
    if (!priorityReq) return false

    return !!(
        priorityReq.area_id ||
        priorityReq.property_type_id ||
        (priorityReq.bedrooms != null && priorityReq.bedrooms !== '') ||
        isRealBudgetValue(priorityReq.budget_from) ||
        isRealBudgetValue(priorityReq.budget_to)
    )
})

const canAttemptMatching = computed(() => {
    const l = props.lead
    if (!l) return false
    if (l.integration_id) return true
    if (effectiveProjectId.value != null) return true

    const priorityReq = getPriorityRequirement(l)
    if (!priorityReq) return false

    return !!(
        priorityReq.area_id ||
        priorityReq.property_type_id ||
        (priorityReq.bedrooms != null && priorityReq.bedrooms !== '') ||
        isRealBudgetValue(priorityReq.budget_from) ||
        isRealBudgetValue(priorityReq.budget_to)
    )
})

// ✅ استخدام الـ priority requirement لرابط "المزيد"
const moreQuery = computed(() => {
    const l = props.lead
    const q = {}
    const pid = effectiveProjectId.value
    
    if (pid) {
        q.project_id = String(pid)
        return q
    }
    
    const priorityReq = getPriorityRequirement(l)
    if (priorityReq) {
        if (priorityReq.area_id) q.area_id = String(priorityReq.area_id)
        if (priorityReq.property_type_id) q.type_id = String(priorityReq.property_type_id)
        const saleRent = normalizeSaleRent(priorityReq.lead_type )
        if (saleRent) q.sale_rent = saleRent
        if (priorityReq.lead_type) q.listing_status = priorityReq.lead_type
        if (priorityReq.bedrooms != null && priorityReq.bedrooms !== '') {
            const b = String(priorityReq.bedrooms).toLowerCase() === 'studio' ? 'Studio' : String(priorityReq.bedrooms)
            q.beds = b
        }
        const minP = priorityReq.budget_from
        const maxP = priorityReq.budget_to
        if (minP != null && minP !== '') q.price_from = String(minP)
        if (maxP != null && maxP !== '') q.price_to = String(maxP)
    }
    return q
})

const moreRoute = computed(() => ({
    path: '/alllisting',
    query: moreQuery.value
}))
// helper: map lead_type -> listing sale_rent ('Sale' | 'Rent')
function normalizeSaleRent(v) {
    if (v == null || v === '') return null
    const s = String(v).trim().toLowerCase()
    if (s.includes('rent') || s.includes('lease') || s.includes('tenant')) return 'Rent'
    if (s.includes('sale') || s.includes('sell') || s.includes('buy') || s.includes('purchase')) return 'Sale'
    return null
}
function buildApiParams() {
    const priorityReq = getPriorityRequirement(props.lead)
    const l = priorityReq || props.lead

    const params = {
        per_page: 24,
        page: 1,
        sort: 'created_at_desc'
    }

    const pid = effectiveProjectId.value
    if (pid) {
        params.project_id = pid
    }

    if (l?.area_id) params.area_id = l.area_id
    if (l?.property_type_id) params.property_type_id = l.property_type_id
       const saleRent = normalizeSaleRent(l?.lead_type )
    if (saleRent) params.sale_rent = saleRent
    if (l?.lead_type) params.listing_status = l?.lead_type
    if (l?.bedrooms != null && l.bedrooms !== '') {
        const raw = l.bedrooms
        if (String(raw).toLowerCase() === 'studio') {
            params.number_of_bedrooms = 0
        } else {
            const n = Number(raw)
            if (!Number.isNaN(n)) params.number_of_bedrooms = n
        }
    }

    const minP = l?.budget_from ?? l?.budget
    const maxP = l?.budget_to ?? l?.budget

    if (isRealBudgetValue(minP)) params.min_price = minP
    if (isRealBudgetValue(maxP)) params.max_price = maxP

    return params
}

async function resolveIntegrationProject() {
    resolvedProjectId.value = null
    if (!props.lead?.id || !props.lead?.integration_id) return
    if (listingScopeProjectIdFromLead(props.lead) != null) return
    resolvingIntegration.value = true
    try {
        const res = await api.get(`/leads/${props.lead.id}/integration-project`)
        const pid = res.data?.data?.project_id
        resolvedProjectId.value = pid != null && pid !== '' ? Number(pid) : null
    } catch (e) {
        console.error('MatchingPropertiesSection integration-project', e)
        resolvedProjectId.value = null
    } finally {
        resolvingIntegration.value = false
    }
}

function mapScoredMatch(row) {
    const listing = row?.listing || {}
    const listingId = Number(listing.id)
    const mapped = {
        id: listingId,
        match_id: row.id,
        match_score: row.score != null ? Number(row.score) : null,
        match_status: row.status,
        match_bucket: row.bucket,
        main_image: listing.main_image,
        title: listing.title,
        reference_number: listing.reference_number,
        area: listing.area,
        price: listing.price,
        property_type: listing.property_type,
        number_of_bedrooms: listing.bedrooms ?? listing.number_of_bedrooms,
        bedrooms: listing.bedrooms ?? listing.number_of_bedrooms,
        number_of_bathrooms: listing.number_of_bathrooms ?? listing.bathrooms,
        size_sqft: listing.size_sqft,
        listing_status: listing.listing_status,
        completion_status: listing.completion_status,
        created_at: listing.created_at,
        updated_at: listing.updated_at || listing.created_at,
        agent: listing.agent || null,
        is_active: listing.is_active !== false,
        is_hot_deal: listing.is_hot_deal,
        occupancy_status: listing.occupancy_status,
        status: listing.status,
        project: listing.title ? { title: listing.title } : null,
        fits: row.fits || [],
        gaps: row.gaps || [],
    }
    mapped.showNew = isListingCreatedThisWeek(mapped)
    return mapped
}

async function fetchScoredMatchPayload() {
    if (!props.lead?.id) return { rows: [], refreshing: false }
    try {
        const res = await api.get(`/leads/${props.lead.id}/matches`)
        const data = res.data?.data || {}
        const rows = Array.isArray(data.matches) ? data.matches : []
        return {
            rows: rows.map(mapScoredMatch).filter((item) => item.id),
            refreshing: !!data.refreshing,
        }
    } catch (e) {
        if (e.response?.status !== 403 && e.response?.status !== 404) {
            console.error('Lead scored matches', e)
        }
        return { rows: [], refreshing: false }
    }
}

function scheduleSoftScoredRefresh(leadId) {
    clearSoftRefreshTimer()
    softRefreshTimer = window.setTimeout(async () => {
        softRefreshTimer = null
        if (Number(props.lead?.id) !== Number(leadId)) return
        const scored = await fetchScoredMatchPayload()
        if (Number(props.lead?.id) !== Number(leadId)) return
        if (!scored.rows.length) return
        listings.value = mergeMatchingRows(scored.rows, listings.value)
        scoredMode.value = true
    }, 2500)
}

async function fetchSearchMatchRows() {
    if (!hasSearchCriteria.value) return []
    try {
        const params = buildApiParams()
        const res = await api.get('/listings/matching/?active=1', { params })
        const data = res.data?.data
        const rows = Array.isArray(data) ? data : []
        return rows.map((item) => ({
            ...item,
            id: Number(item.id),
            showNew: isListingCreatedThisWeek(item),
            match_score: item.match_score != null ? Number(item.match_score) : null,
        })).filter((item) => item.id)
    } catch (e) {
        console.error('Matching search listings', e)
        return []
    }
}

/** Prefer scored rows; fill gaps from project/search so brand-new listings still appear. */
function mergeMatchingRows(scored, searched) {
    const byId = new Map()
    for (const row of scored) byId.set(Number(row.id), { ...row, showNew: isListingCreatedThisWeek(row) })
    for (const row of searched) {
        const id = Number(row.id)
        if (!id) continue
        if (byId.has(id)) {
            const existing = byId.get(id)
            const merged = {
                ...row,
                ...existing,
                // Search grid payload is richer for the shared listing card.
                agent: existing.agent || row.agent,
                number_of_bathrooms: existing.number_of_bathrooms ?? row.number_of_bathrooms,
                size_sqft: existing.size_sqft ?? row.size_sqft,
                main_image: existing.main_image || row.main_image,
                area: existing.area || row.area,
                property_type: existing.property_type || row.property_type,
                updated_at: existing.updated_at || row.updated_at || row.created_at,
                created_at: existing.created_at || row.created_at,
                is_active: existing.is_active ?? row.is_active,
                is_hot_deal: existing.is_hot_deal ?? row.is_hot_deal,
                occupancy_status: existing.occupancy_status || row.occupancy_status,
                status: existing.status || row.status,
            }
            merged.showNew = isListingCreatedThisWeek(merged)
            byId.set(id, merged)
            continue
        }
        byId.set(id, { ...row, showNew: isListingCreatedThisWeek(row) })
    }
    return sortMatchingListings([...byId.values()]).slice(0, 24)
}

async function fetchMatches() {
    if (!props.lead?.id) {
        clearSoftRefreshTimer()
        listings.value = []
        scoredMode.value = false
        return
    }
    const leadId = Number(props.lead.id)
    loading.value = true
    error.value = ''
    try {
        // Cached scored rows first (never blocked by cold refreshLead). Then fill from search.
        const scored = await fetchScoredMatchPayload()
        if (Number(props.lead?.id) !== leadId) return
        listings.value = mergeMatchingRows(scored.rows, [])
        scoredMode.value = scored.rows.length > 0
        loading.value = false
        bindScrollResize()

        // Enough scored matches for first paint — defer listings/matching so it
        // does not compete with lead show / comments on the critical path.
        const deferSearch = scored.rows.length >= 6
        const runSearchFill = async () => {
            if (Number(props.lead?.id) !== leadId) return
            const searched = await fetchSearchMatchRows()
            if (Number(props.lead?.id) !== leadId) return
            listings.value = mergeMatchingRows(scored.rows, searched)
            scoredMode.value = scored.rows.length > 0 || listings.value.some((row) => row.match_score != null)
        }
        if (deferSearch) {
            if (typeof requestIdleCallback === 'function') {
                requestIdleCallback(() => { runSearchFill().catch(() => {}) }, { timeout: 2500 })
            } else {
                window.setTimeout(() => { runSearchFill().catch(() => {}) }, 600)
            }
        } else {
            await runSearchFill()
        }
        if (!listings.value.length && !hasSearchCriteria.value) {
            error.value = ''
        }
        if (scored.refreshing) {
            scheduleSoftScoredRefresh(leadId)
        }
    } catch (e) {
        console.error('Matching properties', e)
        listings.value = []
        scoredMode.value = false
        error.value = e.response?.status === 403
            ? 'You do not have permission to browse listings.'
            : 'Could not load matching listings.'
    } finally {
        loading.value = false
        bindScrollResize()
        window.clearTimeout(highlightScrollTimer)
        highlightScrollTimer = window.setTimeout(scrollToHighlighted, 80)
    }
}

watch(
    () => [
        props.lead?.id,
        props.lead?.integration_id,
        props.lead?.integration_project_id,
        props.lead?.project_id,
        props.lead?.integration?.project_id
       
    ],
    () => {
        resolveIntegrationProject()
    },
    { immediate: true }
)

watch(
    () => [
        props.lead?.id,
        effectiveProjectId.value,
        resolvingIntegration.value,
        props.lead?.area_id,
        props.lead?.property_type_id,
        props.lead?.bedrooms,
        props.lead?.budget_from,
        props.lead?.budget_to,
        props.lead?.budget,
        props.lead?.integration_id,
        props.lead?.lead_type,
    ],
    () => {
        // Seed → show merge can tick several fields; batch into one fetch.
        if (matchWatchTimer != null) window.clearTimeout(matchWatchTimer)
        matchWatchTimer = window.setTimeout(() => {
            matchWatchTimer = null
            fetchMatches()
        }, 320)
    },
    { immediate: true }
)

watch(listings, () => bindScrollResize(), { deep: true })

watch(leadViewHighlightListingId, (id) => {
    if (!id || !listings.value.length) return
    scrollToHighlighted()
})

function formatPrice(n) {
    if (n == null || n === '') return '—'
    return Number(n).toLocaleString('en-US')
}

function displayTitle(item) {
    return item.title || item.reference_number || `Property #${item.id}`
}

function formatBeds(n) {
    if (n === 0 || n === '0') return 'Studio'
    if (n == null || n === '') return '—'
    return String(n)
}

const primaryListing = computed(() => listings.value?.[0] || null)

function compactTitle(item) {
    return item?.project?.title || displayTitle(item)
}

function compactMeta(item) {
    const parts = []
    if (item?.property_type) parts.push(item.property_type)
    const beds = formatBeds(item?.number_of_bedrooms ?? item?.bedrooms)
    if (beds && beds !== '—') parts.push(beds === 'Studio' ? 'Studio' : `${beds} Bed`)
    if (item?.size_sqft) parts.push(`${item.size_sqft} Sqft`)
    return parts.join(' • ') || displayTitle(item)
}

function statusBadge(item) {
    const s = (item.listing_status || '').toLowerCase()
    if (s.includes('sale') || s === 'for sale') return 'For Sale'
    if (s.includes('rent') || s === 'for rent') return 'For Rent'
    return item.listing_status || ''
}

function completionBadge(item) {
    const c = item.completion_status
    if (!c) return ''
    if (String(c).toLowerCase().includes('off')) return 'Off Plan'
    if (String(c).toLowerCase().includes('ready')) return 'Ready'
    return String(c)
}

function onImgError(e) {
    e.target.style.display = 'none'
}
</script>
<style scoped>
/* Same card shell + title as LeadInfoView .info-section (scoped there; duplicated here for this child). */
.matching-properties-section.info-section {
    border: none;
    border-radius: 0;
    padding: 4px 0 8px;
    margin-bottom: 12px;
    margin-top: 4px;
    background: transparent;
    overflow: visible;
    box-sizing: border-box;
    width: 100%;
    min-width: 0;
}

.matching-properties-section .info-section-title {
    display: flex;
    align-items: center;
    margin: 0;
    padding: 12px 14px 2px;
    border-bottom: none;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    line-height: 1.2;
    color: var(--color-text-secondary);
}

@media (max-width: 768px) {
    .matching-properties-section.info-section:not(.matching-properties-section--compact) {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px;
        margin-bottom: 18px;
        background: #ffffff;
    }

    .matching-properties-section .info-section-title {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--color-primary);
        padding: 0 0 10px;
        border-bottom: none;
        margin-bottom: 0;
    }

    .matching-empty-hint,
    .matching-loading,
    .matching-error,
    .matching-carousel-wrap {
        padding-left: 0;
        padding-right: 0;
    }
}

.matching-empty-hint,
.matching-loading,
.matching-error {
    font-size: 12px;
    line-height: 1.4;
    color: #64748b;
    padding: 4px 14px;
}

.matching-carousel-wrap {
    position: relative;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    padding: 4px 14px 8px;
    margin: 0;
}

.matching-scroll {
    display: flex;
    flex-wrap: nowrap;
    align-items: stretch;
    gap: clamp(8px, 1.2vw, 12px);
    width: 100%;
    min-width: 0;
    overflow-x: auto;
    overflow-y: hidden;
    scroll-snap-type: x mandatory;
    scroll-snap-stop: always;
    scroll-behavior: smooth;
    scroll-padding: 0 8px;
    -webkit-overflow-scrolling: touch;
    /* Hide the native scrollbar bar (we already have dots + arrows) */
    scrollbar-width: none; /* Firefox */
    padding: 2px 2px 8px;
    box-sizing: border-box;
}

.matching-scroll::-webkit-scrollbar {
    display: none; /* Chrome/Safari */
}

/*
 * Shared PropertyListingCard slides — same design as All Listing.
 * One card + peek of next on small screens; ~1.5–2 cards on wider strips.
 */
.matching-scroll .matching-card-slide {
    position: relative;
    flex: 0 0 calc(100% - 28px);
    max-width: calc(100% - 28px);
    scroll-snap-align: start;
    min-width: 0;
}

@media (min-width: 520px) {
    .matching-scroll .matching-card-slide {
        flex: 0 0 min(340px, calc((100% - 12px) / 1.45));
        max-width: min(340px, calc((100% - 12px) / 1.45));
    }
}

.matching-card-slide :deep(.property-listing-card),
.matching-card-slide :deep(.property-card-link),
.matching-card-slide :deep(.property-card) {
    height: 100%;
}

.matching-card-slide :deep(.property-image img) {
    height: 168px;
}

.matching-card-slide-chips {
    position: absolute;
    top: auto;
    right: 10px;
    bottom: 10px;
    left: auto;
    z-index: 4;
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 4px;
    max-width: calc(100% - 88px);
    pointer-events: none;
}

.matching-slide-chip {
    display: inline-flex;
    align-items: center;
    font-size: 10px;
    font-weight: 700;
    line-height: 1.2;
    padding: 3px 7px;
    border-radius: 999px;
    color: #fff;
    white-space: nowrap;
}

.matching-slide-chip--new {
    background: linear-gradient(135deg, var(--color-primary-bright, #8f5aa3) 0%, var(--color-primary, #733e87) 100%);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.matching-slide-chip--score {
    background: rgba(33, 150, 83, 0.94);
}

.matching-card-slide--highlight :deep(.property-card) {
    border-color: var(--color-primary-bright, #8f5aa3) !important;
    box-shadow:
        0 0 0 2px color-mix(in srgb, var(--color-primary-bright, #8f5aa3) 45%, transparent),
        0 14px 28px -16px rgba(80, 30, 110, 0.4);
}

.matching-card-slide--new :deep(.property-image)::after {
    content: '';
    position: absolute;
    inset: 0;
    pointer-events: none;
    box-shadow: inset 0 0 0 2px color-mix(in srgb, var(--color-primary-bright, #8f5aa3) 55%, transparent);
    border-radius: 18px 18px 0 0;
}

.matching-nav {
    --nav-size: 40px;
    position: absolute;
    top: 42%;
    transform: translateY(-50%);
    z-index: 3;
    width: var(--nav-size);
    height: var(--nav-size);
    padding: 0;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    color: #0f172a;
    background: transparent;
    /* Only the circle captures clicks — not a wide strip over the cards. */
    pointer-events: auto;
    transition:
        transform 0.2s cubic-bezier(0.34, 1.2, 0.64, 1),
        opacity 0.2s ease;
}

.matching-card-link {
    cursor: pointer;
    position: relative;
    z-index: 1;
    text-decoration: none;
    color: inherit;
}

.matching-nav__inner {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.92);
    border: 1px solid rgba(15, 23, 42, 0.08);
    box-shadow:
        0 1px 2px rgba(15, 23, 42, 0.06),
        0 4px 12px rgba(15, 23, 42, 0.1),
        0 0 0 1px rgba(255, 255, 255, 0.9) inset;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    transition:
        background 0.2s ease,
        border-color 0.2s ease,
        box-shadow 0.2s ease,
        transform 0.2s cubic-bezier(0.34, 1.2, 0.64, 1);
}

.matching-nav__icon {
    display: block;
    opacity: 0.92;
    transition: opacity 0.2s ease;
}

.matching-nav:hover:not(:disabled) .matching-nav__inner {
    background: #fff;
    border-color: rgba(15, 23, 42, 0.12);
    box-shadow:
        0 2px 4px rgba(15, 23, 42, 0.06),
        0 8px 24px rgba(15, 23, 42, 0.12),
        0 0 0 1px rgba(255, 255, 255, 1) inset;
    transform: translateY(-1px);
}

.matching-nav:hover:not(:disabled) .matching-nav__icon {
    opacity: 1;
}

.matching-nav:active:not(:disabled) .matching-nav__inner {
    transform: translateY(0) scale(0.96);
    box-shadow:
        0 1px 3px rgba(15, 23, 42, 0.08),
        0 2px 8px rgba(15, 23, 42, 0.08);
}

.matching-nav:focus {
    outline: none;
}

.matching-nav:focus-visible .matching-nav__inner {
    box-shadow:
        0 2px 4px rgba(15, 23, 42, 0.06),
        0 8px 24px rgba(15, 23, 42, 0.1),
        0 0 0 2px #fff,
        0 0 0 4px rgba(245, 158, 11, 0.55);
}

.matching-nav:disabled {
    cursor: not-allowed;
    opacity: 0.45;
}

.matching-nav:disabled .matching-nav__inner {
    background: rgba(248, 250, 252, 0.95);
    border-color: rgba(148, 163, 184, 0.25);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
}

.matching-nav:disabled .matching-nav__icon {
    opacity: 0.45;
}

.matching-nav--prev {
    left: 4px;
}

.matching-nav--next {
    right: 4px;
}

@media (prefers-reduced-motion: reduce) {
    .matching-nav,
    .matching-nav__inner {
        transition-duration: 0.01ms;
    }

    .matching-nav:active:not(:disabled) .matching-nav__inner {
        transform: none;
    }

    .matching-nav:hover:not(:disabled) .matching-nav__inner {
        transform: none;
    }
}

.matching-dots {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 10px;
}

.matching-dot {
    width: 16px;
    height: 4px;
    padding: 0;
    border: 0;
    border-radius: 2px;
    background: #cbd5e1;
    cursor: pointer;
    transition: background 0.15s ease;
}

.matching-dot--active {
    background: #f59e0b;
}

.matching-dot:hover:not(.matching-dot--active) {
    background: #94a3b8;
}

@media (max-width: 575px) {
    .matching-nav {
        --nav-size: 36px;
    }

    .matching-nav--prev {
        left: 2px;
    }

    .matching-nav--next {
        right: 2px;
    }

    .matching-nav .matching-nav__icon {
        width: 18px;
        height: 18px;
    }
}

.matching-more-wrap {
    display: flex;
    justify-content: center;
    margin-top: 14px;
    padding-top: 0;
}

.matching-btn-more {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 120px;
    padding: 8px 18px;
    font-size: 0.78rem;
    font-weight: 600;
    color: #1e3a5f;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    text-decoration: none;
    transition: border-color 0.15s ease, background 0.15s ease;
}

.matching-btn-more:hover {
    border-color: #f59e0b;
    color: #c2410c;
    background: #fffbeb;
}

.matching-properties-section--compact {
    border: 1px solid var(--color-border, #e8e6ee);
    border-radius: 14px;
    padding: 10px;
    margin: 0;
    background:
        linear-gradient(135deg, rgba(var(--color-primary-rgb), 0.05) 0%, #fff 55%);
    box-shadow: 0 6px 16px rgba(var(--color-primary-rgb), 0.08);
}

.matching-compact-card {
    display: flex;
    align-items: stretch;
    gap: 10px;
    min-width: 0;
}

.matching-compact-copy {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 3px;
}

.matching-compact-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--color-text-primary, #171717);
    line-height: 1.2;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.matching-compact-meta {
    font-size: 10px;
    font-weight: 500;
    color: var(--color-text-secondary, #64748b);
    line-height: 1.25;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.matching-compact-price {
    margin-top: 4px;
    font-size: 13px;
    font-weight: 800;
    color: var(--color-text-primary, #171717);
    line-height: 1.2;
}

.matching-compact-media {
    position: relative;
    flex: 0 0 78px;
    width: 78px;
}

.matching-compact-img {
    width: 78px;
    height: 64px;
    object-fit: cover;
    border-radius: 10px;
    display: block;
    background: #f1f5f9;
}

.matching-compact-score {
    position: absolute;
    left: 50%;
    bottom: -2px;
    transform: translateX(-50%);
    white-space: nowrap;
    padding: 2px 6px;
    border-radius: 999px;
    font-size: 8px;
    font-weight: 800;
    color: #fff;
    background: var(--gradient-primary);
    box-shadow: 0 2px 6px rgba(var(--color-primary-rgb), 0.28);
}

.matching-more-wrap--compact {
    justify-content: flex-end;
    margin-top: 8px;
}

.matching-more-wrap--compact .matching-btn-more {
    min-width: 0;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--color-primary);
    font-size: 11px;
    font-weight: 700;
    box-shadow: none;
}

.matching-more-wrap--compact .matching-btn-more:hover {
    background: transparent;
    color: var(--color-primary-hover);
    border: 0;
}
</style>

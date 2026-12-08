<template>
    <Teleport to="body">
        <div class="bkm-overlay" @mousedown.self="close" @keydown.esc="close">
            <div class="bkm-dialog" role="dialog" aria-modal="true" aria-labelledby="bkm-title">
                <div class="bkm-head">
                    <div>
                        <p id="bkm-title" class="bkm-title">Broker words &amp; email domains</p>
                        <p class="bkm-sub">
                            A Lead Pool lead is labelled <b>Broker</b> when its name, email, company,
                            notes or More Information contains one of these. Only admins see broker leads.
                        </p>
                    </div>
                    <button type="button" class="bkm-x" aria-label="Close" @click="close">
                        <iconify-icon icon="lucide:x" />
                    </button>
                </div>

                <form class="bkm-add" @submit.prevent="add">
                    <select v-model="type" class="bkm-type" aria-label="Type">
                        <option value="word">Word</option>
                        <option value="domain">Email domain</option>
                    </select>
                    <input
                        ref="input"
                        v-model="value"
                        type="text"
                        class="bkm-input"
                        :placeholder="type === 'domain' ? 'nationwide.com or ahmed@nationwide.com' : 'broker, real estate, وسيط…'"
                        maxlength="150"
                    />
                    <button type="submit" class="bkm-btn" :disabled="saving || !value.trim()">
                        <iconify-icon :icon="saving ? 'lucide:loader-2' : 'lucide:plus'" :class="{ 'bkm-spin': saving }" />
                        Add
                    </button>
                </form>
                <p v-if="error" class="bkm-error">{{ error }}</p>

                <div class="bkm-body">
                    <div v-if="loading" class="bkm-empty">
                        <span class="spinner-border spinner-border-sm text-primary" role="status" /> Loading…
                    </div>
                    <template v-else>
                        <section v-for="group in groups" :key="group.type" class="bkm-group">
                            <p class="bkm-group__title">{{ group.label }} <span>{{ group.items.length }}</span></p>
                            <div v-if="group.items.length" class="bkm-tags">
                                <span v-for="k in group.items" :key="k.id" class="bkm-tag" :class="`bkm-tag--${k.type}`">
                                    {{ k.type === 'domain' ? '@' : '' }}{{ k.value }}
                                    <button
                                        type="button"
                                        class="bkm-tag__x"
                                        :disabled="removing === k.id"
                                        :aria-label="`Remove ${k.value}`"
                                        @click="remove(k)"
                                    >
                                        <iconify-icon icon="lucide:x" />
                                    </button>
                                </span>
                            </div>
                            <p v-else class="bkm-none">None yet</p>
                        </section>
                    </template>
                </div>

                <p class="bkm-foot">
                    Whole words only ("agent" does not match "agency"). After a change every lead is
                    re-checked in the background, which can take a minute.
                </p>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import api from '@/plugins/axios'

const emit = defineEmits(['close', 'changed'])

const keywords = ref([])
const loading = ref(true)
const saving = ref(false)
const removing = ref(null)
const error = ref('')
const type = ref('word')
const value = ref('')
const input = ref(null)

const groups = computed(() => [
    { type: 'word', label: 'Words', items: keywords.value.filter((k) => k.type === 'word') },
    { type: 'domain', label: 'Email domains', items: keywords.value.filter((k) => k.type === 'domain') },
])

function close() {
    emit('close')
}

async function load() {
    loading.value = true
    try {
        const { data } = await api.get('/broker-keywords')
        keywords.value = Array.isArray(data?.data) ? data.data : []
    } catch (e) {
        error.value = e?.response?.data?.message || 'Could not load the list'
    } finally {
        loading.value = false
    }
}

async function add() {
    const v = value.value.trim()
    if (!v || saving.value) return
    saving.value = true
    error.value = ''
    try {
        const { data } = await api.post('/broker-keywords', { type: type.value, value: v })
        if (data?.data) keywords.value = [...keywords.value, data.data].sort((a, b) => a.value.localeCompare(b.value))
        value.value = ''
        emit('changed')
        nextTick(() => input.value?.focus())
    } catch (e) {
        const errs = e?.response?.data?.errors
        error.value = e?.response?.data?.message || (errs && Object.values(errs)[0]?.[0]) || 'Could not add it'
    } finally {
        saving.value = false
    }
}

async function remove(k) {
    removing.value = k.id
    error.value = ''
    try {
        await api.delete(`/broker-keywords/${k.id}`)
        keywords.value = keywords.value.filter((x) => x.id !== k.id)
        emit('changed')
    } catch (e) {
        error.value = e?.response?.data?.message || 'Could not remove it'
    } finally {
        removing.value = null
    }
}

onMounted(() => {
    load()
    nextTick(() => input.value?.focus())
})
</script>

<style scoped>
.bkm-overlay {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(15, 23, 42, 0.45);
}
.bkm-dialog {
    width: 100%;
    max-width: 560px;
    max-height: calc(100vh - 32px);
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 20px;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
}
.bkm-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.bkm-title { margin: 0; font-size: 17px; font-weight: 700; color: #0f172a; }
.bkm-sub { margin: 4px 0 0; font-size: 13px; color: #64748b; line-height: 1.45; }
.bkm-x {
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: 8px;
    background: #f1f5f9;
    color: #475569;
    cursor: pointer;
}
.bkm-add { display: flex; gap: 8px; flex-wrap: wrap; }
.bkm-type, .bkm-input {
    height: 40px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0 10px;
    font-size: 14px;
    background: #fff;
}
.bkm-input { flex: 1 1 200px; min-width: 0; }
.bkm-type:focus, .bkm-input:focus { outline: none; border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.18); }
.bkm-btn {
    height: 40px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 16px;
    border: 0;
    border-radius: 10px;
    background: #b45309;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
}
.bkm-btn:disabled { opacity: 0.55; cursor: not-allowed; }
.bkm-error { margin: -4px 0 0; font-size: 13px; color: #b91c1c; }
.bkm-body { overflow-y: auto; display: flex; flex-direction: column; gap: 14px; }
.bkm-group__title { margin: 0 0 6px; font-size: 12px; font-weight: 700; color: #475569; }
.bkm-group__title span { color: #94a3b8; font-weight: 600; }
.bkm-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.bkm-tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 4px 4px 10px;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 600;
    border: 1px solid;
}
.bkm-tag--word { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
.bkm-tag--domain { background: #eff6ff; border-color: #93c5fd; color: #1e40af; }
.bkm-tag__x {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    border: 0;
    border-radius: 50%;
    background: transparent;
    color: inherit;
    cursor: pointer;
}
.bkm-tag__x:hover { background: rgba(0, 0, 0, 0.08); }
.bkm-none, .bkm-empty { margin: 0; font-size: 13px; color: #94a3b8; }
.bkm-foot { margin: 0; font-size: 12px; color: #94a3b8; border-top: 1px solid #f1f5f9; padding-top: 10px; }
.bkm-spin { animation: bkm-spin 0.8s linear infinite; }
@keyframes bkm-spin { to { transform: rotate(360deg); } }
</style>

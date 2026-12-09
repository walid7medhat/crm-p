<template>
    <div class="dashboard-main-body vp-page-wrap">
        <Breadcrumb title="View Profile" :breadcrumbs="[
            { name: 'View Profile' }
        ]" />

        <div v-if="qrCardEnabled" class="vp-qr-row">
            <button type="button" class="vp-qr-btn" title="Scan QR" aria-label="Scan QR" @click="qrOpen = true">
                <iconify-icon icon="lucide:qr-code" />
            </button>
        </div>
        <MyQrCardModal v-if="qrCardEnabled" v-model="qrOpen" />

        <ViewProfiles />
    </div>
</template>
<script>
import { ref } from 'vue'
import Breadcrumb from '@/components/breadcrumb/Breadcrumb.vue';
import ViewProfiles from '@/components/Users/ViewProfile.vue'
import MyQrCardModal from '@/components/qr-card/MyQrCardModal.vue'
import { useQrCardStatus } from '@/composables/useQrCardStatus.js'

export default {
  name: "ViewProfile",
  components: {
    Breadcrumb,
    ViewProfiles,
    MyQrCardModal,
  },
  setup() {
    const { qrCardEnabled } = useQrCardStatus()
    const qrOpen = ref(false)
    return { qrCardEnabled, qrOpen }
  },
}
</script>

<style scoped>
.vp-qr-row { display: flex; justify-content: flex-end; margin-bottom: 12px; }
.vp-qr-btn {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    background: #fff;
    border: 1px solid #ece6f0;
    color: var(--brand-primary, #733E87);
    font-size: 22px;
    cursor: pointer;
}
.vp-qr-btn:hover { background: var(--primary-soft, #f7f2f8); }
.vp-qr-btn:focus-visible { outline: 2px solid var(--brand-primary, #733E87); outline-offset: 2px; }
</style>

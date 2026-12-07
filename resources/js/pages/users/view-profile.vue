<template>
    <div class="dashboard-main-body vp-page-wrap">
        <Breadcrumb title="View Profile" :breadcrumbs="[
            { name: 'View Profile' }
        ]" />

        <section v-if="qrCardEnabled" class="vp-qr-section" aria-label="Scan QR">
            <div class="vp-qr-text">
                <p class="vp-qr-title">Scan QR</p>
                <p class="vp-qr-sub">Let clients scan it to open your contact page and save your number. Download the QR to print it or add it to your email signature.</p>
            </div>
            <MyQrCard />
        </section>

        <ViewProfiles />
    </div>
</template>
<script>
import Breadcrumb from '@/components/breadcrumb/Breadcrumb.vue';
import ViewProfiles from '@/components/Users/ViewProfile.vue'
import MyQrCard from '@/components/qr-card/MyQrCard.vue'
import { useQrCardStatus } from '@/composables/useQrCardStatus.js'

export default {
  name: "ViewProfile",
  components: {
    Breadcrumb,
    ViewProfiles,
    MyQrCard,
  },
  setup() {
    const { qrCardEnabled } = useQrCardStatus()
    return { qrCardEnabled }
  },
}
</script>

<style scoped>
.vp-qr-section {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 360px);
    gap: 20px;
    align-items: center;
    margin-bottom: 20px;
    padding: 20px;
    border-radius: 20px;
    background: #fff;
    border: 1px solid #ece6f0;
}
.vp-qr-title { margin: 0; font-size: 20px; font-weight: 800; color: #171717; }
.vp-qr-sub { margin: 6px 0 0; font-size: 14px; color: #6b6380; max-width: 46ch; }
@media (max-width: 760px) {
    .vp-qr-section { grid-template-columns: minmax(0, 1fr); }
}
</style>

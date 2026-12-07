import { ref } from 'vue'
import api from '@/plugins/axios'

/**
 * Whether the agent QR card is switched on for the signed-in user's company
 * (Settings › QR card › "QR card active"). Fetched once and shared, so the
 * sidebar, profile menu and profile page don't each call the API.
 */
const enabled = ref(false)
let pending = null

export function refreshQrCardStatus() {
  pending = api
    .get('/qr-card/status')
    .then(({ data }) => { enabled.value = !!data?.enabled })
    .catch(() => { enabled.value = false })
  return pending
}

export function useQrCardStatus() {
  if (!pending) refreshQrCardStatus()
  return { qrCardEnabled: enabled, refreshQrCardStatus }
}

import { ref } from 'vue'
import api from '@/plugins/axios'

const open = ref(false)
const messages = ref([])
const sending = ref(false)
const loaded = ref(false)
const error = ref('')
/** True when the company owner opens Ask ALT: he gets a welcome screen. */
const ownerWelcome = ref(false)

export function openAskAlt() {
  open.value = true
  if (!loaded.value) {
    loadAskAlt()
  }
}

export function closeAskAlt() {
  open.value = false
}

export async function loadAskAlt() {
  error.value = ''
  try {
    const { data } = await api.get('/admin/ai-ask/messages')
    messages.value = data?.data?.messages || data?.messages || []
    ownerWelcome.value = Boolean(data?.data?.owner_welcome ?? data?.owner_welcome)
    loaded.value = true
  } catch (exception) {
    error.value = exception?.response?.data?.message || 'Ask ALT is not available right now.'
  }
}

export async function sendAskAlt(text) {
  const message = String(text || '').trim()
  if (!message || sending.value) return
  sending.value = true
  error.value = ''
  messages.value = [...messages.value, { id: `local-${Date.now()}`, role: 'user', body: message, leads: [] }]
  try {
    const { data } = await api.post('/admin/ai-ask/messages', { message })
    const payload = data?.data || data
    messages.value = payload.messages || messages.value
    loaded.value = true
  } catch (exception) {
    error.value = exception?.response?.data?.message || 'Ask ALT could not answer that.'
  } finally {
    sending.value = false
  }
}

export async function clearAskAlt() {
  await api.delete('/admin/ai-ask/messages').catch(() => {})
  messages.value = []
  loaded.value = true
}

export function useAskAlt() {
  return { open, messages, sending, loaded, error, ownerWelcome, openAskAlt, closeAskAlt, loadAskAlt, sendAskAlt, clearAskAlt }
}

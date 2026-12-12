// Delete a ledger entry with a 6-second "Undo" (the server soft-deletes, undo restores).
import { ref } from 'vue'
import { showCrmToast } from '@/utils/crmToast.js'
import { accountingApi, apiError } from './accounting.js'

export function useUndoDelete(onChange) {
  const pending = ref(null)
  let timer = null

  async function remove(entry) {
    try {
      await accountingApi.remove(entry.id)
      pending.value = entry
      clearTimeout(timer)
      timer = setTimeout(() => { pending.value = null }, 6000)
      await onChange?.()
    } catch (e) {
      showCrmToast({ kind: 'deleted', headline: apiError(e, 'Could not delete the entry.') })
    }
  }

  async function undo() {
    const entry = pending.value
    pending.value = null
    clearTimeout(timer)
    if (!entry) return
    try {
      await accountingApi.restore(entry.id)
      await onChange?.()
    } catch (e) {
      showCrmToast({ kind: 'deleted', headline: apiError(e, 'Could not restore the entry.') })
    }
  }

  return { pending, remove, undo }
}

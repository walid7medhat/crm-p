// Who may open the Accountant page (and the deal's Accounting block):
// super_admin, or anyone holding `view-accountant-page` (directly or through a role).
// Same rule as App\Models\AccountingEntry::canAccess on the server.
export const ACCOUNTANT_PERMISSION = 'view-accountant-page'

export function canSeeAccountant(user) {
  const roles = (user?.roles || []).map((r) => String(typeof r === 'string' ? r : r?.name).toLowerCase())
  const perms = Array.isArray(user?.permissions) ? user.permissions : []
  return roles.includes('super_admin') || perms.includes(ACCOUNTANT_PERMISSION)
}

export function canSeeAccountantFromStorage() {
  try {
    return canSeeAccountant(JSON.parse(localStorage.getItem('user') || '{}'))
  } catch {
    return false
  }
}

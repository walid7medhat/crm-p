// Look of the "cancel request" confirmations on the listing page.
// Display only: the confirm/keep answers and the cancel calls are unchanged.

const STYLE_ID = 'cancel-request-ui-v1'

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))

export const ensureCancelRequestStyles = () => {
  if (document.getElementById(STYLE_ID)) return
  const style = document.createElement('style')
  style.id = STYLE_ID
  style.textContent = `
    /* SweetAlert "Cancel request?" */
    .crq-popup { width: min(400px, calc(100vw - 32px)) !important; padding: 22px 22px 20px !important; border-radius: 22px !important; font-family: Montserrat, Arial, sans-serif; }
    .crq-popup .swal2-html-container { margin: 0 !important; padding: 0 !important; overflow: visible !important; }
    .crq-art { position: relative; width: 150px; height: 104px; margin: 2px auto 10px; }
    .crq-art svg { display: block; width: 100%; height: 100%; overflow: visible; }
    .crq-letter { transform-box: view-box; transform-origin: 96px 52px; animation: crqPull 2.4s cubic-bezier(.5,0,.3,1) infinite; }
    .crq-arrow { stroke-dasharray: 60; stroke-dashoffset: 60; animation: crqArrow 2.4s ease-in-out infinite; }
    .crq-title { margin: 0 0 6px; font-size: 19px; font-weight: 800; color: #1a1220; }
    .crq-text { margin: 0 auto 14px; max-width: 300px; font-size: 13.5px; line-height: 1.5; color: #64748b; }
    .crq-chip { display: inline-flex; align-items: center; gap: 7px; margin-bottom: 4px; padding: 5px 12px 5px 5px; border-radius: 999px; background: var(--crq-soft, #f6f0f9); color: var(--crq, #733e87); font-size: 12.5px; font-weight: 700; }
    .crq-chip i { width: 22px; height: 22px; border-radius: 50%; display: inline-grid; place-items: center; background: var(--crq, #733e87); color: #fff; font-size: 12px; font-style: normal; }
    .crq-reasons { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin: 0 0 2px; }
    .crq-reasons button { border: 1px solid #e6e0ec; background: #fff; color: #4b4458; border-radius: 999px; padding: 5px 11px; font: 600 12px Montserrat, Arial, sans-serif; cursor: pointer; transition: background-color .15s ease, color .15s ease, border-color .15s ease, transform .15s ease; }
    .crq-reasons button:hover { border-color: #dc2626; color: #dc2626; transform: translateY(-1px); }
    .crq-reasons button.is-on { background: #dc2626; border-color: #dc2626; color: #fff; }
    .crq-popup .swal2-textarea { width: auto; min-height: 76px; margin: 10px 2px 0 !important; padding: 10px 12px; border: 1px solid #e6e0ec !important; border-radius: 14px !important; font: 500 13.5px Montserrat, Arial, sans-serif; box-shadow: none !important; resize: vertical; }
    .crq-popup .swal2-textarea:focus { border-color: #dc2626 !important; box-shadow: 0 0 0 4px rgba(220, 38, 38, .12) !important; }
    /* "Cancelled" confirmation */
    .crq-done { width: min(340px, calc(100vw - 32px)) !important; padding: 20px !important; border-radius: 22px !important; font-family: Montserrat, Arial, sans-serif; }
    .crq-done .swal2-icon { margin: 6px auto 8px; transform: scale(.8); }
    .crq-done .swal2-title { font-size: 18px; font-weight: 800; color: #1a1220; }
    .crq-done .swal2-html-container { font-size: 13.5px; color: #64748b; }
    .crq-done .swal2-timer-progress-bar { background: #dc2626; }
    .crq-popup .swal2-actions { gap: 8px; margin: 12px 0 0 !important; }
    .crq-btn { margin: 0 !important; padding: 10px 20px !important; border: 0 !important; border-radius: 999px !important; font: 700 14px Montserrat, Arial, sans-serif !important; box-shadow: none !important; transition: transform .15s ease, filter .15s ease !important; }
    .crq-btn:hover { transform: translateY(-1px); }
    .crq-btn--keep { background: #fff !important; color: #4b4458 !important; border: 1px solid #e6e0ec !important; }
    .crq-btn--keep:hover { background: #f6f0f9 !important; }
    .crq-btn--go { background: #dc2626 !important; color: #fff !important; box-shadow: 0 8px 18px -8px rgba(220, 38, 38, .7) !important; }
    @keyframes crqPull { 0%, 15% { transform: translateX(0) rotate(0); } 45% { transform: translateX(-46px) rotate(-8deg); } 60% { transform: translateX(-42px) rotate(-6deg); } 85%, 100% { transform: translateX(0) rotate(0); } }
    @keyframes crqArrow { 0%, 10% { stroke-dashoffset: 60; } 45%, 70% { stroke-dashoffset: 0; } 100% { stroke-dashoffset: -60; } }

    /* Viewing cancel window (reason required) */
    .modal-content.vc-modal { max-width: 440px !important; border-radius: 22px !important; overflow: hidden; box-shadow: 0 24px 60px -20px rgba(30, 10, 45, .45); animation: vcIn .3s cubic-bezier(.3,1.3,.5,1); }
    .modal-content.vc-modal .modal-header { padding: 18px 20px !important; background: #fff !important; color: #1a1220 !important; border-bottom: 1px solid #f0ebf4; }
    .modal-content.vc-modal .modal-header h6 { display: flex; align-items: center; gap: 12px; margin: 0; color: #1a1220 !important; font-size: 17px; font-weight: 800; }
    .vc-badge { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; background: #fee2e2; color: #dc2626; font-size: 20px; animation: vcPop .45s cubic-bezier(.3,1.6,.5,1); }
    .modal-content.vc-modal .modal-close { width: 32px; height: 32px; border-radius: 50%; border: 0; background: #f6f0f9; color: #4b4458; display: grid; place-items: center; transition: transform .2s ease, background-color .2s ease; }
    .modal-content.vc-modal .modal-close:hover:not(:disabled) { transform: rotate(90deg); background: #fee2e2; color: #dc2626; }
    .modal-content.vc-modal .modal-body { padding: 16px 20px 6px !important; }
    .vc-ticket { position: relative; display: flex; align-items: center; gap: 12px; margin-bottom: 14px; padding: 12px 14px; border-radius: 14px; background: #eff6ff; border: 1px dashed #93c5fd; }
    .vc-ticket__icon { width: 40px; height: 40px; flex: none; border-radius: 12px; display: grid; place-items: center; background: #2563eb; color: #fff; font-size: 19px; }
    .vc-ticket b { display: block; font-size: 13.5px; color: #1e3a8a; }
    .vc-ticket span { font-size: 12.5px; color: #1d4ed8; }
    .vc-ticket::after { content: "CANCEL?"; position: absolute; right: 12px; top: 50%; padding: 1px 8px; border: 2px solid #dc2626; border-radius: 6px; color: #dc2626; font: 400 12px "Special Elite", "Courier New", monospace; letter-spacing: .08em; transform: translateY(-50%) rotate(-8deg); opacity: .85; animation: vcStamp .5s cubic-bezier(.3,1.6,.5,1) .25s both; }
    .modal-content.vc-modal .form-label { font-size: 13px; font-weight: 700; color: #4b4458; }
    .vc-reasons { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 8px; }
    .vc-reasons button { border: 1px solid #e6e0ec; background: #fff; color: #4b4458; border-radius: 999px; padding: 5px 11px; font: 600 12px Montserrat, Arial, sans-serif; cursor: pointer; transition: background-color .15s ease, color .15s ease, border-color .15s ease, transform .15s ease; }
    .vc-reasons button:hover:not(:disabled) { border-color: #dc2626; color: #dc2626; transform: translateY(-1px); }
    .vc-reasons button.is-on { background: #dc2626; border-color: #dc2626; color: #fff; }
    .modal-content.vc-modal textarea.form-control { border: 1px solid #e6e0ec; border-radius: 14px; font-size: 14px; resize: vertical; transition: border-color .2s ease, box-shadow .2s ease; }
    .modal-content.vc-modal textarea.form-control:focus { border-color: #dc2626; box-shadow: 0 0 0 4px rgba(220, 38, 38, .12); outline: none; }
    .vc-count { display: flex; align-items: center; gap: 8px; margin-top: 6px; font-size: 11.5px; color: #94a3b8; }
    .vc-count__bar { flex: 1; height: 3px; border-radius: 3px; background: #f0ebf4; overflow: hidden; }
    .vc-count__bar i { display: block; height: 100%; border-radius: 3px; background: #dc2626; transform-origin: left; transition: transform .2s ease; }
    .modal-content.vc-modal .modal-footer { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 20px 18px !important; border-top: 0 !important; background: #fff; }
    .modal-content.vc-modal .btn-modal { display: inline-flex; align-items: center; border-radius: 999px !important; padding: 10px 20px !important; font-weight: 700; transition: transform .15s ease, filter .15s ease; }
    .modal-content.vc-modal .btn-modal:hover:not(:disabled) { transform: translateY(-1px); }
    .modal-content.vc-modal .btn-modal-secondary { background: #fff !important; color: #4b4458 !important; border: 1px solid #e6e0ec !important; }
    .modal-content.vc-modal .btn-modal-danger { background: #dc2626 !important; color: #fff !important; border: 0 !important; box-shadow: 0 8px 18px -8px rgba(220, 38, 38, .7); }
    .modal-content.vc-modal .btn-modal:disabled { opacity: .45; box-shadow: none; cursor: not-allowed; }
    /* Schedule-a-viewing window uses the same shell, in purple/blue */
    .modal-content.vc-modal--schedule { max-width: 480px !important; }
    .modal-content.vc-modal--schedule .vc-badge { background: #eff6ff; color: #2563eb; }
    .modal-content.vc-modal--schedule .modal-body { max-height: min(70vh, 620px); overflow-y: auto; }
    .modal-content.vc-modal .btn-modal-primary { background: var(--gradient-primary, linear-gradient(135deg, #8b5cf6, #733e87)) !important; color: #fff !important; border: 0 !important; box-shadow: 0 8px 18px -8px rgba(115, 62, 135, .7); }
    /* Phones: keep the window clear of the bottom tab bar and let its body scroll */
    @media (max-width: 768px) {
      .modal-overlay:has(> .modal-content.vc-modal) { align-items: center !important; padding: 12px 12px calc(92px + env(safe-area-inset-bottom, 0px)) !important; }
      .modal-content.vc-modal { display: flex; flex-direction: column; width: 100% !important; max-height: calc(100dvh - 116px - env(safe-area-inset-bottom, 0px)) !important; margin: 0 !important; }
      .modal-content.vc-modal .modal-body { flex: 1 1 auto; min-height: 0; max-height: none !important; overflow-y: auto; }
      .modal-content.vc-modal .modal-header, .modal-content.vc-modal .modal-footer { flex: none; }
    }
    @keyframes vcIn { from { opacity: 0; transform: translateY(12px) scale(.96); } to { opacity: 1; transform: none; } }
    @keyframes vcPop { 0% { transform: scale(.4); } 100% { transform: scale(1); } }
    @keyframes vcStamp { 0% { transform: translateY(-50%) scale(2) rotate(-16deg); opacity: 0; } 100% { transform: translateY(-50%) rotate(-8deg); opacity: .85; } }
    @media (prefers-reduced-motion: reduce) {
      .crq-letter, .crq-arrow, .modal-content.vc-modal, .vc-badge, .vc-ticket::after { animation: none; }
      .crq-arrow { stroke-dashoffset: 0; }
    }
  `
  document.head.appendChild(style)
}

const TYPES = {
  unit_number: { name: 'Unit number', icon: '#', color: '#733e87', soft: '#f3e8f8' },
  owner_data: { name: 'Owner info', icon: '☺', color: '#0f766e', soft: '#dff5f1' },
  viewing: { name: 'Viewing', icon: '👁', color: '#2563eb', soft: '#e7efff' },
}

/**
 * SweetAlert options for "Cancel this request?". The answers mean the same as before:
 * confirm = cancel the request, cancel = keep it.
 */
export const cancelConfirmOptions = (requestType, agentName, { place = '', withReason = false, reasons = [] } = {}) => {
  ensureCancelRequestStyles()
  const t = TYPES[requestType] || TYPES.owner_data
  const who = agentName ? esc(agentName) : 'the agent'
  return {
    html: `
      <div class="crq-art" aria-hidden="true">
        <svg viewBox="0 0 150 104">
          <circle cx="40" cy="52" r="30" fill="${t.soft}"/>
          <text x="40" y="60" text-anchor="middle" font-size="24" font-weight="800" fill="${t.color}" font-family="Arial">${t.icon}</text>
          <path class="crq-arrow" d="M120 26 Q 88 8 62 30" fill="none" stroke="#dc2626" stroke-width="3" stroke-linecap="round"/>
          <path class="crq-arrow" d="M62 30 l2 -9 M62 30 l9 1" fill="none" stroke="#dc2626" stroke-width="3" stroke-linecap="round"/>
          <g class="crq-letter">
            <rect x="80" y="38" width="44" height="30" rx="5" fill="#fff" stroke="#e1d6e8" stroke-width="1.5"/>
            <path d="M81 40 102 55 123 40" fill="none" stroke="#c9b8d4" stroke-width="1.5" stroke-linejoin="round"/>
            <circle cx="102" cy="55" r="5" fill="#d4a72c"/>
          </g>
        </svg>
      </div>
      <span class="crq-chip" style="--crq:${t.color};--crq-soft:${t.soft}"><i>${t.icon}</i>${t.name} request${place ? ` · ${esc(place)}` : ''}</span>
      <p class="crq-title">Cancel this request?</p>
      <p class="crq-text">Your request will be taken back from ${who}. You can send it again at any time.</p>
      ${withReason && reasons.length ? `<div class="crq-reasons" role="group" aria-label="Quick reasons">${reasons.map((r) => `<button type="button" data-reason="${esc(r)}">${esc(r)}</button>`).join('')}</div>` : ''}`,
    ...(withReason ? {
      input: 'textarea',
      inputPlaceholder: 'Reason (optional): why are you cancelling?',
      inputAttributes: { maxlength: '255', 'aria-label': 'Reason (optional)' },
      didOpen: (popup) => {
        const box = popup.querySelector('.swal2-textarea')
        popup.querySelectorAll('.crq-reasons button').forEach((btn) => {
          btn.addEventListener('click', () => {
            if (!box) return
            box.value = btn.dataset.reason || ''
            popup.querySelectorAll('.crq-reasons button').forEach((b) => b.classList.toggle('is-on', b === btn))
            box.focus()
          })
        })
      },
    } : {}),
    showCancelButton: true,
    confirmButtonText: 'Yes, cancel it',
    cancelButtonText: 'Keep request',
    reverseButtons: true,
    focusCancel: true,
    buttonsStyling: false,
    customClass: {
      popup: 'crq-popup',
      confirmButton: 'crq-btn crq-btn--go',
      cancelButton: 'crq-btn crq-btn--keep',
    },
  }
}

/** Quick reasons for cancelling a viewing (they fill the same reason box). */
export const VIEWING_CANCEL_REASONS = [
  'Client changed plans',
  'Time no longer works',
  'Client found another unit',
  'Booked by mistake',
]

/** SweetAlert options for the short "Cancelled" note after a cancel succeeds. */
export const cancelDoneOptions = (text = 'Request cancelled successfully') => {
  ensureCancelRequestStyles()
  return {
    icon: 'success',
    title: 'Request cancelled',
    text,
    timer: 1600,
    timerProgressBar: true,
    showConfirmButton: false,
    customClass: { popup: 'crq-done' },
  }
}

/** Quick reasons for cancelling any request from My Orders. */
export const ORDER_CANCEL_REASONS = [
  'No longer needed',
  'Client changed plans',
  'Sent by mistake',
  'Found another unit',
]

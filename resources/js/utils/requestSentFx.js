// "Request sent" motion for the listing page, one scene per request type:
//   unit_number -> a padlock gets a knock and a gold REQUESTED ribbon
//   owner_data  -> the house doorbell rings and the agent peeks out: "Coming!"
//   viewing     -> an appointment ticket prints and its stub tears off
// Flow: showRequestSending() while the request is on its way (centred "Sending…" card),
// then playRequestSentFx() swaps in the scene once it succeeded, or
// hideRequestSending() closes it if the request failed.
// Decoration only: it floats over the page (no layout change), ignores clicks,
// and closes itself ~3s after the scene starts.
// Only transform and opacity animate. Reduced-motion users get a still card.

const STYLE_ID = 'request-sent-fx-v1'
const HOST_ID = 'request-sent-fx'

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))

const ensureStyles = () => {
  if (document.getElementById(STYLE_ID)) return
  const style = document.createElement('style')
  style.id = STYLE_ID
  style.textContent = `
    #${HOST_ID} { position: fixed; inset: 0; z-index: 2147483000; display: grid; place-items: center; padding: 16px; pointer-events: none; font-family: Montserrat, Arial, sans-serif; background: rgba(26, 18, 32, 0.22); animation: rsfDim .25s ease-out both; }
    #${HOST_ID}.is-out { animation: rsfUndim .3s ease-in forwards; }
    .rsf-card { width: min(320px, 100%); position: relative; overflow: hidden; border-radius: 20px; background: #fff; border: 1px solid #ebe6f0; box-shadow: 0 20px 44px rgba(40, 15, 60, 0.26); animation: rsfIn .45s cubic-bezier(.3,1.4,.5,1) both; }
    .rsf-card.is-out, #${HOST_ID}.is-out .rsf-card { animation: rsfOut .3s ease-in forwards; }
    .rsf-card.is-swap { animation: rsfSwap .4s cubic-bezier(.3,1.4,.5,1) both; }
    /* sending */
    .rsf-send { position: absolute; left: 50%; top: 50%; width: 74px; height: 52px; margin: -34px 0 0 -37px; animation: rsfBob 1.1s ease-in-out infinite; }
    .rsf-send__env { position: absolute; inset: 0; border-radius: 8px; background: #fff; border: 1px solid #e9e1ef; box-shadow: 0 10px 20px rgba(40, 15, 60, .2); overflow: hidden; }
    .rsf-send__flap { position: absolute; left: 0; right: 0; top: 0; height: 30px; background: linear-gradient(160deg, #f6eefa, #eadff1); clip-path: polygon(0 0, 100% 0, 50% 100%); }
    .rsf-send__seal { position: absolute; left: 50%; top: 20px; width: 18px; height: 18px; margin-left: -9px; border-radius: 50%; background: radial-gradient(circle at 35% 35%, #f0cf6a, #b88a17); }
    .rsf-send__dot { position: absolute; top: 50%; width: 7px; height: 7px; margin-top: -3px; border-radius: 50%; background: #d4a72c; opacity: 0; animation: rsfDash 1.1s ease-in infinite; }
    .rsf-send__dot:nth-child(2) { animation-delay: .18s; } .rsf-send__dot:nth-child(3) { animation-delay: .36s; }
    .rsf-progress { position: absolute; left: 14px; right: 14px; bottom: 0; height: 3px; border-radius: 3px; overflow: hidden; background: #efe8f4; }
    .rsf-progress::after { content: ""; position: absolute; top: 0; bottom: 0; width: 40%; border-radius: 3px; background: linear-gradient(90deg, var(--color-primary, #733e87), #d4a72c); animation: rsfSlide 1.1s ease-in-out infinite; }
    @keyframes rsfDim { from { opacity: 0; } to { opacity: 1; } }
    @keyframes rsfUndim { to { opacity: 0; } }
    @keyframes rsfSwap { 0% { transform: scale(.96); } 60% { transform: scale(1.02); } 100% { transform: none; } }
    @keyframes rsfBob { 0%, 100% { transform: translateY(0) rotate(-3deg); } 50% { transform: translateY(-6px) rotate(3deg); } }
    @keyframes rsfDash { 0% { left: -18px; opacity: 0; } 30% { opacity: 1; } 100% { left: -46px; opacity: 0; } }
    @keyframes rsfSlide { from { transform: translateX(-100%); } to { transform: translateX(260%); } }
    .rsf-stage { position: relative; height: 150px; background: #f6f0f9; overflow: hidden; }
    .rsf-text { padding: 10px 14px 13px; }
    .rsf-text b { display: block; font-size: 14.5px; color: #1a1220; }
    .rsf-text span { display: block; font-size: 12.5px; color: #64748b; margin-top: 1px; }
    .rsf-bar { position: absolute; left: 14px; right: 14px; bottom: 0; height: 3px; border-radius: 3px; background: var(--color-primary, #733e87); transform-origin: left; animation: rsfBar 3s linear forwards; }
    /* lock */
    .rsf-lock { position: absolute; left: 50%; top: 10px; width: 110px; height: 110px; margin-left: -55px; }
    .rsf-lock .rsf-body { transform-box: view-box; transform-origin: 60px 74px; animation: rsfKnock .6s ease-in-out .15s 2; }
    .rsf-knock { position: absolute; font-weight: 800; color: var(--color-primary, #733e87); font-size: 12.5px; opacity: 0; animation: rsfWord 1.1s ease-out forwards; }
    .rsf-ribbon { position: absolute; left: -10%; right: -10%; top: 54px; height: 22px; display: grid; place-items: center; background: linear-gradient(90deg, #d4a72c, #f0cf6a, #d4a72c); color: #5a3d00; font-weight: 800; font-size: 11px; letter-spacing: .16em; box-shadow: 0 4px 10px rgba(120, 80, 0, .25); transform: rotate(-11deg) scaleX(0); animation: rsfRibbon .5s cubic-bezier(.3,1.3,.5,1) 1.35s forwards; }
    /* doorbell */
    .rsf-house { position: absolute; left: 50%; bottom: 0; width: 170px; height: 140px; margin-left: -85px; }
    .rsf-win { animation: rsfLight .3s ease-out .5s forwards; }
    .rsf-face { opacity: 0; transform: translateY(8px); animation: rsfPeek .45s cubic-bezier(.3,1.6,.5,1) .9s forwards; }
    .rsf-bell { transform-box: fill-box; transform-origin: 50% 0; animation: rsfRing .25s ease-in-out 5; }
    .rsf-wave { position: absolute; width: 26px; height: 26px; border-radius: 50%; border: 2px solid #d4a72c; left: calc(50% + 40px); top: 70px; opacity: 0; animation: rsfWave 1s ease-out 2; }
    .rsf-speech { position: absolute; left: calc(50% - 112px); top: 14px; padding: 5px 10px; border-radius: 12px 12px 3px 12px; background: #1a1220; color: #fff; font-size: 12px; font-weight: 700; opacity: 0; transform: scale(.6); transform-origin: 100% 100%; animation: rsfPop .35s cubic-bezier(.3,1.6,.5,1) 1.3s forwards; }
    .rsf-ding { position: absolute; font-weight: 800; color: #b88a17; font-size: 13px; opacity: 0; animation: rsfWord 1.1s ease-out forwards; }
    /* ticket */
    .rsf-slot { position: absolute; left: 50%; top: 14px; width: 190px; height: 9px; margin-left: -95px; border-radius: 5px; background: #1a1220; }
    .rsf-ticket { position: absolute; left: 50%; top: 18px; width: 172px; margin-left: -86px; border-radius: 0 0 12px 12px; background: #fff; box-shadow: 0 10px 20px rgba(40, 15, 60, .18); font-size: 11px; clip-path: inset(0 0 100% 0); animation: rsfPrint 1.1s steps(9) .1s forwards; }
    .rsf-t1 { position: relative; padding: 9px 11px 8px; border-bottom: 2px dashed #ebe6f0; }
    .rsf-t1 b { display: block; font-size: 12.5px; color: #1a1220; }
    .rsf-t1 small { color: #64748b; }
    .rsf-t1::before, .rsf-t1::after { content: ""; position: absolute; bottom: -8px; width: 14px; height: 14px; border-radius: 50%; background: #f6f0f9; }
    .rsf-t1::before { left: -7px; } .rsf-t1::after { right: -7px; }
    .rsf-t2 { display: flex; justify-content: space-between; align-items: center; padding: 7px 11px; animation: rsfTear .6s cubic-bezier(.5,0,.3,1) 1.6s forwards; }
    .rsf-code { font-family: "Courier New", monospace; font-weight: 700; letter-spacing: .08em; color: var(--color-primary, #733e87); font-size: 12px; }
    .rsf-barcode { width: 56px; height: 18px; background: repeating-linear-gradient(90deg, #1a1220 0 2px, transparent 2px 3px, #1a1220 3px 4px, transparent 4px 6px); }
    @keyframes rsfIn { from { opacity: 0; transform: translateY(-18px) scale(.94); } to { opacity: 1; transform: none; } }
    @keyframes rsfOut { to { opacity: 0; transform: translateY(-12px) scale(.97); } }
    @keyframes rsfBar { from { transform: scaleX(1); } to { transform: scaleX(0); } }
    @keyframes rsfKnock { 20% { transform: rotate(-8deg); } 40% { transform: rotate(7deg); } 60% { transform: rotate(-4deg); } 80% { transform: rotate(2deg); } }
    @keyframes rsfWord { 0% { opacity: 0; transform: translateY(6px) scale(.8); } 20% { opacity: 1; transform: none; } 100% { opacity: 0; transform: translateY(-14px); } }
    @keyframes rsfRibbon { to { transform: rotate(-11deg) scaleX(1); } }
    @keyframes rsfLight { to { opacity: 1; } }
    @keyframes rsfPeek { to { opacity: 1; transform: none; } }
    @keyframes rsfRing { 25% { transform: rotate(18deg); } 75% { transform: rotate(-18deg); } }
    @keyframes rsfWave { from { transform: scale(.6); opacity: 1; } to { transform: scale(3); opacity: 0; } }
    @keyframes rsfPop { to { opacity: 1; transform: none; } }
    @keyframes rsfPrint { to { clip-path: inset(0 0 0 0); } }
    @keyframes rsfTear { to { transform: translate(60px, 50px) rotate(16deg) scale(.6); opacity: 0; } }
    @media (prefers-reduced-motion: reduce) {
      .rsf-card, .rsf-card *, .rsf-card *::before, .rsf-card *::after { animation-duration: .01s !important; animation-delay: 0s !important; animation-iteration-count: 1 !important; }
    }
  `
  document.head.appendChild(style)
}

const lockScene = () => `
  <svg class="rsf-lock" viewBox="0 0 120 120" aria-hidden="true">
    <path d="M40 52V38a20 20 0 0 1 40 0v14" fill="none" stroke="#94a3b8" stroke-width="9" stroke-linecap="round"/>
    <g class="rsf-body"><rect x="28" y="50" width="64" height="48" rx="10" fill="#d4a72c"/><rect x="28" y="50" width="64" height="14" rx="7" fill="#e6bd4a"/><circle cx="60" cy="74" r="7" fill="#7a5a10"/><rect x="57" y="76" width="6" height="12" rx="2" fill="#7a5a10"/></g>
  </svg>
  <span class="rsf-knock" style="left:22%;top:18%;animation-delay:.15s">knock</span>
  <span class="rsf-knock" style="right:20%;top:30%;animation-delay:.75s">knock!</span>
  <div class="rsf-ribbon">REQUESTED</div>`

const bellScene = () => `
  <svg class="rsf-house" viewBox="0 0 200 165" aria-hidden="true">
    <path d="M20 80 100 20l80 60" fill="var(--color-primary, #733e87)"/>
    <rect x="34" y="78" width="132" height="88" fill="#fff" stroke="#e9e1ef"/>
    <rect x="52" y="96" width="38" height="30" rx="3" fill="#cfd8e3"/>
    <rect class="rsf-win" x="52" y="96" width="38" height="30" rx="3" fill="#fde68a" opacity="0"/>
    <g class="rsf-face"><circle cx="71" cy="114" r="9" fill="#e8b98f"/><path d="M62 112q0-9 9-9t9 9q-3-4-9-4t-9 4" fill="#22160d"/><circle cx="68" cy="114" r="1" fill="#1a1220"/><circle cx="74" cy="114" r="1" fill="#1a1220"/></g>
    <rect x="112" y="108" width="34" height="58" rx="3" fill="#5a3d2e"/><circle cx="140" cy="138" r="2" fill="#d4a72c"/>
    <g class="rsf-bell"><rect x="150" y="104" width="10" height="14" rx="5" fill="#d4a72c"/><circle cx="155" cy="120" r="2" fill="#b88a17"/></g>
  </svg>
  <span class="rsf-wave"></span><span class="rsf-wave" style="animation-delay:.3s"></span>
  <span class="rsf-ding" style="left:calc(50% + 58px);top:40px">ding</span>
  <span class="rsf-ding" style="left:calc(50% + 70px);top:58px;animation-delay:.45s">dong!</span>
  <span class="rsf-speech">Coming! 👋</span>`

const ticketScene = ({ place, when, code }) => `
  <span class="rsf-slot"></span>
  <div class="rsf-ticket">
    <div class="rsf-t1"><b>Viewing request</b><small>${esc(place)}${when ? ` · ${esc(when)}` : ''}</small></div>
    <div class="rsf-t2"><span class="rsf-code">${esc(code)}</span><span class="rsf-barcode"></span></div>
  </div>`

let removeTimer = null

const SENDING_LABELS = {
  unit_number: 'Requesting the unit number',
  owner_data: 'Requesting owner info',
  viewing: 'Requesting a viewing',
}

const getHost = () => {
  ensureStyles()
  clearTimeout(removeTimer)
  let host = document.getElementById(HOST_ID)
  if (!host) {
    host = document.createElement('div')
    host.id = HOST_ID
    host.setAttribute('role', 'status')
    host.setAttribute('aria-live', 'polite')
    document.body.appendChild(host)
  }
  host.classList.remove('is-out')
  return host
}

/** Centred "Sending…" card shown while a request is on its way. */
export const showRequestSending = (type) => {
  try {
    const host = getHost()
    host.dataset.state = 'sending'
    host.innerHTML = `<div class="rsf-card"><div class="rsf-stage" aria-hidden="true"><div class="rsf-send"><span class="rsf-send__dot"></span><span class="rsf-send__dot"></span><span class="rsf-send__dot"></span><div class="rsf-send__env"><span class="rsf-send__flap"></span></div><span class="rsf-send__seal"></span></div></div><div class="rsf-text"><b>Sending your request…</b><span>${SENDING_LABELS[type] || 'Sending'}. This takes a moment.</span></div><span class="rsf-progress"></span></div>`
  } catch {
    /* decoration only */
  }
}

/** Closes the "Sending…" card (used when the request failed). Leaves a playing scene alone. */
export const hideRequestSending = () => {
  const host = document.getElementById(HOST_ID)
  if (!host || host.dataset.state !== 'sending') return
  host.classList.add('is-out')
  removeTimer = setTimeout(() => host.remove(), 320)
}

/**
 * @param {'unit_number'|'owner_data'|'viewing'} type
 * @param {{ agent?: string, place?: string, when?: string, listingId?: string|number }} info
 */
export const playRequestSentFx = (type, info = {}) => {
  try {
    const agent = info.agent ? esc(info.agent) : 'The agent'
    const scenes = {
      unit_number: { scene: lockScene(), title: 'Unit number requested', note: `${agent} will unlock it for you soon.` },
      owner_data: { scene: bellScene(), title: 'Owner info requested', note: `${agent} got your ring and will reply soon.` },
      viewing: {
        scene: ticketScene({ place: info.place || 'This listing', when: info.when, code: `VIEW-${info.listingId ?? ''}` }),
        title: 'Viewing requested',
        note: `${agent} will confirm the time.`,
      },
    }
    const pick = scenes[type]
    if (!pick) {
      hideRequestSending()
      return
    }
    const host = getHost()
    const swapping = host.dataset.state === 'sending'
    host.dataset.state = 'scene'
    host.innerHTML = `<div class="rsf-card${swapping ? ' is-swap' : ''}"><div class="rsf-stage" aria-hidden="true">${pick.scene}</div><div class="rsf-text"><b>${pick.title}</b><span>${pick.note}</span></div><span class="rsf-bar"></span></div>`
    removeTimer = setTimeout(() => {
      host.classList.add('is-out')
      removeTimer = setTimeout(() => host.remove(), 320)
    }, 3000)
  } catch {
    /* decoration only: never interrupt the request flow */
  }
}

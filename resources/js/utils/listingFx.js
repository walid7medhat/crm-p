// Small, GPU-friendly feedback effects for listing cards:
//  - playSaveFx: heart pop, dot burst, floating heart and a "Saved ✓ View" pill
//  - flyToCompare: a listing photo flies along an arc into its compare-dock slot
//  - restartClass: replay a one-shot CSS animation class
// Only transform and opacity animate. Users who prefer reduced motion get the
// end state (and the pill) without the movement.

const STYLE_ID = 'listing-fx-styles-v1';

const reduceMotion = () => {
  try {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
  } catch {
    return false;
  }
};

const ensureStyles = () => {
  if (document.getElementById(STYLE_ID)) return;
  const style = document.createElement('style');
  style.id = STYLE_ID;
  style.textContent = `
    .lfx-pop { animation: lfxPop 0.5s cubic-bezier(0.3, 1.5, 0.5, 1); }
    .lfx-deflate { animation: lfxDeflate 0.35s ease-out; }
    @keyframes lfxPop { 0% { transform: scale(1); } 20% { transform: scale(0.78); } 55% { transform: scale(1.3); } 80% { transform: scale(0.95); } 100% { transform: scale(1); } }
    @keyframes lfxDeflate { 0% { transform: scale(1); } 40% { transform: scale(0.72); } 100% { transform: scale(1); } }
    .lfx-burst { position: absolute; width: 0; height: 0; z-index: 5; pointer-events: none; }
    .lfx-burst span { position: absolute; left: -3px; top: -3px; width: 6px; height: 6px; border-radius: 50%; animation: lfxDot 0.6s ease-out forwards; }
    @keyframes lfxDot { 0% { transform: translate(0, 0) scale(0.4); opacity: 1; } 100% { transform: translate(var(--x), var(--y)) scale(1); opacity: 0; } }
    .lfx-float { position: absolute; z-index: 5; pointer-events: none; color: var(--color-primary, #733e87); font-size: 14px; line-height: 1; animation: lfxFloat 0.9s ease-out forwards; }
    @keyframes lfxFloat { 0% { transform: translateY(0) scale(0.6); opacity: 0; } 20% { opacity: 1; } 100% { transform: translateY(-38px) scale(1.1); opacity: 0; } }
    .lfx-toast { position: absolute; z-index: 5; display: flex; align-items: center; gap: 8px; padding: 6px 6px 6px 12px; border-radius: 999px; background: #fff; color: #1a1220; font-size: 13px; font-weight: 700; line-height: 1.2; white-space: nowrap; box-shadow: 0 6px 16px rgba(15, 23, 42, 0.18); transform-origin: 100% 50%; animation: lfxToastIn 0.35s cubic-bezier(0.3, 1.4, 0.5, 1); }
    .lfx-toast--plain { padding-right: 12px; color: #64748b; font-weight: 600; }
    .lfx-toast b { color: var(--color-primary, #733e87); }
    .lfx-toast button { border: 0; font: inherit; font-size: 12px; color: #fff; background: var(--color-primary, #733e87); padding: 4px 10px; border-radius: 999px; cursor: pointer; }
    .lfx-toast.is-out { animation: lfxToastOut 0.25s ease-in forwards; }
    @keyframes lfxToastIn { 0% { transform: scaleX(0.3) translateX(14px); opacity: 0; } 100% { transform: none; opacity: 1; } }
    @keyframes lfxToastOut { to { transform: translateX(10px); opacity: 0; } }
    .lfx-ghost { position: fixed; z-index: 2000; pointer-events: none; overflow: hidden; border-radius: 50%; box-shadow: 0 10px 24px rgba(15, 23, 42, 0.3); }
    .lfx-ghost img { width: 100%; height: 100%; object-fit: cover; display: block; }
    @media (prefers-reduced-motion: reduce) {
      .lfx-pop, .lfx-deflate, .lfx-toast { animation: none; }
    }
  `;
  document.head.appendChild(style);
};

export const restartClass = (el, cls) => {
  if (!el) return;
  el.classList.remove(cls);
  void el.offsetWidth; // reflow so the animation plays again
  el.classList.add(cls);
};

const later = (fn, ms) => window.setTimeout(fn, ms);

/**
 * Feedback for the save (heart) button. The effects are placed in the button's
 * positioned parent (the card photo), next to the button.
 */
export const playSaveFx = (button, saved, { onView, host: hostEl } = {}) => {
  if (!button) return;
  const host = hostEl || button.offsetParent || button.parentElement;
  if (!host) return;
  ensureStyles();
  host.querySelectorAll(':scope > .lfx-toast').forEach((node) => node.remove());

  // Center of the heart, relative to its host.
  const hostRect = host.getBoundingClientRect();
  const rect = button.getBoundingClientRect();
  const cx = rect.left - hostRect.left + rect.width / 2;
  const cy = rect.top - hostRect.top + rect.height / 2;
  const rightGap = hostRect.right - rect.left + 8;

  restartClass(button, saved ? 'lfx-pop' : 'lfx-deflate');

  if (saved && !reduceMotion()) {
    const burst = document.createElement('div');
    burst.className = 'lfx-burst';
    burst.style.left = `${cx}px`;
    burst.style.top = `${cy}px`;
    burst.innerHTML = Array.from({ length: 10 }, (_, i) => {
      const angle = (i / 10) * Math.PI * 2;
      const radius = 26 + (i % 2) * 8;
      const color = i % 3 ? 'var(--color-primary, #733e87)' : '#d4a72c';
      return `<span style="background:${color};--x:${(Math.cos(angle) * radius).toFixed(1)}px;--y:${(Math.sin(angle) * radius).toFixed(1)}px"></span>`;
    }).join('');
    host.appendChild(burst);
    later(() => burst.remove(), 700);

    const float = document.createElement('i');
    float.className = 'lfx-float ri-heart-fill';
    float.setAttribute('aria-hidden', 'true');
    float.style.left = `${cx - 7}px`;
    float.style.top = `${cy - 14}px`;
    host.appendChild(float);
    later(() => float.remove(), 950);
  }

  const toast = document.createElement('div');
  toast.className = saved ? 'lfx-toast' : 'lfx-toast lfx-toast--plain';
  toast.setAttribute('role', 'status');
  toast.style.top = `${Math.max(4, cy - 15)}px`;
  toast.style.right = `${rightGap}px`;
  if (saved) {
    toast.innerHTML = onView ? '<b>Saved ✓</b><button type="button">View</button>' : '<b>Saved ✓</b>';
    if (!onView) toast.style.paddingRight = '12px';
    toast.querySelector('button')?.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      onView();
    });
  } else {
    toast.textContent = 'Removed from saved';
  }
  host.appendChild(toast);
  later(() => {
    toast.classList.add('is-out');
    later(() => toast.remove(), 260);
  }, saved ? 1900 : 1200);
};

/**
 * Flies a copy of `fromImg` (a card photo) into `toEl` (a compare-dock slot).
 * Resolves when it lands. Resolves at once when motion is reduced or an element is missing.
 */
export const flyToCompare = (fromImg, toEl) => new Promise((resolve) => {
  if (!fromImg || !toEl || reduceMotion() || typeof fromImg.animate !== 'function') {
    resolve();
    return;
  }
  ensureStyles();
  const a = fromImg.getBoundingClientRect();
  const b = toEl.getBoundingClientRect();
  if (!a.width || !b.width) {
    resolve();
    return;
  }
  const size = Math.min(a.width, a.height);
  const x0 = a.left + (a.width - size) / 2;
  const y0 = a.top + (a.height - size) / 2;
  const ghost = document.createElement('div');
  ghost.className = 'lfx-ghost';
  Object.assign(ghost.style, { left: `${x0}px`, top: `${y0}px`, width: `${size}px`, height: `${size}px` });
  const img = document.createElement('img');
  img.src = fromImg.currentSrc || fromImg.src;
  img.alt = '';
  ghost.appendChild(img);
  document.body.appendChild(ghost);

  const dx = b.left + b.width / 2 - (x0 + size / 2);
  const dy = b.top + b.height / 2 - (y0 + size / 2);
  const scale = b.width / size;
  const lift = Math.min(140, Math.abs(dy) * 0.45 + 60);
  const animation = ghost.animate([
    { transform: 'translate(0, 0) scale(1)', opacity: 0.95 },
    { transform: `translate(${dx * 0.45}px, ${dy * 0.45 - lift}px) scale(${(0.55 + scale) / 2})`, opacity: 1, offset: 0.5 },
    { transform: `translate(${dx}px, ${dy}px) scale(${scale})`, opacity: 1 },
  ], { duration: 700, easing: 'cubic-bezier(0.45, 0, 0.25, 1)' });
  const finish = () => {
    ghost.remove();
    resolve();
  };
  animation.onfinish = finish;
  animation.oncancel = finish;
});

/** The visible photo of a listing card for `id` (desktop or mobile card). */
export const findListingCardImage = (id) => {
  const selector = [
    `.property-card-link[href="/property-details/${id}"] .property-image img.is-current`,
    `.ml-card__link[href="/property-details/${id}"] .ml-card__image.is-current`,
  ].join(', ');
  return [...document.querySelectorAll(selector)].find((node) => node.offsetParent !== null) || null;
};

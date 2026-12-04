import { nextTick, onBeforeUnmount, onMounted, onUpdated, watch } from 'vue'

/**
 * Moves a pill (`.req-tab-ind` inside the tab track) under the active tab.
 * Display only: reads the active tab's position, never changes which tab is active.
 * @param {import('vue').Ref<HTMLElement|null>} trackRef the tab container
 * @param {() => unknown} activeSource changes whenever the active tab changes
 */
export function useSlidingTabs(trackRef, activeSource, { indicator = '.req-tab-ind', active = '.tab-btn.active' } = {}) {
  let observer = null

  const place = () => {
    const track = trackRef.value
    if (!track) return
    const pill = track.querySelector(indicator)
    const on = track.querySelector(active)
    if (!pill) return
    if (!on) {
      pill.style.opacity = '0'
      return
    }
    pill.style.opacity = '1'
    pill.style.width = `${on.offsetWidth}px`
    pill.style.height = `${on.offsetHeight}px`
    pill.style.transform = `translate(${on.offsetLeft}px, ${on.offsetTop}px)`
  }

  const schedule = () => nextTick(() => requestAnimationFrame(place))

  watch(activeSource, schedule)
  // Tab counts can change a tab's width.
  onUpdated(() => requestAnimationFrame(place))

  onMounted(() => {
    schedule()
    if (typeof ResizeObserver === 'function' && trackRef.value) {
      observer = new ResizeObserver(place)
      observer.observe(trackRef.value)
    }
    // Fonts can change tab widths after the first paint.
    document.fonts?.ready?.then(place).catch(() => {})
  })

  onBeforeUnmount(() => observer?.disconnect())

  return { refreshTabs: schedule }
}

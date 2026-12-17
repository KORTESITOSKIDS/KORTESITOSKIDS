import { watch } from 'vue'

const layerOf = (slide) => slide.querySelector('[data-carousel-parallax]')

function reset(carousel) {
  for (const slide of carousel.slideNodes()) {
    const layer = layerOf(slide)
    if (layer) layer.style.transform = ''
  }
}

// Moves each slide's image a bit slower than the slide, up to `amount` of its width.
export function useCarouselParallax(api, enabled, amount) {
  // Measures every slide first and moves them after, so the browser lays out once per frame.
  function move() {
    const view = api.value.rootNode().getBoundingClientRect()
    const shifts = api.value.slideNodes().map((slide) => {
      const box = slide.getBoundingClientRect()
      const offset = (box.left + box.width / 2 - view.left - view.width / 2) / view.width
      return [layerOf(slide), -Math.max(-1, Math.min(1, offset)) * amount * box.width]
    })

    for (const [layer, shift] of shifts) {
      if (layer) layer.style.transform = `translateX(${shift}px)`
    }
  }

  watch(
    [api, enabled],
    ([carousel, on], _, onCleanup) => {
      if (!carousel || !on) return

      move()
      carousel.on('scroll', move).on('reInit', move).on('resize', move)
      onCleanup(() => {
        carousel.off('scroll', move).off('reInit', move).off('resize', move)
        reset(carousel)
      })
    },
    { immediate: true, flush: 'post' },
  )
}

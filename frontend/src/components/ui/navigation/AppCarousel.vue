<script setup>
// Draggable carousel (Embla): arrows and dots below the cards, optional image parallax.
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import emblaCarouselVue from 'embla-carousel-vue'
import { WheelGesturesPlugin } from 'embla-carousel-wheel-gestures'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useCarouselParallax } from '@/composables/useCarouselParallax'

const props = defineProps({
  items: { type: Array, required: true },
  itemKey: { type: String, default: 'id' },
  label: { type: String, default: '' },
  labelledby: { type: String, default: '' }, // id of a visible title; wins over label
  slideClass: { type: String, default: 'basis-full' }, // slide width per breakpoint
  parallax: { type: Boolean, default: false },
  prevLabel: { type: String, default: 'Ver anteriores' },
  nextLabel: { type: String, default: 'Ver siguientes' },
})

const [viewport, api] = emblaCarouselVue({ align: 'start', containScroll: 'trimSnaps' }, [WheelGesturesPlugin()])
const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)')
const reducedMotion = ref(motionQuery.matches)
const snaps = ref([])
const selected = ref(0)
const canPrev = ref(false)
const canNext = ref(false)
const parallaxOn = computed(() => props.parallax && !reducedMotion.value)

useCarouselParallax(api, parallaxOn, 0.08)

watch(
  api,
  (carousel, _, onCleanup) => {
    if (!carousel) return

    const sync = () => {
      snaps.value = carousel.scrollSnapList()
      selected.value = carousel.selectedScrollSnap()
      canPrev.value = carousel.canScrollPrev()
      canNext.value = carousel.canScrollNext()
    }
    sync()
    carousel.on('select', sync).on('reInit', sync)
    onCleanup(() => carousel.off('select', sync).off('reInit', sync))
  },
  { immediate: true },
)

const prev = () => api.value?.scrollPrev(reducedMotion.value)
const next = () => api.value?.scrollNext(reducedMotion.value)
const goTo = (index) => api.value?.scrollTo(index, reducedMotion.value)

const syncMotion = () => (reducedMotion.value = motionQuery.matches)

onMounted(() => motionQuery.addEventListener('change', syncMotion))
onBeforeUnmount(() => motionQuery.removeEventListener('change', syncMotion))
</script>

<template>
  <div
    role="region"
    aria-roledescription="carrusel"
    :aria-labelledby="labelledby || undefined"
    :aria-label="labelledby ? undefined : label"
  >
    <!-- data-lenis-prevent-horizontal: Lenis leaves horizontal swipes to the carousel -->
    <div ref="viewport" data-lenis-prevent-horizontal class="-my-4 overflow-hidden py-4">
      <div class="-ml-4 flex touch-pan-y touch-pinch-zoom">
        <div
          v-for="(item, index) in items"
          :key="item[itemKey]"
          role="group"
          aria-roledescription="tarjeta"
          :aria-label="`${index + 1} de ${items.length}`"
          class="min-w-0 shrink-0 grow-0 pl-4"
          :class="slideClass"
        >
          <slot :item="item" :index="index" :parallax="parallaxOn" />
        </div>
      </div>
    </div>

    <!-- The row keeps its height when every card fits, so the page below never jumps -->
    <div class="mt-4 flex items-center justify-between gap-4" :class="{ invisible: snaps.length < 2 }">
      <div class="flex gap-2">
        <button
          type="button"
          class="grid size-12 place-items-center rounded-full border border-border bg-surface text-ink transition-opacity disabled:opacity-40"
          :disabled="!canPrev"
          :aria-label="prevLabel"
          @click="prev"
        >
          <PhCaretLeft :size="22" aria-hidden="true" />
        </button>
        <button
          type="button"
          class="grid size-12 place-items-center rounded-full border border-border bg-surface text-ink transition-opacity disabled:opacity-40"
          :disabled="!canNext"
          :aria-label="nextLabel"
          @click="next"
        >
          <PhCaretRight :size="22" aria-hidden="true" />
        </button>
      </div>

      <div class="flex">
        <button
          v-for="(_, index) in snaps"
          :key="index"
          type="button"
          class="grid h-12 w-6 place-items-center"
          :aria-label="`Ir al grupo ${index + 1} de ${snaps.length}`"
          :aria-current="index === selected ? 'true' : undefined"
          @click="goTo(index)"
        >
          <span
            class="h-2 rounded-pill transition-all duration-300 motion-reduce:transition-none"
            :class="index === selected ? 'w-5 bg-primary' : 'w-2 bg-field-border'"
            aria-hidden="true"
          />
        </button>
      </div>
    </div>
  </div>
</template>

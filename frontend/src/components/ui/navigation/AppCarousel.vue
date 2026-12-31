<script setup>
// Draggable carousel (Embla): arrows and dots below the cards, or arrows beside the #header slot.
import emblaCarouselVue from 'embla-carousel-vue'
import { WheelGesturesPlugin } from 'embla-carousel-wheel-gestures'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import CarouselArrows from '@/components/ui/navigation/CarouselArrows.vue'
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
  slideName: { type: String, default: 'tarjeta' },
  options: { type: Object, default: () => ({}) }, // extra Embla options, read once
  activeIndex: { type: Number, default: -1 }, // slide kept in view
  controls: { type: String, default: 'both' }, // both · dots: centered · responsive: centered dots on phones, arrows too on desktop · none
})

const MAX_DOTS = 8 // more than this do not fit on a phone

const [viewport, api] = emblaCarouselVue({ align: 'start', containScroll: 'trimSnaps', ...props.options }, [WheelGesturesPlugin()])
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
    carousel.on('select', sync).on('reInit', sync)
    showActive(true)
    sync()
    onCleanup(() => carousel.off('select', sync).off('reInit', sync))
  },
  { immediate: true },
)

// Scrolls to the snap that holds the active slide; the first time without animation.
function showActive(jump) {
  const carousel = api.value
  if (!carousel || props.activeIndex < 0) return
  const snap = carousel.internalEngine().slideRegistry.findIndex((slides) => slides.includes(props.activeIndex))
  if (snap >= 0) carousel.scrollTo(snap, jump || reducedMotion.value)
}

watch(() => props.activeIndex, () => showActive(false))

const prev = () => api.value?.scrollPrev(reducedMotion.value)
const next = () => api.value?.scrollNext(reducedMotion.value)
const arrows = computed(() => ({ canPrev: canPrev.value, canNext: canNext.value, prevLabel: props.prevLabel, nextLabel: props.nextLabel }))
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
    <div v-if="$slots.header" class="mb-4 flex items-center justify-between gap-4">
      <slot name="header" />
      <div :class="[{ invisible: snaps.length < 2 }, { 'hidden lg:block': controls === 'responsive' }]">
        <CarouselArrows v-bind="arrows" @prev="prev" @next="next" />
      </div>
    </div>

    <!-- data-lenis-prevent-horizontal: Lenis leaves horizontal swipes to the carousel -->
    <div ref="viewport" data-lenis-prevent-horizontal class="-my-4 overflow-hidden py-4">
      <div class="-ml-4 flex touch-pan-y touch-pinch-zoom">
        <div
          v-for="(item, index) in items"
          :key="item[itemKey]"
          role="group"
          :aria-roledescription="slideName"
          :aria-label="`${index + 1} de ${items.length}`"
          class="min-w-0 shrink-0 grow-0 pl-4"
          :class="slideClass"
        >
          <slot :item="item" :index="index" :parallax="parallaxOn" />
        </div>
      </div>
    </div>

    <!-- The row keeps its height when every card fits, so the page below never jumps -->
    <div
      v-if="!$slots.header && controls !== 'none'"
      class="mt-4 flex items-center gap-4"
      :class="[{ invisible: snaps.length < 2 }, { dots: 'justify-center', responsive: 'justify-center lg:justify-between' }[controls] ?? 'justify-between']"
    >
      <div v-if="controls === 'both' || controls === 'responsive'" :class="{ 'hidden lg:block': controls === 'responsive' }">
        <CarouselArrows v-bind="arrows" @prev="prev" @next="next" />
      </div>

      <div v-if="snaps.length <= MAX_DOTS" class="flex min-w-0">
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
            :class="index === selected ? 'w-8 bg-primary' : 'w-2 bg-field-border'"
            aria-hidden="true"
          />
        </button>
      </div>
    </div>
  </div>
</template>

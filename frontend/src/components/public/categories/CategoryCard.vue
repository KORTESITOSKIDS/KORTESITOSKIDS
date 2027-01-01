<script setup>
// Category card: full illustration with a frosted label; the image can move for the carousel parallax.
import { PhArrowRight } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

const props = defineProps({
  category: { type: Object, required: true },
  to: { type: [String, Object], required: true },
  parallax: { type: Boolean, default: false },
  tone: { type: String, default: 'bg-linen' }, // pastel from the category position
  count: { type: Number, default: null }, // visible services, when the category does not bring them
})

const services = computed(() => {
  const count = props.count ?? props.category.services_count
  if (typeof count !== 'number') return ''
  return `${count} ${count === 1 ? 'servicio' : 'servicios'}`
})
</script>

<template>
  <RouterLink
    :to="to"
    class="group relative block aspect-square overflow-hidden rounded-lg shadow-[0_2px_8px_color-mix(in_srgb,var(--color-ink)_8%,transparent)] outline-none transition duration-300 after:pointer-events-none after:absolute after:inset-0 after:rounded-lg after:opacity-0 after:ring-4 after:ring-primary after:ring-inset focus-visible:after:opacity-100 hover:shadow-[0_8px_8px_color-mix(in_srgb,var(--color-ink)_14%,transparent)] motion-safe:hover:-translate-y-1"
    :class="tone"
  >
    <FallbackImage
      :sources="[category.image]"
      draggable="false"
      data-carousel-parallax
      class="absolute inset-y-0 h-full max-w-none object-cover transition-[scale] duration-300 motion-safe:group-hover:scale-105"
      :class="parallax ? '-left-[8%] w-[116%]' : 'left-0 w-full'"
    />
    <span class="absolute inset-x-3 bottom-3 flex items-center justify-between gap-2 rounded-md bg-surface/95 py-3 pr-3 pl-4">
      <span class="min-w-0">
        <span class="block truncate text-xl font-bold text-ink">{{ category.name }}</span>
        <span v-if="services" class="block text-sm text-ink-soft">{{ services }}</span>
      </span>
      <span
        class="grid size-12 shrink-0 place-items-center rounded-full bg-primary text-surface"
        aria-hidden="true"
      >
        <PhArrowRight :size="20" weight="bold" />
      </span>
    </span>
  </RouterLink>
</template>

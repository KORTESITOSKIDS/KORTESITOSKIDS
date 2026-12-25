<script setup>
// Category card: full illustration with a frosted label; the image can move for the carousel parallax.
import { PhArrowRight } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'
import { withDefault } from '@/lib/images'

const props = defineProps({
  category: { type: Object, required: true },
  to: { type: [String, Object], required: true },
  parallax: { type: Boolean, default: false },
})

const services = computed(() => {
  const count = props.category.services_count
  if (typeof count !== 'number') return ''
  return `${count} ${count === 1 ? 'servicio' : 'servicios'}`
})
</script>

<template>
  <RouterLink
    :to="to"
    class="group relative block aspect-[4/3] overflow-hidden rounded-md bg-primary-soft shadow-[0_2px_8px_color-mix(in_srgb,var(--color-ink)_8%,transparent)] outline-none transition duration-300 after:pointer-events-none after:absolute after:inset-0 after:rounded-md after:opacity-0 after:ring-4 after:ring-primary after:ring-inset focus-visible:after:opacity-100 hover:shadow-[0_8px_8px_color-mix(in_srgb,var(--color-ink)_14%,transparent)] motion-safe:hover:-translate-y-1"
  >
    <FallbackImage
      :sources="withDefault(category.image)"
      draggable="false"
      data-carousel-parallax
      class="absolute inset-y-0 h-full max-w-none object-cover transition-[scale] duration-300 motion-safe:group-hover:scale-105"
      :class="parallax ? '-left-[8%] w-[116%]' : 'left-0 w-full'"
    />
    <span class="glass-label absolute inset-x-2.5 bottom-2.5 flex items-center justify-between gap-2 rounded-sm py-2 pr-2 pl-3.5">
      <span class="min-w-0">
        <span class="block truncate text-lg font-semibold text-ink">{{ category.name }}</span>
        <span v-if="services" class="block text-sm text-ink-soft">{{ services }}</span>
      </span>
      <span
        class="grid size-10 shrink-0 place-items-center rounded-full bg-primary-soft text-primary-hover transition-colors duration-300 group-hover:bg-primary group-hover:text-white"
        aria-hidden="true"
      >
        <PhArrowRight :size="20" weight="bold" />
      </span>
    </span>
  </RouterLink>
</template>

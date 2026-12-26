<script setup>
// Category page hero: the whole photo next to a frosted card with the name and a short summary.
import { computed } from 'vue'
import { formatCOP } from '@/lib/format'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'
import { withDefault } from '@/lib/images'

const props = defineProps({
  category: { type: Object, required: true },
  services: { type: Array, default: () => [] },
})

const images = computed(() => withDefault(props.category.image))
const summary = computed(() => {
  const count = props.services.length
  if (!count) return ''
  const lowest = formatCOP(Math.min(...props.services.map((service) => service.price)))
  return count === 1 ? `1 servicio, ${lowest}` : `${count} servicios, desde ${lowest}`
})
</script>

<template>
  <section aria-labelledby="category-title" class="relative isolate flex min-h-44 gap-3 overflow-hidden rounded-lg bg-primary-soft p-3 lg:h-56 lg:gap-5 lg:p-5">
    <!-- The same photo, blurred, gives each category its own background -->
    <FallbackImage :sources="images" class="absolute inset-0 -z-10 size-full scale-125 object-cover blur-2xl" />
    <div class="glass-label flex min-w-0 flex-1 flex-col justify-center rounded-md p-4 lg:max-w-105 lg:p-8">
      <h1 id="category-title" class="text-xl wrap-break-word lg:text-3xl">{{ category.name }}</h1>
      <p class="mt-1 text-base leading-snug text-ink-soft lg:text-lg">{{ summary }}</p>
    </div>
    <FallbackImage :sources="images" class="ml-auto w-2/5 rounded-md max-[374px]:w-1/3 bg-primary-soft object-cover lg:aspect-[4/3] lg:h-full lg:w-auto" />
  </section>
</template>

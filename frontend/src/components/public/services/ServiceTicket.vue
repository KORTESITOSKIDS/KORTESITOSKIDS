<script setup>
// One service as a salon ticket (Pasarela): picture, name and description, then a dashed cut with two
// half-moon notches and the stub with duration, price and «Ver detalles». The whole ticket opens the service.
import { PhArrowRight, PhClock } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'
import { formatDuration } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'

defineProps({
  service: { type: Object, required: true },
  fallbackImage: { type: String, default: '' },
  tone: { type: String, default: 'bg-linen' }, // pastel of the category
})
</script>

<template>
  <li class="relative overflow-hidden rounded-lg bg-surface shadow-sm lg:flex">
    <span class="relative block aspect-[2/1] lg:aspect-auto lg:w-44 lg:shrink-0" :class="tone">
      <FallbackImage :sources="[service.image, fallbackImage]" loading="lazy" class="absolute inset-0 size-full object-cover" />
    </span>

    <div class="space-y-2 p-5 lg:flex-1 lg:self-center">
      <h3 class="text-xl leading-tight font-bold wrap-break-word text-ink">{{ service.name }}</h3>
      <p v-if="service.description" class="line-clamp-2 text-ink-soft">{{ service.description }}</p>
      <span class="hidden items-center gap-1.5 rounded-pill bg-sand px-3 py-1 font-bold text-ink lg:inline-flex">
        <PhClock :size="16" aria-hidden="true" />{{ formatDuration(service.durationMin) }}
      </span>
    </div>

    <!-- The stub: below the cut on phones, to the right of it on desktop. -->
    <div class="relative flex items-center justify-between gap-4 border-t-2 border-dashed border-border px-5 py-4 lg:w-52 lg:shrink-0 lg:flex-col lg:justify-center lg:border-t-0 lg:border-l-2">
      <span class="absolute top-0 left-0 size-6 -translate-1/2 rounded-full bg-bg" aria-hidden="true" />
      <span class="absolute top-0 right-0 size-6 translate-x-1/2 -translate-y-1/2 rounded-full bg-bg lg:top-auto lg:right-auto lg:bottom-0 lg:left-0 lg:-translate-x-1/2 lg:translate-y-1/2" aria-hidden="true" />
      <span class="space-y-2 lg:text-center">
        <span class="inline-flex items-center gap-1.5 rounded-pill bg-sand px-3 py-1 font-bold text-ink lg:hidden">
          <PhClock :size="16" aria-hidden="true" />{{ formatDuration(service.durationMin) }}
        </span>
        <span class="block text-2xl font-bold whitespace-nowrap text-ink tabular-nums">{{ formatCOP(service.price) }}</span>
      </span>
      <RouterLink
        :to="{ name: 'service', params: { slug: service.slug } }"
        :aria-label="`Ver detalles de ${service.name}`"
        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-pill bg-sand px-5 font-bold whitespace-nowrap text-ink after:absolute after:inset-0 hover:bg-border lg:w-full"
      >
        Ver detalles <PhArrowRight :size="18" aria-hidden="true" />
      </RouterLink>
    </div>
  </li>
</template>

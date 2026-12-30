<script setup>
// Featured work card (Pasarela): picture with the category, name, duration, price and «Ver detalles».
// Without its own photo it shows its category image; without either, only the pastel.
import { PhArrowRight, PhClock } from '@phosphor-icons/vue'
import { formatCOP } from '@/lib/format'
import { formatDuration } from '@/lib/dateTime'
import AppButton from '@/components/ui/controls/AppButton.vue'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

defineProps({
  service: { type: Object, required: true },
  category: { type: Object, default: null },
  tone: { type: String, default: 'bg-linen' }, // pastel behind the picture, from the category position
})
</script>

<template>
  <article class="flex flex-col overflow-hidden rounded-lg bg-surface shadow-sm">
    <div class="relative aspect-[4/3]" :class="tone">
      <FallbackImage :sources="[service.image, category?.image]" loading="lazy" class="size-full object-cover" />
      <span v-if="category" class="absolute top-4 left-4 rounded-pill bg-surface px-4 py-1.5 text-sm font-bold text-ink">
        {{ category.name }}
      </span>
    </div>
    <div class="flex flex-1 flex-col gap-4 p-5">
      <h3 class="text-xl font-bold text-ink">{{ service.name }}</h3>
      <div class="mt-auto flex items-center justify-between gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-pill bg-sand px-3 py-1.5 font-bold text-ink">
          <PhClock :size="18" aria-hidden="true" />
          {{ formatDuration(service.durationMin) }}
        </span>
        <span class="text-xl font-bold text-ink">{{ formatCOP(service.price) }}</span>
      </div>
      <AppButton :to="{ name: 'service', params: { slug: service.slug } }" variant="outline" block class="border-ink!">
        Ver detalles <PhArrowRight :size="20" aria-hidden="true" />
      </AppButton>
    </div>
  </article>
</template>

<script setup>
// Service card. Without its own photo it shows its category image (or the default one).
import { PhClock } from '@phosphor-icons/vue'
import { formatCOP } from '@/lib/format'
import { formatDuration } from '@/lib/dateTime'
import { withDefault } from '@/lib/images'
import AppButton from '@/components/ui/controls/AppButton.vue'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

defineProps({
  service: { type: Object, required: true },
  category: { type: Object, default: null },
})
</script>

<template>
  <article class="flex flex-col overflow-hidden rounded-md border border-border bg-surface">
    <FallbackImage
      :sources="withDefault(service.image, category?.image)"
      loading="lazy"
      class="aspect-[16/9] w-full object-cover"
    />
    <div class="flex flex-1 flex-col gap-4 p-4">
      <div>
        <h3 class="text-lg font-semibold text-ink">{{ service.name }}</h3>
        <p v-if="category" class="text-sm text-ink-soft">{{ category.name }}</p>
        <p v-if="service.description" class="mt-2 line-clamp-2 text-sm text-ink-soft">{{ service.description }}</p>
      </div>
      <div class="mt-auto flex items-center justify-between gap-2">
        <span class="inline-flex items-center gap-1 rounded-pill bg-aqua px-3 py-1 text-sm font-medium text-ink">
          <PhClock :size="16" aria-hidden="true" />
          {{ formatDuration(service.durationMin) }}
        </span>
        <span class="text-lg font-bold text-ink">{{ formatCOP(service.price) }}</span>
      </div>
      <AppButton :to="{ name: 'service', params: { slug: service.slug } }" variant="secondary" block>
        Ver detalles
      </AppButton>
    </div>
  </article>
</template>

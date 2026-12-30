<script setup>
// Top of the services page: title with the highlighted words and, beside it, a ticket of one featured service.
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import logoKo from '@/assets/image/brand/logo-ko.svg'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'
import { formatDuration } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { categoryTone } from '@/lib/categoryTones'
import { PhClock } from '@phosphor-icons/vue'

const props = defineProps({
  services: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
})

const shown = computed(() => props.services.find((service) => service.featured) ?? props.services[0] ?? null)
const index = computed(() => props.categories.findIndex((c) => c.slug === shown.value?.categorySlug))
const category = computed(() => props.categories[index.value] ?? null)
</script>

<template>
  <div class="grid items-center gap-10 lg:grid-cols-2">
    <div class="space-y-5">
      <p class="text-sm font-medium tracking-[0.2em] text-ink-soft uppercase">Servicios</p>
      <h1 class="text-4xl leading-tight text-ink lg:text-5xl">
        Precio y duración, <span class="text-highlight">antes de reservar</span>.
      </h1>
      <p class="max-w-md text-lg text-ink-soft">Mira todos los servicios o filtra por categoría.<span class="hidden lg:inline"> Toca uno para ver sus detalles y reservar.</span></p>
    </div>

    <RouterLink
      v-if="shown"
      :to="{ name: 'service', params: { slug: shown.slug } }"
      class="relative hidden rounded-lg shadow-lg lg:block"
    >
      <!-- The paper clips the notches, so only their inner half shows; the Ko stays outside it. -->
      <span class="relative flex overflow-hidden rounded-lg bg-surface">
      <span class="relative w-2/5 shrink-0" :class="categoryTone(index)">
        <FallbackImage :sources="[shown.image, category?.image]" class="absolute inset-0 size-full object-cover" />
      </span>
      <span class="min-w-0 flex-1 space-y-2 p-5 lg:p-6">
        <span v-if="category" class="block text-sm font-medium tracking-[0.2em] text-ink-soft uppercase">{{ category.name }}</span>
        <span class="block text-xl font-bold text-ink lg:text-2xl">{{ shown.name }}</span>
        <span v-if="shown.description" class="line-clamp-2 block text-ink-soft">{{ shown.description }}</span>
        <span class="flex flex-wrap items-center justify-between gap-2 border-t-2 border-dashed border-border pt-3">
          <span class="inline-flex items-center gap-1.5 rounded-pill bg-sand px-3 py-1.5 font-bold whitespace-nowrap text-ink">
            <PhClock :size="18" aria-hidden="true" />{{ formatDuration(shown.durationMin) }}
          </span>
          <span class="text-xl font-bold whitespace-nowrap text-ink lg:text-2xl">{{ formatCOP(shown.price) }}</span>
        </span>
      </span>
      <span class="absolute -top-3 left-2/5 size-6 -translate-x-1/2 rounded-full bg-bg" aria-hidden="true" />
      <span class="absolute -bottom-3 left-2/5 size-6 -translate-x-1/2 rounded-full bg-bg" aria-hidden="true" />
      </span>
      <span class="absolute -top-5 -right-3 rounded-pill bg-surface p-1 shadow-lg" aria-hidden="true">
        <img :src="logoKo" alt="" width="64" height="64" class="size-14 lg:size-16" />
      </span>
    </RouterLink>
  </div>
</template>

<script setup>
// Grid of service cards with loading and empty states; each card takes its category pastel.
import ServiceCard from '@/components/public/services/ServiceCard.vue'
import { categoryTone } from '@/lib/categoryTones'

const props = defineProps({
  services: { type: Array, required: true },
  categories: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  filtered: { type: Boolean, default: false }, // a category is chosen
})

const indexOf = (slug) => props.categories.findIndex((c) => c.slug === slug)
</script>

<template>
  <div v-if="loading" role="status" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    <span class="sr-only">Cargando servicios…</span>
    <div v-for="n in 6" :key="n" class="aspect-[3/4] rounded-lg bg-sand motion-safe:animate-pulse" aria-hidden="true" />
  </div>

  <p v-else-if="!services.length" class="rounded-lg bg-surface p-6 text-center text-ink-soft">
    {{ filtered ? 'No hay servicios en esta categoría.' : 'Todavía no hay servicios publicados.' }}
  </p>

  <ul v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    <li v-for="service in services" :key="service.slug">
      <ServiceCard
        :service="service"
        :category="categories[indexOf(service.categorySlug)] ?? null"
        :tone="categoryTone(indexOf(service.categorySlug))"
        with-description
        class="h-full"
      />
    </li>
  </ul>
</template>

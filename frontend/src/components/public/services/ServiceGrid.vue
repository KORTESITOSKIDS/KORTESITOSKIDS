<script setup>
// Grid of service cards with loading and empty states.
import ServiceCard from '@/components/public/services/ServiceCard.vue'

const props = defineProps({
  services: { type: Array, required: true },
  categories: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
})

const categoryOf = (slug) => props.categories.find((c) => c.slug === slug) ?? null
</script>

<template>
  <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div v-for="n in 3" :key="n" class="h-80 rounded-md bg-primary-soft motion-safe:animate-pulse" />
  </div>

  <p v-else-if="!services.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
    No hay servicios en esta categoría.
  </p>

  <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <ServiceCard
      v-for="service in services"
      :key="service.slug"
      :service="service"
      :category="categoryOf(service.categorySlug)"
    />
  </div>
</template>

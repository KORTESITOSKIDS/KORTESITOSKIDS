<script setup>
// Carousel of small cards to jump to another category; opens at the current one.
import { computed, useId } from 'vue'
import CategoryMiniCard from '@/components/public/categories/CategoryMiniCard.vue'
import AppCarousel from '@/components/ui/navigation/AppCarousel.vue'

const props = defineProps({
  categories: { type: Array, default: () => [] },
  current: { type: String, default: '' },
  loading: { type: Boolean, default: false },
})

const titleId = useId()
const active = computed(() => props.categories.findIndex((category) => category.slug === props.current))
const slideClass = 'basis-37 md:basis-1/6 lg:basis-1/8' // 8 cards at most
const titleClass = 'text-xl lg:text-2xl'
</script>

<template>
  <nav :aria-labelledby="titleId" class="mt-8">
    <!-- Same size as the carousel: change both together so the page doesn't jump -->
    <div v-if="loading" role="status">
      <span class="sr-only">Cargando categorías…</span>
      <div class="mb-4 flex items-center justify-between gap-4">
        <h2 :id="titleId" :class="titleClass">¿Qué le hacemos hoy?</h2>
        <div class="flex shrink-0 gap-2" aria-hidden="true">
          <div v-for="n in 2" :key="n" class="size-12 rounded-full bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </div>
      <div class="-ml-4 flex overflow-hidden" aria-hidden="true">
        <div v-for="n in 8" :key="n" :class="slideClass" class="shrink-0 pl-4">
          <div class="h-38 rounded-md bg-primary-soft motion-safe:animate-pulse lg:h-40" />
        </div>
      </div>
    </div>
    <AppCarousel
      v-else
      :items="categories"
      :labelledby="titleId"
      :slide-class="slideClass"
      slide-name="categoría"
      prev-label="Ver categorías anteriores"
      next-label="Ver más categorías"
      :options="{ slidesToScroll: 'auto' }"
      :active-index="active"
    >
      <template #header>
        <h2 :id="titleId" :class="titleClass">¿Qué le hacemos hoy?</h2>
      </template>
      <template #default="{ item }">
        <CategoryMiniCard :category="item" :current="item.slug === current" />
      </template>
    </AppCarousel>
  </nav>
</template>

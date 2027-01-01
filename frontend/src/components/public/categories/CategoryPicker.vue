<script setup>
// Carousel of small cards to jump to another category; opens at the current one.
import { computed, useId } from 'vue'
import CategoryMiniCard from '@/components/public/categories/CategoryMiniCard.vue'
import AppCarousel from '@/components/ui/navigation/AppCarousel.vue'
import { categoryTone } from '@/lib/categoryTones'

const props = defineProps({
  categories: { type: Array, default: () => [] },
  current: { type: String, default: '' },
  loading: { type: Boolean, default: false },
})

const titleId = useId()
const active = computed(() => props.categories.findIndex((category) => category.slug === props.current))
const slideClass = 'basis-32 md:basis-1/6 lg:basis-1/8' // 8 tiles at most
const titleClass = 'text-3xl lg:text-4xl'
</script>

<template>
  <nav :aria-labelledby="titleId" class="mt-8">
    <!-- Same size as the carousel: change both together so the page doesn't jump -->
    <div v-if="loading" role="status">
      <span class="sr-only">Cargando categorías…</span>
      <div class="mb-4 flex items-center justify-between gap-4">
        <h2 :id="titleId" :class="titleClass">¿Qué le hacemos hoy?</h2>
        <div class="hidden shrink-0 gap-2 lg:flex" aria-hidden="true">
          <div v-for="n in 2" :key="n" class="size-12 rounded-full bg-sand motion-safe:animate-pulse" />
        </div>
      </div>
      <div class="-ml-4 flex overflow-hidden" aria-hidden="true">
        <div v-for="n in 8" :key="n" :class="slideClass" class="shrink-0 pl-4">
          <div class="aspect-square rounded-md bg-sand motion-safe:animate-pulse" />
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
      controls="responsive"
    >
      <template #header>
        <h2 :id="titleId" :class="titleClass">¿Qué le hacemos hoy?</h2>
      </template>
      <template #default="{ item, index }">
        <CategoryMiniCard :category="item" :current="item.slug === current" :tone="categoryTone(index)" />
      </template>
    </AppCarousel>
  </nav>
</template>

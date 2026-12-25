<script setup>
// "Explora por categoría": category cards in a draggable carousel with parallax.
import { PhArrowRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import CategoryCard from '@/components/public/categories/CategoryCard.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppCarousel from '@/components/ui/navigation/AppCarousel.vue'
import { useToast } from '@/composables/useToast'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useCategoryStore } from '@/stores/category'

const store = useCategoryStore()
const { categories, loaded, loading: requesting, error } = storeToRefs(store)
const loading = computed(() => requesting.value && !loaded.value)
const toast = useToast()

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => store.load() } })
})

onMounted(() => void store.load())
useFocusRevalidation(() => store.load())
</script>

<template>
  <section v-if="categories.length || loading || error" class="mx-auto max-w-6xl space-y-5 px-4 py-8 lg:px-8">
    <div class="flex items-end justify-between gap-4">
      <div>
        <h2 id="categories-title" class="text-xl lg:text-2xl">Explora por categoría</h2>
        <p class="mt-1 text-ink-soft">Elige qué necesita tu peque y mira sus servicios.</p>
      </div>
      <RouterLink to="/services" class="inline-flex min-h-12 shrink-0 items-center gap-1 font-medium text-primary-hover">
        Ver todas <PhArrowRight :size="20" aria-hidden="true" />
      </RouterLink>
    </div>

    <div v-if="loading" role="status">
      <span class="sr-only">Cargando categorías…</span>
      <div class="-ml-4 flex overflow-hidden" aria-hidden="true">
        <div v-for="n in 4" :key="n" class="shrink-0 basis-[78%] pl-4 sm:basis-1/2 lg:basis-1/4">
          <div class="aspect-[4/3] rounded-md bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </div>
      <div class="mt-4 flex items-center justify-between" aria-hidden="true">
        <div class="flex gap-2">
          <div v-for="n in 2" :key="n" class="size-12 rounded-full bg-primary-soft motion-safe:animate-pulse" />
        </div>
        <div class="h-2 w-24 rounded-pill bg-primary-soft" />
      </div>
    </div>
    <AppButton v-if="error" variant="secondary" @click="store.load()">Reintentar</AppButton>
    <AppCarousel
      v-if="!loading && categories.length"
      :items="categories"
      labelledby="categories-title"
      slide-class="basis-[78%] sm:basis-1/2 lg:basis-1/4"
      prev-label="Ver categorías anteriores"
      next-label="Ver más categorías"
      parallax
    >
      <template #default="{ item, parallax }">
        <CategoryCard :category="item" :to="{ name: 'category', params: { slug: item.slug } }" :parallax="parallax" />
      </template>
    </AppCarousel>
  </section>
</template>

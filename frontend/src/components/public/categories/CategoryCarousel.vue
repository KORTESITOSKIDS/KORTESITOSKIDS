<script setup>
// "Explora por categoría": category cards in a draggable carousel with parallax.
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import CategoryCard from '@/components/public/categories/CategoryCard.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { PhArrowRight } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import AppCarousel from '@/components/ui/navigation/AppCarousel.vue'
import SectionHeading from '@/components/ui/display/SectionHeading.vue'
import { categoryTone } from '@/lib/categoryTones'
import { useToast } from '@/composables/useToast'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const store = useCategoryStore()
const { categories, loaded, loading: requesting, error } = storeToRefs(store)
const loading = computed(() => requesting.value && !loaded.value)
const toast = useToast()
const serviceStore = useServiceStore()
const { publicServices } = storeToRefs(serviceStore)
// «3 servicios» under each name, counted from the public services.
const countOf = (slug) => publicServices.value.filter((service) => service.categorySlug === slug).length

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => store.load() } })
})

onMounted(() => void Promise.all([store.load(), serviceStore.loadPublic()]))
useFocusRevalidation(() => store.load())
</script>

<template>
  <section v-if="categories.length || loading || error" class="mx-auto max-w-6xl space-y-8 px-4 pt-14 pb-6 lg:px-8">
    <div class="flex items-end justify-between gap-6">
      <SectionHeading eyebrow="Categorías" title-id="categories-title" subtitle="Elige qué necesita tu peque y mira sus servicios.">
        Explora por categoría
      </SectionHeading>
      <RouterLink to="/services" class="hidden min-h-12 shrink-0 items-center gap-2 font-bold text-ink underline underline-offset-4 lg:inline-flex">
        Ver todas <PhArrowRight :size="20" aria-hidden="true" />
      </RouterLink>
    </div>

    <div v-if="loading" role="status">
      <span class="sr-only">Cargando categorías…</span>
      <div class="-ml-4 flex overflow-hidden" aria-hidden="true">
        <div v-for="n in 4" :key="n" class="shrink-0 basis-[62%] pl-4 sm:basis-1/3 lg:basis-1/4">
          <div class="aspect-square rounded-lg bg-sand motion-safe:animate-pulse" />
        </div>
      </div>
      <div class="mt-4 flex h-12 items-center justify-center" aria-hidden="true">
        <div class="h-2 w-24 rounded-pill bg-sand" />
      </div>
    </div>
    <AppButton v-if="error" variant="secondary" @click="store.load()">Reintentar</AppButton>
    <AppCarousel
      v-if="!loading && categories.length"
      :items="categories"
      labelledby="categories-title"
      slide-class="basis-[62%] sm:basis-1/3 lg:basis-1/4"
      prev-label="Ver categorías anteriores"
      next-label="Ver más categorías"
      controls="responsive"
      parallax
    >
      <template #default="{ item, index, parallax }">
        <CategoryCard :category="item" :to="{ name: 'category', params: { slug: item.slug } }" :tone="categoryTone(index)" :count="countOf(item.slug)" :parallax="parallax" />
      </template>
    </AppCarousel>
  </section>
</template>

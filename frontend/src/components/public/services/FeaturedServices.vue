<script setup>
import { PhArrowRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import ServiceCard from '@/components/public/services/ServiceCard.vue'
import ServiceGrid from '@/components/public/services/ServiceGrid.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppCarousel from '@/components/ui/navigation/AppCarousel.vue'
import { useToast } from '@/composables/useToast'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const store = useServiceStore()
const categoryStore = useCategoryStore()
const { publicServices, publicLoaded, publicError } = storeToRefs(store)
const { categories, loading: categoriesLoading } = storeToRefs(categoryStore)
const toast = useToast()
const featured = computed(() => publicServices.value.filter((service) => service.featured))
const loading = computed(() => (!publicLoaded.value && !publicError.value) || categoriesLoading.value)

function categoryOf(slug) {
  return categories.value.find((category) => category.slug === slug) ?? null
}

async function load() {
  await Promise.all([store.loadPublic(), categoryStore.load()])
}

watch(publicError, (message) => {
  if (message) toast.error(message)
})

onMounted(load)
</script>

<template>
  <section
    v-if="loading || publicError || featured.length"
    aria-labelledby="featured-services-title"
    class="mx-auto max-w-6xl space-y-5 px-4 py-8 lg:px-8"
  >
    <div class="flex items-center justify-between gap-4">
      <h2 id="featured-services-title" class="text-xl lg:text-2xl">Servicios destacados</h2>
      <RouterLink to="/services" class="inline-flex min-h-12 shrink-0 items-center gap-1 font-medium text-primary-hover">
        Ver todos <PhArrowRight :size="20" aria-hidden="true" />
      </RouterLink>
    </div>

    <ServiceGrid v-if="loading" :services="[]" loading />
    <AppButton v-else-if="publicError" variant="secondary" @click="load">Reintentar servicios</AppButton>
    <ServiceGrid v-else-if="featured.length <= 3" :services="featured" :categories="categories" />
    <AppCarousel
      v-else
      :items="featured"
      item-key="slug"
      labelledby="featured-services-title"
      slide-class="basis-[78%] sm:basis-1/2 lg:basis-1/3"
      slide-name="servicio"
      prev-label="Ver servicios anteriores"
      next-label="Ver más servicios"
    >
      <template #default="{ item }">
        <ServiceCard :service="item" :category="categoryOf(item.categorySlug)" class="h-full" />
      </template>
    </AppCarousel>
  </section>
</template>

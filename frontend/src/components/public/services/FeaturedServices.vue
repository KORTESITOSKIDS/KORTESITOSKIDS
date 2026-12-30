<script setup>
// «Trabajos destacados»: the featured services in a carousel. The worker of each one comes with RQ-07.1.
import { PhArrowRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import ServiceCard from '@/components/public/services/ServiceCard.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppCarousel from '@/components/ui/navigation/AppCarousel.vue'
import SectionHeading from '@/components/ui/display/SectionHeading.vue'
import { useToast } from '@/composables/useToast'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { categoryTone } from '@/lib/categoryTones'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const store = useServiceStore()
const categoryStore = useCategoryStore()
const { publicServices, publicLoaded, publicError } = storeToRefs(store)
const { categories, loaded: categoriesLoaded, loading: categoriesLoading } = storeToRefs(categoryStore)
const toast = useToast()
const featured = computed(() => publicServices.value.filter((service) => service.featured))
const loading = computed(() => (!publicLoaded.value && !publicError.value) || (categoriesLoading.value && !categoriesLoaded.value))

const categoryIndex = (slug) => categories.value.findIndex((category) => category.slug === slug)
const categoryOf = (slug) => categories.value[categoryIndex(slug)] ?? null

async function load() {
  await Promise.all([store.loadPublic(), categoryStore.load()])
}

watch(publicError, (message) => {
  if (message) toast.error(message)
})

onMounted(load)
useFocusRevalidation(load)
</script>

<template>
  <section
    v-if="loading || publicError || featured.length"
    id="trabajos-destacados"
    aria-labelledby="featured-services-title"
    class="mx-auto max-w-6xl scroll-mt-24 space-y-8 px-4 pt-14 pb-6 lg:px-8"
  >
    <div class="flex items-end justify-between gap-6">
      <SectionHeading eyebrow="Trabajos destacados" title-id="featured-services-title">
        Lo mejor de nuestras manos
        <template #subtitle>Cortes y peinados terminados por nuestro equipo.<span class="hidden lg:inline"> Toca uno para ver precio y detalles.</span></template>
      </SectionHeading>
      <RouterLink to="/services" class="hidden min-h-12 shrink-0 items-center gap-2 font-bold text-ink underline underline-offset-4 lg:inline-flex">
        Ver todos los servicios <PhArrowRight :size="20" aria-hidden="true" />
      </RouterLink>
    </div>

    <AppButton v-if="publicError" variant="secondary" @click="load">Reintentar</AppButton>
    <div v-else-if="loading" role="status" class="-ml-4 flex overflow-hidden">
      <span class="sr-only">Cargando trabajos destacados…</span>
      <div v-for="n in 3" :key="n" class="shrink-0 basis-[78%] pl-4 sm:basis-1/2 lg:basis-1/3" aria-hidden="true">
        <div class="aspect-[3/4] rounded-lg bg-sand motion-safe:animate-pulse" />
      </div>
    </div>
    <ul v-else class="hidden grid-cols-3 gap-6 lg:grid">
      <li v-for="item in featured" :key="item.slug">
        <ServiceCard :service="item" :category="categoryOf(item.categorySlug)" :tone="categoryTone(categoryIndex(item.categorySlug))" class="h-full" />
      </li>
    </ul>
    <AppCarousel
      v-if="!publicError && !loading"
      class="lg:hidden"
      :items="featured"
      item-key="slug"
      labelledby="featured-services-title"
      slide-class="basis-[78%] sm:basis-1/2 lg:basis-1/3"
      slide-name="trabajo"
      controls="none"
    >
      <template #default="{ item }">
        <ServiceCard :service="item" :category="categoryOf(item.categorySlug)" :tone="categoryTone(categoryIndex(item.categorySlug))" class="h-full" />
      </template>
    </AppCarousel>

    <RouterLink to="/services" class="inline-flex min-h-12 items-center gap-2 text-lg font-bold text-ink underline underline-offset-4 lg:hidden">
      Ver todos los servicios <PhArrowRight :size="20" aria-hidden="true" />
    </RouterLink>
  </section>
</template>

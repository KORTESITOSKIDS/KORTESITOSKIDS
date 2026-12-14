<script setup>
import { PhArrowRight, PhBaby, PhQuotes, PhScissors, PhSmiley, PhSparkle } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useBusinessStore } from '@/stores/business'
import { getCategories } from '@/services/categoryService'
import { getServices } from '@/services/serviceService'
import BusinessLoadError from '@/components/shared/BusinessLoadError.vue'
import CategoryCarousel from '@/components/public/categories/CategoryCarousel.vue'
import ServiceGrid from '@/components/public/services/ServiceGrid.vue'
import AppButton from '@/components/ui/AppButton.vue'

const businessStore = useBusinessStore()
const { business, error: businessError, testimonials } = storeToRefs(businessStore)
const services = ref([])
const categories = ref([])
const loading = ref(true)

const featured = computed(() => services.value.slice(0, 3))

// Decorative tiles for the hero (desktop only).
const tiles = [
  { icon: PhScissors, bg: 'bg-yellow' },
  { icon: PhSmiley, bg: 'bg-aqua' },
  { icon: PhBaby, bg: 'bg-sky' },
  { icon: PhSparkle, bg: 'bg-orange' },
]

const valueOf = (result, fallback) => (result.status === 'fulfilled' ? result.value : fallback)

// Each part shows what did load; the business store keeps its own error.
onMounted(async () => {
  const [servicesResult, categoriesResult] = await Promise.allSettled([
    getServices(),
    getCategories(),
    businessStore.loadTestimonials(),
    businessStore.load(),
  ])
  services.value = valueOf(servicesResult, [])
  categories.value = valueOf(categoriesResult, [])
  loading.value = false
})
</script>

<template>
  <!-- Hero -->
  <section class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 lg:grid-cols-2 lg:px-8 lg:py-16">
    <div class="space-y-5">
      <span class="inline-block rounded-pill bg-yellow px-4 py-1 text-sm font-medium text-ink">
        Para peques y grandes
      </span>
      <h1 class="text-3xl lg:text-5xl">
        Cortes <span class="text-primary">felices</span> en Kortesitos Kids
      </h1>
      <p class="text-lg text-ink-soft">
        Mira nuestros servicios y precios, y reserva con tu peluquero favorito en pocos pasos.
      </p>
      <div class="flex flex-col gap-3 sm:flex-row">
        <AppButton to="/book">Reservar cita</AppButton>
        <AppButton to="/services" variant="secondary">Ver servicios</AppButton>
      </div>
    </div>

    <div class="hidden grid-cols-2 gap-4 lg:grid" aria-hidden="true">
      <div v-for="(tile, i) in tiles" :key="i" class="grid aspect-square place-items-center rounded-lg text-ink" :class="tile.bg">
        <component :is="tile.icon" :size="72" weight="duotone" />
      </div>
    </div>
  </section>

  <CategoryCarousel />

  <!-- Featured services -->
  <section class="mx-auto max-w-6xl space-y-5 px-4 py-8 lg:px-8">
    <div class="flex items-end justify-between gap-4">
      <h2 class="text-xl lg:text-2xl">Servicios</h2>
      <RouterLink to="/services" class="inline-flex min-h-12 items-center gap-1 font-medium text-primary-hover">
        Ver todos <PhArrowRight :size="20" aria-hidden="true" />
      </RouterLink>
    </div>
    <ServiceGrid :services="featured" :categories="categories" :loading="loading" />
  </section>

  <!-- About -->
  <section v-if="business || businessError" class="mx-auto max-w-6xl px-4 py-8 lg:px-8">
    <div class="space-y-3 rounded-lg bg-primary-soft p-6 lg:p-10">
      <h2 class="text-xl lg:text-2xl">Sobre nosotros</h2>
      <p v-if="business" class="max-w-3xl text-lg">{{ business.description }}</p>
      <BusinessLoadError v-else />
      <RouterLink to="/about" class="inline-flex min-h-12 items-center gap-1 font-medium text-primary-hover">
        Conoce nuestra misión y visión <PhArrowRight :size="20" aria-hidden="true" />
      </RouterLink>
    </div>
  </section>

  <!-- Testimonials -->
  <section v-if="testimonials.length" class="mx-auto max-w-6xl space-y-5 px-4 py-8 pb-12 lg:px-8">
    <h2 class="text-xl lg:text-2xl">Lo que dicen las familias</h2>
    <div class="grid gap-4 md:grid-cols-3">
      <figure v-for="t in testimonials" :key="t.id" class="space-y-3 rounded-md border border-border bg-surface p-5">
        <PhQuotes :size="28" weight="fill" class="text-primary" aria-hidden="true" />
        <blockquote class="text-ink">{{ t.text }}</blockquote>
        <figcaption class="text-sm font-medium text-ink-soft">{{ t.author }}</figcaption>
      </figure>
    </div>
  </section>
</template>

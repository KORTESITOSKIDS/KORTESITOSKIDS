<script setup>
// Services (Pasarela): title with a featured ticket, category filter with the count, cards and «¿Dudas?».
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import CategoryChips from '@/components/public/categories/CategoryChips.vue'
import ServiceGrid from '@/components/public/services/ServiceGrid.vue'
import ServicesHelp from '@/components/public/services/ServicesHelp.vue'
import ServicesHero from '@/components/public/services/ServicesHero.vue'
import RetryState from '@/components/ui/display/RetryState.vue'
import { useToast } from '@/composables/useToast'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const serviceStore = useServiceStore()
const categoryStore = useCategoryStore()
const { publicServices, publicLoaded, publicError } = storeToRefs(serviceStore)
const { categories, loaded: categoriesLoaded, error: categoryError } = storeToRefs(categoryStore)
const toast = useToast()
const route = useRoute()
const router = useRouter()
const selected = ref(null)
const loading = computed(() =>
  (!publicLoaded.value && !publicError.value)
  || (!categoriesLoaded.value && !categoryError.value),
)
const failure = computed(() => publicError.value || categoryError.value)

function availableCategory(slug) {
  if (typeof slug !== 'string') return null
  return !categoriesLoaded.value || categories.value.some((category) => category.slug === slug) ? slug : null
}

watch(() => route.query.category, (slug) => {
  selected.value = availableCategory(slug)
}, { immediate: true })
watch([categories, categoriesLoaded], () => {
  selected.value = availableCategory(selected.value)
})
// The filter stays in the address, so going back from a service keeps it.
watch(selected, (slug) => {
  if ((route.query.category ?? null) !== slug) router.replace({ query: { ...route.query, category: slug ?? undefined } })
})

watch(failure, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})

const visible = computed(() =>
  selected.value === null
    ? publicServices.value
    : publicServices.value.filter((service) => service.categorySlug === selected.value),
)
const countLabel = computed(() => `${visible.value.length} ${visible.value.length === 1 ? 'servicio' : 'servicios'}`)

async function load() {
  await Promise.all([serviceStore.loadPublic(), categoryStore.load()])
}

onMounted(load)
useFocusRevalidation(load)
</script>

<template>
  <section class="mx-auto max-w-6xl space-y-10 px-4 py-8 lg:px-8 lg:py-12">
    <ServicesHero :services="publicServices" :categories="categories" />
    <RetryState v-if="failure" @retry="load" />
    <div v-if="categoriesLoaded" class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
      <CategoryChips v-model="selected" :categories="categories" class="lg:flex-1" />
      <p v-if="publicLoaded" class="shrink-0 text-ink-soft lg:pt-3" aria-live="polite">{{ countLabel }}</p>
    </div>
    <ServiceGrid v-if="loading || publicLoaded" :services="visible" :categories="categories" :loading="loading" :filtered="selected !== null" />
  </section>
  <ServicesHelp />
</template>

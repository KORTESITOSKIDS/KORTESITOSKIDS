<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute } from 'vue-router'
import CategoryChips from '@/components/public/categories/CategoryChips.vue'
import ServiceGrid from '@/components/public/services/ServiceGrid.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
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

watch(failure, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})

const visible = computed(() =>
  selected.value === null
    ? publicServices.value
    : publicServices.value.filter((service) => service.categorySlug === selected.value),
)

async function load() {
  await Promise.all([serviceStore.loadPublic(), categoryStore.load()])
}

onMounted(load)
useFocusRevalidation(load)
</script>

<template>
  <section class="mx-auto max-w-6xl space-y-6 px-4 py-8 lg:px-8 lg:py-12">
    <div>
      <h1 class="text-2xl text-primary lg:text-3xl">Servicios</h1>
      <p class="text-ink-soft">Precio y duración de cada servicio.</p>
    </div>
    <AppButton v-if="failure" variant="secondary" @click="load">Reintentar</AppButton>
    <CategoryChips v-if="categoriesLoaded" v-model="selected" :categories="categories" />
    <ServiceGrid v-if="loading || publicLoaded" :services="visible" :categories="categories" :loading="loading" />
  </section>
</template>

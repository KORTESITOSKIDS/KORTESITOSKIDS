<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute } from 'vue-router'
import { getServices } from '@/services/serviceService'
import CategoryChips from '@/components/public/categories/CategoryChips.vue'
import ServiceGrid from '@/components/public/services/ServiceGrid.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useCategoryStore } from '@/stores/category'

const services = ref([])
const store = useCategoryStore()
const { categories, error } = storeToRefs(store)
const toast = useToast()
const route = useRoute()
const selected = ref(null)
const loading = ref(true)

watch([() => route.query.category, categories], ([identifier]) => {
  selected.value = categories.value.find((category) => category.slug === identifier || category.id === identifier)?.id ?? null
}, { immediate: true })

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => store.load() } })
})

const visible = computed(() =>
  selected.value === null
    ? services.value
    : services.value.filter((s) => s.categoryId === selected.value),
)

onMounted(async () => {
  ;[services.value] = await Promise.all([getServices(), store.load()])
  loading.value = false
})
</script>

<template>
  <section class="mx-auto max-w-6xl space-y-6 px-4 py-8 lg:px-8 lg:py-12">
    <div>
      <h1 class="text-2xl text-primary lg:text-3xl">Servicios</h1>
      <p class="text-ink-soft">Precio y duración de cada servicio.</p>
    </div>
    <AppButton v-if="error" variant="secondary" @click="store.load()">Reintentar categorías</AppButton>
    <CategoryChips v-else v-model="selected" :categories="categories" />
    <ServiceGrid :services="visible" :categories="categories" :loading="loading" />
  </section>
</template>

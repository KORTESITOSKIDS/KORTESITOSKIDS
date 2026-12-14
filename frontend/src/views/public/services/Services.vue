<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { getCategories } from '@/services/categoryService'
import { getServices } from '@/services/serviceService'
import CategoryChips from '@/components/public/categories/CategoryChips.vue'
import ServiceGrid from '@/components/public/services/ServiceGrid.vue'

const services = ref([])
const categories = ref([])
const route = useRoute()
// Coming from a category card: ?category=<id> preselects that chip.
const selected = ref(Number(route.query.category) || null)
watch(() => route.query.category, (value) => (selected.value = Number(value) || null))
const loading = ref(true)

const visible = computed(() =>
  selected.value === null
    ? services.value
    : services.value.filter((s) => s.categoryId === selected.value),
)

onMounted(async () => {
  ;[services.value, categories.value] = await Promise.all([getServices(), getCategories()])
  loading.value = false
})
</script>

<template>
  <section class="mx-auto max-w-6xl space-y-6 px-4 py-8 lg:px-8 lg:py-12">
    <div>
      <h1 class="text-2xl text-primary lg:text-3xl">Servicios</h1>
      <p class="text-ink-soft">Precio y duración de cada servicio.</p>
    </div>
    <CategoryChips v-model="selected" :categories="categories" />
    <ServiceGrid :services="visible" :categories="categories" :loading="loading" />
  </section>
</template>

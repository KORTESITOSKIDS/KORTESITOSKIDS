<script setup>
// What each category has in stock today and what it sold in the chosen month.
import { PhTag } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref, watch } from 'vue'
import ProductCategoriesSheet from '@/components/admin/inventory/ProductCategoriesSheet.vue'
import ReportTable from '@/components/admin/inventory/ReportTable.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import MonthPicker from '@/components/ui/navigation/MonthPicker.vue'
import { useToast } from '@/composables/useToast'
import { currentMonth } from '@/lib/dateTime'
import { CATEGORY_COLUMNS, categoryRows, categoryTotals } from '@/lib/inventoryReport'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { categories, categoriesError, products, productsReady, reports, reportError, movementsVersion } = storeToRefs(store)
const toast = useToast()
const month = ref(currentMonth())
const managing = ref(false)
const report = computed(() => reports.value[month.value] ?? null)
const ready = computed(() => productsReady.value && report.value && categories.value.length > 0)
const rows = computed(() => (ready.value ? categoryRows(categories.value, products.value, report.value.categories) : []))

watch([month, report, movementsVersion], () => report.value || void store.loadReport(month.value), { immediate: true })
watch([categoriesError, reportError], ([first, second]) => {
  const message = first || second
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: retry } })
})

function retry() {
  void store.loadCategories(true)
  void store.loadReport(month.value, true)
}

onMounted(() => Promise.all([store.loadCategories(), store.loadProducts()]))
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <MonthPicker v-model="month" label="Mes de las ventas" />
    <AppButton variant="outline" @click="managing = true"><PhTag :size="20" aria-hidden="true" /> Gestionar categorías</AppButton>
  </div>

  <AppButton v-if="(categoriesError || reportError) && !ready" variant="secondary" @click="retry">Reintentar</AppButton>
  <div v-else-if="!ready && !(productsReady && categories.length === 0 && !store.categoriesLoading)" role="status">
    <span class="sr-only">Cargando categorías…</span>
    <span class="block h-64 rounded-md bg-primary-soft motion-safe:animate-pulse" aria-hidden="true" />
  </div>
  <ReportTable
    v-else
    title="Categorías"
    note="Existencias de hoy · ventas y ganancia bruta del mes elegido"
    empty="Aún no hay categorías. Créalas con «Gestionar categorías»."
    first-label="Categoría"
    :columns="CATEGORY_COLUMNS"
    :rows="rows"
    :totals="categoryTotals(rows)"
  />

  <ProductCategoriesSheet v-model:open="managing" />
</template>

<script setup>
import { PhDownloadSimple } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import ReportViews from '@/components/admin/inventory/ReportViews.vue'
import StatTile from '@/components/admin/inventory/StatTile.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import MonthPicker from '@/components/ui/navigation/MonthPicker.vue'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { SPREADSHEET_FAILED, SPREADSHEET_WITHOUT_STOCK, useToast } from '@/composables/useToast'
import { currentMonth, formatMonthName, shiftMonth, todayISO } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { formatPercent, margin, trend } from '@/lib/inventoryReport'
import { inventoryWorkbook, workbookInput } from '@/lib/inventoryWorkbook'
import { downloadSpreadsheet } from '@/lib/spreadsheet'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { report: loaded, reportError: error, movementsVersion, products, productsError } = storeToRefs(store)
const toast = useToast()
const month = ref(currentMonth())
// The figures of another month never show under this one.
const shown = computed(() => (loaded.value?.month === month.value ? loaded.value : null))
const report = computed(() => shown.value?.current ?? null)
const previousMonth = computed(() => shiftMonth(month.value, -1))
const previous = computed(() => shown.value?.previous?.totals ?? null)
const salesTotals = computed(() => {
  const { units_sold: units, total_sold: total, cost_sold: cost, profit } = report.value.totals
  return { units, total: formatCOP(total), cost: formatCOP(cost), profit: formatCOP(profit), margin: formatPercent(margin(profit, total)), loss: profit < 0 }
})

// Each figure of the month next to the same one of the month before.
const trends = computed(() => {
  const now = report.value.totals
  const before = previous.value
  const name = formatMonthName(previousMonth.value)
  if (!before) return {}
  return {
    total: trend(now.total_sold, before.total_sold, name),
    profit: trend(now.profit, before.profit, name),
    margin: trend(margin(now.profit, now.total_sold), margin(before.profit, before.total_sold), name, { points: true }),
    units: trend(now.units_sold, before.units_sold, name),
  }
})

const load = () => store.loadReport(month.value, previousMonth.value)
const downloading = ref(false)

// Today's products bring the two stock sheets; without them the file keeps the month.
async function download() {
  downloading.value = true
  try {
    await store.loadProducts()
    const withStock = !productsError.value
    const input = workbookInput({ report: report.value, previousTotals: previous.value, products: withStock ? products.value : null, today: todayISO() })
    await downloadSpreadsheet(inventoryWorkbook(input))
    if (!withStock) toast.warning(SPREADSHEET_WITHOUT_STOCK)
  } catch {
    toast.error(SPREADSHEET_FAILED)
  } finally {
    downloading.value = false
  }
}

watch([month, movementsVersion], () => load(), { immediate: true })
useFocusRevalidation(load)
watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load() } })
})
// Without the month before, the figures show without their comparison.
watch(shown, (value) => {
  if (value?.previousError) toast.error(value.previousError, { action: { label: 'Reintentar', onClick: () => load() } })
})
</script>

<template>
  <section aria-labelledby="month-results-title" class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 id="month-results-title" class="text-xl">Resultados del mes</h2>
        <p class="text-sm text-ink-soft">Cada venta se calcula con el precio que tenía ese día.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <MonthPicker v-model="month" label="Mes del reporte" />
        <AppButton variant="outline" class="disabled:opacity-60" :disabled="!report || downloading" @click="download"><PhDownloadSimple :size="20" aria-hidden="true" /> Descargar Excel</AppButton>
      </div>
    </div>

    <AppButton v-if="error && !report" variant="secondary" @click="load()">Reintentar</AppButton>
    <div v-else-if="!report" role="status" class="space-y-5">
      <span class="sr-only">Cargando reporte…</span>
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-hidden="true">
        <span v-for="tile in 4" :key="tile" class="block h-28 rounded-md bg-primary-soft motion-safe:animate-pulse" />
      </div>
      <span class="block h-64 rounded-md bg-primary-soft motion-safe:animate-pulse" aria-hidden="true" />
    </div>

    <template v-else>
      <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <StatTile tone="yellow" label="Total vendido" :value="salesTotals.total" note="Con el precio de cada día" :trend="trends.total" />
        <StatTile tone="aqua" label="Ganancia bruta" :value="salesTotals.profit" note="Ventas menos su costo" :trend="trends.profit" />
        <StatTile tone="soft" label="Margen bruto" :value="salesTotals.margin" note="Ganancia por cada peso vendido" :trend="trends.margin" />
        <StatTile label="Unidades vendidas" :value="report.totals.units_sold" :note="report.sales.length === 1 ? '1 producto de venta' : `${report.sales.length} productos de venta`" :trend="trends.units" />
      </dl>
      <ReportViews :report="report" :sales-totals="salesTotals" />
    </template>
  </section>
</template>

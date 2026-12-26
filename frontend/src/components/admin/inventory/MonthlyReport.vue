<script setup>
import { PhDownloadSimple } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import ReportTable from '@/components/admin/inventory/ReportTable.vue'
import StatTile from '@/components/admin/inventory/StatTile.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import MonthPicker from '@/components/ui/navigation/MonthPicker.vue'
import { useToast } from '@/composables/useToast'
import { downloadCsv } from '@/lib/csv'
import { currentMonth, formatMonthName, shiftMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { CATEGORY_SALES_COLUMNS, CONSUMPTION_COLUMNS, SALES_COLUMNS, categorySalesRows, consumptionRows, formatPercent, margin, reportSheet, salesRows, trend } from '@/lib/inventoryReport'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { reports, reportError: error, movementsVersion } = storeToRefs(store)
const toast = useToast()
const month = ref(currentMonth())
const report = computed(() => reports.value[month.value] ?? null)
const previousMonth = computed(() => shiftMonth(month.value, -1))
const previous = computed(() => reports.value[previousMonth.value]?.totals ?? null)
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

const load = (force = false) => Promise.all([store.loadReport(month.value, force), store.loadReport(previousMonth.value, force)])
const download = () => downloadCsv(`inventario-${month.value}.csv`, reportSheet(report.value))

// A sale or an internal use removes its month, and then it is asked again.
watch([month, movementsVersion], () => load(), { immediate: true })
watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load(true) } })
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
        <AppButton variant="outline" class="disabled:opacity-60" :disabled="!report" @click="download"><PhDownloadSimple :size="20" aria-hidden="true" /> Descargar</AppButton>
      </div>
    </div>

    <AppButton v-if="error && !report" variant="secondary" @click="load(true)">Reintentar</AppButton>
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
      <ReportTable title="Ventas y ganancia bruta por categoría" note="Con la categoría que tenía cada producto el día de la venta" empty="No hubo ventas este mes." first-label="Categoría" :columns="CATEGORY_SALES_COLUMNS" :rows="categorySalesRows(report)" :totals="salesTotals" />
      <ReportTable title="Ventas y ganancia bruta por producto" note="Ordenado por ganancia" empty="No hubo ventas este mes." :columns="SALES_COLUMNS" :rows="salesRows(report)" :totals="salesTotals" />
      <ReportTable
        title="Insumos consumidos"
        :note="report.totals.units_consumed === 1 ? '1 unidad usada en el local' : `${report.totals.units_consumed} unidades usadas en el local`"
        empty="No se registró uso interno este mes."
        :columns="CONSUMPTION_COLUMNS"
        :rows="consumptionRows(report)"
        :totals="{ units: report.totals.units_consumed, cost: formatCOP(report.totals.consumption_cost) }"
      />
    </template>
  </section>
</template>

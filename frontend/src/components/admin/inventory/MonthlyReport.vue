<script setup>
import { PhCaretLeft, PhCaretRight, PhDownloadSimple } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import ReportTable from '@/components/admin/inventory/ReportTable.vue'
import StatTile from '@/components/admin/inventory/StatTile.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import { useToast } from '@/composables/useToast'
import { downloadCsv } from '@/lib/csv'
import { currentMonth, formatMonth, shiftMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { CONSUMPTION_COLUMNS, SALES_COLUMNS, consumptionRows, reportSheet, salesRows } from '@/lib/inventoryReport'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { reports, reportError: error } = storeToRefs(store)
const toast = useToast()
const month = ref(currentMonth())
const report = computed(() => reports.value[month.value] ?? null)
const isCurrent = computed(() => month.value >= currentMonth())
const salesTotals = computed(() => {
  const { units_sold: units, total_sold: total, cost_sold: cost, profit } = report.value.totals
  return { units, total: formatCOP(total), cost: formatCOP(cost), profit: formatCOP(profit), loss: profit < 0 }
})

const load = (force = false) => store.loadReport(month.value, force)
const download = () => downloadCsv(`inventario-${month.value}.csv`, reportSheet(report.value))

watch(month, () => load(), { immediate: true })
watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load(true) } })
})
</script>

<template>
  <div class="space-y-5">
    <PageTitle title="Reporte mensual" subtitle="Cada venta se calcula con el precio que tenía ese día.">
      <div class="flex flex-wrap gap-2">
        <nav class="flex items-center gap-1 rounded-pill border border-border bg-surface px-1" aria-label="Mes del reporte">
          <button type="button" class="grid size-12 place-items-center rounded-full text-primary-hover hover:bg-primary-soft" aria-label="Mes anterior" @click="month = shiftMonth(month, -1)">
            <PhCaretLeft :size="18" weight="bold" aria-hidden="true" />
          </button>
          <p class="min-w-40 text-center font-medium first-letter:uppercase" aria-live="polite">{{ formatMonth(month) }}</p>
          <button type="button" class="grid size-12 place-items-center rounded-full text-primary-hover hover:bg-primary-soft disabled:opacity-40" :disabled="isCurrent" aria-label="Mes siguiente" @click="month = shiftMonth(month, 1)">
            <PhCaretRight :size="18" weight="bold" aria-hidden="true" />
          </button>
        </nav>
        <AppButton variant="outline" class="disabled:opacity-60" :disabled="!report" @click="download"><PhDownloadSimple :size="20" aria-hidden="true" /> Descargar</AppButton>
      </div>
    </PageTitle>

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
        <StatTile tone="soft" label="Unidades vendidas" :value="report.totals.units_sold" :note="report.sales.length === 1 ? '1 producto de venta' : `${report.sales.length} productos de venta`" />
        <StatTile tone="yellow" label="Total vendido" :value="salesTotals.total" note="Con el precio de cada día" />
        <StatTile tone="aqua" label="Ganancia" :value="salesTotals.profit" note="Vendido menos costo de compra" />
        <StatTile label="Insumos consumidos" :value="formatCOP(report.totals.consumption_cost)" :note="report.totals.units_consumed === 1 ? '1 unidad usada en el local' : `${report.totals.units_consumed} unidades usadas en el local`" />
      </dl>
      <ReportTable title="Ventas y ganancia por producto" note="Ordenado por ganancia" empty="No hubo ventas este mes." :columns="SALES_COLUMNS" :rows="salesRows(report)" :totals="salesTotals" />
      <ReportTable
        title="Insumos consumidos"
        note="Salidas por uso interno del mes"
        empty="No se registró uso interno este mes."
        :columns="CONSUMPTION_COLUMNS"
        :rows="consumptionRows(report)"
        :totals="{ units: report.totals.units_consumed, cost: formatCOP(report.totals.consumption_cost) }"
      />
    </template>
  </div>
</template>

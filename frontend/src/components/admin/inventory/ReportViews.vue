<script setup>
import { computed, ref } from 'vue'
import ReportTable from '@/components/admin/inventory/ReportTable.vue'
import { formatCOP } from '@/lib/format'
import { CATEGORY_SALES_COLUMNS, CONSUMPTION_COLUMNS, SALES_COLUMNS, categorySalesRows, consumptionRows, salesRows } from '@/lib/inventoryReport'

const props = defineProps({
  report: { type: Object, required: true },
  salesTotals: { type: Object, required: true },
})

// One table at a time, so the tab stays short however many rows the month has.
const view = ref('categories')
const views = computed(() => {
  const { report, salesTotals } = props
  const used = report.totals.units_consumed
  return [
    {
      value: 'categories',
      label: 'Categorías',
      table: { title: 'Ventas y ganancia bruta por categoría', note: 'Con la categoría que tenía cada producto el día de la venta', empty: 'No hubo ventas este mes.', firstLabel: 'Categoría', columns: CATEGORY_SALES_COLUMNS, rows: categorySalesRows(report), totals: salesTotals },
    },
    {
      value: 'products',
      label: 'Productos',
      table: { title: 'Ventas y ganancia bruta por producto', note: 'Ordenado por ganancia', empty: 'No hubo ventas este mes.', columns: SALES_COLUMNS, rows: salesRows(report), totals: salesTotals },
    },
    {
      value: 'supplies',
      label: 'Insumos',
      table: {
        title: 'Insumos consumidos',
        note: used === 1 ? '1 unidad usada en el local' : `${used} unidades usadas en el local`,
        empty: 'No se registró uso interno este mes.',
        columns: CONSUMPTION_COLUMNS,
        rows: consumptionRows(report),
        totals: { units: used, cost: formatCOP(report.totals.consumption_cost) },
      },
    },
  ]
})
const current = computed(() => views.value.find((item) => item.value === view.value))
</script>

<template>
  <div class="space-y-3">
    <div role="group" aria-label="Ver el detalle del mes" class="flex flex-wrap gap-2">
      <button
        v-for="item in views"
        :key="item.value"
        type="button"
        class="min-h-12 rounded-pill px-4 font-medium"
        :class="view === item.value ? 'bg-primary text-surface' : 'bg-primary-soft text-primary-hover hover:bg-border'"
        :aria-pressed="view === item.value"
        @click="view = item.value"
      >
        {{ item.label }} · {{ item.table.rows.length }}
      </button>
    </div>
    <ReportTable :key="current.value" v-bind="current.table" />
  </div>
</template>

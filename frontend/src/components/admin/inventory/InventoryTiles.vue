<script setup>
import { storeToRefs } from 'pinia'
import { computed, watch } from 'vue'
import StatTile from '@/components/admin/inventory/StatTile.vue'
import { useToast } from '@/composables/useToast'
import { currentMonth, formatMonthName } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { formatUnits } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { products, productsReady, productsError, reports, reportError, movementsVersion } = storeToRefs(store)
const toast = useToast()
const month = currentMonth()
const report = computed(() => reports.value[month] ?? null)
const sale = computed(() => products.value.filter(({ type }) => type === 'sale').length)
const low = computed(() => products.value.filter((product) => product.low).length)
const active = computed(() => products.value.filter((product) => product.active))
const units = computed(() => active.value.reduce((sum, product) => sum + product.stock, 0))
const value = computed(() => active.value.reduce((sum, product) => sum + product.stock * product.purchase_price, 0))
const empty = computed(() => active.value.filter((product) => product.stock === 0).length)

// null keeps the tile loading; a dash means its data did not load.
const count = (value) => (productsReady.value ? value : productsError.value ? '—' : null)
const money = (key) => (report.value ? formatCOP(report.value.totals[key]) : reportError.value ? '—' : null)

// A sale or an internal use removes the month, and then it is asked again.
watch([report, movementsVersion], ([value]) => value || void store.loadReport(month), { immediate: true })
watch(reportError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => store.loadReport(month, true) } })
})
</script>

<template>
  <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <StatTile tone="soft" label="Productos registrados" :value="count(products.length)" :note="productsReady ? `${sale} de venta · ${products.length - sale} insumos` : ''" />
    <StatTile tone="soft" label="Unidades disponibles" :value="count(units)" note="Suma de las existencias activas" />
    <StatTile label="Valor del inventario" :value="productsReady ? formatCOP(value) : count(value)" note="Existencias al precio de compra" />
    <StatTile tone="error" label="Agotados" :value="count(empty)" note="Productos activos sin unidades" />
    <StatTile tone="error" label="Por reponer" :value="count(low)" note="Debajo de la cantidad mínima" />
    <StatTile tone="yellow" :label="`Vendido en ${formatMonthName(month)}`" :value="money('total_sold')" :note="report ? formatUnits(report.totals.units_sold) : ''" />
    <StatTile tone="aqua" label="Ganancia bruta del mes" :value="money('profit')" note="Ingresos menos costo de lo vendido" />
    <StatTile label="Insumos consumidos" :value="money('consumption_cost')" :note="report ? formatUnits(report.totals.units_consumed) + ' en el local' : ''" />
  </dl>
</template>

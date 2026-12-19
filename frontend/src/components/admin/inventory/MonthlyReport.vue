<script setup>
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { currentMonth, formatMonth, shiftMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { formatUnits, productTypeLabel } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { reports, reportLoading: loading, reportError: error } = storeToRefs(store)
const toast = useToast()
const month = ref(currentMonth())

const report = computed(() => reports.value[month.value] ?? null)
const isCurrent = computed(() => month.value >= currentMonth())
const tiles = computed(() => [
  { label: 'Unidades vendidas', value: report.value.totals.units_sold },
  { label: 'Total vendido', value: formatCOP(report.value.totals.total_sold) },
  { label: 'Ganancia', value: formatCOP(report.value.totals.profit) },
  { label: 'Costo de insumos consumidos', value: formatCOP(report.value.totals.consumption_cost) },
])

const load = (force = false) => store.loadReport(month.value, force)

watch(month, () => load(), { immediate: true })
watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load(true) } })
})
</script>

<template>
  <div class="space-y-6">
    <nav class="flex items-center justify-between gap-3 rounded-md border border-border bg-surface p-2" aria-label="Mes del reporte">
      <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover" aria-label="Mes anterior" @click="month = shiftMonth(month, -1)">
        <PhCaretLeft :size="20" aria-hidden="true" />
      </button>
      <h2 class="text-xl first-letter:uppercase" aria-live="polite">{{ formatMonth(month) }}</h2>
      <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover disabled:opacity-40" :disabled="isCurrent" aria-label="Mes siguiente" @click="month = shiftMonth(month, 1)">
        <PhCaretRight :size="20" aria-hidden="true" />
      </button>
    </nav>

    <div v-if="loading && !report" role="status" class="space-y-3">
      <span class="sr-only">Cargando reporte…</span>
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-hidden="true">
        <span v-for="tile in 4" :key="tile" class="block h-24 rounded-md bg-primary-soft motion-safe:animate-pulse" />
      </div>
      <span class="block h-40 rounded-md bg-primary-soft motion-safe:animate-pulse" aria-hidden="true" />
    </div>
    <AppButton v-else-if="error && !report" variant="secondary" @click="load(true)">Reintentar</AppButton>

    <template v-else-if="report">
      <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div v-for="tile in tiles" :key="tile.label" class="rounded-md border border-border bg-surface p-4">
          <dt class="text-sm text-ink-soft">{{ tile.label }}</dt>
          <dd class="text-2xl font-bold">{{ tile.value }}</dd>
        </div>
      </dl>

      <section class="space-y-3" aria-labelledby="report-sales-title">
        <h3 id="report-sales-title" class="text-lg">Ventas por producto</h3>
        <p v-if="!report.sales.length" class="rounded-md border border-border bg-surface p-6 text-center text-ink-soft">No hubo ventas este mes.</p>
        <div v-else class="overflow-x-auto rounded-md border border-border bg-surface">
          <table class="w-full min-w-xl text-left">
            <thead class="text-sm text-ink-soft">
              <tr class="border-b border-border">
                <th scope="col" class="p-3 font-medium">Producto</th>
                <th scope="col" class="p-3 text-right font-medium">Unidades</th>
                <th scope="col" class="p-3 text-right font-medium">Total vendido</th>
                <th scope="col" class="p-3 text-right font-medium">Costo</th>
                <th scope="col" class="p-3 text-right font-medium">Ganancia</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in report.sales" :key="row.sku" class="border-b border-border last:border-0">
                <th scope="row" class="p-3 font-medium">
                  <RouterLink :to="{ name: 'admin-inventory-product', params: { sku: row.sku } }" class="text-primary-hover hover:underline">{{ row.name }}</RouterLink>
                  <span class="block text-sm font-normal text-ink-soft">{{ row.sku }}</span>
                </th>
                <td class="p-3 text-right">{{ row.units }}</td>
                <td class="p-3 text-right">{{ formatCOP(row.total) }}</td>
                <td class="p-3 text-right">{{ formatCOP(row.cost) }}</td>
                <td class="p-3 text-right font-semibold">{{ formatCOP(row.profit) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="space-y-3" aria-labelledby="report-consumption-title">
        <h3 id="report-consumption-title" class="text-lg">Consumo interno</h3>
        <p v-if="!report.consumption.length" class="rounded-md border border-border bg-surface p-6 text-center text-ink-soft">No se registró uso interno este mes.</p>
        <ul v-else class="space-y-2">
          <li v-for="row in report.consumption" :key="row.sku" class="flex flex-wrap items-center gap-3 rounded-md border border-border bg-surface p-3">
            <div class="min-w-0 flex-1">
              <p class="font-medium">{{ row.name }}</p>
              <p class="text-sm text-ink-soft">{{ row.sku }} · {{ productTypeLabel(row.type) }}</p>
            </div>
            <p class="text-right">
              <span class="block font-semibold">{{ formatUnits(row.units) }}</span>
              <span class="block text-sm text-ink-soft">{{ formatCOP(row.cost) }}</span>
            </p>
          </li>
        </ul>
      </section>
    </template>
  </div>
</template>

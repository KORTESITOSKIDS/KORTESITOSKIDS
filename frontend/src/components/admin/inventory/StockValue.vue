<script setup>
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import StatTile from '@/components/admin/inventory/StatTile.vue'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useToast } from '@/composables/useToast'
import { formatCOP } from '@/lib/format'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { products, productsReady, productsError } = storeToRefs(store)
const toast = useToast()
const active = computed(() => products.value.filter((product) => product.active))
const forSale = computed(() => active.value.filter((product) => product.type === 'sale'))
const sum = (list, price) => list.reduce((total, product) => total + product.stock * price(product), 0)
const cost = computed(() => sum(active.value, (product) => product.purchase_price))
const saleValue = computed(() => sum(forSale.value, (product) => product.sale_price ?? 0))
const expected = computed(() => saleValue.value - sum(forSale.value, (product) => product.purchase_price))
const low = computed(() => products.value.filter((product) => product.low).length)

// null keeps the tile loading; a dash means its data did not load.
const show = (value) => (productsReady.value ? value : productsError.value ? '—' : null)

onMounted(() => store.loadProducts())
useFocusRevalidation(() => store.loadProducts())
watch(productsError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => store.loadProducts() } })
})
</script>

<template>
  <section aria-labelledby="stock-value-title" class="space-y-3">
    <div>
      <h2 id="stock-value-title" class="text-xl">Inventario hoy</h2>
      <p class="text-sm text-ink-soft">Las existencias de este momento, con los precios actuales.</p>
    </div>
    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <StatTile tone="soft" label="Valor del inventario" :value="show(formatCOP(cost))" note="Existencias al precio de compra" />
      <StatTile label="Valor a precio de venta" :value="show(formatCOP(saleValue))" note="Productos de venta, al precio de hoy" />
      <StatTile label="Ganancia esperada" :value="show(formatCOP(expected))" note="Si se vende todo lo que hay" />
      <StatTile tone="error" label="Por reponer" :value="show(low)" note="Debajo de la cantidad mínima" />
    </dl>
  </section>
</template>

<script setup>
// Summary section (RQ-18): products below their minimum, asked again every time the summary opens.
import { PhCaretRight, PhWarning } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import TypeTag from '@/components/admin/inventory/TypeTag.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { lowStock, lowStockLoading: loading, lowStockError: error } = storeToRefs(store)
const toast = useToast()
const missing = ({ stock, min_stock: min }) => (min - stock === 1 ? 'falta 1' : `faltan ${min - stock}`)

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => store.loadLowStock() } })
})

onMounted(() => store.loadLowStock())
</script>

<template>
  <section v-if="lowStock.length" class="rounded-md border border-orange bg-surface p-4 sm:p-5" aria-labelledby="low-stock-title">
    <div class="flex flex-wrap items-center gap-3">
      <span class="grid size-11 shrink-0 place-items-center rounded-full bg-orange/15" aria-hidden="true"><PhWarning :size="22" /></span>
      <div class="min-w-0 flex-1 basis-64">
        <h2 id="low-stock-title" class="text-xl">Hay que comprar: {{ lowStock.length === 1 ? '1 producto' : `${lowStock.length} productos` }}</h2>
        <p class="text-sm text-ink-soft">Por debajo de la cantidad mínima. El aviso se quita solo al registrar la compra.</p>
      </div>
      <AppButton variant="outline" class="max-sm:w-full" :to="{ name: 'admin-inventory' }">Ir a inventario <PhCaretRight :size="18" aria-hidden="true" /></AppButton>
    </div>
    <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
      <li v-for="product in lowStock" :key="product.sku">
        <RouterLink :to="{ name: 'admin-inventory-product', params: { sku: product.sku } }" class="block h-full rounded-md bg-bg p-4 hover:bg-primary-soft">
          <span class="flex items-start justify-between gap-2">
            <span class="font-semibold wrap-anywhere">{{ product.name }}</span>
            <TypeTag :type="product.type" />
          </span>
          <span class="mt-2 block h-2 overflow-hidden rounded-pill bg-surface" aria-hidden="true">
            <span class="block h-full rounded-pill bg-error" :style="{ width: `${(product.stock / product.min_stock) * 100}%` }" />
          </span>
          <span class="mt-2 block text-sm"><strong class="text-error">{{ product.stock }}</strong> de {{ product.min_stock }} mínimas · {{ missing(product) }}</span>
        </RouterLink>
      </li>
    </ul>
  </section>
  <AppButton v-else-if="error" variant="secondary" @click="store.loadLowStock()">Reintentar</AppButton>
  <p v-else-if="loading" class="h-5 w-96 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" role="status"><span class="sr-only">Revisando el inventario…</span></p>
  <p v-else class="text-sm text-ink-soft" role="status">Inventario al día: ningún producto está por debajo de su mínimo.</p>
</template>

<script setup>
// Summary section (RQ-18): products below their minimum, asked again every time the summary opens.
import { PhCheckCircle, PhWarning } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { formatUnits } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { lowStock, lowStockLoading: loading, lowStockError: error } = storeToRefs(store)
const toast = useToast()

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: store.loadLowStock } })
})

onMounted(store.loadLowStock)
</script>

<template>
  <section class="rounded-md border bg-surface p-4 sm:p-5" :class="lowStock.length ? 'border-orange' : 'border-border'" aria-labelledby="low-stock-title">
    <h2 id="low-stock-title" class="flex items-center gap-2 text-xl">
      <PhWarning v-if="lowStock.length" :size="24" weight="fill" class="text-orange" aria-hidden="true" />
      <PhCheckCircle v-else-if="!loading && !error" :size="24" weight="fill" class="text-success" aria-hidden="true" />
      Inventario
    </h2>

    <div v-if="loading && !lowStock.length" role="status" class="mt-3 space-y-2">
      <span class="sr-only">Revisando el inventario…</span>
      <span v-for="row in 2" :key="row" aria-hidden="true" class="block h-12 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <AppButton v-else-if="error" variant="secondary" class="mt-3" @click="store.loadLowStock()">Reintentar</AppButton>
    <p v-else-if="!lowStock.length" class="mt-2 text-ink-soft">Todos los productos están sobre su cantidad mínima.</p>

    <template v-else>
      <p class="mt-2">{{ lowStock.length === 1 ? 'Hay que comprar más de este producto:' : `Hay que comprar más de estos ${lowStock.length} productos:` }}</p>
      <ul class="mt-3 space-y-2">
        <li v-for="product in lowStock" :key="product.sku">
          <RouterLink
            :to="{ name: 'admin-inventory-product', params: { sku: product.sku } }"
            class="flex min-h-12 items-center justify-between gap-3 rounded-sm bg-bg px-3 py-2 hover:bg-primary-soft"
          >
            <span class="font-medium">{{ product.name }}</span>
            <span class="text-sm">Quedan {{ formatUnits(product.stock) }} · Mín. {{ product.min_stock }}</span>
          </RouterLink>
        </li>
      </ul>
    </template>
  </section>
</template>

<script setup>
import { PhArrowsDownUp, PhPencilSimple } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import InventoryBack from '@/components/admin/inventory/InventoryBack.vue'
import MovementHistory from '@/components/admin/inventory/MovementHistory.vue'
import MovementSheet from '@/components/admin/inventory/MovementSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import StatTile from '@/components/admin/inventory/StatTile.vue'
import StockTag from '@/components/admin/inventory/StockTag.vue'
import TypeTag from '@/components/admin/inventory/TypeTag.vue'
import CopyValue from '@/components/ui/display/CopyValue.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useToast } from '@/composables/useToast'
import { formatCOP } from '@/lib/format'
import { UNCATEGORIZED_LABEL } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ sku: { type: String, required: true } })
const store = useInventoryStore()
const { products, productLoading: loading, productError: error } = storeToRefs(store)
const toast = useToast()
const editing = ref(false)
const moving = ref(false)
const checked = ref(false)

// The store keeps the product up to date after each edit or movement.
const product = computed(() => products.value.find((item) => item.sku === props.sku) ?? null)

async function load() {
  checked.value = false
  await store.loadProduct(props.sku)
  checked.value = true
}

watch(() => props.sku, load, { immediate: true })
// Not while editing it or registering a movement.
useFocusRevalidation(() => (editing.value || moving.value ? undefined : store.loadProduct(props.sku)))
watch(error, (message) => {
  if (message && !product.value) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})
</script>

<template>
  <div class="space-y-6">
    <InventoryBack />

    <template v-if="product">
      <PageTitle :title="product.name" :subtitle="product.category?.name ?? UNCATEGORIZED_LABEL">
        <div class="flex flex-wrap gap-2">
          <AppButton variant="outline" @click="editing = true"><PhPencilSimple :size="20" aria-hidden="true" /> Editar</AppButton>
          <AppButton :disabled="!product.active" class="disabled:opacity-60" @click="moving = true">
            <PhArrowsDownUp :size="20" aria-hidden="true" /> Registrar movimiento
          </AppButton>
        </div>
      </PageTitle>
      <p v-if="!product.active" class="text-ink-soft">Este producto está retirado. Actívalo desde «Editar» para registrar movimientos.</p>
      <div class="flex flex-wrap items-center gap-2"><TypeTag :type="product.type" /><StockTag :product="product" /><CopyValue label="SKU" :value="product.sku" /></div>
      <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <StatTile :tone="product.low ? 'error' : 'soft'" label="Disponible" :value="product.stock" :note="product.low ? 'Toca comprar más' : 'Unidades en el local'" />
        <StatTile label="Cantidad mínima" :value="product.min_stock" note="Por debajo sale el aviso" />
        <StatTile label="Precio de compra" :value="formatCOP(product.purchase_price)" note="El de la última compra" />
        <StatTile label="Precio de venta" :value="product.sale_price ? formatCOP(product.sale_price) : '—'" :note="product.sale_price ? `Ganancia por unidad: ${formatCOP(product.sale_price - product.purchase_price)}` : 'Insumo: no se vende'" />
      </dl>
      <MovementHistory :key="product.sku" :sku="product.sku" />

      <ProductSheet v-model:open="editing" :product="product" />
      <MovementSheet v-model:open="moving" :sku="product.sku" />
    </template>

    <div v-else-if="loading || !checked" role="status" class="space-y-6 *:motion-safe:animate-pulse">
      <span class="sr-only">Cargando producto…</span>
      <div class="flex flex-wrap items-end justify-between gap-4" aria-hidden="true">
        <div class="w-64 max-w-full space-y-2"><span class="block h-9 rounded-pill bg-primary-soft" /><span class="block h-5 w-4/5 rounded-pill bg-primary-soft" /></div>
        <div class="flex flex-wrap gap-2"><span class="block h-12 w-32 rounded-pill bg-primary-soft" /><span class="block h-12 w-62 rounded-pill bg-primary-soft" /></div>
      </div>
      <div class="flex flex-wrap gap-2" aria-hidden="true">
        <span class="block h-8 w-16 rounded-pill bg-primary-soft" /><span class="block h-8 w-28 rounded-pill bg-primary-soft" /><span class="block h-8 w-72 max-w-full rounded-pill bg-primary-soft" />
      </div>
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-hidden="true">
        <span v-for="tile in 4" :key="tile" class="block h-30 rounded-md bg-primary-soft max-sm:h-33" />
      </div>
      <span class="block h-96 rounded-md bg-primary-soft" aria-hidden="true" />
    </div>
    <AppButton v-else-if="error" variant="secondary" @click="load">Reintentar</AppButton>
    <p v-else class="rounded-md border border-border bg-surface p-6 text-center text-ink-soft">No encontramos ese producto.</p>
  </div>
</template>

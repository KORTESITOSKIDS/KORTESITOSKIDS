<script setup>
import { PhArrowLeft, PhArrowsDownUp, PhPencilSimple } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import MovementList from '@/components/admin/inventory/MovementList.vue'
import MovementSheet from '@/components/admin/inventory/MovementSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import ProductSummary from '@/components/admin/inventory/ProductSummary.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ sku: { type: String, required: true } })
const store = useInventoryStore()
const { products, productsLoading: loading, productsError: error } = storeToRefs(store)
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
watch(error, (message) => {
  if (message && !product.value) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})
</script>

<template>
  <div class="space-y-6">
    <RouterLink :to="{ name: 'admin-inventory' }" class="inline-flex min-h-12 items-center gap-2 font-medium text-primary-hover">
      <PhArrowLeft :size="20" aria-hidden="true" /> Inventario
    </RouterLink>

    <template v-if="product">
      <PageTitle :title="product.name">
        <div class="flex flex-wrap gap-2">
          <AppButton variant="secondary" @click="editing = true"><PhPencilSimple :size="20" aria-hidden="true" /> Editar</AppButton>
          <AppButton :disabled="!product.active" class="disabled:opacity-60" @click="moving = true">
            <PhArrowsDownUp :size="20" aria-hidden="true" /> Registrar movimiento
          </AppButton>
        </div>
      </PageTitle>
      <p v-if="!product.active" class="text-ink-soft">Este producto está retirado. Actívalo desde «Editar» para registrar movimientos.</p>
      <ProductSummary :product="product" />
      <MovementList :key="product.sku" :sku="product.sku" />

      <ProductSheet v-model:open="editing" :product="product" />
      <MovementSheet v-model:open="moving" :product="product" />
    </template>

    <div v-else-if="loading || !checked" role="status" class="space-y-3">
      <span class="sr-only">Cargando producto…</span>
      <span class="block h-10 w-64 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" aria-hidden="true" />
      <span class="block h-40 rounded-md bg-primary-soft motion-safe:animate-pulse" aria-hidden="true" />
    </div>
    <AppButton v-else-if="error" variant="secondary" @click="load">Reintentar</AppButton>
    <p v-else class="rounded-md border border-border bg-surface p-6 text-center text-ink-soft">No encontramos ese producto.</p>
  </div>
</template>

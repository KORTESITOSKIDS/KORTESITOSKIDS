<script setup>
import { PhArrowsDownUp, PhChartBar, PhPackage, PhPlus, PhTag } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref } from 'vue'
import MovementSheet from '@/components/admin/inventory/MovementSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import RouteTabs from '@/components/ui/navigation/RouteTabs.vue'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { products, productsReady, categories, categoriesReady } = storeToRefs(store)

// Each tab has its own address, so links and the back button keep working.
const tabs = computed(() => [
  { label: 'Productos', to: { name: 'admin-inventory' }, icon: PhPackage, count: productsReady.value ? products.value.length : null },
  { label: 'Movimientos', to: { name: 'admin-inventory-movements' }, icon: PhArrowsDownUp },
  { label: 'Categorías', to: { name: 'admin-inventory-categories' }, icon: PhTag, count: categoriesReady.value ? categories.value.length : null },
  { label: 'Estadísticas', to: { name: 'admin-inventory-stats' }, icon: PhChartBar },
])
const creating = ref(false)
const moving = ref(false)
const movement = ref({ kind: 'out', sku: '' })

function openMovement(kind, sku = '') {
  movement.value = { kind, sku }
  moving.value = true
}

onMounted(() => Promise.all([store.loadProducts(), store.loadCategories()]))
</script>

<template>
  <div class="space-y-5">
    <PageTitle title="Inventario" subtitle="Cuántos productos hay, cuánto se vende y cuándo hay que comprar más.">
      <div class="flex flex-wrap gap-2">
        <AppButton variant="outline" @click="creating = true"><PhPlus :size="20" aria-hidden="true" /> Nuevo producto</AppButton>
        <AppButton @click="openMovement('out')"><PhArrowsDownUp :size="20" aria-hidden="true" /> Registrar movimiento</AppButton>
      </div>
    </PageTitle>

    <RouteTabs :tabs="tabs" label="Secciones del inventario" />
    <div class="space-y-5">
      <RouterView v-slot="{ Component }">
        <component :is="Component" @purchase="openMovement('entry', $event)" />
      </RouterView>
    </div>

    <ProductSheet v-model:open="creating" />
    <MovementSheet v-model:open="moving" :kind="movement.kind" :sku="movement.sku" />
  </div>
</template>

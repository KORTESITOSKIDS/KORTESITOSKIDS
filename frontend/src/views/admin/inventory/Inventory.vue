<script setup>
import { PhArrowsDownUp, PhChartBar, PhPlus, PhTag } from '@phosphor-icons/vue'
import { ref } from 'vue'
import InventoryTiles from '@/components/admin/inventory/InventoryTiles.vue'
import LowStockBanner from '@/components/admin/inventory/LowStockBanner.vue'
import MovementHistory from '@/components/admin/inventory/MovementHistory.vue'
import MovementSheet from '@/components/admin/inventory/MovementSheet.vue'
import ProductCategoriesSheet from '@/components/admin/inventory/ProductCategoriesSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import ProductTable from '@/components/admin/inventory/ProductTable.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'

const creating = ref(false)
const managingCategories = ref(false)
const moving = ref(false)
const movement = ref({ kind: 'out', sku: '' })

function openMovement(kind, sku = '') {
  movement.value = { kind, sku }
  moving.value = true
}
</script>

<template>
  <div class="space-y-5">
    <PageTitle title="Inventario" subtitle="Cuántos productos hay, cuánto se vende y cuándo hay que comprar más.">
      <div class="flex flex-wrap gap-2">
        <AppButton variant="outline" :to="{ name: 'admin-inventory-report' }"><PhChartBar :size="20" aria-hidden="true" /> Reporte mensual</AppButton>
        <AppButton variant="outline" @click="managingCategories = true"><PhTag :size="20" aria-hidden="true" /> Categorías</AppButton>
        <AppButton variant="outline" @click="creating = true"><PhPlus :size="20" aria-hidden="true" /> Nuevo producto</AppButton>
        <AppButton @click="openMovement('out')"><PhArrowsDownUp :size="20" aria-hidden="true" /> Registrar movimiento</AppButton>
      </div>
    </PageTitle>

    <InventoryTiles />
    <LowStockBanner @purchase="openMovement('entry', $event)" />
    <ProductTable />
    <MovementHistory recent />

    <ProductSheet v-model:open="creating" />
    <MovementSheet v-model:open="moving" :kind="movement.kind" :sku="movement.sku" />
    <ProductCategoriesSheet v-model:open="managingCategories" />
  </div>
</template>

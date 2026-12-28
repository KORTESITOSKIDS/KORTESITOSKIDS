<script setup>
import { PhArrowsDownUp, PhChartBar, PhPackage, PhPlus, PhTag } from '@phosphor-icons/vue'
import { ref } from 'vue'
import { useRoute } from 'vue-router'
import MovementSheet from '@/components/admin/inventory/MovementSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import RouteTabs from '@/components/ui/navigation/RouteTabs.vue'

// Each tab has its own address, so links and the back button keep working.
const TABS = [
  { label: 'Productos', to: { name: 'admin-inventory' }, icon: PhPackage },
  { label: 'Movimientos', to: { name: 'admin-inventory-movements' }, icon: PhArrowsDownUp },
  { label: 'Categorías', to: { name: 'admin-inventory-categories' }, icon: PhTag },
  { label: 'Estadísticas', to: { name: 'admin-inventory-stats' }, icon: PhChartBar },
]
const route = useRoute()
const creating = ref(false)
const moving = ref(false)
const movement = ref({ kind: 'out', sku: '' })

function openMovement(kind, sku = '') {
  movement.value = { kind, sku }
  moving.value = true
}
</script>

<template>
  <div :class="route.meta.fitViewport ? 'flex min-h-0 flex-1 flex-col gap-3 lg:gap-5' : 'space-y-5'">
    <PageTitle class="shrink-0" title="Inventario" subtitle="Cuántos productos hay, cuánto se vende y cuándo hay que comprar más.">
      <div class="flex flex-wrap gap-2">
        <AppButton variant="outline" @click="creating = true"><PhPlus :size="20" aria-hidden="true" /> Nuevo producto</AppButton>
        <AppButton @click="openMovement('out')"><PhArrowsDownUp :size="20" aria-hidden="true" /> Registrar movimiento</AppButton>
      </div>
    </PageTitle>

    <RouteTabs :tabs="TABS" label="Secciones del inventario" />
    <div :class="route.meta.fitViewport ? 'flex min-h-0 flex-1 flex-col' : 'space-y-5'">
      <RouterView v-slot="{ Component }">
        <component :is="Component" @purchase="openMovement('entry', $event)" />
      </RouterView>
    </div>

    <ProductSheet v-model:open="creating" />
    <MovementSheet v-model:open="moving" :kind="movement.kind" :sku="movement.sku" />
  </div>
</template>

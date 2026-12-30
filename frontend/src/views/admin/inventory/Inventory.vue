<script setup>
import { PhArrowsDownUp, PhChartBar, PhPackage, PhPlus, PhTag } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import CategoryEditSheet from '@/components/admin/inventory/CategoryEditSheet.vue'
import MovementSheet from '@/components/admin/inventory/MovementSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import RouteTabs from '@/components/ui/navigation/RouteTabs.vue'
import { useFitViewport } from '@/composables/useFitViewport'

// Each tab has its own address, so links and the back button keep working.
const TABS = [
  { label: 'Estadísticas', to: { name: 'admin-inventory-stats' }, icon: PhChartBar },
  { label: 'Productos', to: { name: 'admin-inventory' }, icon: PhPackage },
  { label: 'Categorías', to: { name: 'admin-inventory-categories' }, icon: PhTag },
  { label: 'Movimientos', to: { name: 'admin-inventory-movements' }, icon: PhArrowsDownUp },
]
const route = useRoute()
const fit = useFitViewport()
const creating = ref(false)
const creatingCategory = ref(false)
const moving = ref(false)
const movement = ref({ kind: 'out', sku: '' })
// Each tab shows only its own actions.
const ACTIONS = {
  'admin-inventory-stats': ['movement'],
  'admin-inventory': ['product', 'movement'],
  'admin-inventory-movements': ['movement'],
  'admin-inventory-categories': ['category'],
}
const actions = computed(() => ACTIONS[route.name] ?? [])

function openMovement(kind, sku = '') {
  movement.value = { kind, sku }
  moving.value = true
}
</script>

<template>
  <div :class="fit ? 'flex min-h-0 flex-1 flex-col gap-3 lg:gap-5' : 'space-y-5'">
    <PageTitle class="shrink-0" :class="{ 'fit-title': fit }" title="Inventario" subtitle="Cuántos productos hay, cuánto se vende y cuándo hay que comprar más.">
      <div v-if="actions.length" class="flex flex-wrap gap-2">
        <AppButton v-if="actions.includes('product')" variant="outline" class="max-sm:px-4" @click="creating = true"><PhPlus :size="20" aria-hidden="true" /> Nuevo<span class="max-sm:sr-only"> producto</span></AppButton>
        <AppButton v-if="actions.includes('movement')" @click="openMovement('out')"><PhArrowsDownUp :size="20" aria-hidden="true" /> Registrar movimiento</AppButton>
        <AppButton v-if="actions.includes('category')" class="max-sm:px-4" @click="creatingCategory = true"><PhPlus :size="20" aria-hidden="true" /> Nueva<span class="max-sm:sr-only"> categoría</span></AppButton>
      </div>
    </PageTitle>

    <RouteTabs :tabs="TABS" label="Secciones del inventario" />
    <div :class="fit ? 'flex min-h-0 flex-1 flex-col' : 'space-y-5'">
      <RouterView v-slot="{ Component }">
        <component :is="Component" @purchase="openMovement('entry', $event)" />
      </RouterView>
    </div>

    <ProductSheet v-model:open="creating" />
    <CategoryEditSheet v-model:open="creatingCategory" />
    <MovementSheet v-model:open="moving" :kind="movement.kind" :sku="movement.sku" />
  </div>
</template>

<style scoped>
/* On short screens the list keeps the room, as in Servicios. */
@media (max-height: 40rem) {
  .fit-title :deep(p) {
    display: none;
  }
}
</style>

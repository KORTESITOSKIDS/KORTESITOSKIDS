<script setup>
import { PhArrowsDownUp, PhPlus } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MovementSheet from '@/components/admin/inventory/MovementSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import AppTabs from '@/components/ui/navigation/AppTabs.vue'

const TABS = [
  { key: 'admin-inventory', label: 'Productos' },
  { key: 'admin-inventory-movements', label: 'Movimientos' },
  { key: 'admin-inventory-categories', label: 'Categorías' },
  { key: 'admin-inventory-stats', label: 'Estadísticas' },
]

const route = useRoute()
const router = useRouter()
// Each tab has its own address, so links and the back button keep working.
const tab = computed({
  get: () => route.name,
  set: (name) => router.push({ name }),
})
const creating = ref(false)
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
        <AppButton variant="outline" @click="creating = true"><PhPlus :size="20" aria-hidden="true" /> Nuevo producto</AppButton>
        <AppButton @click="openMovement('out')"><PhArrowsDownUp :size="20" aria-hidden="true" /> Registrar movimiento</AppButton>
      </div>
    </PageTitle>

    <AppTabs v-model="tab" :tabs="TABS" id-prefix="inventory" label="Secciones del inventario" />
    <div :id="`inventory-panel-${tab}`" role="tabpanel" :aria-labelledby="`inventory-tab-${tab}`" class="space-y-5">
      <RouterView v-slot="{ Component }">
        <component :is="Component" @purchase="openMovement('entry', $event)" />
      </RouterView>
    </div>

    <ProductSheet v-model:open="creating" />
    <MovementSheet v-model:open="moving" :kind="movement.kind" :sku="movement.sku" />
  </div>
</template>

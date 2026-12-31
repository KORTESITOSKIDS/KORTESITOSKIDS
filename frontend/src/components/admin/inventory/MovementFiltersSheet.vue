<script setup>
// The filters of a movement list in a sheet: from below on phones, centered on computers.
import MovementFilterFields from '@/components/admin/inventory/MovementFilterFields.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useMovementFilters } from '@/composables/useMovementFilters'

defineProps({
  filters: { type: Object, required: true },
  withProduct: { type: Boolean, default: true },
  count: { type: Number, default: 0 }, // filters in use
})
const open = defineModel('open', { type: Boolean, default: false })
const { clear } = useMovementFilters()
</script>

<template>
  <BottomSheet v-model:open="open" title="Filtros">
    <MovementFilterFields :filters="filters" :with-product="withProduct" />
    <template #footer>
      <div class="flex gap-2 lg:justify-end">
        <AppButton v-if="count" variant="outline" class="max-lg:flex-1 max-lg:px-3 max-lg:text-base" @click="clear">Quitar filtros</AppButton>
        <AppButton class="max-lg:flex-1 max-lg:px-3 max-lg:text-base" @click="open = false">Ver movimientos</AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

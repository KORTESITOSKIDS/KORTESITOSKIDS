<script setup>
import InventoryTiles from '@/components/admin/inventory/InventoryTiles.vue'
import LowStockBanner from '@/components/admin/inventory/LowStockBanner.vue'
import ProductTable from '@/components/admin/inventory/ProductTable.vue'

defineEmits(['purchase'])
</script>

<template>
  <InventoryTiles />
  <LowStockBanner @purchase="$emit('purchase', $event)" />
  <ProductTable />
</template>

<script setup>
import InventoryBack from '@/components/admin/inventory/InventoryBack.vue'
import MovementHistory from '@/components/admin/inventory/MovementHistory.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
</script>

<template>
  <div class="space-y-5">
    <InventoryBack />
    <PageTitle title="Historial" subtitle="Entradas, salidas y ajustes de todo el inventario." />
    <MovementHistory />
  </div>
</template>

<script setup>
import { PhArrowLeft } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import MonthlyReport from '@/components/admin/inventory/MonthlyReport.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
</script>

<template>
  <div class="space-y-6">
    <RouterLink :to="{ name: 'admin-inventory' }" class="inline-flex min-h-12 items-center gap-2 font-medium text-primary-hover">
      <PhArrowLeft :size="20" aria-hidden="true" /> Inventario
    </RouterLink>
    <PageTitle title="Reporte del mes" subtitle="Unidades vendidas, total vendido, ganancia por producto e insumos consumidos." />
    <MonthlyReport />
  </div>
</template>

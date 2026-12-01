<script setup>
defineProps({ summary: { type: Object, required: true } })
</script>

<template>
  <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
    <div class="rounded-md bg-primary-soft p-4">
      <p class="text-sm font-medium text-primary-hover">Servicios hoy</p>
      <p class="text-3xl font-bold">{{ summary.completedToday }}</p>
    </div>
    <div class="rounded-md bg-yellow p-4">
      <p class="text-sm font-medium">Citas pendientes hoy</p>
      <p class="text-3xl font-bold">{{ summary.pendingToday }}</p>
    </div>
    <div class="col-span-2 rounded-md bg-aqua p-4 lg:col-span-1">
      <p class="text-sm font-medium">Trabajadores activos</p>
      <p class="text-3xl font-bold">{{ summary.activeWorkers }}</p>
    </div>
  </div>
</template>

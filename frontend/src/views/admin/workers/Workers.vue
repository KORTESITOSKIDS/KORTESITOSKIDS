<script setup>
import WorkerAdminList from '@/components/admin/workers/WorkerAdminList.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Equipo" subtitle="Trabajadores, sus servicios y su horario." />
    <WorkerAdminList />
  </div>
</template>

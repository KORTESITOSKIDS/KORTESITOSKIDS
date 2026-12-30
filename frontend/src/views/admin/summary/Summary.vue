<script setup>
import { onMounted, ref } from 'vue'
import { getSummary } from '@/services/summaryService'
import LowStockAlert from '@/components/admin/inventory/LowStockAlert.vue'
import SummaryTiles from '@/components/admin/summary/SummaryTiles.vue'
import TodayServices from '@/components/admin/summary/TodayServices.vue'
import WorkerCounts from '@/components/admin/summary/WorkerCounts.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'

const summary = ref(null)
const load = async () => (summary.value = await getSummary())

onMounted(load)
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Resumen" subtitle="Servicios realizados por el equipo." />
    <SummaryTiles v-if="summary" :summary="summary" />
    <LowStockAlert />
    <template v-if="summary">
      <TodayServices :services="summary.servicesToday" :workers="summary.workers" />
      <WorkerCounts :workers="summary.workers" />
    </template>
  </div>
</template>

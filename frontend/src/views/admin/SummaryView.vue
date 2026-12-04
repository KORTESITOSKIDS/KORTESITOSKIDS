<script setup>
import { onMounted, ref } from 'vue'
import { getSummary } from '@/services/summaryService'
import SummaryTiles from '@/components/summary/SummaryTiles.vue'
import TodayServices from '@/components/summary/TodayServices.vue'
import WorkerCounts from '@/components/summary/WorkerCounts.vue'
import PageTitle from '@/components/ui/PageTitle.vue'

const summary = ref(null)
const load = async () => (summary.value = await getSummary())

onMounted(load)
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Resumen" subtitle="Servicios realizados por el equipo." />
    <template v-if="summary">
      <SummaryTiles :summary="summary" />
      <TodayServices :services="summary.servicesToday" :workers="summary.workers" />
      <WorkerCounts :workers="summary.workers" />
    </template>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { getSummary, onExternalChange } from '../../api'
import ResetDemoButton from '../../components/admin/ResetDemoButton.vue'
import SummaryTiles from '../../components/admin/SummaryTiles.vue'
import TodayServices from '../../components/admin/TodayServices.vue'
import WorkerCounts from '../../components/admin/WorkerCounts.vue'
import PageTitle from '../../components/ui/PageTitle.vue'

const summary = ref(null)
const load = async () => (summary.value = await getSummary())

let stopSync = null
onMounted(() => {
  load()
  stopSync = onExternalChange(load) // updates live when a worker completes a service
})
onBeforeUnmount(() => stopSync?.())
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Resumen" subtitle="Servicios realizados por el equipo." />
    <template v-if="summary">
      <SummaryTiles :summary="summary" />
      <TodayServices :services="summary.servicesToday" :workers="summary.workers" />
      <WorkerCounts :workers="summary.workers" />
    </template>
    <ResetDemoButton @reset="load" />
  </div>
</template>

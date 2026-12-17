<script setup>
import { ref } from 'vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import AgendaList from '@/components/worker/agenda/AgendaList.vue'
import WalkInRegister from '@/components/worker/agenda/WalkInRegister.vue'
import WorkerStats from '@/components/worker/agenda/WorkerStats.vue'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const version = ref(0) // shared refresh signal: stats and agenda reload after a change
</script>

<template>
  <!-- v-if: the session is cleared on logout before the route changes -->
  <div v-if="session.user" class="space-y-6">
    <PageTitle :title="`Hola, ${session.user.name}`" subtitle="Tus citas y tus servicios realizados." />
    <WorkerStats :worker-id="session.user.workerId" :version="version" />
    <WalkInRegister :worker-id="session.user.workerId" @registered="version++" />
    <AgendaList :worker-id="session.user.workerId" :version="version" @changed="version++" />
  </div>
</template>

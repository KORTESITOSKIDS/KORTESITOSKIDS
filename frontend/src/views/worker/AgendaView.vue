<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { onExternalChange } from '../../api'
import PageTitle from '../../components/ui/PageTitle.vue'
import AgendaList from '../../components/worker/AgendaList.vue'
import WalkInRegister from '../../components/worker/WalkInRegister.vue'
import WorkerStats from '../../components/worker/WorkerStats.vue'
import { useSessionStore } from '../../stores/session'

const session = useSessionStore()
const version = ref(0) // shared refresh signal: stats and agenda reload after a change

// Reception may assign a client from another tab: reload when the data changes.
let stopSync = null
onMounted(() => (stopSync = onExternalChange(() => version.value++)))
onBeforeUnmount(() => stopSync?.())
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

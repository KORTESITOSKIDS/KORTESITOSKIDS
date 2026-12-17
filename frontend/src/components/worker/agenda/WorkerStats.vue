<script setup>
// Own count of completed services: replaces counting paper tickets.
import { onMounted, ref, watch } from 'vue'
import { getWorkerStats } from '@/services/agendaService'

const props = defineProps({
  workerId: { type: Number, required: true },
  version: { type: Number, default: 0 }, // bumps when the agenda changes
})
const stats = ref({ day: 0, week: 0, month: 0 })
const load = async () => (stats.value = await getWorkerStats(props.workerId))

onMounted(load)
watch(() => props.version, load)
</script>

<template>
  <section aria-label="Mis servicios realizados" class="grid grid-cols-3 gap-3">
    <div v-for="(label, key) in { day: 'Hoy', week: 'Semana', month: 'Mes' }" :key="key" class="rounded-md bg-primary-soft p-4">
      <p class="text-sm font-medium text-primary-hover">{{ label }}</p>
      <p class="text-3xl font-bold">{{ stats[key] }}</p>
      <p class="text-xs text-ink-soft">servicios</p>
    </div>
  </section>
</template>

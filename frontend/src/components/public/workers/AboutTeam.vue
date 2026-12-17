<script setup>
// "Nuestro equipo": photo, name, type, short description and rating of each worker.
import { onMounted, ref } from 'vue'
import { getWorkers } from '@/services/workerService'
import StarRating from '@/components/ui/display/StarRating.vue'
import WorkerAvatar from '@/components/shared/WorkerAvatar.vue'

const team = ref([])
onMounted(async () => {
  team.value = await getWorkers()
})
</script>

<template>
  <section v-if="team.length" class="mx-auto max-w-6xl space-y-6 px-4 pb-10 lg:px-8 lg:pb-16">
    <div>
      <h2 class="text-xl lg:text-2xl">Nuestro equipo</h2>
      <p class="text-ink-soft">Las calificaciones vienen de clientes que fueron atendidos.</p>
    </div>
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <li v-for="worker in team" :key="worker.id" class="flex flex-col items-center gap-3 rounded-lg border border-border bg-surface p-6 text-center">
        <WorkerAvatar :worker="worker" size="lg" />
        <div>
          <h3 class="text-xl">{{ worker.name }}</h3>
          <p class="text-ink-soft">{{ worker.role }}</p>
        </div>
        <StarRating :rating="worker.rating" />
        <p v-if="worker.bio" class="text-ink">{{ worker.bio }}</p>
      </li>
    </ul>
  </section>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { getWorkers } from '@/services/workerService'
import { useBookingStore } from '@/stores/booking'
import StarRating from '@/components/ui/display/StarRating.vue'
import WorkerAvatar from '@/components/shared/WorkerAvatar.vue'

const booking = useBookingStore()
const workers = ref([])
const loading = ref(true)

onMounted(async () => {
  workers.value = await getWorkers({ serviceSlug: booking.service.slug })
  loading.value = false
})
</script>

<template>
  <p v-if="!loading && !workers.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
    Por ahora nadie del equipo ofrece este servicio.
  </p>
  <ul v-else class="grid gap-3 sm:grid-cols-2">
    <li v-for="worker in workers" :key="worker.id">
      <button
        type="button"
        class="flex min-h-20 w-full items-center gap-4 rounded-md border border-border bg-surface p-4 text-left transition-colors hover:border-primary"
        @click="booking.pickWorker(worker)"
      >
        <WorkerAvatar :worker="worker" />
        <span class="space-y-0.5">
          <span class="block text-lg font-semibold">{{ worker.name }}</span>
          <span class="block text-sm text-ink-soft">{{ worker.role }}</span>
          <StarRating :rating="worker.rating" />
        </span>
      </button>
    </li>
  </ul>
</template>

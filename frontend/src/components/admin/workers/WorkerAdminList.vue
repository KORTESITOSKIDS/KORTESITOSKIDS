<script setup>
import { onMounted, ref } from 'vue'
import { listWorkers } from '@/services/workerService'
import StarRating from '@/components/ui/display/StarRating.vue'
import WorkerAvatar from '@/components/shared/WorkerAvatar.vue'

const workers = ref([])

onMounted(async () => {
  workers.value = await listWorkers()
})
</script>

<template>
  <ul class="grid gap-2 md:grid-cols-2">
    <li v-for="w in workers" :key="w.id" class="flex items-center gap-3 rounded-md border border-border bg-surface p-4">
      <WorkerAvatar :worker="w" size="sm" />
      <div class="min-w-0 flex-1">
        <p class="text-lg font-semibold">
          {{ w.name }}
          <span v-if="!w.active" class="ml-1 rounded-pill bg-bg px-2 py-0.5 text-xs font-medium text-ink-soft">Inactivo</span>
        </p>
        <p class="text-sm text-ink-soft">{{ w.role }} · {{ w.schedule.start }} a {{ w.schedule.end }} · {{ w.serviceIds.length }} servicios</p>
        <StarRating :rating="w.rating" show-always class="mt-1" />
      </div>
    </li>
  </ul>
</template>

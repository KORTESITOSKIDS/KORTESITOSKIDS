<script setup>
import { storeToRefs } from 'pinia'
import { computed, watch } from 'vue'
import { useBookingStore } from '@/stores/booking'
import { useToast } from '@/composables/useToast'
import AppButton from '@/components/ui/controls/AppButton.vue'
import UserAvatar from '@/components/shared/UserAvatar.vue'

const booking = useBookingStore()
const { workers, workersError } = storeToRefs(booking)
const toast = useToast()
const loading = computed(() => workers.value === null && !workersError.value)

watch(workersError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: booking.loadWorkers } })
})

// A service's link arrives here before its service does, so the list waits for it.
watch(
  () => booking.service,
  (service) => {
    if (service) booking.loadWorkers()
  },
  { immediate: true },
)
</script>

<template>
  <div class="space-y-4">
    <AppButton v-if="workersError" variant="secondary" @click="booking.loadWorkers()">Reintentar</AppButton>
    <ul v-if="loading" class="grid gap-3 sm:grid-cols-2" aria-label="Cargando peluqueros" aria-busy="true">
      <li v-for="n in 2" :key="n" class="h-24 rounded-md bg-sand motion-safe:animate-pulse" />
    </ul>
    <p v-else-if="workers && !workers.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      Por ahora nadie del equipo tiene horarios para este servicio.
    </p>
    <ul v-else-if="workers" class="grid gap-3 sm:grid-cols-2">
      <li v-for="worker in workers" :key="worker.id">
        <button
          type="button"
          class="flex min-h-24 w-full items-center gap-4 rounded-md border p-4 text-left transition-colors hover:border-primary"
          :class="booking.worker?.id === worker.id ? 'border-primary bg-primary-soft' : 'border-border bg-surface'"
          :aria-pressed="booking.worker?.id === worker.id"
          @click="booking.pickWorker(worker)"
        >
          <UserAvatar :user="worker" size="lg" />
          <span class="min-w-0">
            <span class="block text-lg font-semibold">{{ worker.name }}</span>
            <span class="block text-sm text-ink-soft">{{ worker.role }}</span>
          </span>
        </button>
      </li>
    </ul>
  </div>
</template>

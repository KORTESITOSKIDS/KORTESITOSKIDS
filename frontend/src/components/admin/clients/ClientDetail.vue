<script setup>
// One client's booking history (newest first).
import { formatCOP, formatPhone } from '@/lib/format'
import { formatDateLong, formatTime } from '@/lib/dateTime'
import StatusBadge from '@/components/shared/StatusBadge.vue'
import AppModal from '@/components/ui/overlays/AppModal.vue'

defineProps({ client: { type: Object, required: true } })
const emit = defineEmits(['close'])
</script>

<template>
  <AppModal :title="client.name" @close="emit('close')">
    <div class="mb-4 grid grid-cols-2 gap-3">
      <div class="rounded-md bg-primary-soft p-3">
        <p class="text-sm font-medium text-primary-hover">WhatsApp</p>
        <p class="font-bold">{{ formatPhone(client.phone) }}</p>
      </div>
      <div class="rounded-md bg-primary-soft p-3">
        <p class="text-sm font-medium text-primary-hover">Visitas</p>
        <p class="font-bold">{{ client.visits }}</p>
      </div>
    </div>
    <p v-if="client.email" class="mb-4 break-all text-sm"><span class="text-ink-soft">Correo:</span> {{ client.email }}</p>
    <h3 class="mb-2 text-lg">Historial</h3>
    <ul class="space-y-2">
      <li v-for="a in client.appointments" :key="a.id" class="rounded-md border border-border p-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <p class="font-semibold">{{ a.serviceName }}</p>
            <p class="text-sm text-ink-soft first-letter:uppercase">{{ formatDateLong(a.date) }}, {{ formatTime(a.time) }} · {{ a.workerName }}</p>
          </div>
          <StatusBadge :status="a.status" />
        </div>
        <p class="mt-1 text-sm font-medium">{{ formatCOP(a.priceCharged ?? a.price) }}</p>
      </li>
    </ul>
  </AppModal>
</template>

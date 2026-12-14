<script setup>
// Own appointments for today or tomorrow. The worker starts a booked service when the client
// arrives and is the only one who finishes it (that replaces the paper ticket).
import { PhCheck, PhPhone, PhPlay } from '@phosphor-icons/vue'
import { onMounted, ref, watch } from 'vue'
import { completeAppointment, getAgenda, startAppointment } from '@/services/agendaService'
import { formatCOP } from '@/lib/format'
import { dayLabel, formatDuration, formatTime, todayISO } from '@/lib/dateTime'
import StatusBadge from '@/components/shared/StatusBadge.vue'
import ErrorMessage from '@/components/ui/forms/ErrorMessage.vue'

const props = defineProps({
  workerId: { type: Number, required: true },
  version: { type: Number, default: 0 },
})
const emit = defineEmits(['changed'])

const days = [todayISO(), todayISO(1)].map((iso) => ({ iso, label: dayLabel(iso) }))
const date = ref(days[0].iso)
const items = ref([])
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  items.value = await getAgenda({ workerId: props.workerId, date: date.value })
  loading.value = false
}

async function run(action) {
  error.value = ''
  try {
    await action()
    emit('changed')
  } catch (e) {
    error.value = e.message
  }
}

const start = (item) => run(() => startAppointment(item.id))
const finish = (item) => run(() => completeAppointment(item.id))

onMounted(load)
watch([date, () => props.version], load)
</script>

<template>
  <section class="space-y-4">
    <div class="flex items-center justify-between gap-4">
      <h2 class="text-xl">Mi agenda</h2>
      <div class="flex gap-2" role="group" aria-label="Día">
        <button
          v-for="d in days"
          :key="d.iso"
          type="button"
          class="min-h-12 rounded-pill px-5 font-medium"
          :class="date === d.iso ? 'bg-primary text-white' : 'bg-primary-soft text-primary-hover'"
          :aria-pressed="date === d.iso"
          @click="date = d.iso"
        >
          {{ d.label }}
        </button>
      </div>
    </div>

    <ErrorMessage :message="error" />

    <p v-if="!loading && !items.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">No tienes citas este día.</p>

    <ul class="space-y-3">
      <li v-for="item in items" :key="item.id" class="rounded-md border border-border bg-surface p-4">
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="text-2xl font-bold">{{ formatTime(item.time) }}</p>
            <p class="text-lg font-semibold">
              {{ item.serviceName }}
              <span v-if="item.custom" class="ml-1 rounded-pill bg-yellow px-2 py-0.5 text-xs font-medium text-ink">Personalizado</span>
            </p>
            <p class="text-ink-soft">{{ item.clientName }} · {{ formatDuration(item.durationMin) }} · {{ formatCOP(item.price) }}</p>
            <p v-if="item.clientPhone" class="mt-1 flex items-center gap-1 text-sm text-ink-soft">
              <PhPhone :size="16" aria-hidden="true" /> {{ item.clientPhone }}
            </p>
          </div>
          <StatusBadge :status="item.status" />
        </div>
        <button
          v-if="item.status === 'confirmed' && item.date === days[0].iso"
          type="button"
          class="mt-4 flex min-h-12 w-full items-center justify-center gap-2 rounded-pill bg-primary-soft font-bold text-primary-hover hover:bg-border"
          @click="start(item)"
        >
          <PhPlay :size="20" weight="fill" aria-hidden="true" /> Iniciar servicio
        </button>
        <button
          v-if="item.status === 'in_progress'"
          type="button"
          class="mt-4 flex min-h-12 w-full items-center justify-center gap-2 rounded-pill bg-success font-bold text-white hover:bg-success/90"
          @click="finish(item)"
        >
          <PhCheck :size="20" weight="bold" aria-hidden="true" /> Terminar servicio
        </button>
      </li>
    </ul>
  </section>
</template>

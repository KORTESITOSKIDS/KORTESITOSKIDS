<script setup>
// Every service completed today (what used to be written down from the paper tickets).
import { computed, ref } from 'vue'
import { formatCOP } from '@/lib/format'
import { formatTime } from '@/lib/dateTime'

const props = defineProps({
  services: { type: Array, required: true },
  workers: { type: Array, required: true },
})

const workerId = ref(null) // null = everyone
const visible = computed(() =>
  workerId.value === null ? props.services : props.services.filter((s) => s.workerId === workerId.value),
)
const chips = computed(() => [{ id: null, name: 'Todos' }, ...props.workers])
const countOf = (id) => (id === null ? props.services.length : props.services.filter((s) => s.workerId === id).length)
</script>

<template>
  <section class="space-y-3">
    <h2 class="text-xl">Servicios realizados hoy</h2>

    <div class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-wrap lg:px-0" role="group" aria-label="Filtrar por trabajador">
      <button
        v-for="chip in chips"
        :key="chip.id ?? 'all'"
        type="button"
        class="min-h-12 shrink-0 rounded-pill px-4 font-medium transition-colors"
        :class="workerId === chip.id ? 'bg-primary text-white' : 'bg-primary-soft text-primary-hover hover:bg-border'"
        :aria-pressed="workerId === chip.id"
        @click="workerId = chip.id"
      >
        {{ chip.name }} · {{ countOf(chip.id) }}
      </button>
    </div>

    <p v-if="!visible.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">Todavía no hay servicios terminados hoy.</p>

    <ul v-else class="divide-y divide-border overflow-hidden rounded-md border border-border bg-surface">
      <li v-for="s in visible" :key="s.id" class="flex items-center gap-3 px-4 py-3">
        <span class="w-16 shrink-0 font-bold">{{ formatTime(s.time) }}</span>
        <span class="min-w-0 flex-1">
          <span class="block font-semibold">
            {{ s.serviceName }}
            <span v-if="s.custom" class="ml-1 rounded-pill bg-yellow px-2 py-0.5 text-xs font-medium text-ink">Personalizado</span>
          </span>
          <span class="block text-sm text-ink-soft">
            {{ s.workerName }} · {{ s.source === 'walk_in' ? 'Sin cita' : 'Con reserva' }}
          </span>
        </span>
        <span class="font-bold">{{ formatCOP(s.priceCharged ?? s.price) }}</span>
      </li>
    </ul>
  </section>
</template>

<script setup>
// Clients who have booked, with search by name or WhatsApp.
import { PhCaretRight, PhMagnifyingGlass } from '@phosphor-icons/vue'
import { computed, onMounted, ref } from 'vue'
import { listClients } from '@/services/clientService'
import { formatPhone } from '@/lib/format'
import { formatDateLong, formatTime } from '@/lib/dateTime'
import { initial, normalize } from '@/lib/text'
import ClientDetail from '@/components/admin/clients/ClientDetail.vue'

const clients = ref([])
const query = ref('')
const selected = ref(null)
const loading = ref(true)

const visible = computed(() => {
  const q = normalize(query.value.trim())
  const digits = query.value.replace(/\D/g, '')
  if (!q) return clients.value
  return clients.value.filter(
    (c) => normalize(c.name).includes(q) || c.email.includes(q) || (digits && c.phone.includes(digits)),
  )
})

onMounted(async () => {
  clients.value = await listClients()
  loading.value = false
})
</script>

<template>
  <div class="space-y-4">
    <div class="relative">
      <label for="client-search" class="sr-only">Buscar cliente</label>
      <PhMagnifyingGlass :size="20" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-soft" aria-hidden="true" />
      <input id="client-search" v-model="query" class="field rounded-pill pl-11" placeholder="Buscar por nombre, WhatsApp o correo" />
    </div>

    <p class="text-sm text-ink-soft">{{ visible.length }} clientes</p>

    <p v-if="!loading && !visible.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      No encontramos clientes con esa búsqueda.
    </p>

    <ul class="space-y-2">
      <li v-for="c in visible" :key="c.phone">
        <button
          type="button"
          class="flex w-full items-center gap-3 rounded-md border border-border bg-surface p-3 text-left transition-colors hover:border-primary sm:p-4"
          @click="selected = c"
        >
          <span class="grid size-12 shrink-0 place-items-center rounded-full bg-primary-soft text-lg font-bold text-primary-hover" aria-hidden="true">
            {{ initial(c.name) }}
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-lg font-semibold">{{ c.name }}</span>
            <span class="block text-sm text-ink-soft">{{ formatPhone(c.phone) }}</span>
            <span v-if="c.nextAppointment" class="mt-1 inline-block rounded-pill bg-yellow px-2.5 py-0.5 text-xs font-medium text-ink first-letter:uppercase">
              Próxima cita: {{ formatDateLong(c.nextAppointment.date) }}, {{ formatTime(c.nextAppointment.time) }}
            </span>
            <span v-else-if="c.lastVisit" class="mt-1 block text-xs text-ink-soft first-letter:uppercase">
              Última visita: {{ formatDateLong(c.lastVisit) }}
            </span>
          </span>
          <span class="text-center">
            <span class="block text-xl font-bold">{{ c.visits }}</span>
            <span class="block text-xs text-ink-soft">visitas</span>
          </span>
          <PhCaretRight :size="20" class="shrink-0 text-ink-soft" aria-hidden="true" />
        </button>
      </li>
    </ul>

    <ClientDetail v-if="selected" :client="selected" @close="selected = null" />
  </div>
</template>

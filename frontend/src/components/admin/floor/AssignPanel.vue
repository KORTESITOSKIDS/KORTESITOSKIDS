<script setup>
// Reception: a client arrives without a booking. Choose the service (or create a custom one)
// and an available worker.
// This list is also the accessible version of the floor map (the canvas is not readable).
import { computed, ref } from 'vue'
import { assignClient } from '@/services/floorService'
import { canAssign } from '@/lib/floor'
import { formatCOP } from '@/lib/format'
import { formatDuration } from '@/lib/dateTime'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ErrorMessage from '@/components/ui/forms/ErrorMessage.vue'

const props = defineProps({
  services: { type: Array, required: true },
  workers: { type: Array, required: true },
  todays: { type: Array, required: true },
})
const emit = defineEmits(['assigned'])
const selectedId = defineModel('selectedId', { type: Number, default: null })

const CUSTOM = 'custom'
const serviceId = ref(null)
const custom = ref({ name: '', price: '', durationMin: 30 })
const durations = [30, 60, 90, 120]
const clientName = ref('')
const clientPhone = ref('')
const error = ref('')
const done = ref('')
const sending = ref(false)

const isCustom = computed(() => serviceId.value === CUSTOM)
const service = computed(() =>
  isCustom.value
    ? { id: null, custom: true, ...custom.value, durationMin: Number(custom.value.durationMin) }
    : (props.services.find((s) => s.id === serviceId.value) ?? null),
)

// Without a service we can only say who is free; with a service we apply the full rule.
const options = computed(() =>
  props.workers
    .map((worker) => {
      const check = service.value
        ? canAssign(worker, service.value, props.todays)
        : { ok: ['free', 'soon'].includes(worker.status.kind), reason: worker.status.label }
      return { worker, ...check }
    })
    .sort((a, b) => Number(b.ok) - Number(a.ok)),
)

const selectedWarning = computed(() => {
  const option = options.value.find((o) => o.worker.id === selectedId.value)
  return option && !option.ok ? `${option.worker.name} no está disponible: ${option.reason.toLowerCase()}.` : ''
})

async function submit() {
  error.value = ''
  if (!service.value) return (error.value = 'Elige el servicio.')
  if (isCustom.value && !custom.value.name.trim()) return (error.value = 'Escribe el nombre del servicio personalizado.')
  if (isCustom.value && !(Number(custom.value.price) > 0)) return (error.value = 'Escribe el precio del servicio personalizado.')
  if (!selectedId.value) return (error.value = 'Elige quién lo atiende.')
  if (clientPhone.value && !/^3\d{9}$/.test(clientPhone.value.replace(/\D/g, ''))) {
    return (error.value = 'El WhatsApp debe tener 10 dígitos y empezar por 3, o déjalo vacío.')
  }
  sending.value = true
  try {
    const a = await assignClient({
      workerId: selectedId.value,
      serviceId: isCustom.value ? null : serviceId.value,
      custom: isCustom.value ? custom.value : null,
      clientName: clientName.value,
      clientPhone: clientPhone.value,
    })
    done.value = `${a.workerName} atiende a ${a.clientName}: ${a.serviceName}.`
    serviceId.value = null
    custom.value = { name: '', price: '', durationMin: 30 }
    selectedId.value = null
    clientName.value = ''
    clientPhone.value = ''
    emit('assigned')
    setTimeout(() => (done.value = ''), 4000)
  } catch (e) {
    error.value = e.message
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <form class="h-fit space-y-4 rounded-lg border border-border bg-surface p-5 xl:sticky xl:top-6" novalidate @submit.prevent="submit">
    <h2 class="text-xl">Cliente en recepción</h2>

    <div>
      <label for="assign-service" class="field-label">Servicio</label>
      <select id="assign-service" v-model="serviceId" class="field" @change="error = ''">
        <option :value="null" disabled>Elige el servicio</option>
        <option :value="CUSTOM">Servicio personalizado…</option>
        <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }} · {{ formatDuration(s.durationMin) }} · {{ formatCOP(s.price) }}</option>
      </select>
    </div>

    <div v-if="isCustom" class="space-y-3 rounded-md bg-primary-soft p-3">
      <p class="text-sm text-primary-hover">Solo para este cliente: no se agrega al catálogo.</p>
      <div>
        <label for="custom-name" class="field-label">Nombre del servicio</label>
        <input id="custom-name" v-model="custom.name" class="field" placeholder="Corte de puntas" autocomplete="off" />
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="custom-price" class="field-label">Precio (COP)</label>
          <input id="custom-price" v-model="custom.price" class="field" type="number" min="0" step="1000" inputmode="numeric" />
        </div>
        <div>
          <label for="custom-duration" class="field-label">Duración</label>
          <select id="custom-duration" v-model.number="custom.durationMin" class="field">
            <option v-for="d in durations" :key="d" :value="d">{{ formatDuration(d) }}</option>
          </select>
        </div>
      </div>
    </div>

    <fieldset>
      <legend class="field-label">¿Quién lo atiende?</legend>
      <ul class="space-y-2">
        <li v-for="o in options" :key="o.worker.id">
          <label
            class="flex min-h-12 items-center justify-between gap-3 rounded-sm border px-3 py-2"
            :class="[
              selectedId === o.worker.id ? 'border-primary bg-primary-soft' : 'border-border',
              o.ok ? 'cursor-pointer' : 'cursor-not-allowed text-ink-soft',
            ]"
          >
            <span class="flex items-center gap-2">
              <input v-model="selectedId" type="radio" name="assign-worker" :value="o.worker.id" :disabled="!o.ok" class="size-5 accent-primary" />
              <span class="font-medium" :class="o.ok ? 'text-ink' : ''">{{ o.worker.name }}</span>
            </span>
            <span class="text-right text-sm" :class="o.ok ? 'font-medium text-success' : ''">{{ o.reason }}</span>
          </label>
        </li>
      </ul>
    </fieldset>

    <div class="grid grid-cols-2 gap-3">
      <div>
        <label for="assign-name" class="field-label">Nombre (opcional)</label>
        <input id="assign-name" v-model="clientName" class="field" autocomplete="off" />
      </div>
      <div>
        <label for="assign-phone" class="field-label">WhatsApp (opcional)</label>
        <input id="assign-phone" v-model="clientPhone" class="field" type="tel" inputmode="numeric" autocomplete="off" />
      </div>
    </div>

    <ErrorMessage :message="error || selectedWarning" />
    <p v-if="done" role="status" class="rounded-sm bg-success-bg p-3 font-medium text-success">{{ done }}</p>
    <AppButton type="submit" block :disabled="sending">{{ sending ? 'Asignando…' : 'Asignar' }}</AppButton>
  </form>
</template>

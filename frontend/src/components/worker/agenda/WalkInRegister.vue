<script setup>
// Two taps: choose the service and register a client who came without a booking.
import { PhPlusCircle } from '@phosphor-icons/vue'
import { onMounted, ref } from 'vue'
import { getWorkerServices, registerWalkIn } from '@/services/agendaService'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppModal from '@/components/ui/overlays/AppModal.vue'
import ErrorMessage from '@/components/ui/forms/ErrorMessage.vue'

const props = defineProps({ workerId: { type: Number, required: true } })
const emit = defineEmits(['registered'])

const open = ref(false)
const services = ref([])
const done = ref('')
const error = ref('')

onMounted(async () => {
  services.value = await getWorkerServices(props.workerId)
})

async function register(service) {
  try {
    await registerWalkIn({ workerId: props.workerId, serviceId: service.id })
    open.value = false
    done.value = `Registrado: ${service.name}`
    emit('registered')
    setTimeout(() => (done.value = ''), 3000)
  } catch (e) {
    error.value = e.message
  }
}
</script>

<template>
  <div class="space-y-2">
    <AppButton block @click="open = true">
      <PhPlusCircle :size="22" weight="fill" aria-hidden="true" /> Registrar cliente sin cita
    </AppButton>
    <p v-if="done" role="status" class="rounded-sm bg-success-bg p-3 text-center font-medium text-success">{{ done }}</p>

    <AppModal v-if="open" title="¿Qué servicio hiciste?" @close="open = false">
      <ErrorMessage :message="error" class="mb-3" />
      <ul class="space-y-2">
        <li v-for="service in services" :key="service.id">
          <button
            type="button"
            class="flex min-h-14 w-full items-center rounded-md border border-border px-4 text-left text-lg font-medium hover:border-primary hover:bg-primary-soft"
            @click="register(service)"
          >
            {{ service.name }}
          </button>
        </li>
      </ul>
    </AppModal>
  </div>
</template>

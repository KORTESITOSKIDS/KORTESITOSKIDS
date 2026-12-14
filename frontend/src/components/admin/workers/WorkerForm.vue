<script setup>
// Create or edit a worker: type, services and working hours.
import { reactive, ref } from 'vue'
import { saveWorker } from '@/services/workerService'
import { minToTime } from '@/lib/dateTime'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppModal from '@/components/ui/overlays/AppModal.vue'
import ErrorMessage from '@/components/ui/forms/ErrorMessage.vue'
import ImageUpload from '@/components/ui/forms/ImageUpload.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'

const props = defineProps({
  worker: { type: Object, default: null }, // null = new worker
  services: { type: Array, required: true },
})
const emit = defineEmits(['close', 'saved'])

const form = reactive({
  id: props.worker?.id ?? null,
  name: props.worker?.name ?? '',
  role: props.worker?.role ?? 'Peluquera',
  bio: props.worker?.bio ?? '',
  photo: props.worker?.photo ?? null,
  serviceIds: [...(props.worker?.serviceIds ?? [])],
  start: props.worker?.schedule.start ?? '09:00',
  end: props.worker?.schedule.end ?? '19:00',
  active: props.worker?.active ?? true,
})
const error = ref('')
const hours = Array.from({ length: 29 }, (_, i) => minToTime(360 + i * 30)) // 06:00 to 20:00

async function submit() {
  error.value = ''
  try {
    await saveWorker({ ...form })
    emit('saved')
  } catch (e) {
    error.value = e.message
  }
}
</script>

<template>
  <AppModal :title="worker ? 'Editar trabajador' : 'Nuevo trabajador'" @close="emit('close')">
    <form class="space-y-4" novalidate @submit.prevent="submit">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="wk-name" class="field-label">Nombre</label>
          <input id="wk-name" v-model="form.name" class="field" />
        </div>
        <div>
          <label for="wk-role" class="field-label">Tipo</label>
          <input id="wk-role" v-model="form.role" class="field" list="wk-roles" />
          <datalist id="wk-roles"><option value="Peluquera" /><option value="Barbero" /></datalist>
        </div>
      </div>
      <div>
        <label for="wk-bio" class="field-label">Descripción breve (se ve en "Nuestro equipo")</label>
        <textarea id="wk-bio" v-model="form.bio" class="field min-h-24 py-3" maxlength="160" rows="3" />
        <p class="mt-1 text-right text-xs text-ink-soft">{{ form.bio.length }}/160</p>
      </div>
      <ImageUpload
        v-model="form.photo"
        label="Foto (opcional)"
        hint="Publícala solo con autorización del trabajador. Sin foto se muestra su inicial."
      />
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="wk-start" class="field-label">Entrada</label>
          <select id="wk-start" v-model="form.start" class="field"><option v-for="h in hours" :key="h" :value="h">{{ h }}</option></select>
        </div>
        <div>
          <label for="wk-end" class="field-label">Salida</label>
          <select id="wk-end" v-model="form.end" class="field"><option v-for="h in hours" :key="h" :value="h">{{ h }}</option></select>
        </div>
      </div>
      <fieldset>
        <legend class="field-label">Servicios que hace</legend>
        <div class="grid grid-cols-2 gap-2">
          <label v-for="s in services" :key="s.id" class="flex min-h-12 items-center gap-2 rounded-sm border border-border px-3 text-sm">
            <input v-model="form.serviceIds" type="checkbox" :value="s.id" class="size-5 shrink-0 accent-primary" />
            {{ s.name }}
          </label>
        </div>
      </fieldset>
      <ToggleSwitch v-model="form.active" label="Activo (aparece en reservas)" />
      <ErrorMessage :message="error" />
      <AppButton type="submit" block>Guardar</AppButton>
    </form>
  </AppModal>
</template>

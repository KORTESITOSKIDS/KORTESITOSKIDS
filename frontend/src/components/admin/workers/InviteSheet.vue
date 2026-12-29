<script setup>
import { PhEnvelopeSimple, PhUser } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useWorkerStore } from '@/stores/worker'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { errorSummary, hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import PasswordField from '@/components/auth/shared/PasswordField.vue'

const ROLES = [
  { value: 'worker', label: 'Trabajador' },
  { value: 'admin', label: 'Administrador' },
]
const FIELD_NAMES = {
  name: 'el nombre',
  email: 'el correo',
  role: 'el rol',
  worker_type_id: 'el tipo',
  current_password: 'tu contraseña',
}
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

const open = defineModel('open', { type: Boolean, default: false })
const workerStore = useWorkerStore()
const { activeTypes, typesLoading, typesError } = storeToRefs(workerStore)
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const sending = ref(false)
const errors = ref({})
const draft = ref(emptyDraft())

const isAdmin = computed(() => draft.value.role === 'admin')
const typeOptions = computed(() => activeTypes.value.map((type) => ({ value: type.id, label: type.name })))

function emptyDraft() {
  return { name: '', email: '', role: 'worker', worker_type_id: null, current_password: '' }
}

function clear(...fields) {
  for (const field of fields) delete errors.value[field]
}

function loadTypes() {
  workerStore.loadTypes()
}

watch(open, (isOpen) => {
  if (!isOpen) return
  draft.value = emptyDraft()
  errors.value = {}
  loadTypes()
})

watch(typesError, (message) => {
  if (message && open.value) toast.error(message, { action: { label: 'Reintentar', onClick: loadTypes } })
})

function validate() {
  const { name, email, worker_type_id, current_password } = draft.value
  const found = {}

  if (!name.trim()) found.name = ['Escribe el nombre.']
  if (!email.trim()) found.email = ['Escribe el correo.']
  else if (!EMAIL_PATTERN.test(email.trim())) found.email = ['El correo no es válido.']
  if (isAdmin.value && !current_password) found.current_password = ['Escribe tu contraseña para invitar a un administrador.']
  if (!isAdmin.value && !worker_type_id) found.worker_type_id = ['Elige el tipo de trabajador.']

  return found
}

function payload() {
  const { name, email, role, worker_type_id, current_password } = draft.value
  const person = { name: name.trim(), email: email.trim(), role }

  return isAdmin.value ? { ...person, current_password } : { ...person, worker_type_id }
}

function report(found, message = errorSummary(found, FIELD_NAMES)) {
  return reportErrors(found, form.value, { message })
}

async function send() {
  if (sending.value) return

  errors.value = validate()
  if (hasErrors(errors.value)) return report(errors.value)

  sending.value = true
  try {
    toast.success(await workerStore.invite(payload()))
    open.value = false
  } catch (cause) {
    // A 409 is about the person behind the email: already invited or already on the team.
    errors.value = cause.fields ?? (cause.status === 409 ? { email: [cause.message] } : {})
    if (hasErrors(errors.value)) report(errors.value, cause.message)
    else toast.error(cause.message)
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Invitar al equipo" :can-close="!sending">
    <form id="invite-form" ref="form" class="space-y-4" :aria-busy="sending" novalidate @submit.prevent="send">
      <TextField
        id="invite-name"
        v-model="draft.name"
        label="Nombre"
        :icon="PhUser"
        :error="errors.name?.[0]"
        name="name"
        autocomplete="off"
        enterkeyhint="next"
        placeholder="Nombre y apellido"
        maxlength="255"
        @input="clear('name')"
      />

      <TextField
        id="invite-email"
        v-model="draft.email"
        label="Correo"
        type="email"
        inputmode="email"
        :icon="PhEnvelopeSimple"
        :error="errors.email?.[0]"
        name="email"
        autocomplete="off"
        autocapitalize="none"
        enterkeyhint="next"
        placeholder="correo@ejemplo.com"
        maxlength="255"
        @input="clear('email')"
      />

      <DropdownField
        id="invite-role"
        v-model="draft.role"
        label="Rol"
        :options="ROLES"
        :error="errors.role?.[0]"
        @update:model-value="clear('role', 'worker_type_id', 'current_password')"
      />

      <PasswordField
        v-if="isAdmin"
        id="invite-current_password"
        v-model="draft.current_password"
        label="Tu contraseña"
        name="current_password"
        autocomplete="current-password"
        hint="Te la pedimos para invitar a un administrador."
        :error="errors.current_password?.[0]"
        @update:model-value="clear('current_password')"
      />

      <div v-else-if="typesLoading" role="status">
        <span class="field-label">Tipo de trabajador</span>
        <div class="min-h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <span class="sr-only">Cargando los tipos de trabajador</span>
      </div>

      <DropdownField
        v-else
        id="invite-worker_type_id"
        v-model="draft.worker_type_id"
        label="Tipo de trabajador"
        placeholder="Elige el tipo"
        :options="typeOptions"
        :disabled="Boolean(typesError)"
        :error="errors.worker_type_id?.[0]"
        @update:model-value="clear('worker_type_id')"
      />
    </form>

    <template #footer>
      <AppButton block type="submit" form="invite-form" :disabled="sending" class="disabled:opacity-60">
        {{ sending ? 'Enviando…' : 'Enviar invitación' }}
      </AppButton>
    </template>
  </BottomSheet>
</template>

<script setup>
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useSessionStore } from '@/stores/session'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PasswordField from '@/components/auth/shared/PasswordField.vue'

const MIN_PASSWORD_LENGTH = 8
const MAX_PASSWORD_LENGTH = 64

const props = defineProps({
  formId: { type: String, default: null }, // set inside a sheet: its footer button submits this form
})

const emit = defineEmits(['state', 'saved'])

const session = useSessionStore()
const { user } = storeToRefs(session)
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const current = ref('')
const password = ref('')
const confirmation = ref('')
const saving = ref(false)
const fieldErrors = ref({})
const hasPassword = computed(() => user.value.has_password)
const inSheet = computed(() => props.formId !== null)
const dirty = computed(() => Boolean(current.value || password.value || confirmation.value))

watch([dirty, saving], ([isDirty, isSaving]) => emit('state', { dirty: isDirty, saving: isSaving }), { immediate: true })

function clearErrors(...fields) {
  fields.forEach((field) => delete fieldErrors.value[field])
}

function validate() {
  const found = {}

  if (hasPassword.value && !current.value) found.current_password = ['Escribe tu contraseña actual.']
  if (password.value.length < MIN_PASSWORD_LENGTH) {
    found.password = [`La contraseña debe tener al menos ${MIN_PASSWORD_LENGTH} caracteres.`]
  } else if (password.value.length > MAX_PASSWORD_LENGTH) {
    found.password = [`La contraseña no puede tener más de ${MAX_PASSWORD_LENGTH} caracteres.`]
  } else if (password.value !== confirmation.value) {
    found.password_confirmation = ['Las contraseñas no coinciden.']
  }

  return found
}

async function save() {
  if (saving.value) return

  fieldErrors.value = validate()
  if (hasErrors(fieldErrors.value)) return reportErrors(fieldErrors.value, form.value)

  saving.value = true
  try {
    const message = await session.changePassword({
      current_password: current.value,
      password: password.value,
      password_confirmation: confirmation.value,
    })
    current.value = password.value = confirmation.value = ''
    toast.success(message)
    emit('saved')
  } catch (cause) {
    fieldErrors.value = cause.fields ?? {}
    if (hasErrors(fieldErrors.value)) reportErrors(fieldErrors.value, form.value, { message: cause.message })
    else toast.error(cause.message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="space-y-6">
    <div class="space-y-1">
      <h2 v-if="!inSheet" class="text-xl text-ink">{{ hasPassword ? 'Cambiar contraseña' : 'Crear contraseña' }}</h2>
      <p class="text-ink-soft">
        {{
          hasPassword
            ? 'Al cambiarla, se cierra tu sesión en los otros dispositivos.'
            : 'Entraste con Google. Crea una contraseña para entrar también con tu correo.'
        }}
      </p>
    </div>

    <form :id="formId" ref="form" class="space-y-4" :aria-busy="saving" novalidate @submit.prevent="save">
      <input type="email" name="username" autocomplete="username" :value="user.email" hidden />

      <PasswordField
        v-if="hasPassword"
        id="account-current_password"
        v-model="current"
        label="Contraseña actual"
        name="current_password"
        autocomplete="current-password"
        placeholder="Tu contraseña de hoy"
        enterkeyhint="next"
        :error="fieldErrors.current_password?.[0]"
        @update:model-value="clearErrors('current_password')"
      />

      <PasswordField
        id="account-password"
        v-model="password"
        label="Contraseña nueva"
        autocomplete="new-password"
        placeholder="Crea una contraseña"
        hint="De 8 a 64 caracteres."
        enterkeyhint="next"
        :minlength="MIN_PASSWORD_LENGTH"
        :error="fieldErrors.password?.[0]"
        @update:model-value="clearErrors('password', 'password_confirmation')"
      />

      <PasswordField
        id="account-password_confirmation"
        v-model="confirmation"
        label="Repite la contraseña nueva"
        name="password_confirmation"
        autocomplete="new-password"
        placeholder="Repite la contraseña"
        enterkeyhint="go"
        :error="fieldErrors.password_confirmation?.[0]"
        @update:model-value="clearErrors('password_confirmation')"
      />

      <AppButton v-if="!inSheet" type="submit" :disabled="saving" class="w-full disabled:opacity-60 md:w-auto">
        {{ saving ? 'Guardando…' : hasPassword ? 'Cambiar contraseña' : 'Crear contraseña' }}
      </AppButton>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { usePasswordResetStore } from '@/stores/passwordReset'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PasswordField from '@/components/auth/shared/PasswordField.vue'

const MIN_PASSWORD_LENGTH = 8

const props = defineProps({
  token: { type: String, required: true },
  email: { type: String, required: true },
})

const passwordReset = usePasswordResetStore()
const { reportErrors } = useFormErrors()
const toast = useToast()
const router = useRouter()
const form = ref(null)
const password = ref('')
const confirmation = ref('')
const saving = ref(false)
const fieldErrors = ref({})

const newLink = { label: 'Pedir otro enlace', onClick: () => router.push({ name: 'forgot-password' }) }

function clearPasswordErrors() {
  delete fieldErrors.value.password
  delete fieldErrors.value.password_confirmation
}

function validate() {
  const found = {}

  if (password.value.length < MIN_PASSWORD_LENGTH) {
    found.password = [`La contraseña debe tener al menos ${MIN_PASSWORD_LENGTH} caracteres.`]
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
    const message = await passwordReset.resetPassword({
      token: props.token,
      email: props.email,
      password: password.value,
      password_confirmation: confirmation.value,
    })
    passwordReset.reset()
    toast.success(message)
    await router.replace({ name: 'login' })
  } catch (cause) {
    const { password: passwordError, password_confirmation: confirmationError } = cause.fields ?? {}
    // A 422 without password errors means the link is expired, used or incomplete.
    if (cause.status === 422 && !passwordError && !confirmationError) return toast.error(cause.message, { action: newLink })

    fieldErrors.value = cause.fields ?? {}
    if (hasErrors(fieldErrors.value)) reportErrors(fieldErrors.value, form.value, { message: cause.message })
    else toast.error(cause.message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <form ref="form" class="space-y-4" :aria-busy="saving" novalidate @submit.prevent="save">
    <input type="email" name="username" autocomplete="username" :value="email" hidden />

    <PasswordField
      id="reset-password"
      v-model="password"
      label="Contraseña nueva"
      autocomplete="new-password"
      placeholder="Crea una contraseña"
      hint="Mínimo 8 caracteres."
      enterkeyhint="next"
      :minlength="MIN_PASSWORD_LENGTH"
      :error="fieldErrors.password?.[0]"
      @update:model-value="clearPasswordErrors"
    />

    <PasswordField
      id="reset-password_confirmation"
      v-model="confirmation"
      label="Confirma tu contraseña"
      name="password_confirmation"
      autocomplete="new-password"
      placeholder="Repite la contraseña"
      enterkeyhint="go"
      :error="fieldErrors.password_confirmation?.[0]"
      @update:model-value="delete fieldErrors.password_confirmation"
    />

    <AppButton block type="submit" :disabled="saving" class="disabled:opacity-60">
      {{ saving ? 'Guardando…' : 'Guardar contraseña' }}
    </AppButton>
  </form>
</template>

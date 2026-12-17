<script setup>
import { PhEnvelopeSimple } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { ref } from 'vue'
import { useCountryStore } from '@/stores/country'
import { useSignUpStore } from '@/stores/signUp'
import { useFormErrors } from '@/composables/useFormErrors'
import { useGoogleIdentity } from '@/composables/useGoogleIdentity'
import { useToast } from '@/composables/useToast'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import GoogleSignInButton from '@/components/auth/shared/GoogleSignInButton.vue'
import PasswordField from '@/components/auth/shared/PasswordField.vue'

const MIN_PASSWORD_LENGTH = 8
const FIELDS = ['email', 'password', 'password_confirmation']

const emit = defineEmits(['next', 'login'])
const signUp = useSignUpStore()
const { draft, errors } = storeToRefs(signUp)
const countryStore = useCountryStore()
const { reportErrors } = useFormErrors()
const toast = useToast()
const { available: googleAvailable } = useGoogleIdentity()
const form = ref(null)
const checking = ref(false)
const connecting = ref(false)

function validate() {
  const { email, password, password_confirmation } = draft.value
  const found = {}

  if (!email.trim()) found.email = ['Escribe el correo.']
  else if (form.value.elements.namedItem('email').validity.typeMismatch) {
    found.email = ['Escribe un correo electrónico válido.']
  }
  if (password.length < MIN_PASSWORD_LENGTH) {
    found.password = [`La contraseña debe tener al menos ${MIN_PASSWORD_LENGTH} caracteres.`]
  } else if (password !== password_confirmation) {
    found.password_confirmation = ['Las contraseñas no coinciden.']
  }

  return found
}

// Countries load with the email check, so the next step opens ready.
async function next() {
  if (checking.value || connecting.value) return

  const found = validate()
  signUp.clearErrors(...FIELDS)
  if (hasErrors(found)) {
    signUp.addErrors(found)
    return reportErrors(found, form.value)
  }

  checking.value = true
  try {
    await Promise.all([signUp.checkEmail(), countryStore.load()])
    emit('next')
  } catch (cause) {
    if (!hasErrors(cause.fields)) return toast.error(cause.message)

    const action = cause.fields.email ? { label: 'Inicia sesión', onClick: () => emit('login') } : undefined
    reportErrors(cause.fields, form.value, { message: cause.message, action })
  } finally {
    checking.value = false
  }
}

// 409 means the account already exists: it has to log in instead.
async function continueWithGoogle(credential) {
  if (checking.value || connecting.value) return

  connecting.value = true
  try {
    await Promise.all([signUp.startWithGoogle(credential), countryStore.load()])
    emit('next')
  } catch (cause) {
    const login = { label: 'Inicia sesión', onClick: () => emit('login') }
    toast.error(cause.message, cause.status === 409 ? { action: login } : undefined)
  } finally {
    connecting.value = false
  }
}
</script>

<template>
  <div class="space-y-6">
    <div class="space-y-2">
      <h1 tabindex="-1" class="text-2xl text-ink outline-none lg:text-3xl">Crea tu cuenta</h1>
      <p class="text-ink-soft">Elige cómo quieres registrarte.</p>
    </div>

    <template v-if="googleAvailable">
      <GoogleSignInButton :busy="connecting" @credential="continueWithGoogle" />

      <div class="flex items-center gap-3 text-sm text-ink-soft" aria-hidden="true">
        <span class="flex-1 border-t border-border"></span>
        <span>o con tu correo</span>
        <span class="flex-1 border-t border-border"></span>
      </div>
    </template>

    <form ref="form" class="space-y-4" :aria-busy="checking" novalidate @submit.prevent="next">
      <TextField
        id="register-email"
        v-model="draft.email"
        label="Correo electrónico"
        :icon="PhEnvelopeSimple"
        :error="errors.email?.[0]"
        type="email"
        name="email"
        autocomplete="email"
        inputmode="email"
        enterkeyhint="next"
        placeholder="tucorreo@ejemplo.com"
        maxlength="255"
        required
        @input="signUp.clearErrors('email')"
      />

      <PasswordField
        id="register-password"
        v-model="draft.password"
        autocomplete="new-password"
        placeholder="Crea una contraseña"
        hint="Mínimo 8 caracteres."
        enterkeyhint="next"
        :minlength="MIN_PASSWORD_LENGTH"
        :error="errors.password?.[0]"
        @update:model-value="signUp.clearErrors('password', 'password_confirmation')"
      />

      <PasswordField
        id="register-password_confirmation"
        v-model="draft.password_confirmation"
        label="Confirma tu contraseña"
        name="password_confirmation"
        autocomplete="new-password"
        placeholder="Repite la contraseña"
        enterkeyhint="go"
        :error="errors.password_confirmation?.[0]"
        @update:model-value="signUp.clearErrors('password_confirmation')"
      />

      <AppButton block type="submit" :disabled="checking" class="disabled:opacity-60">
        {{ checking ? 'Revisando…' : 'Siguiente' }}
      </AppButton>
    </form>
  </div>
</template>

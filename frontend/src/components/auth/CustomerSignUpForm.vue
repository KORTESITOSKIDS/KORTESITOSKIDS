<script setup>
import { ref } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import GoogleSignInButton from '@/components/auth/GoogleSignInButton.vue'
import PasswordField from '@/components/auth/PasswordField.vue'

const emit = defineEmits(['submit', 'google'])
const name = ref('')
const email = ref('')
const phone = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const terms = ref(false)
const phoneError = ref('')
const passwordError = ref('')

function submit(event) {
  const normalizedPhone = phone.value.replace(/[\s-]/g, '')
  phoneError.value = /^\+[1-9]\d{7,14}$/.test(normalizedPhone)
    ? ''
    : 'Escribe tu WhatsApp con el código de país.'
  passwordError.value = password.value === passwordConfirmation.value
    ? ''
    : 'Las contraseñas no coinciden.'

  if (phoneError.value || passwordError.value) {
    const firstInvalidField = phoneError.value ? 'phone' : 'password_confirmation'
    event.currentTarget.elements.namedItem(firstInvalidField)?.focus()
    return
  }

  emit('submit', {
    name: name.value,
    email: email.value,
    phone: normalizedPhone,
    password: password.value,
    password_confirmation: passwordConfirmation.value,
    terms: terms.value,
  })
}

function registerWithGoogle(credential) {
  if (terms.value) emit('google', { credential, terms: true })
}
</script>

<template>
  <div class="space-y-5">
    <form class="space-y-4" @submit.prevent="submit">
      <div>
        <label for="register-name" class="field-label">Nombre completo</label>
        <input
          id="register-name"
          v-model.trim="name"
          class="field min-h-13 focus:border-primary"
          name="name"
          autocomplete="name"
          maxlength="255"
          required
        />
      </div>

      <div>
        <label for="register-phone" class="field-label">WhatsApp</label>
        <input
          id="register-phone"
          v-model.trim="phone"
          class="field min-h-13 focus:border-primary"
          type="tel"
          name="phone"
          autocomplete="tel"
          placeholder="+57 300 123 4567"
          :aria-invalid="phoneError ? 'true' : undefined"
          :aria-describedby="phoneError ? 'register-phone-error' : 'register-phone-hint'"
          required
          @input="phoneError = ''"
        />
        <p id="register-phone-hint" class="mt-1 text-sm text-ink-soft">Incluye el código de país.</p>
        <ErrorMessage id="register-phone-error" :message="phoneError" class="mt-2" />
      </div>

      <div>
        <label for="register-email" class="field-label">Correo electrónico</label>
        <input
          id="register-email"
          v-model.trim="email"
          class="field min-h-13 focus:border-primary"
          type="email"
          name="email"
          autocomplete="email"
          maxlength="255"
          required
        />
      </div>

      <div>
        <PasswordField
          id="register-password"
          v-model="password"
          autocomplete="new-password"
          :minlength="8"
          description-id="register-password-hint"
          @update:model-value="passwordError = ''"
        />
        <p id="register-password-hint" class="mt-1 text-sm text-ink-soft">Mínimo 8 caracteres.</p>
      </div>

      <div>
        <PasswordField
          id="register-password-confirmation"
          v-model="passwordConfirmation"
          label="Confirma tu contraseña"
          name="password_confirmation"
          autocomplete="new-password"
          :error="passwordError"
          @update:model-value="passwordError = ''"
        />
        <ErrorMessage id="register-password-confirmation-error" :message="passwordError" class="mt-2" />
      </div>

      <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-sm bg-bg px-3 py-2 text-sm text-ink">
        <input v-model="terms" type="checkbox" name="terms" class="size-5 shrink-0 accent-primary" required />
        <span>Autorizo el tratamiento de mis datos personales para gestionar mi cuenta en Kortesitos Kids.</span>
      </label>

      <AppButton block type="submit">Crear cuenta</AppButton>
    </form>

    <div class="flex items-center gap-3 text-sm text-ink-soft" aria-hidden="true">
      <span class="flex-1 border-t border-border"></span>
      <span>o</span>
      <span class="flex-1 border-t border-border"></span>
    </div>
    <GoogleSignInButton v-if="terms" @credential="registerWithGoogle" />
    <p v-else class="text-center text-sm text-ink-soft">
      Acepta la autorización de datos para continuar con Google.
    </p>
  </div>
</template>

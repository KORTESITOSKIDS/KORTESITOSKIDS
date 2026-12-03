<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useSessionStore } from '@/stores/session'
import AppButton from '@/components/ui/AppButton.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PasswordField from '@/components/auth/PasswordField.vue'
import GoogleSignInButton from '@/components/auth/GoogleSignInButton.vue'

const session = useSessionStore()
const route = useRoute()
const router = useRouter()
const email = ref('')
const password = ref('')
const submitting = ref(false)
const error = ref('')
const fieldErrors = ref({})

function destination() {
  if (session.isAdmin) return { name: 'admin-summary' }
  if (session.isWorker) return { name: 'worker-agenda' }

  const returnTo = route.query.returnTo
  if (typeof returnTo === 'string' && returnTo.startsWith('/') && !returnTo.startsWith('//')) {
    const target = router.resolve(returnTo)
    if (target.name && !target.meta.role && target.name !== 'login' && target.name !== 'not-found') {
      return { name: target.name, params: target.params, query: target.query, hash: target.hash }
    }
  }

  return { name: 'home' }
}

async function signIn(event) {
  if (submitting.value) return

  error.value = ''
  const address = email.value.trim()
  const fields = event.currentTarget.elements
  const emailInput = fields.namedItem('email')
  const errors = {}

  if (!address) {
    errors.email = ['Escribe el correo.']
  } else if (emailInput.validity.typeMismatch) {
    errors.email = ['Escribe un correo electrónico válido.']
  }
  if (!password.value.trim()) {
    errors.password = ['Escribe la contraseña.']
  }

  fieldErrors.value = errors
  if (errors.email || errors.password) {
    const firstInvalidInput = errors.email ? emailInput : fields.namedItem('password')
    firstInvalidInput.focus()
    return
  }

  submitting.value = true
  try {
    await session.login(address, password.value)
    await router.replace(destination())
  } catch (cause) {
    fieldErrors.value = cause.fields ?? {}
    if (!Object.keys(fieldErrors.value).length) error.value = cause.message
  } finally {
    submitting.value = false
  }
}

function showGoogleUnavailable() {
  fieldErrors.value = {}
  error.value = 'El acceso con Google aún no está conectado al servidor.'
}
</script>

<template>
  <div class="space-y-5">
    <form class="space-y-4" :aria-busy="submitting" novalidate @submit.prevent="signIn">
      <div>
        <label for="login-email" class="field-label">Correo electrónico</label>
        <input
          id="login-email"
          v-model="email"
          class="field min-h-13 focus:border-primary"
          :aria-invalid="fieldErrors.email?.length ? 'true' : undefined"
          :aria-describedby="fieldErrors.email?.length ? 'login-email-error' : undefined"
          type="email"
          name="email"
          autocomplete="username"
          required
          @input="delete fieldErrors.email"
        />
        <ErrorMessage id="login-email-error" :message="fieldErrors.email?.[0]" class="mt-2" />
      </div>

      <div>
        <PasswordField
          id="login-password"
          v-model="password"
          autocomplete="current-password"
          :error="fieldErrors.password?.[0]"
          @update:model-value="delete fieldErrors.password"
        />
        <ErrorMessage id="login-password-error" :message="fieldErrors.password?.[0]" class="mt-2" />
      </div>

      <ErrorMessage :message="error || session.restoreError" />

      <AppButton block type="submit" :disabled="submitting" class="disabled:opacity-60">
        {{ submitting ? 'Entrando…' : 'Iniciar sesión' }}
      </AppButton>
    </form>

    <div class="flex items-center gap-3 text-sm text-ink-soft" aria-hidden="true">
      <span class="flex-1 border-t border-border"></span>
      <span>o</span>
      <span class="flex-1 border-t border-border"></span>
    </div>

    <GoogleSignInButton @credential="showGoogleUnavailable" />
  </div>
</template>

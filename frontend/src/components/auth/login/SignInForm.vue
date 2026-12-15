<script setup>
import { PhEnvelopeSimple } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useSessionStore } from '@/stores/session'
import { useFormErrors } from '@/composables/useFormErrors'
import { useGoogleIdentity } from '@/composables/useGoogleIdentity'
import { useLoadingScreen } from '@/composables/useLoadingScreen'
import { useToast } from '@/composables/useToast'
import { routeAfterAuth } from '@/lib/authRedirect'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import PasswordField from '@/components/auth/shared/PasswordField.vue'
import GoogleSignInButton from '@/components/auth/shared/GoogleSignInButton.vue'

const session = useSessionStore()
const { restoreError } = storeToRefs(session)
const { reportErrors } = useFormErrors()
const toast = useToast()
const loadingScreen = useLoadingScreen()
const { available: googleAvailable } = useGoogleIdentity()
const route = useRoute()
const router = useRouter()
const form = ref(null)
const email = ref('')
const password = ref('')
const submitting = ref(false)
const connecting = ref(false)
const fieldErrors = ref({})

watch(restoreError, (message) => message && toast.error(message), { immediate: true })

function validate() {
  const found = {}

  if (!email.value.trim()) found.email = ['Escribe el correo.']
  else if (form.value.elements.namedItem('email').validity.typeMismatch) {
    found.email = ['Escribe un correo electrónico válido.']
  }
  if (!password.value.trim()) found.password = ['Escribe la contraseña.']

  return found
}

async function signIn() {
  if (submitting.value || connecting.value) return

  fieldErrors.value = validate()
  if (hasErrors(fieldErrors.value)) return reportErrors(fieldErrors.value, form.value)

  submitting.value = true
  try {
    const { message, needsVerification } = await session.login(email.value.trim(), password.value)
    toast.success(message)
    if (needsVerification) {
      await router.replace({ name: 'verify-email', query: route.query })
    } else {
      await loadingScreen.withRole(session.user, () =>
        router.replace(routeAfterAuth(session.user, route.query.returnTo, router)),
      )
    }
  } catch (cause) {
    fieldErrors.value = cause.fields ?? {}
    if (hasErrors(fieldErrors.value)) reportErrors(fieldErrors.value, form.value, { message: cause.message })
    else toast.error(cause.message)
  } finally {
    submitting.value = false
  }
}

// Only existing accounts get in; 404 means the person has to register first.
async function signInWithGoogle(credential) {
  if (submitting.value || connecting.value) return

  connecting.value = true
  try {
    const { message } = await session.loginWithGoogle(credential)
    toast.success(message)
    await loadingScreen.withRole(session.user, () =>
      router.replace(routeAfterAuth(session.user, route.query.returnTo, router)),
    )
  } catch (cause) {
    const register = { label: 'Regístrate', onClick: () => router.push({ name: 'register', query: route.query }) }
    toast.error(cause.message, cause.status === 404 ? { action: register } : undefined)
  } finally {
    connecting.value = false
  }
}
</script>

<template>
  <div class="space-y-5">
    <form ref="form" class="space-y-4" :aria-busy="submitting" novalidate @submit.prevent="signIn">
      <TextField
        id="login-email"
        v-model="email"
        label="Correo electrónico"
        :icon="PhEnvelopeSimple"
        :error="fieldErrors.email?.[0]"
        type="email"
        name="email"
        autocomplete="username"
        inputmode="email"
        enterkeyhint="next"
        placeholder="tucorreo@ejemplo.com"
        required
        @input="delete fieldErrors.email"
      />

      <PasswordField
        id="login-password"
        v-model="password"
        autocomplete="current-password"
        placeholder="Escribe tu contraseña"
        enterkeyhint="go"
        :error="fieldErrors.password?.[0]"
        @update:model-value="delete fieldErrors.password"
      />

      <p class="-mt-2 text-end text-sm">
        <RouterLink
          :to="{ name: 'forgot-password' }"
          class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline"
        >
          ¿Olvidaste tu contraseña?
        </RouterLink>
      </p>

      <AppButton block type="submit" :disabled="submitting" class="disabled:opacity-60">
        {{ submitting ? 'Entrando…' : 'Iniciar sesión' }}
      </AppButton>
    </form>

    <template v-if="googleAvailable">
      <div class="flex items-center gap-3 text-sm text-ink-soft" aria-hidden="true">
        <span class="flex-1 border-t border-border"></span>
        <span>o</span>
        <span class="flex-1 border-t border-border"></span>
      </div>

      <GoogleSignInButton :busy="connecting" @credential="signInWithGoogle" />
    </template>
  </div>
</template>

<script setup>
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useCountryStore } from '@/stores/country'
import { useSessionStore } from '@/stores/session'
import { useToast } from '@/composables/useToast'
import { routeAfterAuth } from '@/lib/authRedirect'
import { digitsHint, fitsCountry } from '@/lib/phone'
import AppButton from '@/components/ui/AppButton.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PhoneField from '@/components/ui/PhoneField.vue'
import GoogleSignInButton from '@/components/auth/GoogleSignInButton.vue'
import PasswordField from '@/components/auth/PasswordField.vue'

const session = useSessionStore()
const countryStore = useCountryStore()
const { countries, loading: countriesLoading, error: countriesError, defaultCountry } = storeToRefs(countryStore)
const toast = useToast()
const route = useRoute()
const router = useRouter()
const form = ref({
  name: '',
  phone_country_id: null,
  phone: '',
  email: '',
  password: '',
  password_confirmation: '',
  terms: false,
})
const submitting = ref(false)
const error = ref('')
const fieldErrors = ref({})
const phoneError = computed(() => fieldErrors.value.phone_country_id?.[0] ?? fieldErrors.value.phone?.[0] ?? '')

countryStore.load()
watch(
  defaultCountry,
  (country) => {
    form.value.phone_country_id ??= country?.id ?? null
  },
  { immediate: true },
)

function clearPhoneErrors() {
  delete fieldErrors.value.phone_country_id
  delete fieldErrors.value.phone
}

function validate(fields) {
  const { name, phone_country_id, phone, email, password, password_confirmation, terms } = form.value
  const country = countries.value.find((item) => item.id === phone_country_id)
  const errors = {}

  if (!name.trim()) errors.name = ['Escribe el nombre.']
  if (!country) errors.phone_country_id = ['Elige el país del WhatsApp.']
  else if (!fitsCountry(phone, country)) errors.phone = [digitsHint(country)]
  if (!email.trim()) errors.email = ['Escribe el correo.']
  else if (fields.namedItem('email').validity.typeMismatch) errors.email = ['Escribe un correo electrónico válido.']
  if (password.length < 8) errors.password = ['La contraseña debe tener al menos 8 caracteres.']
  if (password !== password_confirmation) errors.password_confirmation = ['Las contraseñas no coinciden.']
  if (!terms) errors.terms = ['Debes aceptar la autorización de tratamiento de datos.']

  return errors
}

async function submit(event) {
  if (submitting.value) return

  const fields = event.currentTarget.elements
  error.value = ''
  fieldErrors.value = validate(fields)

  const firstInvalid = Object.keys(fieldErrors.value)[0]
  if (firstInvalid) {
    fields.namedItem(firstInvalid)?.focus()
    return
  }

  submitting.value = true
  try {
    const { message, needsVerification } = await session.register({ ...form.value })
    toast.success(message)
    await router.replace(
      needsVerification
        ? { name: 'verify-email', query: route.query }
        : routeAfterAuth(session.user, route.query.returnTo, router),
    )
  } catch (cause) {
    fieldErrors.value = cause.fields ?? {}
    if (!Object.keys(fieldErrors.value).length) error.value = cause.message
  } finally {
    submitting.value = false
  }
}

function showGoogleUnavailable() {
  fieldErrors.value = {}
  error.value = 'El registro con Google aún no está disponible.'
}

const inputAttrs = (field) => ({
  'aria-invalid': fieldErrors.value[field]?.length ? 'true' : undefined,
  'aria-describedby': fieldErrors.value[field]?.length ? `register-${field}-error` : undefined,
})
</script>

<template>
  <div class="space-y-5">
    <form class="space-y-4" :aria-busy="submitting" novalidate @submit.prevent="submit">
      <div>
        <label for="register-name" class="field-label">Nombre completo</label>
        <input
          id="register-name"
          v-model="form.name"
          v-bind="inputAttrs('name')"
          class="field min-h-13 focus:border-primary"
          name="name"
          autocomplete="name"
          maxlength="255"
          required
          @input="delete fieldErrors.name"
        />
        <ErrorMessage id="register-name-error" :message="fieldErrors.name?.[0]" class="mt-2" />
      </div>

      <div>
        <PhoneField
          id="register-phone"
          v-model:country-id="form.phone_country_id"
          v-model:number="form.phone"
          :countries="countries"
          :loading="countriesLoading"
          :load-error="countriesError"
          :error="phoneError"
          @update:country-id="clearPhoneErrors"
          @update:number="clearPhoneErrors"
          @retry="countryStore.load()"
        />
        <ErrorMessage id="register-phone-error" :message="phoneError" class="mt-2" />
      </div>

      <div>
        <label for="register-email" class="field-label">Correo electrónico</label>
        <input
          id="register-email"
          v-model="form.email"
          v-bind="inputAttrs('email')"
          class="field min-h-13 focus:border-primary"
          type="email"
          name="email"
          autocomplete="email"
          maxlength="255"
          required
          @input="delete fieldErrors.email"
        />
        <ErrorMessage id="register-email-error" :message="fieldErrors.email?.[0]" class="mt-2" />
      </div>

      <div>
        <PasswordField
          id="register-password"
          v-model="form.password"
          autocomplete="new-password"
          :minlength="8"
          :error="fieldErrors.password?.[0]"
          @update:model-value="delete fieldErrors.password"
        />
        <p v-if="!fieldErrors.password" class="mt-1 text-sm text-ink-soft">Mínimo 8 caracteres.</p>
        <ErrorMessage id="register-password-error" :message="fieldErrors.password?.[0]" class="mt-2" />
      </div>

      <div>
        <PasswordField
          id="register-password_confirmation"
          v-model="form.password_confirmation"
          label="Confirma tu contraseña"
          name="password_confirmation"
          autocomplete="new-password"
          :error="fieldErrors.password_confirmation?.[0]"
          @update:model-value="delete fieldErrors.password_confirmation"
        />
        <ErrorMessage
          id="register-password_confirmation-error"
          :message="fieldErrors.password_confirmation?.[0]"
          class="mt-2"
        />
      </div>

      <div>
        <label class="flex min-h-12 cursor-pointer items-start gap-3 rounded-sm bg-surface px-3 py-3 text-sm text-ink">
          <input
            v-model="form.terms"
            v-bind="inputAttrs('terms')"
            type="checkbox"
            name="terms"
            class="mt-0.5 size-5 shrink-0 accent-primary"
            @change="delete fieldErrors.terms"
          />
          <span>
            Autorizo el tratamiento de mis datos personales según la
            <RouterLink
              :to="{ name: 'privacy' }"
              target="_blank"
              class="font-bold text-primary-hover underline"
            >política de tratamiento de datos</RouterLink>.
          </span>
        </label>
        <ErrorMessage id="register-terms-error" :message="fieldErrors.terms?.[0]" class="mt-2" />
      </div>

      <ErrorMessage :message="error" />

      <AppButton block type="submit" :disabled="submitting" class="disabled:opacity-60">
        {{ submitting ? 'Creando tu cuenta…' : 'Crear cuenta' }}
      </AppButton>
    </form>

    <div class="flex items-center gap-3 text-sm text-ink-soft" aria-hidden="true">
      <span class="flex-1 border-t border-border"></span>
      <span>o</span>
      <span class="flex-1 border-t border-border"></span>
    </div>

    <GoogleSignInButton v-if="form.terms" @credential="showGoogleUnavailable" />
    <p v-else class="text-center text-sm text-ink-soft">
      Acepta la autorización de datos para continuar con Google.
    </p>
  </div>
</template>

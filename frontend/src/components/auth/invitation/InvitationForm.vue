<script setup>
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useCountryStore } from '@/stores/country'
import { useSessionStore } from '@/stores/session'
import { useFormErrors } from '@/composables/useFormErrors'
import { useLoadingScreen } from '@/composables/useLoadingScreen'
import { useToast } from '@/composables/useToast'
import { homeRoute } from '@/lib/authRedirect'
import { hasErrors } from '@/lib/formErrors'
import { digitsHint, fitsCountry } from '@/lib/phone'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PhoneField from '@/components/ui/forms/PhoneField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import PasswordField from '@/components/auth/shared/PasswordField.vue'
import PrivacyPolicyContent from '@/components/auth/shared/PrivacyPolicyContent.vue'

const MIN_PASSWORD_LENGTH = 8
const MAX_PASSWORD_LENGTH = 64

const props = defineProps({
  code: { type: String, required: true },
  invitation: { type: Object, required: true },
})

const session = useSessionStore()
const countryStore = useCountryStore()
const { countries, loading: countriesLoading, error: countriesError, defaultCountry } = storeToRefs(countryStore)
const { reportErrors } = useFormErrors()
const loadingScreen = useLoadingScreen()
const toast = useToast()
const router = useRouter()
const form = ref(null)
const accepting = ref(false)
const policyOpen = ref(false)
const errors = ref({})
const draft = ref({ phone_country_id: null, phone: '', password: '', password_confirmation: '', terms: false })

const phoneError = computed(() => errors.value.phone_country_id?.[0] ?? errors.value.phone?.[0] ?? '')
const submitLabel = computed(() => (props.invitation.client_account ? 'Aceptar la invitación' : 'Crear mi cuenta'))
const loginAction = { label: 'Iniciar sesión', onClick: () => router.push({ name: 'login' }) }

if (props.invitation.needs_phone) countryStore.load()

watch(
  defaultCountry,
  (country) => {
    draft.value.phone_country_id ??= country?.id ?? null
  },
  { immediate: true },
)

watch(
  countriesError,
  (message) => {
    if (message && props.invitation.needs_phone) {
      toast.error(message, { action: { label: 'Reintentar', onClick: () => countryStore.load() } })
    }
  },
  { immediate: true },
)

function clear(...fields) {
  for (const field of fields) delete errors.value[field]
}

function validate() {
  const { phone_country_id, phone, password, password_confirmation, terms } = draft.value
  const found = {}

  if (props.invitation.needs_phone) {
    const country = countries.value.find((item) => item.id === phone_country_id)
    if (!country) found.phone_country_id = ['Elige el país del WhatsApp.']
    else if (!phone) found.phone = ['Escribe tu WhatsApp.']
    else if (!fitsCountry(phone, country)) found.phone = [digitsHint(country)]
  }

  if (props.invitation.needs_password) {
    if (password.length < MIN_PASSWORD_LENGTH) found.password = [`La contraseña debe tener al menos ${MIN_PASSWORD_LENGTH} caracteres.`]
    else if (password.length > MAX_PASSWORD_LENGTH) found.password = [`La contraseña no puede tener más de ${MAX_PASSWORD_LENGTH} caracteres.`]
    else if (password !== password_confirmation) found.password_confirmation = ['Las contraseñas no coinciden.']
  }

  if (!terms) found.terms = ['Debes aceptar la autorización para unirte al equipo.']

  return found
}

function payload() {
  const { phone_country_id, phone, password, password_confirmation, terms } = draft.value

  return {
    code: props.code,
    terms,
    ...(props.invitation.needs_phone ? { phone_country_id, phone } : {}),
    ...(props.invitation.needs_password ? { password, password_confirmation } : {}),
  }
}

async function accept() {
  if (accepting.value) return

  errors.value = validate()
  if (hasErrors(errors.value)) return reportErrors(errors.value, form.value)

  accepting.value = true
  try {
    const message = await session.acceptInvitation(payload())
    toast.success(message)
    await loadingScreen.withRole(session.user, () => router.replace(homeRoute(session.user)))
  } catch (cause) {
    errors.value = cause.fields ?? {}
    if (hasErrors(errors.value)) return reportErrors(errors.value, form.value, { message: cause.message })
    // A 422 without fields means the link expired or was already used.
    toast.error(cause.message, cause.status === 422 ? { action: loginAction } : undefined)
  } finally {
    accepting.value = false
  }
}
</script>

<template>
  <form ref="form" class="space-y-4" :aria-busy="accepting" novalidate @submit.prevent="accept">
    <input type="email" name="username" autocomplete="username" :value="invitation.email" hidden />

    <PhoneField
      v-if="invitation.needs_phone"
      id="invitation-phone"
      v-model:country-id="draft.phone_country_id"
      v-model:number="draft.phone"
      :countries="countries"
      :loading="countriesLoading"
      :load-error="countriesError"
      :error="phoneError"
      @update:country-id="clear('phone_country_id', 'phone')"
      @update:number="clear('phone')"
      @retry="countryStore.load()"
    />

    <template v-if="invitation.needs_password">
      <PasswordField
        id="invitation-password"
        v-model="draft.password"
        label="Contraseña"
        autocomplete="new-password"
        placeholder="Crea una contraseña"
        hint="De 8 a 64 caracteres."
        enterkeyhint="next"
        :minlength="MIN_PASSWORD_LENGTH"
        :error="errors.password?.[0]"
        @update:model-value="clear('password', 'password_confirmation')"
      />

      <PasswordField
        id="invitation-password_confirmation"
        v-model="draft.password_confirmation"
        label="Confirma tu contraseña"
        name="password_confirmation"
        autocomplete="new-password"
        placeholder="Repite la contraseña"
        enterkeyhint="done"
        :error="errors.password_confirmation?.[0]"
        @update:model-value="clear('password_confirmation')"
      />
    </template>

    <div
      class="flex items-start gap-3 rounded-sm border bg-surface px-3 py-3 text-sm text-ink"
      :class="errors.terms ? 'border-error' : 'border-transparent'"
    >
      <input
        id="invitation-terms"
        v-model="draft.terms"
        type="checkbox"
        name="terms"
        :aria-invalid="errors.terms ? 'true' : undefined"
        :aria-describedby="errors.terms ? 'invitation-terms-error' : undefined"
        class="mt-0.5 size-5 shrink-0 cursor-pointer accent-primary"
        @change="clear('terms')"
      />
      <label for="invitation-terms" class="cursor-pointer">
        Autorizo el tratamiento de mis datos personales según la
        <button type="button" class="font-bold text-primary-hover underline" @click.prevent="policyOpen = true">
          política de tratamiento de datos</button>.
      </label>
      <span v-if="errors.terms" id="invitation-terms-error" class="sr-only">{{ errors.terms[0] }}</span>
    </div>

    <AppButton block type="submit" :disabled="accepting" class="disabled:opacity-60">
      {{ accepting ? 'Entrando…' : submitLabel }}
    </AppButton>
  </form>

  <BottomSheet v-model:open="policyOpen" title="Política de tratamiento de datos">
    <PrivacyPolicyContent heading-tag="h3" />
    <template #footer>
      <AppButton block @click="policyOpen = false">Entendido</AppButton>
    </template>
  </BottomSheet>
</template>

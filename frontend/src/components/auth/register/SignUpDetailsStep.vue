<script setup>
import { PhGoogleLogo, PhUser } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useCountryStore } from '@/stores/country'
import { useSignUpStore } from '@/stores/signUp'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { hasErrors } from '@/lib/formErrors'
import { digitsHint, fitsCountry } from '@/lib/phone'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PhoneField from '@/components/ui/forms/PhoneField.vue'
import TextField from '@/components/ui/forms/TextField.vue'

const FIELDS = ['name', 'phone_country_id', 'phone']

const emit = defineEmits(['next', 'back'])
const signUp = useSignUpStore()
const { draft, errors, google } = storeToRefs(signUp)
const countryStore = useCountryStore()
const { countries, loading, error: loadError, defaultCountry } = storeToRefs(countryStore)
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const phoneError = computed(() => errors.value.phone_country_id?.[0] ?? errors.value.phone?.[0] ?? '')

countryStore.load()

watch(
  defaultCountry,
  (country) => {
    draft.value.phone_country_id ??= country?.id ?? null
  },
  { immediate: true },
)

watch(
  loadError,
  (message) => {
    if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => countryStore.load() } })
  },
  { immediate: true },
)

function validate() {
  const { name, phone_country_id, phone } = draft.value
  const country = countries.value.find((item) => item.id === phone_country_id)
  const found = {}

  if (!name.trim()) found.name = ['Escribe tu nombre.']
  if (!country) found.phone_country_id = ['Elige el país del WhatsApp.']
  else if (!phone) found.phone = ['Escribe tu WhatsApp.']
  else if (!fitsCountry(phone, country)) found.phone = [digitsHint(country)]

  return found
}

function next() {
  const found = validate()
  signUp.clearErrors(...FIELDS)
  if (hasErrors(found)) {
    signUp.addErrors(found)
    return reportErrors(found, form.value)
  }

  emit('next')
}
</script>

<template>
  <div class="space-y-6">
    <div class="space-y-2">
      <h1 tabindex="-1" class="text-2xl text-ink outline-none lg:text-3xl">Tus datos</h1>
      <p class="text-ink-soft">Los usamos para confirmar tus citas por WhatsApp.</p>
    </div>

    <p v-if="google" class="flex items-center gap-3 rounded-md bg-surface px-4 py-3 text-sm text-ink">
      <PhGoogleLogo :size="20" weight="bold" class="shrink-0 text-primary" aria-hidden="true" />
      <span class="min-w-0 break-all">Conectado con Google: <strong>{{ google.email }}</strong></span>
    </p>

    <form ref="form" class="space-y-4" novalidate @submit.prevent="next">
      <TextField
        id="register-name"
        v-model="draft.name"
        label="Nombre completo"
        :icon="PhUser"
        :error="errors.name?.[0]"
        name="name"
        autocomplete="name"
        enterkeyhint="next"
        placeholder="Nombre y apellido"
        maxlength="255"
        required
        @input="signUp.clearErrors('name')"
      />

      <PhoneField
        id="register-phone"
        v-model:country-id="draft.phone_country_id"
        v-model:number="draft.phone"
        :countries="countries"
        :loading="loading"
        :load-error="loadError"
        :error="phoneError"
        @update:country-id="signUp.clearErrors('phone_country_id', 'phone')"
        @update:number="signUp.clearErrors('phone')"
        @retry="countryStore.load()"
      />

      <div class="grid grid-cols-[auto_1fr] gap-3 pt-2">
        <AppButton variant="secondary" @click="emit('back')">Atrás</AppButton>
        <AppButton type="submit">Siguiente</AppButton>
      </div>
    </form>
  </div>
</template>

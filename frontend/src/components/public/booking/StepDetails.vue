<script setup>
// Without an account the client leaves name, WhatsApp and email, and accepts the data policy.
import { PhEnvelopeSimple, PhUser } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useBookingStore } from '@/stores/booking'
import { useCountryStore } from '@/stores/country'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { hasErrors } from '@/lib/formErrors'
import { digitsHint, fitsCountry } from '@/lib/phone'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PhoneField from '@/components/ui/forms/PhoneField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import BookingConsent from '@/components/public/booking/BookingConsent.vue'

const FIELDS = ['name', 'email', 'phone_country_id', 'phone', 'terms']
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/

const booking = useBookingStore()
const { draft } = storeToRefs(booking)
const countryStore = useCountryStore()
const { countries, loading, error: loadError, defaultCountry } = storeToRefs(countryStore)
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const errors = ref({})
const sending = ref(false)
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

function clearErrors(...fields) {
  errors.value = Object.fromEntries(Object.entries(errors.value).filter(([field]) => !fields.includes(field)))
}

function validate() {
  const { name, email, phone_country_id, phone, terms } = draft.value
  const country = countries.value.find((item) => item.id === phone_country_id)
  const found = {}

  if (!name.trim()) found.name = ['Escribe tu nombre.']
  if (!country) found.phone_country_id = ['Elige el país del WhatsApp.']
  else if (!phone) found.phone = ['Escribe tu WhatsApp.']
  else if (!fitsCountry(phone, country)) found.phone = [digitsHint(country)]
  if (!email.trim()) found.email = ['Escribe tu correo.']
  else if (!EMAIL.test(email.trim())) found.email = ['Escribe un correo válido, por ejemplo maria@gmail.com.']
  if (!terms) found.terms = ['Debes aceptar la autorización de tratamiento de datos.']

  return found
}

async function submit() {
  if (sending.value) return

  errors.value = validate()
  if (hasErrors(errors.value)) return reportErrors(errors.value, form.value)

  sending.value = true
  try {
    toast.success(await booking.confirm())
  } catch (cause) {
    if (booking.recover(cause)) return toast.error(cause.message)

    errors.value = Object.fromEntries(Object.entries(cause.fields ?? {}).filter(([field]) => FIELDS.includes(field)))
    if (hasErrors(errors.value)) reportErrors(errors.value, form.value, { message: cause.message })
    else toast.error(cause.message)
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <form ref="form" class="max-w-xl space-y-4" :aria-busy="sending" novalidate @submit.prevent="submit">
    <TextField
      id="booking-name"
      v-model="draft.name"
      label="Nombre completo"
      :icon="PhUser"
      :error="errors.name?.[0]"
      name="name"
      autocomplete="name"
      enterkeyhint="next"
      placeholder="Nombre y apellido"
      maxlength="100"
      required
      @input="clearErrors('name')"
    />

    <div class="space-y-2">
      <PhoneField
        id="booking-phone"
        v-model:country-id="draft.phone_country_id"
        v-model:number="draft.phone"
        :countries="countries"
        :loading="loading"
        :load-error="loadError"
        :error="phoneError"
        @update:country-id="clearErrors('phone_country_id', 'phone')"
        @update:number="clearErrors('phone')"
        @retry="countryStore.load()"
      />
      <p class="text-sm text-ink-soft">
        A este número te escribiremos por WhatsApp sobre tu cita y te recordaremos 2 horas antes.
      </p>
    </div>

    <TextField
      id="booking-email"
      v-model="draft.email"
      label="Correo electrónico"
      :icon="PhEnvelopeSimple"
      :error="errors.email?.[0]"
      name="email"
      type="email"
      inputmode="email"
      autocomplete="email"
      enterkeyhint="done"
      placeholder="maria@gmail.com"
      maxlength="255"
      required
      @input="clearErrors('email')"
    />

    <BookingConsent v-model="draft.terms" :error="errors.terms?.[0]" @update:model-value="clearErrors('terms')" />

    <AppButton type="submit" block :disabled="sending" class="disabled:opacity-60">
      {{ sending ? 'Reservando…' : 'Confirmar reserva' }}
    </AppButton>
  </form>
</template>

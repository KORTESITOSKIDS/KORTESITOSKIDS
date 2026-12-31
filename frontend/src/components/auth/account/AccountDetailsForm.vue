<script setup>
import { PhEnvelopeSimple, PhLockSimple, PhUser } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useCountryStore } from '@/stores/country'
import { useSessionStore } from '@/stores/session'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { hasErrors } from '@/lib/formErrors'
import { digitsHint, fitsCountry } from '@/lib/phone'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PhoneField from '@/components/ui/forms/PhoneField.vue'
import TextField from '@/components/ui/forms/TextField.vue'

const props = defineProps({
  formId: { type: String, default: null }, // set inside a sheet: its footer button submits this form
})

const emit = defineEmits(['state', 'saved'])

const session = useSessionStore()
const { user } = storeToRefs(session)
const countryStore = useCountryStore()
const { countries, loading, error: loadError, defaultCountry } = storeToRefs(countryStore)
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const saving = ref(false)
const fieldErrors = ref({})
const draft = ref(draftFrom(user.value))
const inSheet = computed(() => props.formId !== null)
// The team's name is changed by an admin, from «Equipo».
const isTeam = computed(() => session.isAdmin || session.isWorker)
const nameHint = computed(() => (session.isAdmin ? 'Lo cambias desde «Equipo».' : 'Tu nombre lo cambia el administrador.'))
const phoneError = computed(() => fieldErrors.value.phone_country_id?.[0] ?? fieldErrors.value.phone?.[0] ?? '')
const dirty = computed(() => {
  const { name, phone_country_id, phone } = draft.value
  const saved = user.value.phone

  return name.trim() !== user.value.name || phone !== (saved?.number ?? '') || (saved !== null && phone_country_id !== saved.country_id)
})

function draftFrom(account) {
  return {
    name: account.name,
    phone_country_id: account.phone?.country_id ?? defaultCountry.value?.id ?? null,
    phone: account.phone?.number ?? '',
  }
}

countryStore.load()

watch(
  defaultCountry,
  (country) => {
    draft.value.phone_country_id ??= country?.id ?? null
  },
  { immediate: true },
)

watch([dirty, saving], ([isDirty, isSaving]) => emit('state', { dirty: isDirty, saving: isSaving }), { immediate: true })

watch(
  loadError,
  (message) => {
    if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => countryStore.load() } })
  },
  { immediate: true },
)

function clearErrors(...fields) {
  fields.forEach((field) => delete fieldErrors.value[field])
}

function validate() {
  const { name, phone_country_id, phone } = draft.value
  const country = countries.value.find((item) => item.id === phone_country_id)
  const found = {}

  if (!isTeam.value && !name.trim()) found.name = ['Escribe tu nombre.']
  if (!country) found.phone_country_id = ['Elige el país del WhatsApp.']
  else if (!phone) found.phone = ['Escribe tu WhatsApp.']
  else if (!fitsCountry(phone, country)) found.phone = [digitsHint(country)]

  return found
}

async function save() {
  if (saving.value) return

  fieldErrors.value = validate()
  if (hasErrors(fieldErrors.value)) return reportErrors(fieldErrors.value, form.value)

  saving.value = true
  try {
    const { name, phone_country_id, phone } = draft.value
    const message = await session.updateAccount(isTeam.value ? { phone_country_id, phone } : { name: name.trim(), phone_country_id, phone })
    draft.value = draftFrom(user.value)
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
      <h2 v-if="!inSheet" class="text-xl text-ink">Mis datos</h2>
      <p class="text-ink-soft">{{ isTeam ? 'El local usa tu WhatsApp para comunicarse contigo.' : 'Los usamos para confirmar tus citas por WhatsApp.' }}</p>
    </div>

    <form :id="formId" ref="form" class="space-y-4" :aria-busy="saving" novalidate @submit.prevent="save">
      <div v-if="isTeam">
        <label for="account-name" class="field-label">Nombre completo</label>
        <div class="relative">
          <PhUser :size="20" aria-hidden="true" class="pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-ink-soft" />
          <input id="account-name" :value="user.name" class="field min-h-13 bg-bg ps-11 text-ink-soft" aria-describedby="account-name-hint" readonly />
        </div>
        <p id="account-name-hint" class="mt-1 text-sm text-ink-soft">{{ nameHint }}</p>
      </div>

      <TextField
        v-else
        id="account-name"
        v-model="draft.name"
        label="Nombre completo"
        :icon="PhUser"
        :error="fieldErrors.name?.[0]"
        name="name"
        autocomplete="name"
        placeholder="Nombre y apellido"
        maxlength="255"
        enterkeyhint="next"
        required
        @input="clearErrors('name')"
      />

      <PhoneField
        id="account-phone"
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

      <div v-if="inSheet" class="flex items-start gap-3 rounded-md bg-bg px-3.5 py-3">
        <PhLockSimple :size="20" aria-hidden="true" class="mt-0.5 shrink-0 text-ink-soft" />
        <div class="min-w-0">
          <p class="wrap-anywhere text-ink"><span class="sr-only">Correo: </span>{{ user.email }}</p>
          <p class="text-sm text-ink-soft">Es tu correo para iniciar sesión. No se puede cambiar.</p>
        </div>
      </div>

      <div v-else>
        <label for="account-email" class="field-label">Correo</label>
        <div class="relative">
          <PhEnvelopeSimple
            :size="20"
            aria-hidden="true"
            class="pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-ink-soft"
          />
          <input
            id="account-email"
            :value="user.email"
            type="email"
            class="field min-h-13 bg-bg ps-11 text-ink-soft"
            aria-describedby="account-email-hint"
            readonly
          />
        </div>
        <p id="account-email-hint" class="mt-1 text-sm text-ink-soft">Es el correo con el que inicias sesión. No se puede cambiar.</p>
      </div>

      <AppButton v-if="!inSheet" type="submit" :disabled="saving" class="w-full disabled:opacity-60 md:w-auto">
        {{ saving ? 'Guardando…' : 'Guardar cambios' }}
      </AppButton>
    </form>
  </div>
</template>

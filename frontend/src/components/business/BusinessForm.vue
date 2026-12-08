<script setup>
import { ref } from 'vue'
import { useBusinessStore } from '@/stores/business'
import { useToast } from '@/composables/useToast'
import AppButton from '@/components/ui/AppButton.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'

const props = defineProps({ business: { type: Object, required: true } })

const store = useBusinessStore()
const toast = useToast()

const FIELDS = [
  'address', 'phone', 'whatsapp', 'instagram', 'tiktok', 'facebook_url', 'hours', 'latitude', 'longitude',
  'google_place_id', 'description', 'mission', 'vision',
]
const form = ref({
  ...Object.fromEntries(FIELDS.map((key) => [key, props.business[key] ?? ''])),
  assets: props.business.assets,
})
const submitting = ref(false)
const error = ref('')
const fieldErrors = ref({})

const sections = [
  {
    title: 'Contacto',
    fields: [
      { key: 'address', label: 'Dirección', maxlength: 255 },
      { key: 'phone', label: 'Teléfono', maxlength: 20, type: 'tel', hint: 'Como se mostrará en la web, por ejemplo 304 450 5010.' },
      { key: 'whatsapp', label: 'WhatsApp', maxlength: 20, type: 'tel', hint: 'Con el indicativo del país, solo números. Ejemplo: 573044505010.' },
      { key: 'instagram', label: 'Usuario de Instagram (opcional)', maxlength: 50, optional: true, hint: 'Sin @. Ejemplo: kortesitoskidspeluqueria.' },
      { key: 'tiktok', label: 'Usuario de TikTok (opcional)', maxlength: 50, optional: true, hint: 'Sin @. Ejemplo: kortesitoskids1.' },
      { key: 'facebook_url', label: 'Página de Facebook (opcional)', maxlength: 255, optional: true, type: 'url', hint: 'Copia la dirección completa de la página, que empieza por https://www.facebook.com/.' },
      { key: 'hours', label: 'Horario', maxlength: 500, rows: 4, hint: 'Una línea por grupo de días, con dos puntos. Ejemplo: Lunes a sábado: 9:00 am a 7:00 pm.' },
    ],
  },
  {
    title: 'Ubicación en el mapa',
    hint: 'En Google Maps, haz clic derecho sobre el local y copia las coordenadas: el primer número es la latitud y el segundo la longitud.',
    fields: [
      { key: 'latitude', label: 'Latitud', type: 'number', step: 'any' },
      { key: 'longitude', label: 'Longitud', type: 'number', step: 'any' },
      { key: 'google_place_id', label: 'Identificador de Google Maps (opcional)', maxlength: 255, optional: true, hint: 'Mejora el botón «Cómo llegar». Si no lo tienes, déjalo vacío.' },
    ],
  },
  {
    title: 'Textos de la web',
    fields: [
      { key: 'description', label: 'Descripción (Sobre nosotros)', maxlength: 2000, rows: 4 },
      { key: 'mission', label: 'Misión', maxlength: 2000, rows: 4 },
      { key: 'vision', label: 'Visión', maxlength: 2000, rows: 4 },
    ],
  },
]
const allFields = sections.flatMap((section) => section.fields)

function validate() {
  const errors = {}
  for (const field of allFields) {
    if (!field.optional && String(form.value[field.key]).trim() === '') {
      errors[field.key] = ['Completa este campo.']
    }
  }
  return errors
}

async function submit(event) {
  if (submitting.value) return

  error.value = ''
  fieldErrors.value = validate()
  const firstInvalid = Object.keys(fieldErrors.value)[0]
  if (firstInvalid) {
    event.currentTarget.elements.namedItem(firstInvalid)?.focus()
    return
  }

  submitting.value = true
  try {
    const message = await store.save({ ...form.value })
    toast.success(message)
  } catch (cause) {
    fieldErrors.value = cause.fields ?? {}
    if (!Object.keys(fieldErrors.value).length) error.value = cause.message
  } finally {
    submitting.value = false
  }
}

function inputAttrs(field) {
  const invalid = Boolean(fieldErrors.value[field.key]?.length)
  const describedBy = [field.hint && `business-${field.key}-hint`, invalid && `business-${field.key}-error`]
    .filter(Boolean)
    .join(' ')

  return {
    id: `business-${field.key}`,
    name: field.key,
    maxlength: field.maxlength,
    'aria-invalid': invalid ? 'true' : undefined,
    'aria-describedby': describedBy || undefined,
  }
}
</script>

<template>
  <form class="space-y-6" :aria-busy="submitting" novalidate @submit.prevent="submit">
    <fieldset
      v-for="section in sections"
      :key="section.title"
      class="space-y-4 rounded-md border border-border bg-surface p-5 lg:p-6"
    >
      <legend class="px-1 text-lg font-bold">{{ section.title }}</legend>
      <p v-if="section.hint" class="text-sm text-ink-soft">{{ section.hint }}</p>

      <div v-for="field in section.fields" :key="field.key">
        <label :for="`business-${field.key}`" class="field-label">{{ field.label }}</label>
        <textarea
          v-if="field.rows"
          v-model="form[field.key]"
          v-bind="inputAttrs(field)"
          :rows="field.rows"
          class="field py-3 focus:border-primary"
          @input="delete fieldErrors[field.key]"
        />
        <input
          v-else
          v-model="form[field.key]"
          v-bind="inputAttrs(field)"
          :type="field.type ?? 'text'"
          :step="field.step"
          class="field focus:border-primary"
          @input="delete fieldErrors[field.key]"
        />
        <p v-if="field.hint" :id="`business-${field.key}-hint`" class="mt-1 text-sm text-ink-soft">{{ field.hint }}</p>
        <ErrorMessage :id="`business-${field.key}-error`" :message="fieldErrors[field.key]?.[0]" class="mt-2" />
      </div>
    </fieldset>

    <div class="space-y-2 rounded-md border border-border bg-surface p-5 lg:p-6">
      <ToggleSwitch v-model="form.assets" label="Mostrar la información del negocio en la web" />
      <p class="text-sm text-ink-soft">
        {{ form.assets
          ? 'El público ve estos datos en la web.'
          : 'Oculto: la web no mostrará estos datos hasta que lo vuelvas a activar.' }}
      </p>
      <ErrorMessage :message="fieldErrors.assets?.[0]" />
    </div>

    <div class="space-y-3">
      <ErrorMessage :message="error" />
      <AppButton type="submit" :disabled="submitting" class="w-full disabled:opacity-60 lg:w-auto">
        {{ submitting ? 'Guardando…' : 'Guardar cambios' }}
      </AppButton>
    </div>
  </form>
</template>

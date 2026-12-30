<script setup>
// Fields of one business tab: short fields in two columns on desktop, an error only marks its field.
import { storeToRefs } from 'pinia'
import { useCountryStore } from '@/stores/country'
import PhoneField from '@/components/ui/forms/PhoneField.vue'

const props = defineProps({
  fields: { type: Array, required: true },
  errors: { type: Object, required: true },
})
const emit = defineEmits(['edit'])
const form = defineModel({ type: Object, required: true })

const countryStore = useCountryStore()
const { countries, loading: countriesLoading, error: countriesError } = storeToRefs(countryStore)

const fieldId = (key) => `business-${key}`
const phoneError = (field) => props.errors[field.countryKey]?.[0] ?? props.errors[field.key]?.[0] ?? ''

function inputAttrs(field) {
  const error = props.errors[field.key]?.[0]
  const describedBy = [field.hint && `${fieldId(field.key)}-hint`, error && `${fieldId(field.key)}-error`]
    .filter(Boolean)
    .join(' ')

  return {
    id: fieldId(field.key),
    name: field.key,
    maxlength: field.maxlength,
    'aria-invalid': error ? 'true' : undefined,
    'aria-describedby': describedBy || undefined,
    class: error ? 'border-error' : 'focus:border-primary',
  }
}

function editCountry(field) {
  emit('edit', field.countryKey)
  emit('edit', field.key)
}
</script>

<template>
  <div class="grid gap-x-6 gap-y-5 lg:grid-cols-2">
    <div v-for="field in fields" :key="field.key" :class="{ 'lg:col-span-2': field.rows || field.wide }">
      <PhoneField
        v-if="field.type === 'phone'"
        :id="fieldId(field.key)"
        v-model:country-id="form[field.countryKey]"
        v-model:number="form[field.key]"
        :label="field.label"
        :name="field.key"
        :icon="field.icon"
        :countries="countries"
        :loading="countriesLoading"
        :load-error="countriesError"
        :error="phoneError(field)"
        @update:country-id="editCountry(field)"
        @update:number="emit('edit', field.key)"
        @retry="countryStore.load()"
      />
      <template v-else>
        <label :for="fieldId(field.key)" class="field-label">{{ field.label }}</label>
        <textarea
          v-if="field.rows"
          v-model="form[field.key]"
          v-bind="inputAttrs(field)"
          :rows="field.rows"
          class="field py-3"
          @input="emit('edit', field.key)"
        />
        <input
          v-else
          v-model="form[field.key]"
          v-bind="inputAttrs(field)"
          :type="field.type ?? 'text'"
          :step="field.step"
          class="field"
          @input="emit('edit', field.key)"
        />
        <p v-if="field.hint" :id="`${fieldId(field.key)}-hint`" class="mt-1 text-sm text-ink-soft">{{ field.hint }}</p>
        <span v-if="errors[field.key]" :id="`${fieldId(field.key)}-error`" class="sr-only">{{ errors[field.key][0] }}</span>
      </template>
    </div>
  </div>
</template>

<script setup>
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import { formatDuration } from '@/lib/dateTime'
import { formatCOP, parseCOP } from '@/lib/format'

const model = defineModel({ type: Object, required: true })
defineProps({
  errors: { type: Object, required: true },
  disabled: Boolean,
})

const durations = [30, 60, 90, 120].map((value) => ({ value, label: formatDuration(value) }))

function formatPrice() {
  const price = parseCOP(model.value.price)
  if (price !== null) model.value.price = formatCOP(price)
}

function editPrice() {
  const price = parseCOP(model.value.price)
  if (price !== null) model.value.price = String(price)
}

</script>

<template>
  <section class="min-w-0 space-y-4 rounded-md border border-border bg-surface p-4 lg:p-5" aria-labelledby="service-details-title">
    <h2 id="service-details-title" class="text-xl font-medium">Datos del servicio</h2>
    <TextField
      id="service-name"
      v-model="model.name"
      label="Nombre del servicio"
      placeholder="Ej. Corte infantil"
      maxlength="100"
      :error="errors.name"
      required
    />

    <div>
      <label for="service-description" class="field-label">Descripción</label>
      <textarea
        id="service-description"
        v-model="model.description"
        class="field resize-y py-3"
        :class="errors.description ? 'border-error' : 'focus:border-primary'"
        :required="model.active"
        :aria-invalid="errors.description ? 'true' : undefined"
        :aria-describedby="errors.description ? 'service-description-help service-description-error' : 'service-description-help'"
        placeholder="Describe qué incluye el servicio."
        rows="3"
      />
      <p id="service-description-help" class="mt-1 text-sm text-ink-soft">Los clientes la verán antes de reservar.</p>
      <span v-if="errors.description" id="service-description-error" class="sr-only">{{ errors.description }}</span>
    </div>

    <div class="grid items-start gap-3 sm:grid-cols-2">
      <TextField
        id="service-price"
        v-model="model.price"
        label="Precio (COP)"
        inputmode="numeric"
        placeholder="$ 35.000"
        :error="errors.price"
        required
        @focus="editPrice"
        @blur="formatPrice"
      />

      <DropdownField
        id="service-duration"
        v-model="model.duration_min"
        label="Duración"
        :options="durations"
        :error="errors.duration_min"
        :disabled="disabled"
      />
    </div>

    <ToggleSwitch
      v-model="model.active"
      label="Visible en el catálogo"
      :description="model.active ? 'El servicio puede mostrarse a los clientes.' : 'El servicio queda fuera del catálogo.'"
      tone="primary"
      class="rounded-sm border border-border bg-bg px-3 py-2"
    />
    <ToggleSwitch
      v-model="model.featured"
      label="Destacar en el inicio"
      description="Aparecerá en el inicio cuando esté disponible en el catálogo."
      :error="errors.featured"
      tone="primary"
      class="rounded-sm border bg-bg px-3 py-2"
      :class="errors.featured ? 'border-error' : 'border-border'"
    />
  </section>
</template>

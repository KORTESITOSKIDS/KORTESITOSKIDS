<script setup>
import TextField from '@/components/ui/forms/TextField.vue'
import { formatDuration } from '@/lib/dateTime'
import { formatCOP, parseCOP } from '@/lib/format'

const model = defineModel({ type: Object, required: true })
const props = defineProps({
  errors: { type: Object, required: true },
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

function describedBy(field, ...extra) {
  return [...extra, `service-${field}-count`, props.errors[field] && `service-${field}-error`].filter(Boolean).join(' ')
}
</script>

<template>
  <section class="min-w-0 space-y-4 rounded-md border border-border bg-surface p-4 lg:space-y-5 lg:p-6" aria-labelledby="service-details-title">
    <h2 id="service-details-title" class="text-xl font-medium">Datos del servicio</h2>

    <div>
      <div class="flex items-baseline justify-between gap-2">
        <label for="service-name" class="field-label">Nombre del servicio</label>
        <span id="service-name-count" class="text-sm text-ink-soft">{{ model.name.length }}/100</span>
      </div>
      <input
        id="service-name"
        v-model="model.name"
        class="field min-h-13 placeholder:text-ink-soft"
        :class="errors.name ? 'border-error' : 'focus:border-primary'"
        placeholder="Ej. Corte infantil"
        maxlength="100"
        required
        :aria-invalid="errors.name ? 'true' : undefined"
        :aria-describedby="describedBy('name')"
      />
      <span v-if="errors.name" id="service-name-error" class="sr-only">{{ errors.name }}</span>
    </div>

    <div>
      <div class="flex items-baseline justify-between gap-2">
        <label for="service-description" class="field-label">Descripción</label>
        <span id="service-description-count" class="text-sm text-ink-soft">{{ model.description.length }}/500</span>
      </div>
      <textarea
        id="service-description"
        v-model="model.description"
        class="field resize-y py-3 leading-normal"
        :class="errors.description ? 'border-error' : 'focus:border-primary'"
        :required="model.active"
        maxlength="500"
        :aria-invalid="errors.description ? 'true' : undefined"
        :aria-describedby="describedBy('description', 'service-description-help')"
        placeholder="Describe qué incluye el servicio."
        rows="3"
      />
      <p id="service-description-help" class="mt-1 text-sm text-ink-soft">
        Esta descripción aparece en la web y es la que usa el bot de WhatsApp para responder a los clientes. Escríbela clara
        y completa: mientras mejor la describas, mejores serán sus respuestas.
      </p>
      <span v-if="errors.description" id="service-description-error" class="sr-only">{{ errors.description }}</span>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)]">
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

      <fieldset class="min-w-0">
        <legend class="field-label">Duración</legend>
        <div
          class="grid grid-cols-2 gap-1 rounded-lg border p-1 sm:flex sm:rounded-pill"
          :class="errors.duration_min ? 'border-error' : 'border-field-border'"
        >
          <label
            v-for="option in durations"
            :key="option.value"
            class="flex min-h-12 flex-1 cursor-pointer items-center justify-center rounded-pill px-2 text-sm font-medium whitespace-nowrap text-ink-soft transition-colors hover:bg-primary-soft has-checked:bg-primary has-checked:font-semibold has-checked:text-surface has-focus-visible:outline-3 has-focus-visible:outline-ink"
          >
            <input
              v-model="model.duration_min"
              type="radio"
              name="service-duration"
              :value="option.value"
              class="sr-only"
              :aria-invalid="errors.duration_min ? 'true' : undefined"
              :aria-describedby="errors.duration_min ? 'service-duration-error' : undefined"
            />
            {{ option.label }}
          </label>
        </div>
        <span v-if="errors.duration_min" id="service-duration-error" class="sr-only">{{ errors.duration_min }}</span>
      </fieldset>
    </div>
  </section>
</template>

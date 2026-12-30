<script setup>
// Adds or changes a special date: closed, or with its own hours from the panel lists.
import { PhTrash } from '@phosphor-icons/vue'
import { ref, useTemplateRef, watch } from 'vue'
import { isStaleChange, useBusinessStore } from '@/stores/business'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { todayISO, yearFromTodayISO } from '@/lib/dateTime'
import { DEFAULT_HOURS, OPEN_OPTIONS, closeOptions } from '@/lib/businessHours'
import { errorSummary, hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const FIELD_NAMES = { date: 'la fecha', reason: 'el motivo', opens_at: 'la hora de apertura', closes_at: 'la hora de cierre' }
const REASON_MAX = 100

const props = defineProps({
  day: { type: Object, default: null },
})

const open = defineModel('open', { type: Boolean, default: false })
const emit = defineEmits(['remove'])
const store = useBusinessStore()
const toast = useToast()
const { reportErrors } = useFormErrors()
const formEl = useTemplateRef('formEl')
const saving = ref(false)
const errors = ref({})
const minDate = ref(todayISO())
const maxDate = ref(yearFromTodayISO())
const draft = ref(toDraft(null))

function toDraft(day) {
  return {
    date: day?.date ?? '',
    reason: day?.reason ?? '',
    isOpen: Boolean(day?.opens_at),
    opens_at: day?.opens_at ?? DEFAULT_HOURS.opens_at,
    closes_at: day?.closes_at ?? DEFAULT_HOURS.closes_at,
  }
}

watch(open, (isOpen) => {
  if (!isOpen) return
  draft.value = toDraft(props.day)
  minDate.value = todayISO()
  maxDate.value = yearFromTodayISO()
  errors.value = {}
})

const clear = (...fields) => fields.forEach((field) => delete errors.value[field])

function validate() {
  const { date, reason, isOpen, opens_at, closes_at } = draft.value
  const found = {}
  if (!date) found.date = ['Elige la fecha.']
  else if (date < minDate.value || date > maxDate.value) found.date = ['Elige una fecha desde hoy hasta dentro de un año.']
  if (!reason.trim()) found.reason = ['Escribe el motivo.']
  if (isOpen && closes_at <= opens_at) found.closes_at = ['La hora de cierre debe ser después de la de apertura.']
  return found
}

function report(found, message = errorSummary(found, FIELD_NAMES)) {
  errors.value = found
  return reportErrors(found, formEl.value, { message })
}

async function save() {
  if (saving.value) return

  const found = validate()
  if (hasErrors(found)) return report(found)

  const { date, reason, isOpen, opens_at, closes_at } = draft.value
  saving.value = true
  try {
    const day = { date, reason: reason.trim(), opens_at: isOpen ? opens_at : null, closes_at: isOpen ? closes_at : null }
    toast.success(await store.saveSpecialDate(day, props.day))
    open.value = false
  } catch (cause) {
    if (hasErrors(cause.fields)) return report(cause.fields, cause.message)
    toast.error(cause.message)
    if (isStaleChange(cause)) open.value = false
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" :title="day ? 'Cambiar día especial' : 'Agregar día especial'" :can-close="!saving">
    <form id="special-date-form" ref="formEl" class="space-y-4" :aria-busy="saving" novalidate @submit.prevent="save">
      <div>
        <label for="special-date-date" class="field-label">Fecha</label>
        <input
          id="special-date-date"
          v-model="draft.date"
          type="date"
          name="date"
          :min="minDate"
          :max="maxDate"
          class="field min-h-13"
          :class="errors.date ? 'border-error' : 'focus:border-primary'"
          :aria-invalid="errors.date ? 'true' : undefined"
          :aria-describedby="errors.date ? 'special-date-date-error' : undefined"
          @input="clear('date')"
        />
        <span v-if="errors.date" id="special-date-date-error" class="sr-only">{{ errors.date[0] }}</span>
      </div>

      <div>
        <TextField
          id="special-date-reason"
          v-model="draft.reason"
          label="Motivo"
          name="reason"
          autocomplete="off"
          placeholder="Ej. Navidad o Cierre temprano"
          :maxlength="REASON_MAX"
          :error="errors.reason?.[0]"
          @input="clear('reason')"
        />
        <p class="mt-1 text-right text-sm tabular-nums text-ink-soft">{{ draft.reason.length }}/{{ REASON_MAX }}</p>
      </div>

      <ToggleSwitch
        v-model="draft.isOpen"
        label="Abre ese día"
        :description="draft.isOpen ? 'Con horas propias, solo ese día.' : 'Cerrado todo el día.'"
        @update:model-value="clear('opens_at', 'closes_at')"
      />
      <div v-if="draft.isOpen" class="grid grid-cols-2 gap-3">
        <DropdownField
          id="special-date-opens"
          v-model="draft.opens_at"
          label="Abre"
          :options="OPEN_OPTIONS"
          :error="errors.opens_at?.[0]"
          @update:model-value="clear('opens_at')"
        />
        <DropdownField
          id="special-date-closes"
          v-model="draft.closes_at"
          label="Cierra"
          :options="closeOptions(draft.opens_at)"
          :error="errors.closes_at?.[0]"
          @update:model-value="clear('closes_at')"
        />
      </div>

      <button
        v-if="day"
        type="button"
        class="flex min-h-12 items-center gap-2 font-semibold text-primary-hover disabled:opacity-60"
        :disabled="saving"
        @click="emit('remove', day)"
      >
        <PhTrash :size="20" aria-hidden="true" />
        Quitar este día especial
      </button>
    </form>

    <template #footer>
      <div class="flex flex-col gap-2 lg:flex-row-reverse">
        <AppButton block type="submit" form="special-date-form" :disabled="saving" class="disabled:opacity-60">
          {{ saving ? 'Guardando…' : 'Guardar' }}
        </AppButton>
        <AppButton block variant="secondary" :disabled="saving" class="disabled:opacity-60" @click="open = false">
          Cancelar
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

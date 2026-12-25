<script setup>
// Changes one day of the week and, if chosen, copies it to other days; each save sends the whole week.
import { computed, ref, useTemplateRef, watch } from 'vue'
import { isStaleChange, useBusinessStore } from '@/stores/business'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { weekdayLetter, weekdayName } from '@/lib/dateTime'
import {
  DEFAULT_HOURS,
  OPEN_OPTIONS,
  closeOptions,
  copyHint,
  dayHoursErrors,
  dayName,
  validateDayHours,
  withDayHours,
} from '@/lib/businessHours'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const WEEKDAYS = [1, 2, 3, 4, 5, 6, 7]

const props = defineProps({
  day: { type: Object, default: null },
  week: { type: Array, required: true },
  version: { type: String, default: null },
})

const open = defineModel('open', { type: Boolean, default: false })
const store = useBusinessStore()
const toast = useToast()
const { reportErrors } = useFormErrors()
const formEl = useTemplateRef('formEl')
const saving = ref(false)
const errors = ref({})
const draft = ref(toDraft(null))

function toDraft(day) {
  return {
    isOpen: Boolean(day?.opens_at),
    opens_at: day?.opens_at ?? DEFAULT_HOURS.opens_at,
    closes_at: day?.closes_at ?? DEFAULT_HOURS.closes_at,
    copyTo: [],
  }
}

watch(open, (isOpen) => {
  if (!isOpen) return
  draft.value = toDraft(props.day)
  errors.value = {}
})

const title = computed(() => (props.day ? dayName(props.day.weekday) : ''))
const hint = computed(() => (props.day ? copyHint(props.day.weekday, draft.value.copyTo) : ''))

const clear = (...fields) => fields.forEach((field) => delete errors.value[field])

function toggleCopy(weekday) {
  const chosen = draft.value.copyTo
  draft.value.copyTo = chosen.includes(weekday) ? chosen.filter((entry) => entry !== weekday) : [...chosen, weekday]
}

function report(found, message = found.closes_at?.[0] ?? found.opens_at?.[0]) {
  errors.value = found
  return reportErrors(found, formEl.value, { message })
}

async function save() {
  if (saving.value) return

  const found = validateDayHours(draft.value)
  if (hasErrors(found)) return report(found)

  const { isOpen, opens_at, closes_at, copyTo } = draft.value
  const hours = isOpen ? { opens_at, closes_at } : { opens_at: null, closes_at: null }
  saving.value = true
  try {
    toast.success(await store.saveHours(withDayHours(props.week, [props.day.weekday, ...copyTo], hours), props.version))
    open.value = false
  } catch (cause) {
    const fields = dayHoursErrors(cause.fields)
    if (hasErrors(fields)) return report(fields, cause.message)
    toast.error(cause.message)
    if (isStaleChange(cause)) open.value = false
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" :title="title" :can-close="!saving">
    <form v-if="day" id="week-day-form" ref="formEl" class="space-y-5" :aria-busy="saving" novalidate @submit.prevent="save">
      <ToggleSwitch
        v-model="draft.isOpen"
        label="Abierto"
        :description="draft.isOpen ? 'Abre con estas horas.' : 'Cerrado todo el día.'"
        @update:model-value="clear('opens_at', 'closes_at')"
      />
      <div v-if="draft.isOpen" class="grid grid-cols-2 gap-3">
        <DropdownField
          id="week-day-opens"
          v-model="draft.opens_at"
          label="Abre"
          :options="OPEN_OPTIONS"
          :error="errors.opens_at?.[0]"
          @update:model-value="clear('opens_at')"
        />
        <DropdownField
          id="week-day-closes"
          v-model="draft.closes_at"
          label="Cierra"
          :options="closeOptions(draft.opens_at)"
          :error="errors.closes_at?.[0]"
          @update:model-value="clear('closes_at')"
        />
      </div>

      <div role="group" aria-labelledby="week-day-copy-label" aria-describedby="week-day-copy-hint" class="space-y-3">
        <div>
          <p id="week-day-copy-label" class="font-medium">Usar este horario también el</p>
          <p id="week-day-copy-hint" class="text-sm text-ink-soft" aria-live="polite">{{ hint }}</p>
        </div>
        <div class="grid w-fit grid-cols-4 gap-2 sm:grid-cols-7">
          <template v-for="weekday in WEEKDAYS" :key="weekday">
            <span
              v-if="weekday === day.weekday"
              class="grid size-12 place-items-center rounded-pill bg-primary font-semibold text-white"
              :title="`El ${weekdayName(weekday)}, el día que estás cambiando`"
              aria-hidden="true"
            >
              {{ weekdayLetter(weekday) }}
            </span>
            <button
              v-else
              type="button"
              class="grid size-12 place-items-center rounded-pill border font-semibold transition-colors"
              :class="draft.copyTo.includes(weekday)
                ? 'border-2 border-primary bg-primary-soft text-primary-hover'
                : 'border-field-border bg-surface text-ink-soft hover:bg-bg'"
              :aria-label="dayName(weekday)"
              :aria-pressed="draft.copyTo.includes(weekday)"
              @click="toggleCopy(weekday)"
            >
              {{ weekdayLetter(weekday) }}
            </button>
          </template>
        </div>
      </div>
    </form>

    <template #footer>
      <div class="flex flex-col gap-2 lg:flex-row-reverse">
        <AppButton block type="submit" form="week-day-form" :disabled="saving" class="disabled:opacity-60">
          {{ saving ? 'Guardando…' : 'Guardar' }}
        </AppButton>
        <AppButton block variant="secondary" :disabled="saving" class="disabled:opacity-60" @click="open = false">
          Cancelar
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

<script setup>
// Changes one day of a worker's week and, if chosen, copies it to other days; each save sends the whole week.
import { PhPlus } from '@phosphor-icons/vue'
import { computed, ref, useTemplateRef } from 'vue'
import { useWorkerStore } from '@/stores/worker'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { weekdayLetter, weekdayName } from '@/lib/dateTime'
import { copyHint, dayHours, dayName } from '@/lib/businessHours'
import {
  MAX_SHIFTS_PER_DAY,
  copyProblem,
  dayShiftErrors,
  nextShift,
  validateDayShifts,
  weekWithShifts,
} from '@/lib/workerShifts'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import ShiftDayFields from '@/components/admin/workers/ShiftDayFields.vue'

const WEEKDAYS = [1, 2, 3, 4, 5, 6, 7]

const props = defineProps({
  formId: { type: String, required: true },
  person: { type: Object, required: true },
  day: { type: Object, required: true },
  week: { type: Array, required: true },
  businessWeek: { type: Array, required: true },
  focusShift: { type: Number, default: null },
})
const emit = defineEmits(['done'])

const store = useWorkerStore()
const toast = useToast()
const { reportErrors } = useFormErrors()
const formEl = useTemplateRef('formEl')
const saving = ref(false)

const businessDay = computed(() => props.businessWeek.find((entry) => entry.weekday === props.day.weekday) ?? null)
const isOpen = computed(() => Boolean(businessDay.value?.opens_at))
const name = computed(() => weekdayName(props.day.weekday))

const saved = isOpen.value ? props.day.shifts.map(({ starts_at, ends_at }) => ({ starts_at, ends_at })) : []
const draft = ref({ working: saved.length > 0, shifts: saved, copyTo: [] })
// Shifts the business hours no longer cover show up marked, ready to change.
const errors = ref(props.day.outside && isOpen.value ? validateDayShifts(saved, businessDay.value) : {})

const next = computed(() => (isOpen.value ? nextShift(draft.value.shifts, businessDay.value) : null))
const full = computed(() => draft.value.shifts.length >= MAX_SHIFTS_PER_DAY)
const canSave = computed(() => isOpen.value || props.day.shifts.length > 0)
const hint = computed(() => copyHint(props.day.weekday, draft.value.copyTo))

function setWorking(working) {
  errors.value = {}
  if (working && !draft.value.shifts.length) draft.value.shifts = [nextShift([], businessDay.value)]
}

function addShift() {
  if (next.value && !full.value) draft.value.shifts = [...draft.value.shifts, next.value]
}

function removeShift(index) {
  errors.value = {}
  draft.value.shifts = draft.value.shifts.filter((_, position) => position !== index)
}

const clear = (index, field) => delete errors.value[`${index}.${field}`]

function toggleCopy(weekday) {
  const chosen = draft.value.copyTo
  draft.value.copyTo = chosen.includes(weekday) ? chosen.filter((entry) => entry !== weekday) : [...chosen, weekday]
}

const isClosed = (weekday) => !props.businessWeek.find((entry) => entry.weekday === weekday)?.opens_at

function report(found, message = Object.values(found)[0][0]) {
  errors.value = found
  return reportErrors(found, formEl.value, { message })
}

async function save() {
  if (saving.value) return

  const shifts = isOpen.value && draft.value.working ? draft.value.shifts : []
  const found = isOpen.value ? validateDayShifts(shifts, businessDay.value) : {}
  if (hasErrors(found)) return report(found)
  const problem = copyProblem(shifts, props.businessWeek, draft.value.copyTo)
  if (problem) return toast.error(problem)

  const weekdays = [props.day.weekday, ...draft.value.copyTo]
  saving.value = true
  try {
    toast.success(await store.saveMemberShifts(props.person.id, weekWithShifts(props.week, weekdays, shifts), props.person.shifts_updated_at))
    emit('done')
  } catch (cause) {
    const fields = dayShiftErrors(cause.fields, shifts)
    if (hasErrors(fields)) return report(fields, cause.message)
    toast.error(cause.message)
    // Another admin changed this week: the page shows the current one.
    if ([404, 409].includes(cause.status)) {
      emit('done')
      store.loadMember(props.person.id)
    }
  } finally {
    saving.value = false
  }
}

defineExpose({ saving, canSave })
</script>

<template>
  <form :id="formId" ref="formEl" class="space-y-5" :aria-busy="saving" novalidate @submit.prevent="save">
    <p v-if="isOpen" class="text-ink-soft">El local abre de {{ dayHours(businessDay) }}.</p>
    <div v-else class="space-y-1">
      <p class="font-medium">El local está cerrado el {{ name }}.</p>
      <p v-if="day.shifts.length" class="text-ink-soft">Al guardar, el {{ name }} de {{ person.name }} queda libre.</p>
    </div>

    <template v-if="isOpen">
      <ToggleSwitch
        v-model="draft.working"
        label="Trabaja este día"
        :description="draft.working ? 'Entra y sale a estas horas.' : 'Día libre.'"
        @update:model-value="setWorking"
      />
      <div v-if="draft.working" class="space-y-3">
        <ShiftDayFields
          v-for="(shift, index) in draft.shifts"
          :key="index"
          v-model="draft.shifts[index]"
          :index="index"
          :business-day="businessDay"
          :errors="errors"
          :removable="draft.shifts.length > 1"
          :highlighted="index === focusShift"
          @edit="clear(index, $event)"
          @remove="removeShift(index)"
        />
        <AppButton v-if="next && !full" variant="secondary" @click="addShift">
          <PhPlus :size="20" aria-hidden="true" />
          Agregar franja
        </AppButton>
        <p v-else class="text-sm text-ink-soft">
          {{ full ? 'Puedes marcar hasta 6 franjas por día.' : 'No queda espacio en el horario del local para otra franja.' }}
        </p>
      </div>

      <div role="group" :aria-labelledby="`${formId}-copy-label`" :aria-describedby="`${formId}-copy-hint`" class="@container space-y-3">
        <div>
          <p :id="`${formId}-copy-label`" class="font-medium">Usar este horario también el</p>
          <p :id="`${formId}-copy-hint`" class="text-sm text-ink-soft" aria-live="polite">{{ hint }}</p>
        </div>
        <div class="grid w-fit grid-cols-4 gap-2 @sm:grid-cols-7">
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
              class="grid size-12 place-items-center rounded-pill border font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-40"
              :class="draft.copyTo.includes(weekday)
                ? 'border-2 border-primary bg-primary-soft text-primary-hover'
                : 'border-field-border bg-surface text-ink-soft hover:bg-bg'"
              :aria-label="isClosed(weekday) ? `${dayName(weekday)}: el local está cerrado` : dayName(weekday)"
              :aria-pressed="draft.copyTo.includes(weekday)"
              :disabled="isClosed(weekday)"
              @click="toggleCopy(weekday)"
            >
              {{ weekdayLetter(weekday) }}
            </button>
          </template>
        </div>
      </div>
    </template>
  </form>
</template>

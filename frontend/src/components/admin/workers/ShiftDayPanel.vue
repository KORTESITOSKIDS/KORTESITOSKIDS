<script setup>
// One day of a worker's week beside the calendar, on a wide screen.
import { nextTick, useId, useTemplateRef, watch } from 'vue'
import { dayName } from '@/lib/businessHours'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ShiftDayForm from '@/components/admin/workers/ShiftDayForm.vue'

const props = defineProps({
  person: { type: Object, required: true },
  day: { type: Object, default: null },
  week: { type: Array, required: true },
  businessWeek: { type: Array, required: true },
  focusShift: { type: Number, default: null },
  formKey: { type: Number, default: 0 },
})
const emit = defineEmits(['close'])

const formId = useId()
const headingId = useId()
const form = useTemplateRef('form')
const heading = useTemplateRef('heading')

// A new day takes the focus to the panel, so it's clear where it opened.
watch(
  () => props.day && props.formKey,
  async (opened) => {
    if (!opened) return
    await nextTick()
    heading.value?.focus()
  },
)
</script>

<template>
  <aside
    class="space-y-4 rounded-md border border-border bg-surface p-5"
    :aria-label="day ? undefined : 'Cambiar un día'"
    :aria-labelledby="day ? headingId : undefined"
  >
    <p v-if="!day" class="text-ink-soft">Toca un día o una franja para cambiarlo.</p>
    <template v-else>
      <h3 :id="headingId" ref="heading" tabindex="-1" class="text-xl font-bold">{{ dayName(day.weekday) }}</h3>
      <ShiftDayForm
        :key="formKey"
        ref="form"
        :form-id="formId"
        :person="person"
        :day="day"
        :week="week"
        :business-week="businessWeek"
        :focus-shift="focusShift"
        @done="emit('close')"
      />
      <div class="grid gap-2 border-t border-border pt-4" :class="{ 'grid-cols-2': form?.canSave !== false }">
        <AppButton block variant="secondary" :disabled="form?.saving" class="disabled:opacity-60" @click="emit('close')">
          {{ form?.canSave === false ? 'Cerrar' : 'Cancelar' }}
        </AppButton>
        <AppButton v-if="form?.canSave !== false" block type="submit" :form="formId" :disabled="form?.saving" class="disabled:opacity-60">
          {{ form?.saving ? 'Guardando…' : 'Guardar' }}
        </AppButton>
      </div>
    </template>
  </aside>
</template>

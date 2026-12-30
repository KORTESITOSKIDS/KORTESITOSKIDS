<script setup>
// One day of a worker's week in a sheet, when the screen has no room for the panel.
import { useId, useTemplateRef } from 'vue'
import { dayName } from '@/lib/businessHours'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import ShiftDayForm from '@/components/admin/workers/ShiftDayForm.vue'

defineProps({
  person: { type: Object, required: true },
  day: { type: Object, default: null },
  week: { type: Array, required: true },
  businessWeek: { type: Array, required: true },
  focusShift: { type: Number, default: null },
  formKey: { type: Number, default: 0 },
})

const open = defineModel('open', { type: Boolean, default: false })
const formId = useId()
const form = useTemplateRef('form')
</script>

<template>
  <BottomSheet v-model:open="open" :title="day ? dayName(day.weekday) : ''" :can-close="!form?.saving">
    <ShiftDayForm
      v-if="day"
      :key="formKey"
      ref="form"
      :form-id="formId"
      :person="person"
      :day="day"
      :week="week"
      :business-week="businessWeek"
      :focus-shift="focusShift"
      @done="open = false"
    />

    <template #footer>
      <div class="flex flex-col gap-2 lg:flex-row-reverse">
        <AppButton v-if="form?.canSave !== false" block type="submit" :form="formId" :disabled="form?.saving" class="disabled:opacity-60">
          {{ form?.saving ? 'Guardando…' : 'Guardar' }}
        </AppButton>
        <AppButton block variant="secondary" :disabled="form?.saving" class="disabled:opacity-60" @click="open = false">
          {{ form?.canSave === false ? 'Cerrar' : 'Cancelar' }}
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

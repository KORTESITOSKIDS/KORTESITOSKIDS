<script setup>
// A worker's week on their page: the calendar, and the day being changed beside it on a wide screen or in a sheet.
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref, watch } from 'vue'
import { useBusinessStore } from '@/stores/business'
import { useIsDesktop } from '@/composables/useIsDesktop'
import { useToast } from '@/composables/useToast'
import { toWeek } from '@/lib/businessHours'
import { toShiftWeek } from '@/lib/workerShifts'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ShiftWeekBoard from '@/components/shared/ShiftWeekBoard.vue'
import ShiftDayPanel from '@/components/admin/workers/ShiftDayPanel.vue'
import ShiftDaySheet from '@/components/admin/workers/ShiftDaySheet.vue'

const props = defineProps({
  person: { type: Object, required: true },
})

const toast = useToast()
// The panel needs a wide screen; under it the calendar takes the whole width.
const hasPanel = useIsDesktop('80rem')
const businessStore = useBusinessStore()
const { editable, editLoading, editError } = storeToRefs(businessStore)
const picked = ref(null) // { weekday, index }
const formKey = ref(0)
const sheetOpen = ref(false)

const week = computed(() => toShiftWeek(props.person.shifts))
const businessWeek = computed(() => toWeek(editable.value?.hours))
const pickedDay = computed(() => (picked.value ? week.value.find((day) => day.weekday === picked.value.weekday) : null))
// The calendar marks the day only while it's being changed.
const marked = computed(() => (hasPanel.value || sheetOpen.value ? picked.value : null))
const hint = computed(() =>
  props.person.shifts.length
    ? 'Toca un día o una franja para cambiarlo. Se repite cada semana.'
    : `${props.person.name} todavía no tiene horario. Toca un día para agregar sus franjas.`,
)

function pick(day, index = null) {
  // Another day, or a new sheet, starts again from what is saved.
  if (picked.value?.weekday !== day.weekday || !hasPanel.value) formKey.value++
  picked.value = { weekday: day.weekday, index }
  if (!hasPanel.value) sheetOpen.value = true
}

function close() {
  picked.value = null
}

watch(hasPanel, () => {
  sheetOpen.value = false
  close()
})
watch(editError, (message) => {
  if (message) toast.error(message)
})
onMounted(() => businessStore.loadEditable())
</script>

<template>
  <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_21rem]">
    <section aria-labelledby="member-schedule-title" class="min-w-0 space-y-4 rounded-md border border-border bg-surface p-4 sm:p-6">
      <div>
        <h2 id="member-schedule-title" class="text-xl font-semibold">Horario</h2>
        <p class="text-sm text-ink-soft">{{ hint }}</p>
      </div>

      <div v-if="editLoading && !editable" role="status">
        <div class="h-[33rem] rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <span class="sr-only">Cargando el horario</span>
      </div>

      <AppButton v-else-if="!editable" @click="businessStore.loadEditable()">Reintentar</AppButton>

      <ShiftWeekBoard
        v-else
        :week="week"
        :business-week="businessWeek"
        :label="`Semana de ${person.name}`"
        editable
        :picked="marked"
        @day="pick"
        @shift="pick"
      />
    </section>

    <ShiftDayPanel
      v-if="hasPanel"
      :person="person"
      :day="editable ? pickedDay : null"
      :week="week"
      :business-week="businessWeek"
      :focus-shift="picked?.index ?? null"
      :form-key="formKey"
      @close="close"
    />
    <ShiftDaySheet
      v-else
      v-model:open="sheetOpen"
      :person="person"
      :day="pickedDay"
      :week="week"
      :business-week="businessWeek"
      :focus-shift="picked?.index ?? null"
      :form-key="formKey"
    />
  </div>
</template>

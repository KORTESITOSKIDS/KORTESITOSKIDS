<script setup>
// The worker's own week, to look at: only an admin changes it. Below, the special dates of the coming month.
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { useWorkerStore } from '@/stores/worker'
import { useToast } from '@/composables/useToast'
import { toWeek } from '@/lib/businessHours'
import { toShiftWeek } from '@/lib/workerShifts'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import ShiftWeekBoard from '@/components/shared/ShiftWeekBoard.vue'
import UpcomingSpecialDates from '@/components/shared/UpcomingSpecialDates.vue'

const toast = useToast()
const workerStore = useWorkerStore()
const { schedule, scheduleLoading, scheduleError } = storeToRefs(workerStore)

const week = computed(() => toShiftWeek(schedule.value?.shifts))
const businessWeek = computed(() => toWeek(schedule.value?.hours))
const hasShifts = computed(() => Boolean(schedule.value?.shifts.length))

watch(scheduleError, (message) => {
  if (message) toast.error(message)
})
onMounted(() => workerStore.loadSchedule())
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Mi horario" subtitle="Lo arma el administrador. Si necesitas un cambio, pídeselo." />

    <section aria-labelledby="own-schedule-title" class="space-y-4 rounded-md border border-border bg-surface p-4 sm:p-6">
      <div>
        <h2 id="own-schedule-title" class="text-xl font-semibold">Semana</h2>
        <p class="text-sm text-ink-soft">
          {{ hasShifts || !schedule ? 'Se repite cada semana.' : 'Todavía no tienes horario. Lo arma el administrador.' }}
        </p>
      </div>

      <div v-if="scheduleLoading && !schedule" role="status">
        <div class="h-[33rem] rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <span class="sr-only">Cargando tu horario</span>
      </div>

      <AppButton v-else-if="!schedule" @click="workerStore.loadSchedule()">Reintentar</AppButton>

      <template v-else>
        <ShiftWeekBoard :week="week" :business-week="businessWeek" label="Tu semana" />
        <UpcomingSpecialDates :dates="schedule.special_dates" />
      </template>
    </section>
  </div>
</template>

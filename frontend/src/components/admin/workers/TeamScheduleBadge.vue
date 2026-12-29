<script setup>
// What is left to fix in a worker's schedule, shown in the team list.
import { PhCalendarBlank, PhWarningCircle } from '@phosphor-icons/vue'
import { computed } from 'vue'

const props = defineProps({
  schedule: { type: String, required: true }, // missing | outside
})

const SCHEDULES = {
  missing: { label: 'Falta horario', icon: PhCalendarBlank, tone: 'bg-sky text-ink' },
  outside: { label: 'Revisar horario', icon: PhWarningCircle, tone: 'bg-error-bg text-error' },
}

const current = computed(() => SCHEDULES[props.schedule])
</script>

<template>
  <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-pill px-2.5 py-0.5 text-xs font-medium" :class="current.tone">
    <component :is="current.icon" :size="16" weight="fill" aria-hidden="true" />
    {{ current.label }}
  </span>
</template>

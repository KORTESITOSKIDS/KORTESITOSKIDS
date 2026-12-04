<script setup>
import { PhCheckCircle, PhClock, PhScissors, PhXCircle } from '@phosphor-icons/vue'
import { computed } from 'vue'

const props = defineProps({ status: { type: String, required: true } })

const styles = {
  confirmed: { label: 'Confirmada', icon: PhClock, cls: 'bg-yellow text-ink' },
  in_progress: { label: 'En curso', icon: PhScissors, cls: 'bg-primary-soft text-primary-hover' },
  completed: { label: 'Completada', icon: PhCheckCircle, cls: 'bg-success-bg text-success' },
  cancelled: { label: 'Cancelada', icon: PhXCircle, cls: 'bg-error-bg text-error' },
}
const current = computed(() => styles[props.status] ?? styles.confirmed)
</script>

<template>
  <span class="inline-flex items-center gap-1 rounded-pill px-3 py-1 text-sm font-medium" :class="current.cls">
    <component :is="current.icon" :size="16" weight="fill" aria-hidden="true" />
    {{ current.label }}
  </span>
</template>

<script setup>
import { PhCheckCircle, PhClock, PhProhibit, PhWarningCircle } from '@phosphor-icons/vue'
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true }, // active | pending | expired | inactive
})

const STATUSES = {
  active: { label: 'Cuenta activa', icon: PhCheckCircle, tone: 'bg-success-bg text-success' },
  pending: { label: 'Invitación pendiente', icon: PhClock, tone: 'bg-yellow text-ink' },
  expired: { label: 'Invitación vencida', icon: PhWarningCircle, tone: 'bg-error-bg text-error' },
  inactive: { label: 'Cuenta desactivada', icon: PhProhibit, tone: 'border border-border bg-surface text-ink-soft' },
}

const current = computed(() => STATUSES[props.status] ?? STATUSES.active)
</script>

<template>
  <span class="inline-flex items-center gap-1 rounded-pill px-2.5 py-0.5 text-xs font-medium" :class="current.tone">
    <component :is="current.icon" :size="16" weight="fill" aria-hidden="true" />
    {{ current.label }}
  </span>
</template>

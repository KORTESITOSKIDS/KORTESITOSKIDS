<script setup>
import { PhCheckCircle, PhClock, PhProhibit, PhWarningCircle } from '@phosphor-icons/vue'
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true }, // active | pending | expired | inactive
  short: { type: Boolean, default: false }, // the team list, where the section already says what it is
})

const STATUSES = {
  active: { label: 'Cuenta activa', brief: 'Activa', icon: PhCheckCircle, tone: 'bg-success-bg text-success' },
  pending: { label: 'Invitación pendiente', brief: 'Pendiente', icon: PhClock, tone: 'bg-yellow text-ink' },
  expired: { label: 'Invitación vencida', brief: 'Vencida', icon: PhWarningCircle, tone: 'bg-error-bg text-error' },
  inactive: { label: 'Cuenta desactivada', brief: 'Desactivada', icon: PhProhibit, tone: 'border border-border bg-surface text-ink-soft' },
}

const current = computed(() => STATUSES[props.status] ?? STATUSES.active)
</script>

<template>
  <span class="inline-flex items-center gap-1 rounded-pill px-2.5 py-0.5 text-xs font-medium" :class="current.tone">
    <component :is="current.icon" :size="16" weight="fill" aria-hidden="true" />
    {{ short ? current.brief : current.label }}
  </span>
</template>

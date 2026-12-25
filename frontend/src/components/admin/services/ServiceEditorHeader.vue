<script setup>
import { PhCheck } from '@phosphor-icons/vue'
import { computed } from 'vue'
import ServiceReference from '@/components/admin/services/ServiceReference.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { formatClockTime, formatShortDate } from '@/lib/dateTime'

const props = defineProps({
  service: { type: Object, default: null },
  dirty: Boolean,
  busy: Boolean,
  saveDisabled: Boolean,
  saveLabel: { type: String, required: true },
})
const emit = defineEmits(['cancel'])

const updated = computed(() => {
  const at = props.service?.updated_at
  if (!at) return ''
  const editor = props.service.updated_by_user?.name
  return `Actualizado el ${formatShortDate(at)} · ${formatClockTime(at)}${editor ? ` por ${editor}` : ''}`
})
</script>

<template>
  <header class="flex flex-wrap items-end justify-between gap-4 lg:gap-5">
    <div class="min-w-0 flex-[1_1_30rem] space-y-1.5">
      <p class="text-sm font-medium text-ink-soft">{{ service ? 'Editar servicio' : 'Servicio nuevo' }}</p>
      <h1 class="text-2xl leading-tight wrap-break-word text-primary lg:text-3xl">{{ service?.name ?? 'Nuevo servicio' }}</h1>
      <div v-if="service" class="flex flex-wrap items-center gap-x-3.5 gap-y-2 text-sm text-ink-soft">
        <span
          class="rounded-pill px-2.5 py-0.5 font-medium"
          :class="service.active ? 'bg-success-bg text-success' : 'bg-bg ring-1 ring-border ring-inset'"
        >
          {{ service.active ? 'Visible' : 'Oculto' }}
        </span>
        <ServiceReference :reference="service.reference" class="font-medium text-ink" />
        <span v-if="updated">{{ updated }}</span>
      </div>
      <p v-else class="text-sm text-ink-soft sm:text-base">Se crea oculto y sin categoría. Lo activas cuando esté listo.</p>
    </div>
    <div class="flex shrink-0 items-center gap-3 max-lg:hidden">
      <p role="status" class="flex items-center gap-2 text-sm font-medium text-primary-hover">
        <template v-if="dirty">
          <span class="size-2 rounded-pill bg-primary" aria-hidden="true" />Cambios sin guardar
        </template>
      </p>
      <AppButton variant="secondary" :disabled="busy" class="disabled:opacity-60" @click="emit('cancel')">Cancelar</AppButton>
      <AppButton type="submit" :disabled="busy || saveDisabled" class="disabled:opacity-60">
        <PhCheck :size="20" weight="bold" aria-hidden="true" /> {{ saveLabel }}
      </AppButton>
    </div>
  </header>
</template>

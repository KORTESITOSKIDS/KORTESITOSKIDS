<script setup>
import { PhArrowsLeftRight, PhDotsSixVertical, PhEye, PhEyeSlash, PhPencilSimple } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import { VueDraggable } from 'vue-draggable-plus'
import ServiceReference from '@/components/admin/services/ServiceReference.vue'
import ServiceThumb from '@/components/admin/services/ServiceThumb.vue'
import { formatClockTime, formatDuration, formatShortDate } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'

defineProps({
  service: { type: Object, required: true },
  fallbackImage: { type: String, required: true },
  draggable: Boolean,
  busy: Boolean,
})
const emit = defineEmits(['move'])
const updatedText = (service) => {
  const editor = service.updated_by_user?.name
  return `Act. ${formatShortDate(service.updated_at)} · ${formatClockTime(service.updated_at)}${editor ? ` · por ${editor}` : ''}`
}
const action = 'inline-flex min-h-12 shrink-0 items-center gap-1.5 rounded-pill px-2.5 text-sm font-semibold text-primary-hover transition-colors hover:bg-primary-soft focus-visible:outline-3 focus-visible:outline-ink disabled:opacity-60'
</script>

<template>
  <article class="min-w-0 rounded-sm border border-border bg-surface" :class="{ 'opacity-65': busy }" :aria-busy="busy">
    <div class="flex min-w-0 items-center gap-2.5 py-2.5 pr-3" :class="draggable ? 'pl-1.5' : 'pl-3'">
      <span
        v-if="draggable"
        aria-hidden="true"
        class="kanban-handle grid w-5 shrink-0 cursor-grab place-items-center self-stretch text-field-border active:cursor-grabbing"
        :class="{ invisible: busy }"
      >
        <PhDotsSixVertical :size="20" weight="bold" />
      </span>
      <ServiceThumb :image="service.image_url" :fallback="fallbackImage" class="size-14" />
      <div class="min-w-0 flex-1">
        <p class="truncate leading-tight font-semibold" :title="service.name">{{ service.name }}</p>
        <ServiceReference :reference="service.reference" class="mt-1 max-w-full text-xs text-ink-soft" />
        <p class="mt-1 flex flex-wrap items-center gap-1.5 text-sm font-semibold">
          {{ formatCOP(service.price) }}
          <span class="rounded-pill bg-aqua px-2 py-0.5 text-xs whitespace-nowrap text-ink">{{ formatDuration(service.duration_min) }}</span>
        </p>
      </div>
    </div>
    <p v-if="service.updated_at" class="truncate px-3 pb-2.5 text-xs text-ink-soft" :title="updatedText(service)">{{ updatedText(service) }}</p>
    <div class="flex min-h-12 items-center gap-0.5 border-t border-border pr-1 pl-3">
      <span
        class="inline-flex items-center gap-1 rounded-pill px-2 py-0.5 text-xs font-medium"
        :class="service.active ? 'bg-success-bg text-success' : 'bg-bg text-ink-soft ring-1 ring-border ring-inset'"
      >
        <component :is="service.active ? PhEye : PhEyeSlash" :size="14" aria-hidden="true" />
        {{ service.active ? 'Visible' : 'Oculto' }}
      </span>
      <span class="flex-1" />
      <RouterLink :to="{ name: 'admin-service-edit', params: { reference: service.reference }, query: { from: 'categories' } }" :class="action" :aria-label="`Editar ${service.name}`">
        <PhPencilSimple :size="16" aria-hidden="true" /> Editar
      </RouterLink>
      <button
        type="button"
        data-kanban-move
        :class="action"
        :aria-label="`Mover ${service.name}`"
        :disabled="busy"
        @click="emit('move', service, $event.currentTarget)"
      >
        <PhArrowsLeftRight :size="16" aria-hidden="true" /> Mover
      </button>
    </div>
  </article>
</template>

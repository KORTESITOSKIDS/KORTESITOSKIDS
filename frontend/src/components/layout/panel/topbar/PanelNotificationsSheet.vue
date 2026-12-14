<script setup>
// Panel notifications sheet: BellToggle + SwipeRow list (empty state until backend notifications exist).
import { PhBell, PhCheck, PhTrash } from '@phosphor-icons/vue'
import BellToggle from '@/components/ui/BellToggle.vue'
import BottomSheet from '@/components/ui/BottomSheet.vue'
import SwipeRow from '@/components/ui/SwipeRow.vue'
import { useToast } from '@/composables/useToast'

defineProps({ notifications: { type: Array, default: () => [] } })
const emit = defineEmits(['read', 'dismiss'])
const open = defineModel('open', { type: Boolean, default: false })
const toast = useToast()

const rowActions = [
  { id: 'read', label: 'Marcar como leída', icon: PhCheck },
  { id: 'dismiss', label: 'Descartar', icon: PhTrash, tone: 'danger' },
]

function onTogglePush() {
  toast.info('Las notificaciones en tiempo real estarán disponibles próximamente.')
}

function onRowAction(notificationId, actionId) {
  emit(actionId === 'dismiss' ? 'dismiss' : 'read', notificationId)
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Notificaciones">
    <div class="space-y-4">
      <div class="flex items-center justify-between gap-3 rounded-md border border-border bg-bg p-3">
        <p class="text-sm font-medium text-ink-soft">Avisos en este dispositivo</p>
        <BellToggle @toggle="onTogglePush" />
      </div>

      <ul v-if="notifications.length" class="space-y-2">
        <li v-for="item in notifications" :key="item.id">
          <SwipeRow :actions="rowActions" @action="(actionId) => onRowAction(item.id, actionId)">
            <p class="font-semibold text-ink">{{ item.title }}</p>
            <p v-if="item.body" class="text-sm text-ink-soft">{{ item.body }}</p>
          </SwipeRow>
        </li>
      </ul>

      <div v-else class="flex flex-col items-center gap-2 rounded-md border border-border bg-bg px-4 py-8 text-center">
        <span class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover" aria-hidden="true">
          <PhBell :size="24" />
        </span>
        <p class="font-semibold text-ink">Aún no tienes notificaciones</p>
        <p class="max-w-xs text-sm text-ink-soft">Aquí verás los avisos de nuevas reservas y movimientos del local.</p>
      </div>
    </div>
  </BottomSheet>
</template>

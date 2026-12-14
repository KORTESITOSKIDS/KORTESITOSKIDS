<script setup>
// Configurable panel notifications: AppDropdown on desktop (>= 1024 px), BottomSheet on mobile.
import { PhBell, PhCheck, PhTrash } from '@phosphor-icons/vue'
import { createReusableTemplate } from '@vueuse/core'
import { motion, useReducedMotion } from 'motion-v'
import { computed, onBeforeUnmount, ref } from 'vue'
import BellToggle from '@/components/ui/controls/BellToggle.vue'
import SwipeRow from '@/components/ui/controls/SwipeRow.vue'
import AppDropdown from '@/components/ui/overlays/AppDropdown.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useIsDesktop } from '@/composables/useIsDesktop'

const props = defineProps({
  notifications: { type: Array, default: () => [] },
  actions: {
    type: Array,
    default: () => [
      { id: 'read', label: 'Marcar como leída', icon: PhCheck },
      { id: 'dismiss', label: 'Descartar', icon: PhTrash, tone: 'danger' },
    ],
  },
  unreadCount: { type: Number, default: null },
  title: { type: String, default: 'Notificaciones' },
  emptyTitle: { type: String, default: 'Aún no tienes notificaciones' },
  emptyDescription: { type: String, default: 'Aquí verás los avisos de nuevas reservas y movimientos del local.' },
  showPushToggle: { type: Boolean, default: true },
  pushActive: { type: Boolean, default: false },
  pushDisabled: { type: Boolean, default: false },
  pushActiveLabel: { type: String, default: 'Avisos activos' },
  pushInactiveLabel: { type: String, default: 'Activar avisos' },
  swipeActionWidth: { type: Number, default: 56 },
  swipeRatio: { type: Number, default: 0.7 },
  swipeVelocity: { type: Number, default: 300 },
  swipeElastic: { type: Number, default: 0.1 },
  swipeDisabled: { type: Boolean, default: false },
  widthClass: { type: String, default: 'w-[calc(100vw-2rem)] sm:w-96' },
  maxHeightClass: { type: String, default: 'max-h-[70dvh]' },
  ringMs: { type: Number, default: 550 },
})

const emit = defineEmits(['read', 'dismiss', 'action', 'select', 'toggle-push'])
const open = defineModel('open', { type: Boolean, default: false })
const isDesktop = useIsDesktop()
const reducedMotion = useReducedMotion()
const [DefineBody, ReuseBody] = createReusableTemplate()
const ringing = ref(false)
let ringTimer = null

const isUnread = (item) => !(item.readAt || item.read)
const effectiveUnread = computed(() => props.unreadCount ?? props.notifications.filter(isUnread).length)
const badgeLabel = computed(() => (effectiveUnread.value > 99 ? '99+' : String(effectiveUnread.value)))
const buttonLabel = computed(() => (effectiveUnread.value ? `${props.title} (${effectiveUnread.value} sin leer)` : props.title))
const itemActions = (item) => (Array.isArray(item.actions) ? item.actions : props.actions)

const dropdownOpen = computed({
  get: () => isDesktop.value && open.value,
  set: (value) => {
    if (isDesktop.value) open.value = value
  },
})

function toggleMenu() {
  if (!open.value && !reducedMotion.value) {
    ringing.value = true
    clearTimeout(ringTimer)
    ringTimer = setTimeout(() => (ringing.value = false), props.ringMs)
  }
  open.value = !open.value
}

function onRowAction(item, actionId) {
  emit('action', { id: item.id, actionId, item })
  emit(actionId === 'dismiss' ? 'dismiss' : 'read', item.id)
}

function onSelect(item) {
  emit('select', item)
  if (item.to) open.value = false
}

onBeforeUnmount(() => clearTimeout(ringTimer))
</script>

<template>
  <DefineBody>
    <div class="space-y-3">
      <div
        v-if="isDesktop"
        class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3"
      >
        <div class="flex items-center gap-2">
          <h2 class="text-base font-bold text-ink">{{ title }}</h2>
          <span
            v-if="effectiveUnread"
            class="rounded-pill bg-primary-soft px-2 py-0.5 text-xs font-bold text-primary-hover"
          >
            {{ effectiveUnread }}
          </span>
        </div>

        <BellToggle
          v-if="showPushToggle"
          :active="pushActive"
          :disabled="pushDisabled"
          :active-label="pushActiveLabel"
          :inactive-label="pushInactiveLabel"
          @toggle="emit('toggle-push')"
        />
      </div>

      <div
        v-else-if="showPushToggle"
        class="flex items-center justify-between gap-3 rounded-md border border-border bg-bg p-3"
      >
        <p class="text-sm font-medium text-ink-soft">Avisos en este dispositivo</p>
        <BellToggle
          :active="pushActive"
          :disabled="pushDisabled"
          :active-label="pushActiveLabel"
          :inactive-label="pushInactiveLabel"
          @toggle="emit('toggle-push')"
        />
      </div>

      <ul v-if="notifications.length" class="space-y-2">
        <li v-for="item in notifications" :key="item.id">
          <SwipeRow
            :actions="itemActions(item)"
            :action-width="swipeActionWidth"
            :swipe-ratio="swipeRatio"
            :velocity-threshold="swipeVelocity"
            :elastic="swipeElastic"
            :disabled="swipeDisabled"
            :unread="isUnread(item)"
            @action="(actionId) => onRowAction(item, actionId)"
          >
            <slot name="item" :item="item" :unread="isUnread(item)">
              <div class="flex cursor-pointer items-start gap-2.5" @click="onSelect(item)">
                <span
                  class="grid size-9 shrink-0 place-items-center rounded-full"
                  :class="isUnread(item) ? 'bg-primary-soft text-primary-hover' : 'bg-bg text-ink-soft'"
                  aria-hidden="true"
                >
                  <component :is="item.icon ?? PhBell" :size="18" />
                </span>
                <div class="min-w-0 flex-1">
                  <div class="flex items-center justify-between gap-2">
                    <p class="flex items-center gap-1.5 truncate text-sm font-semibold text-ink">
                      <span v-if="isUnread(item)" class="size-2 shrink-0 rounded-full bg-primary" aria-hidden="true" />
                      <span class="truncate">{{ item.title }}</span>
                    </p>
                    <span v-if="item.time || item.createdAt" class="shrink-0 text-xs text-ink-soft">
                      {{ item.time || item.createdAt }}
                    </span>
                  </div>
                  <p v-if="item.body" class="mt-0.5 line-clamp-2 text-xs text-ink-soft">{{ item.body }}</p>
                </div>
              </div>
            </slot>
          </SwipeRow>
        </li>
      </ul>

      <div v-else class="flex flex-col items-center gap-2 rounded-md border border-border bg-bg px-4 py-6 text-center">
        <span class="grid size-11 place-items-center rounded-full bg-primary-soft text-primary-hover" aria-hidden="true">
          <PhBell :size="22" />
        </span>
        <p class="text-sm font-semibold text-ink">{{ emptyTitle }}</p>
        <p class="max-w-xs text-xs text-ink-soft">{{ emptyDescription }}</p>
      </div>
    </div>
  </DefineBody>

  <AppDropdown
    v-model:open="dropdownOpen"
    align="right"
    :width-class="widthClass"
    :max-height-class="maxHeightClass"
    panel-class="-right-14 sm:right-0"
    :label="title"
  >
    <template #trigger>
      <button
        type="button"
        :aria-label="buttonLabel"
        :aria-haspopup="isDesktop ? 'dialog' : 'true'"
        :aria-expanded="open"
        class="glass-liquid relative grid size-12 place-items-center rounded-full border border-surface/90 text-ink transition-transform active:scale-95"
        :class="open ? 'ring-2 ring-primary/35' : ''"
        @click="toggleMenu"
      >
        <span class="pointer-events-none absolute inset-0 rounded-full bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
        <motion.span
          class="relative inline-flex origin-top"
          :animate="ringing ? { rotate: [0, -18, 16, -12, 8, 0] } : { rotate: 0 }"
          :transition="{ duration: 0.5, ease: 'easeInOut' }"
        >
          <PhBell :size="22" aria-hidden="true" />
        </motion.span>
        <span
          v-if="effectiveUnread"
          class="absolute -top-1 -right-1 grid h-5 min-w-5 place-items-center rounded-pill bg-primary px-1 text-[11px] leading-none font-bold text-surface ring-2 ring-surface"
          aria-hidden="true"
        >
          {{ badgeLabel }}
        </span>
      </button>
    </template>

    <ReuseBody />
  </AppDropdown>

  <BottomSheet v-if="!isDesktop" v-model:open="open" :title="title">
    <ReuseBody />
  </BottomSheet>
</template>

<script setup>
// Unified floating Liquid Glass top bar for the worker and admin panels.
import { PhBell } from '@phosphor-icons/vue'
import { motion, useReducedMotion } from 'motion-v'
import { computed, onBeforeUnmount, ref } from 'vue'
import { RouterLink } from 'vue-router'
import BrandLogo from '@/components/layout/brand/BrandLogo.vue'
import PanelAccountSheet from '@/components/layout/panel/topbar/PanelAccountSheet.vue'
import PanelNotificationsSheet from '@/components/layout/panel/topbar/PanelNotificationsSheet.vue'
import UserAvatar from '@/components/shared/UserAvatar.vue'

const RING_MS = 550

const props = defineProps({
  user: { type: Object, default: null },
  notifications: { type: Array, default: () => [] },
})

const emit = defineEmits(['logout'])
const reducedMotion = useReducedMotion()
const notificationsOpen = ref(false)
const accountOpen = ref(false)
const ringing = ref(false)
let ringTimer = null

const unreadCount = computed(() => props.notifications.filter((item) => !item.readAt).length)

function openNotifications() {
  if (!reducedMotion.value) {
    ringing.value = true
    clearTimeout(ringTimer)
    ringTimer = setTimeout(() => (ringing.value = false), RING_MS)
  }
  notificationsOpen.value = true
}

onBeforeUnmount(() => clearTimeout(ringTimer))
</script>

<template>
  <header class="pointer-events-none sticky top-3 z-30 px-4 pt-3 lg:px-8">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-2">
      <RouterLink
        to="/"
        aria-label="Ir al sitio público"
        class="glass-liquid pointer-events-auto relative inline-flex min-h-12 items-center overflow-hidden rounded-pill border border-surface/90 px-3 transition-transform active:scale-95 sm:px-4"
      >
        <span class="pointer-events-none absolute inset-0 rounded-pill bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
        <BrandLogo class="relative origin-left scale-85 sm:scale-100" />
      </RouterLink>

      <div class="pointer-events-auto flex shrink-0 items-center gap-2">
        <button
          type="button"
          aria-label="Notificaciones"
          class="glass-liquid relative grid size-12 place-items-center overflow-hidden rounded-full border border-surface/90 text-ink transition-transform active:scale-95"
          @click="openNotifications"
        >
          <span class="pointer-events-none absolute inset-0 rounded-full bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
          <motion.span
            class="relative inline-flex origin-top"
            :animate="ringing ? { rotate: [0, -18, 16, -12, 8, 0] } : { rotate: 0 }"
            :transition="{ duration: 0.5, ease: 'easeInOut' }"
          >
            <PhBell :size="22" :weight="unreadCount ? 'fill' : 'regular'" aria-hidden="true" />
          </motion.span>
          <span v-if="unreadCount" class="absolute top-2.5 right-2.5 size-2.5 rounded-full bg-primary" aria-hidden="true" />
        </button>

        <button
          type="button"
          aria-label="Tu cuenta y sesión"
          class="glass-liquid relative grid size-12 place-items-center overflow-hidden rounded-full border border-surface/90 p-1 transition-transform active:scale-95"
          @click="accountOpen = true"
        >
          <span class="pointer-events-none absolute inset-0 rounded-full bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
          <UserAvatar :user="user" size="sm" class="relative" />
        </button>
      </div>
    </div>

    <PanelNotificationsSheet v-model:open="notificationsOpen" :notifications="notifications" />
    <PanelAccountSheet v-model:open="accountOpen" :user="user" @logout="emit('logout')" />
  </header>
</template>

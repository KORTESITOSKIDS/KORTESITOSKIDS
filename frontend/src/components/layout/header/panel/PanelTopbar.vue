<script setup>
// Unified floating Liquid Glass top bar for the worker and admin panels.
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import BrandLogo from '@/components/layout/brand/BrandLogo.vue'
import PanelAccountMenu from '@/components/layout/header/panel/PanelAccountMenu.vue'
import PanelNotificationsMenu from '@/components/layout/header/panel/PanelNotificationsMenu.vue'

defineProps({
  user: { type: Object, default: null },
  notifications: { type: Array, default: () => [] },
  notificationActions: { type: Array, default: undefined },
  unreadCount: { type: Number, default: null },
  pushActive: { type: Boolean, default: false },
  pushDisabled: { type: Boolean, default: false },
})

const emit = defineEmits(['logout', 'read', 'dismiss', 'action', 'select', 'toggle-push'])
const activeMenu = ref(null) // 'notifications' | 'account' | null

function bindMenu(name) {
  return computed({
    get: () => activeMenu.value === name,
    set: (value) => {
      if (value) activeMenu.value = name
      else if (activeMenu.value === name) activeMenu.value = null
    },
  })
}

const notificationsOpen = bindMenu('notifications')
const accountOpen = bindMenu('account')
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
        <PanelNotificationsMenu
          v-model:open="notificationsOpen"
          :notifications="notifications"
          :actions="notificationActions"
          :unread-count="unreadCount"
          :push-active="pushActive"
          :push-disabled="pushDisabled"
          @read="emit('read', $event)"
          @dismiss="emit('dismiss', $event)"
          @action="emit('action', $event)"
          @select="emit('select', $event)"
          @toggle-push="emit('toggle-push')"
        />

        <PanelAccountMenu
          v-model:open="accountOpen"
          :user="user"
          @logout="emit('logout')"
        />
      </div>
    </div>
  </header>
</template>

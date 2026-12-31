<script setup>
// Unified floating Liquid Glass top bar for the worker and admin panels.
import { computed, ref } from 'vue'
import PanelAccountMenu from '@/components/layout/header/panel/PanelAccountMenu.vue'
import PanelNotificationsMenu from '@/components/layout/header/panel/PanelNotificationsMenu.vue'
import HeaderBand from '@/components/layout/header/shared/HeaderBand.vue'
import HeaderBrandPill from '@/components/layout/header/shared/HeaderBrandPill.vue'
import { useHeaderScroll } from '@/composables/useHeaderScroll'

defineProps({
  user: { type: Object, default: null },
  notifications: { type: Array, default: () => [] },
  notificationActions: { type: Array, default: undefined },
  unreadCount: { type: Number, default: null },
  pushActive: { type: Boolean, default: false },
  pushDisabled: { type: Boolean, default: false },
  fullWidth: { type: Boolean, default: false },
})

const { scrolled } = useHeaderScroll()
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
  <header class="pointer-events-none sticky top-3 z-30 px-4 pt-3 lg:px-8" :class="{ '2xl:px-12': fullWidth }">
    <HeaderBand :visible="scrolled" />
    <div class="relative mx-auto flex items-center justify-between gap-2" :class="{ 'max-w-6xl': !fullWidth }">
      <HeaderBrandPill plain aria-label="Ir al sitio público" />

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

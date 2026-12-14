<script setup>
// Shell for the worker and admin panels: top bar + desktop dock / mobile tab bar.
import { computed, ref } from 'vue'
import LogoutConfirm from '@/components/auth/shared/LogoutConfirm.vue'
import PanelTopbar from '@/components/layout/header/panel/PanelTopbar.vue'
import BottomNav from '@/components/layout/navbar/BottomNav.vue'
import PanelDock from '@/components/layout/navbar/PanelDock.vue'
import { useToast } from '@/composables/useToast'
import { adminNav, workerNav } from '@/router/navigation'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const toast = useToast()
const items = computed(() => (session.isAdmin ? adminNav : workerNav))
const hasTabs = computed(() => items.value.length > 1)
const logoutOpen = ref(false)

function onTogglePush() {
  toast.info('Las notificaciones en tiempo real estarán disponibles próximamente.')
}
</script>

<template>
  <div class="min-h-dvh" :class="hasTabs ? 'pb-[calc(6rem+env(safe-area-inset-bottom))] lg:pb-28' : ''">
    <PanelTopbar :user="session.user" @logout="logoutOpen = true" @toggle-push="onTogglePush" />
    <main class="mx-auto max-w-6xl px-4 py-5 lg:px-8 lg:py-8">
      <RouterView />
    </main>
    <PanelDock v-if="hasTabs" :items="items" />
    <BottomNav v-if="hasTabs" :items="items" />
    <LogoutConfirm v-model:open="logoutOpen" />
  </div>
</template>

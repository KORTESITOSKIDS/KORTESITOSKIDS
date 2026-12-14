<script setup>
// Shell for the worker and admin panels: sidebar on desktop, top bar and tab bar on mobile.
import { computed, ref } from 'vue'
import PanelSidebar from '@/components/layout/panel/PanelSidebar.vue'
import PanelTopbar from '@/components/layout/panel/PanelTopbar.vue'
import BottomNav from '@/components/layout/BottomNav.vue'
import LogoutConfirm from '@/components/auth/shared/LogoutConfirm.vue'
import { adminNav, workerNav } from '@/router/navigation'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const items = computed(() => (session.isAdmin ? adminNav : workerNav))
const hasTabs = computed(() => items.value.length > 1)
const logoutOpen = ref(false)
</script>

<template>
  <div class="min-h-dvh lg:pl-64" :class="hasTabs ? 'pb-[calc(6rem+env(safe-area-inset-bottom))] lg:pb-0' : ''">
    <PanelSidebar :items="items" :user-name="session.user?.name ?? ''" @logout="logoutOpen = true" />
    <PanelTopbar :user-name="session.user?.name ?? ''" @logout="logoutOpen = true" />
    <main class="mx-auto max-w-5xl px-4 py-6 lg:px-8 lg:py-10">
      <RouterView />
    </main>
    <BottomNav v-if="hasTabs" :items="items" />
    <LogoutConfirm v-model:open="logoutOpen" />
  </div>
</template>

<script setup>
// Shell for the worker and admin panels: sidebar on desktop, top bar and tab bar on mobile.
import { computed } from 'vue'
import PanelSidebar from '@/components/layout/PanelSidebar.vue'
import PanelTopbar from '@/components/layout/PanelTopbar.vue'
import BottomNav from '@/components/layout/BottomNav.vue'
import { adminNav, workerNav } from '@/router/navigation'
import { useSessionStore } from '@/stores/session'
import { useToast } from '@/composables/useToast'

const session = useSessionStore()
const items = computed(() => (session.isAdmin ? adminNav : workerNav))
const hasTabs = computed(() => items.value.length > 1)
const toast = useToast()

async function logout() {
  if (session.loggingOut) return

  try {
    await session.logout()
  } catch (error) {
    toast.error(error.message)
  }
}
</script>

<template>
  <div class="min-h-dvh lg:pl-64" :class="hasTabs ? 'pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0' : ''">
    <PanelSidebar :items="items" :user-name="session.user?.name ?? ''" @logout="logout" />
    <PanelTopbar :user-name="session.user?.name ?? ''" @logout="logout" />
    <main class="mx-auto max-w-5xl px-4 py-6 lg:px-8 lg:py-10">
      <RouterView />
    </main>
    <BottomNav v-if="hasTabs" :items="items" />
  </div>
</template>

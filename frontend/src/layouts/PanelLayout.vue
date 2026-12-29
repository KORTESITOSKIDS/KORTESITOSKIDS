<script setup>
// Shell for the worker and admin panels: top bar + desktop dock / mobile tab bar.
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import LogoutConfirm from '@/components/auth/shared/LogoutConfirm.vue'
import PanelTopbar from '@/components/layout/header/panel/PanelTopbar.vue'
import BottomNav from '@/components/layout/navbar/BottomNav.vue'
import PanelDock from '@/components/layout/navbar/PanelDock.vue'
import { useFitViewport } from '@/composables/useFitViewport'
import { useToast } from '@/composables/useToast'
import { adminNav, workerNav } from '@/router/navigation'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const route = useRoute()
const toast = useToast()
const items = computed(() => (session.isAdmin ? adminNav : workerNav))
const hasTabs = computed(() => items.value.length > 1)
const fitViewport = useFitViewport()
const fullWidth = computed(() => route.meta.fullWidth === true)
const logoutOpen = ref(false)

function onTogglePush() {
  toast.info('Las notificaciones en tiempo real estarán disponibles próximamente.')
}
</script>

<template>
  <div
    :class="[
      fitViewport ? 'flex h-dvh flex-col' : 'min-h-dvh',
      hasTabs ? 'pb-[calc(6rem+env(safe-area-inset-bottom))]' : '',
      hasTabs && (fitViewport ? 'lg:pb-22' : 'lg:pb-28'),
    ]"
  >
    <PanelTopbar
      :user="session.user"
      :full-width="fullWidth"
      :class="{ 'shrink-0': fitViewport }"
      @logout="logoutOpen = true"
      @toggle-push="onTogglePush"
    />
    <main
      class="px-4 py-5 lg:px-8 lg:py-8"
      :class="[
        fullWidth ? '2xl:px-12' : 'mx-auto max-w-6xl',
        { 'flex min-h-0 w-full flex-1 flex-col': fitViewport, 'lg:pb-0': fitViewport && hasTabs },
      ]"
    >
      <RouterView />
    </main>
    <PanelDock v-if="hasTabs" :items="items" />
    <BottomNav v-if="hasTabs" :items="items" />
    <LogoutConfirm v-model:open="logoutOpen" />
  </div>
</template>

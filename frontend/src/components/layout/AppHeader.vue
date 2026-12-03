<script setup>
// Global header: brand and "Ingresar" on every screen size; navigation links on desktop only
// (mobile navigation lives in BottomNav). Logged-in staff see a shortcut to their panel instead.
import { PhSignIn, PhSignOut, PhUserCircle } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { isActive, publicNav } from '@/router/navigation'
import { useSessionStore } from '@/stores/session'
import BrandLogo from '@/components/layout/BrandLogo.vue'
import StripeDivider from '@/components/layout/StripeDivider.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'

const route = useRoute()
const session = useSessionStore()
const logoutError = ref('')

const account = computed(() => {
  if (session.isAdmin) return { to: '/admin', label: 'Mi panel', icon: PhUserCircle }
  if (session.isWorker) return { to: '/worker', label: 'Mi panel', icon: PhUserCircle }

  const query = route.name === 'login' ? route.query : { returnTo: route.fullPath }
  return { to: { name: 'login', query }, label: 'Ingresar', icon: PhSignIn }
})

async function logout() {
  logoutError.value = ''
  try {
    await session.logout()
  } catch (error) {
    logoutError.value = error.message
  }
}
</script>

<template>
  <header class="sticky top-0 z-30">
    <div class="bg-primary text-white">
      <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 lg:h-20 lg:px-8">
        <RouterLink to="/" aria-label="Kortesitos Kids, ir al inicio">
          <BrandLogo inverted />
        </RouterLink>

        <div class="flex items-center gap-1">
          <nav class="hidden items-center gap-1 lg:flex" aria-label="Principal">
            <RouterLink
              v-for="item in publicNav"
              :key="item.to"
              :to="item.to"
              class="inline-flex min-h-12 items-center rounded-pill px-5 font-medium transition-colors"
              :class="isActive(route.path, item) ? 'bg-primary-hover' : 'hover:bg-primary-hover'"
              :aria-current="isActive(route.path, item) ? 'page' : undefined"
            >
              {{ item.label }}
            </RouterLink>
          </nav>
          <button
            v-if="session.user?.role === 'client'"
            type="button"
            :disabled="session.loggingOut"
            class="inline-flex min-h-12 items-center gap-2 rounded-pill bg-surface px-4 font-bold text-primary transition-colors hover:bg-primary-soft disabled:opacity-60 lg:ml-3 lg:px-6"
            @click="logout"
          >
            <PhSignOut :size="20" weight="bold" aria-hidden="true" />
            {{ session.loggingOut ? 'Saliendo…' : 'Salir' }}
          </button>
          <RouterLink
            v-else
            :to="account.to"
            class="inline-flex min-h-12 items-center gap-2 rounded-pill bg-surface px-4 font-bold text-primary transition-colors hover:bg-primary-soft lg:ml-3 lg:px-6"
          >
            <component :is="account.icon" :size="20" weight="bold" aria-hidden="true" />
            {{ account.label }}
          </RouterLink>
        </div>
      </div>
    </div>
    <StripeDivider />
    <ErrorMessage :message="logoutError" class="mx-4 mt-2" />
  </header>
</template>

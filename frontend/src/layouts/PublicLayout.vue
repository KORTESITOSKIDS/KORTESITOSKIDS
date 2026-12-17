<script setup>
// Shell for public pages: header, page content, footer and mobile tab bar.
import { computed } from 'vue'
import AppFooter from '@/components/layout/footer/AppFooter.vue'
import PublicHeader from '@/components/layout/header/public/PublicHeader.vue'
import BottomNav from '@/components/layout/navbar/BottomNav.vue'
import { publicTabs } from '@/router/navigation'
import { useAccountLink } from '@/composables/useAccountLink'

const account = useAccountLink()
const tabs = computed(() => [...publicTabs, account.value])
</script>

<template>
  <div class="flex min-h-dvh flex-col">
    <PublicHeader />
    <main class="flex-1">
      <RouterView />
    </main>
    <AppFooter />
    <!-- Keeps the end of the footer visible above the floating tab bar. -->
    <div class="h-[calc(6rem+env(safe-area-inset-bottom))] bg-surface lg:hidden" aria-hidden="true" />
    <BottomNav :items="tabs" />
  </div>
</template>

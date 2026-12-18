<script setup>
// Shell for public pages: header, page content, footer and mobile tab bar (or the page's own booking bar).
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppFooter from '@/components/layout/footer/AppFooter.vue'
import PublicHeader from '@/components/layout/header/public/PublicHeader.vue'
import BottomNav from '@/components/layout/navbar/BottomNav.vue'
import { publicTabs } from '@/router/navigation'
import { useAccountLink } from '@/composables/useAccountLink'

const route = useRoute()
const account = useAccountLink()
const ownBar = computed(() => Boolean(route.meta.bookingBar))
const tabs = computed(() => [...publicTabs, account.value])
</script>

<template>
  <div class="flex min-h-dvh flex-col">
    <PublicHeader />
    <main class="flex-1">
      <RouterView />
    </main>
    <AppFooter />
    <!-- Keeps the end of the footer visible above the floating bar. -->
    <div
      class="bg-surface lg:hidden"
      :class="ownBar ? 'h-[calc(11rem+env(safe-area-inset-bottom))]' : 'h-[calc(6rem+env(safe-area-inset-bottom))]'"
      aria-hidden="true"
    />
    <BottomNav v-if="!ownBar" :items="tabs" />
  </div>
</template>

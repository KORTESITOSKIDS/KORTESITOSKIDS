<script setup>
// Shell for public pages: header, page content, footer and mobile tab bar.
import AppFooter from '@/components/layout/AppFooter.vue'
import AppHeader from '@/components/layout/AppHeader.vue'
import BottomNav from '@/components/layout/BottomNav.vue'
import { publicNav } from '@/router/navigation'
</script>

<template>
  <!-- Bottom padding keeps the footer visible above the fixed mobile tab bar. -->
  <div class="flex min-h-dvh flex-col pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0">
    <AppHeader />
    <main class="flex-1">
      <RouterView />
    </main>
    <AppFooter />
    <BottomNav :items="publicNav" />
  </div>
</template>

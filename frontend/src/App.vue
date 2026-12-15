<script setup>
import { onMounted } from 'vue'
import AppLoadingScreen from '@/components/layout/brand/AppLoadingScreen.vue'
import AppToaster from '@/components/ui/overlays/AppToaster.vue'
import { startLenis } from '@/composables/useLenis'
import { useLoadingScreen } from '@/composables/useLoadingScreen'

const loading = useLoadingScreen()

onMounted(startLenis)
</script>

<template>
  <RouterView />
  <AppToaster />
  <AppLoadingScreen
    :open="loading.open.value"
    :title="loading.title.value"
    :subtitle="loading.subtitle.value"
    :variant="loading.variant.value"
  />
</template>

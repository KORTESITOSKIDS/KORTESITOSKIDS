<script setup>
import { onMounted } from 'vue'
import { startLenis } from '@/composables/useLenis'
import AppToaster from '@/components/ui/overlays/AppToaster.vue'

onMounted(startLenis)
</script>

<template>
  <RouterView />
  <AppToaster />
</template>

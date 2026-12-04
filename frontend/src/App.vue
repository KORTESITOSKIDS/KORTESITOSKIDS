<script setup>
import { onMounted } from 'vue'
import { startLenis } from '@/composables/useLenis'
import AppToaster from '@/components/ui/AppToaster.vue'

onMounted(startLenis)
</script>

<template>
  <RouterView />
  <AppToaster />
</template>

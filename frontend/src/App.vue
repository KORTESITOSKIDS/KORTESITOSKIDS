<script setup>
import { onMounted } from 'vue'
import { startLenis } from '@/composables/useLenis'

onMounted(startLenis)
</script>

<template>
  <RouterView />
</template>

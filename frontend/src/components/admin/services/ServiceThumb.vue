<script setup>
import FallbackImage from '@/components/ui/display/FallbackImage.vue'
import { withDefault } from '@/lib/images'

defineProps({
  image: { type: String, default: null },
  fallback: { type: String, default: null },
})
</script>

<template>
  <FallbackImage :sources="withDefault(image, fallback)" loading="lazy" class="shrink-0 rounded-sm bg-primary-soft object-cover" />
</template>

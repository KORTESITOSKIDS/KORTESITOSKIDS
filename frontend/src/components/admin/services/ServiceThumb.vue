<script setup>
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'

const props = defineProps({
  image: { type: String, default: null },
  fallback: { type: String, default: DEFAULT_CATEGORY_IMAGE },
})

// A broken photo falls back to its category image, then to the default one.
function recover(event) {
  const image = event.currentTarget
  const current = image.getAttribute('src')
  if (current !== props.fallback && current !== DEFAULT_CATEGORY_IMAGE) image.src = props.fallback
  else if (current !== DEFAULT_CATEGORY_IMAGE) image.src = DEFAULT_CATEGORY_IMAGE
}
</script>

<template>
  <img
    :key="image || fallback"
    :src="image || fallback"
    alt=""
    loading="lazy"
    class="shrink-0 rounded-sm bg-primary-soft object-cover"
    @error="recover"
  />
</template>

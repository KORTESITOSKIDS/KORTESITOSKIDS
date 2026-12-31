<script setup>
// Cream band behind a floating header once the page scrolls, so the logo never sits over the content.
defineProps({
  visible: { type: Boolean, default: false },
})
</script>

<template>
  <div
    class="absolute inset-x-0 -top-3 -bottom-3 bg-bg/90 shadow-sm backdrop-blur-md transition-opacity duration-200 motion-reduce:transition-none"
    :class="visible ? 'opacity-100' : 'opacity-0'"
    aria-hidden="true"
  />
</template>

<script setup>
// The brand: the Ko of the storefront sign.
import logoKo from '@/assets/image/brand/logo-ko.svg'

defineProps({
  size: { type: String, default: 'sm' }, // sm: headers · md: footer and sign-in
})
</script>

<template>
  <img
    :src="logoKo"
    alt="Kortesitos Kids"
    width="64"
    height="64"
    class="shrink-0"
    :class="size === 'sm' ? 'size-9 sm:size-10' : 'size-16'"
  />
</template>

<script setup>
// The brand as in the Pasarela design: the Ko on top and «Kortesitos Kids» under it.
import BrandLogo from '@/components/layout/brand/BrandLogo.vue'
import logoKo from '@/assets/image/brand/logo-ko.svg'

defineProps({
  size: { type: String, default: 'sm' }, // sm: headers · md: footer and sign-in
  onDark: { type: Boolean, default: false },
})
</script>

<template>
  <span class="inline-flex flex-col items-center" :class="size === 'sm' ? 'gap-0.5' : 'gap-2'">
    <img
      :src="logoKo"
      alt=""
      width="64"
      height="64"
      class="shrink-0"
      :class="size === 'sm' ? 'size-9 sm:size-10' : 'size-16'"
    />
    <BrandLogo :size="size" :on-dark="onDark" />
  </span>
</template>

<script setup>
// "Kortesitos Kids" in one line with the multicolor letters of the storefront sign.
// inverted: on the magenta header, letters get a white outline (like the sign) so every color stays visible.
import { brandLetters } from '@/components/layout/brandLetters'

defineProps({ inverted: { type: Boolean, default: false } })
</script>

<template>
  <span class="inline-flex items-baseline gap-1.5 whitespace-nowrap font-bold leading-none">
    <span class="sr-only">Kortesitos Kids</span>
    <span aria-hidden="true" class="text-2xl tracking-[-0.01em]" :class="inverted ? 'logo-sticker' : 'logo-soft'">
      <span
        v-for="(letter, i) in brandLetters"
        :key="i"
        class="inline-block"
        :class="[letter.color, i % 2 ? '-translate-y-[0.06em]' : '']"
      >{{ letter.char }}</span>
    </span>
    <span aria-hidden="true" class="text-xl" :class="inverted ? 'text-white' : 'text-primary'">Kids</span>
  </span>
</template>

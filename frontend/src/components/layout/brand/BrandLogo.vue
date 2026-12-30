<script setup>
// The «Kortesitos Kids» letters of the storefront sign. onDark: «Kids» in cream for black backgrounds.
import { brandLetters } from '@/components/layout/brand/brandLetters'

defineProps({
  size: { type: String, default: 'md' }, // sm | md
  onDark: { type: Boolean, default: false },
})

const SIZES = {
  sm: { letters: 'text-sm', kids: 'text-xs', gap: 'gap-1' },
  md: { letters: 'text-2xl', kids: 'text-xl', gap: 'gap-1.5' },
}
</script>

<template>
  <span class="inline-flex items-baseline whitespace-nowrap font-bold leading-none" :class="SIZES[size].gap">
    <span class="sr-only">Kortesitos Kids</span>
    <span aria-hidden="true" class="logo-soft tracking-[-0.01em]" :class="SIZES[size].letters">
      <span
        v-for="(letter, i) in brandLetters"
        :key="i"
        class="inline-block"
        :class="[letter.color, i % 2 ? '-translate-y-[0.06em]' : '']"
      >{{ letter.char }}</span>
    </span>
    <span aria-hidden="true" :class="[onDark ? 'text-on-dark' : 'text-magenta', SIZES[size].kids]">Kids</span>
  </span>
</template>

<script setup>
// inverted: white outline for magenta backgrounds; compact: fits narrow 360 px mobile headers.
import { brandLetters } from '@/components/layout/brand/brandLetters'

defineProps({
  inverted: { type: Boolean, default: false },
  compact: { type: Boolean, default: false },
})
</script>

<template>
  <span
    class="inline-flex items-baseline whitespace-nowrap font-bold leading-none"
    :class="compact ? 'gap-1 sm:gap-1.5' : 'gap-1.5'"
  >
    <span class="sr-only">Kortesitos Kids</span>
    <span
      aria-hidden="true"
      class="tracking-[-0.01em]"
      :class="[inverted ? 'logo-sticker' : 'logo-soft', compact ? 'text-xl sm:text-2xl' : 'text-2xl']"
    >
      <span
        v-for="(letter, i) in brandLetters"
        :key="i"
        class="inline-block"
        :class="[letter.color, i % 2 ? '-translate-y-[0.06em]' : '']"
      >{{ letter.char }}</span>
    </span>
    <span
      aria-hidden="true"
      :class="[inverted ? 'text-white' : 'text-primary', compact ? 'text-base sm:text-xl' : 'text-xl']"
    >Kids</span>
  </span>
</template>

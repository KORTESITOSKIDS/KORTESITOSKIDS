<script setup>
import { brandLetters as letters } from '@/components/layout/brand/brandLetters'
</script>

<template>
  <div class="@container select-none" aria-hidden="true">
    <!-- 22cqw fills the container; 0.72em crops the letters on purpose. -->
    <p
      class="h-[0.72em] overflow-hidden whitespace-nowrap font-bold leading-none tracking-[-0.02em] [text-shadow:0_0.03em_0_rgb(30_16_51/0.12)]"
      style="font-size: 22cqw"
    >
      <span
        v-for="(letter, i) in letters"
        :key="i"
        class="inline-block"
        :class="[letter.color, i % 2 ? '-translate-y-[0.04em]' : '']"
      >{{ letter.char }}</span>
    </p>
  </div>
</template>

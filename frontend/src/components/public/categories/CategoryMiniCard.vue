<script setup>
// Small category tile on its pastel: the name in the middle; the current one has a dark border and «Estás aquí».
import { RouterLink } from 'vue-router'

defineProps({
  category: { type: Object, required: true },
  current: { type: Boolean, default: false },
  tone: { type: String, default: 'bg-linen' },
})
</script>

<template>
  <RouterLink
    :to="{ name: 'category', params: { slug: category.slug } }"
    :aria-current="current ? 'page' : undefined"
    class="flex aspect-square flex-col items-center justify-center gap-1 rounded-md border-[3px] p-2 text-center leading-tight font-bold text-ink outline-none transition duration-300 focus-visible:ring-4 focus-visible:ring-ink motion-safe:hover:-translate-y-1"
    :class="[tone, current ? 'border-ink' : 'border-transparent']"
  >
    <span class="line-clamp-3 w-full wrap-break-word">{{ category.name }}</span>
    <span v-if="current" class="text-sm font-semibold text-ink-soft">Estás aquí</span>
  </RouterLink>
</template>

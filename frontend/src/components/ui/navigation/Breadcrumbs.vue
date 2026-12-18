<script setup>
import { PhCaretRight } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'

defineProps({
  items: { type: Array, required: true },
})
</script>

<template>
  <nav aria-label="Ruta de navegación">
    <ol class="flex flex-wrap items-center gap-x-2 text-sm text-ink-soft">
      <li v-for="(item, index) in items" :key="index" class="flex min-w-0 items-center gap-2">
        <PhCaretRight v-if="index > 0" :size="14" class="shrink-0" aria-hidden="true" />
        <RouterLink
          v-if="index < items.length - 1 && item.to"
          :to="item.to"
          class="inline-flex min-h-12 items-center rounded-sm hover:text-primary-hover hover:underline focus-visible:outline-2 focus-visible:outline-primary"
        >
          {{ item.label }}
        </RouterLink>
        <span
          v-else
          :aria-current="index === items.length - 1 ? 'page' : undefined"
          class="inline-flex min-h-12 items-center font-medium text-ink"
        >
          {{ item.label }}
        </span>
      </li>
    </ol>
  </nav>
</template>

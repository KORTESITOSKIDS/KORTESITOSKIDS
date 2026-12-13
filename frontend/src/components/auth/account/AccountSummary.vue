<script setup>
import { initial } from '@/lib/text'

defineProps({
  name: { type: String, required: true },
  email: { type: String, required: true },
})
</script>

<template>
  <div class="flex items-center gap-4 lg:flex-col lg:items-start lg:gap-3">
    <span
      class="grid size-14 shrink-0 place-items-center rounded-pill bg-primary-soft text-xl font-bold text-primary-hover"
      aria-hidden="true"
    >
      {{ initial(name) }}
    </span>
    <div class="min-w-0">
      <p class="text-lg font-semibold wrap-break-word text-ink">{{ name }}</p>
      <p class="text-sm wrap-anywhere text-ink-soft">{{ email }}</p>
    </div>
  </div>
</template>

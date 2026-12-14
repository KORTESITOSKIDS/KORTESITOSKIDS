<script setup>
import { useId } from 'vue'

defineProps({
  label: { type: String, required: true },
  percent: { type: Number, default: null },
})

const labelId = useId()
</script>

<template>
  <div class="space-y-2 rounded-sm bg-bg p-3">
    <div class="flex flex-wrap items-center justify-between gap-x-3 text-sm font-medium text-ink">
      <span :id="labelId" role="status">{{ label }}</span>
      <span v-if="percent !== null" aria-hidden="true" class="text-primary-hover tabular-nums">{{ percent }} %</span>
    </div>
    <div
      role="progressbar"
      :aria-labelledby="labelId"
      :aria-valuenow="percent ?? undefined"
      class="h-2 overflow-hidden rounded-pill bg-primary-soft"
    >
      <div
        v-if="percent !== null"
        :style="{ width: `${percent}%` }"
        class="h-full rounded-pill bg-primary motion-safe:transition-[width] motion-safe:duration-200"
      />
      <div v-else class="h-full w-1/3 rounded-pill bg-primary motion-safe:animate-pulse" />
    </div>
  </div>
</template>

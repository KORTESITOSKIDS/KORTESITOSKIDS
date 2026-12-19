<script setup>
// How long a service takes: one filled clock per hour and a half-filled one for the last 30 minutes.
import { computed } from 'vue'
import { formatDuration, splitDuration } from '@/lib/dateTime'

const props = defineProps({
  minutes: { type: Number, required: true },
})

const duration = computed(() => splitDuration(props.minutes))
</script>

<template>
  <p class="flex items-center gap-2 font-semibold whitespace-nowrap text-ink">
    <span class="flex gap-0.5" aria-hidden="true">
      <svg v-for="n in duration.hours" :key="n" viewBox="0 0 40 40" class="size-6 stroke-ink stroke-3 sm:size-7 lg:size-8">
        <circle cx="20" cy="20" r="17" class="fill-aqua" />
        <path d="M20 9v11h7" class="fill-none" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
      <svg v-if="duration.minutes" viewBox="0 0 40 40" class="size-6 stroke-ink stroke-3 sm:size-7 lg:size-8">
        <circle cx="20" cy="20" r="17" class="fill-surface" />
        <path d="M20 3a17 17 0 0 1 0 34Z" class="fill-aqua" />
        <path d="M20 10v20" class="fill-none" stroke-linecap="round" />
      </svg>
    </span>
    {{ formatDuration(minutes) }}
  </p>
</template>

<script setup>
// Business hours as a list: one row per group of days.
import { PhClock } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { parseHours } from '@/lib/format'

const props = defineProps({
  hours: { type: String, default: '' },
  iconSize: { type: Number, default: 20 },
})

const rows = computed(() => parseHours(props.hours))
</script>

<template>
  <div class="flex items-start gap-2">
    <PhClock :size="iconSize" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />
    <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
      <template v-for="(row, index) in rows" :key="index">
        <dt v-if="row.days" class="whitespace-nowrap font-medium">{{ row.days }}</dt>
        <dd :class="row.days ? 'whitespace-nowrap' : 'col-span-2'">{{ row.time }}</dd>
      </template>
    </dl>
  </div>
</template>

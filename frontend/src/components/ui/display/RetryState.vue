<script setup>
// What stays on the page when something failed to load (the message goes in a toast): an icon and «Reintentar».
import { PhArrowClockwise, PhCloudSlash } from '@phosphor-icons/vue'
import AppButton from '@/components/ui/controls/AppButton.vue'

const emit = defineEmits(['retry'])
</script>

<template>
  <div class="flex flex-col items-center gap-5 py-10 text-center">
    <span class="grid size-24 place-items-center rounded-full bg-sand text-ink" aria-hidden="true"><PhCloudSlash :size="40" /></span>
    <AppButton @click="emit('retry')"><PhArrowClockwise :size="20" aria-hidden="true" /> Reintentar</AppButton>
  </div>
</template>

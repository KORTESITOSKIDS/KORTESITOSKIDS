<script setup>
// Error text always comes with an icon (the error red is close to the brand magenta).
import { PhWarningCircle } from '@phosphor-icons/vue'

defineProps({ message: { type: String, default: '' } })
</script>

<template>
  <p v-if="message" role="alert" class="flex items-start gap-2 rounded-sm bg-error-bg p-3 text-sm font-medium text-error">
    <PhWarningCircle :size="20" weight="fill" class="shrink-0" aria-hidden="true" />
    {{ message }}
  </p>
</template>

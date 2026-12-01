<script setup>
import { RouterLink } from 'vue-router'
import { getBusinessSync } from '../../api'
import { directionsUrl } from '../../lib/maps'

defineProps({ message: { type: Object, required: true } })
</script>

<template>
  <div class="flex" :class="message.from === 'user' ? 'justify-end' : 'justify-start'">
    <div
      class="max-w-[85%] whitespace-pre-line rounded-md px-4 py-2.5"
      :class="message.from === 'user' ? 'rounded-br-sm bg-success-bg text-ink' : 'rounded-bl-sm bg-surface text-ink'"
    >
      {{ message.text }}
      <RouterLink
        v-if="message.action === 'book'"
        to="/book"
        class="mt-2 flex min-h-12 items-center justify-center rounded-pill bg-primary px-4 font-bold text-white"
      >
        Reservar ahora
      </RouterLink>
      <a
        v-if="message.action === 'directions'"
        :href="directionsUrl(getBusinessSync().location)"
        target="_blank"
        rel="noopener noreferrer"
        class="mt-2 flex min-h-12 items-center justify-center rounded-pill bg-primary px-4 font-bold text-white"
      >
        Cómo llegar
      </a>
    </div>
  </div>
</template>

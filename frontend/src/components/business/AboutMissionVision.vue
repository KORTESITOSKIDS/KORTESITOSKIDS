<script setup>
import { PhEye, PhTarget } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import { useBusinessStore } from '@/stores/business'

const { business } = storeToRefs(useBusinessStore())

const blocks = computed(() =>
  business.value
    ? [
        { title: 'Misión', text: business.value.mission, icon: PhTarget, tile: 'bg-aqua' },
        { title: 'Visión', text: business.value.vision, icon: PhEye, tile: 'bg-yellow' },
      ]
    : [],
)
</script>

<template>
  <section v-if="blocks.length" class="mx-auto grid max-w-6xl gap-4 px-4 py-10 md:grid-cols-2 lg:px-8 lg:py-16">
    <article v-for="block in blocks" :key="block.title" class="space-y-4 rounded-lg border border-border bg-surface p-6 lg:p-8">
      <span class="grid size-14 place-items-center rounded-full text-ink" :class="block.tile" aria-hidden="true">
        <component :is="block.icon" :size="28" weight="duotone" />
      </span>
      <h2 class="text-xl lg:text-2xl">{{ block.title }}</h2>
      <p class="text-lg">{{ block.text }}</p>
    </article>
  </section>
</template>

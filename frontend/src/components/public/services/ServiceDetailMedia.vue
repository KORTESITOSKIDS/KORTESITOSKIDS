<script setup>
// Photo of the service page, with the way back to its category on mobile.
import { PhCaretLeft } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'

defineProps({
  image: { type: String, required: true },
  category: { type: Object, required: true },
})
</script>

<template>
  <div class="relative h-[clamp(12rem,calc(100dvh-26rem),28rem)] overflow-hidden bg-primary-soft lg:h-120">
    <img :src="image" alt="" class="size-full object-cover" />
    <RouterLink
      :to="`/categories/${category.slug}`"
      :aria-label="`Volver a ${category.name}`"
      class="glass-liquid absolute top-3 left-3 inline-flex min-h-12 items-center gap-1.5 rounded-pill pr-4.5 pl-3 font-semibold text-ink lg:hidden"
    >
      <PhCaretLeft :size="20" weight="bold" aria-hidden="true" />
      {{ category.name }}
    </RouterLink>
  </div>
</template>

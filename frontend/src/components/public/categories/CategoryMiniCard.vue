<script setup>
// Small category card; without a photo, or when it fails to load, its name fills the card.
import { ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

const props = defineProps({
  category: { type: Object, required: true },
  current: { type: Boolean, default: false },
})
const photoFailed = ref(false)

watch(() => props.category.image, () => {
  photoFailed.value = false
})
</script>

<template>
  <RouterLink
    :to="{ name: 'category', params: { slug: category.slug } }"
    :aria-current="current ? 'page' : undefined"
    class="relative block h-38 overflow-hidden rounded-md bg-primary-soft text-center leading-tight font-semibold text-ink shadow-[0_2px_8px_color-mix(in_srgb,var(--color-ink)_8%,transparent)] outline-none transition duration-300 after:pointer-events-none after:absolute after:inset-0 after:rounded-md after:ring-4 after:ring-inset focus-visible:after:ring-ink motion-safe:hover:-translate-y-1 lg:h-40"
    :class="current ? 'after:ring-primary' : 'after:ring-transparent'"
  >
    <template v-if="category.image && !photoFailed">
      <!-- Raised so the label covers less of the photo -->
      <FallbackImage :sources="[category.image]" draggable="false" class="absolute inset-x-0 -top-5 h-[calc(100%+--spacing(5))] w-full object-cover" @exhausted="photoFailed = true" />
      <span class="absolute inset-x-1.5 bottom-1.5 rounded-sm px-1 py-1.5 text-sm leading-tight" :class="current ? 'bg-primary-soft' : 'glass-label'">
        <span class="line-clamp-2 wrap-break-word">{{ category.name }}</span>
        <span v-if="current" class="block text-primary-hover">Estás aquí</span>
      </span>
    </template>
    <span v-else class="flex h-full flex-col items-center justify-center gap-1 p-1">
      <span class="line-clamp-4 w-full text-lg leading-tight wrap-break-word md:text-base xl:text-lg">{{ category.name }}</span>
      <span v-if="current" class="text-sm text-primary-hover">Estás aquí</span>
    </span>
  </RouterLink>
</template>

<script setup>
// Worker photo, or a colored circle with the initial when there is no photo.
import { computed } from 'vue'
import { avatarOf, initial } from '@/lib/text'

const props = defineProps({
  worker: { type: Object, required: true },
  size: { type: String, default: 'md' }, // sm | md | lg
})

const tiles = ['bg-yellow', 'bg-aqua', 'bg-sky', 'bg-lime', 'bg-orange', 'bg-primary-soft']
const photo = computed(() => avatarOf(props.worker))
const tile = computed(() => tiles[(props.worker.id - 1) % tiles.length])
const sizes = { sm: 'size-12 text-lg', md: 'size-14 text-2xl', lg: 'size-28 text-5xl' }
</script>

<template>
  <span class="grid shrink-0 place-items-center overflow-hidden rounded-full font-bold text-ink" :class="[sizes[size], photo ? '' : tile]">
    <img v-if="photo" :src="photo" :alt="`Foto de ${worker.name}`" class="size-full object-cover" />
    <span v-else aria-hidden="true">{{ initial(worker.name) }}</span>
  </span>
</template>

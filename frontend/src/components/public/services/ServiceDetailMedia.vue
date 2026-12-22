<script setup>
// Photo of the service page, with the way back to its category on mobile.
import { PhCaretLeft, PhPlay, PhImage } from '@phosphor-icons/vue'
import { ref, watch } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  image: { type: String, required: true },
  video: { type: String, default: null },
  category: { type: Object, required: true },
})
const playing = ref(false)
watch(() => props.video, () => { playing.value = false })
</script>

<template>
  <div class="relative h-[clamp(12rem,calc(100dvh-26rem),28rem)] overflow-hidden bg-primary-soft lg:h-120">
    <video v-if="video && playing" :src="video" controls autoplay playsinline preload="metadata" :poster="image" class="size-full bg-ink object-contain" aria-label="Video del servicio" />
    <img v-else :src="image" alt="" class="size-full object-cover" />
    <button
      v-if="video"
      type="button"
      class="glass-liquid absolute top-3 right-3 inline-flex min-h-12 items-center gap-1.5 rounded-pill px-4 font-semibold text-ink"
      @click="playing = !playing"
    >
      <PhImage v-if="playing" :size="20" aria-hidden="true" />
      <PhPlay v-else :size="20" weight="fill" aria-hidden="true" />
      {{ playing ? 'Ver foto' : 'Ver video' }}
    </button>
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

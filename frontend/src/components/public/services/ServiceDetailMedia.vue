<script setup>
// Photo of the service page, with the way back on mobile.
import { PhCaretLeft, PhPlay, PhImage } from '@phosphor-icons/vue'
import { ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

const props = defineProps({
  images: { type: Array, required: true },
  video: { type: String, default: null },
  back: { type: Object, required: true },
  tone: { type: String, default: 'bg-linen' },
  categoryName: { type: String, default: '' },
})
const playing = ref(false)
watch(() => props.video, () => { playing.value = false })
</script>

<template>
  <div class="relative h-[clamp(14rem,calc(100dvh-24rem),30rem)] overflow-hidden lg:h-full lg:min-h-100" :class="tone">
    <video v-if="video && playing" :src="video" controls autoplay playsinline preload="metadata" :poster="images.find(Boolean)" class="size-full bg-ink object-contain" aria-label="Video del servicio" />
    <FallbackImage v-else :sources="images" class="size-full object-cover" />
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
      :to="back.to"
      :aria-label="`Volver a ${back.label}`"
      class="glass-liquid absolute top-3 left-3 inline-flex min-h-12 items-center gap-1.5 rounded-pill pr-4.5 pl-3 font-bold text-ink lg:hidden"
    >
      <PhCaretLeft :size="20" weight="bold" aria-hidden="true" />
      {{ back.label }}
    </RouterLink>
    <span v-if="categoryName" class="absolute top-4 left-4 hidden rounded-pill bg-surface px-4 py-1.5 text-sm font-bold text-ink lg:block">{{ categoryName }}</span>
  </div>
</template>

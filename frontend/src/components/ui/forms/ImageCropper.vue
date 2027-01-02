<script setup>
// Frames a photo inside the circle it is shown in: drag, zoom and turn it before saving.
import { PhArrowClockwise, PhArrowCounterClockwise, PhMagnifyingGlassMinus, PhMagnifyingGlassPlus } from '@phosphor-icons/vue'
import { ref, useId, watch } from 'vue'
import { useImageCrop } from '@/composables/useImageCrop'
import { useToast } from '@/composables/useToast'
import { DEFAULT_CROP, MAX_CROP_ZOOM } from '@/lib/images'

const props = defineProps({
  src: { type: String, required: true },
  error: { type: Boolean, default: false },
})

const crop = defineModel('crop', { type: Object, default: () => ({ ...DEFAULT_CROP }) })
const toast = useToast()
const helpId = useId()
const frame = ref(null)
const size = ref(null)
const { handlers, onWheel, onKeydown, zoomAt, rotate, reset, framed, imageStyle } = useImageCrop(frame, size, crop)
const buttonStep = 0.25

watch(
  () => props.src,
  () => {
    size.value = null
    reset()
  },
  { immediate: true },
)

function onLoad(event) {
  size.value = { width: event.target.naturalWidth, height: event.target.naturalHeight }
}

function onError() {
  toast.error('No pudimos leer la imagen. Prueba con otra.')
}
</script>

<template>
  <div class="space-y-2">
    <div
      ref="frame"
      v-bind="handlers"
      class="relative mx-auto aspect-square w-full max-w-60 cursor-grab lg:max-w-68 touch-none overflow-hidden rounded-sm border bg-sand select-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:cursor-grabbing"
      :class="error ? 'border-error' : 'border-border'"
      tabindex="0"
      role="group"
      aria-label="Encuadre de la foto"
      :aria-describedby="helpId"
      @wheel="onWheel"
      @keydown="onKeydown"
    >
      <img :src="src" alt="" draggable="false" class="pointer-events-none absolute max-w-none" :style="imageStyle" @load="onLoad" @error="onError" />
      <span
        class="pointer-events-none absolute inset-0 rounded-full border-2 border-surface outline-[length:100vmax] outline-solid outline-ink/50"
        aria-hidden="true"
      />
    </div>
    <p :id="helpId" class="sr-only">
      Arrastra la foto para moverla. Acércala con dos dedos, con la rueda del mouse, con la barra o con las teclas + y −. Las flechas también la mueven.
    </p>

    <div class="flex items-center gap-1">
      <button
        type="button"
        aria-label="Alejar"
        class="grid size-12 shrink-0 place-items-center rounded-pill text-ink-soft hover:bg-sand disabled:opacity-40"
        :disabled="!size || crop.zoom <= 1"
        @click="zoomAt(crop.zoom - buttonStep)"
      >
        <PhMagnifyingGlassMinus :size="22" aria-hidden="true" />
      </button>
      <input
        type="range"
        min="1"
        :max="MAX_CROP_ZOOM"
        step="0.01"
        :value="crop.zoom"
        aria-label="Acercar la foto"
        class="h-12 min-w-0 flex-1 cursor-pointer accent-primary"
        :disabled="!size"
        @input="zoomAt(Number($event.target.value))"
      />
      <button
        type="button"
        aria-label="Acercar"
        class="grid size-12 shrink-0 place-items-center rounded-pill text-ink-soft hover:bg-sand disabled:opacity-40"
        :disabled="!size || crop.zoom >= MAX_CROP_ZOOM"
        @click="zoomAt(crop.zoom + buttonStep)"
      >
        <PhMagnifyingGlassPlus :size="22" aria-hidden="true" />
      </button>
    </div>

    <div class="flex flex-wrap items-center gap-1">
      <button
        type="button"
        class="inline-flex min-h-12 items-center gap-2 rounded-pill bg-sand px-4 font-medium text-primary-hover hover:bg-border"
        :disabled="!size"
        @click="rotate"
      >
        <PhArrowClockwise :size="20" aria-hidden="true" /> Girar
      </button>
      <button
        type="button"
        class="inline-flex min-h-12 items-center gap-2 px-4 text-sm text-ink-soft disabled:opacity-40"
        :disabled="!framed"
        @click="reset"
      >
        <PhArrowCounterClockwise :size="18" aria-hidden="true" /> Restablecer
      </button>
    </div>
  </div>
</template>

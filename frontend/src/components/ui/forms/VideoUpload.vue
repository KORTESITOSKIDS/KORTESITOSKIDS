<script setup>
import { PhTrash, PhUploadSimple, PhVideoCamera } from '@phosphor-icons/vue'
import { computed, onBeforeUnmount, ref, useId, watch } from 'vue'
import { useToast } from '@/composables/useToast'

const model = defineModel({ type: [String, File], default: null })
const validating = defineModel('validating', { type: Boolean, default: false })
defineProps({
  label: { type: String, default: 'Video' },
  error: { type: String, default: '' },
})

const MAX_BYTES = 10 * 1024 * 1024
const MAX_DURATION = 10
const toast = useToast()
const errorId = useId()
const input = ref(null)
const localPreview = ref(null)
const preview = computed(() => model.value instanceof File ? localPreview.value : model.value)
let active = true
let cancelValidation

watch(model, (video, _, onCleanup) => {
  if (!(video instanceof File)) {
    localPreview.value = null
    return
  }
  const url = URL.createObjectURL(video)
  localPreview.value = url
  onCleanup(() => URL.revokeObjectURL(url))
}, { immediate: true })

function readDuration(file) {
  return new Promise((resolve, reject) => {
    const video = document.createElement('video')
    const url = URL.createObjectURL(file)
    const finish = (duration) => {
      clearTimeout(timer)
      video.onloadedmetadata = null
      video.onerror = null
      video.removeAttribute('src')
      video.load()
      URL.revokeObjectURL(url)
      cancelValidation = null
      if (Number.isFinite(duration) && duration > 0) resolve(duration)
      else reject(new Error('No pudimos leer el video. Selecciona un MP4 válido.'))
    }
    const timer = setTimeout(() => finish(null), 10000)
    cancelValidation = () => finish(null)
    video.preload = 'metadata'
    video.onloadedmetadata = () => finish(video.videoWidth > 0 && video.videoHeight > 0 ? video.duration : null)
    video.onerror = () => finish(null)
    video.src = url
  })
}

async function onChange(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file || validating.value) return
  if (!/\.mp4$/i.test(file.name) || (file.type && file.type !== 'video/mp4')) {
    toast.error('Selecciona un video en formato MP4.')
    return
  }
  if (file.size <= 0 || file.size > MAX_BYTES) {
    toast.error('El video debe pesar entre 1 byte y 10 MB.')
    return
  }

  validating.value = true
  try {
    const duration = await readDuration(file)
    if (duration > MAX_DURATION) throw new Error('El video debe durar como máximo 10 segundos.')
    if (active) model.value = file
  } catch (error) {
    if (active) toast.error(error.message)
  } finally {
    if (active) validating.value = false
  }
}

onBeforeUnmount(() => {
  active = false
  cancelValidation?.()
})
</script>

<template>
  <div>
    <div class="flex items-baseline justify-between gap-2">
      <p class="field-label">{{ label }}</p>
      <span class="text-sm text-ink-soft">Opcional</span>
    </div>
    <div class="space-y-2">
      <div
        class="aspect-video overflow-hidden rounded-sm bg-bg sm:aspect-[4/3]"
        :class="[preview ? 'border' : 'border-2 border-dashed', error ? 'border-error' : 'border-border']"
      >
        <video v-if="preview" :key="preview" :src="preview" controls playsinline preload="metadata" class="size-full object-contain" aria-label="Vista previa del video" />
        <button
          v-else
          type="button"
          tabindex="-1"
          aria-hidden="true"
          class="flex size-full flex-col items-center justify-center gap-1.5 p-3 text-center text-ink-soft hover:bg-primary-soft"
          :disabled="validating"
          @click="input.click()"
        >
          <span class="grid size-12 place-items-center rounded-pill bg-primary-soft text-primary"><PhVideoCamera :size="24" /></span>
          <span class="font-semibold text-ink">{{ validating ? 'Validando…' : 'Agrega un video corto' }}</span>
          <span class="text-sm">Se muestra en la página del servicio.</span>
        </button>
      </div>
      <p class="text-sm text-ink-soft">MP4 · Hasta 10 segundos y 10 MB.</p>
      <div class="flex flex-wrap items-center justify-between gap-1">
        <button
          type="button"
          class="inline-flex min-h-12 items-center gap-2 rounded-pill bg-primary-soft px-4 font-medium text-primary-hover hover:bg-border"
          :disabled="validating"
          :aria-invalid="error ? 'true' : undefined"
          :aria-describedby="error ? errorId : undefined"
          @click="input.click()"
        >
          <PhUploadSimple :size="20" aria-hidden="true" />
          {{ validating ? 'Validando…' : model ? 'Cambiar video' : 'Seleccionar video' }}
        </button>
        <button v-if="model" type="button" class="inline-flex min-h-12 items-center gap-2 px-4 text-sm text-ink-soft" :disabled="validating" @click="model = null">
          <PhTrash :size="18" aria-hidden="true" /> Quitar
        </button>
      </div>
      <slot name="status" />
      <span v-if="error" :id="errorId" class="sr-only">{{ error }}</span>
      <input ref="input" type="file" accept="video/mp4,.mp4" class="hidden" tabindex="-1" aria-hidden="true" @change="onChange" />
    </div>
  </div>
</template>

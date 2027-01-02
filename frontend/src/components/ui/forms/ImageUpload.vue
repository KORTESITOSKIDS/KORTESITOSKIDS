<script setup>
import { PhImage, PhTrash, PhUploadSimple } from '@phosphor-icons/vue'
import { computed, ref, useId, useSlots, watch } from 'vue'
import { useToast } from '@/composables/useToast'
import { MAX_IMAGE_BYTES, resizeImage } from '@/lib/images'

const model = defineModel({ type: [String, File], default: null })
const props = defineProps({
  label: { type: String, default: 'Imagen' },
  hint: { type: String, default: '' },
  fallback: { type: String, default: null }, // shown when there is no image
  uploadOriginal: { type: Boolean, default: false },
  error: { type: String, default: '' },
  expanded: { type: Boolean, default: false },
  optional: { type: Boolean, default: false },
  showAction: { type: Boolean, default: false },
})

const originalTypes = ['image/jpeg', 'image/png', 'image/webp']
const toast = useToast()
const errorId = useId()
const input = ref(null)
const loading = ref(false)
const localPreview = ref(null)
const preview = computed(() => (model.value instanceof File ? localPreview.value : model.value) || props.fallback)
const slots = useSlots()
// The "editor" slot replaces the preview while a new file is chosen.
const editing = computed(() => Boolean(slots.editor && localPreview.value))

watch(model, (image, _, onCleanup) => {
  if (!(image instanceof File)) {
    localPreview.value = null
    return
  }

  const url = URL.createObjectURL(image)
  localPreview.value = url
  onCleanup(() => URL.revokeObjectURL(url))
}, { immediate: true })

async function onChange(event) {
  const file = event.target.files?.[0]
  event.target.value = '' // allows choosing the same file again
  if (!file) return

  if (props.uploadOriginal && (!/\.(jpe?g|png|webp)$/i.test(file.name) || (file.type && !originalTypes.includes(file.type)))) {
    toast.error('Sube una imagen JPG, PNG o WebP.')
    return
  }

  if (file.size > MAX_IMAGE_BYTES) {
    toast.error('La imagen pesa más de 10 MB. Elige una más liviana.')
    return
  }

  loading.value = true
  try {
    model.value = props.uploadOriginal ? file : await resizeImage(file)
  } catch (error) {
    toast.error(error.message)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <div class="flex items-baseline justify-between gap-2">
      <p class="field-label">{{ label }}</p>
      <span v-if="optional" class="text-sm text-ink-soft">Opcional</span>
    </div>
    <div :class="expanded ? 'space-y-2' : 'flex items-center gap-3'">
      <div :class="expanded ? (editing ? 'w-full space-y-2' : 'mx-auto w-full max-w-56 space-y-2 lg:max-w-none') : 'w-32 shrink-0'">
        <slot v-if="editing" name="editor" :src="localPreview" />
        <div v-else class="aspect-[4/3] overflow-hidden rounded-sm border bg-bg" :class="error ? 'border-error' : 'border-border'">
          <img v-if="preview" :src="preview" alt="" class="size-full object-cover" />
          <button
            v-else-if="expanded && !showAction"
            type="button"
            class="flex size-full flex-col items-center justify-center gap-2 text-ink-soft hover:bg-sand focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
            :disabled="loading"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? errorId : undefined"
            @click="input.click()"
          >
            <PhImage :size="28" aria-hidden="true" />
            {{ loading ? 'Procesando…' : 'Subir imagen' }}
          </button>
          <div v-else-if="expanded" class="flex size-full flex-col items-center justify-center gap-2 text-ink-soft">
            <PhImage :size="28" aria-hidden="true" />
            Vista previa de la imagen
          </div>
          <div v-else class="grid size-full place-items-center text-ink-soft"><PhImage :size="28" aria-hidden="true" /></div>
        </div>
        <slot name="status" />
      </div>
      <p v-if="expanded && hint" class="text-sm text-ink-soft">{{ hint }}</p>
      <div v-if="!expanded || preview || showAction" class="flex gap-1" :class="expanded ? 'flex-wrap items-center justify-between' : 'flex-col items-start'">
        <slot name="actions" />
        <button
          type="button"
          class="inline-flex min-h-12 items-center gap-2 rounded-pill bg-sand px-4 font-medium text-primary-hover hover:bg-border"
          :disabled="loading"
          :aria-invalid="error ? 'true' : undefined"
          :aria-describedby="error ? errorId : undefined"
          @click="input.click()"
        >
          <PhUploadSimple :size="20" aria-hidden="true" />
          {{ loading ? 'Procesando…' : model ? 'Cambiar imagen' : showAction ? 'Seleccionar imagen' : 'Subir imagen' }}
        </button>
        <button v-if="model" type="button" class="inline-flex min-h-12 items-center gap-2 px-4 text-sm text-ink-soft" :disabled="loading" @click="model = null">
          <PhTrash :size="18" aria-hidden="true" /> Quitar
        </button>
      </div>
    </div>
    <p v-if="!expanded && hint" class="mt-1 text-sm text-ink-soft">{{ hint }}</p>
    <span v-if="error" :id="errorId" class="sr-only">{{ error }}</span>
    <input ref="input" type="file" :accept="uploadOriginal ? originalTypes.join(',') : 'image/*'" class="hidden" tabindex="-1" aria-hidden="true" @change="onChange" />
  </div>
</template>

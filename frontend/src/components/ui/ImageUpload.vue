<script setup>
// Pick an image, preview it and remove it. The value is an image URL (or null).
import { PhImage, PhTrash, PhUploadSimple } from '@phosphor-icons/vue'
import { ref } from 'vue'
import { resizeImage } from '@/lib/images'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'

const model = defineModel({ type: String, default: null })
defineProps({
  label: { type: String, default: 'Imagen' },
  hint: { type: String, default: '' },
  fallback: { type: String, default: null }, // shown when there is no image
})

const input = ref(null)
const error = ref('')
const loading = ref(false)

async function onChange(event) {
  const file = event.target.files?.[0]
  event.target.value = '' // allows choosing the same file again
  if (!file) return
  error.value = ''
  loading.value = true
  try {
    model.value = await resizeImage(file)
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <p class="field-label">{{ label }}</p>
    <div class="flex items-center gap-3">
      <div class="aspect-[4/3] w-32 shrink-0 overflow-hidden rounded-sm border border-border bg-bg">
        <img v-if="model || fallback" :src="model || fallback" alt="" class="size-full object-cover" />
        <div v-else class="grid size-full place-items-center text-ink-soft"><PhImage :size="28" aria-hidden="true" /></div>
      </div>
      <div class="flex flex-col items-start gap-1">
        <button
          type="button"
          class="inline-flex min-h-12 items-center gap-2 rounded-pill bg-primary-soft px-4 font-medium text-primary-hover hover:bg-border"
          :disabled="loading"
          @click="input.click()"
        >
          <PhUploadSimple :size="20" aria-hidden="true" />
          {{ loading ? 'Procesando…' : model ? 'Cambiar imagen' : 'Subir imagen' }}
        </button>
        <button v-if="model" type="button" class="inline-flex min-h-12 items-center gap-2 px-4 text-sm text-ink-soft" @click="model = null">
          <PhTrash :size="18" aria-hidden="true" /> Quitar
        </button>
      </div>
    </div>
    <p v-if="hint" class="mt-1 text-sm text-ink-soft">{{ hint }}</p>
    <input ref="input" type="file" accept="image/*" class="hidden" tabindex="-1" aria-hidden="true" @change="onChange" />
    <ErrorMessage :message="error" class="mt-2" />
  </div>
</template>

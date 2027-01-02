<script setup>
// Window to add, change or remove a team photo; whoever opens it says where the photo is saved.
import { computed, ref, useId, watch } from 'vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { DEFAULT_CROP, cropImage } from '@/lib/images'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ImageCropper from '@/components/ui/forms/ImageCropper.vue'
import ImageUpload from '@/components/ui/forms/ImageUpload.vue'
import UploadProgress from '@/components/ui/forms/UploadProgress.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const props = defineProps({
  title: { type: String, required: true },
  photo: { type: String, default: null },
  save: { type: Function, required: true }, // (file or null to remove, onUploadProgress) => message
})

const open = defineModel('open', { type: Boolean, default: false })
const toast = useToast()
const { reportErrors } = useFormErrors()
const formId = useId()
const form = ref(null)
const image = ref(null)
const crop = ref({ ...DEFAULT_CROP })
const error = ref('')
const saving = ref(false)
const uploadStage = ref(null)
const uploadPercent = ref(null)

const removing = computed(() => image.value === null && Boolean(props.photo))
const choosing = computed(() => image.value instanceof File)
const changed = computed(() => choosing.value || removing.value)

watch(open, (isOpen) => {
  if (isOpen) image.value = props.photo
})

watch(image, () => {
  error.value = ''
})

function updateProgress({ loaded, total }) {
  if (!Number.isFinite(total) || total <= 0) return

  const sent = loaded >= total
  uploadStage.value = sent ? 'processing' : 'uploading'
  uploadPercent.value = sent ? null : Math.floor((loaded / total) * 100)
}

async function submit() {
  if (saving.value || !changed.value) return

  saving.value = true

  try {
    const file = choosing.value ? await cropImage(image.value, crop.value) : null
    if (file) uploadStage.value = 'uploading'
    toast.success(await props.save(file, updateProgress))
    open.value = false
  } catch (cause) {
    error.value = cause.fields?.image?.[0] ?? ''
    if (error.value) await reportErrors({ image: error.value }, form.value, { message: cause.message })
    else toast.error(cause.message)
  } finally {
    saving.value = false
    uploadStage.value = null
    uploadPercent.value = null
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" :title="title" :can-close="!saving">
    <form :id="formId" ref="form" :aria-busy="saving" novalidate @submit.prevent="submit">
      <fieldset :disabled="saving" class="min-w-0">
        <ImageUpload
          v-model="image"
          class="mx-auto w-full max-w-80"
          label="Foto"
          :hint="choosing ? '' : 'JPG, PNG o WebP de hasta 10 MB. En la app se ve dentro de un círculo.'"
          :error="error"
          upload-original
          expanded
        >
          <template #editor="{ src }">
            <ImageCropper v-model:crop="crop" :src="src" :error="Boolean(error)" />
          </template>
          <template #status>
            <UploadProgress
              v-if="uploadStage"
              :label="uploadStage === 'processing' ? 'Procesando y guardando la foto…' : 'Subiendo la foto…'"
              :percent="uploadPercent"
            />
          </template>
        </ImageUpload>
      </fieldset>
    </form>

    <template #footer>
      <AppButton block type="submit" :form="formId" :disabled="saving || !changed" class="disabled:opacity-60">
        {{ saving ? 'Guardando…' : removing ? 'Quitar foto' : 'Guardar foto' }}
      </AppButton>
    </template>
  </BottomSheet>
</template>

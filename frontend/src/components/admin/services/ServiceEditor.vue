<script setup>
import { computed, ref, useTemplateRef } from 'vue'
import ServiceFields from '@/components/admin/services/ServiceFields.vue'
import WorkerSelection from '@/components/admin/services/WorkerSelection.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ImageUpload from '@/components/ui/forms/ImageUpload.vue'
import VideoUpload from '@/components/ui/forms/VideoUpload.vue'
import UploadProgress from '@/components/ui/forms/UploadProgress.vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { errorSummary } from '@/lib/formErrors'
import { formatCOP, parseCOP } from '@/lib/format'
import { useServiceStore } from '@/stores/service'

const props = defineProps({
  service: { type: Object, default: null },
})
const emit = defineEmits(['saved', 'cancel'])
const store = useServiceStore()
const toast = useToast()
const { reportErrors } = useFormErrors()
const formElement = useTemplateRef('formElement')
const originalImage = props.service?.image_url ?? null
const originalVideo = props.service?.video_url ?? null
const originalWorkers = [...(props.service?.worker_ids ?? [])]
const fields = ref({
  name: props.service?.name ?? '',
  description: props.service?.description ?? '',
  price: props.service ? formatCOP(props.service.price) : '',
  duration_min: props.service?.duration_min ?? 30,
  active: props.service?.active ?? false,
  featured: props.service?.featured ?? false,
  image: originalImage,
  video: originalVideo,
  worker_ids: [...originalWorkers],
})
const busy = ref(false)
const validatingVideo = ref(false)
const uploadingVideo = computed(() => fields.value.video instanceof File)
const errors = ref({})
const uploadStage = ref(null)
const uploadPercent = ref(null)

const fieldNames = {
  name: 'el nombre',
  description: 'la descripción',
  price: 'el precio',
  duration_min: 'la duración',
  featured: 'el servicio destacado',
  image: 'la foto',
  video: 'el video',
  worker_ids: 'los trabajadores',
}

function updateProgress({ loaded, total }) {
  if (!Number.isFinite(total) || total <= 0) return
  const sent = loaded >= total
  uploadStage.value = sent ? 'processing' : 'uploading'
  uploadPercent.value = sent ? null : Math.floor((loaded / total) * 100)
}

async function showErrors(fieldErrors, message) {
  const grouped = {}
  for (const [key, messages] of Object.entries(fieldErrors)) {
    const field = key.split('.')[0]
    grouped[field] ??= messages
  }
  errors.value = Object.fromEntries(Object.entries(grouped).map(([field, messages]) => [field, messages[0]]))
  await reportErrors(errors.value, formElement.value, { message: message ?? errorSummary(grouped, fieldNames) })
}

async function submit() {
  if (busy.value || validatingVideo.value) return
  errors.value = {}
  const { name, description, duration_min, active, featured, image, video, worker_ids } = fields.value
  const price = parseCOP(fields.value.price)
  const invalid = {}

  if (!name.trim() || name.trim().length > 100) invalid.name = ['Escribe un nombre de hasta 100 caracteres.']
  if (active && !description.trim()) invalid.description = ['Escribe una descripción para activar el servicio.']
  if (price === null || price <= 0 || price > 2147483647) invalid.price = ['Ingresa un precio entre 1 y 2.147.483.647 pesos enteros.']
  if (![30, 60, 90, 120].includes(duration_min)) invalid.duration_min = ['Elige una duración válida.']

  if (Object.keys(invalid).length) {
    await showErrors(invalid)
    return
  }

  busy.value = true
  if (image instanceof File || video instanceof File) uploadStage.value = 'uploading'
  try {
    const payload = {
      name: name.trim(),
      description: description.trim() || null,
      price,
      duration_min,
      active,
      featured,
      image,
      video,
    }
    const workersChanged = worker_ids.length !== originalWorkers.length || worker_ids.some((id) => !originalWorkers.includes(id))
    if (!props.service || workersChanged) payload.worker_ids = [...worker_ids]

    if (props.service && originalImage && image === null) payload.remove_image = true
    if (props.service && originalVideo && video === null) payload.remove_video = true
    const { message } = props.service
      ? await store.update(props.service.reference, payload, updateProgress)
      : await store.create({ ...payload, category_slug: null }, updateProgress)
    toast.success(message)
    emit('saved')
  } catch (error) {
    busy.value = false
    if (error.fields) {
      await showErrors(error.fields, error.message)
    } else {
      toast.error(error.message)
    }
  } finally {
    busy.value = false
    uploadStage.value = null
    uploadPercent.value = null
  }
}
</script>

<template>
  <form ref="formElement" novalidate @submit.prevent="submit">
    <fieldset :disabled="busy" class="min-w-0 space-y-4">
      <div class="grid items-start gap-4 lg:grid-cols-[3fr_2fr]">
        <ServiceFields v-model="fields" :errors="errors" :disabled="busy" />
        <section class="min-w-0 space-y-4 rounded-md border border-border bg-surface p-4 lg:p-5" aria-label="Multimedia del servicio">
          <ImageUpload
            v-model="fields.image"
            label="Foto del servicio"
            hint="JPG, PNG o WebP · Hasta 10 MB."
            :error="errors.image"
            optional
            upload-original
            expanded
            show-action
          >
            <template #status>
              <UploadProgress
                v-if="uploadStage && !uploadingVideo"
                :label="uploadStage === 'processing' ? 'Procesando y guardando imagen…' : 'Subiendo imagen…'"
                :percent="uploadPercent"
              />
            </template>
          </ImageUpload>
          <VideoUpload v-model="fields.video" v-model:validating="validatingVideo" label="Video del servicio" :error="errors.video">
            <template #status>
              <UploadProgress
                v-if="uploadStage && uploadingVideo"
                :label="uploadStage === 'processing' ? 'Validando, comprimiendo y guardando archivos…' : 'Subiendo archivos…'"
                :percent="uploadPercent"
              />
            </template>
          </VideoUpload>
        </section>
      </div>
      <WorkerSelection v-model="fields.worker_ids" :assigned-workers="service?.workers ?? []" :error="errors.worker_ids" />
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton type="button" variant="secondary" :disabled="busy" @click="emit('cancel')">Cancelar</AppButton>
        <AppButton type="submit" :disabled="busy || validatingVideo">{{ busy ? 'Guardando…' : service ? 'Guardar cambios' : 'Crear servicio' }}</AppButton>
      </div>
    </fieldset>
  </form>
</template>

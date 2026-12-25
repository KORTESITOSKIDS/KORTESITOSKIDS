<script setup>
import { PhCheck } from '@phosphor-icons/vue'
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import { onBeforeRouteLeave, onBeforeRouteUpdate, useRouter } from 'vue-router'
import ServiceEditorHeader from '@/components/admin/services/ServiceEditorHeader.vue'
import ServiceFields from '@/components/admin/services/ServiceFields.vue'
import ServiceMedia from '@/components/admin/services/ServiceMedia.vue'
import ServicePublishing from '@/components/admin/services/ServicePublishing.vue'
import ServiceSaveBar from '@/components/admin/services/ServiceSaveBar.vue'
import WorkerSelection from '@/components/admin/services/WorkerSelection.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { errorSummary } from '@/lib/formErrors'
import { formatCOP, parseCOP } from '@/lib/format'
import { useServiceStore } from '@/stores/service'
import { useSessionStore } from '@/stores/session'

const props = defineProps({
  service: { type: Object, default: null },
})
const emit = defineEmits(['saved', 'cancel'])
const store = useServiceStore()
const session = useSessionStore()
const toast = useToast()
const router = useRouter()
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
const errors = ref({})
const uploadStage = ref(null)
const uploadPercent = ref(null)
const discardTarget = ref(null)
let leaving = false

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

function snapshot(value) {
  const file = (media) => (media instanceof File ? `${media.name}:${media.size}:${media.lastModified}` : media)
  return JSON.stringify([
    value.name.trim(),
    value.description.trim(),
    parseCOP(value.price),
    value.duration_min,
    value.active,
    value.featured,
    file(value.image),
    file(value.video),
    [...value.worker_ids].sort(),
  ])
}

const initialSnapshot = snapshot(fields.value)
const dirty = computed(() => snapshot(fields.value) !== initialSnapshot)
const saveLabel = computed(() => (busy.value ? 'Guardando…' : props.service ? 'Guardar cambios' : 'Crear servicio'))
const shortSaveLabel = computed(() => (busy.value ? 'Guardando…' : props.service ? 'Guardar' : 'Crear'))
const discardOpen = computed({
  get: () => discardTarget.value !== null,
  set: (open) => {
    if (!open) discardTarget.value = null
  },
})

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
  if (description.trim().length > 500) invalid.description = ['La descripción admite máximo 500 caracteres.']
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
      ? await store.update(props.service.reference, { ...payload, expected_version: props.service.version }, updateProgress)
      : await store.create({ ...payload, category_slug: null }, updateProgress)
    toast.success(message)
    leaving = true
    emit('saved')
  } catch (error) {
    if (error.status === 409) {
      toast.error(error.message)
      await store.loadDetail(props.service.reference)
    } else if (error.fields) {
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

function guardChanges(to) {
  if (leaving || !dirty.value) return true
  if (busy.value) {
    toast.info('Espera a que termine de guardarse el servicio.')
    return false
  }
  discardTarget.value = to.fullPath
  return false
}

function discard() {
  const target = discardTarget.value
  leaving = true
  discardTarget.value = null
  router.push(target)
}

function warnBeforeUnload(event) {
  if (leaving || session.loggingOut || (!dirty.value && !busy.value)) return
  event.preventDefault()
  event.returnValue = ''
}

onBeforeRouteLeave(guardChanges)
onBeforeRouteUpdate(guardChanges)
onMounted(() => window.addEventListener('beforeunload', warnBeforeUnload))
onBeforeUnmount(() => window.removeEventListener('beforeunload', warnBeforeUnload))
</script>

<template>
  <form ref="formElement" novalidate class="space-y-4 max-lg:pb-20 lg:space-y-5" @submit.prevent="submit">
    <ServiceEditorHeader
      :service="service"
      :dirty="dirty"
      :busy="busy"
      :save-disabled="validatingVideo"
      :save-label="saveLabel"
      @cancel="emit('cancel')"
    />
    <fieldset :disabled="busy" class="min-w-0 space-y-4 lg:space-y-5">
      <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:gap-5">
        <div class="min-w-0 space-y-4 lg:space-y-5">
          <ServiceFields v-model="fields" :errors="errors" />
          <ServiceMedia
            v-model:image="fields.image"
            v-model:video="fields.video"
            v-model:validating="validatingVideo"
            :errors="errors"
            :upload-stage="uploadStage"
            :upload-percent="uploadPercent"
          />
        </div>
        <div class="min-w-0 space-y-4 lg:space-y-5">
          <ServicePublishing
            v-model:active="fields.active"
            v-model:featured="fields.featured"
            :category-slug="service?.category_slug ?? null"
            :is-new="!service"
            :errors="errors"
          />
          <WorkerSelection v-model="fields.worker_ids" :assigned-workers="service?.workers ?? []" :error="errors.worker_ids" />
        </div>
      </div>
      <div class="hidden justify-end gap-3 border-t border-border pt-5 lg:flex">
        <AppButton variant="secondary" :disabled="busy" class="disabled:opacity-60" @click="emit('cancel')">Cancelar</AppButton>
        <AppButton type="submit" :disabled="busy || validatingVideo" class="disabled:opacity-60">
          <PhCheck :size="20" weight="bold" aria-hidden="true" /> {{ saveLabel }}
        </AppButton>
      </div>
    </fieldset>
    <ServiceSaveBar :dirty="dirty" :busy="busy" :save-disabled="validatingVideo" :save-label="shortSaveLabel" @cancel="emit('cancel')" />
  </form>
  <ConfirmSheet
    v-model:open="discardOpen"
    title="¿Descartar los cambios?"
    message="Lo que cambiaste en este servicio no se guardará."
    confirm-label="Descartar cambios"
    @confirm="discard"
  />
</template>

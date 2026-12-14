<script setup>
import { PhArrowUpRight, PhClock } from '@phosphor-icons/vue'
import { reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import ImageUpload from '@/components/ui/forms/ImageUpload.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import UploadProgress from '@/components/ui/forms/UploadProgress.vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { formatDateTime } from '@/lib/dateTime'
import { useCategoryStore } from '@/stores/category'

const props = defineProps({
  formId: { type: String, required: true },
  category: { type: Object, default: null },
})
const emit = defineEmits(['saved'])
const busy = defineModel('busy', { type: Boolean, default: false })
const dirty = defineModel('dirty', { type: Boolean, default: false })
const store = useCategoryStore()
const toast = useToast()
const { reportErrors } = useFormErrors()
const formElement = ref(null)
const errors = ref({})
const uploadPercent = ref(null)
const uploadStage = ref(null)

const initial = {
  name: props.category?.name ?? '',
  image: props.category?.image ?? null,
  active: props.category?.active ?? true,
}
const fields = reactive({ ...initial })

watch(fields, () => {
  dirty.value = fields.name !== initial.name || fields.image !== initial.image || fields.active !== initial.active
}, { flush: 'sync' })

function updateProgress({ loaded, total }) {
  if (!Number.isFinite(total) || total <= 0) return

  const sent = loaded >= total
  uploadStage.value = sent ? 'processing' : 'uploading'
  uploadPercent.value = sent ? null : Math.floor((loaded / total) * 100)
}

async function submit() {
  if (busy.value) return
  errors.value = {}
  const name = fields.name.trim()

  if (!name) {
    errors.value = { name: 'Escribe el nombre de la categoría.' }
    await reportErrors(errors.value, formElement.value, { message: errors.value.name })
    return
  }

  busy.value = true
  if (fields.image instanceof File) uploadStage.value = 'uploading'

  try {
    const { message } = await store.save(props.category?.id, {
      ...fields,
      name,
      removeImage: Boolean(props.category?.image) && fields.image === null,
    }, updateProgress)
    toast.success(message)
  } catch (error) {
    busy.value = false
    if (error.fields) {
      errors.value = Object.fromEntries(Object.entries(error.fields).map(([key, messages]) => [key, messages[0]]))
      await reportErrors(errors.value, formElement.value, { message: error.message })
    } else {
      toast.error(error.message)
    }
    return
  } finally {
    busy.value = false
    uploadStage.value = null
    uploadPercent.value = null
  }

  emit('saved')
}
</script>

<template>
  <form :id="formId" ref="formElement" class="space-y-4 pt-2" novalidate @submit.prevent="submit">
    <fieldset :disabled="busy" class="grid min-w-0 gap-4 lg:grid-cols-2 lg:grid-rows-[auto_1fr] lg:gap-x-5">
      <div class="min-w-0 lg:col-start-1 lg:row-start-1">
        <TextField
          id="category-name"
          v-model="fields.name"
          label="Nombre"
          placeholder="Ej. Cortes infantiles"
          :error="errors.name"
          maxlength="100"
          required
        />
      </div>
      <ImageUpload
        v-model="fields.image"
        class="min-w-0 lg:col-start-2 lg:row-span-2 lg:row-start-1"
        label="Imagen"
        hint="1200 × 900 px recomendados · JPG, PNG o WebP."
        :error="errors.image"
        optional
        upload-original
        expanded
      >
        <template #status>
          <UploadProgress
            v-if="uploadStage"
            :label="uploadStage === 'processing' ? 'Procesando y guardando imagen…' : 'Subiendo imagen…'"
            :percent="uploadPercent"
          />
        </template>
      </ImageUpload>
      <ToggleSwitch
        v-model="fields.active"
        class="rounded-sm border border-border bg-bg px-3 py-2 lg:col-start-1 lg:row-start-2 lg:self-start"
        label="Visible en el catálogo"
        :description="fields.active ? 'Los clientes pueden ver esta categoría.' : 'La categoría queda fuera del catálogo.'"
        tone="primary"
      />
    </fieldset>

    <div v-if="category?.updated_at || category?.active" class="flex flex-wrap items-center justify-between gap-x-3 text-sm">
      <p v-if="category.updated_at" class="flex items-center gap-2 text-ink-soft">
        <PhClock :size="16" class="shrink-0" aria-hidden="true" />
        <span>
          Última edición<span v-if="category.updated_by"> por {{ category.updated_by }}</span>
          <time :datetime="category.updated_at"> · {{ formatDateTime(category.updated_at) }}</time>
        </span>
      </p>
      <RouterLink
        v-if="category.active"
        :to="{ name: 'services', query: { category: category.slug } }"
        target="_blank"
        rel="noopener noreferrer"
        :aria-disabled="busy || undefined"
        :tabindex="busy ? -1 : undefined"
        class="inline-flex min-h-12 items-center gap-2 font-medium text-primary-hover aria-disabled:pointer-events-none aria-disabled:text-ink-soft"
      >
        Ver enlace público <PhArrowUpRight :size="16" aria-hidden="true" />
        <span class="sr-only">(abre en otra pestaña)</span>
      </RouterLink>
    </div>
  </form>
</template>

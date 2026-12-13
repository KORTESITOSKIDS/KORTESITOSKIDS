<script setup>
import { PhArrowUpRight, PhClock } from '@phosphor-icons/vue'
import { reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/AppButton.vue'
import ImageUpload from '@/components/ui/ImageUpload.vue'
import TextField from '@/components/ui/TextField.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'
import UploadProgress from '@/components/ui/UploadProgress.vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { formatDateTime } from '@/lib/dateTime'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import { useCategoryStore } from '@/stores/category'

const props = defineProps({ category: { type: Object, default: null } })
const emit = defineEmits(['saved', 'cancel'])
const busy = defineModel('busy', { type: Boolean, default: false })
const store = useCategoryStore()
const toast = useToast()
const { reportErrors } = useFormErrors()
const formElement = ref(null)
const errors = ref({})
const uploadPercent = ref(null)
const uploadStage = ref(null)

const fields = reactive({
  name: props.category?.name ?? '',
  image: props.category?.image ?? null,
  active: props.category?.active ?? true,
})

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
  <form ref="formElement" class="rounded-lg border border-border bg-surface p-4 sm:p-6" novalidate @submit.prevent="submit">
    <fieldset :disabled="busy" class="grid min-w-0 gap-6 lg:grid-cols-2">
      <div class="min-w-0 space-y-5">
        <TextField id="category-name" v-model="fields.name" label="Nombre" :error="errors.name" maxlength="100" required />
        <ToggleSwitch v-model="fields.active" label="Visible para los clientes" />

        <div v-if="category" class="space-y-3 border-t border-border pt-3">
          <RouterLink
            v-if="category.active"
            :to="{ name: 'services', query: { category: category.slug } }"
            :aria-disabled="busy || undefined"
            :tabindex="busy ? -1 : undefined"
            class="inline-flex min-h-12 items-center gap-2 font-medium text-primary-hover aria-disabled:pointer-events-none aria-disabled:text-ink-soft"
          >
            Ver enlace público <PhArrowUpRight :size="16" aria-hidden="true" />
          </RouterLink>
          <div v-if="category.updated_at" class="flex items-start gap-2 text-sm">
            <PhClock :size="18" class="mt-0.5 shrink-0 text-ink-soft" aria-hidden="true" />
            <div>
              <p class="font-medium text-ink">Última modificación</p>
              <p class="text-ink-soft">
                <span v-if="category.updated_by">{{ category.updated_by }} · </span>
                <time :datetime="category.updated_at">{{ formatDateTime(category.updated_at) }}</time>
              </p>
            </div>
          </div>
        </div>
      </div>

      <ImageUpload
        v-model="fields.image"
        label="Imagen de la categoría (opcional)"
        hint="JPG, PNG o WebP de hasta 10 MB."
        :fallback="DEFAULT_CATEGORY_IMAGE"
        :error="errors.image"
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
    </fieldset>

    <div class="mt-6 flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:justify-end">
      <AppButton variant="secondary" :disabled="busy" class="disabled:opacity-60" @click="emit('cancel')">Cancelar</AppButton>
      <AppButton type="submit" :disabled="busy" class="disabled:opacity-60">
        {{ busy ? 'Guardando…' : category ? 'Guardar cambios' : 'Crear categoría' }}
      </AppButton>
    </div>
  </form>
</template>

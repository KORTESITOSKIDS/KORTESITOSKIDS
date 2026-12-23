<script setup>
import { computed } from 'vue'
import ImageUpload from '@/components/ui/forms/ImageUpload.vue'
import UploadProgress from '@/components/ui/forms/UploadProgress.vue'
import VideoUpload from '@/components/ui/forms/VideoUpload.vue'

const image = defineModel('image', { type: [String, File], default: null })
const video = defineModel('video', { type: [String, File], default: null })
const validating = defineModel('validating', { type: Boolean, default: false })
defineProps({
  errors: { type: Object, required: true },
  uploadStage: { type: String, default: null },
  uploadPercent: { type: Number, default: null },
})

const uploadingVideo = computed(() => video.value instanceof File)
</script>

<template>
  <section class="min-w-0 space-y-4 rounded-md border border-border bg-surface p-4 lg:p-6" aria-labelledby="service-media-title">
    <h2 id="service-media-title" class="text-xl font-medium">Foto y video</h2>
    <div class="grid items-start gap-6 sm:grid-cols-2 sm:gap-4">
      <ImageUpload
        v-model="image"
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
      <VideoUpload v-model="video" v-model:validating="validating" label="Video del servicio" :error="errors.video">
        <template #status>
          <UploadProgress
            v-if="uploadStage && uploadingVideo"
            :label="uploadStage === 'processing' ? 'Validando, comprimiendo y guardando archivos…' : 'Subiendo archivos…'"
            :percent="uploadPercent"
          />
        </template>
      </VideoUpload>
    </div>
  </section>
</template>

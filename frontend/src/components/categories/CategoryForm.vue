<script setup>
// Create or edit a category: name, image and visibility.
import { reactive, ref } from 'vue'
import { saveCategory } from '@/services/categoryService'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import AppButton from '@/components/ui/AppButton.vue'
import AppModal from '@/components/ui/AppModal.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import ImageUpload from '@/components/ui/ImageUpload.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'

const props = defineProps({ category: { type: Object, default: null } }) // null = new category
const emit = defineEmits(['close', 'saved'])

const form = reactive({
  id: props.category?.id ?? null,
  name: props.category?.name ?? '',
  image: props.category?.image ?? null,
  active: props.category?.active ?? true,
})
const error = ref('')

async function submit() {
  error.value = ''
  try {
    await saveCategory({ ...form })
    emit('saved')
  } catch (e) {
    error.value = e.message
  }
}
</script>

<template>
  <AppModal :title="category ? 'Editar categoría' : 'Nueva categoría'" @close="emit('close')">
    <form class="space-y-4" novalidate @submit.prevent="submit">
      <div>
        <label for="cat-name" class="field-label">Nombre</label>
        <input id="cat-name" v-model="form.name" class="field" placeholder="Spa" />
      </div>
      <ImageUpload
        v-model="form.image"
        label="Imagen de la categoría"
        hint="Se muestra en la portada, en el carrusel de categorías."
        :fallback="DEFAULT_CATEGORY_IMAGE"
      />
      <ToggleSwitch v-model="form.active" label="Visible para los clientes" />
      <ErrorMessage :message="error" />
      <AppButton type="submit" block>Guardar</AppButton>
    </form>
  </AppModal>
</template>

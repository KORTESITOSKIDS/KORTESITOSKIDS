<script setup>
// Create or edit a service. Category is optional; workers define who can do it.
import { computed, reactive, ref } from 'vue'
import { saveService } from '@/services/serviceService'
import { formatDuration } from '@/lib/dateTime'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppModal from '@/components/ui/overlays/AppModal.vue'
import ErrorMessage from '@/components/ui/forms/ErrorMessage.vue'
import ImageUpload from '@/components/ui/forms/ImageUpload.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'

const props = defineProps({
  service: { type: Object, default: null }, // null = new service
  categories: { type: Array, required: true },
  workers: { type: Array, required: true },
})
const emit = defineEmits(['close', 'saved'])

const form = reactive({
  id: props.service?.id ?? null,
  name: props.service?.name ?? '',
  categoryId: props.service?.categoryId ?? null,
  price: props.service?.price ?? '',
  durationMin: props.service?.durationMin ?? 30,
  image: props.service?.image ?? null,
  active: props.service?.active ?? true,
  workerIds: props.workers.filter((w) => props.service && w.serviceIds.includes(props.service.id)).map((w) => w.id),
})
const error = ref('')
const durations = [30, 60, 90, 120]
const categoryImage = computed(
  () => props.categories.find((c) => c.id === form.categoryId)?.image || DEFAULT_CATEGORY_IMAGE,
)

async function submit() {
  error.value = ''
  try {
    await saveService({ ...form })
    emit('saved')
  } catch (e) {
    error.value = e.message
  }
}
</script>

<template>
  <AppModal :title="service ? 'Editar servicio' : 'Nuevo servicio'" @close="emit('close')">
    <form class="space-y-4" novalidate @submit.prevent="submit">
      <div>
        <label for="svc-name" class="field-label">Nombre</label>
        <input id="svc-name" v-model="form.name" class="field" placeholder="Corte + barba" />
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="svc-price" class="field-label">Precio (COP)</label>
          <input id="svc-price" v-model="form.price" class="field" type="number" min="0" step="1000" inputmode="numeric" />
        </div>
        <div>
          <label for="svc-duration" class="field-label">Duración</label>
          <select id="svc-duration" v-model.number="form.durationMin" class="field">
            <option v-for="d in durations" :key="d" :value="d">{{ formatDuration(d) }}</option>
          </select>
        </div>
      </div>
      <div>
        <label for="svc-category" class="field-label">Categoría (opcional)</label>
        <select id="svc-category" v-model="form.categoryId" class="field">
          <option :value="null">Sin categoría</option>
          <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </div>
      <ImageUpload
        v-model="form.image"
        label="Foto del servicio (opcional)"
        hint="Si no subes una, se muestra la imagen de la categoría."
        :fallback="categoryImage"
      />
      <fieldset>
        <legend class="field-label">¿Quién hace este servicio?</legend>
        <div class="grid grid-cols-2 gap-2">
          <label v-for="w in workers" :key="w.id" class="flex min-h-12 items-center gap-2 rounded-sm border border-border px-3">
            <input v-model="form.workerIds" type="checkbox" :value="w.id" class="size-5 accent-primary" />
            {{ w.name }}
          </label>
        </div>
      </fieldset>
      <ToggleSwitch v-model="form.active" label="Visible para los clientes" />
      <ErrorMessage :message="error" />
      <AppButton type="submit" block>Guardar</AppButton>
    </form>
  </AppModal>
</template>

<script setup>
import { computed, ref, useId, watch } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const props = defineProps({
  service: { type: Object, default: null },
  categories: { type: Array, required: true },
  busy: Boolean,
})

const emit = defineEmits(['close', 'move'])
const formId = useId()
const destination = ref('')
const source = computed(() => props.service?.category_slug ?? '')
const canSubmit = computed(() => destination.value !== source.value && !props.busy)

watch(() => props.service, (service) => {
  destination.value = service?.category_slug ?? ''
})

function submit() {
  if (canSubmit.value) emit('move', destination.value || null)
}
</script>

<template>
  <BottomSheet :open="Boolean(service)" :title="service ? `Mover ${service.name}` : 'Mover servicio'" :dismissible="!busy" @update:open="emit('close')">
    <form :id="formId" class="grid gap-2" @submit.prevent="submit">
      <label :for="`${formId}-category`" class="font-medium">Categoría de destino</label>
      <select :id="`${formId}-category`" v-model="destination" :disabled="busy" class="min-h-12 w-full rounded-sm border border-border bg-surface px-3 text-ink focus-visible:outline-primary">
        <option value="">Sin categoría</option>
        <option v-for="category in categories" :key="category.slug" :value="category.slug">
          {{ category.name }}{{ category.active ? '' : ' (oculta)' }}
        </option>
      </select>
    </form>
    <template #footer>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="secondary" :disabled="busy" @click="emit('close')">Cancelar</AppButton>
        <AppButton type="submit" :form="formId" :disabled="!canSubmit">{{ busy ? 'Moviendo…' : 'Mover' }}</AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

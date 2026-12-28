<script setup>
import { computed, ref, useId, watch } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { UNCATEGORIZED_LABEL } from '@/lib/inventory'

const props = defineProps({
  product: { type: Object, default: null },
  categories: { type: Array, required: true },
})
const emit = defineEmits(['move'])
const open = defineModel('open', { type: Boolean, default: false })
const fieldId = useId()
const destination = ref('')

const options = computed(() => [
  { value: null, label: UNCATEGORIZED_LABEL, disabled: !props.product?.category },
  ...props.categories.map(({ slug, name, active }) => ({
    value: slug,
    label: active ? name : `${name} (oculta)`,
    disabled: slug === props.product?.category?.slug,
  })),
])

watch(open, (isOpen) => {
  if (isOpen) destination.value = ''
})

function submit() {
  const target = destination.value === null ? null : props.categories.find(({ slug }) => slug === destination.value)
  if (target !== undefined) emit('move', target)
}
</script>

<template>
  <BottomSheet v-model:open="open" :title="product ? `Mover ${product.name}` : 'Mover producto'">
    <form v-if="product" :id="`${fieldId}-form`" class="space-y-2" novalidate @submit.prevent="submit">
      <p class="text-sm text-ink-soft">{{ product.category ? `Categoría actual: ${product.category.name}.` : 'Actualmente está sin categoría.' }} Las ventas anteriores conservan la categoría registrada.</p>
      <DropdownField :id="fieldId" v-model="destination" label="Categoría de destino" placeholder="Elige una categoría" :options="options" />
    </form>
    <template #footer>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="outline" @click="open = false">Cancelar</AppButton>
        <AppButton type="submit" :form="`${fieldId}-form`" :disabled="destination === ''" class="disabled:opacity-60">Mover</AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

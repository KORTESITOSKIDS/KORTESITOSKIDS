<script setup>
import { computed, ref, useId, watch } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const props = defineProps({
  product: { type: Object, default: null },
  categories: { type: Array, required: true },
})
const emit = defineEmits(['move'])
const open = defineModel('open', { type: Boolean, default: false })
const fieldId = useId()
const destination = ref('')

const options = computed(() => props.categories.map(({ slug, name, active }) => ({
  value: slug,
  label: active ? name : `${name} (oculta)`,
  disabled: !active || slug === props.product?.category.slug,
})))

watch(open, (isOpen) => {
  if (isOpen) destination.value = ''
})

function submit() {
  const target = props.categories.find(({ slug }) => slug === destination.value)
  if (target) emit('move', target)
}
</script>

<template>
  <BottomSheet v-model:open="open" :title="product ? `Mover ${product.name}` : 'Mover producto'">
    <form v-if="product" :id="`${fieldId}-form`" class="space-y-2" novalidate @submit.prevent="submit">
      <p class="text-sm text-ink-soft">Está en {{ product.category.name }}. Sus ventas pasadas siguen contando en esa categoría.</p>
      <DropdownField :id="fieldId" v-model="destination" label="Categoría de destino" placeholder="Elige una categoría" :options="options" />
    </form>
    <template #footer>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="outline" @click="open = false">Cancelar</AppButton>
        <AppButton type="submit" :form="`${fieldId}-form`" :disabled="!destination" class="disabled:opacity-60">Mover</AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

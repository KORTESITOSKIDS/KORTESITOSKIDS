<script setup>
// Asks before deleting inside the list; a category with products first says where they go.
// The sheet runs the deletion, because this panel disappears together with its category.
import { computed, onMounted, ref, useTemplateRef } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'

const props = defineProps({
  category: { type: Object, required: true },
  others: { type: Array, required: true },
  busy: { type: Boolean, default: false },
  error: { type: String, default: '' },
})
const emit = defineEmits(['cancel', 'confirm'])
const question = useTemplateRef('question')
const moveTo = ref(null)

const count = computed(() => props.category.products_count)
const stuck = computed(() => count.value > 0 && !props.others.length)
const options = computed(() => props.others.map(({ slug, name }) => ({ value: slug, label: name })))

onMounted(() => question.value.focus())
</script>

<template>
  <div class="min-w-0 flex-1 space-y-3 py-2">
    <div ref="question" tabindex="-1" class="outline-none">
      <p class="font-medium wrap-anywhere">¿Borrar «{{ category.name }}»?</p>
      <p class="text-sm text-ink-soft">
        <template v-if="stuck">Tiene productos y no hay otra categoría para pasarlos. Crea otra primero.</template>
        <template v-else-if="count">Primero pasa {{ count === 1 ? 'su producto' : `sus ${count} productos` }} a otra categoría, contando los retirados. El historial no cambia.</template>
        <template v-else>No tiene productos. Esta acción no se puede deshacer.</template>
      </p>
    </div>
    <DropdownField v-if="count && !stuck" id="category-move-to" v-model="moveTo" label="Pasar a" placeholder="Elige una categoría" :options="options" :error="error" :disabled="busy" />
    <div class="flex flex-wrap justify-end gap-2">
      <AppButton variant="outline" :disabled="busy" class="disabled:opacity-60" @click="emit('cancel')">Cancelar</AppButton>
      <AppButton v-if="!stuck" :disabled="busy" class="disabled:opacity-60" @click="emit('confirm', moveTo)">{{ busy ? 'Borrando…' : count ? 'Mover y borrar' : 'Sí, borrar' }}</AppButton>
    </div>
  </div>
</template>

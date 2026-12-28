<script setup>
import { storeToRefs } from 'pinia'
import { ref, useId, watch } from 'vue'
import ProductForm from '@/components/admin/inventory/ProductForm.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ product: { type: Object, default: null } })
const emit = defineEmits(['saved'])
const open = defineModel('open', { type: Boolean, default: false })
const formId = useId()
const busy = ref(false)
const dirty = ref(false)
const confirmingDiscard = ref(false)
const { products } = storeToRefs(useInventoryStore())
// The form keeps the product it opened with; only a conflict replaces it.
const shown = ref(null)

watch(open, (isOpen) => {
  if (isOpen) shown.value = props.product
  else confirmingDiscard.value = false
}, { immediate: true })

function reload() {
  shown.value = products.value.find(({ sku }) => sku === shown.value.sku) ?? shown.value
  dirty.value = false
  confirmingDiscard.value = false
}

function saved(product) {
  open.value = false
  emit('saved', product)
}

function discard() {
  dirty.value = false
  open.value = false
}
</script>

<template>
  <BottomSheet
    v-model:open="open"
    :title="shown ? 'Editar producto' : 'Nuevo producto'"
    :dismissible="!busy"
    :can-close="!dirty"
    tall
    @blocked="confirmingDiscard = true"
  >
    <ProductForm
      v-if="open"
      :key="shown?.version"
      :form-id="formId"
      :product="shown"
      v-model:busy="busy"
      v-model:dirty="dirty"
      @saved="saved"
      @conflict="reload"
    />

    <template #footer>
      <div v-if="confirmingDiscard" class="space-y-3">
        <p class="font-medium" role="status">¿Descartar los cambios sin guardar?</p>
        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
          <AppButton variant="secondary" @click="confirmingDiscard = false">Seguir editando</AppButton>
          <AppButton @click="discard">Descartar cambios</AppButton>
        </div>
      </div>
      <div v-else class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="outline" :disabled="busy" class="disabled:opacity-60" @click="dirty ? (confirmingDiscard = true) : (open = false)">Cancelar</AppButton>
        <AppButton type="submit" :form="formId" :disabled="busy" class="disabled:opacity-60">
          {{ busy ? 'Guardando…' : shown ? 'Guardar cambios' : 'Guardar producto' }}
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

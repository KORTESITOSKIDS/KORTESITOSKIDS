<script setup>
import { ref, useId, watch } from 'vue'
import ProductForm from '@/components/admin/inventory/ProductForm.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

defineProps({ product: { type: Object, default: null } })
const emit = defineEmits(['saved'])
const open = defineModel('open', { type: Boolean, default: false })
const formId = useId()
const busy = ref(false)
const dirty = ref(false)
const confirmingDiscard = ref(false)

watch(open, (isOpen) => {
  if (!isOpen) confirmingDiscard.value = false
})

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
    :title="product ? 'Editar producto' : 'Nuevo producto'"
    :dismissible="!busy"
    :can-close="!dirty"
    tall
    @blocked="confirmingDiscard = true"
  >
    <ProductForm
      v-if="open"
      :form-id="formId"
      :product="product"
      v-model:busy="busy"
      v-model:dirty="dirty"
      @saved="saved"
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
        <AppButton variant="secondary" :disabled="busy" class="disabled:opacity-60" @click="dirty ? (confirmingDiscard = true) : (open = false)">Cancelar</AppButton>
        <AppButton type="submit" :form="formId" :disabled="busy" class="disabled:opacity-60">
          {{ busy ? 'Guardando…' : product ? 'Guardar cambios' : 'Crear producto' }}
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

<script setup>
// Create, rename or delete one inventory category.
import { storeToRefs } from 'pinia'
import { computed, nextTick, ref, useId, watch } from 'vue'
import CategoryDeletePanel from '@/components/admin/inventory/CategoryDeletePanel.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  category: { type: Object, default: null }, // null: a new one
  startDeleting: { type: Boolean, default: false },
})
const open = defineModel('open', { type: Boolean, default: false })
const store = useInventoryStore()
const { categories } = storeToRefs(store)
const toast = useToast()
const formId = useId()
const name = ref('')
const nameError = ref('')
const visible = ref(true)
const deleting = ref(false)
const deleteError = ref('')
const busy = ref(false)

// Products only go to a visible category.
const others = computed(() => categories.value.filter(({ slug, active }) => active && slug !== props.category?.slug))

watch(open, (isOpen) => {
  if (!isOpen) return
  name.value = props.category?.name ?? ''
  nameError.value = ''
  visible.value = props.category?.active ?? true
  deleting.value = props.startDeleting && Boolean(props.category)
  deleteError.value = ''
})

// One toast; the field keeps the red border, the focus and its text for screen readers.
async function fail(markError, fieldId, message) {
  markError(message)
  toast.error(message)
  await nextTick()
  document.getElementById(fieldId)?.focus()
}

async function run(action, onError) {
  busy.value = true
  let failed = null
  try {
    toast.success(await action())
    open.value = false
  } catch (cause) {
    failed = cause
  } finally {
    busy.value = false
  }
  if (failed?.fields) await onError(failed.message)
  else if (failed) toast.error(failed.message)
}

function save() {
  if (busy.value) return
  const value = name.value.trim()
  if (!value) return fail((text) => (nameError.value = text), `${formId}-name`, 'Escribe el nombre de la categoría.')
  if (value === props.category?.name && visible.value === props.category.active) return (open.value = false)
  void run(async () => (await store.saveCategory(props.category?.slug ?? null, value, visible.value)).message, (message) => fail((text) => (nameError.value = text), `${formId}-name`, message))
}

function remove(moveTo) {
  if (busy.value) return
  const markError = (text) => (deleteError.value = text)
  if (props.category.products_count && !moveTo) return fail(markError, 'category-move-to', 'Elige a qué categoría pasar sus productos.')
  // It may have received products meanwhile: the new count shows where to move them.
  void run(() => store.deleteCategory(props.category.slug, moveTo), async (message) => {
    await store.loadCategories(true)
    await fail(markError, 'category-move-to', message)
  })
}
</script>

<template>
  <BottomSheet v-model:open="open" :title="category ? `Editar ${category.name}` : 'Nueva categoría'" :dismissible="!busy">
    <CategoryDeletePanel v-if="deleting" :category="category" :others="others" :busy="busy" :error="deleteError" @cancel="deleting = false" @confirm="remove" />
    <form v-else :id="formId" novalidate @submit.prevent="save">
      <TextField :id="`${formId}-name`" v-model="name" label="Nombre" placeholder="Ej.: Bebidas" maxlength="50" :error="nameError" :disabled="busy" @update:model-value="nameError = ''" />
      <ToggleSwitch
        v-model="visible"
        class="mt-4 rounded-sm border border-border bg-bg px-3 py-2"
        label="Categoría visible"
        :description="visible ? 'Se ofrece al crear y al mover productos.' : 'Oculta: puedes mover productos hacia o desde esta categoría.'"
        tone="primary"
      />
    </form>

    <template v-if="!deleting" #footer>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center">
        <button v-if="category" type="button" class="min-h-12 font-medium text-error underline sm:mr-auto" :disabled="busy" @click="deleting = true">Borrar categoría</button>
        <AppButton variant="outline" :disabled="busy" class="disabled:opacity-60" @click="open = false">Cancelar</AppButton>
        <AppButton type="submit" :form="formId" :disabled="busy" class="disabled:opacity-60">{{ busy ? 'Guardando…' : category ? 'Guardar' : 'Crear categoría' }}</AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

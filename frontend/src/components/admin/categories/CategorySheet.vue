<script setup>
import { storeToRefs } from 'pinia'
import { computed, nextTick, ref, useId } from 'vue'
import { onBeforeRouteLeave, onBeforeRouteUpdate, useRouter } from 'vue-router'
import CategoryEditorSkeleton from '@/components/admin/categories/CategoryEditorSkeleton.vue'
import CategoryForm from '@/components/admin/categories/CategoryForm.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useCategoryStore } from '@/stores/category'

const props = defineProps({ slug: { type: String, default: null } })
const router = useRouter()
const store = useCategoryStore()
const { adminCategories, adminError, adminLoading } = storeToRefs(store)
const formId = useId()
const busy = ref(false)
const dirty = ref(false)
const discardDestination = ref(null)
const discardPrompt = ref(null)
const category = computed(() => adminCategories.value.find((entry) => entry.slug === props.slug))
const formReady = computed(() => !props.slug || Boolean(category.value))
const categoryList = { name: 'admin-categories' }
let focusBeforeDiscard = null

function loadCategory() {
  return store.loadAdmin()
}

if (props.slug && !category.value) void loadCategory()

function returnToList() {
  const previous = router.options.history.state.back
  if (typeof previous === 'string' && router.resolve(previous).name === categoryList.name) {
    router.back()
    return
  }
  void router.replace(categoryList)
}

function requestDiscard(destination) {
  if (!discardDestination.value) focusBeforeDiscard = document.activeElement
  discardDestination.value = destination
  void nextTick(() => discardPrompt.value?.focus())
}

function close() {
  if (busy.value) return
  if (dirty.value) return requestDiscard(categoryList)
  returnToList()
}

function saved() {
  dirty.value = false
  returnToList()
}

function discard() {
  const destination = discardDestination.value
  dirty.value = false
  if (router.resolve(destination).name === categoryList.name) return returnToList()
  void router.replace(destination)
}

async function keepEditing() {
  discardDestination.value = null
  await nextTick()
  const field = document.getElementById(formId)?.querySelector('input')
  const focusTarget = focusBeforeDiscard?.isConnected ? focusBeforeDiscard : field
  focusTarget?.focus()
  focusBeforeDiscard = null
}

function guardChanges(to) {
  if (busy.value) return false
  if (!dirty.value) return true

  requestDiscard(to.fullPath)
  return false
}

onBeforeRouteLeave(guardChanges)
onBeforeRouteUpdate(guardChanges)
</script>

<template>
  <BottomSheet
    :open="true"
    :title="slug ? 'Editar categoría' : 'Nueva categoría'"
    :dismissible="!busy"
    :can-close="!dirty"
    tall
    @blocked="close"
    @update:open="close"
  >
    <CategoryEditorSkeleton v-if="slug && !category && adminLoading" />
    <AppButton v-else-if="slug && !category && adminError" variant="secondary" @click="loadCategory">Reintentar</AppButton>
    <p v-else-if="slug && !category" class="text-ink-soft">No encontramos esa categoría.</p>
    <CategoryForm v-else :form-id="formId" :category="category" v-model:busy="busy" v-model:dirty="dirty" @saved="saved" />

    <template #footer>
      <div v-if="discardDestination" class="space-y-3">
        <p ref="discardPrompt" tabindex="-1" class="font-medium">¿Descartar los cambios sin guardar?</p>
        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
          <AppButton variant="secondary" @click="keepEditing">Seguir editando</AppButton>
          <AppButton @click="discard">Descartar cambios</AppButton>
        </div>
      </div>
      <div v-else class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="secondary" :disabled="busy" class="disabled:opacity-60" @click="close">{{ formReady ? 'Cancelar' : 'Cerrar' }}</AppButton>
        <AppButton v-if="formReady" type="submit" :form="formId" :disabled="busy" class="disabled:opacity-60">
          {{ busy ? 'Guardando…' : slug ? 'Guardar cambios' : 'Crear categoría' }}
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

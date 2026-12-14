<script setup>
import { PhPencilSimple, PhPlus, PhTrash } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'
import { useToast } from '@/composables/useToast'
import { formatDateTime } from '@/lib/dateTime'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import { useCategoryStore } from '@/stores/category'

const store = useCategoryStore()
const { adminCategories: categories, adminLoading: loading, adminError: error } = storeToRefs(store)
const toast = useToast()
const deleting = ref(null)
const deletingBusy = ref(false)

const confirmOpen = computed({
  get: () => deleting.value !== null,
  set: (open) => {
    if (!open) deleting.value = null
  },
})

function load() {
  return store.loadAdmin(true)
}

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})

async function remove() {
  if (deletingBusy.value || !deleting.value) return
  deletingBusy.value = true
  try {
    const { message } = await store.remove(deleting.value.id)
    toast.success(message)
    deleting.value = null
  } catch (cause) {
    toast.error(cause.message)
  } finally {
    deletingBusy.value = false
  }
}

onMounted(() => store.loadAdmin())
</script>

<template>
  <div class="space-y-4">
    <AppButton :to="{ name: 'admin-category-create' }"><PhPlus :size="20" weight="bold" aria-hidden="true" /> Nueva categoría</AppButton>

    <div v-if="loading && !categories.length" role="status" class="space-y-2">
      <span class="sr-only">Cargando categorías…</span>
      <div v-for="row in 3" :key="row" aria-hidden="true" class="flex min-h-24 items-center gap-3 rounded-md border border-border bg-surface p-3 sm:p-4">
        <span class="h-14 w-20 shrink-0 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <div class="min-w-0 flex-1 space-y-2">
          <span class="block h-5 w-40 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <span class="block h-4 w-56 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </div>
    </div>
    <AppButton v-else-if="error" variant="secondary" @click="load">Reintentar</AppButton>
    <p v-else-if="!categories.length" class="text-ink-soft">Aún no hay categorías.</p>

    <ul v-else class="space-y-2">
      <li v-for="category in categories" :key="category.id" class="flex flex-wrap items-center gap-3 rounded-md border border-border bg-surface p-3 sm:p-4">
        <img :src="category.image || DEFAULT_CATEGORY_IMAGE" alt="" class="h-14 w-20 shrink-0 rounded-sm object-cover" />
        <div class="min-w-0 flex-1">
          <p class="text-lg font-semibold">{{ category.name }}</p>
          <p class="text-sm text-ink-soft">{{ category.active ? 'Visible' : 'Oculta' }}</p>
          <p v-if="category.updated_at" class="text-sm text-ink-soft">
            Última edición<span v-if="category.updated_by"> por {{ category.updated_by }}</span>
            <time :datetime="category.updated_at"> · {{ formatDateTime(category.updated_at) }}</time>
          </p>
        </div>
        <div class="ml-auto flex gap-2">
          <RouterLink :to="{ name: 'admin-category-edit', params: { id: category.id } }" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover" :aria-label="`Editar ${category.name}`">
            <PhPencilSimple :size="20" aria-hidden="true" />
          </RouterLink>
          <button type="button" class="grid size-12 place-items-center rounded-full bg-error-bg text-error" :aria-label="`Eliminar ${category.name}`" @click="deleting = category">
            <PhTrash :size="20" aria-hidden="true" />
          </button>
        </div>
      </li>
    </ul>

    <ConfirmSheet
      v-model:open="confirmOpen"
      title="Eliminar categoría"
      :message="deleting ? `¿Eliminar ${deleting.name}? Sus servicios se conservan sin categoría.` : ''"
      :icon="PhTrash"
      confirm-label="Eliminar categoría"
      busy-label="Eliminando…"
      :busy="deletingBusy"
      @confirm="remove"
    />
  </div>
</template>

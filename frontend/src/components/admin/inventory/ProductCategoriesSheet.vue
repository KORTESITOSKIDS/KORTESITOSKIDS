<script setup>
import { PhCheck, PhPencilSimple, PhPlus, PhX } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { nextTick, ref, watch } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const open = defineModel('open', { type: Boolean, default: false })
const store = useInventoryStore()
const { categories, categoriesLoading, categoriesError } = storeToRefs(store)
const toast = useToast()
const newName = ref('')
const newError = ref('')
const editing = ref(null)
const editName = ref('')
const editError = ref('')
const busy = ref(false)

watch(open, (isOpen) => {
  if (!isOpen) return
  void store.loadCategories()
  newName.value = ''
  editing.value = null
})

watch(categoriesError, (message) => {
  if (message && open.value) toast.error(message, { action: { label: 'Reintentar', onClick: () => store.loadCategories(true) } })
})

// An error marks the field, focuses it and leaves its text for screen readers.
async function fail(markError, inputId, message) {
  markError(message)
  toast.error(message)
  await nextTick()
  document.getElementById(inputId)?.focus()
}

async function save(slug, name, markError, inputId) {
  if (busy.value) return false
  markError('')
  if (!name.trim()) {
    await fail(markError, inputId, 'Escribe el nombre de la categoría.')
    return false
  }

  busy.value = true
  try {
    const { message } = await store.saveCategory(slug, name.trim())
    toast.success(message)
    return true
  } catch (error) {
    if (error.fields) await fail(markError, inputId, error.message)
    else toast.error(error.message)
    return false
  } finally {
    busy.value = false
  }
}

async function create() {
  if (await save(null, newName.value, (value) => (newError.value = value), 'category-new')) newName.value = ''
}

async function startEdit(category) {
  editing.value = category.slug
  editName.value = category.name
  editError.value = ''
  await nextTick()
  document.getElementById(`category-edit-${category.slug}`)?.focus()
}

async function rename(category) {
  if (editName.value.trim() === category.name) return (editing.value = null)
  if (await save(category.slug, editName.value, (value) => (editError.value = value), `category-edit-${category.slug}`)) editing.value = null
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Categorías del inventario" :dismissible="!busy" tall>
    <p class="text-ink-soft">Ordenan los productos. Son distintas de las categorías de los servicios.</p>

    <form class="mt-4 flex gap-2" novalidate @submit.prevent="create">
      <label for="category-new" class="sr-only">Nombre de la nueva categoría</label>
      <input
        id="category-new"
        v-model="newName"
        class="field min-h-13 flex-1"
        :class="newError ? 'border-error' : 'focus:border-primary'"
        :aria-invalid="newError ? 'true' : undefined"
        :aria-describedby="newError ? 'category-new-error' : undefined"
        placeholder="Nueva categoría, ej. Bebidas"
        maxlength="50"
        :disabled="busy"
      />
      <span v-if="newError" id="category-new-error" class="sr-only">{{ newError }}</span>
      <AppButton type="submit" :disabled="busy" class="px-4 disabled:opacity-60" aria-label="Crear categoría">
        <PhPlus :size="20" weight="bold" aria-hidden="true" />
      </AppButton>
    </form>

    <div v-if="categoriesLoading && !categories.length" role="status" class="mt-4 space-y-2">
      <span class="sr-only">Cargando categorías…</span>
      <span v-for="row in 3" :key="row" aria-hidden="true" class="block h-14 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <AppButton v-else-if="categoriesError && !categories.length" variant="secondary" class="mt-4" @click="store.loadCategories(true)">Reintentar</AppButton>
    <p v-else-if="!categories.length" class="mt-4 text-ink-soft">Aún no hay categorías. Crea la primera arriba.</p>

    <ul v-else class="mt-4 space-y-2">
      <li v-for="category in categories" :key="category.slug" class="flex min-h-14 items-center gap-2 rounded-sm border border-border bg-surface px-3 py-2">
        <form v-if="editing === category.slug" class="flex flex-1 gap-2" novalidate @submit.prevent="rename(category)">
          <label :for="`category-edit-${category.slug}`" class="sr-only">Nuevo nombre de {{ category.name }}</label>
          <input
            :id="`category-edit-${category.slug}`"
            v-model="editName"
            class="field min-h-12 flex-1"
            :class="editError ? 'border-error' : 'focus:border-primary'"
            :aria-invalid="editError ? 'true' : undefined"
            :aria-describedby="editError ? `category-edit-${category.slug}-error` : undefined"
            maxlength="50"
            :disabled="busy"
            @keydown.esc.stop="editing = null"
          />
          <span v-if="editError" :id="`category-edit-${category.slug}-error`" class="sr-only">{{ editError }}</span>
          <button type="submit" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover" :disabled="busy" aria-label="Guardar nombre">
            <PhCheck :size="20" aria-hidden="true" />
          </button>
          <button type="button" class="grid size-12 place-items-center rounded-full text-ink-soft hover:bg-primary-soft" :disabled="busy" aria-label="Cancelar" @click="editing = null">
            <PhX :size="20" aria-hidden="true" />
          </button>
        </form>
        <template v-else>
          <div class="min-w-0 flex-1">
            <p class="font-medium">{{ category.name }}</p>
            <p class="text-sm text-ink-soft">{{ category.products_count === 1 ? '1 producto' : `${category.products_count} productos` }}</p>
          </div>
          <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover" :aria-label="`Renombrar ${category.name}`" @click="startEdit(category)">
            <PhPencilSimple :size="20" aria-hidden="true" />
          </button>
        </template>
      </li>
    </ul>
  </BottomSheet>
</template>

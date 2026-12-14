<script setup>
// Categories: create and edit in a form; delete with an inline confirmation.
import { PhPencilSimple, PhPlus, PhTrash } from '@phosphor-icons/vue'
import { onMounted, ref } from 'vue'
import { deleteCategory, listCategories } from '@/services/categoryService'
import { listServices } from '@/services/serviceService'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import AppButton from '@/components/ui/AppButton.vue'
import CategoryForm from '@/components/admin/categories/CategoryForm.vue'

const categories = ref([])
const services = ref([])
const editing = ref(undefined) // undefined = closed, null = new, object = edit
const deletingId = ref(null)

const count = (id) => services.value.filter((s) => s.categoryId === id).length

async function load() {
  ;[categories.value, services.value] = await Promise.all([listCategories(), listServices()])
}

function onSaved() {
  editing.value = undefined
  load()
}

async function remove(category) {
  await deleteCategory(category.id)
  deletingId.value = null
  load()
}

onMounted(load)
</script>

<template>
  <div class="space-y-4">
    <AppButton @click="editing = null"><PhPlus :size="20" weight="bold" aria-hidden="true" /> Nueva categoría</AppButton>

    <ul class="space-y-2">
      <li v-for="c in categories" :key="c.id" class="flex flex-wrap items-center gap-3 rounded-md border border-border bg-surface p-3 sm:p-4">
        <img :src="c.image || DEFAULT_CATEGORY_IMAGE" alt="" class="h-14 w-20 shrink-0 rounded-sm object-cover" />
        <div class="min-w-0 flex-1">
          <p class="text-lg font-semibold">
            {{ c.name }}
            <span v-if="!c.active" class="ml-1 rounded-pill bg-bg px-2 py-0.5 text-xs font-medium text-ink-soft">Oculta</span>
          </p>
          <p class="text-sm text-ink-soft">{{ count(c.id) }} servicios</p>
        </div>
        <template v-if="deletingId === c.id">
          <span class="w-full text-sm text-ink-soft sm:w-auto">Sus servicios quedan sin categoría.</span>
          <button type="button" class="min-h-12 rounded-pill bg-error-bg px-4 font-medium text-error" @click="remove(c)">Eliminar</button>
          <button type="button" class="min-h-12 px-3 text-ink-soft" @click="deletingId = null">Cancelar</button>
        </template>
        <template v-else>
          <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover" :aria-label="`Editar ${c.name}`" @click="editing = c">
            <PhPencilSimple :size="20" aria-hidden="true" />
          </button>
          <button type="button" class="grid size-12 place-items-center rounded-full bg-error-bg text-error" :aria-label="`Eliminar ${c.name}`" @click="deletingId = c.id">
            <PhTrash :size="20" aria-hidden="true" />
          </button>
        </template>
      </li>
    </ul>

    <CategoryForm v-if="editing !== undefined" :category="editing" @close="editing = undefined" @saved="onSaved" />
  </div>
</template>

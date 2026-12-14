<script setup>
import { PhPencilSimple, PhPlus } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { onMounted, ref } from 'vue'
import { listServices } from '@/services/serviceService'
import { listWorkers } from '@/services/workerService'
import { formatCOP } from '@/lib/format'
import { formatDuration } from '@/lib/dateTime'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ServiceForm from '@/components/admin/services/ServiceForm.vue'
import { useCategoryStore } from '@/stores/category'

const services = ref([])
const categoryStore = useCategoryStore()
const { adminCategories: categories } = storeToRefs(categoryStore)
const workers = ref([])
const editing = ref(undefined) // undefined = closed, null = new, object = edit

const categoryName = (id) => categories.value.find((c) => c.id === id)?.name ?? 'Sin categoría'
const imageOf = (s) => s.image || categories.value.find((c) => c.id === s.categoryId)?.image || DEFAULT_CATEGORY_IMAGE

async function load() {
  ;[services.value, workers.value] = await Promise.all([listServices(), listWorkers(), categoryStore.loadAdmin()])
}

function onSaved() {
  editing.value = undefined
  load()
}

onMounted(load)
</script>

<template>
  <div class="space-y-4">
    <AppButton @click="editing = null"><PhPlus :size="20" weight="bold" aria-hidden="true" /> Nuevo servicio</AppButton>

    <ul class="space-y-2">
      <li v-for="s in services" :key="s.id" class="flex items-center gap-3 rounded-md border border-border bg-surface p-3 sm:p-4">
        <img :src="imageOf(s)" alt="" class="h-12 w-16 shrink-0 rounded-sm object-cover" />
        <div class="min-w-0 flex-1">
          <p class="text-lg font-semibold">
            {{ s.name }}
            <span v-if="!s.active" class="ml-1 rounded-pill bg-bg px-2 py-0.5 text-xs font-medium text-ink-soft">Oculto</span>
          </p>
          <p class="text-sm text-ink-soft">{{ categoryName(s.categoryId) }} · {{ formatDuration(s.durationMin) }}</p>
        </div>
        <p class="font-bold">{{ formatCOP(s.price) }}</p>
        <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover" :aria-label="`Editar ${s.name}`" @click="editing = s">
          <PhPencilSimple :size="20" aria-hidden="true" />
        </button>
      </li>
    </ul>

    <ServiceForm
      v-if="editing !== undefined"
      :service="editing"
      :categories="categories"
      :workers="workers"
      @close="editing = undefined"
      @saved="onSaved"
    />
  </div>
</template>

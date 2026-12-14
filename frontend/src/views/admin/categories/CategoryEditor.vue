<script setup>
import { PhArrowLeft } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { onBeforeRouteLeave, onBeforeRouteUpdate, RouterLink, useRoute, useRouter } from 'vue-router'
import CategoryEditorSkeleton from '@/components/admin/categories/CategoryEditorSkeleton.vue'
import CategoryForm from '@/components/admin/categories/CategoryForm.vue'
import AppButton from '@/components/ui/AppButton.vue'
import PageTitle from '@/components/ui/PageTitle.vue'
import { useToast } from '@/composables/useToast'
import { useCategoryStore } from '@/stores/category'

const route = useRoute()
const router = useRouter()
const store = useCategoryStore()
const toast = useToast()
const { adminCategories, adminError, adminLoading } = storeToRefs(store)
const busy = ref(false)
const id = computed(() => route.params.id)
const category = computed(() => adminCategories.value.find((entry) => entry.id === id.value))
const categoryList = { name: 'admin-categories' }

async function loadCategory() {
  const requestedId = id.value
  await store.loadAdmin(true)
  if (requestedId === id.value && adminError.value) {
    toast.error(adminError.value, { action: { label: 'Reintentar', onClick: loadCategory } })
  }
}

watch(id, (value) => {
  if (value && !category.value) void loadCategory()
}, { immediate: true })

onBeforeRouteLeave(() => !busy.value)
onBeforeRouteUpdate(() => !busy.value)
</script>

<template>
  <section class="mx-auto w-full max-w-5xl space-y-5">
    <div class="space-y-2">
      <RouterLink
        :to="categoryList"
        :aria-disabled="busy || undefined"
        :tabindex="busy ? -1 : undefined"
        class="inline-flex min-h-12 items-center gap-2 font-medium text-primary-hover aria-disabled:pointer-events-none aria-disabled:text-ink-soft"
      >
        <PhArrowLeft :size="18" aria-hidden="true" />
        Categorías
      </RouterLink>
      <PageTitle :title="id ? 'Editar categoría' : 'Nueva categoría'" />
    </div>

    <CategoryEditorSkeleton v-if="id && !category && adminLoading" />
    <AppButton v-else-if="id && !category && adminError" variant="secondary" @click="loadCategory">Reintentar</AppButton>
    <p v-else-if="id && !category" class="text-ink-soft">No encontramos esa categoría.</p>
    <CategoryForm
      v-else
      :key="id ?? 'new'"
      v-model:busy="busy"
      :category="category"
      @saved="router.push(categoryList)"
      @cancel="router.push(categoryList)"
    />
  </section>
</template>

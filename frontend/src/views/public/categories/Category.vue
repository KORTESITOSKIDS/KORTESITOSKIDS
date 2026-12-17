<script setup>
// Public page of one category, found by its slug in the cached public list.
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import CategoryHero from '@/components/public/categories/CategoryHero.vue'
import CategoryHeroSkeleton from '@/components/public/categories/CategoryHeroSkeleton.vue'
import CategoryPicker from '@/components/public/categories/CategoryPicker.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useCategoryStore } from '@/stores/category'

const props = defineProps({
  slug: { type: String, required: true },
})

const store = useCategoryStore()
const { categories, error } = storeToRefs(store)
const route = useRoute()
const router = useRouter()
const toast = useToast()

const category = computed(() => store.bySlug(props.slug))

// An unknown or hidden slug shows the 404 page without changing the address.
async function open() {
  await store.load()
  if (error.value || category.value) return
  router.replace({ name: 'not-found', params: { pathMatch: route.path.slice(1).split('/') }, query: route.query, hash: route.hash })
}

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: open } })
})
watch(() => props.slug, open)
onMounted(open)
</script>

<template>
  <div class="mx-auto max-w-6xl px-4 py-8 lg:px-8">
    <template v-if="category">
      <CategoryHero :category="category" />
      <CategoryPicker v-if="categories.length > 1" :categories="categories" :current="slug" />
    </template>
    <AppButton v-else-if="error" variant="secondary" @click="open">Reintentar</AppButton>
    <template v-else>
      <CategoryHeroSkeleton />
      <CategoryPicker loading />
    </template>
  </div>
</template>

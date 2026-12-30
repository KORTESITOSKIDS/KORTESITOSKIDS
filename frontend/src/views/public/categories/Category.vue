<script setup>
// Public page of one category, found by its slug in the cached public list.
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { PhCaretRight } from '@phosphor-icons/vue'
import CategoryHero from '@/components/public/categories/CategoryHero.vue'
import CategoryHeroSkeleton from '@/components/public/categories/CategoryHeroSkeleton.vue'
import CategoryPicker from '@/components/public/categories/CategoryPicker.vue'
import ServiceMenu from '@/components/public/services/ServiceMenu.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useRouteRequest } from '@/composables/useRouteRequest'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { categoryTone } from '@/lib/categoryTones'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const props = defineProps({
  slug: { type: String, required: true },
})

const store = useCategoryStore()
const { categories, error } = storeToRefs(store)
const serviceStore = useServiceStore()
const { publicServices, publicLoaded, publicError } = storeToRefs(serviceStore)
const route = useRoute()
const router = useRouter()
const toast = useToast()
const runRouteRequest = useRouteRequest()

const category = computed(() => store.bySlug(props.slug))
const tone = computed(() => categoryTone(categories.value.findIndex((item) => item.slug === props.slug)))
const services = computed(() => publicServices.value.filter((service) => service.categorySlug === category.value?.slug))
// Both lists can fail at once: one notice is enough.
const failure = computed(() => error.value || publicError.value)

// An unknown or hidden slug shows the 404 page without changing the address.
async function open() {
  const current = await runRouteRequest(() => Promise.all([store.load(), serviceStore.loadPublic()]))
  if (!current || error.value || category.value) return
  router.replace({ name: 'not-found', params: { pathMatch: route.path.slice(1).split('/') }, query: route.query, hash: route.hash })
}

watch(failure, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: open } })
})
watch(() => props.slug, open)
onMounted(open)
useFocusRevalidation(open)
</script>

<template>
  <div class="mx-auto max-w-6xl px-4 py-8 lg:px-8">
    <template v-if="category">
      <nav aria-label="Ruta de migas" class="mb-4 hidden lg:block">
        <ol class="flex items-center gap-2 text-sm text-ink-soft">
          <li><RouterLink to="/" class="hover:text-ink">Inicio</RouterLink></li>
          <li aria-hidden="true"><PhCaretRight :size="14" /></li>
          <li><RouterLink to="/services" class="hover:text-ink">Categorías</RouterLink></li>
          <li aria-hidden="true"><PhCaretRight :size="14" /></li>
          <li aria-current="page" class="font-bold text-ink">{{ category.name }}</li>
        </ol>
      </nav>
      <CategoryHero :category="category" :services="services" :tone="tone" />
      <CategoryPicker v-if="categories.length > 1" :categories="categories" :current="slug" />
      <ServiceMenu
        :services="services"
        :fallback-image="category.image ?? ''"
        :tone="tone"
        :category-name="category.name"
        :loading="!publicLoaded && !publicError"
        :failed="Boolean(publicError)"
        @retry="open"
      />
    </template>
    <AppButton v-else-if="error" variant="secondary" @click="open">Reintentar</AppButton>
    <template v-else>
      <CategoryHeroSkeleton />
      <CategoryPicker loading />
      <ServiceMenu loading />
    </template>
  </div>
</template>

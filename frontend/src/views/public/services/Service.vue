<script setup>
// Public page of one service, found by its slug in the cached public list.
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ServiceDetail from '@/components/public/services/ServiceDetail.vue'
import ServiceDetailSkeleton from '@/components/public/services/ServiceDetailSkeleton.vue'
import ServiceMenu from '@/components/public/services/ServiceMenu.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useRouteRequest } from '@/composables/useRouteRequest'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { categoryImage } from '@/lib/images'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const props = defineProps({
  slug: { type: String, required: true },
})

const categoryStore = useCategoryStore()
const { categories, error } = storeToRefs(categoryStore)
const serviceStore = useServiceStore()
const { publicServices, publicError } = storeToRefs(serviceStore)
const route = useRoute()
const router = useRouter()
const toast = useToast()
const runRouteRequest = useRouteRequest()

const service = computed(() => publicServices.value.find((item) => item.slug === props.slug))
const category = computed(() => categories.value.find((item) => item.slug === service.value?.categorySlug))
const others = computed(() =>
  publicServices.value.filter((item) => item.categorySlug === category.value?.slug && item.slug !== service.value.slug).slice(0, 4),
)
// Both lists can fail at once: one notice is enough.
const failure = computed(() => error.value || publicError.value)

// An unknown slug, or a service of a hidden category, shows the 404 page without changing the address.
async function open() {
  const current = await runRouteRequest(() => Promise.all([categoryStore.load(), serviceStore.loadPublic()]))
  if (!current || failure.value || category.value) return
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
  <div class="mx-auto max-w-144 px-4 py-8 lg:max-w-6xl lg:px-8">
    <template v-if="category">
      <ServiceDetail :key="service.slug" :service="service" :category="category" :fallback-image="categoryImage(category)" />
      <ServiceMenu
        v-if="others.length"
        :title="`Más en ${category.name}`"
        :services="others"
        :fallback-image="categoryImage(category)"
      />
    </template>
    <AppButton v-else-if="failure" variant="secondary" @click="open">Reintentar</AppButton>
    <ServiceDetailSkeleton v-else />
  </div>
</template>

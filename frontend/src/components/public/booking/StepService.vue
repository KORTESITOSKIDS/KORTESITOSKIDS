<script setup>
import { PhCaretRight } from '@phosphor-icons/vue'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute } from 'vue-router'
import { formatCOP } from '@/lib/format'
import { formatDuration } from '@/lib/dateTime'
import { withDefault } from '@/lib/images'
import { useBookingStore } from '@/stores/booking'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'
import { useToast } from '@/composables/useToast'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import CategoryChips from '@/components/public/categories/CategoryChips.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

const booking = useBookingStore()
const route = useRoute()
const serviceStore = useServiceStore()
const categoryStore = useCategoryStore()
const { publicServices, publicLoaded, publicError } = storeToRefs(serviceStore)
const { categories, loaded: categoriesLoaded, error: categoryError } = storeToRefs(categoryStore)
const selected = ref(null)
const toast = useToast()
const loading = computed(() =>
  (!publicLoaded.value && !publicError.value)
  || (!categoriesLoaded.value && !categoryError.value),
)
const failure = computed(() => publicError.value || categoryError.value)
let active = true
let preselect = !booking.service && typeof route.query.service === 'string'

const imagesOf = (s) => withDefault(s.image, categories.value.find((c) => c.slug === s.categorySlug)?.image)

const visible = computed(() =>
  selected.value === null
    ? publicServices.value
    : publicServices.value.filter((service) => service.categorySlug === selected.value),
)

watch([categories, categoriesLoaded], () => {
  if (categoriesLoaded.value && !categories.value.some((category) => category.slug === selected.value)) {
    selected.value = null
  }
})
watch(failure, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})

async function load() {
  await Promise.all([serviceStore.loadPublic(), categoryStore.load()])
  if (!active || booking.step !== 1 || publicError.value || !publicLoaded.value) return

  if (booking.service) {
    const current = publicServices.value.find((service) => service.slug === booking.service.slug)
    if (current) booking.service = current
    else booking.reset()
  }

  if (!preselect) return
  preselect = false
  const service = publicServices.value.find((service) => service.slug === route.query.service)
  if (service) booking.pickService(service)
}

onMounted(load)
onBeforeUnmount(() => { active = false })
useFocusRevalidation(load)
</script>

<template>
  <div class="space-y-4">
    <AppButton v-if="failure" variant="secondary" @click="load">Reintentar</AppButton>
    <CategoryChips v-if="categoriesLoaded" v-model="selected" :categories="categories" />
    <div v-if="loading" class="space-y-2" aria-label="Cargando servicios" aria-busy="true">
      <div v-for="n in 3" :key="n" class="h-20 rounded-md bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <p v-else-if="publicLoaded && !visible.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      No hay servicios en esta categoría.
    </p>
    <ul v-else-if="publicLoaded" class="space-y-2">
      <li v-for="service in visible" :key="service.slug">
        <button
          type="button"
          class="flex min-h-16 w-full items-center gap-3 rounded-md border border-border bg-surface px-4 py-3 text-left transition-colors hover:border-primary"
          @click="booking.pickService(service)"
        >
          <FallbackImage :sources="imagesOf(service)" class="h-12 w-16 shrink-0 rounded-sm object-cover" />
          <span class="flex-1">
            <span class="block text-lg font-semibold">{{ service.name }}</span>
            <span class="text-sm text-ink-soft">{{ formatDuration(service.durationMin) }}</span>
          </span>
          <span class="font-bold">{{ formatCOP(service.price) }}</span>
          <PhCaretRight :size="20" class="text-ink-soft" aria-hidden="true" />
        </button>
      </li>
    </ul>
  </div>
</template>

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
import { useToast } from '@/composables/useToast'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import CategoryChips from '@/components/public/categories/CategoryChips.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

const booking = useBookingStore()
const route = useRoute()
const categoryStore = useCategoryStore()
const { services, servicesError } = storeToRefs(booking)
const { categories, loaded: categoriesLoaded, error: categoryError } = storeToRefs(categoryStore)
const selected = ref(null)
const toast = useToast()
const loading = computed(() =>
  (services.value === null && !servicesError.value)
  || (!categoriesLoaded.value && !categoryError.value),
)
const failure = computed(() => servicesError.value || categoryError.value)
let active = true
let preselect = !booking.service && typeof route.query.service === 'string'

const imagesOf = (s) => withDefault(s.image, categories.value.find((c) => c.slug === s.categorySlug)?.image)

const visible = computed(() =>
  selected.value === null
    ? services.value
    : services.value.filter((service) => service.categorySlug === selected.value),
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
  await Promise.all([booking.loadServices(), categoryStore.load()])
  if (!active || booking.step !== 1 || !preselect || !services.value) return

  preselect = false
  const service = services.value.find((service) => service.slug === route.query.service)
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
      <div v-for="n in 3" :key="n" class="h-20 rounded-md bg-sand motion-safe:animate-pulse" />
    </div>
    <p v-else-if="services && !services.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      Por ahora no hay servicios para reservar en línea.
    </p>
    <p v-else-if="services && !visible.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      No hay servicios en esta categoría.
    </p>
    <ul v-else-if="services" class="space-y-2">
      <li v-for="service in visible" :key="service.slug">
        <button
          type="button"
          class="flex min-h-16 w-full items-center gap-3 rounded-md border px-4 py-3 text-left transition-colors hover:border-primary"
          :class="booking.service?.slug === service.slug ? 'border-primary bg-primary-soft' : 'border-border bg-surface'"
          :aria-pressed="booking.service?.slug === service.slug"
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

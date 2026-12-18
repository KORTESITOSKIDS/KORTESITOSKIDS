<script setup>
import { PhCaretRight } from '@phosphor-icons/vue'
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute } from 'vue-router'
import { getServices } from '@/services/serviceService'
import { formatCOP } from '@/lib/format'
import { formatDuration } from '@/lib/dateTime'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import { useBookingStore } from '@/stores/booking'
import { useCategoryStore } from '@/stores/category'
import CategoryChips from '@/components/public/categories/CategoryChips.vue'

const booking = useBookingStore()
const route = useRoute()
const services = ref([])
const categoryStore = useCategoryStore()
const { categories } = storeToRefs(categoryStore)
const selected = ref(null)

const imageOf = (s) => s.image || categories.value.find((c) => c.slug === s.categorySlug)?.image || DEFAULT_CATEGORY_IMAGE

const visible = computed(() =>
  selected.value === null ? services.value : services.value.filter((s) => s.categorySlug === selected.value),
)

onMounted(async () => {
  ;[services.value] = await Promise.all([getServices(), categoryStore.load()])
  // Coming from a "Reservar" button on a service card: skip this step.
  const preselected = services.value.find((s) => s.slug === route.query.service)
  if (preselected) booking.pickService(preselected)
})
</script>

<template>
  <div class="space-y-4">
    <CategoryChips v-model="selected" :categories="categories" />
    <ul class="space-y-2">
      <li v-for="service in visible" :key="service.slug">
        <button
          type="button"
          class="flex min-h-16 w-full items-center gap-3 rounded-md border border-border bg-surface px-4 py-3 text-left transition-colors hover:border-primary"
          @click="booking.pickService(service)"
        >
          <img :src="imageOf(service)" alt="" class="h-12 w-16 shrink-0 rounded-sm object-cover" />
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

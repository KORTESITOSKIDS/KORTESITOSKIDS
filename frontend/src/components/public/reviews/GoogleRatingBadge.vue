<script setup>
// Google rating badge over the About illustration; it asks Google once it reaches the screen.
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import ReviewStars from '@/components/public/reviews/ReviewStars.vue'
import { useToast } from '@/composables/useToast'
import { useWhenVisible } from '@/composables/useWhenVisible'
import { formatRating, reviewCount } from '@/lib/reviews'
import { useReviewStore } from '@/stores/review'

const store = useReviewStore()
const { place, error } = storeToRefs(store)
const toast = useToast()
const root = ref(null)

const shown = computed(() => place.value?.available && place.value.rating != null)

watch(error, (message) => {
  if (message) toast.error(message)
})

useWhenVisible(root, store.load)
</script>

<template>
  <div ref="root" class="absolute bottom-6 -left-2 min-h-px min-w-px lg:-left-6">
    <a
      v-if="shown"
      :href="place.google_url"
      target="_blank"
      rel="noopener noreferrer"
      class="flex items-center gap-3 rounded-lg bg-surface px-4 py-2.5 shadow-lg"
    >
      <span class="text-3xl leading-none font-bold text-ink">{{ formatRating(place.rating) }}<span class="sr-only"> de 5 estrellas en Google</span></span>
      <span class="flex flex-col gap-0.5">
        <ReviewStars :rating="place.rating" :size="14" />
        <span v-if="place.total" class="text-sm text-ink-soft">{{ reviewCount(place.total) }}</span>
      </span>
    </a>
  </div>
</template>

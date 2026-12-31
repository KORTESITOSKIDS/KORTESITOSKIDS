<script setup>
// Google rating badge over the About illustration. It is decorative: while loading or on a failure it shows nothing.
import { storeToRefs } from 'pinia'
import { computed, ref } from 'vue'
import GoogleMapsMark from '@/components/public/reviews/GoogleMapsMark.vue'
import ReviewStars from '@/components/public/reviews/ReviewStars.vue'
import { useWhenVisible } from '@/composables/useWhenVisible'
import { formatRating, reviewCount } from '@/lib/reviews'
import { useReviewStore } from '@/stores/review'

const store = useReviewStore()
const { place } = storeToRefs(store)
const root = ref(null)

const shown = computed(() => place.value?.available && place.value.rating != null)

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
      <span class="text-3xl leading-none font-bold text-ink">{{ formatRating(place.rating) }}<span class="sr-only"> de 5 estrellas</span></span>
      <span class="flex flex-col gap-0.5">
        <ReviewStars :rating="place.rating" :size="14" />
        <span class="text-sm text-ink-soft"><template v-if="place.total">{{ reviewCount(place.total) }} en </template><GoogleMapsMark /></span>
      </span>
    </a>
  </div>
</template>

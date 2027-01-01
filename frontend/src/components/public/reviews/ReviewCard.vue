<script setup>
// One Google review: author linked to their profile, date, stars with their number, text and its link on Google Maps.
import { PhArrowUpRight } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import GoogleMapsMark from '@/components/public/reviews/GoogleMapsMark.vue'
import ReviewStars from '@/components/public/reviews/ReviewStars.vue'
import { formatRating, initialOf, toneOf } from '@/lib/reviews'

const props = defineProps({
  review: { type: Object, required: true },
  index: { type: Number, default: 0 },
})

const photoFailed = ref(false)
const authorLink = computed(() => (props.review.author_url ? { href: props.review.author_url, target: '_blank', rel: 'noopener noreferrer' } : {}))
</script>

<template>
  <article class="flex h-full flex-col gap-3 rounded-lg border border-border bg-surface p-5">
    <header class="flex items-center gap-3">
      <img
        v-if="review.author_photo && !photoFailed"
        :src="review.author_photo"
        alt=""
        width="40"
        height="40"
        loading="lazy"
        referrerpolicy="no-referrer"
        class="size-10 shrink-0 rounded-full object-cover"
        @error="photoFailed = true"
      />
      <span v-else class="grid size-10 shrink-0 place-items-center rounded-full font-bold text-ink" :class="toneOf(index)" aria-hidden="true">
        {{ initialOf(review.author) }}
      </span>
      <div class="min-w-0">
        <component :is="review.author_url ? 'a' : 'p'" v-bind="authorLink" class="block truncate font-bold text-ink" :class="{ 'hover:underline': review.author_url }">
          {{ review.author }}
        </component>
        <p class="text-sm text-ink-soft">
          <template v-if="review.published_relative">{{ review.published_relative }} · </template><GoogleMapsMark />
        </p>
      </div>
    </header>

    <p class="flex items-center gap-2">
      <ReviewStars :rating="review.rating" />
      <span class="text-sm font-semibold text-ink">{{ formatRating(review.rating) }}<span class="sr-only"> de 5 estrellas</span></span>
    </p>
    <p v-if="review.text" class="line-clamp-5 whitespace-pre-line text-ink">{{ review.text }}</p>
    <p v-if="review.translated" class="text-sm text-ink-soft">Traducida por Google</p>
    <!-- Google's policies ask that every review can be opened on Google Maps. -->
    <a
      v-if="review.google_url"
      :href="review.google_url"
      target="_blank"
      rel="noopener noreferrer"
      class="mt-auto inline-flex min-h-12 w-fit items-center gap-1 font-bold text-ink underline underline-offset-4"
    >
      <span>Ver en <GoogleMapsMark /><span class="sr-only">: reseña de {{ review.author }}</span></span>
      <PhArrowUpRight :size="18" aria-hidden="true" />
    </a>
  </article>
</template>

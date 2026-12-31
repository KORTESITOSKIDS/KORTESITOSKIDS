<script setup>
// One Google review: the author linked to their Google profile (as Google asks), date, stars and text.
import { PhArrowUpRight } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import ReviewStars from '@/components/public/reviews/ReviewStars.vue'
import { initialOf, toneOf } from '@/lib/reviews'

const props = defineProps({
  review: { type: Object, required: true },
  index: { type: Number, default: 0 },
})

const LONG_TEXT = 220 // characters that no longer fit in the five visible lines
const photoFailed = ref(false)
const isLong = computed(() => props.review.text.length > LONG_TEXT)
const meta = computed(() => [props.review.published_relative, 'Google'].filter(Boolean).join(' · '))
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
        <p class="text-sm text-ink-soft">{{ meta }}</p>
      </div>
    </header>

    <p class="flex">
      <ReviewStars :rating="review.rating" />
      <span class="sr-only">{{ review.rating }} de 5 estrellas</span>
    </p>
    <p v-if="review.text" class="line-clamp-5 whitespace-pre-line text-ink">{{ review.text }}</p>
    <a
      v-if="isLong && review.google_url"
      :href="review.google_url"
      target="_blank"
      rel="noopener noreferrer"
      class="mt-auto inline-flex min-h-12 w-fit items-center gap-1 font-bold text-ink underline underline-offset-4"
    >
      Ver en Google<span class="sr-only">: reseña de {{ review.author }}</span>
      <PhArrowUpRight :size="18" aria-hidden="true" />
    </a>
  </article>
</template>

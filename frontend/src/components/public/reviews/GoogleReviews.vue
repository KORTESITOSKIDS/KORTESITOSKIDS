<script setup>
// «Lo que dicen de nosotros»: Google's rating and its positive reviews; asked only when the section is seen.
import { PhArrowUpRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import GoogleMapsMark from '@/components/public/reviews/GoogleMapsMark.vue'
import ReviewCard from '@/components/public/reviews/ReviewCard.vue'
import ReviewStars from '@/components/public/reviews/ReviewStars.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import RetryState from '@/components/ui/display/RetryState.vue'
import SectionHeading from '@/components/ui/display/SectionHeading.vue'
import { useToast } from '@/composables/useToast'
import { useWhenVisible } from '@/composables/useWhenVisible'
import { formatRating, reviewCount } from '@/lib/reviews'
import { useReviewStore } from '@/stores/review'

// The stack brings the animation library: it downloads only when there are reviews to show.
const CardStack = defineAsyncComponent(() => import('@/components/ui/display/CardStack.vue'))

const store = useReviewStore()
const { place, error } = storeToRefs(store)
const toast = useToast()
const root = ref(null)

const loading = computed(() => !place.value && !error.value)
// The server only sends 4 and 5 star reviews; the rating is still Google's full average.
const reviews = computed(() => (place.value?.available ? place.value.reviews : []))
const hasRating = computed(() => place.value?.available && place.value.rating != null)
// Without the Google place id there is nothing to show or to link to.
const visible = computed(() => !place.value || Boolean(place.value.google_url))
const wide = computed(() => loading.value || error.value || reviews.value.length)

watch(error, (message) => {
  if (message) toast.error(message)
})

useWhenVisible(root, store.load)
</script>

<template>
  <section
    v-if="visible"
    id="resenas"
    ref="root"
    aria-labelledby="reviews-title"
    class="mx-auto grid max-w-6xl scroll-mt-32 gap-8 overflow-x-clip px-4 pt-6 pb-14 lg:gap-12 lg:px-8 lg:pb-20"
    :class="{ 'lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]': wide }"
  >
    <div class="space-y-5 lg:pt-6">
      <SectionHeading title-id="reviews-title">
        Lo que dicen de nosotros
        <template #eyebrow>Reseñas de <GoogleMapsMark /></template>
      </SectionHeading>

      <!-- While loading, the same room as the rating, the notice and the two buttons, so nothing jumps. -->
      <div v-if="loading" class="max-w-md space-y-5" aria-hidden="true">
        <div class="h-16 w-56 rounded-md bg-sand motion-safe:animate-pulse" />
        <div class="h-12 rounded-md bg-sand motion-safe:animate-pulse" />
        <div class="h-13 rounded-pill bg-sand motion-safe:animate-pulse" />
        <div class="h-13 rounded-pill bg-sand motion-safe:animate-pulse" />
      </div>
      <div v-else-if="hasRating" class="flex items-center gap-4">
        <p class="text-6xl leading-none font-bold text-ink">
          {{ formatRating(place.rating) }}<span class="sr-only"> de 5 estrellas</span>
        </p>
        <div class="space-y-1">
          <ReviewStars :rating="place.rating" :size="22" />
          <p v-if="place.total" class="text-ink-soft">{{ reviewCount(place.total) }} en <GoogleMapsMark /></p>
        </div>
      </div>

      <template v-if="place">
        <!-- Google's policies ask to say how the reviews are filtered. -->
        <p v-if="reviews.length" class="max-w-md text-ink-soft">
          Mostramos algunas reseñas de 4 y 5 estrellas, en el orden de relevancia de <GoogleMapsMark />.
        </p>
        <p v-else class="max-w-md text-ink-soft">Mira lo que dicen las familias en nuestro perfil de <GoogleMapsMark />.</p>
        <div class="flex max-w-md flex-col gap-3">
          <AppButton :href="place.google_url" block>
            <span>{{ reviews.length ? 'Ver todas en' : 'Ver reseñas en' }} <GoogleMapsMark /></span> <PhArrowUpRight :size="20" aria-hidden="true" />
          </AppButton>
          <AppButton v-if="place.available && place.write_review_url" :href="place.write_review_url" variant="secondary" block>
            Dejar una reseña
          </AppButton>
        </div>
      </template>
    </div>

    <RetryState v-if="error" @retry="store.load" />
    <div v-else-if="loading" role="status" class="mx-auto w-full max-w-md space-y-5 pt-6 pr-8">
      <span class="sr-only">Cargando reseñas…</span>
      <div class="h-80 rounded-lg bg-sand motion-safe:animate-pulse" aria-hidden="true" />
      <div class="h-12" aria-hidden="true" />
    </div>
    <!-- Room on the top right for the fan of cards behind the first one. -->
    <div v-else-if="reviews.length" class="mx-auto w-full max-w-md pt-6 pr-8">
      <CardStack
        :items="reviews"
        :item-key="(review, index) => `${review.author}-${index}`"
        item-label="Reseña"
        label="Reseñas de Google Maps"
        stack-class="h-80"
      >
        <template #default="{ item, index }">
          <ReviewCard :review="item" :index="index" />
        </template>
      </CardStack>
    </div>
  </section>
</template>

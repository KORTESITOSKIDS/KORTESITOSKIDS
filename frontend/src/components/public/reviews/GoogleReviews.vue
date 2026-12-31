<script setup>
// «Lo que dicen de nosotros»: the Google rating and its five reviews as a card stack. Google is asked only when this section reaches the screen.
import { PhArrowUpRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import ReviewCard from '@/components/public/reviews/ReviewCard.vue'
import ReviewStars from '@/components/public/reviews/ReviewStars.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import CardStack from '@/components/ui/display/CardStack.vue'
import RetryState from '@/components/ui/display/RetryState.vue'
import SectionHeading from '@/components/ui/display/SectionHeading.vue'
import { useToast } from '@/composables/useToast'
import { useWhenVisible } from '@/composables/useWhenVisible'
import { formatRating, reviewCount } from '@/lib/reviews'
import { useReviewStore } from '@/stores/review'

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
    class="mx-auto grid max-w-6xl scroll-mt-32 gap-8 overflow-x-clip px-4 pt-6 pb-14 lg:items-center lg:gap-12 lg:px-8 lg:pb-20"
    :class="{ 'lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]': wide }"
  >
    <div class="space-y-5">
      <SectionHeading eyebrow="Reseñas de Google" title-id="reviews-title">Lo que dicen de nosotros</SectionHeading>

      <div v-if="loading" class="h-16 w-56 rounded-md bg-sand motion-safe:animate-pulse" aria-hidden="true" />
      <div v-else-if="hasRating" class="flex items-center gap-4">
        <p class="text-6xl leading-none font-bold text-ink">
          {{ formatRating(place.rating) }}<span class="sr-only"> de 5 estrellas</span>
        </p>
        <div class="space-y-1">
          <ReviewStars :rating="place.rating" :size="22" />
          <p v-if="place.total" class="text-ink-soft">{{ reviewCount(place.total) }}</p>
        </div>
      </div>

      <template v-if="place">
        <p class="max-w-md text-ink-soft">
          {{ place.available ? 'Algunas opiniones de clientes, tomadas del perfil del negocio en Google.' : 'Mira lo que dicen las familias en nuestro perfil de Google.' }}
        </p>
        <div class="flex max-w-md flex-col gap-3">
          <AppButton :href="place.google_url" block>
            {{ place.available ? 'Ver todas en Google' : 'Ver reseñas en Google' }} <PhArrowUpRight :size="20" aria-hidden="true" />
          </AppButton>
          <AppButton v-if="place.available && place.write_review_url" :href="place.write_review_url" variant="secondary" block>
            Dejar una reseña
          </AppButton>
        </div>
      </template>
    </div>

    <RetryState v-if="error" @retry="store.load" />
    <div v-else-if="loading" role="status" class="mx-auto w-full max-w-md pt-6 pr-8">
      <span class="sr-only">Cargando reseñas…</span>
      <div class="h-80 rounded-lg bg-sand motion-safe:animate-pulse" aria-hidden="true" />
    </div>
    <!-- Room on the top right for the fan of cards behind the first one. -->
    <div v-else-if="reviews.length" class="mx-auto w-full max-w-md pt-6 pr-8">
      <CardStack
        :items="reviews"
        :item-key="(review, index) => `${review.author}-${index}`"
        item-label="Reseña"
        label="Reseñas de Google"
        stack-class="h-80"
      >
        <template #default="{ item, index }">
          <ReviewCard :review="item" :index="index" />
        </template>
      </CardStack>
    </div>
  </section>
</template>

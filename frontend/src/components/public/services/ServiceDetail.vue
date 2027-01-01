<script setup>
// The service as a big salon ticket: photo, details and the stub to book it.
import { PhCalendarBlank, PhCaretLeft, PhClock } from '@phosphor-icons/vue'
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ServiceBookingBar from '@/components/public/services/ServiceBookingBar.vue'
import ServiceDetailMedia from '@/components/public/services/ServiceDetailMedia.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { formatCOP } from '@/lib/format'
import { formatDuration } from '@/lib/dateTime'

defineProps({
  service: { type: Object, required: true },
  back: { type: Object, required: true },
  fallbackImage: { type: String, default: '' },
  tone: { type: String, default: 'bg-linen' },
  categoryName: { type: String, default: '' },
})

const priceRef = ref(null)
const summary = ref(false)
let observer

// Once the price leaves the screen (or hides behind the stub), the stub repeats name and price.
onMounted(() => {
  observer = new IntersectionObserver(([entry]) => (summary.value = !entry.isIntersecting), {
    rootMargin: '0px 0px -170px 0px',
  })
  observer.observe(priceRef.value)
})
onBeforeUnmount(() => observer?.disconnect())
</script>

<template>
  <div>
    <RouterLink
      :to="back.to"
      class="hidden min-h-12 items-center gap-1.5 rounded-pill bg-surface pr-5 pl-3 font-bold text-ink shadow-sm lg:inline-flex"
    >
      <PhCaretLeft :size="18" weight="bold" aria-hidden="true" />
      {{ back.label }}
    </RouterLink>

    <!-- Phones: the picture edge to edge and a cream sheet over it. Desktop: one ticket with its stub. -->
    <div class="ticket -mx-4 -mt-8 lg:mx-0 lg:mt-6">
      <article class="ticket-detail lg:grid lg:grid-cols-[22rem_minmax(0,1fr)_18.75rem] lg:overflow-hidden lg:rounded-lg lg:bg-surface">
        <ServiceDetailMedia :images="[service.image, fallbackImage]" :video="service.video" :back="back" :tone="tone" :category-name="categoryName" />

        <div class="relative -mt-6 rounded-t-lg bg-bg px-4 pt-7 pb-6 lg:mt-0 lg:self-center lg:rounded-none lg:bg-transparent lg:px-10 lg:py-8">
          <h1 class="text-4xl leading-tight font-bold text-balance wrap-break-word lg:text-5xl">{{ service.name }}</h1>
          <p v-if="service.description" class="mt-3 text-lg leading-snug text-ink-soft lg:text-xl">{{ service.description }}</p>
          <div ref="priceRef" class="mt-5 flex items-center justify-between gap-3 border-t-2 border-dashed border-border pt-5 lg:border-t-0 lg:pt-0">
            <span class="inline-flex items-center gap-1.5 rounded-pill bg-sand px-3 py-1.5 font-bold whitespace-nowrap text-ink">
              <PhClock :size="18" aria-hidden="true" />{{ formatDuration(service.durationMin) }}
            </span>
            <p class="text-3xl leading-tight font-bold whitespace-nowrap tabular-nums lg:hidden">{{ formatCOP(service.price) }}</p>
          </div>
        </div>

        <div class="my-6 hidden flex-col items-center justify-center gap-4 border-l-2 border-dashed border-border px-8 text-center lg:flex">
          <p class="text-sm text-ink-soft">Precio</p>
          <p class="-mt-3 text-4xl leading-tight font-bold whitespace-nowrap tabular-nums">{{ formatCOP(service.price) }}</p>
          <AppButton :to="{ name: 'book', query: { service: service.slug } }" block>
            <PhCalendarBlank :size="20" aria-hidden="true" />
            Reservar
          </AppButton>
          <p class="text-balance text-sm text-ink-soft">Después eliges peluquero, día y hora.</p>
        </div>
      </article>
    </div>

    <ServiceBookingBar :service="service" :summary="summary" />
  </div>
</template>

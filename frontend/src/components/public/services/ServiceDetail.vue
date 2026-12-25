<script setup>
// The service as a big salon ticket: photo, details and the stub to book it.
import { PhCalendarBlank, PhCaretLeft } from '@phosphor-icons/vue'
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ServiceBookingBar from '@/components/public/services/ServiceBookingBar.vue'
import ServiceDetailMedia from '@/components/public/services/ServiceDetailMedia.vue'
import ServiceDuration from '@/components/public/services/ServiceDuration.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { formatCOP } from '@/lib/format'
import { withDefault } from '@/lib/images'

defineProps({
  service: { type: Object, required: true },
  back: { type: Object, required: true },
  fallbackImage: { type: String, required: true },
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
      class="hidden min-h-12 items-center gap-1.5 pr-3 text-lg font-semibold text-primary-hover lg:inline-flex"
    >
      <PhCaretLeft :size="20" weight="bold" aria-hidden="true" />
      {{ back.label }}
    </RouterLink>

    <div class="ticket lg:mt-2">
      <article class="ticket-detail overflow-hidden rounded-t-lg bg-surface lg:grid lg:grid-cols-[25rem_minmax(0,1fr)_18.75rem] lg:rounded-lg">
        <ServiceDetailMedia :images="withDefault(service.image, fallbackImage)" :video="service.video" :back="back" />

        <div class="px-4.5 pt-4.5 pb-5 lg:self-center lg:px-10 lg:py-8">
          <h1 class="text-2xl leading-tight font-bold text-balance wrap-break-word lg:text-3xl">{{ service.name }}</h1>
          <p v-if="service.description" class="mt-2 text-lg leading-snug text-ink-soft lg:mt-3.5 lg:text-xl">
            {{ service.description }}
          </p>
          <div ref="priceRef" class="mt-4 flex items-center justify-between gap-3 lg:mt-7">
            <p class="text-2xl leading-tight font-bold whitespace-nowrap tabular-nums lg:hidden">{{ formatCOP(service.price) }}</p>
            <ServiceDuration :minutes="service.durationMin" />
          </div>
        </div>

        <div class="my-6 hidden flex-col items-center justify-center gap-4.5 border-l-2 border-dashed border-border px-8 text-center lg:flex">
          <p class="text-3xl leading-tight font-bold whitespace-nowrap tabular-nums">{{ formatCOP(service.price) }}</p>
          <AppButton :to="{ name: 'book', query: { service: service.slug } }" block>
            <PhCalendarBlank :size="20" weight="bold" aria-hidden="true" />
            Reservar
          </AppButton>
          <p class="text-balance text-ink-soft">Después eliges peluquero, día y hora.</p>
        </div>
      </article>
    </div>

    <ServiceBookingBar :service="service" :summary="summary" />
  </div>
</template>

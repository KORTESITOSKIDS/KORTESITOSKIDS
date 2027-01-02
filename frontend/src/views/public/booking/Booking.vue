<script setup>
import { onBeforeUnmount, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BookingConfirmation from '@/components/public/booking/BookingConfirmation.vue'
import BookingProgress from '@/components/public/booking/BookingProgress.vue'
import BookingSummary from '@/components/public/booking/BookingSummary.vue'
import StepDetails from '@/components/public/booking/StepDetails.vue'
import StepSchedule from '@/components/public/booking/StepSchedule.vue'
import StepService from '@/components/public/booking/StepService.vue'
import StepWorker from '@/components/public/booking/StepWorker.vue'
import { scrollToTop } from '@/composables/useLenis'
import { BOOKING_SERVICE_UNAVAILABLE, useToast } from '@/composables/useToast'
import { useBookingStore } from '@/stores/booking'

const booking = useBookingStore()
const toast = useToast()
const route = useRoute()
const slug = typeof route.query.service === 'string' ? route.query.service : null

// The link's service is read once, so a reload starts from zero.
if (slug) useRouter().replace({ name: 'book' })

async function open() {
  if (await booking.start(slug)) toast.info(BOOKING_SERVICE_UNAVAILABLE)
}

open()
onBeforeUnmount(booking.leave)
watch(() => booking.step, scrollToTop)
</script>

<template>
  <section class="mx-auto max-w-6xl px-4 py-8 lg:px-8 lg:py-12">
    <BookingProgress />
    <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_320px]">
      <!-- min-w-0: lets the horizontal day scroller shrink instead of widening the grid -->
      <div class="min-w-0 space-y-4">
        <BookingSummary v-if="booking.step > 1 && booking.step < 5" compact class="lg:hidden" />
        <StepService v-if="booking.step === 1" />
        <StepWorker v-else-if="booking.step === 2" />
        <StepSchedule v-else-if="booking.step === 3" />
        <StepDetails v-else-if="booking.step === 4" />
        <BookingConfirmation v-else />
      </div>
      <BookingSummary v-if="booking.step < 5" class="hidden lg:block" />
    </div>
  </section>
</template>

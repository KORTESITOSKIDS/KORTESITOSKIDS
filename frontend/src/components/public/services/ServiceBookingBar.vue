<script setup>
// Mobile stub fixed at the bottom: the scissors cut the dashed line to start the booking.
import { PhScissors } from '@phosphor-icons/vue'
import { onBeforeUnmount, ref } from 'vue'
import { useRouter } from 'vue-router'
import SlideCommit from '@/components/ui/controls/SlideCommit.vue'
import { formatCOP } from '@/lib/format'

const props = defineProps({
  service: { type: Object, required: true },
  summary: { type: Boolean, default: false },
})

const router = useRouter()
const cut = ref(0)
let timer

// Leaves «¡Listo!» on screen for a moment before opening the booking.
function openBooking() {
  timer = setTimeout(() => router.push({ name: 'book', query: { service: props.service.slug } }), 600)
}

onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div
    class="ticket fixed inset-x-4 bottom-[calc(0.75rem+env(safe-area-inset-bottom))] z-30 mx-auto max-w-136 origin-top-right motion-safe:rotate-[calc(var(--cut)*-0.012deg)] lg:hidden"
    :style="{ '--cut': cut }"
  >
    <div class="ticket-stub rounded-b-lg bg-surface px-3.5 pt-4 pb-3">
      <Transition
        enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
        enter-from-class="opacity-0 -translate-y-1"
        leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
        leave-to-class="opacity-0"
      >
        <p v-if="summary" class="mb-3 flex items-baseline justify-between gap-3 px-1 text-ink">
          <span class="truncate font-semibold">{{ service.name }}</span>
          <span class="text-lg font-bold whitespace-nowrap tabular-nums">{{ formatCOP(service.price) }}</span>
        </p>
      </Transition>
      <SlideCommit
        label="Desliza para reservar"
        :aria-label="`Desliza para reservar ${service.name}`"
        @progress="cut = $event"
        @done="openBooking"
      >
        <template #icon><PhScissors :size="28" weight="bold" /></template>
      </SlideCommit>
      <p class="mt-2 text-center text-sm text-ink-soft">Después eliges peluquero, día y hora.</p>
    </div>
    <div
      class="absolute inset-x-4.5 -top-px border-t-2 border-dashed border-border"
      :style="{ clipPath: `inset(-2px 0 -2px ${cut}%)` }"
      aria-hidden="true"
    />
  </div>
</template>

<script setup>
// Category page hero (Pasarela) on its pastel. Phones: a frosted card with the name and the summary
// beside the picture. Desktop: «CATEGORÍA», the big name, the summary and «Reservar cita», with the picture on the right.
import { PhCalendarBlank } from '@phosphor-icons/vue'
import { computed } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'
import { formatCOP } from '@/lib/format'

const props = defineProps({
  category: { type: Object, required: true },
  services: { type: Array, default: () => [] },
  tone: { type: String, default: 'bg-linen' },
})

const lowest = computed(() => (props.services.length ? formatCOP(Math.min(...props.services.map((service) => service.price))) : ''))
const count = computed(() => (props.services.length === 1 ? '1 servicio' : `${props.services.length} servicios`))
</script>

<template>
  <section aria-labelledby="category-title" class="relative isolate flex min-h-48 overflow-hidden rounded-lg lg:min-h-64 lg:items-center" :class="tone">
    <div class="relative z-10 flex flex-1 items-center p-4 lg:p-10">
      <div class="rounded-md p-4 max-lg:bg-surface/85 max-lg:shadow-lg max-lg:backdrop-blur-xl lg:p-0">
        <p class="hidden text-sm font-medium tracking-[0.2em] text-ink-soft uppercase lg:block">Categoría</p>
        <h1 id="category-title" class="text-2xl leading-tight wrap-break-word sm:text-3xl lg:mt-2 lg:text-5xl">{{ category.name }}</h1>
        <p v-if="services.length" class="mt-1 text-ink lg:mt-3 lg:text-lg">
          {{ count }}<template v-if="services.length > 1">, desde</template><template v-else>,</template> <strong>{{ lowest }}</strong>
        </p>
        <AppButton to="/book" class="mt-6 max-lg:hidden!"><PhCalendarBlank :size="20" aria-hidden="true" /> Reservar cita</AppButton>
      </div>
    </div>
    <div class="relative w-2/5 shrink-0 lg:m-4 lg:w-[38%] lg:self-stretch lg:overflow-hidden lg:rounded-md lg:bg-surface/25 lg:shadow-sm">
      <FallbackImage :sources="[category.image]" class="absolute inset-0 size-full object-cover" />
    </div>
  </section>
</template>

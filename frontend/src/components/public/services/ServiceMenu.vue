<script setup>
// A list of services, one ticket each.
import { useId } from 'vue'
import ServiceTicket from '@/components/public/services/ServiceTicket.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'

defineProps({
  title: { type: String, default: 'Elige el servicio' },
  services: { type: Array, default: () => [] },
  fallbackImage: { type: String, default: '' },
  loading: { type: Boolean, default: false },
  failed: { type: Boolean, default: false },
})
const emit = defineEmits(['retry'])

const titleId = useId()
const listClass = 'space-y-3 lg:space-y-4'
</script>

<template>
  <section :aria-labelledby="titleId" class="mt-8 lg:mt-10">
    <h2 :id="titleId" class="mb-4 text-xl lg:text-2xl">{{ title }}</h2>

    <AppButton v-if="failed" class="mb-3" variant="secondary" @click="emit('retry')">Reintentar</AppButton>
    <div v-if="loading" role="status">
      <span class="sr-only">Cargando servicios…</span>
      <div :class="listClass" aria-hidden="true">
        <div v-for="n in 3" :key="n" class="ticket">
          <div class="ticket-paper">
            <div class="row-span-2 mb-3 size-28 rounded-sm bg-primary-soft motion-safe:animate-pulse lg:absolute lg:inset-y-0 lg:mb-0 lg:left-0 lg:h-full lg:w-55 lg:rounded-none" />
            <div class="col-span-2 row-span-2 space-y-2 lg:col-span-1 lg:row-span-1">
              <div class="h-6 w-2/3 rounded-pill bg-primary-soft motion-safe:animate-pulse lg:w-1/3" />
              <div class="h-4 rounded-pill bg-primary-soft motion-safe:animate-pulse lg:w-2/3" />
              <div class="h-6 w-1/2 rounded-pill bg-primary-soft motion-safe:animate-pulse lg:w-1/4" />
            </div>
            <div class="col-span-3 h-12 w-32 self-center justify-self-end rounded-pill bg-primary-soft motion-safe:animate-pulse lg:col-span-1 lg:w-full" />
          </div>
        </div>
      </div>
    </div>
    <p v-else-if="!failed && !services.length" class="rounded-lg bg-surface p-6 text-center text-ink-soft">
      Aún no hay servicios en esta categoría. Prueba con otra.
    </p>
    <ul v-else-if="services.length" :class="listClass">
      <ServiceTicket v-for="service in services" :key="service.slug" :service="service" :fallback-image="fallbackImage" />
    </ul>
  </section>
</template>

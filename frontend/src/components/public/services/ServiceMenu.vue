<script setup>
// A list of services, one ticket each.
import { PhArrowRight, PhScissors, PhWhatsappLogo } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { useId } from 'vue'
import { RouterLink } from 'vue-router'
import { useBusinessStore } from '@/stores/business'
import ServiceTicket from '@/components/public/services/ServiceTicket.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import RetryState from '@/components/ui/display/RetryState.vue'

defineProps({
  title: { type: String, default: 'Elige el servicio' },
  services: { type: Array, default: () => [] },
  fallbackImage: { type: String, default: '' },
  tone: { type: String, default: 'bg-linen' },
  categoryName: { type: String, default: '' }, // for the empty state
  more: { type: Object, default: null }, // { to, label }: a link beside the title
  loading: { type: Boolean, default: false },
  failed: { type: Boolean, default: false },
})
const emit = defineEmits(['retry'])

const titleId = useId()
const { business } = storeToRefs(useBusinessStore())
const listClass = 'space-y-3 lg:space-y-4'
</script>

<template>
  <section :aria-labelledby="titleId" class="mt-8 lg:mt-10">
    <div class="mb-4 flex items-end justify-between gap-4">
      <h2 :id="titleId" class="text-3xl lg:text-4xl">{{ title }}</h2>
      <RouterLink v-if="more" :to="more.to" class="hidden min-h-12 shrink-0 items-center gap-2 font-bold text-ink underline underline-offset-4 lg:inline-flex">
        {{ more.label }} <PhArrowRight :size="20" aria-hidden="true" />
      </RouterLink>
    </div>

    <RetryState v-if="failed" @retry="emit('retry')" />
    <div v-if="loading" role="status">
      <span class="sr-only">Cargando servicios…</span>
      <div :class="listClass" aria-hidden="true">
        <div v-for="n in 3" :key="n" class="overflow-hidden rounded-lg bg-surface lg:flex lg:h-36">
          <div class="aspect-[2/1] bg-sand motion-safe:animate-pulse lg:aspect-auto lg:w-44" />
          <div class="flex-1 space-y-2 p-5">
            <div class="h-6 w-2/3 rounded-pill bg-sand motion-safe:animate-pulse lg:w-1/3" />
            <div class="h-4 rounded-pill bg-sand motion-safe:animate-pulse lg:w-2/3" />
          </div>
          <div class="h-16 bg-surface p-5 lg:h-auto lg:w-52"><div class="h-12 rounded-pill bg-sand motion-safe:animate-pulse" /></div>
        </div>
      </div>
    </div>
    <div v-else-if="!failed && !services.length" class="mx-auto max-w-lg space-y-4 rounded-lg border border-border p-8 text-center">
      <span class="mx-auto grid size-24 place-items-center rounded-full bg-peach text-ink" aria-hidden="true"><PhScissors :size="40" /></span>
      <p class="text-2xl font-bold text-ink">Pronto habrá servicios en {{ categoryName || 'esta categoría' }}</p>
      <p class="text-ink-soft">Mientras tanto, mira las otras categorías o escríbenos por WhatsApp.</p>
      <div class="grid gap-3">
        <AppButton to="/services">Ver todos los servicios <PhArrowRight :size="20" aria-hidden="true" /></AppButton>
        <AppButton v-if="business?.whatsapp_url" :href="business.whatsapp_url" variant="outline">
          <PhWhatsappLogo :size="22" class="text-whatsapp" aria-hidden="true" /> Escribir por WhatsApp
        </AppButton>
      </div>
    </div>
    <ul v-else-if="services.length" :class="listClass">
      <ServiceTicket v-for="service in services" :key="service.slug" :service="service" :fallback-image="fallbackImage" :tone="tone" />
    </ul>
  </section>
</template>

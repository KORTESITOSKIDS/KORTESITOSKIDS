<script setup>
// One service as a salon ticket: the whole ticket opens the service page.
import { RouterLink } from 'vue-router'
import ServiceDuration from '@/components/public/services/ServiceDuration.vue'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'
import { formatCOP } from '@/lib/format'
import { withDefault } from '@/lib/images'

defineProps({
  service: { type: Object, required: true },
  fallbackImage: { type: String, required: true },
})
</script>

<template>
  <li class="ticket">
    <article class="ticket-paper group">
      <FallbackImage
        :sources="withDefault(service.image, fallbackImage)"
        loading="lazy"
        class="row-span-2 mb-3 size-28 rounded-sm bg-primary-soft object-cover lg:absolute lg:inset-y-0 lg:mb-0 lg:left-0 lg:h-full lg:w-55 lg:rounded-none"
      />
      <div class="col-span-2 lg:col-span-1 lg:self-end">
        <h3 class="text-lg leading-tight font-semibold wrap-break-word text-ink lg:text-xl">{{ service.name }}</h3>
        <p v-if="service.description" class="mt-1 line-clamp-2 leading-snug text-ink-soft">{{ service.description }}</p>
      </div>
      <p class="col-span-2 pt-1.5 pb-3 text-xl leading-tight font-bold text-ink tabular-nums lg:col-span-1 lg:self-end lg:p-0 lg:text-center lg:text-2xl">
        {{ formatCOP(service.price) }}
      </p>
      <ServiceDuration :minutes="service.durationMin" class="col-span-2 self-center lg:col-span-1 lg:self-start lg:pt-1" />
      <RouterLink
        :to="`/services/${service.slug}`"
        :aria-label="`Ver detalles de ${service.name}`"
        class="inline-flex min-h-12 items-center justify-center self-center rounded-pill bg-primary-soft px-4 font-semibold whitespace-nowrap text-primary-hover transition-colors group-hover:bg-border after:absolute after:inset-0 sm:px-6"
      >
        Ver detalles
      </RouterLink>
    </article>
  </li>
</template>

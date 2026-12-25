<script setup>
import { PhCaretRight, PhStar } from '@phosphor-icons/vue'
import ServiceReference from '@/components/admin/services/ServiceReference.vue'
import ServiceThumb from '@/components/admin/services/ServiceThumb.vue'
import { formatClockTime, formatDuration, formatShortDate } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'

defineProps({
  services: { type: Array, default: () => [] },
  skeletonRows: { type: Number, default: 0 },
})

const bar = 'block rounded-pill bg-primary-soft motion-safe:animate-pulse'
</script>

<template>
  <ul v-if="skeletonRows" class="flex flex-col gap-2" aria-hidden="true">
    <li v-for="row in skeletonRows" :key="row" class="flex flex-col gap-2 rounded-md border border-border bg-surface px-3 py-2.5">
      <div class="flex items-center gap-2.5">
        <span class="size-11 shrink-0 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <div class="flex h-11 flex-1 flex-col justify-center gap-2">
          <span :class="bar" class="h-4 w-3/5" />
          <span :class="bar" class="h-3 w-4/5" />
        </div>
        <span :class="bar" class="h-4 w-16" />
      </div>
      <div class="flex h-10.5 items-center gap-1.5 border-t-2 border-dashed border-border pt-2">
        <span :class="bar" class="h-5 w-14" />
        <span :class="bar" class="h-5 w-14" />
        <span class="ml-auto flex flex-col items-end gap-1.5">
          <span :class="bar" class="h-3 w-32" />
          <span :class="bar" class="h-3 w-20" />
        </span>
      </div>
    </li>
  </ul>
  <ul v-else class="flex flex-col gap-2">
    <li v-for="service in services" :key="service.reference">
      <article class="relative flex flex-col gap-2 rounded-md border border-border bg-surface px-3 py-2.5 transition-colors hover:border-primary has-[a:focus-visible]:outline-3 has-[a:focus-visible]:outline-ink">
        <div class="flex items-center gap-2.5">
          <ServiceThumb :image="service.image_url" :fallback="service.fallbackImage" class="size-11" />
          <div class="min-w-0 flex-1">
            <h3 class="flex items-center gap-1">
              <RouterLink
                :to="{ name: 'admin-service-edit', params: { reference: service.reference } }"
                class="truncate font-semibold text-ink outline-none after:absolute after:inset-0 after:rounded-md"
              >
                {{ service.name }}
              </RouterLink>
              <template v-if="service.featured">
                <PhStar :size="16" weight="fill" class="shrink-0 text-star" aria-hidden="true" />
                <span class="sr-only">Destacado</span>
              </template>
            </h3>
            <p class="flex min-w-0 items-center gap-1.5 text-xs text-ink-soft">
              <span class="shrink-0">{{ service.categoryName }}</span>
              <span aria-hidden="true">·</span>
              <ServiceReference :reference="service.reference" />
            </p>
          </div>
          <strong class="font-semibold whitespace-nowrap">{{ formatCOP(service.price) }}</strong>
        </div>
        <div class="flex items-center gap-1.5 border-t-2 border-dashed border-border pt-2 text-xs">
          <span class="rounded-pill bg-aqua px-2 py-0.5 font-medium whitespace-nowrap text-ink">{{ formatDuration(service.duration_min) }}</span>
          <span class="rounded-pill px-2 py-0.5 font-medium" :class="service.active ? 'bg-success-bg text-success' : 'bg-bg text-ink-soft ring-1 ring-border ring-inset'">
            {{ service.active ? 'Visible' : 'Oculto' }}
          </span>
          <span v-if="service.updated_at" class="ml-auto min-w-0 text-right text-ink-soft">
            <span class="block">Act. {{ formatShortDate(service.updated_at) }} · {{ formatClockTime(service.updated_at) }}</span>
            <span v-if="service.updated_by_user" class="block truncate" :title="`por ${service.updated_by_user.name}`">
              por {{ service.updated_by_user.name }}
            </span>
          </span>
          <PhCaretRight :size="16" class="shrink-0 text-primary-hover" :class="{ 'ml-auto': !service.updated_at }" aria-hidden="true" />
        </div>
      </article>
    </li>
  </ul>
</template>

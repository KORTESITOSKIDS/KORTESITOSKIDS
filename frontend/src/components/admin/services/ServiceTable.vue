<script setup>
import { PhPencilSimple, PhStar } from '@phosphor-icons/vue'
import ServiceReference from '@/components/admin/services/ServiceReference.vue'
import ServiceThumb from '@/components/admin/services/ServiceThumb.vue'
import { formatClockTime, formatDuration, formatShortDate } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'

defineProps({
  services: { type: Array, default: () => [] },
  skeletonRows: { type: Number, default: 0 },
})

const editLink = (service) => ({ name: 'admin-service-edit', params: { reference: service.reference } })
const bar = 'block rounded-pill bg-primary-soft motion-safe:animate-pulse'
</script>

<template>
  <table class="w-full table-fixed border-collapse">
    <caption class="sr-only">Servicios de esta página</caption>
    <thead class="sticky top-0 z-10 text-left text-sm text-ink-soft [&_th]:bg-bg [&_th]:shadow-[inset_0_-1px_0_var(--color-border)]">
      <tr>
        <th scope="col" class="w-[5%] py-2.5 pl-3.5 text-center font-medium">
          <PhStar :size="16" class="inline" aria-hidden="true" /><span class="sr-only">Destacado</span>
        </th>
        <th scope="col" class="w-[31%] px-3.5 py-2.5 font-medium">Servicio</th>
        <th scope="col" class="w-[12%] px-3.5 py-2.5 font-medium">Categoría</th>
        <th scope="col" class="w-[11%] px-3.5 py-2.5 font-medium">Duración</th>
        <th scope="col" class="w-[10%] px-3.5 py-2.5 font-medium">Estado</th>
        <th scope="col" class="w-[13%] px-3.5 py-2.5 font-medium">Actualizado</th>
        <th scope="col" class="w-[11%] px-3.5 py-2.5 text-right font-medium">Precio</th>
        <th scope="col" class="w-[7%] px-3.5 py-2.5"><span class="sr-only">Acciones</span></th>
      </tr>
    </thead>
    <tbody v-if="skeletonRows" aria-hidden="true">
      <tr v-for="row in skeletonRows" :key="row" class="border-b border-border last:border-b-0">
        <td class="py-2 pl-3.5"><span :class="bar" class="mx-auto size-4.5" /></td>
        <td class="px-3.5 py-2">
          <div class="flex items-center gap-3">
            <span class="size-10 shrink-0 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
            <div class="flex h-12.5 flex-1 flex-col justify-center gap-2">
              <span :class="bar" class="h-4 w-2/3" />
              <span :class="bar" class="h-3 w-1/2" />
            </div>
          </div>
        </td>
        <td class="px-3.5 py-2"><span :class="bar" class="h-6 w-20" /></td>
        <td class="px-3.5 py-2"><span :class="bar" class="h-6 w-16" /></td>
        <td class="px-3.5 py-2"><span :class="bar" class="h-6 w-16" /></td>
        <td class="px-3.5 py-2">
          <span :class="bar" class="mb-1.5 h-3.5 w-20" />
          <span :class="bar" class="mb-2 h-3 w-12" />
          <span :class="bar" class="h-3 w-16" />
        </td>
        <td class="border-l-2 border-dashed border-border px-3.5 py-2"><span :class="bar" class="ml-auto h-4 w-16" /></td>
        <td class="px-3.5 py-2"><span :class="bar" class="ml-auto size-10" /></td>
      </tr>
    </tbody>
    <tbody v-else>
      <tr v-for="service in services" :key="service.reference" class="border-b border-border transition-colors last:border-b-0 hover:bg-bg">
        <td class="py-2 pl-3.5 text-center">
          <PhStar v-if="service.featured" :size="18" weight="fill" class="inline text-star" aria-hidden="true" />
          <PhStar v-else :size="18" class="inline text-border" aria-hidden="true" />
          <span class="sr-only">{{ service.featured ? 'Destacado' : 'No destacado' }}</span>
        </td>
        <td class="px-3.5 py-2">
          <div class="flex items-center gap-3">
            <ServiceThumb :image="service.image_url" :fallback="service.fallbackImage" class="size-10" />
            <div class="min-w-0">
              <RouterLink :to="editLink(service)" class="block truncate font-semibold text-ink hover:text-primary-hover">
                {{ service.name }}
              </RouterLink>
              <ServiceReference :reference="service.reference" class="max-w-full text-xs text-ink-soft" />
            </div>
          </div>
        </td>
        <td class="px-3.5 py-2">
          <span
            class="inline-block max-w-full truncate rounded-pill px-2.5 py-0.5 text-sm font-medium"
            :class="service.category_slug ? 'bg-primary-soft text-primary-hover' : 'bg-bg text-ink-soft ring-1 ring-border ring-inset'"
            :title="service.categoryName"
          >
            {{ service.categoryName }}
          </span>
        </td>
        <td class="px-3.5 py-2">
          <span class="rounded-pill bg-aqua px-2.5 py-0.5 text-sm font-medium whitespace-nowrap text-ink">{{ formatDuration(service.duration_min) }}</span>
        </td>
        <td class="px-3.5 py-2">
          <span class="rounded-pill px-2.5 py-0.5 text-sm font-medium" :class="service.active ? 'bg-success-bg text-success' : 'bg-bg text-ink-soft ring-1 ring-border ring-inset'">
            {{ service.active ? 'Visible' : 'Oculto' }}
          </span>
        </td>
        <td class="px-3.5 py-2">
          <template v-if="service.updated_at">
            <span class="block text-sm">{{ formatShortDate(service.updated_at) }}</span>
            <span class="block text-xs text-ink-soft">{{ formatClockTime(service.updated_at) }}</span>
            <span v-if="service.updated_by_user" class="block truncate text-xs text-ink-soft" :title="`por ${service.updated_by_user.name}`">
              por {{ service.updated_by_user.name }}
            </span>
          </template>
        </td>
        <td class="border-l-2 border-dashed border-border px-3.5 py-2 text-right font-semibold whitespace-nowrap">{{ formatCOP(service.price) }}</td>
        <td class="px-3.5 py-2 text-right">
          <RouterLink
            :to="editLink(service)"
            class="relative inline-grid size-10 place-items-center rounded-pill bg-primary-soft text-primary-hover transition-colors before:absolute before:-inset-1 hover:bg-border"
            :aria-label="`Editar ${service.name}`"
          >
            <PhPencilSimple :size="18" aria-hidden="true" />
          </RouterLink>
        </td>
      </tr>
    </tbody>
  </table>
</template>

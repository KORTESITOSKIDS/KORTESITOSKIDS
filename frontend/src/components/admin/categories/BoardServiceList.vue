<script setup>
import { PhDotsSixVertical } from '@phosphor-icons/vue'
import { VueDraggable } from 'vue-draggable-plus'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import { formatDateTime, formatDuration } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'

const props = defineProps({
  services: { type: Array, required: true },
  categoryImages: { type: Map, required: true },
  moving: { type: Set, required: true },
  draggable: Boolean,
  categorySlug: { type: String, default: null },
  animation: Number,
  emptyMessage: String,
})

const emit = defineEmits(['move', 'drop'])

function onDrop({ data }) {
  if (data) emit('drop', data.reference, props.categorySlug)
}

function fallbackImage(event, categorySlug) {
  const image = event.currentTarget
  const current = image.getAttribute('src')
  const fallback = props.categoryImages.get(categorySlug)
  if (current !== DEFAULT_CATEGORY_IMAGE) {
    image.src = fallback && fallback !== current ? fallback : DEFAULT_CATEGORY_IMAGE
  }
}
</script>

<template>
  <div class="relative">
    <VueDraggable
      :model-value="services"
      group="category-services"
      :sort="false"
      :disabled="!draggable"
      :animation="animation"
      :empty-insert-threshold="16"
      fallback-on-body
      handle=".service-handle"
      draggable=".service-card"
      ghost-class="service-drop-preview"
      role="list"
      class="relative z-10 grid min-h-20 content-start gap-2"
      @add="onDrop"
    >
      <article
        v-for="service in services"
        :key="service.reference"
        role="listitem"
        :data-service-reference="service.reference"
        :aria-busy="moving.has(service.reference)"
        class="service-card min-w-0 rounded-sm border border-border bg-surface"
        :class="{ 'opacity-65': moving.has(service.reference) }"
      >
        <div class="flex min-w-0 items-center gap-2 p-2">
          <span v-if="draggable && !moving.has(service.reference)" aria-hidden="true" class="service-handle grid size-8 shrink-0 cursor-grab place-items-center text-ink-soft active:cursor-grabbing">
            <PhDotsSixVertical :size="20" weight="bold" />
          </span>
          <img
            :src="service.image_url || categoryImages.get(service.category_slug) || DEFAULT_CATEGORY_IMAGE"
            alt=""
            loading="lazy"
            class="size-12 shrink-0 rounded-sm bg-primary-soft object-cover"
            @error="fallbackImage($event, service.category_slug)"
          />
          <div class="min-w-0 flex-1">
            <p class="wrap-break-word font-medium">{{ service.name }}</p>
            <p v-if="service.reference" class="wrap-anywhere text-xs text-ink-soft">Ref. {{ service.reference }}</p>
            <p class="flex flex-wrap items-center gap-x-1.5 text-sm text-ink-soft">
              {{ formatCOP(service.price) }} · {{ formatDuration(service.duration_min) }}<span v-if="!service.active"> · Oculto</span>
            </p>
          </div>
          <button
            type="button"
            class="grid min-h-12 shrink-0 place-items-center rounded-pill px-2 text-sm text-primary-hover hover:bg-primary-soft disabled:opacity-60"
            :aria-label="`Mover ${service.name}`"
            :disabled="moving.has(service.reference)"
            @click="emit('move', service, $event.currentTarget)"
          >
            Mover
          </button>
        </div>
        <footer
          v-if="service.updated_by_user && service.updated_at"
          class="flex items-start gap-2 border-t border-border px-3 py-2 text-xs text-ink-soft"
        >
          <UserAvatar :user="service.updated_by_user" size="xs" aria-hidden="true" />
          <p class="min-w-0 self-center wrap-anywhere">
            Última actualización por <span class="font-medium text-ink">{{ service.updated_by_user.name }}</span>
            <time :datetime="service.updated_at"> · {{ formatDateTime(service.updated_at) }}</time>
          </p>
        </footer>
      </article>
    </VueDraggable>
    <p v-if="!services.length" class="pointer-events-none absolute inset-0 grid place-items-center rounded-sm border border-dashed border-border px-2 text-center text-sm text-ink-soft">
      {{ emptyMessage }}
    </p>
  </div>
</template>

<style scoped>
.service-drop-preview {
  border-style: dashed;
  border-color: var(--color-primary);
  background-color: var(--color-primary-soft);
  opacity: 0.65;
}
</style>

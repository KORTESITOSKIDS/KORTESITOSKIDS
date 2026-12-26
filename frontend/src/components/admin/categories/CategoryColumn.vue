<script setup>
import { PhCaretDown, PhPencilSimple, PhTag, PhTrash } from '@phosphor-icons/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import BoardServiceList from '@/components/admin/categories/BoardServiceList.vue'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

const props = defineProps({
  column: { type: Object, required: true },
  columnKey: { type: String, required: true },
  wide: Boolean,
  expanded: Boolean,
  serviceLoaded: Boolean,
  serviceLoading: Boolean,
  categoryImages: { type: Map, required: true },
  moving: { type: Set, required: true },
  draggable: Boolean,
  animation: Number,
  deleteDisabled: Boolean,
})

const emit = defineEmits(['toggle', 'delete', 'move', 'drop', 'drag-start', 'drag-end'])
const imageFailed = ref(false)
const count = computed(() => props.column.services.length)
const open = computed(() => props.wide || props.expanded)

watch(() => props.column.image, () => {
  imageFailed.value = false
})
</script>

<template>
  <section
    :data-column-key="columnKey"
    :aria-labelledby="`category-${columnKey}`"
    tabindex="-1"
    class="rounded-md border border-border outline-none focus-visible:outline-2 focus-visible:outline-primary"
    :class="[
      { 'border-dashed': !column.slug },
      wide ? 'flex max-h-full w-[var(--board-column,calc(var(--spacing)*83))] shrink-0 flex-col gap-3 bg-bg p-3' : 'bg-surface',
    ]"
  >
    <component
      :is="wide ? 'header' : 'h2'"
      :class="wide ? 'flex shrink-0 items-center gap-2.5' : 'contents'"
    >
      <component
        :is="wide ? 'div' : 'button'"
        v-bind="wide ? {} : { type: 'button', 'aria-expanded': expanded, 'aria-controls': `services-${columnKey}` }"
        class="flex min-w-0 flex-1 items-center gap-3 text-left"
        :class="{ 'min-h-18 w-full rounded-md px-3.5 py-3 font-normal focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ink': !wide }"
        @click="wide || emit('toggle')"
      >
        <FallbackImage
          v-if="column.image && !imageFailed"
          :sources="[column.image]"
          class="shrink-0 rounded-sm bg-primary-soft object-cover"
          :class="wide ? 'size-12' : 'size-11'"
          @exhausted="imageFailed = true"
        />
        <span v-else class="grid shrink-0 place-items-center rounded-sm bg-primary-soft text-primary-hover" :class="wide ? 'size-12' : 'size-11'">
          <PhTag :size="22" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <component :is="wide ? 'h2' : 'span'" :id="`category-${columnKey}`" class="block text-lg leading-tight font-semibold wrap-break-word">{{ column.name }}</component>
          <span class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-sm text-ink-soft">
            <span v-if="serviceLoaded">{{ count }} {{ count === 1 ? 'servicio' : 'servicios' }}</span>
            <span
              v-if="column.slug"
              class="rounded-pill px-2 py-0.5 text-xs font-medium"
              :class="column.active ? 'bg-success-bg text-success' : 'bg-bg text-ink-soft ring-1 ring-border ring-inset'"
            >
              {{ column.active ? 'Visible' : 'Oculta' }}
            </span>
            <span v-else>· Se ven solo en «Todos»</span>
          </span>
        </span>
        <PhCaretDown v-if="!wide" :size="20" class="shrink-0 text-ink-soft motion-safe:transition-transform" :class="{ 'rotate-180': expanded }" aria-hidden="true" />
      </component>
      <template v-if="wide && column.slug">
        <RouterLink :to="{ name: 'admin-category-edit', params: { slug: column.slug } }" class="grid size-12 shrink-0 place-items-center rounded-pill text-primary-hover hover:bg-primary-soft" :aria-label="`Editar ${column.name}`">
          <PhPencilSimple :size="20" aria-hidden="true" />
        </RouterLink>
        <button type="button" class="grid size-12 shrink-0 place-items-center rounded-pill text-error hover:bg-error-bg disabled:opacity-60" :aria-label="`Eliminar ${column.name}`" :disabled="deleteDisabled" @click="emit('delete')">
          <PhTrash :size="20" aria-hidden="true" />
        </button>
      </template>
    </component>

    <div
      v-show="open"
      :id="`services-${columnKey}`"
      :class="wide
        ? 'min-h-0 overflow-y-auto overscroll-y-contain focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary'
        : 'grid gap-2 px-3 pb-3'"
      v-bind="wide ? { role: 'region', 'aria-label': `Servicios de ${column.name}`, tabindex: 0, 'data-lenis-prevent': '' } : {}"
    >
      <div v-if="!wide && column.slug" class="flex gap-2">
        <RouterLink :to="{ name: 'admin-category-edit', params: { slug: column.slug } }" class="inline-flex min-h-12 flex-1 items-center justify-center gap-1.5 rounded-pill bg-primary-soft px-3 font-semibold text-primary-hover hover:bg-border" :aria-label="`Editar ${column.name}`">
          <PhPencilSimple :size="18" aria-hidden="true" /> Editar categoría
        </RouterLink>
        <button type="button" class="inline-flex min-h-12 items-center gap-1.5 rounded-pill px-3 font-semibold text-error hover:bg-error-bg disabled:opacity-60" :aria-label="`Eliminar ${column.name}`" :disabled="deleteDisabled" @click="emit('delete')">
          <PhTrash :size="18" aria-hidden="true" /> Eliminar
        </button>
      </div>
      <BoardServiceList
        v-if="serviceLoaded"
        :services="column.services"
        :category-images="categoryImages"
        :moving="moving"
        :draggable="draggable"
        :animation="animation"
        :category-slug="column.slug"
        empty-message="Sin servicios"
        @move="(service, trigger) => emit('move', service, trigger)"
        @drop="(reference, slug) => emit('drop', reference, slug)"
        @drag-start="(reference) => emit('drag-start', reference)"
        @drag-end="emit('drag-end')"
      />
      <div v-else-if="serviceLoading" aria-hidden="true" class="grid gap-2">
        <span v-for="card in 2" :key="card" class="block h-42.25 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
      </div>
    </div>
  </section>
</template>

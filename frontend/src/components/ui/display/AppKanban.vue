<script setup>
import { PhCaretDown } from '@phosphor-icons/vue'
import { computed, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import KanbanJumpBar from '@/components/ui/display/KanbanJumpBar.vue'
import KanbanList from '@/components/ui/display/KanbanList.vue'
import { useFitColumns } from '@/composables/useFitColumns'

const props = defineProps({
  columns: { type: Array, required: true },
  itemKey: { type: String, required: true },
  itemLabels: { type: Array, required: true },
  label: { type: String, required: true },
  emptyMessage: { type: String, required: true },
  loading: Boolean,
  itemsLoading: Boolean,
  canDrag: Boolean,
  showDropTarget: { type: Function, default: null },
})

const emit = defineEmits(['move'])
const id = useId()
const board = ref(null)
const scroller = ref(null)
const expanded = ref(new Set())
const dragging = ref(null)
const wideMedia = window.matchMedia('(min-width: 64rem)')
const desktopMedia = window.matchMedia('(min-width: 64rem) and (pointer: fine)')
const motionMedia = window.matchMedia('(prefers-reduced-motion: reduce)')
const media = [wideMedia, desktopMedia, motionMedia]
const wide = ref(wideMedia.matches)
const desktop = ref(desktopMedia.matches)
const reduceMotion = ref(motionMedia.matches)
const styles = getComputedStyle(document.documentElement)
const { count, width } = useFitColumns(board, {
  min: parseFloat(styles.getPropertyValue('--kanban-column-min')),
  gap: parseFloat(styles.getPropertyValue('--kanban-column-gap')),
})
const draggable = computed(() => desktop.value && props.canDrag)
const animation = computed(() => (reduceMotion.value ? 0 : 150))
const allOpen = computed(() => props.columns.every(({ key }) => expanded.value.has(key)))
const showDropTarget = computed(() => dragging.value && props.showDropTarget?.(dragging.value))
let firstOpened = false

function updateMedia() {
  wide.value = wideMedia.matches
  desktop.value = desktopMedia.matches
  reduceMotion.value = motionMedia.matches
  if (!desktop.value) dragging.value = null
}

function panelId(key) {
  return `${id}-column-${key}`
}

function openColumn(key) {
  expanded.value.add(key)
}

function toggleColumn(key) {
  if (!expanded.value.delete(key)) openColumn(key)
}

function toggleAll() {
  expanded.value = allOpen.value ? new Set() : new Set(props.columns.map(({ key }) => key))
}

function focusItemAction(columnKey, itemId) {
  const column = board.value?.querySelector(`[data-column-key="${CSS.escape(columnKey)}"]`)
  column?.querySelector(`[data-kanban-item="${CSS.escape(String(itemId))}"] [data-kanban-move]`)?.focus()
}

defineExpose({ openColumn, focusItemAction })

watch(() => props.columns.find(({ items }) => items !== null), (first) => {
  if (!first || firstOpened) return
  firstOpened = true
  openColumn(first.key)
}, { immediate: true })

onMounted(() => media.forEach((query) => query.addEventListener('change', updateMedia)))
onBeforeUnmount(() => media.forEach((query) => query.removeEventListener('change', updateMedia)))
</script>

<template>
  <div ref="board" class="flex min-h-0 min-w-0 flex-1 flex-col gap-3" :style="width && { '--board-column': width }">
    <slot name="status" />
    <div v-if="loading" role="status" class="flex min-h-0 flex-1 flex-col gap-3 overflow-hidden">
      <span class="sr-only">Cargando categorías…</span>
      <template v-if="wide">
        <div aria-hidden="true" class="flex shrink-0 gap-2">
          <span v-for="chip in 6" :key="chip" class="h-12 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
        <div aria-hidden="true" class="flex gap-[var(--kanban-column-gap)]">
          <div v-for="column in count" :key="column" class="grid w-[var(--board-column,var(--kanban-column-min))] shrink-0 gap-3 rounded-md border border-border bg-bg p-3">
            <span class="h-12 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
            <span v-for="card in 2" :key="card" class="h-42.25 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
          </div>
        </div>
      </template>
      <span v-for="block in wide ? 0 : 5" :key="block" aria-hidden="true" class="h-18.5 shrink-0 rounded-md bg-primary-soft motion-safe:animate-pulse" />
    </div>

    <template v-if="columns.length">
      <template v-if="wide">
        <slot v-if="showDropTarget" name="drop-target" :group="id" :animation="animation" />
        <KanbanJumpBar v-else :columns="columns" :scroller="scroller" :reduce-motion="reduceMotion" :item-labels="itemLabels" />
      </template>
      <div v-else class="flex shrink-0 items-center justify-between gap-2">
        <div class="min-w-0 text-sm text-ink-soft"><slot name="mobile-summary" /></div>
        <div class="flex shrink-0">
          <slot name="mobile-actions" />
          <button type="button" class="min-h-12 rounded-pill px-2.5 font-semibold text-primary-hover hover:bg-primary-soft" @click="toggleAll">
            {{ allOpen ? 'Cerrar todas' : 'Abrir todas' }}
          </button>
        </div>
      </div>
      <div
        ref="scroller"
        role="region"
        :aria-label="label"
        tabindex="0"
        :data-lenis-prevent-horizontal="wide ? '' : undefined"
        :data-lenis-prevent="wide ? undefined : ''"
        class="min-h-0 flex-1 pb-3 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary"
        :class="wide
          ? 'relative flex items-start gap-[var(--kanban-column-gap)] overflow-x-auto overflow-y-hidden overscroll-x-contain'
          : '-mx-1 grid content-start gap-2 overflow-y-auto overscroll-y-contain px-1'"
      >
        <section
          v-for="column in columns"
          :key="column.key"
          :data-column-key="column.key"
          :aria-labelledby="`${panelId(column.key)}-title`"
          tabindex="-1"
          class="rounded-md border border-border outline-none focus-visible:outline-2 focus-visible:outline-primary"
          :class="[
            column.dashed ? 'border-dashed' : '',
            wide ? 'flex max-h-full w-[var(--board-column,var(--kanban-column-min))] shrink-0 flex-col gap-3 bg-bg p-3' : 'bg-surface',
          ]"
        >
          <component :is="wide ? 'header' : 'div'" :class="wide ? 'flex shrink-0 items-center gap-2.5' : 'contents'">
            <component
              :is="wide ? 'div' : 'button'"
              v-bind="wide ? {} : { type: 'button', 'aria-expanded': expanded.has(column.key), 'aria-controls': panelId(column.key) }"
              class="flex min-w-0 flex-1 items-center gap-3 text-left"
              :class="{ 'min-h-18 w-full rounded-md px-3.5 py-3 font-normal focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ink': !wide }"
              @click="wide || toggleColumn(column.key)"
            >
              <slot name="column-icon" :column="column" :wide="wide" />
              <span class="min-w-0 flex-1">
                <span :id="`${panelId(column.key)}-title`" role="heading" aria-level="2" class="block text-lg leading-tight font-semibold wrap-break-word">{{ column.name }}</span>
                <span class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-sm text-ink-soft">
                  <span v-if="column.count != null">{{ column.count }} {{ itemLabels[column.count === 1 ? 0 : 1] }}</span>
                  <slot name="column-meta" :column="column" />
                </span>
              </span>
              <PhCaretDown v-if="!wide" :size="20" class="shrink-0 text-ink-soft motion-safe:transition-transform" :class="{ 'rotate-180': expanded.has(column.key) }" aria-hidden="true" />
            </component>
            <slot v-if="wide" name="column-actions" :column="column" :wide="wide" />
          </component>
          <div
            v-show="wide || expanded.has(column.key)"
            :id="panelId(column.key)"
            :class="wide
              ? 'min-h-0 overflow-y-auto overscroll-y-contain focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary'
              : 'grid gap-2 px-3 pb-3'"
            v-bind="wide ? { role: 'region', 'aria-label': `${itemLabels[1]} de ${column.name}`, tabindex: 0, 'data-lenis-prevent': '' } : {}"
          >
            <slot v-if="!wide" name="column-actions" :column="column" :wide="wide" />
            <KanbanList
              v-if="column.items !== null"
              :items="column.items"
              :item-key="itemKey"
              :group="id"
              :draggable="draggable"
              :drop-disabled="column.dropDisabled"
              :animation="animation"
              :empty-message="emptyMessage"
              @drop="emit('move', $event, column)"
              @drag-start="dragging = $event"
              @drag-end="dragging = null"
            >
              <template #default="{ item }"><slot name="card" :item="item" :draggable="draggable" /></template>
            </KanbanList>
            <div v-else-if="itemsLoading" aria-hidden="true" class="grid gap-2">
              <span v-for="card in 2" :key="card" class="block h-42.25 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
            </div>
          </div>
        </section>
      </div>
    </template>
  </div>
</template>

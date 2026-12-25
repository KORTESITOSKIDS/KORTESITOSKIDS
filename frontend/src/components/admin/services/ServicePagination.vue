<script setup>
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import { computed } from 'vue'

const props = defineProps({
  page: { type: Number, required: true },
  perPage: { type: Number, required: true },
  total: { type: Number, required: true },
  loading: Boolean,
})
const emit = defineEmits(['go'])

const totalPages = computed(() => Math.max(1, Math.ceil(props.total / props.perPage)))
const first = computed(() => Math.min(props.total, (props.page - 1) * props.perPage + 1))
const last = computed(() => Math.min(props.total, props.page * props.perPage))

// Long lists keep the first, the last and the pages around the current one.
const pages = computed(() => {
  const count = totalPages.value
  if (count <= 7) return Array.from({ length: count }, (_, index) => index + 1)
  const around = [props.page - 1, props.page, props.page + 1].filter((page) => page > 1 && page < count)
  return [1, around[0] > 2 ? '…' : null, ...around, around.at(-1) < count - 1 ? '…' : null, count].filter(Boolean)
})

const arrow = 'inline-flex min-h-12 min-w-12 items-center justify-center gap-1 rounded-pill px-3 font-medium text-primary-hover transition-colors hover:bg-primary-soft disabled:pointer-events-none disabled:opacity-50'
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 max-sm:justify-center">
    <p class="text-sm text-ink-soft max-sm:hidden" role="status">Mostrando {{ first }}–{{ last }} de {{ total }} {{ total === 1 ? 'servicio' : 'servicios' }}</p>
    <nav v-if="totalPages > 1 || page > 1" class="flex items-center gap-1 max-sm:w-full max-sm:justify-between" aria-label="Páginas de servicios">
      <button type="button" :class="arrow" :disabled="loading || page <= 1" @click="emit('go', page - 1)">
        <PhCaretLeft :size="16" aria-hidden="true" /><span class="sm:sr-only">Anterior</span>
      </button>
      <template v-for="(item, index) in pages" :key="`${item}-${index}`">
        <span v-if="item === '…'" class="px-1 text-ink-soft max-sm:hidden" aria-hidden="true">…</span>
        <button
          v-else
          type="button"
          class="size-12 rounded-pill font-medium transition-colors max-sm:hidden"
          :class="item === page ? 'bg-primary text-surface' : 'text-ink hover:bg-primary-soft'"
          :aria-current="item === page ? 'page' : undefined"
          :disabled="loading"
          @click="item !== page && emit('go', item)"
        >
          <span class="sr-only">Página </span>{{ item }}
        </button>
      </template>
      <p class="text-sm text-ink-soft sm:hidden">Página {{ page }} de {{ totalPages }}</p>
      <button type="button" :class="arrow" :disabled="loading || page >= totalPages" @click="emit('go', page + 1)">
        <span class="sm:sr-only">Siguiente</span><PhCaretRight :size="16" aria-hidden="true" />
      </button>
    </nav>
  </div>
</template>

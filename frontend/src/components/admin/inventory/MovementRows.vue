<script setup>
// Two lines per movement on phones, one line from 1024 px with more columns as the screen grows; "Ver detalle" opens it.
import { PhCaretRight } from '@phosphor-icons/vue'
import MovementTypeTag from '@/components/admin/inventory/MovementTypeTag.vue'
import CopyValue from '@/components/ui/display/CopyValue.vue'
import { formatDayMonth } from '@/lib/dateTime'
import { movementType, signedUnits } from '@/lib/inventory'

const props = defineProps({
  movements: { type: Array, required: true },
  showProduct: { type: Boolean, default: false }, // rows of several products; otherwise they show the stock left
  stickyHeader: { type: Boolean, default: false }, // only inside a box with its own scroll
})
defineEmits(['open'])

// Date, type, main text, second text, serial, person in charge, quantity and detail; the header uses the same columns.
const COLUMNS = 'lg:grid-cols-[4.5rem_13.5rem_minmax(0,1fr)_5rem_8.5rem] xl:grid-cols-[4.5rem_13.5rem_minmax(0,1fr)_minmax(0,1fr)_11rem_5rem_8.5rem] 2xl:grid-cols-[4.5rem_13.5rem_minmax(0,1fr)_minmax(0,1fr)_18rem_11rem_5rem_8.5rem]'

const main = (movement) => (props.showProduct ? movement.snapshot.product.name : movement.reason)
const second = (movement) => (props.showProduct ? movement.reason : `Stock ${movement.stock_before} → ${movement.stock_after}`)
// Under its own "Stock" header the word is not repeated.
const column = (movement) => (props.showProduct ? movement.reason : `${movement.stock_before} → ${movement.stock_after}`)
</script>

<template>
  <div>
    <div aria-hidden="true" class="hidden gap-x-4 border-b border-border pb-2 text-sm font-medium text-ink-soft lg:grid" :class="[COLUMNS, { 'sticky top-0 z-10 bg-surface': stickyHeader }]">
      <span>Fecha</span>
      <span>Tipo</span>
      <span><span class="xl:hidden">{{ showProduct ? 'Producto y motivo' : 'Motivo y stock' }}</span><span class="max-xl:hidden">{{ showProduct ? 'Producto' : 'Motivo' }}</span></span>
      <span class="max-xl:hidden">{{ showProduct ? 'Motivo' : 'Stock' }}</span>
      <span class="max-2xl:hidden">Serial</span>
      <span class="max-xl:hidden">Responsable</span>
      <span class="text-right">Cantidad</span>
      <span />
    </div>
    <ul class="divide-y divide-border">
      <li
        v-for="movement in movements"
        :key="movement.id"
        class="relative grid grid-cols-[auto_auto_minmax(0,1fr)_auto] items-center gap-x-2 gap-y-1.5 py-2.5 hover:bg-primary-soft/40 lg:gap-x-4 lg:py-3"
        :class="COLUMNS"
      >
        <time :datetime="movement.moved_on" class="text-sm text-ink-soft max-lg:col-start-2 max-lg:row-start-2">{{ formatDayMonth(movement.moved_on) }}</time>
        <span class="max-lg:col-start-1 max-lg:row-start-2">
          <MovementTypeTag :type="movement.type" class="max-lg:hidden" />
          <MovementTypeTag :type="movement.type" short class="lg:hidden" />
        </span>
        <p class="flex min-w-0 items-center gap-2 max-lg:col-span-3 max-lg:col-start-1 max-lg:row-start-1">
          <span class="truncate font-semibold">{{ main(movement) }}<span class="font-normal text-ink-soft max-lg:hidden xl:hidden"> · {{ second(movement) }}</span></span>
          <span v-if="movement.reversed" class="shrink-0 rounded-pill bg-border px-2 text-sm font-medium">Anulado</span>
          <span v-if="movement.is_reversal" class="shrink-0 rounded-pill bg-yellow px-2 text-sm font-medium text-ink">Anulación</span>
        </p>
        <p class="truncate text-ink-soft max-xl:hidden">{{ column(movement) }}</p>
        <CopyValue class="max-2xl:hidden" label="Serial" :value="movement.id" short />
        <p class="truncate max-xl:hidden">{{ movement.snapshot.author?.name ?? 'Usuario no disponible' }}</p>
        <p class="text-right font-bold tabular-nums max-lg:col-start-4 max-lg:row-start-1 lg:text-lg" :class="{ 'line-through': movement.reversed }">{{ signedUnits(movement.quantity) }}</p>
        <button
          type="button"
          class="inline-flex items-center justify-end gap-0.5 font-semibold text-primary-hover after:absolute after:inset-0 hover:underline focus-visible:outline-none focus-visible:after:outline-3 focus-visible:after:-outline-offset-3 focus-visible:after:outline-ink max-lg:col-start-4 max-lg:row-start-2"
          :aria-label="`Ver detalle: ${movementType(movement.type).label}, ${movement.snapshot.product.name}, ${formatDayMonth(movement.moved_on)}, ${signedUnits(movement.quantity)}`"
          @click="$emit('open', movement)"
        >
          Ver detalle
          <PhCaretRight :size="16" weight="bold" aria-hidden="true" />
        </button>
      </li>
    </ul>
  </div>
</template>

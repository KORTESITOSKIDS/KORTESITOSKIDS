<script setup>
// Compact list: one line per movement; the whole row opens its detail.
import { PhCaretRight } from '@phosphor-icons/vue'
import MovementTypeTag from '@/components/admin/inventory/MovementTypeTag.vue'
import CopyValue from '@/components/ui/display/CopyValue.vue'
import { formatDayMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { movementType, signedUnits } from '@/lib/inventory'

defineProps({
  movements: { type: Array, required: true },
  showProduct: { type: Boolean, default: false }, // rows of several products; otherwise they show the stock left
})
defineEmits(['open'])

function price(movement) {
  if (movement.type === 'sale') return `${formatCOP(movement.unit_price)} c/u`
  return movement.type === 'entry' ? `Costo ${formatCOP(movement.unit_cost)}` : '—'
}
</script>

<template>
  <ul class="divide-y divide-border">
    <li
      v-for="movement in movements"
      :key="movement.id"
      class="relative grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 py-3 hover:bg-primary-soft/40 lg:grid-cols-[5rem_11rem_minmax(0,1fr)_4rem_8rem_1.25rem]"
    >
      <time :datetime="movement.moved_on" class="text-sm text-ink-soft max-lg:order-2 max-lg:text-right">{{ formatDayMonth(movement.moved_on) }}</time>
      <span class="max-lg:order-1"><MovementTypeTag :type="movement.type" /></span>
      <div class="min-w-0 max-lg:order-3">
        <p class="flex min-w-0 items-center gap-2 font-semibold">
          <button
            type="button"
            class="truncate text-left after:absolute after:inset-0 hover:text-primary-hover focus-visible:outline-none focus-visible:after:outline-3 focus-visible:after:-outline-offset-3 focus-visible:after:outline-ink"
            :aria-label="`Ver detalle: ${movementType(movement.type).label}, ${movement.snapshot.product.name}, ${signedUnits(movement.quantity)}`"
            @click="$emit('open', movement)"
          >
            {{ showProduct ? movement.snapshot.product.name : movement.reason }}
          </button>
          <span v-if="movement.reversed" class="shrink-0 rounded-pill bg-border px-2 text-sm font-medium">Anulado</span>
          <span v-if="movement.is_reversal" class="shrink-0 rounded-pill bg-yellow px-2 text-sm font-medium text-ink">Anulación</span>
        </p>
        <p class="truncate text-sm text-ink-soft">{{ showProduct ? movement.reason : `Stock ${movement.stock_before} → ${movement.stock_after}` }}</p>
        <CopyValue class="mt-0.5" label="Serial" :value="movement.id" short />
      </div>
      <p class="text-right font-bold tabular-nums max-lg:order-4" :class="{ 'line-through': movement.reversed }">{{ signedUnits(movement.quantity) }}</p>
      <p class="text-sm text-ink-soft max-lg:order-5 lg:text-right">{{ price(movement) }}</p>
      <PhCaretRight :size="18" class="text-ink-soft max-lg:hidden" aria-hidden="true" />
    </li>
  </ul>
</template>

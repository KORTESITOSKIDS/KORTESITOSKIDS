<script setup>
import { PhArrowCounterClockwise, PhArrowDownLeft, PhArrowsLeftRight, PhArrowUpRight } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import MovementIdentifier from '@/components/admin/inventory/MovementIdentifier.vue'
import { formatDateTime, formatDayMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { formatUnits, movementType, signedUnits } from '@/lib/inventory'

const STYLES = {
  entry: { icon: PhArrowDownLeft, tone: 'bg-success-bg text-success' },
  sale: { icon: PhArrowUpRight, tone: 'bg-primary-soft text-primary-hover' },
  internal_use: { icon: PhArrowUpRight, tone: 'bg-sky/15 text-ink' },
  adjustment: { icon: PhArrowsLeftRight, tone: 'bg-yellow/25 text-ink' },
}

defineProps({
  movements: { type: Array, required: true },
  showProduct: { type: Boolean, default: false }, // rows of several products; otherwise they show the stock left
  reversible: { type: Boolean, default: false },
  fullIdentifier: { type: Boolean, default: false },
})
defineEmits(['reverse'])

function undone({ type, quantity, moved_on: day }) {
  return `${movementType(type).label} de ${formatUnits(Math.abs(quantity))} del ${formatDayMonth(day)}`
}

function price(movement) {
  if (movement.type === 'sale') return `${formatCOP(movement.unit_price)} c/u guardado`
  return movement.type === 'entry' ? `${formatCOP(movement.unit_cost)} c/u` : '—'
}
</script>

<template>
  <ul class="divide-y divide-border">
    <li
      v-for="movement in movements"
      :key="movement.id"
      class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 py-3 lg:grid-cols-[5.5rem_11rem_minmax(0,1fr)_4rem_11rem_auto]"
    >
      <time :datetime="movement.moved_on" class="text-sm text-ink-soft max-lg:order-2 max-lg:text-right">{{ formatDayMonth(movement.moved_on) }}</time>
      <span class="max-lg:order-1">
        <span class="inline-flex items-center gap-1.5 rounded-pill px-3 py-1 text-sm font-medium" :class="STYLES[movement.type].tone">
          <component :is="STYLES[movement.type].icon" :size="14" weight="bold" aria-hidden="true" />
          {{ movementType(movement.type).label }}
        </span>
      </span>
      <div class="min-w-0 max-lg:order-3">
        <p class="flex flex-wrap items-center gap-x-2 font-semibold wrap-anywhere">
          <RouterLink
            v-if="showProduct"
            :to="{ name: 'admin-inventory-product', params: { sku: movement.product.sku } }"
            class="hover:text-primary-hover hover:underline"
          >{{ movement.product.name }}</RouterLink>
          <span v-else>{{ movement.reason }}</span>
          <span v-if="movement.reversed" class="rounded-pill bg-border px-2 text-sm font-medium">Anulado</span>
        </p>
        <MovementIdentifier :id="movement.id" :full="fullIdentifier" />
        <p v-if="showProduct" class="text-sm text-ink-soft wrap-anywhere">{{ movement.reason }}</p>
        <p class="text-sm text-ink-soft">Stock: <span class="font-medium tabular-nums">{{ movement.stock_before }} → {{ movement.stock_after }}</span></p>
        <p class="text-sm text-ink-soft wrap-anywhere">
          Registrado por <span class="font-medium">{{ movement.created_by ?? 'Usuario no disponible' }}</span><template v-if="movement.created_at"> · <time :datetime="movement.created_at">{{ formatDateTime(movement.created_at) }}</time></template>
        </p>
        <div v-if="movement.reversal" class="mt-1 text-sm wrap-anywhere">
          <p>
            <span class="font-medium">Anulado<template v-if="movement.reversal.created_at"> el {{ formatDateTime(movement.reversal.created_at) }}</template><template v-if="movement.reversal.created_by"> por {{ movement.reversal.created_by }}</template>:</span>
            {{ movement.reversal.reason }}
          </p>
          <RouterLink :to="{ name: 'admin-inventory-movements', query: { movement_id: movement.reversal.id } }" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline">Ver anulación</RouterLink>
        </div>
        <div v-if="movement.reverses" class="mt-1 text-sm wrap-anywhere">
          <p><span class="font-medium">Anula:</span> {{ undone(movement.reverses) }}</p>
          <RouterLink :to="{ name: 'admin-inventory-movements', query: { movement_id: movement.reverses.id } }" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline">Ver movimiento original</RouterLink>
        </div>
      </div>
      <p class="text-right font-bold max-lg:order-4" :class="{ 'line-through': movement.reversed }">{{ signedUnits(movement.quantity) }}</p>
      <p class="text-sm text-ink-soft max-lg:order-5 lg:text-right">{{ price(movement) }}</p>
      <button
        v-if="reversible && !movement.is_reversal && !movement.reversed"
        type="button"
        class="inline-flex min-h-12 items-center justify-end gap-2 rounded-pill px-3 font-medium text-primary-hover hover:bg-primary-soft max-lg:order-6"
        :aria-label="`Anular: ${movementType(movement.type).label}, ${movement.product.name}, ${signedUnits(movement.quantity)}`"
        @click="$emit('reverse', movement)"
      >
        <PhArrowCounterClockwise :size="18" aria-hidden="true" /> Anular
      </button>
      <span v-else-if="reversible" class="max-lg:hidden lg:w-25" aria-hidden="true" />
    </li>
  </ul>
</template>

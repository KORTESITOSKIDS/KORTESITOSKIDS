<script setup>
// A product of the board, laid out like the service cards of the catalog.
import { PhArrowsLeftRight, PhCheckCircle, PhDotsSixVertical, PhPencilSimple, PhProhibit } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import CopyValue from '@/components/ui/display/CopyValue.vue'
import { formatStamp } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'

defineProps({
  product: { type: Object, required: true },
  draggable: { type: Boolean, default: false }, // desktop with a mouse; elsewhere the "Mover" button
  busy: { type: Boolean, default: false },
})
const emit = defineEmits(['drag', 'move', 'edit'])
const action = 'inline-flex min-h-12 items-center gap-1.5 rounded-pill px-2.5 text-sm font-semibold text-primary-hover hover:bg-primary-soft disabled:opacity-40'

function start(event, product) {
  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', product.sku)
  emit('drag', product)
}
</script>

<template>
  <li
    class="min-w-0 rounded-sm border border-border bg-surface"
    :class="{ 'opacity-65': busy }"
    :draggable="draggable && !busy"
    :aria-busy="busy || undefined"
    @dragstart="start($event, product)"
    @dragend="emit('drag', null)"
  >
    <div class="flex min-w-0 items-center gap-2.5 py-2.5 pr-3" :class="draggable ? 'pl-1.5' : 'pl-3'">
      <span v-if="draggable" aria-hidden="true" class="grid w-5 shrink-0 cursor-grab place-items-center self-stretch text-field-border active:cursor-grabbing" :class="{ invisible: busy }">
        <PhDotsSixVertical :size="20" weight="bold" />
      </span>
      <div class="min-w-0 flex-1">
        <RouterLink :to="{ name: 'admin-inventory-product', params: { sku: product.sku } }" draggable="false" class="block truncate leading-tight font-semibold hover:text-primary-hover hover:underline" :title="product.name">
          {{ product.name }}
        </RouterLink>
        <CopyValue class="mt-1" label="Serial" :value="product.serial" short />
        <p class="mt-1 flex flex-wrap items-center gap-1.5 text-sm font-semibold">
          {{ product.sale_price ? formatCOP(product.sale_price) : `Compra ${formatCOP(product.purchase_price)}` }}
          <span class="rounded-pill px-2 py-0.5 text-xs whitespace-nowrap" :class="product.low ? 'bg-error-bg text-error' : 'bg-aqua text-ink'">
            {{ product.stock }} de {{ product.min_stock }} mín.
          </span>
        </p>
      </div>
    </div>
    <p v-if="product.created_at" class="truncate px-3 pb-2.5 text-xs text-ink-soft">Creado {{ formatStamp(product.created_at) }}</p>
    <div class="flex min-h-12 items-center gap-0.5 border-t border-border pr-1 pl-3">
      <span
        class="inline-flex items-center gap-1 rounded-pill px-2 py-0.5 text-xs font-medium"
        :class="product.active ? 'bg-success-bg text-success' : 'bg-bg text-ink-soft ring-1 ring-border ring-inset'"
      >
        <component :is="product.active ? PhCheckCircle : PhProhibit" :size="14" aria-hidden="true" />
        {{ product.active ? 'Activo' : 'Retirado' }}
      </span>
      <span class="flex-1" />
      <button type="button" :class="action" :aria-label="`Editar ${product.name}`" @click="emit('edit', product)">
        <PhPencilSimple :size="16" aria-hidden="true" /> Editar
      </button>
      <button type="button" :class="action" :disabled="busy" :aria-label="`Mover ${product.name} a otra categoría`" @click="emit('move', product)">
        <PhArrowsLeftRight :size="16" aria-hidden="true" /> Mover
      </button>
    </div>
  </li>
</template>

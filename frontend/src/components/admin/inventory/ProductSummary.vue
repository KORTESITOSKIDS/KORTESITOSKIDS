<script setup>
import { PhClock, PhWarning } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { formatDateTime } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { formatUnits, productTypeLabel } from '@/lib/inventory'

const props = defineProps({ product: { type: Object, required: true } })

const margin = computed(() => (props.product.sale_price ? props.product.sale_price - props.product.purchase_price : null))
</script>

<template>
  <section class="space-y-4 rounded-md border border-border bg-surface p-4 sm:p-5" aria-label="Datos del producto">
    <div
      v-if="product.low"
      role="status"
      class="flex items-start gap-2 rounded-sm border-l-4 border-orange bg-bg px-3 py-2"
    >
      <PhWarning :size="22" weight="fill" class="mt-0.5 shrink-0 text-orange" aria-hidden="true" />
      <p>Está bajo la cantidad mínima: es momento de comprar más.</p>
    </div>

    <dl class="grid grid-cols-2 gap-4 md:grid-cols-4">
      <div>
        <dt class="text-sm text-ink-soft">Disponible</dt>
        <dd class="text-2xl font-bold">{{ formatUnits(product.stock) }}</dd>
      </div>
      <div>
        <dt class="text-sm text-ink-soft">Cantidad mínima</dt>
        <dd class="text-2xl font-bold">{{ product.min_stock }}</dd>
      </div>
      <div>
        <dt class="text-sm text-ink-soft">Precio de compra</dt>
        <dd class="text-lg font-semibold">{{ formatCOP(product.purchase_price) }}</dd>
      </div>
      <div>
        <dt class="text-sm text-ink-soft">Precio de venta</dt>
        <dd class="text-lg font-semibold">
          {{ product.sale_price ? formatCOP(product.sale_price) : 'No se vende' }}
          <span v-if="margin !== null" class="block text-sm font-normal text-ink-soft">Ganancia por unidad: {{ formatCOP(margin) }}</span>
        </dd>
      </div>
    </dl>

    <p class="flex flex-wrap gap-x-3 gap-y-1 text-sm text-ink-soft">
      <span>{{ product.sku }}</span>
      <span>{{ product.category?.name }}</span>
      <span>{{ productTypeLabel(product.type) }}</span>
      <span>{{ product.active ? 'Activo' : 'Retirado' }}</span>
    </p>
    <p v-if="product.updated_at" class="flex items-center gap-2 text-sm text-ink-soft">
      <PhClock :size="16" class="shrink-0" aria-hidden="true" />
      <span>
        Última edición<span v-if="product.updated_by"> por {{ product.updated_by }}</span>
        <time :datetime="product.updated_at"> · {{ formatDateTime(product.updated_at) }}</time>
      </span>
    </p>
  </section>
</template>

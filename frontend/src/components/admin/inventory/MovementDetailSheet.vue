<script setup>
// One movement as it was that day, read from its snapshot; only its reversal can change later.
import { PhArrowCounterClockwise } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import MovementTypeTag from '@/components/admin/inventory/MovementTypeTag.vue'
import CopyValue from '@/components/ui/display/CopyValue.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { formatDateShort, formatDateTime, formatDayMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { UNCATEGORIZED_LABEL, formatUnits, movementType, productTypeLabel, signedUnits } from '@/lib/inventory'

const props = defineProps({
  movement: { type: Object, default: null },
  sku: { type: String, default: '' }, // already on this product's page: no link to itself
})
defineEmits(['reverse'])
const open = defineModel('open', { type: Boolean, default: false })

const day = computed(() => props.movement?.snapshot ?? null)
const canReverse = computed(() => props.movement && !props.movement.is_reversal && !props.movement.reversed)
const state = computed(() => {
  if (props.movement?.reversed) return 'Anulado'
  return props.movement?.is_reversal ? 'Anulación' : 'Vigente'
})
const linkTo = (id) => ({ name: 'admin-inventory-movements', query: { movement_id: id } })
const undone = ({ type, quantity, moved_on: day }) => `${movementType(type).label} de ${formatUnits(Math.abs(quantity))} del ${formatDayMonth(day)}`
</script>

<template>
  <BottomSheet v-model:open="open" title="Detalle del movimiento" tall>
    <template v-if="movement && day">
      <div class="flex flex-wrap items-center gap-2">
        <MovementTypeTag :type="day.movement.type" />
        <span class="rounded-pill px-2.5 py-0.5 text-sm font-medium" :class="state === 'Vigente' ? 'bg-success-bg text-success' : 'bg-border'">{{ state }}</span>
      </div>

      <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <dt class="text-sm text-ink-soft">Producto</dt>
          <dd class="font-semibold">{{ day.product.name }}</dd>
          <dd class="text-sm text-ink-soft"><span class="font-medium">SKU:</span> {{ day.product.sku }} · {{ day.category?.name ?? UNCATEGORIZED_LABEL }} · {{ productTypeLabel(day.product.type) }}</dd>
          <dd v-if="day.product.sku !== sku">
            <RouterLink :to="{ name: 'admin-inventory-product', params: { sku: day.product.sku } }" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline">Ver producto</RouterLink>
          </dd>
        </div>
        <div class="rounded-md bg-bg p-4 sm:col-span-2">
          <dt class="font-semibold">Así estaba el producto ese día</dt>
          <dd class="mt-3">
            <dl class="grid gap-3 sm:grid-cols-3">
              <div>
                <dt class="text-sm text-ink-soft">Precio de compra</dt>
                <dd>{{ formatCOP(day.product.purchase_price) }}</dd>
              </div>
              <div v-if="day.product.type === 'sale'">
                <dt class="text-sm text-ink-soft">Precio de venta</dt>
                <dd>{{ formatCOP(day.product.sale_price) }}</dd>
              </div>
              <div>
                <dt class="text-sm text-ink-soft">Cantidad mínima</dt>
                <dd>{{ formatUnits(day.product.min_stock) }}</dd>
              </div>
            </dl>
          </dd>
        </div>
        <div class="sm:col-span-2">
          <dt class="text-sm text-ink-soft">Serial del movimiento</dt>
          <dd class="mt-1"><CopyValue label="Serial" :value="day.movement.id" /></dd>
        </div>
        <div>
          <dt class="text-sm text-ink-soft">Responsable</dt>
          <dd class="font-medium">{{ day.author?.name ?? 'Usuario no disponible' }}</dd>
          <dd v-if="day.author" class="text-sm text-ink-soft wrap-anywhere">{{ day.author.email }}</dd>
        </div>
        <div>
          <dt class="text-sm text-ink-soft">Cantidad</dt>
          <dd class="text-xl font-bold tabular-nums">{{ signedUnits(day.movement.quantity) }}</dd>
        </div>
        <div>
          <dt class="text-sm text-ink-soft">Fecha del movimiento</dt>
          <dd><time :datetime="day.movement.moved_on">{{ formatDateShort(day.movement.moved_on) }}</time></dd>
        </div>
        <div>
          <dt class="text-sm text-ink-soft">Registrado</dt>
          <dd><time :datetime="day.movement.created_at">{{ formatDateTime(day.movement.created_at) }}</time></dd>
        </div>
        <div>
          <dt class="text-sm text-ink-soft">Existencias</dt>
          <dd class="tabular-nums">Antes {{ day.movement.stock_before }} → después <strong>{{ day.movement.stock_after }}</strong></dd>
        </div>
        <div>
          <dt class="text-sm text-ink-soft">{{ day.movement.type === 'sale' ? 'Precio de venta guardado' : 'Costo por unidad' }}</dt>
          <dd>{{ formatCOP(day.movement.type === 'sale' ? day.movement.unit_price : day.movement.unit_cost) }}</dd>
        </div>
        <div class="sm:col-span-2">
          <dt class="text-sm text-ink-soft">Motivo</dt>
          <dd class="wrap-anywhere">{{ day.movement.reason }}</dd>
        </div>
        <div v-if="movement.reversal" class="sm:col-span-2">
          <dt class="text-sm text-ink-soft">Anulación</dt>
          <dd class="wrap-anywhere">
            El {{ formatDateTime(movement.reversal.created_at) }}<template v-if="movement.reversal.created_by"> por {{ movement.reversal.created_by }}</template>: {{ movement.reversal.reason }}
          </dd>
          <dd><RouterLink :to="linkTo(movement.reversal.id)" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline">Ver anulación</RouterLink></dd>
        </div>
        <div v-if="day.movement.reverses" class="sm:col-span-2">
          <dt class="text-sm text-ink-soft">Anula</dt>
          <dd>{{ undone(day.movement.reverses) }}</dd>
          <dd><RouterLink :to="linkTo(day.movement.reverses.id)" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline">Ver movimiento original</RouterLink></dd>
        </div>
      </dl>
    </template>

    <template #footer>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="outline" @click="open = false">Cerrar</AppButton>
        <AppButton v-if="canReverse" @click="$emit('reverse', movement)"><PhArrowCounterClockwise :size="20" aria-hidden="true" /> Anular movimiento</AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

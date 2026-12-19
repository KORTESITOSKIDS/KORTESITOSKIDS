<script setup>
import { PhWarning } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, reactive, ref, useId, watch } from 'vue'
import OptionCards from '@/components/admin/inventory/OptionCards.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import PriceField from '@/components/ui/forms/PriceField.vue'
import StepperField from '@/components/ui/forms/StepperField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { todayISO } from '@/lib/dateTime'
import { errorSummary } from '@/lib/formErrors'
import { formatCOP } from '@/lib/format'
import { INVENTORY_FIELD_NAMES, MOVEMENT_KINDS, movementType, productTypeLabel, toWholeNumber } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  sku: { type: String, default: '' }, // product already chosen when it opens
  kind: { type: String, default: 'out' },
})
const open = defineModel('open', { type: Boolean, default: false })
const store = useInventoryStore()
const { products } = storeToRefs(store)
const toast = useToast()
const { reportErrors } = useFormErrors()
const formId = useId()
const formElement = ref(null)
const busy = ref(false)
const errors = ref({})
const fields = reactive({ kind: 'out', sku: '', outType: 'sale', quantity: '1', unitCost: null, reason: '', movedOn: '' })

const options = computed(() => products.value.filter(({ active }) => active).map((item) => ({
  value: item.sku,
  label: `${item.name} · ${productTypeLabel(item.type)} · ${item.stock} disponibles`,
})))
const product = computed(() => products.value.find((item) => item.sku === fields.sku) ?? null)
const outTypes = computed(() => (product.value?.type === 'supply' ? ['internal_use'] : ['sale', 'internal_use']))
const type = computed(() => {
  if (fields.kind !== 'out') return fields.kind
  return outTypes.value.includes(fields.outType) ? fields.outType : 'internal_use'
})
const quantity = computed(() => toWholeNumber(fields.quantity))
const quantityLabel = computed(() => ({ entry: 'Cantidad que entra', out: 'Cantidad que sale', adjustment: 'Unidades contadas' })[fields.kind])
const after = computed(() => {
  if (!product.value || quantity.value === null) return null
  if (fields.kind === 'adjustment') return quantity.value
  return product.value.stock + (fields.kind === 'entry' ? quantity.value : -quantity.value)
})
const warning = computed(() => {
  if (after.value === null) return ''
  if (after.value < 0) return 'No hay suficientes unidades'
  return after.value < product.value.min_stock ? 'Saldrá en el aviso del resumen' : ''
})

watch(open, (isOpen) => {
  if (!isOpen) return
  void store.loadProducts()
  errors.value = {}
  const unitCost = products.value.find((item) => item.sku === props.sku)?.purchase_price ?? null
  Object.assign(fields, { kind: props.kind, sku: props.sku, outType: 'sale', quantity: '1', unitCost, reason: '', movedOn: todayISO() })
}, { immediate: true })

// The last purchase price is the starting point of a new one.
watch(product, (next, previous) => {
  if (next?.sku !== previous?.sku) fields.unitCost = next?.purchase_price ?? null
}, { immediate: true })

// Counting starts from what the system believes there is.
watch(() => [fields.kind, fields.sku], ([kind], [before]) => {
  if (kind === 'adjustment') fields.quantity = String(product.value?.stock ?? 0)
  else if (before === 'adjustment') fields.quantity = '1'
})

async function report(found, message = errorSummary(found, INVENTORY_FIELD_NAMES)) {
  errors.value = Object.fromEntries(Object.entries(found).map(([key, [text]]) => [key, text]))
  await reportErrors(found, formElement.value, { message })
}

function localErrors() {
  const found = {}
  if (!product.value) found.product = ['Elige el producto.']
  if (quantity.value === null || (fields.kind !== 'adjustment' && quantity.value < 1)) found.quantity = ['Escribe la cantidad en unidades enteras.']
  if (fields.kind === 'entry' && fields.unitCost === null) found.unit_cost = ['Escribe cuánto costó cada unidad.']
  if (!fields.movedOn) found.moved_on = ['Elige la fecha del movimiento.']
  if (!fields.reason.trim()) found.reason = ['Escribe el motivo del movimiento.']
  return found
}

async function submit() {
  if (busy.value) return
  errors.value = {}
  const found = localErrors()
  if (Object.keys(found).length) return report(found)

  busy.value = true
  let failed = null
  try {
    const { message } = await store.registerMovement(fields.sku, {
      type: type.value,
      quantity: quantity.value,
      unit_cost: fields.kind === 'entry' ? fields.unitCost : null,
      reason: fields.reason.trim(),
      moved_on: fields.movedOn,
    })
    toast.success(message)
    open.value = false
  } catch (error) {
    failed = error
  } finally {
    busy.value = false
  }

  if (failed?.fields) await report(failed.fields, failed.message)
  else if (failed) toast.error(failed.message)
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Registrar movimiento" :dismissible="!busy" tall>
    <form :id="formId" ref="formElement" novalidate @submit.prevent="submit">
      <p class="text-sm text-ink-soft">Solo el administrador puede hacerlo. Queda guardado con fecha y motivo.</p>
      <fieldset :disabled="busy" class="mt-4 min-w-0 space-y-4">
        <OptionCards v-model="fields.kind" name="movement-kind" legend="Tipo de movimiento" :options="MOVEMENT_KINDS" :error="errors.type" />
        <DropdownField id="movement-product" v-model="fields.sku" label="Producto" placeholder="Elige el producto" :options="options" :error="errors.product" :disabled="busy" />

        <fieldset v-if="fields.kind === 'out'">
          <legend class="field-label">¿Por qué sale?</legend>
          <div class="flex flex-wrap gap-2">
            <label
              v-for="option in outTypes"
              :key="option"
              class="inline-flex min-h-12 cursor-pointer items-center rounded-pill bg-primary-soft px-5 font-medium text-primary-hover has-checked:bg-primary has-checked:text-white has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink"
            >
              <input type="radio" name="movement-out" class="sr-only" :value="option" :checked="type === option" @change="fields.outType = option" />
              {{ movementType(option).short }}
            </label>
          </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
          <StepperField id="movement-quantity" v-model="fields.quantity" :label="quantityLabel" :min="fields.kind === 'adjustment' ? 0 : 1" :error="errors.quantity" />
          <TextField id="movement-date" v-model="fields.movedOn" type="date" :max="todayISO()" label="Fecha" :error="errors.moved_on" required />
        </div>

        <div v-if="fields.kind === 'entry'">
          <PriceField id="movement-unit-cost" v-model="fields.unitCost" label="Costo por unidad" placeholder="Ej.: $ 1.800" :error="errors.unit_cost" required />
          <p class="mt-1 text-sm text-ink-soft">Queda como el nuevo precio de compra del producto.</p>
        </div>

        <div v-if="type === 'sale' && product" class="rounded-md bg-yellow/25 p-4">
          <p class="text-sm font-medium">Precio de venta de hoy</p>
          <p class="text-xl font-bold">{{ formatCOP(product.sale_price) }} c/u<template v-if="quantity"> · {{ formatCOP(product.sale_price * quantity) }}</template></p>
          <p class="text-sm text-ink-soft">Este precio queda guardado con la venta, aunque después lo cambies.</p>
        </div>

        <div>
          <label for="movement-reason" class="field-label">Motivo</label>
          <textarea
            id="movement-reason"
            v-model="fields.reason"
            class="field min-h-20 py-3 placeholder:text-ink-soft"
            :class="errors.reason ? 'border-error' : 'focus:border-primary'"
            :placeholder="movementType(type).example"
            :aria-invalid="errors.reason ? 'true' : undefined"
            :aria-describedby="errors.reason ? 'movement-reason-error' : undefined"
            rows="2"
            maxlength="255"
            required
          />
          <span v-if="errors.reason" id="movement-reason-error" class="sr-only">{{ errors.reason }}</span>
        </div>

        <p v-if="after !== null" class="flex flex-wrap items-center justify-between gap-2 rounded-sm px-4 py-3" :class="warning ? 'bg-error-bg' : 'bg-success-bg'">
          <span>Disponible: <strong>{{ product.stock }}</strong> → <strong>{{ Math.max(after, 0) }}</strong> (mínimo {{ product.min_stock }})</span>
          <span v-if="warning" class="inline-flex items-center gap-1.5 text-sm font-medium text-error"><PhWarning :size="18" aria-hidden="true" /> {{ warning }}</span>
        </p>
      </fieldset>
    </form>

    <template #footer>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="outline" :disabled="busy" class="disabled:opacity-60" @click="open = false">Cancelar</AppButton>
        <AppButton type="submit" :form="formId" :disabled="busy" class="disabled:opacity-60">{{ busy ? 'Guardando…' : 'Guardar movimiento' }}</AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

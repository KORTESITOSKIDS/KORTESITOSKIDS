<script setup>
import { computed, reactive, ref, useId, watch } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { todayISO } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { errorSummary } from '@/lib/formErrors'
import { INVENTORY_FIELD_NAMES, MOVEMENT_TYPES, WHOLE_NUMBER_INPUT, firstErrors, formatUnits, isWholeNumber, toWholeNumber } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ product: { type: Object, required: true } })
const open = defineModel('open', { type: Boolean, default: false })
const store = useInventoryStore()
const toast = useToast()
const { reportErrors } = useFormErrors()
const formId = useId()
const formElement = ref(null)
const busy = ref(false)
const errors = ref({})
const fields = reactive({ type: 'entry', quantity: '', unitCost: '', reason: '', movedOn: '' })

const types = computed(() => MOVEMENT_TYPES.filter((option) => !option.saleOnly || props.product.type === 'sale'))
const isAdjustment = computed(() => fields.type === 'adjustment')
const preview = computed(() => {
  const quantity = toWholeNumber(fields.quantity)
  if (quantity === null) return null
  const delta = { entry: quantity, sale: -quantity, internal_use: -quantity, adjustment: quantity - props.product.stock }[fields.type]
  const after = props.product.stock + delta
  return after >= 0 ? after : null
})

function reset() {
  Object.assign(fields, { type: 'entry', quantity: '', unitCost: String(props.product.purchase_price), reason: MOVEMENT_TYPES[0].reason, movedOn: todayISO() })
  errors.value = {}
}

watch(open, (isOpen) => isOpen && reset(), { immediate: true })

// The suggested reason follows the type until the admin writes their own.
watch(() => fields.type, (type, previous) => {
  const suggestion = (value) => MOVEMENT_TYPES.find((option) => option.value === value)?.reason
  if (!fields.reason || fields.reason === suggestion(previous)) fields.reason = suggestion(type)
})

async function report(found, message) {
  errors.value = found
  const asArrays = Object.fromEntries(Object.entries(found).map(([key, value]) => [key, [value]]))
  await reportErrors(asArrays, formElement.value, { message: message ?? errorSummary(asArrays, INVENTORY_FIELD_NAMES) })
}

async function submit() {
  if (busy.value) return
  const found = {}
  if (!isWholeNumber(fields.quantity)) found.quantity = isAdjustment.value ? 'Escribe cuántas unidades contaste.' : 'Escribe la cantidad.'
  if (fields.type === 'entry' && !isWholeNumber(fields.unitCost)) found.unit_cost = 'Escribe cuánto costó cada unidad.'
  if (!fields.reason.trim()) found.reason = 'Escribe el motivo del movimiento.'
  if (!fields.movedOn) found.moved_on = 'Elige la fecha del movimiento.'
  if (Object.keys(found).length) return report(found)

  busy.value = true
  errors.value = {}
  try {
    const { message } = await store.registerMovement(props.product.sku, {
      type: fields.type,
      quantity: toWholeNumber(fields.quantity),
      unit_cost: fields.type === 'entry' ? toWholeNumber(fields.unitCost) : null,
      reason: fields.reason.trim(),
      moved_on: fields.movedOn,
    })
    toast.success(message)
    open.value = false
  } catch (error) {
    if (error.fields) await report(firstErrors(error.fields), error.message)
    else toast.error(error.message)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Registrar movimiento" :dismissible="!busy" tall>
    <form :id="formId" ref="formElement" class="space-y-4 pt-2" novalidate @submit.prevent="submit">
      <p class="text-ink-soft">{{ product.name }} · Disponible: {{ formatUnits(product.stock) }}</p>
      <fieldset :disabled="busy" class="space-y-4">
        <fieldset>
          <legend class="field-label">Tipo de movimiento</legend>
          <div class="grid gap-2 sm:grid-cols-2">
            <label
              v-for="option in types"
              :key="option.value"
              class="flex min-h-14 cursor-pointer items-center gap-3 rounded-sm border px-3 py-2 has-checked:border-primary has-checked:bg-primary-soft has-focus-visible:outline-3 has-focus-visible:outline-ink"
              :class="errors.type ? 'border-error' : 'border-field-border'"
            >
              <input v-model="fields.type" type="radio" name="movement-type" :value="option.value" class="size-5 accent-primary" />
              <span>
                <span class="block font-medium">{{ option.label }}</span>
                <span class="block text-sm text-ink-soft">{{ option.hint }}</span>
              </span>
            </label>
          </div>
          <span v-if="errors.type" class="sr-only">{{ errors.type }}</span>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
          <TextField
            id="movement-quantity"
            v-model="fields.quantity"
            v-bind="WHOLE_NUMBER_INPUT"
            :label="isAdjustment ? 'Unidades contadas' : 'Cantidad'"
            :error="errors.quantity"
            required
          />
          <TextField
            v-if="fields.type === 'entry'"
            id="movement-unit-cost"
            v-model="fields.unitCost"
            v-bind="WHOLE_NUMBER_INPUT"
            label="Costo por unidad"
            :error="errors.unit_cost"
            required
          />
          <TextField id="movement-date" v-model="fields.movedOn" type="date" :max="todayISO()" label="Fecha" :error="errors.moved_on" required />
        </div>

        <p v-if="fields.type === 'sale'" class="text-sm text-ink-soft">Se vende a {{ formatCOP(product.sale_price) }} por unidad, el precio de hoy.</p>
        <p v-if="preview !== null" class="rounded-sm bg-primary-soft px-3 py-2 text-sm">
          Quedarán {{ formatUnits(preview) }}.
        </p>

        <TextField id="movement-reason" v-model="fields.reason" label="Motivo" maxlength="255" :error="errors.reason" required />
      </fieldset>
    </form>

    <template #footer>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="secondary" :disabled="busy" class="disabled:opacity-60" @click="open = false">Cancelar</AppButton>
        <AppButton type="submit" :form="formId" :disabled="busy" class="disabled:opacity-60">
          {{ busy ? 'Registrando…' : 'Registrar' }}
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

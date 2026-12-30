<script setup>
// Product, person in charge, type and dates of a movement list; each one applies as soon as it changes.
import { storeToRefs } from 'pinia'
import { computed, nextTick, ref, useId, watch } from 'vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import { useMovementFilters } from '@/composables/useMovementFilters'
import { useToast } from '@/composables/useToast'
import { todayISO } from '@/lib/dateTime'
import { MOVEMENT_TYPES } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  filters: { type: Object, required: true },
  withProduct: { type: Boolean, default: true },
  stacked: { type: Boolean, default: false }, // one column: the side panel of wide screens
})
const id = useId()
const { products, authors } = storeToRefs(useInventoryStore())
const { apply } = useMovementFilters()
const toast = useToast()
const from = ref('')
const to = ref('')
const errors = ref({})

const fieldId = (key) => `${id}-${key}`
const productOptions = computed(() => [{ value: '', label: 'Todos los productos' }, ...products.value.map(({ sku, name }) => ({ value: sku, label: `${name} · ${sku}` }))])
const authorOptions = computed(() => [{ value: '', label: 'Todas las personas' }, ...authors.value.map(({ id: value, name }) => ({ value, label: name }))])
const typeOptions = [{ value: '', label: 'Todos los tipos' }, ...MOVEMENT_TYPES.map(({ value, label }) => ({ value, label }))]

watch(() => props.filters, (filters) => {
  from.value = filters.from ?? ''
  to.value = filters.to ?? ''
  errors.value = {}
}, { immediate: true })

// One toast; the field keeps the red border, the focus and its text for screen readers.
async function changeDates() {
  if (from.value && to.value && from.value > to.value) {
    errors.value = { to: 'La fecha final no puede ser anterior a la inicial.' }
    toast.error(errors.value.to)
    await nextTick()
    document.getElementById(fieldId('to'))?.focus()
    return
  }
  errors.value = {}
  apply({ from: from.value, to: to.value })
}
</script>

<template>
  <div class="grid gap-4" :class="{ 'sm:grid-cols-2': !stacked }">
    <DropdownField v-if="withProduct" :id="fieldId('product')" :class="{ 'sm:col-span-2': !stacked }" :model-value="filters.product ?? ''" label="Producto" :options="productOptions" @update:model-value="apply({ product: $event })" />
    <DropdownField :id="fieldId('author')" :model-value="filters.author ?? ''" label="Responsable" :options="authorOptions" @update:model-value="apply({ author: $event })" />
    <DropdownField :id="fieldId('type')" :model-value="filters.type ?? ''" label="Tipo" :options="typeOptions" @update:model-value="apply({ type: $event })" />
    <div :class="stacked ? 'grid gap-4' : 'grid grid-cols-2 gap-3 sm:contents'">
      <TextField :id="fieldId('from')" v-model="from" type="date" :max="to || todayISO()" label="Desde" :error="errors.from" @change="changeDates" />
      <TextField :id="fieldId('to')" v-model="to" type="date" :min="from || undefined" :max="todayISO()" label="Hasta" :error="errors.to" @change="changeDates" />
    </div>
  </div>
</template>

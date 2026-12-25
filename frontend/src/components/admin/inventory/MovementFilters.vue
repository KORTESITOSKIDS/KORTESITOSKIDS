<script setup>
// Filters of a movement list, kept in the address: UUID, product, person in charge, type and dates.
import { PhMagnifyingGlass } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, onMounted, ref, useId, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import { useToast } from '@/composables/useToast'
import { todayISO } from '@/lib/dateTime'
import { MOVEMENT_FILTER_KEYS, MOVEMENT_TYPES, isUuid } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  filters: { type: Object, required: true },
  withProduct: { type: Boolean, default: true },
})
const id = useId()
const route = useRoute()
const router = useRouter()
const store = useInventoryStore()
const { products, authors, authorsError } = storeToRefs(store)
const toast = useToast()
const search = ref('')
const from = ref('')
const to = ref('')
const errors = ref({})

const fieldId = (key) => `${id}-${key}`
const productOptions = computed(() => [{ value: '', label: 'Todos los productos' }, ...products.value.map(({ sku, name }) => ({ value: sku, label: `${name} · ${sku}` }))])
const authorOptions = computed(() => [{ value: '', label: 'Todas las personas' }, ...authors.value.map(({ id: value, name }) => ({ value, label: name }))])
const typeOptions = [{ value: '', label: 'Todos los tipos' }, ...MOVEMENT_TYPES.map(({ value, label }) => ({ value, label }))]
const active = computed(() => Object.keys(props.filters).length > 0)

watch(() => props.filters, (filters) => {
  search.value = filters.movement_id ?? ''
  from.value = filters.from ?? ''
  to.value = filters.to ?? ''
  errors.value = {}
}, { immediate: true })

watch(authorsError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: store.loadAuthors } })
})

// Choosing a filter replaces the address; a searched UUID adds a step to go back to.
function apply(changes, mode = 'replace') {
  const query = { ...route.query }
  for (const [key, value] of Object.entries(changes)) query[key] = value || undefined
  void router[mode]({ query })
}

// One toast; the field keeps the red border, the focus and its text for screen readers.
async function fail(field, message) {
  errors.value = { [field]: message }
  toast.error(message)
  await nextTick()
  document.getElementById(fieldId(field))?.focus()
}

function submitSearch() {
  const value = search.value.trim().toLowerCase()
  if (value && !isUuid(value)) return fail('movement_id', 'Escribe un serial completo y válido.')
  errors.value = {}
  if (value !== (props.filters.movement_id ?? '')) apply({ movement_id: value }, 'push')
}

function changeDates() {
  if (from.value && to.value && from.value > to.value) return fail('to', 'La fecha final no puede ser anterior a la inicial.')
  errors.value = {}
  apply({ from: from.value, to: to.value })
}

function clear() {
  const query = Object.fromEntries(Object.entries(route.query).filter(([key]) => !MOVEMENT_FILTER_KEYS.includes(key)))
  void router.replace({ query })
}

onMounted(() => Promise.all([store.loadAuthors(), props.withProduct && store.loadProducts()]))
</script>

<template>
  <div class="mt-4 space-y-3">
    <form class="flex flex-col gap-2 sm:flex-row sm:items-end" novalidate @submit.prevent="submitSearch">
      <div class="min-w-0 flex-1">
        <TextField
          :id="fieldId('movement_id')"
          v-model="search"
          label="Buscar por serial de movimiento"
          :icon="PhMagnifyingGlass"
          placeholder="Ej.: 01a2a5a4-49d7-760c-9338-16ab22639cf3"
          type="search"
          :error="errors.movement_id"
          autocomplete="off"
          spellcheck="false"
          @update:model-value="errors = {}"
        />
      </div>
      <AppButton type="submit" variant="secondary">Buscar</AppButton>
    </form>

    <div class="grid gap-3 sm:grid-cols-2" :class="withProduct ? 'lg:grid-cols-5' : 'lg:grid-cols-4'">
      <DropdownField v-if="withProduct" :id="fieldId('product')" :model-value="filters.product ?? ''" label="Producto" :options="productOptions" @update:model-value="apply({ product: $event })" />
      <DropdownField :id="fieldId('author')" :model-value="filters.author ?? ''" label="Responsable" :options="authorOptions" @update:model-value="apply({ author: $event })" />
      <DropdownField :id="fieldId('type')" :model-value="filters.type ?? ''" label="Tipo" :options="typeOptions" @update:model-value="apply({ type: $event })" />
      <TextField :id="fieldId('from')" v-model="from" type="date" :max="to || todayISO()" label="Desde" :error="errors.from" @change="changeDates" />
      <TextField :id="fieldId('to')" v-model="to" type="date" :min="from || undefined" :max="todayISO()" label="Hasta" :error="errors.to" @change="changeDates" />
    </div>
    <button v-if="active" type="button" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline" @click="clear">Quitar filtros</button>
  </div>
</template>

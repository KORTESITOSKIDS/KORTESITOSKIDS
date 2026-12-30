<script setup>
import { storeToRefs } from 'pinia'
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import OptionCards from '@/components/admin/inventory/OptionCards.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import PriceField from '@/components/ui/forms/PriceField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { formatCOP } from '@/lib/format'
import { errorSummary } from '@/lib/formErrors'
import { UNCATEGORIZED_LABEL, INVENTORY_FIELD_NAMES, PRODUCT_TYPES, WHOLE_NUMBER_INPUT, firstErrors, isWholeNumber, toWholeNumber } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  formId: { type: String, required: true },
  product: { type: Object, default: null },
})
const emit = defineEmits(['saved', 'conflict'])
const busy = defineModel('busy', { type: Boolean, default: false })
const dirty = defineModel('dirty', { type: Boolean, default: false })
const store = useInventoryStore()
const { categories, categoriesLoading } = storeToRefs(store)
const toast = useToast()
const { reportErrors } = useFormErrors()
const formElement = ref(null)
const errors = ref({})
const newCategory = ref(null)
const addingCategory = ref(false)
const newCategoryError = ref('')

const initial = {
  name: props.product?.name ?? '',
  type: props.product?.type ?? 'sale',
  category: props.product ? props.product.category?.slug ?? null : '',
  purchasePrice: props.product?.purchase_price ?? null,
  salePrice: props.product?.sale_price ?? null,
  minStock: String(props.product?.min_stock ?? 0),
  initialStock: '0',
  active: props.product?.active ?? true,
}
const fields = reactive({ ...initial })
const isSale = computed(() => fields.type === 'sale')
// A hidden category is offered only to the product that already belongs to it.
const categoryOptions = computed(() => [
  ...(initial.category === null ? [{ value: null, label: UNCATEGORIZED_LABEL }] : []),
  ...categories.value
    .filter(({ slug, active }) => active || slug === initial.category)
    .map(({ slug, name, active }) => ({ value: slug, label: active ? name : `${name} (oculta)` })),
])
const margin = computed(() => (isSale.value && fields.salePrice && fields.purchasePrice !== null ? fields.salePrice - fields.purchasePrice : null))

watch(fields, () => {
  dirty.value = Object.keys(initial).some((key) => fields[key] !== initial[key])
}, { flush: 'sync' })

function localErrors() {
  const found = {}
  if (!fields.name.trim()) found.name = 'Escribe el nombre del producto.'
  if (fields.category === '') found.category = 'Elige la categoría del producto.'
  if (fields.purchasePrice === null) found.purchase_price = 'Escribe el precio de compra en pesos enteros.'
  if (isSale.value && !fields.salePrice) found.sale_price = 'Escribe el precio de venta en pesos, mayor que cero.'
  if (!isWholeNumber(fields.minStock)) found.min_stock = 'Escribe la cantidad mínima en unidades enteras.'
  if (!props.product && fields.initialStock.trim() && !isWholeNumber(fields.initialStock)) found.initial_stock = 'La cantidad inicial va en unidades enteras.'
  return found
}

async function report(found, message) {
  errors.value = found
  const asArrays = Object.fromEntries(Object.entries(found).map(([key, value]) => [key, [value]]))
  await reportErrors(asArrays, formElement.value, { message: message ?? errorSummary(asArrays, INVENTORY_FIELD_NAMES) })
}

async function submit() {
  if (busy.value) return
  errors.value = {}
  const found = localErrors()
  if (Object.keys(found).length) return report(found)

  busy.value = true
  let failed = null
  try {
    const { product, message } = await store.saveProduct(props.product?.sku ?? null, {
      name: fields.name.trim(),
      type: fields.type,
      category: fields.category,
      purchase_price: fields.purchasePrice,
      sale_price: isSale.value ? fields.salePrice : null,
      min_stock: toWholeNumber(fields.minStock),
      active: fields.active,
      ...(props.product ? { expected_version: props.product.version } : { initial_stock: toWholeNumber(fields.initialStock) ?? 0 }),
    })
    toast.success(message)
    dirty.value = false
    emit('saved', product)
  } catch (error) {
    failed = error
  } finally {
    busy.value = false
  }

  // Someone saved this product meanwhile: the sheet shows what the server has now.
  if (failed?.status === 409) {
    toast.error(failed.message)
    emit('conflict')
  } else if (failed?.fields) await report(firstErrors(failed.fields), failed.message)
  else if (failed) toast.error(failed.message)
}

async function failCategory(message) {
  newCategoryError.value = message
  toast.error(message)
  await nextTick()
  document.getElementById('product-new-category')?.focus()
}

// A category created here is selected right away, without leaving the form.
async function addCategory() {
  if (addingCategory.value) return
  const name = newCategory.value?.trim()
  if (!name) return failCategory('Escribe el nombre de la categoría.')
  newCategoryError.value = ''
  addingCategory.value = true
  try {
    const { category, message } = await store.saveCategory(null, name)
    fields.category = category.slug
    newCategory.value = null
    toast.success(message)
  } catch (error) {
    if (error.fields) await failCategory(error.message)
    else toast.error(error.message)
  } finally {
    addingCategory.value = false
  }
}

onMounted(() => store.loadCategories())
</script>

<template>
  <form :id="formId" ref="formElement" novalidate @submit.prevent="submit">
    <p class="text-sm text-ink-soft">Primero elige si se vende al cliente o si se usa en el local.</p>
    <fieldset :disabled="busy" class="mt-4 min-w-0 space-y-4">
      <OptionCards v-model="fields.type" name="product-type" legend="Tipo de producto" :options="PRODUCT_TYPES" :error="errors.type" />

      <div class="grid gap-4 sm:grid-cols-2">
        <TextField id="product-name" v-model="fields.name" label="Nombre" placeholder="Ej.: Gaseosa 400 ml" :error="errors.name" maxlength="100" required />
        <div>
          <DropdownField
            id="product-category"
            v-model="fields.category"
            label="Categoría"
            :placeholder="categoriesLoading && !categories.length ? 'Cargando categorías…' : 'Elige una categoría'"
            :options="categoryOptions"
            :error="errors.category"
            :disabled="busy"
          />
          <button v-if="newCategory === null" type="button" class="inline-flex min-h-12 items-center font-medium text-primary-hover" @click="newCategory = ''">+ Nueva categoría</button>
        </div>
        <div v-if="newCategory !== null" class="flex gap-2 sm:col-span-2">
          <input
            id="product-new-category"
            v-model="newCategory"
            aria-label="Nombre de la nueva categoría"
            class="field min-h-12 min-w-0 flex-1"
            :class="newCategoryError ? 'border-error' : 'focus:border-primary'"
            :aria-invalid="newCategoryError ? 'true' : undefined"
            :aria-describedby="newCategoryError ? 'product-new-category-error' : undefined"
            placeholder="Nueva categoría, ej.: Bebidas"
            maxlength="50"
            @keydown.enter.prevent="addCategory"
          />
          <span v-if="newCategoryError" id="product-new-category-error" class="sr-only">{{ newCategoryError }}</span>
          <button type="button" class="min-h-12 rounded-pill bg-primary-soft px-4 font-bold text-primary-hover disabled:opacity-60" :disabled="addingCategory" @click="addCategory">
            {{ addingCategory ? 'Creando…' : 'Agregar' }}
          </button>
        </div>
        <PriceField id="product-purchase-price" v-model="fields.purchasePrice" label="Precio de compra" placeholder="Ej.: $ 1.800" :error="errors.purchase_price" required />
        <PriceField v-if="isSale" id="product-sale-price" v-model="fields.salePrice" label="Precio de venta" placeholder="Ej.: $ 3.500" :error="errors.sale_price" required />
      </div>

      <p v-if="margin !== null" class="text-sm font-medium" :class="margin > 0 ? 'text-success' : 'text-ink'">
        {{ margin > 0 ? `Ganas ${formatCOP(margin)} por unidad.` : 'Con estos precios no hay ganancia.' }} Si cambias el precio, las ventas anteriores conservan el suyo.
      </p>

      <div class="grid gap-4 sm:grid-cols-2">
        <TextField v-if="!product" id="product-initial-stock" v-model="fields.initialStock" v-bind="WHOLE_NUMBER_INPUT" label="Cantidad disponible" :error="errors.initial_stock" />
        <div v-else>
          <p class="field-label">Cantidad disponible</p>
          <p class="flex min-h-13 items-center font-semibold">{{ product.stock }}</p>
        </div>
        <TextField id="product-min-stock" v-model="fields.minStock" v-bind="WHOLE_NUMBER_INPUT" label="Cantidad mínima" :error="errors.min_stock" required />
      </div>
      <p class="text-sm text-ink-soft">
        {{ product ? 'La cantidad disponible solo cambia con movimientos.' : 'La cantidad inicial queda como primera entrada. Después solo cambia con movimientos.' }}
        Si baja de la mínima, sale un aviso en el resumen.
      </p>

      <ToggleSwitch
        v-if="product"
        v-model="fields.active"
        class="rounded-sm border border-border bg-bg px-3 py-2"
        label="Producto activo"
        :description="fields.active ? 'Recibe movimientos y aparece en los avisos.' : 'Retirado: conserva su historial, pero no recibe movimientos.'"
        tone="primary"
      />
    </fieldset>
  </form>
</template>

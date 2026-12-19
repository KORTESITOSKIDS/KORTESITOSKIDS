<script setup>
import { storeToRefs } from 'pinia'
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import TextField from '@/components/ui/forms/TextField.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { errorSummary } from '@/lib/formErrors'
import { INVENTORY_FIELD_NAMES, PRODUCT_TYPES, WHOLE_NUMBER_INPUT, firstErrors, isWholeNumber, toWholeNumber } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  formId: { type: String, required: true },
  product: { type: Object, default: null },
})
const emit = defineEmits(['saved'])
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

const text = (value) => (value === null || value === undefined ? '' : String(value))
const initial = {
  name: props.product?.name ?? '',
  type: props.product?.type ?? 'sale',
  category: props.product?.category?.slug ?? '',
  purchasePrice: text(props.product?.purchase_price),
  salePrice: text(props.product?.sale_price),
  minStock: text(props.product?.min_stock ?? 0),
  initialStock: '0',
  active: props.product?.active ?? true,
}
const fields = reactive({ ...initial })
const isSale = computed(() => fields.type === 'sale')

watch(fields, () => {
  dirty.value = Object.keys(initial).some((key) => fields[key] !== initial[key])
}, { flush: 'sync' })

function localErrors() {
  const found = {}
  if (!fields.name.trim()) found.name = 'Escribe el nombre del producto.'
  if (!fields.category) found.category = 'Elige la categoría del producto.'
  if (!isWholeNumber(fields.purchasePrice)) found.purchase_price = 'Escribe el precio de compra en pesos, sin puntos ni comas.'
  if (isSale.value && !(toWholeNumber(fields.salePrice) > 0)) found.sale_price = 'Escribe el precio de venta en pesos, mayor que cero.'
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
  try {
    const { product, message } = await store.saveProduct(props.product?.sku ?? null, {
      name: fields.name.trim(),
      type: fields.type,
      category: fields.category,
      purchase_price: toWholeNumber(fields.purchasePrice),
      sale_price: isSale.value ? toWholeNumber(fields.salePrice) : null,
      min_stock: toWholeNumber(fields.minStock),
      active: fields.active,
      ...(props.product ? {} : { initial_stock: toWholeNumber(fields.initialStock) ?? 0 }),
    })
    toast.success(message)
    dirty.value = false
    emit('saved', product)
  } catch (error) {
    if (error.fields) await report(firstErrors(error.fields), error.message)
    else toast.error(error.message)
  } finally {
    busy.value = false
  }
}

// A category created here is selected right away, without leaving the form.
async function failCategory(message) {
  newCategoryError.value = message
  toast.error(message)
  await nextTick()
  document.getElementById('product-new-category')?.focus()
}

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

const numberAttrs = WHOLE_NUMBER_INPUT

onMounted(() => store.loadCategories())
</script>

<template>
  <form :id="formId" ref="formElement" class="space-y-4 pt-2" novalidate @submit.prevent="submit">
    <fieldset :disabled="busy" class="grid min-w-0 gap-4 md:grid-cols-2">
      <TextField id="product-name" v-model="fields.name" class="md:col-span-2" label="Nombre" placeholder="Ej. Gaseosa 400 ml" :error="errors.name" maxlength="100" required />

      <fieldset class="md:col-span-2">
        <legend class="field-label">Tipo</legend>
        <div class="grid gap-2 sm:grid-cols-2">
          <label
            v-for="option in PRODUCT_TYPES"
            :key="option.value"
            class="flex min-h-14 cursor-pointer items-center gap-3 rounded-sm border px-3 py-2 has-checked:border-primary has-checked:bg-primary-soft has-focus-visible:outline-3 has-focus-visible:outline-ink"
            :class="errors.type ? 'border-error' : 'border-field-border'"
          >
            <input v-model="fields.type" type="radio" name="product-type" :value="option.value" class="size-5 accent-primary" />
            <span>
              <span class="block font-medium">{{ option.label }}</span>
              <span class="block text-sm text-ink-soft">{{ option.hint }}</span>
            </span>
          </label>
        </div>
      </fieldset>

      <div class="md:col-span-2">
        <label for="product-category" class="field-label">Categoría</label>
        <select
          id="product-category"
          v-model="fields.category"
          class="field min-h-13"
          :class="errors.category ? 'border-error' : 'focus:border-primary'"
          :aria-invalid="errors.category ? 'true' : undefined"
          :aria-describedby="errors.category ? 'product-category-error' : undefined"
        >
          <option value="" disabled>{{ categoriesLoading && !categories.length ? 'Cargando categorías…' : 'Elige una categoría' }}</option>
          <option v-for="category in categories" :key="category.slug" :value="category.slug">{{ category.name }}</option>
        </select>
        <span v-if="errors.category" id="product-category-error" class="sr-only">{{ errors.category }}</span>
        <div v-if="newCategory !== null" class="mt-2 flex gap-2">
          <input
            id="product-new-category"
            v-model="newCategory"
            aria-label="Nombre de la nueva categoría"
            class="field min-h-12 flex-1"
            :class="newCategoryError ? 'border-error' : 'focus:border-primary'"
            :aria-invalid="newCategoryError ? 'true' : undefined"
            :aria-describedby="newCategoryError ? 'product-new-category-error' : undefined"
            placeholder="Ej. Bebidas"
            maxlength="50"
            @keydown.enter.prevent="addCategory"
          />
          <span v-if="newCategoryError" id="product-new-category-error" class="sr-only">{{ newCategoryError }}</span>
          <button type="button" class="min-h-12 rounded-pill bg-primary-soft px-4 font-bold text-primary-hover disabled:opacity-60" :disabled="addingCategory" @click="addCategory">
            {{ addingCategory ? 'Creando…' : 'Agregar' }}
          </button>
        </div>
        <button v-else type="button" class="mt-1 inline-flex min-h-12 items-center font-medium text-primary-hover" @click="newCategory = ''">
          + Nueva categoría
        </button>
      </div>

      <TextField id="product-purchase-price" v-model="fields.purchasePrice" v-bind="numberAttrs" label="Precio de compra (por unidad)" placeholder="Ej. 2500" :error="errors.purchase_price" required />
      <TextField v-if="isSale" id="product-sale-price" v-model="fields.salePrice" v-bind="numberAttrs" label="Precio de venta (por unidad)" placeholder="Ej. 4000" :error="errors.sale_price" required />
      <TextField id="product-min-stock" v-model="fields.minStock" v-bind="numberAttrs" label="Cantidad mínima" :error="errors.min_stock" required />
      <TextField v-if="!product" id="product-initial-stock" v-model="fields.initialStock" v-bind="numberAttrs" label="Cantidad disponible hoy" :error="errors.initial_stock" />
      <p v-else class="self-end rounded-sm bg-primary-soft px-3 py-2 text-sm">
        La cantidad disponible ({{ product.stock }}) solo cambia registrando movimientos.
      </p>

      <ToggleSwitch
        v-model="fields.active"
        class="rounded-sm border border-border bg-bg px-3 py-2 md:col-span-2"
        label="Producto activo"
        :description="fields.active ? 'Recibe movimientos y aparece en los avisos.' : 'Retirado: conserva su historial, pero no recibe movimientos.'"
        tone="primary"
      />
    </fieldset>
  </form>
</template>

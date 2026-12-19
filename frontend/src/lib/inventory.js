// Labels and small helpers of the inventory (RQ-18).
export const PRODUCT_TYPES = [
  { value: 'sale', label: 'De venta', hint: 'Papitas, gaseosas…' },
  { value: 'supply', label: 'Insumo del local', hint: 'Champú, gel…' },
]

export const MOVEMENT_TYPES = [
  { value: 'entry', label: 'Entrada', hint: 'Compra a un proveedor', reason: 'Compra a proveedor' },
  { value: 'sale', label: 'Venta', hint: 'Se vendió a un cliente', reason: 'Venta en recepción', saleOnly: true },
  { value: 'internal_use', label: 'Uso interno', hint: 'Se usó en el local', reason: 'Uso en el local' },
  { value: 'adjustment', label: 'Ajuste', hint: 'El conteo no coincide', reason: 'Conteo de inventario' },
]

export const INVENTORY_FIELD_NAMES = {
  name: 'el nombre',
  type: 'el tipo',
  category: 'la categoría',
  purchase_price: 'el precio de compra',
  sale_price: 'el precio de venta',
  min_stock: 'la cantidad mínima',
  initial_stock: 'la cantidad inicial',
  quantity: 'la cantidad',
  unit_cost: 'el costo por unidad',
  reason: 'el motivo',
  moved_on: 'la fecha',
}

export const productTypeLabel = (type) => PRODUCT_TYPES.find((item) => item.value === type)?.label ?? type

export const movementLabel = (type) => MOVEMENT_TYPES.find((item) => item.value === type)?.label ?? type

// 1 -> "1 unidad", 3 -> "3 unidades"
export const formatUnits = (units) => `${units} ${Math.abs(units) === 1 ? 'unidad' : 'unidades'}`

// 3 -> "+3", -2 -> "−2"
export const signedUnits = (units) => (units > 0 ? `+${units}` : `−${Math.abs(units)}`)

// Text fields hold strings; the API expects whole numbers or null.
export const isWholeNumber = (value) => /^\d+$/.test(String(value ?? '').trim())
export const toWholeNumber = (value) => (isWholeNumber(value) ? Number(String(value).trim()) : null)

// Numeric keyboard on phones, while the value stays a string.
export const WHOLE_NUMBER_INPUT = { inputmode: 'numeric', pattern: '[0-9]*', autocomplete: 'off' }

// Backend errors come as arrays: keep the first message of each field.
export const firstErrors = (fields = {}) => Object.fromEntries(Object.entries(fields).map(([key, messages]) => [key, messages[0]]))

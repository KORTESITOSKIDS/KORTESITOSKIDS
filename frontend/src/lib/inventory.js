// Labels and small helpers of the inventory (RQ-18).
export const PRODUCT_TYPES = [
  { value: 'sale', label: 'De venta', short: 'Venta', hint: 'Papitas, gaseosas, accesorios' },
  { value: 'supply', label: 'Insumo del local', short: 'Insumo', hint: 'Champú, gel, talco' },
]

// What the admin picks first; "out" is then a sale or an internal use.
export const MOVEMENT_KINDS = [
  { value: 'entry', label: 'Entrada', hint: 'Compra' },
  { value: 'out', label: 'Salida', hint: 'Venta o uso interno' },
  { value: 'adjustment', label: 'Ajuste', hint: 'Corregir el conteo' },
]

export const MOVEMENT_TYPES = [
  { value: 'entry', label: 'Entrada · Compra', short: 'Compra', example: 'Ej.: compra al distribuidor' },
  { value: 'sale', label: 'Salida · Venta', short: 'Venta', example: 'Ej.: venta en caja' },
  { value: 'internal_use', label: 'Salida · Uso interno', short: 'Uso interno', example: 'Ej.: se terminó el frasco del lavacabezas' },
  { value: 'adjustment', label: 'Ajuste', short: 'Ajuste', example: 'Ej.: conteo físico, faltaban 3' },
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
  product: 'el producto',
  move_to: 'la categoría',
}

export const productTypeLabel = (type) => PRODUCT_TYPES.find((item) => item.value === type)?.short ?? type

export const movementType = (type) => MOVEMENT_TYPES.find((item) => item.value === type) ?? {}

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

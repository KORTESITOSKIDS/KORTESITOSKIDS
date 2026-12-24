// Rows of the monthly report (RQ-18), for the screen and for the spreadsheet.
import { formatDayMonth, formatMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'

export const SALES_COLUMNS = [
  { key: 'units', label: 'Unidades' },
  { key: 'price', label: 'Precio de venta' },
  { key: 'total', label: 'Total vendido' },
  { key: 'cost', label: 'Costo' },
  { key: 'profit', label: 'Ganancia bruta', strong: true, success: true },
]

export const CATEGORY_SALES_COLUMNS = SALES_COLUMNS.filter(({ key }) => key !== 'price')

export const CATEGORY_COLUMNS = [
  { key: 'products', label: 'Productos' },
  { key: 'stock', label: 'Unidades disponibles' },
  { key: 'value', label: 'Valor al costo' },
  { key: 'units', label: 'Unidades vendidas' },
  { key: 'total', label: 'Vendido' },
  { key: 'profit', label: 'Ganancia bruta', strong: true, success: true },
]

export const CONSUMPTION_COLUMNS = [
  { key: 'units', label: 'Unidades usadas' },
  { key: 'unitCost', label: 'Costo por unidad' },
  { key: 'cost', label: 'Costo total', strong: true },
]

const money = (value) => ({ text: formatCOP(value), negative: value < 0 })

function priceCell(price) {
  if (!price) return { text: '—' }
  if (!price.since) return { text: formatCOP(price.last) }
  const change = price.first === price.last ? formatCOP(price.last) : `${formatCOP(price.first)} → ${formatCOP(price.last)}`
  return { text: change, note: `desde el ${formatDayMonth(price.since)}` }
}

// The cost of a supply may change during the month: then the average is shown.
function unitCostCell({ units, cost }) {
  const exact = cost % units === 0
  return { text: formatCOP(Math.round(cost / units)), note: exact ? '' : 'promedio' }
}

export const salesRows = (report) => report.sales.map((row) => ({
  sku: row.sku,
  name: row.name,
  cells: { units: { text: row.units }, price: priceCell(row.price), total: money(row.total), cost: money(row.cost), profit: money(row.profit) },
}))

export const consumptionRows = (report) => report.consumption.map((row) => ({
  sku: row.sku,
  name: row.name,
  hint: row.type === 'sale' ? 'Producto de venta usado en el local' : '',
  cells: { units: { text: row.units }, unitCost: unitCostCell(row), cost: money(row.cost) },
}))

export function reportSheet({ month, sales, consumption, categories, totals }) {
  return [
    ['Reporte de inventario', formatMonth(month)],
    [],
    ['Ventas y ganancia bruta por categoría'],
    ['Categoría', 'Unidades', 'Total vendido', 'Costo', 'Ganancia bruta'],
    ...categories.map((row) => [row.name, row.units, row.total, row.cost, row.profit]),
    [],
    ['Ventas y ganancia bruta por producto'],
    ['SKU', 'Producto', 'Unidades', 'Precio de venta', 'Total vendido', 'Costo', 'Ganancia bruta'],
    ...sales.map((row) => [row.sku, row.name, row.units, row.price?.last, row.total, row.cost, row.profit]),
    ['Total del mes', '', totals.units_sold, '', totals.total_sold, totals.cost_sold, totals.profit],
    [],
    ['Insumos consumidos'],
    ['SKU', 'Producto', 'Unidades usadas', 'Costo total'],
    ...consumption.map((row) => [row.sku, row.name, row.units, row.cost]),
    ['Total del mes', '', totals.units_consumed, totals.consumption_cost],
  ]
}

// A category deleted during the month keeps its sales under the name it had.
const deletedHint = 'Categoría eliminada'

export const categorySalesRows = (report) => report.categories.map((row) => ({
  sku: row.slug ?? `deleted:${row.name}`,
  name: row.name,
  hint: row.slug ? '' : deletedHint,
  cells: { units: { text: row.units }, total: money(row.total), cost: money(row.cost), profit: money(row.profit) },
}))

// Stock comes from today's products; sales from the month's report.
export function categoryRows(categories, products, sales) {
  const soldBy = new Map(sales.map((row) => [row.slug ?? `deleted:${row.name}`, row]))
  const rows = categories.map(({ slug, name }) => {
    const items = products.filter((product) => product.category?.slug === slug)
    const sold = soldBy.get(slug)
    soldBy.delete(slug)
    return { slug, name, products: items.length, stock: items.reduce((sum, item) => sum + item.stock, 0), value: items.reduce((sum, item) => sum + item.stock * item.purchase_price, 0), sold }
  })
  rows.push(...[...soldBy.values()].map((sold) => ({ slug: null, name: sold.name, products: 0, stock: 0, value: 0, sold })))

  return rows.map((row) => ({
    sku: row.slug ?? `deleted:${row.name}`,
    name: row.name,
    hint: row.slug ? '' : deletedHint,
    raw: row,
    cells: {
      products: { text: row.products },
      stock: { text: row.stock },
      value: { text: formatCOP(row.value) },
      units: { text: row.sold?.units ?? 0 },
      total: { text: formatCOP(row.sold?.total ?? 0) },
      profit: money(row.sold?.profit ?? 0),
    },
  }))
}

export function categoryTotals(rows) {
  const sum = (pick) => rows.reduce((total, { raw }) => total + pick(raw), 0)
  const profit = sum((row) => row.sold?.profit ?? 0)
  return {
    products: sum((row) => row.products),
    stock: sum((row) => row.stock),
    value: formatCOP(sum((row) => row.value)),
    units: sum((row) => row.sold?.units ?? 0),
    total: formatCOP(sum((row) => row.sold?.total ?? 0)),
    profit: formatCOP(profit),
    loss: profit < 0,
  }
}

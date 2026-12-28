// Rows of the monthly report (RQ-18), for the screen and for the spreadsheet.
import { formatDayMonth, formatMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'

export const SALES_COLUMNS = [
  { key: 'units', label: 'Unidades' },
  { key: 'price', label: 'Precio de venta' },
  { key: 'total', label: 'Total vendido' },
  { key: 'cost', label: 'Costo' },
  { key: 'profit', label: 'Ganancia bruta', strong: true, success: true },
  { key: 'margin', label: 'Margen' },
]

export const CATEGORY_SALES_COLUMNS = SALES_COLUMNS.filter(({ key }) => key !== 'price')

export const CONSUMPTION_COLUMNS = [
  { key: 'units', label: 'Unidades usadas' },
  { key: 'unitCost', label: 'Costo por unidad' },
  { key: 'cost', label: 'Costo total', strong: true },
]

const money = (value) => ({ text: formatCOP(value), negative: value < 0 })
const decimal = (value) => value.toLocaleString('es-CO', { maximumFractionDigits: 1 })

// Gross margin: the part of each peso sold that is profit.
export const margin = (profit, total) => (total ? (profit / total) * 100 : null)
export const formatPercent = (value) => (value === null ? '—' : `${decimal(value)} %`)
const marginCell = ({ profit, total }) => ({ text: formatPercent(margin(profit, total)) })

// "12 % más que en noviembre"; the margin changes in points, not in percent.
export function trend(now, before, monthName, { points = false } = {}) {
  if (now === null) return null
  // A month without sales has no margin to compare with.
  if (before === null) return { text: `Sin ventas en ${monthName}`, direction: 'none' }
  if (!points && before === 0) return now === 0 ? { text: `Igual que en ${monthName}`, direction: 'same' } : { text: `Sin ventas en ${monthName}`, direction: 'none' }
  const change = points ? now - before : ((now - before) / Math.abs(before)) * 100
  const size = Math.abs(Math.round(change * 10) / 10)
  if (size === 0) return { text: `Igual que en ${monthName}`, direction: 'same' }
  const unit = points ? (size === 1 ? ' punto' : ' puntos') : ' %'
  return { text: `${decimal(size)}${unit} ${change > 0 ? 'más' : 'menos'} que en ${monthName}`, direction: change > 0 ? 'up' : 'down' }
}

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
  cells: { units: { text: row.units }, price: priceCell(row.price), total: money(row.total), cost: money(row.cost), profit: money(row.profit), margin: marginCell(row) },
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
  sku: row.slug !== null ? `category:${row.slug}` : row.category_deleted ? `deleted:${row.name}` : 'uncategorized',
  name: row.name,
  hint: row.category_deleted ? deletedHint : '',
  cells: { units: { text: row.units }, total: money(row.total), cost: money(row.cost), profit: money(row.profit), margin: marginCell(row) },
}))


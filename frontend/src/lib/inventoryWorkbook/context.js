// The figures every sheet of the inventory Excel shares, calculated once.
import { daysElapsed, formatFullDate, formatMonth, formatMonthName, formatMonthShort, shiftMonth } from '@/lib/dateTime'

export const ratio = (part, whole) => (whole ? part / whole : null)
export const sum = (rows, key) => rows.reduce((total, row) => total + (row[key] || 0), 0)
const roundTo3 = (value) => Math.round(value * 1000) / 1000 || 0
const missing = (value) => value === null || value === undefined

// 0.106 means 10,6 % more than the month before; a base of zero has no change to show.
export const change = (now, before) => (missing(now) || missing(before) || before === 0 ? null : roundTo3((now - before) / Math.abs(before)))
// The margin moves in points: 40,2 % against 51,4 % is 11,2 points less.
export const points = (now, before) => (missing(now) || missing(before) ? null : Math.round((now - before) * 1000) / 10 || 0)

const byName = (a, b) => a.name.localeCompare(b.name, 'es')
const bySold = (a, b) => b.sold - a.sold || byName(a, b)
const STATUS_ORDER = { 'Por reponer': 0, Suficiente: 1, Inactivo: 2 }
const capitalize = (value) => value.charAt(0).toUpperCase() + value.slice(1)

function stockRow(product, outflows, days) {
  const status = !product.active ? 'Inactivo' : product.low ? 'Por reponer' : 'Suficiente'
  const toBuy = status === 'Por reponer' ? Math.max(1, product.minimum - product.stock) : 0
  const outflow = outflows.get(product.sku) || 0
  const purchasePrice = product.purchasePrice ?? 0
  const salePrice = product.salePrice ?? 0
  return {
    ...product,
    status,
    toBuy,
    buyCost: toBuy * purchasePrice,
    outflow,
    lastsDays: product.active && outflow > 0 ? Math.floor((product.stock * days) / outflow) : null,
    purchaseValue: product.stock * purchasePrice,
    saleValue: product.forSale ? product.stock * salePrice : null,
    expectedProfit: product.forSale ? product.stock * (salePrice - purchasePrice) : null,
  }
}

export function workbookContext(input) {
  const { month, totals, previous, downloadedOn } = input
  const previousMonth = shiftMonth(month, -1)

  // A product can be sold and also used in the shop: both outflows add up.
  const outflows = new Map()
  for (const row of [...input.products, ...input.supplies]) outflows.set(row.sku, (outflows.get(row.sku) || 0) + row.units)
  const days = daysElapsed(month, downloadedOn)

  const stock = input.stock
    ? input.stock.map((product) => stockRow(product, outflows, days)).sort((a, b) => STATUS_ORDER[a.status] - STATUS_ORDER[b.status] || byName(a, b))
    : null
  const products = [...input.products].sort(bySold)

  return {
    totals,
    previous,
    margin: ratio(totals.profit, totals.sold),
    previousMargin: previous ? ratio(previous.profit, previous.sold) : null,
    categories: [...input.categories].sort(bySold),
    products,
    supplies: [...input.supplies].sort((a, b) => b.cost - a.cost || byName(a, b)),
    changedPrices: products.filter((row) => row.priceSince && row.firstPrice !== row.lastPrice),
    stock,
    toRestock: stock ? stock.filter((row) => row.status === 'Por reponer') : [],
    outflows,
    days,
    monthText: formatMonth(month),
    monthName: formatMonthName(month),
    monthTitle: capitalize(formatMonthName(month)),
    previousName: formatMonthName(previousMonth),
    previousTitle: capitalize(formatMonthName(previousMonth)),
    previousShort: formatMonthShort(previousMonth),
    downloadedText: formatFullDate(downloadedOn),
  }
}

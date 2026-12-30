// Today's stock: what to buy, how long it lasts and how much money it holds.
import { detailSheet } from '@/lib/inventoryWorkbook/detailSheet'
import { sum } from '@/lib/inventoryWorkbook/context'
import { SKU_COLUMN } from '@/lib/inventoryWorkbook/salesSheets'
import {
  COLORS, FORMATS, LEFT, STYLES,
  blank, data, moneyWidth, muted, negativeInRed, profitCell, sumOf, text, withValue,
} from '@/lib/inventoryWorkbook/theme'

const nameCell = (row) => text(row.name, STYLES.data, LEFT, { wrap: true })
const typeCell = (row) => text(row.forSale ? 'Venta' : 'Insumo', STYLES.data, LEFT)
const notForSale = () => muted('No se vende')
const totalLabel = (label) => () => text(label, STYLES.total, LEFT)
const TYPE_COLUMN = { title: 'Tipo', hint: 'Como está en el panel', width: 10, left: true, cell: typeCell }
const PRODUCT_COLUMN = { title: 'Producto', width: 24, left: true, cell: nameCell }

// The status column (D) colors the whole row: red to restock, green when enough, grey when inactive.
const statusRule = (first, last, columns, status, style) => ({
  cellRange: { from: { row: first, column: columns[0] }, to: { row: last, column: columns[1] } },
  condition: { formula: `$D${first}="${status}"` },
  style,
})

function stockTodaySheet({ stock, monthName, downloadedText }) {
  const toBuy = sum(stock, 'toBuy')
  const buyCost = sum(stock, 'buyCost')
  return detailSheet({
    name: 'Inventario hoy',
    title: `Existencias y compras, al ${downloadedText}`,
    nameWidth: 24,
    filter: true,
    empty: 'No hay productos registrados.',
    rows: stock,
    columns: [
      { ...PRODUCT_COLUMN, total: totalLabel('Total por comprar') },
      TYPE_COLUMN,
      { title: 'Categoría', width: 13, left: true, cell: (row) => text(row.category || 'Sin categoría', STYLES.data, LEFT, { wrap: true }) },
      { title: 'Estado', hint: 'Compara existencias y mínimo', width: 14, left: true, cell: (row) => text(row.status, STYLES.data, LEFT) },
      { title: 'Existencias', hint: 'Unidades que tienes hoy', width: 12, cell: (row) => data(row.stock, FORMATS.units) },
      { title: 'Cantidad mínima', hint: 'Lo menos que debes tener', width: 11, cell: (row) => data(row.minimum, FORMATS.units) },
      { title: 'Unidades por comprar', hint: 'Las que faltan para el mínimo', width: 12, cell: (row) => data(row.toBuy, FORMATS.units), total: withValue(sumOf(FORMATS.units), toBuy) },
      { title: 'Costo de la compra', hint: 'Por comprar × precio de compra', width: moneyWidth(12, buyCost), cell: (row) => (row.toBuy > 0 ? data(row.buyCost, FORMATS.money) : blank()), total: withValue(sumOf(FORMATS.money), buyCost) },
      { title: `Salidas en ${monthName}`, hint: 'Unidades vendidas o usadas', width: 11, cell: (row) => data(row.outflow, FORMATS.units) },
      {
        title: 'Alcanza para', hint: `Días aprox., al ritmo de ${monthName}`, width: 12,
        cell: (row) => (!row.active ? blank() : row.lastsDays === null ? muted('Sin salidas') : data(row.lastsDays, FORMATS.days)),
      },
    ],
    highlights: (first, last) => [
      statusRule(first, last, [4, 4], 'Por reponer', { backgroundColor: COLORS.errorBg, textColor: COLORS.error, fontWeight: 'bold' }),
      statusRule(first, last, [1, 10], 'Por reponer', { backgroundColor: COLORS.errorBg }),
      statusRule(first, last, [4, 4], 'Suficiente', { backgroundColor: COLORS.successBg, textColor: COLORS.success }),
      statusRule(first, last, [1, 10], 'Inactivo', { textColor: COLORS.inkSoft, fontStyle: 'italic' }),
    ],
  })
}

function stockValueSheet({ stock, downloadedText }) {
  const purchaseValue = sum(stock, 'purchaseValue')
  const saleValue = sum(stock, 'saleValue')
  const expectedProfit = sum(stock, 'expectedProfit')
  const moneyTotal = (value) => withValue(sumOf(FORMATS.money), value)
  return detailSheet({
    name: 'Valor del inventario',
    title: `Valor del inventario, al ${downloadedText}`,
    nameWidth: 25,
    filter: true,
    empty: 'No hay productos registrados.',
    rows: [...stock].sort((a, b) => b.purchaseValue - a.purchaseValue || a.name.localeCompare(b.name, 'es')),
    columns: [
      { ...PRODUCT_COLUMN, width: 25, total: totalLabel('Total del inventario') },
      { ...TYPE_COLUMN, width: 11 },
      { title: 'Existencias', hint: 'Unidades que tienes hoy', width: 12, cell: (row) => data(row.stock, FORMATS.units), total: withValue(sumOf(FORMATS.units), sum(stock, 'stock')) },
      { title: 'Precio de compra', hint: 'Lo que pagas hoy por cada unidad', width: 13, cell: (row) => data(row.purchasePrice, FORMATS.money) },
      { title: 'Valor a precio de compra', hint: 'Lo que tienes invertido', width: moneyWidth(14, purchaseValue), cell: (row) => data(row.purchaseValue, FORMATS.money), total: moneyTotal(purchaseValue) },
      { title: 'Precio de venta', hint: 'Lo que cobras hoy por cada unidad', width: 13, cell: (row) => (row.forSale ? data(row.salePrice, FORMATS.money) : notForSale()) },
      { title: 'Valor a precio de venta', hint: 'Lo que recibirías si vendes todo', width: moneyWidth(14, saleValue), cell: (row) => (row.forSale ? data(row.saleValue, FORMATS.money) : notForSale()), total: moneyTotal(saleValue) },
      {
        title: 'Ganancia esperada', hint: 'Lo que ganarías si vendes todo', width: moneyWidth(13, expectedProfit),
        cell: (row) => (row.forSale ? profitCell(row.expectedProfit) : notForSale()),
        total: (range, row) => ({ ...moneyTotal(expectedProfit)(range, row), textColor: expectedProfit < 0 ? COLORS.error : COLORS.success }),
      },
      SKU_COLUMN,
    ],
    highlights: (first, _, total) => [negativeInRed(first, 8, total, 8)],
  })
}

export const stockSheets = (ctx) => [stockTodaySheet(ctx), stockValueSheet(ctx)]

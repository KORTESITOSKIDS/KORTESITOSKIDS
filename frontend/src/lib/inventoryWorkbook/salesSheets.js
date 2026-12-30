// The month in detail: sales by category, sales by product and supplies used in the shop.
import { detailSheet } from '@/lib/inventoryWorkbook/detailSheet'
import { ratio } from '@/lib/inventoryWorkbook/context'
import { formatDayMonth } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import {
  COLORS, FORMATS, LEFT, STYLES,
  bar, data, formula, moneyWidth, negativeInRed, profitCell, sumOf, text, withValue,
} from '@/lib/inventoryWorkbook/theme'

const nameCell = (row) => text(row.name, STYLES.data, LEFT, { wrap: true })
const totalLabel = () => text('Total del mes', STYLES.total, LEFT)
const skuCell = (row) => text(row.sku, STYLES.data, LEFT, { textColor: COLORS.inkSoft, fontSize: 9, format: '@' })
export const SKU_COLUMN = { title: 'Código (SKU)', hint: 'Identifica al producto en el panel', width: 14, left: true, cell: skuCell }
const barCell = (value, max) => text(bar(value, max), STYLES.data, LEFT, { fontSize: 8, textColor: COLORS.success })

// The month margin is a formula over the total row, so it follows any change made in Excel.
const marginTotal = (profitColumn, soldColumn, margin) => (_, row) =>
  formula(`IF(${soldColumn}${row}=0,0,${profitColumn}${row}/${soldColumn}${row})`, margin ?? 0, FORMATS.percent, STYLES.total)
const profitTotal = (totals) => (range, row) => ({
  ...withValue(sumOf(FORMATS.money), totals.profit)(range, row),
  textColor: totals.profit < 0 ? COLORS.error : COLORS.success,
})

function categoriesSheet({ categories, totals, margin, monthText, monthName }) {
  const max = Math.max(0, ...categories.map((row) => row.sold))
  return detailSheet({
    name: 'Categorías',
    title: `Ventas por categoría, ${monthText}`,
    nameWidth: 26,
    empty: `No hubo ventas en ${monthText}.`,
    rows: categories.map((row) => ({ ...row, name: row.name + (row.deleted ? ' (categoría eliminada)' : '') })),
    columns: [
      {
        title: 'Categoría', hint: 'La que tenía el producto el día de la venta', width: 26, left: true, total: totalLabel,
        cell: (row) => ({ ...nameCell(row), ...(row.deleted ? { textColor: COLORS.inkSoft, fontStyle: 'italic' } : {}) }),
      },
      { title: 'Unidades vendidas', hint: `Cantidad vendida en ${monthName}`, width: 12, cell: (row) => data(row.units, FORMATS.units), total: withValue(sumOf(FORMATS.units), totals.units) },
      { title: 'Total vendido', hint: 'Lo que pagaron los clientes', width: moneyWidth(15, totals.sold), cell: (row) => data(row.sold, FORMATS.money), total: withValue(sumOf(FORMATS.money), totals.sold) },
      { title: 'Costo de lo vendido', hint: 'Lo que pagaste al comprar esas unidades', width: moneyWidth(17, totals.cost), cell: (row) => data(row.cost, FORMATS.money), total: withValue(sumOf(FORMATS.money), totals.cost) },
      { title: 'Ganancia', hint: 'Total vendido menos costo', width: moneyWidth(14, totals.profit), cell: (row) => profitCell(row.profit), total: profitTotal(totals) },
      { title: 'Participación en las ventas', hint: '% del total vendido en el mes', width: 15, cell: (row) => data(ratio(row.sold, totals.sold), FORMATS.percent), total: withValue(sumOf(FORMATS.percent), totals.sold ? 1 : 0) },
      { title: 'Margen de ganancia', hint: '% de lo vendido que te queda', width: 14, cell: (row) => data(ratio(row.profit, row.sold), FORMATS.percent), total: marginTotal('E', 'C', margin) },
      { title: 'Gráfico', hint: 'Compara el total vendido', width: 18, left: true, cell: (row) => barCell(row.sold, max) },
    ],
    highlights: (first, _, total) => [negativeInRed(first, 5, total, 5), negativeInRed(first, 7, total, 7)],
  })
}

function productsSheet({ products, changedPrices, totals, margin, monthText, monthName }) {
  return detailSheet({
    name: 'Productos',
    title: `Ventas por producto, ${monthText}`,
    nameWidth: 24,
    filter: true,
    empty: `No hubo ventas en ${monthText}.`,
    rows: products,
    notes: changedPrices.map((row) => `* ${row.name}: se vendió a ${formatCOP(row.firstPrice)} y, desde el ${formatDayMonth(row.priceSince)}, a ${formatCOP(row.lastPrice)}. El total vendido suma cada venta con el precio de ese día.`),
    columns: [
      { title: 'Producto', width: 24, left: true, cell: nameCell, total: totalLabel },
      { title: 'Unidades vendidas', hint: `Cantidad vendida en ${monthName}`, width: 11, cell: (row) => data(row.units, FORMATS.units), total: withValue(sumOf(FORMATS.units), totals.units) },
      { title: 'Precio de compra', hint: 'Lo que pagas por cada unidad', width: 11, cell: (row) => data(ratio(row.cost, row.units), FORMATS.money) },
      { title: 'Precio de venta', hint: 'Lo que cobras por cada unidad', width: 11, cell: (row) => data(row.lastPrice, changedPrices.includes(row) ? FORMATS.moneyChanged : FORMATS.money) },
      { title: 'Costo de lo vendido', hint: 'Unidades × precio de compra', width: moneyWidth(12, totals.cost), cell: (row) => data(row.cost, FORMATS.money), total: withValue(sumOf(FORMATS.money), totals.cost) },
      { title: 'Total vendido', hint: 'Unidades × precio de venta', width: moneyWidth(12, totals.sold), cell: (row) => data(row.sold, FORMATS.money), total: withValue(sumOf(FORMATS.money), totals.sold) },
      { title: 'Ganancia', hint: 'Total vendido menos costo', width: moneyWidth(12, totals.profit), cell: (row) => profitCell(row.profit), total: profitTotal(totals) },
      { title: 'Participación en las ventas', hint: '% del total vendido en el mes', width: 13.5, cell: (row) => data(ratio(row.sold, totals.sold), FORMATS.percent), total: withValue(sumOf(FORMATS.percent), totals.sold ? 1 : 0) },
      { title: 'Margen de ganancia', hint: '% de lo vendido que te queda', width: 11, cell: (row) => data(ratio(row.profit, row.sold), FORMATS.percent), total: marginTotal('G', 'F', margin) },
      SKU_COLUMN,
    ],
    highlights: (first, _, total) => [negativeInRed(first, 7, total, 7), negativeInRed(first, 9, total, 9)],
  })
}

function suppliesSheet({ supplies, totals, monthText, monthName }) {
  const max = Math.max(0, ...supplies.map((row) => row.cost))
  return detailSheet({
    name: 'Insumos',
    title: `Insumos usados en el local, ${monthText}`,
    nameWidth: 30,
    empty: `No se usaron insumos en ${monthText}.`,
    // A product for sale used in the shop, such as a soda for a child, says so.
    rows: supplies.map((row) => ({ ...row, name: row.name + (row.forSale ? ' (producto de venta)' : '') })),
    columns: [
      { title: 'Insumo', hint: 'Todo lo que se gastó en el local, también productos de venta', width: 30, left: true, cell: nameCell, total: totalLabel },
      { title: 'Unidades usadas', hint: `Cantidad gastada en ${monthName}`, width: 13, cell: (row) => data(row.units, FORMATS.units), total: withValue(sumOf(FORMATS.units), totals.suppliesUnits) },
      { title: 'Precio de compra', hint: 'Lo que pagas por cada unidad', width: 14, cell: (row) => data(ratio(row.cost, row.units), FORMATS.money) },
      { title: 'Costo total', hint: 'Unidades usadas × precio de compra', width: moneyWidth(16, totals.suppliesCost), cell: (row) => data(row.cost, FORMATS.money), total: withValue(sumOf(FORMATS.money), totals.suppliesCost) },
      { title: 'Participación en el gasto', hint: '% del costo total de insumos', width: 15, cell: (row) => data(ratio(row.cost, totals.suppliesCost), FORMATS.percent), total: withValue(sumOf(FORMATS.percent), 1) },
      { title: 'Gráfico', hint: 'Compara el costo total', width: 18, left: true, cell: (row) => barCell(row.cost, max) },
      SKU_COLUMN,
    ],
  })
}

export const salesSheets = (ctx) => [categoriesSheet(ctx), productsSheet(ctx), suppliesSheet(ctx)]

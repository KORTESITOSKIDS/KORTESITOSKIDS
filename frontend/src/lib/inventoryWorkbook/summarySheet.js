// The first sheet: four cards with what matters, what to restock, the month before and the best sellers.
import { change, points, sum } from '@/lib/inventoryWorkbook/context'
import {
  BASE, COLORS, FORMATS, LEFT, RIGHT, SHEET, STYLES,
  data, filler, merge, moneyWidth, negativeInRed, number, profitCell, rule, shorten, spacer, text,
} from '@/lib/inventoryWorkbook/theme'

const CENTER = { align: 'center' }
// A thick white border separates the cards, as in the panel.
const SIDES = { leftBorderStyle: 'thick', leftBorderColor: COLORS.surface, rightBorderStyle: 'thick', rightBorderColor: COLORS.surface }
const BLOCK_ROWS = 8
const TOP_ROWS = 5

function cards(ctx) {
  const { totals, previous, margin, previousMargin, stock, toRestock, previousShort } = ctx
  const vsBefore = FORMATS.cardChange(previousShort)
  const last = stock
    ? {
        label: 'Productos por reponer', hint: 'Tienen menos de la cantidad mínima', value: toRestock.length, format: FORMATS.products,
        change: toRestock.length ? sum(toRestock, 'buyCost') : null, changeFormat: FORMATS.buyAll, none: 'Nada por comprar',
        color: toRestock.length ? COLORS.errorBg : COLORS.lavender, alert: toRestock.length > 0,
      }
    : {
        label: 'Unidades vendidas', hint: 'Cantidad de productos vendidos', value: totals.units, format: FORMATS.units,
        change: previous ? change(totals.units, previous.units) : null, changeFormat: vsBefore, color: COLORS.lavender,
      }
  return [
    { label: 'Total vendido', hint: 'Lo que pagaron los clientes', value: totals.sold, format: FORMATS.money, change: previous ? change(totals.sold, previous.sold) : null, changeFormat: vsBefore, color: COLORS.butter, span: 1 },
    { label: totals.profit < 0 ? 'Pérdida' : 'Ganancia', hint: 'Total vendido menos costo de lo vendido', value: totals.profit, format: FORMATS.money, change: previous ? change(totals.profit, previous.profit) : null, changeFormat: vsBefore, color: COLORS.sage, span: 3 },
    { label: 'Margen de ganancia', hint: '% de lo vendido que te queda', value: margin, format: FORMATS.percent, change: points(margin, previousMargin), changeFormat: FORMATS.cardPoints(previousShort), color: COLORS.mist, span: 1 },
    { ...last, span: 3 },
  ]
}

function cardRows(ctx) {
  const list = cards(ctx)
  const row = (make, height) => {
    const cells = [{ value: null, height }]
    list.forEach((card, index) => {
      if (index === 2) cells.push({ value: null })
      cells.push(...merge({ ...make(card), backgroundColor: card.color, ...SIDES }, card.span))
    })
    return cells
  }
  return [
    row((card) => text(card.label, BASE, CENTER, { fontWeight: 'bold', textColor: card.alert ? COLORS.error : COLORS.ink }), 18),
    row((card) => ({ ...number(card.value, card.format, BASE, { fontSize: 22, fontWeight: 'bold' }), ...CENTER, ...(card.value < 0 ? { textColor: COLORS.error } : {}) }), 32),
    row((card) => text(card.hint, BASE, CENTER, { fontSize: 9, textColor: COLORS.inkSoft }), 14),
    row((card) => ({
      ...(card.change === null ? text(card.none || 'Sin dato para comparar', BASE) : number(card.change, card.changeFormat, BASE)),
      ...CENTER, fontSize: 9, fontWeight: 'bold', textColor: card.change === null ? COLORS.inkSoft : COLORS.ink,
    }), 18),
  ]
}

const nameCell = (value, ...styles) => text(shorten(value, 27), STYLES.data, LEFT, ...styles)
const headers = (titles) => titles.map((title, index) => text(title, STYLES.header, index ? RIGHT : LEFT, { height: 28 }))

// A block of four columns and a fixed height; what is left stays blank.
function block(rows, height, empty) {
  const source = rows.length ? rows : [merge(text(empty, STYLES.empty, { indent: 1 }), 4)]
  return Array.from({ length: height }, (_, index) => (source[index] || filler(4)).map((cell) => cell && { ...cell, height: 15 }))
}
const sideBySide = (left, right) => left.map((row, index) => [{ value: null, height: row[0].height }, ...row, { value: null }, ...right[index]])
const titles = (left, right) => [{ value: null, height: 20 }, ...merge(text(left, STYLES.section), 4), { value: null }, ...merge(text(right, STYLES.section), 4)]
const headerRow = (left, right) => [{ value: null, height: 28 }, ...headers(left), { value: null }, ...headers(right)]

function restockBlock({ toRestock }) {
  const shown = toRestock.length > BLOCK_ROWS ? BLOCK_ROWS - 1 : BLOCK_ROWS
  const rows = toRestock.slice(0, shown).map((row) => [
    nameCell(row.name), data(row.stock, FORMATS.units), data(row.minimum, FORMATS.units),
    { ...data(row.toBuy, FORMATS.units), fontWeight: 'bold', textColor: COLORS.error },
  ])
  if (toRestock.length > BLOCK_ROWS) rows.push(merge(text(`Y ${toRestock.length - shown} más en la hoja Inventario hoy`, STYLES.empty, { indent: 1 }), 4))
  return { title: 'Productos por reponer', headers: ['Producto', 'Existencias', 'Cantidad mínima', 'Por comprar'], rows, empty: 'No tienes nada por reponer.' }
}

function suppliesBlock({ supplies }) {
  const rows = supplies.slice(0, BLOCK_ROWS).map((row) => [
    nameCell(row.name), data(row.units, FORMATS.units), data(row.units ? row.cost / row.units : null, FORMATS.money), data(row.cost, FORMATS.money),
  ])
  return { title: 'Insumos en los que más gastaste', headers: ['Insumo', 'Unidades usadas', 'Precio de compra', 'Costo total'], rows, empty: 'No se usaron insumos.' }
}

function comparisonRows({ totals, previous, margin, previousMargin }) {
  const before = (key) => (previous && previous[key] !== null && previous[key] !== undefined ? previous[key] : null)
  const remaining = (profit, cost) => (profit === null || cost === null || profit === undefined || cost === undefined ? null : profit - cost)
  const row = (label, now, then, format, inPoints = false) => {
    let difference
    if (inPoints) difference = data(points(now, then), FORMATS.changePoints)
    else if (now !== null && then === 0) difference = text('Sin base', STYLES.data, RIGHT, { textColor: COLORS.inkSoft })
    else difference = data(change(now, then), FORMATS.change)
    return [nameCell(label), data(now, format), data(then, format), difference]
  }
  return [
    row('Unidades vendidas', totals.units, before('units'), FORMATS.units),
    row('Total vendido', totals.sold, before('sold'), FORMATS.money),
    row('Costo de lo vendido', totals.cost, before('cost'), FORMATS.money),
    row('Ganancia', totals.profit, before('profit'), FORMATS.money),
    row('Margen de ganancia', margin, previousMargin, FORMATS.percent, true),
    row('Insumos usados (unidades)', totals.suppliesUnits, before('suppliesUnits'), FORMATS.units),
    row('Costo de los insumos', totals.suppliesCost, before('suppliesCost'), FORMATS.money),
    row('Ganancia menos insumos', remaining(totals.profit, totals.suppliesCost), remaining(before('profit'), before('suppliesCost')), FORMATS.money)
      .map((cell) => ({ ...cell, fontWeight: 'bold' })),
  ]
}

const topRows = (rows) => rows.slice(0, TOP_ROWS).map((row) => [
  nameCell(row.name + (row.deleted ? ' (eliminada)' : ''), row.deleted ? { textColor: COLORS.inkSoft, fontStyle: 'italic' } : {}),
  data(row.units, FORMATS.units), data(row.sold, FORMATS.money), profitCell(row.profit),
])

export function summarySheet(ctx) {
  const { totals, previous, monthText, monthTitle, previousName, previousTitle, downloadedText } = ctx
  const left = ctx.stock ? restockBlock(ctx) : suppliesBlock(ctx)
  const money = moneyWidth(11, totals.sold, totals.cost, totals.profit, totals.suppliesCost, previous?.sold, previous?.cost)
  const edge = (style) => ({ value: null, backgroundColor: style.backgroundColor, height: style.height })

  return {
    sheet: 'Resumen',
    columns: [1.5, 28, 11, money, money, 2, 30, money, money, Math.max(14, money)].map((width) => ({ width })),
    data: [
      [edge(STYLES.title), ...merge(text('Kortesitos Kids', STYLES.title), 9)],
      [edge(STYLES.subtitle), ...merge(text(`Reporte de inventario de ${monthText}, descargado el ${downloadedText}`, STYLES.subtitle), 9)],
      rule(10),
      spacer(10, 8),
      ...cardRows(ctx),
      spacer(10, 10),
      titles(left.title, `Comparación con ${previousName}`),
      headerRow(left.headers, ['Dato', monthTitle, previousTitle, 'Cambio']),
      ...sideBySide(block(left.rows, BLOCK_ROWS, left.empty), block(comparisonRows(ctx), BLOCK_ROWS)),
      spacer(10, 10),
      titles('Los 5 productos que más vendiste', 'Las 5 categorías que más vendiste'),
      headerRow(['Producto', 'Unidades vendidas', 'Total vendido', 'Ganancia'], ['Categoría', 'Unidades vendidas', 'Total vendido', 'Ganancia']),
      ...sideBySide(block(topRows(ctx.products), TOP_ROWS, 'No hubo ventas este mes.'), block(topRows(ctx.categories), TOP_ROWS, 'No hubo ventas este mes.')),
    ],
    stickyRowsCount: 2,
    ...SHEET,
    // Rows 12 to 19 hold the comparison; rows 23 to 27, the best sellers.
    conditionalFormatting: [negativeInRed(12, 8, 19, 9), negativeInRed(23, 5, 27, 5), negativeInRed(23, 10, 27, 10)],
  }
}

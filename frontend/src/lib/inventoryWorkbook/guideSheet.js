// The last sheet: what each figure means, how it is calculated and an example taken from this same report.
import { ratio } from '@/lib/inventoryWorkbook/context'
import { formatPercent } from '@/lib/inventoryReport'
import { formatCOP, formatNumber } from '@/lib/format'
import { LEFT, SHEET, STYLES, merge, rule, text } from '@/lib/inventoryWorkbook/theme'

const WIDTHS = [25, 43, 31, 31]
const percent = (value) => formatPercent(value === null ? null : value * 100)

function salesRows({ products, changedPrices, totals, monthName }) {
  const product = products.find((row) => row.units > 0 && !changedPrices.includes(row))
  const unitCost = product && ratio(product.cost, product.units)
  const example = (make) => (product ? `${product.name}: ${make()}` : 'Sin ventas este mes')
  return [
    ['Unidades vendidas', `Cantidad de productos que se vendieron en ${monthName}.`, 'Suma de las unidades de cada venta', example(() => `${formatNumber(product.units)} unidades`)],
    ['Precio de compra', 'Lo que te cuesta a ti cada unidad cuando la compras. En las ventas del mes es el promedio; en el inventario, el de hoy.', 'Costo de lo vendido ÷ unidades vendidas', example(() => formatCOP(unitCost))],
    ['Precio de venta', 'Lo que paga el cliente por cada unidad. Si cambió en el mes, sale el último, con un asterisco.', 'El que tiene el producto en el panel', example(() => formatCOP(product.lastPrice))],
    ['Costo de lo vendido', 'Lo que pagaste al comprar las unidades que vendiste. No incluye arriendo, sueldos ni insumos.', 'Unidades vendidas × precio de compra', example(() => `${formatNumber(product.units)} × ${formatCOP(unitCost)} = ${formatCOP(product.cost)}`)],
    ['Total vendido', 'Todo el dinero que pagaron los clientes por esos productos.', 'Unidades vendidas × precio de venta', example(() => `${formatNumber(product.units)} × ${formatCOP(product.lastPrice)} = ${formatCOP(product.sold)}`)],
    ['Ganancia', 'Lo que te queda de las ventas después de descontar lo que costaron los productos.', 'Total vendido − costo de lo vendido', example(() => `${formatCOP(product.sold)} − ${formatCOP(product.cost)} = ${formatCOP(product.profit)}`)],
    ['Margen de ganancia', 'De cada $ 100 que vendes, cuántos te quedan como ganancia.', 'Ganancia ÷ total vendido', example(() => percent(ratio(product.profit, product.sold)))],
    ['Participación en las ventas', 'Qué parte de todo lo vendido en el mes viene de ese producto o categoría.', 'Vendido del producto ÷ total vendido del mes', example(() => percent(ratio(product.sold, totals.sold) ?? 0))],
    ['Insumos usados', 'Todo lo que se gastó en el local y no se cobró. Incluye productos de venta usados ahí, como una gaseosa para un niño.', 'Salidas por uso interno registradas en el panel', `${formatNumber(totals.suppliesUnits)} unidades, ${formatCOP(totals.suppliesCost)}`],
    ['Ganancia menos insumos', 'Lo que queda de la ganancia después de restar los productos gastados en el local.', 'Ganancia − costo de los insumos', `${formatCOP(totals.profit)} − ${formatCOP(totals.suppliesCost)} = ${formatCOP(totals.profit - totals.suppliesCost)}`],
  ]
}

function stockRows({ toRestock, outflows, days, monthName }) {
  const product = toRestock[0]
  const outflow = product ? outflows.get(product.sku) || 0 : 0
  const example = (make) => (product ? `${product.name}: ${make()}` : 'Nada por reponer')
  const lasts = () => (outflow > 0
    ? `${formatNumber(product.stock)} ÷ (${formatNumber(outflow)} ÷ ${days}) = ${formatNumber(Math.floor((product.stock * days) / outflow))} días`
    : 'sin salidas en el mes')
  return [
    ['Existencias', 'Unidades que tienes el día en que descargas el reporte. No es una proyección.', 'Entradas − salidas registradas en el panel', example(() => formatNumber(product.stock))],
    ['Unidades por comprar', 'Las que faltan para llegar a la cantidad mínima que definiste.', 'Cantidad mínima − existencias', example(() => `${formatNumber(product.minimum)} − ${formatNumber(product.stock)} = ${formatNumber(product.toBuy)}`)],
    ['Alcanza para', `Estimación de cuántos días duran las existencias si todo sigue saliendo como en ${monthName}. Es aproximada: cambia si vendes más o menos.`, `Existencias ÷ salidas por día (vendidas más usadas ÷ ${days} días)`, example(lasts)],
    ['Valor del inventario', 'El dinero que tienes invertido en los productos que hay hoy.', 'Existencias × precio de compra', example(() => `${formatNumber(product.stock)} × ${formatCOP(product.purchasePrice ?? 0)} = ${formatCOP(product.purchaseValue)}`)],
    ['Ganancia esperada', 'Lo que ganarías si vendes todo lo que hay hoy al precio actual. No incluye insumos.', 'Valor a precio de venta − valor a precio de compra', 'Ver la hoja Valor del inventario'],
  ]
}

// The row grows with the longest text of its four cells.
const rowHeight = (row) => 8 + 13 * Math.max(...row.map((value, index) => Math.ceil(value.length / (WIDTHS[index] * 0.95))))

export function guideSheet(ctx) {
  const rows = [...salesRows(ctx), ...(ctx.stock ? stockRows(ctx) : [])]
  return {
    sheet: 'Guía',
    columns: WIDTHS.map((width) => ({ width })),
    stickyRowsCount: 3,
    ...SHEET,
    data: [
      merge(text('Qué significa cada dato', STYLES.title, { fontSize: 16, indent: 1, align: 'left' }), 4),
      rule(4),
      ['Dato', 'Qué significa', 'Cómo se calcula', 'Ejemplo de este reporte'].map((title) => text(title, STYLES.header, LEFT, { height: 24 })),
      ...rows.map((row) => row.map((value, index) => text(value, STYLES.data, LEFT, { wrap: true, height: rowHeight(row) }, index ? {} : { fontWeight: 'bold' }))),
    ],
  }
}

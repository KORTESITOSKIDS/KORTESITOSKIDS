import assert from 'node:assert/strict'
import { mkdtemp, rm } from 'node:fs/promises'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { after, before, test } from 'node:test'
import { createServer } from 'vite'
import writeExcelFile from 'write-excel-file/node'
import { printedPageHeaderFooter } from 'write-excel-file/features'

let server
let cacheDir
let workbook
let dates

before(async () => {
  cacheDir = await mkdtemp(join(tmpdir(), 'kortesitoskids-workbook-test-'))
  server = await createServer({
    root: fileURLToPath(new URL('..', import.meta.url)),
    configFile: false,
    envDir: false,
    cacheDir,
    resolve: { alias: { '@': fileURLToPath(new URL('../src', import.meta.url)) } },
    server: { middlewareMode: true, ws: false, watch: null },
    appType: 'custom',
  })
  workbook = await server.ssrLoadModule('/src/lib/inventoryWorkbook/index.js')
  dates = await server.ssrLoadModule('/src/lib/dateTime.js')
})

after(async () => {
  await server?.close()
  if (cacheDir) await rm(cacheDir, { recursive: true, force: true })
})

const report = {
  month: '2026-12',
  sales: [
    { sku: 'PRD-00000002', name: '=Papitas', units: 64, total: 160000, cost: 76800, profit: 83200, price: { first: 2500, last: 2500, since: null } },
    { sku: 'PRD-00000001', name: 'Gaseosa 400 ml', units: 38, total: 123000, cost: 68400, profit: 54600, price: { first: 3000, last: 3500, since: '2026-12-12' } },
  ],
  consumption: [
    { sku: 'PRD-00000003', name: 'Champú infantil 1 L', type: 'supply', units: 3, cost: 54000 },
    { sku: 'PRD-00000001', name: 'Gaseosa 400 ml', type: 'sale', units: 2, cost: 3600 },
  ],
  categories: [
    { slug: 'bebidas', name: 'Bebidas', category_deleted: false, units: 38, total: 123000, cost: 68400, profit: 54600 },
    { slug: null, name: 'Snacks', category_deleted: true, units: 64, total: 160000, cost: 76800, profit: 83200 },
  ],
  totals: { units_sold: 102, total_sold: 283000, cost_sold: 145200, profit: 137800, units_consumed: 5, consumption_cost: 57600 },
}
const previousTotals = { units_sold: 150, total_sold: 350000, cost_sold: 170000, profit: 180000, units_consumed: 0, consumption_cost: 0 }
const product = (sku, name, extra) => ({
  sku, name, type: 'sale', category: { slug: 'snacks', name: 'Snacks' }, active: true, low: false,
  stock: 10, min_stock: 2, purchase_price: 1000, sale_price: 2000, ...extra,
})
const products = [
  product('PRD-00000001', 'Gaseosa 400 ml', { stock: 4, min_stock: 8, low: true, purchase_price: 1800, sale_price: 3500 }),
  product('PRD-00000002', '=Papitas', { stock: 18, min_stock: 10, purchase_price: 1200, sale_price: 2500 }),
  product('PRD-00000003', 'Champú infantil 1 L', { type: 'supply', category: null, stock: 1, min_stock: 3, low: true, purchase_price: 18000, sale_price: null }),
  product('PRD-00000004', 'Toallas x50', { type: 'supply', active: false, stock: 3, purchase_price: 9000, sale_price: null }),
]
const build = (overrides = {}) => workbook.inventoryWorkbook(workbook.workbookInput({ report, previousTotals, products, today: '2027-01-02', ...overrides }))
const sheet = (book, name) => book.sheets.find((item) => item.sheet === name)
const cellsOf = (rows) => rows.flat().filter(Boolean)
const findText = (rows, value) => cellsOf(rows).find((cell) => cell.value === value)

test('the workbook has the seven sheets of the design and a file name with the month', () => {
  const book = build()

  assert.equal(book.fileName, 'Kortesitos-inventario-2026-12.xlsx')
  assert.deepEqual(book.sheets.map(({ sheet: name }) => name), ['Resumen', 'Categorías', 'Productos', 'Insumos', 'Inventario hoy', 'Valor del inventario', 'Guía'])
  assert.deepEqual(book.options, { fontFamily: 'Arial', fontSize: 10 })
})

test('the summary cards compare with the month before and count what to restock', () => {
  const { data } = sheet(build(), 'Resumen')

  assert.equal(data[1][1].value, 'Reporte de inventario de diciembre de 2026, descargado el 2 de enero de 2027')
  assert.equal(data[5][1].value, 283000)
  assert.equal(data[7][1].value, -0.191)
  assert.match(data[7][1].format, /menos que en nov\./)
  // Two products are below the minimum: 4 sodas and 2 shampoos cost $ 43.200.
  assert.equal(data[5][7].value, 2)
  assert.equal(data[7][7].value, 4 * 1800 + 2 * 18000)
  assert.equal(data[4][7].textColor, '#b42318')
  assert.ok(findText(data, 'Comparación con noviembre'))
})

test('products are sorted by what they sold, a changed price gets its asterisk and a name stays text', () => {
  const { data } = sheet(build(), 'Productos')

  assert.equal(data[4][0].value, '=Papitas')
  assert.equal(data[4][0].type, String)
  assert.equal(data[5][3].format, '"$ "#,##0"*";-"$ "#,##0"*"')
  assert.equal(data[6][1].formula, 'SUM(B5:B6)')
  assert.equal(data[6][1].value, 102)
  // The year shows only outside the current year, so the date comes from dateTime.js.
  const since = dates.formatDayMonth('2026-12-12').replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
  assert.match(since, /^12 dic/)
  assert.match(cellsOf(data).at(-1).value, new RegExp(`^\\* Gaseosa 400 ml: se vendió a \\$\\s3\\.000 y, desde el ${since}, a \\$\\s3\\.500`))
})

test('a deleted category and a product for sale used in the shop say so', () => {
  const book = build()

  assert.ok(findText(sheet(book, 'Categorías').data, 'Snacks (categoría eliminada)'))
  assert.ok(findText(sheet(book, 'Insumos').data, 'Gaseosa 400 ml (producto de venta)'))
})

test('outflows add sales and use in the shop, and the stock sorts what to restock first', () => {
  const { data } = sheet(build(), 'Inventario hoy')
  const rows = data.slice(4, 8)

  assert.deepEqual(rows.map((row) => row[0].value), ['Champú infantil 1 L', 'Gaseosa 400 ml', '=Papitas', 'Toallas x50'])
  // The soda sold 38 and was used 2 times: 40 outflows in 31 days, so 4 units last 3 days.
  assert.equal(rows[1][8].value, 40)
  assert.equal(rows[1][9].value, 3)
  assert.equal(rows[1][6].value, 4)
  // Nothing to buy and an inactive product leave their cells empty.
  assert.equal(rows[2][7].value, null)
  assert.equal(rows[3][9].value, null)
  assert.equal(data[8][7].value, 43200)
})

test('without today\'s products the file keeps the month and leaves out the stock sheets', () => {
  const book = build({ products: null })
  const { data } = sheet(book, 'Resumen')

  assert.deepEqual(book.sheets.map(({ sheet: name }) => name), ['Resumen', 'Categorías', 'Productos', 'Insumos', 'Guía'])
  assert.equal(data[4][7].value, 'Unidades vendidas')
  assert.ok(findText(data, 'Insumos en los que más gastaste'))
})

test('a month without sales shows its empty messages instead of dividing by zero', () => {
  const empty = { ...report, sales: [], consumption: [], categories: [], totals: { units_sold: 0, total_sold: 0, cost_sold: 0, profit: 0, units_consumed: 0, consumption_cost: 0 } }
  const book = build({ report: empty, previousTotals: null, products: [] })

  assert.equal(sheet(book, 'Resumen').data[5][6].value, 'Sin dato')
  assert.ok(findText(sheet(book, 'Productos').data, 'No hubo ventas en diciembre de 2026.'))
  assert.equal(sheet(book, 'Resumen').data[7][7].value, 'Nada por comprar')
  assert.ok(findText(sheet(book, 'Guía').data, 'Sin ventas este mes'))
})

test('the dates of the workbook come from dateTime.js', () => {
  assert.equal(dates.formatMonthShort('2026-09'), 'sept.')
  assert.equal(dates.formatFullDate('2027-01-02'), '2 de enero de 2027')
  assert.equal(dates.daysInMonth('2028-02'), 29)
  assert.equal(dates.daysElapsed('2026-12', '2026-12-15'), 15)
  assert.equal(dates.daysElapsed('2026-12', '2027-01-02'), 31)
})

test('the library writes the whole workbook without errors', async () => {
  for (const book of [build(), build({ products: null })]) {
    const buffer = await writeExcelFile(book.sheets, { ...book.options, features: [printedPageHeaderFooter] }).toBuffer()
    assert.ok(buffer.length > 5000)
  }
  if (process.env.WORKBOOK_SAMPLE) await writeExcelFile(build().sheets, { ...build().options, features: [printedPageHeaderFooter] }).toFile(process.env.WORKBOOK_SAMPLE)
})

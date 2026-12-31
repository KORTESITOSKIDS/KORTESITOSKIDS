// The monthly inventory Excel (RQ-18): the report of the month, the month before and today's products.
import { workbookContext } from '@/lib/inventoryWorkbook/context'
import { guideSheet } from '@/lib/inventoryWorkbook/guideSheet'
import { salesSheets } from '@/lib/inventoryWorkbook/salesSheets'
import { stockSheets } from '@/lib/inventoryWorkbook/stockSheets'
import { summarySheet } from '@/lib/inventoryWorkbook/summarySheet'
import { WORKBOOK_OPTIONS } from '@/lib/inventoryWorkbook/theme'

const totalsOf = (totals) => (totals
  ? {
      units: totals.units_sold,
      sold: totals.total_sold,
      cost: totals.cost_sold,
      profit: totals.profit,
      suppliesUnits: totals.units_consumed,
      suppliesCost: totals.consumption_cost,
    }
  : null)

// The server's report and products, in the shape the sheets read.
export function workbookInput({ report, previousTotals = null, products = null, today }) {
  return {
    month: report.month,
    downloadedOn: today,
    totals: totalsOf(report.totals),
    previous: totalsOf(previousTotals),
    categories: report.categories.map((row) => ({
      name: row.name, deleted: row.category_deleted, units: row.units, sold: row.total, cost: row.cost, profit: row.profit,
    })),
    products: report.sales.map((row) => ({
      sku: row.sku, name: row.name, units: row.units, sold: row.total, cost: row.cost, profit: row.profit,
      firstPrice: row.price?.first ?? null, lastPrice: row.price?.last ?? null, priceSince: row.price?.since ?? null,
    })),
    supplies: report.consumption.map((row) => ({ sku: row.sku, name: row.name, units: row.units, cost: row.cost, forSale: row.type === 'sale' })),
    stock: products && products.map((row) => ({
      sku: row.sku, name: row.name, forSale: row.type === 'sale', category: row.category?.name ?? null, active: row.active, low: row.low,
      stock: row.stock, minimum: row.min_stock, purchasePrice: row.purchase_price, salePrice: row.sale_price,
    })),
  }
}

// Without today's products the file keeps the month and leaves out the two stock sheets.
export function inventoryWorkbook(input) {
  const ctx = workbookContext(input)
  return {
    fileName: `Kortesitos-inventario-${input.month}.xlsx`,
    options: WORKBOOK_OPTIONS,
    sheets: [summarySheet(ctx), ...salesSheets(ctx), ...(ctx.stock ? stockSheets(ctx) : []), guideSheet(ctx)],
  }
}

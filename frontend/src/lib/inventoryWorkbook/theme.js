// Look of the inventory Excel (RQ-18). Excel cannot read CSS variables, so its colors and font
// live only here, copied from the Pasarela palette that styles.md adopts with RQ-07 (rules.md 1.3).
import { formatCOP } from '@/lib/format'

export const COLORS = {
  ink: '#141414',
  inkSoft: '#4d4842',
  surface: '#ffffff',
  bg: '#f4f1ec',
  header: '#ece6da',
  total: '#faf7f2',
  border: '#e2dcd2',
  butter: '#f1e4b3',
  sage: '#cadbc8',
  mist: '#cbdde6',
  lavender: '#d8cff0',
  success: '#0e7a4f',
  successBg: '#ddf3e6',
  error: '#b42318',
  errorBg: '#fdecea',
}

export const WORKBOOK_OPTIONS = { fontFamily: 'Arial', fontSize: 10 }

// Excel number formats: the number stays a number and Excel shows it with these words.
export const FORMATS = {
  units: '#,##0',
  money: '"$ "#,##0;-"$ "#,##0',
  moneyChanged: '"$ "#,##0"*";-"$ "#,##0"*"',
  percent: '0.0 %;-0.0 %',
  change: '"▲ +"0.0 %;"▼ -"0.0 %;"Igual"',
  changePoints: '"▲ +"0.0" puntos";"▼ -"0.0" puntos";"Igual"',
  products: '[=1]0" producto";0" productos"',
  buyAll: '"Comprar lo que falta cuesta $ "#,##0',
  days: '[=1]0" día";#,##0" días"',
  cardChange: (month) => `"▲ "0.0 %" más que en ${month}";"▼ "0.0 %" menos que en ${month}";"Igual que en ${month}"`,
  cardPoints: (month) => `"▲ "0.0" puntos más que en ${month}";"▼ "0.0" puntos menos que en ${month}";"Igual que en ${month}"`,
}

export const BASE = { fontFamily: WORKBOOK_OPTIONS.fontFamily, fontSize: 10, textColor: COLORS.ink, alignVertical: 'center' }
const line = (side, color) => ({ [`${side}BorderStyle`]: 'thin', [`${side}BorderColor`]: color })

export const STYLES = {
  title: { ...BASE, fontSize: 18, fontWeight: 'bold', backgroundColor: COLORS.bg, height: 30 },
  subtitle: { ...BASE, fontSize: 11, backgroundColor: COLORS.bg, alignVertical: 'top', height: 18 },
  section: { ...BASE, fontSize: 12, fontWeight: 'bold', height: 20 },
  header: { ...BASE, fontWeight: 'bold', backgroundColor: COLORS.header, wrap: true, ...line('bottom', COLORS.ink) },
  headerHint: { ...BASE, fontSize: 9, textColor: COLORS.inkSoft, backgroundColor: COLORS.header, alignVertical: 'top', wrap: true, ...line('bottom', COLORS.ink) },
  data: { ...BASE, ...line('bottom', COLORS.border) },
  total: { ...BASE, fontWeight: 'bold', backgroundColor: COLORS.total, ...line('top', COLORS.ink), height: 20 },
  note: { ...BASE, fontSize: 9, textColor: COLORS.inkSoft, wrap: true },
  empty: { ...BASE, textColor: COLORS.inkSoft, fontStyle: 'italic', align: 'left', ...line('bottom', COLORS.border) },
}

export const RIGHT = { align: 'right' }
export const LEFT = { align: 'left', indent: 1 }
export const FOOTER = { printedPageFooter: { left: '&9Kortesitos Kids', center: '&9&A', right: '&9Página &P de &N' } }
export const SHEET = { showGridLines: false, orientation: 'landscape', zoomScale: 1, ...FOOTER }

// String type: a name that starts with "=" stays text and never runs as a formula.
export const text = (value, ...styles) => Object.assign({ value: String(value), type: String }, ...styles)

export const number = (value, format, ...styles) => (value === null || value === undefined
  ? Object.assign({ value: 'Sin dato', type: String }, ...styles, { align: 'right', textColor: COLORS.inkSoft })
  : Object.assign({ value, type: Number, format }, ...styles, RIGHT))

// The value already calculated travels with the formula, for previews and phones.
export const formula = (expression, value, format, ...styles) => Object.assign({ formula: expression, value, type: Number, format }, ...styles, RIGHT)

// A merged cell: the covered cells go as null (the library copies the style to them).
export const merge = (cell, span) => [span > 1 ? { ...cell, columnSpan: span } : cell, ...Array(span - 1).fill(null)]
export const filler = (count, style = {}) => Array.from({ length: count }, () => ({ value: null, ...style }))
export const spacer = (count, height) => filler(count, { height })
export const rule = (count) => filler(count, { backgroundColor: COLORS.ink, height: 3 })

export const data = (value, format) => number(value, format, STYLES.data)
export const profitCell = (value) => ({ ...data(value, FORMATS.money), fontWeight: 'bold', textColor: value < 0 ? COLORS.error : COLORS.success })
export const muted = (value) => text(value, STYLES.data, RIGHT, { textColor: COLORS.inkSoft, fontSize: 9 })
export const blank = () => ({ value: null, ...STYLES.data })
export const sumOf = (format) => (range) => formula(`SUM(${range})`, undefined, format, STYLES.total)
export const withValue = (make, value) => (range, row) => ({ ...make(range, row), value })

// A bar made of blocks: a small chart that Excel shows without a chart object.
export const bar = (value, max) => (value > 0 && max > 0 ? '█'.repeat(Math.max(1, Math.round((value / max) * 14))) : '')

// A long name wraps: the row grows up to five lines.
export const nameHeight = (name, width) => 18 + 12 * (Math.min(5, Math.ceil(name.length / (width * 0.95))) - 1)

// A number that does not fit shows as ####: the column grows when an amount is longer than its width.
export const moneyWidth = (width, ...amounts) => Math.max(width, ...amounts.filter((amount) => amount !== null && amount !== undefined).map((amount) => formatCOP(amount).length))

export const shorten = (value, max) => (value.length <= max ? value : `${value.slice(0, max - 1).trimEnd()}…`)

export const negativeInRed = (fromRow, fromColumn, toRow, toColumn) => ({
  cellRange: { from: { row: fromRow, column: fromColumn }, to: { row: toRow, column: toColumn } },
  condition: { operator: '<', value: 0 },
  style: { textColor: COLORS.error, fontWeight: 'bold' },
})

// The table every detail sheet shares: title, column names, what each column means, rows and total.
import { LEFT, RIGHT, SHEET, STYLES, merge, nameHeight, rule, spacer, text } from '@/lib/inventoryWorkbook/theme'

const FIRST_ROW = 5
const letter = (index) => String.fromCharCode(65 + index)

// columns: [{ title, hint, width, left, cell: (row) => cell, total: (range, row) => cell }]
export function detailSheet({ name, title, columns, rows, empty, notes = [], filter = false, highlights, nameWidth }) {
  const count = columns.length
  const lastRow = FIRST_ROW + rows.length - 1
  const align = (column) => (column.left ? LEFT : RIGHT)
  const data = [
    merge(text(title, STYLES.title, { fontSize: 16, indent: 1, align: 'left' }), count),
    rule(count),
    // Row 3: the column name. Row 4: what it means, with the filter arrows under the text.
    columns.map((column) => text(column.title, STYLES.header, align(column), { height: 32, bottomBorderStyle: undefined, bottomBorderColor: undefined })),
    columns.map((column) => text(column.hint || '', STYLES.headerHint, align(column), { height: filter ? 54 : 40 })),
  ]

  if (!rows.length) data.push(merge(text(empty, STYLES.empty, { height: 24, indent: 1 }), count))
  for (const row of rows) data.push(columns.map((column) => ({ ...column.cell(row), height: nameHeight(row.name, nameWidth) })))
  if (rows.length) {
    data.push(columns.map((column, index) => (column.total
      ? column.total(`${letter(index)}${FIRST_ROW}:${letter(index)}${lastRow}`, lastRow + 1)
      : { value: null, ...STYLES.total })))
  }
  if (notes.length) {
    data.push(spacer(count, 8))
    for (const note of notes) data.push(merge(text(note, STYLES.note, { ...LEFT, height: 14 * Math.ceil(note.length / 150) + 2 }), count))
  }

  return {
    sheet: name,
    data,
    columns: columns.map((column) => ({ width: column.width })),
    stickyRowsCount: 4,
    stickyColumnsCount: 1,
    ...SHEET,
    ...(filter && rows.length ? { autoFilter: { from: { row: 4, column: 1 }, to: { row: lastRow, column: count } } } : {}),
    ...(highlights && rows.length ? { conditionalFormatting: highlights(FIRST_ROW, lastRow, lastRow + 1) } : {}),
  }
}

// Spreadsheet files: ";" and the UTF-8 mark make Excel in Spanish open them well.
function cell(value) {
  const text = String(value ?? '')
  // A text starting like a formula would run when the file opens.
  const safe = typeof value === 'string' && /^[=+\-@\t\r]/.test(text) ? `'${text}` : text
  return /[";\r\n]/.test(safe) ? `"${safe.replaceAll('"', '""')}"` : safe
}

export const toCsv = (rows) => `\uFEFF${rows.map((row) => row.map(cell).join(';')).join('\r\n')}`

export function downloadCsv(name, rows) {
  const url = URL.createObjectURL(new Blob([toCsv(rows)], { type: 'text/csv;charset=utf-8' }))
  const link = Object.assign(document.createElement('a'), { href: url, download: name })
  link.click()
  URL.revokeObjectURL(url)
}

// Excel files (.xlsx). The only place that uses write-excel-file, loaded when a file is asked for.
export async function downloadSpreadsheet({ fileName, sheets, options = {} }) {
  const [{ default: writeExcelFile }, { printedPageHeaderFooter }] = await Promise.all([
    import('write-excel-file/browser'),
    import('write-excel-file/features'),
  ])
  // Without workers: the reports are small, and no browser setting is needed.
  const blob = await writeExcelFile(sheets, { ...options, features: [printedPageHeaderFooter], worker: false }).toBlob()
  const url = URL.createObjectURL(blob)
  const link = Object.assign(document.createElement('a'), { href: url, download: fileName })
  link.click()
  URL.revokeObjectURL(url)
}

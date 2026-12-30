// Money and phone formats shared by the whole app. Dates and times live in dateTime.js.
export function formatCOP(value) {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    maximumFractionDigits: 0,
  }).format(value)
}

// 1200 -> "1.200"
export const formatNumber = (value) => new Intl.NumberFormat('es-CO').format(value)

export function parseCOP(value) {
  const text = String(value ?? '').trim().replace(/^\$\s*/, '')
  if (!/^(?:\d+|\d{1,3}(?:\.\d{3})+)$/.test(text)) return null

  const amount = Number(text.replace(/\./g, ''))
  return Number.isSafeInteger(amount) ? amount : null
}

// "3001234567" -> "300 123 4567"
export function formatPhone(phone) {
  const d = String(phone ?? '').replace(/\D/g, '')
  return d.length === 10 ? `${d.slice(0, 3)} ${d.slice(3, 6)} ${d.slice(6)}` : d
}

// "Lunes a sábado: 9:00 am a 7:00 pm" (one line each) -> [{ days, time }]
export function parseHours(text) {
  return String(text ?? '')
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)
    .map((line) => {
      const cut = line.indexOf(': ')
      return cut === -1 ? { days: '', time: line } : { days: line.slice(0, cut), time: line.slice(cut + 2) }
    })
}

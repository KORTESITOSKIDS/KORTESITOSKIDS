// Money and phone formats shared by the whole app. Dates and times live in dateTime.js.
export function formatCOP(value) {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    maximumFractionDigits: 0,
  }).format(value)
}

// "3001234567" -> "300 123 4567"
export function formatPhone(phone) {
  const d = String(phone ?? '').replace(/\D/g, '')
  return d.length === 10 ? `${d.slice(0, 3)} ${d.slice(3, 6)} ${d.slice(6)}` : d
}

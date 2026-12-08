// Small formatting and date helpers shared by the whole app.
const pad = (n) => String(n).padStart(2, '0')

export function toISO(date) {
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

export function todayISO(offset = 0) {
  const d = new Date()
  d.setDate(d.getDate() + offset)
  return toISO(d)
}

// "2026-11-29" -> local Date at midnight (avoids UTC shifts)
export function parseISO(iso) {
  const [y, m, d] = iso.split('-').map(Number)
  return new Date(y, m - 1, d)
}

export const timeToMin = (hhmm) => {
  const [h, m] = hhmm.split(':').map(Number)
  return h * 60 + m
}

export const minToTime = (min) => `${pad(Math.floor(min / 60))}:${pad(min % 60)}`

export function formatCOP(value) {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    maximumFractionDigits: 0,
  }).format(value)
}

// "15:30" -> "3:30 pm"
export function formatTime(hhmm) {
  const [h, m] = hhmm.split(':').map(Number)
  const suffix = h >= 12 ? 'pm' : 'am'
  return `${h % 12 || 12}:${pad(m)} ${suffix}`
}

export function formatDateLong(iso) {
  return new Intl.DateTimeFormat('es-CO', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
  }).format(parseISO(iso))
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

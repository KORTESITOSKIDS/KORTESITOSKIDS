// Every date and time of the app, always in Bogotá time (rules.md 1.7).
export const TIME_ZONE = 'America/Bogota'

const LOCALE = 'es-CO'
const pad = (n) => String(n).padStart(2, '0')
const toMs = (value) => new Date(value).getTime()

const calendarDay = new Intl.DateTimeFormat('en-CA', {
  timeZone: TIME_ZONE,
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
})
const clock = new Intl.DateTimeFormat('en-GB', {
  timeZone: TIME_ZONE,
  hour: '2-digit',
  minute: '2-digit',
  hourCycle: 'h23',
})
// A calendar day is read and shown in UTC, so no time zone can move it to another day.
const longDate = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long' })
const shortWeekday = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', weekday: 'short' })
const longWeekday = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', weekday: 'long' })
const dateTime = new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, dateStyle: 'medium', timeStyle: 'short' })
const shortDate = new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, day: 'numeric', month: 'short', year: 'numeric' })
const zonedFullDate = new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, day: 'numeric', month: 'long', year: 'numeric' })

function calendarDate(iso) {
  const [y, m, d] = iso.split('-').map(Number)
  return new Date(Date.UTC(y, m - 1, d))
}

export const nowTimestamp = () => Date.now()

export const timestampIn = (seconds) => Date.now() + seconds * 1000

export const secondsUntil = (timestamp, now = Date.now()) => Math.max(0, Math.ceil((toMs(timestamp) - toMs(now)) / 1000))

export const minutesSince = (timestamp, now = Date.now()) => Math.max(0, Math.round((toMs(now) - toMs(timestamp)) / 60000))

// "2026-12-10", moved by offset days.
export function todayISO(offset = 0) {
  const [y, m, d] = calendarDay.format(new Date()).split('-').map(Number)
  return new Date(Date.UTC(y, m - 1, d + offset)).toISOString().slice(0, 10)
}

// The same day next year, like the backend: "2026-12-24" -> "2027-12-24".
export function yearFromTodayISO() {
  const [y, m, d] = todayISO().split('-').map(Number)
  return new Date(Date.UTC(y + 1, m - 1, d)).toISOString().slice(0, 10)
}

export const currentYear = () => Number(calendarDay.format(new Date()).slice(0, 4))

// 14:05 -> 845
export function minutesOfDay(now = new Date()) {
  const [h, m] = clock.format(now).split(':').map(Number)
  return h * 60 + m
}

export function timeToMin(hhmm) {
  const [h, m] = hhmm.split(':').map(Number)
  return h * 60 + m
}

export const minToTime = (min) => `${pad(Math.floor(min / 60))}:${pad(min % 60)}`

// "15:30" -> "3:30 pm"
export function formatTime(hhmm) {
  const [h, m] = hhmm.split(':').map(Number)
  const suffix = h >= 12 ? 'pm' : 'am'
  return `${h % 12 || 12}:${pad(m)} ${suffix}`
}

// "09:00", "19:00" -> "9:00 am a 7:00 pm"
export const formatTimeRange = (from, to) => `${formatTime(from)} a ${formatTime(to)}`

// "18:00" -> "6 pm", for hour marks; other minutes keep the full time.
export function formatHourShort(hhmm) {
  const [h, m] = hhmm.split(':').map(Number)
  return m ? formatTime(hhmm) : `${h % 12 || 12} ${h >= 12 ? 'pm' : 'am'}`
}

// "06:00" to "07:00" -> ["06:00", "06:30", "07:00"]
export function timeSlots(from, to, step = 30) {
  const slots = []
  for (let min = timeToMin(from); min <= timeToMin(to); min += step) slots.push(minToTime(min))
  return slots
}

const WEEKDAYS = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo']

// 1 -> "lunes", 7 -> "domingo", the same numbers the backend uses.
export const weekdayName = (weekday) => WEEKDAYS[weekday - 1]

// 3 -> "X": the initials used in Colombia, miércoles is X.
export const weekdayLetter = (weekday) => 'LMXJVSD'[weekday - 1]

// 3 -> "Mié", for narrow day buttons.
export const weekdayShort = (weekday) => ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'][weekday - 1]

// "2026-12-10" -> "jueves, 10 de diciembre"
export const formatDateLong = (iso) => longDate.format(calendarDate(iso))

export const formatDateTime = (timestamp) => dateTime.format(toMs(timestamp))

// "2026-12-22T01:49:00Z" -> "21 dic 2026"
export function formatShortDate(timestamp) {
  const parts = Object.fromEntries(shortDate.formatToParts(toMs(timestamp)).map(({ type, value }) => [type, value]))
  return `${parts.day} ${parts.month.replace('.', '')} ${parts.year}`
}

// "2026-12-22T01:49:00Z" -> "8:49 pm"
export const formatClockTime = (timestamp) => formatTime(clock.format(toMs(timestamp)))

// A moment, as the day it was in Bogotá: "21 de diciembre de 2026"
export const formatDate = (timestamp) => zonedFullDate.format(toMs(timestamp))

// "2027-01-08T15:00:00.000000Z" -> "2027-01-08", the day in Bogotá
export const dateOf = (timestamp) => calendarDay.format(toMs(timestamp))

// "2026-12-14" -> "lun"
export const formatWeekdayShort = (iso) => shortWeekday.format(calendarDate(iso)).replace('.', '')

export const dayOfMonth = (iso) => Number(iso.slice(8, 10))

// "2026-12-25" -> "viernes"
export const formatWeekdayLong = (iso) => longWeekday.format(calendarDate(iso))

// "2026-12-25" -> "viernes 25 de diciembre"
export const formatWeekdayDayMonth = (iso) => `${formatWeekdayLong(iso)} ${dayOfMonth(iso)} de ${formatMonthName(iso)}`

export function dayLabel(iso) {
  if (iso === todayISO()) return 'Hoy'
  if (iso === todayISO(1)) return 'Mañana'
  return formatWeekdayShort(iso)
}

export const splitDuration = (minutes) => ({ hours: Math.floor(minutes / 60), minutes: minutes % 60 })

// 90 -> "1 h 30 min"
export function formatDuration(total) {
  const { hours, minutes } = splitDuration(total)
  if (!hours) return `${minutes} min`
  return minutes ? `${hours} h ${minutes} min` : `${hours} h`
}
export const formatDurationSeconds = (seconds) => formatDuration(Math.round(seconds / 60))

// 272 -> "4:32"
export const formatCountdown = (seconds) => `${Math.floor(seconds / 60)}:${pad(seconds % 60)}`

const calendarShortDate = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', day: 'numeric', month: 'short', year: 'numeric' })
const dayMonth = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', day: 'numeric', month: 'short' })
const monthName = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', month: 'long' })
const monthYear = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', month: 'long', year: 'numeric' })

// "2026-12-10" -> "10 de dic de 2026"
export const formatDateShort = (iso) => calendarShortDate.format(calendarDate(iso)).replaceAll('.', '')

// "2026-12-10" -> "10 dic", with the year when it is not the current one
export function formatDayMonth(iso) {
  const day = dayMonth.format(calendarDate(iso)).replace(' de ', ' ').replaceAll('.', '')
  return Number(iso.slice(0, 4)) === currentYear() ? day : `${day} ${iso.slice(0, 4)}`
}

// "2026-12"
export const currentMonth = () => todayISO().slice(0, 7)

// "2026-12", 1 -> "2027-01"
export function shiftMonth(month, offset) {
  const [y, m] = month.split('-').map(Number)
  return new Date(Date.UTC(y, m - 1 + offset, 1)).toISOString().slice(0, 7)
}

// "2026-12" -> "diciembre de 2026"
export const formatMonth = (month) => monthYear.format(calendarDate(`${month}-01`))

// "2026-12" or "2026-12-25" -> "diciembre"
export const formatMonthName = (value) => monthName.format(calendarDate(`${value.slice(0, 7)}-01`))

const monthShort = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', month: 'short' })
const fullDate = new Intl.DateTimeFormat(LOCALE, { timeZone: 'UTC', day: 'numeric', month: 'long', year: 'numeric' })

// "2026-11" -> "nov."
export const formatMonthShort = (month) => `${monthShort.format(calendarDate(`${month}-01`)).replace('.', '')}.`

// "2027-01-02" -> "2 de enero de 2027"
export const formatFullDate = (iso) => fullDate.format(calendarDate(iso))

// "2026-02" -> 28
export function daysInMonth(month) {
  const [y, m] = month.split('-').map(Number)
  return new Date(Date.UTC(y, m, 0)).getUTCDate()
}

// Days of the month already lived on that day: all of them once the month has ended.
export const daysElapsed = (month, iso) => (iso.slice(0, 7) === month ? dayOfMonth(iso) : daysInMonth(month))

// "2026-12-16T16:31:00Z" -> "16 dic 2026 · 11:31 am", in Bogotá time
export function formatStamp(timestamp) {
  const ms = toMs(timestamp)
  const iso = calendarDay.format(ms)
  const day = dayMonth.format(calendarDate(iso)).replace(' de ', ' ').replaceAll('.', '')
  return `${day} ${iso.slice(0, 4)} · ${formatTime(clock.format(ms))}`
}

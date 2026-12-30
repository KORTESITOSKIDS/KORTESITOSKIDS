// Business hours (RQ-05): the week grouped to read, the hour lists of the panel and the special dates.
import { formatHourShort, formatTime, formatTimeRange, formatWeekdayDayMonth, timeSlots, timeToMin, todayISO, weekdayName } from '@/lib/dateTime'

const DAY_START = '06:00'
const DAY_END = '22:00'
// The web shows each special date from this many days before, like the backend.
const SPECIAL_DATES_AHEAD_DAYS = 30
const SLOTS = timeSlots(DAY_START, DAY_END)
const toOption = (value) => ({ value, label: formatTime(value) })
const capitalize = (text) => text.charAt(0).toUpperCase() + text.slice(1)
const joinNames = (names) => (names.length > 1 ? `${names.slice(0, -1).join(', ')} y ${names.at(-1)}` : names[0])

export const DEFAULT_HOURS = { opens_at: '09:00', closes_at: '19:00' }

// The last hour can't open: nothing could close after it.
export const OPEN_OPTIONS = SLOTS.slice(0, -1).map(toOption)

export const closeOptions = (opensAt) =>
  SLOTS.slice(1).map((value) => ({ ...toOption(value), disabled: Boolean(opensAt) && value <= opensAt }))

export const dayName = (weekday) => capitalize(weekdayName(weekday))

export const dayHours = (day) => (day.opens_at ? formatTimeRange(day.opens_at, day.closes_at) : 'Cerrado')

function daysLabel(first, last) {
  if (first === last) return dayName(first)
  const joiner = last - first === 1 ? ' y ' : ' a '
  return capitalize(`${weekdayName(first)}${joiner}${weekdayName(last)}`)
}

// Days in a row with the same hours share one line.
export function groupWeek(hours = []) {
  const groups = []
  for (const day of [...hours].sort((a, b) => a.weekday - b.weekday)) {
    const time = dayHours(day)
    const last = groups.at(-1)
    if (last && last.time === time && last.to === day.weekday - 1) last.to = day.weekday
    else groups.push({ from: day.weekday, to: day.weekday, time })
  }
  return groups.map(({ from, to, time }) => ({ days: daysLabel(from, to), time }))
}

// The seven days in order, ready to edit.
export const toWeek = (hours = []) =>
  [1, 2, 3, 4, 5, 6, 7].map((weekday) => {
    const day = hours.find((entry) => entry.weekday === weekday)
    return { weekday, opens_at: day?.opens_at ?? null, closes_at: day?.closes_at ?? null }
  })

// Where an hour falls on the 6:00 am to 10:00 pm board, as a percentage.
const boardOffset = (hhmm) => ((timeToMin(hhmm) - timeToMin(DAY_START)) / (timeToMin(DAY_END) - timeToMin(DAY_START))) * 100

export const BOARD_MARKS = ['06:00', '09:00', '12:00', '15:00', '18:00', '22:00'].map((time) => ({
  time,
  label: formatHourShort(time),
  offset: boardOffset(time),
}))

// The bar of an open day; a closed day has none.
export function hoursBar(day) {
  if (!day.opens_at) return null
  const left = boardOffset(day.opens_at)
  return { left: `${left}%`, width: `${boardOffset(day.closes_at) - left}%` }
}

// The week with one day's hours, also given to the days chosen to copy them.
export const withDayHours = (week, weekdays, hours) =>
  week.map((day) => (weekdays.includes(day.weekday) ? { weekday: day.weekday, ...hours } : day))

export function copyHint(weekday, chosen) {
  const target = `igual al ${weekdayName(weekday)}`
  if (!chosen.length) return `Toca los días que quieras dejar ${target}.`
  const names = [...chosen].sort((a, b) => a - b).map(weekdayName)
  return `${capitalize(joinNames(names))} ${names.length > 1 ? 'quedarán' : 'quedará'} ${target}.`
}

export function validateDayHours({ isOpen, opens_at, closes_at }) {
  return isOpen && closes_at <= opens_at ? { closes_at: ['La hora de cierre debe ser después de la de apertura.'] } : {}
}

// "hours.0.closes_at" from the backend is the closing hour of the sheet.
export function dayHoursErrors(fields = {}) {
  const found = {}
  for (const [key, messages] of Object.entries(fields)) {
    const field = key.match(/^hours\.\d+\.(opens_at|closes_at)$/)?.[1]
    if (field) found[field] ??= messages
  }
  return found
}

// Today still counts as upcoming; the ones that passed go newest first.
export function splitSpecialDates(dates = [], today = todayISO()) {
  const sorted = [...dates].sort((a, b) => a.date.localeCompare(b.date))
  return {
    upcoming: sorted.filter((day) => day.date >= today),
    past: sorted.filter((day) => day.date < today).reverse(),
  }
}

// The web's lines, from today to a month ahead: "Viernes 25 de diciembre", "Navidad" and "cerrado".
export function upcomingSpecialDates(dates = [], today = todayISO(), last = todayISO(SPECIAL_DATES_AHEAD_DAYS)) {
  return dates
    .filter((day) => day.date >= today && day.date <= last)
    .sort((a, b) => a.date.localeCompare(b.date))
    .map((day) => ({
      date: day.date,
      day: capitalize(formatWeekdayDayMonth(day.date)),
      reason: day.reason,
      time: day.opens_at ? formatTimeRange(day.opens_at, day.closes_at) : 'cerrado',
    }))
}

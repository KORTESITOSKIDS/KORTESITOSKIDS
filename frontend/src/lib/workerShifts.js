// Worker shifts (RQ-05): a worker's week, its texts and calendar, the hours each business day allows and the checks before saving.
import { formatHourShort, formatTime, formatTimeRange, minToTime, timeSlots, timeToMin, weekdayName } from '@/lib/dateTime'
import { DEFAULT_HOURS, dayHours } from '@/lib/businessHours'

export const MAX_SHIFTS_PER_DAY = 6

const toOption = (value) => ({ value, label: formatTime(value) })
const joinList = (items) => (items.length > 1 ? `${items.slice(0, -1).join(', ')} y ${items.at(-1)}` : items[0])
const byStart = (a, b) => a.starts_at.localeCompare(b.starts_at)

// The seven days in order, each with its shifts by the hour they start.
export const toShiftWeek = (shifts = []) =>
  [1, 2, 3, 4, 5, 6, 7].map((weekday) => {
    const own = shifts.filter((shift) => shift.weekday === weekday).sort(byStart)
    return { weekday, shifts: own, outside: own.some((shift) => shift.outside_hours) }
  })

export const shiftRanges = (day) => day.shifts.map((shift) => formatTimeRange(shift.starts_at, shift.ends_at))

export const dayShiftsLabel = (day) => (day.shifts.length ? joinList(shiftRanges(day)) : 'Libre')

// The calendar's whole hours: the business week, and any shift left outside it, so it shows complete.
export function calendarRange(week, businessWeek) {
  const open = businessWeek.filter((day) => day.opens_at)
  const shifts = week.flatMap((day) => day.shifts)
  const starts = [...open.map((day) => day.opens_at), ...shifts.map((shift) => shift.starts_at)].map(timeToMin)
  const ends = [...open.map((day) => day.closes_at), ...shifts.map((shift) => shift.ends_at)].map(timeToMin)
  if (!starts.length) return { from: timeToMin(DEFAULT_HOURS.opens_at), to: timeToMin(DEFAULT_HOURS.closes_at) }
  return { from: Math.floor(Math.min(...starts) / 60) * 60, to: Math.ceil(Math.max(...ends) / 60) * 60 }
}

export const calendarHours = (range) => (range.to - range.from) / 60

const share = (range, min) => ((min - range.from) / (range.to - range.from)) * 100
const span = (range, from, to) => ({ top: `${share(range, from)}%`, height: `${share(range, to) - share(range, from)}%` })

// One label per hour, down the side of the calendar.
export function calendarMarks(range) {
  const marks = []
  for (let min = range.from; min <= range.to; min += 60) marks.push({ key: min, label: formatHourShort(minToTime(min)), top: `${share(range, min)}%` })
  return marks
}

// One day of the calendar: where its closed hours and its shifts go; a shift under an hour only shows when it starts.
export function calendarDay(day, businessDay, range) {
  const opens = businessDay?.opens_at ? timeToMin(businessDay.opens_at) : null
  const closes = opens === null ? null : timeToMin(businessDay.closes_at)
  const closed =
    opens === null
      ? [{ key: 'day', label: 'Local cerrado', style: span(range, range.from, range.to) }]
      : [
          opens > range.from && { key: 'before', label: 'Cerrado', style: span(range, range.from, opens) },
          closes < range.to && { key: 'after', label: 'Cerrado', style: span(range, closes, range.to) },
        ].filter(Boolean)
  const blocks = day.shifts.map((shift, index) => {
    const start = timeToMin(shift.starts_at)
    const end = timeToMin(shift.ends_at)
    return {
      index,
      key: shift.starts_at,
      from: formatTime(shift.starts_at),
      to: formatTime(shift.ends_at),
      range: formatTimeRange(shift.starts_at, shift.ends_at),
      minutes: end - start,
      outside: Boolean(shift.outside_hours),
      style: span(range, start, end),
    }
  })
  return { closed, blocks, free: opens !== null && !blocks.length }
}

const daySlots = (businessDay) => (businessDay?.opens_at ? timeSlots(businessDay.opens_at, businessDay.closes_at) : [])

// Only the hours of the business that day; the last one can't start a shift.
export const startOptions = (businessDay) => daySlots(businessDay).slice(0, -1).map(toOption)

export const endOptions = (businessDay, startsAt) =>
  daySlots(businessDay).slice(1).map((value) => ({ ...toOption(value), disabled: Boolean(startsAt) && value <= startsAt }))

// A saved hour the business no longer allows stays visible, so it can be changed.
export const withCurrent = (options, value) =>
  !value || options.some((option) => option.value === value) ? options : [...options, { ...toOption(value), disabled: true }]

const covers = (businessDay, shift) =>
  Boolean(businessDay?.opens_at) && shift.starts_at >= businessDay.opens_at && shift.ends_at <= businessDay.closes_at

// A new shift starts half an hour after the last one and ends when the business closes; null when nothing fits.
export function nextShift(shifts, businessDay) {
  const lastEnd = shifts.reduce((latest, shift) => (shift.ends_at > latest ? shift.ends_at : latest), '')
  const startsAt = lastEnd ? minToTime(timeToMin(lastEnd) + 30) : businessDay.opens_at
  return startsAt < businessDay.closes_at ? { starts_at: startsAt, ends_at: businessDay.closes_at } : null
}

// The backend's checks, by shift and field ("1.ends_at"), with its same messages.
export function validateDayShifts(shifts, businessDay) {
  const name = weekdayName(businessDay.weekday)
  const errors = {}
  const sorted = shifts.map((shift, index) => ({ ...shift, index })).sort(byStart)

  sorted.forEach((shift, position) => {
    const previous = sorted[position - 1]
    if (shift.ends_at <= shift.starts_at) {
      errors[`${shift.index}.ends_at`] = [`Revisa el ${name}: cada franja debe terminar después de empezar.`]
    } else if (!covers(businessDay, shift)) {
      const field = shift.starts_at < businessDay.opens_at ? 'starts_at' : 'ends_at'
      errors[`${shift.index}.${field}`] = [`Revisa el ${name}: la franja queda fuera del horario del local.`]
    } else if (previous && shift.starts_at <= previous.ends_at) {
      errors[`${shift.index}.starts_at`] = [
        `Revisa el ${name}: las franjas no pueden cruzarse ni quedar pegadas. Si van seguidas, únelas en una sola.`,
      ]
    }
  })
  return errors
}

// The first day chosen to copy to whose business hours can't hold the shifts, as a message.
export function copyProblem(shifts, businessWeek, weekdays) {
  const day = businessWeek.find((entry) => weekdays.includes(entry.weekday) && shifts.some((shift) => !covers(entry, shift)))
  if (!day) return ''
  const name = weekdayName(day.weekday)
  return day.opens_at ? `El ${name} el local abre de ${dayHours(day)}: esas franjas no caben ese día.` : `El ${name} el local está cerrado.`
}

const toSaved = ({ weekday, starts_at, ends_at }) => ({ weekday, starts_at, ends_at })

// The whole week to save, the edited day first, so the backend's "shifts.0" is the sheet's first shift.
export function weekWithShifts(week, weekdays, shifts) {
  const edited = weekdays.flatMap((weekday) => [...shifts].sort(byStart).map((shift) => toSaved({ ...shift, weekday })))
  const rest = week.filter((day) => !weekdays.includes(day.weekday)).flatMap((day) => day.shifts.map(toSaved))
  return [...edited, ...rest]
}

// "shifts.1.ends_at" is the second shift of the sheet; the errors of other days only bring their message.
export function dayShiftErrors(fields = {}, shifts = []) {
  const order = shifts.map((shift, index) => ({ ...shift, index })).sort(byStart)
  const found = {}
  for (const [key, messages] of Object.entries(fields)) {
    const [, position, field] = key.match(/^shifts\.(\d+)\.(starts_at|ends_at|weekday)$/) ?? []
    const shift = order[Number(position)]
    if (shift) found[`${shift.index}.${field === 'ends_at' ? 'ends_at' : 'starts_at'}`] ??= messages
  }
  return found
}

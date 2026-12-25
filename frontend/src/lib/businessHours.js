// Business hours (RQ-05): the week grouped to read on the web.
import { formatTimeRange, weekdayName } from '@/lib/dateTime'

const capitalize = (text) => text.charAt(0).toUpperCase() + text.slice(1)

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

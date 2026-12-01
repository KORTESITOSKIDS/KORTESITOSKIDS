import { parseISO, toISO, todayISO } from './format'

// Start dates (ISO) of the current day, week (Monday) and month.
export function periodStarts(today = todayISO()) {
  const date = parseISO(today)
  const monday = new Date(date)
  monday.setDate(date.getDate() - ((date.getDay() + 6) % 7))
  return { day: today, week: toISO(monday), month: `${today.slice(0, 7)}-01` }
}

// Completed services per period. ISO dates compare correctly as strings.
export function countCompleted(appointments, today = todayISO()) {
  const starts = periodStarts(today)
  const done = appointments.filter((a) => a.status === 'completed' && a.date <= today)
  return {
    day: done.filter((a) => a.date === starts.day).length,
    week: done.filter((a) => a.date >= starts.week).length,
    month: done.filter((a) => a.date >= starts.month).length,
  }
}

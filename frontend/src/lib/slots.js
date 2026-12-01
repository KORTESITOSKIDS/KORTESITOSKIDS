import { minToTime, parseISO, timeToMin, todayISO } from './format'

const STEP_MIN = 30

/**
 * Free start times ("HH:MM") for one worker on one date.
 * A slot is valid only if the whole service fits before closing, does not
 * overlap any non-cancelled appointment and is not in the past.
 */
export function getAvailableSlots({ date, durationMin, schedule, appointments, now = new Date() }) {
  if (!schedule.days.includes(parseISO(date).getDay())) return []

  const open = timeToMin(schedule.start)
  const close = timeToMin(schedule.end)
  const isToday = date === todayISO()
  const nowMin = now.getHours() * 60 + now.getMinutes()

  const busy = appointments
    .filter((a) => a.date === date && a.status !== 'cancelled')
    .map((a) => ({ start: timeToMin(a.time), end: timeToMin(a.time) + a.durationMin }))

  const slots = []
  for (let start = open; start + durationMin <= close; start += STEP_MIN) {
    const end = start + durationMin
    if (isToday && start <= nowMin) continue
    if (busy.some((b) => start < b.end && end > b.start)) continue
    slots.push(minToTime(start))
  }
  return slots
}

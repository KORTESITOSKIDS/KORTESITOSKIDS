// Live state of each worker for the floor map, and the rule to assign a walk-in client.
// Pure functions: the real backend will apply the same rules.
import { formatTime, timeToMin } from '@/lib/format'

const UPCOMING_MIN = 30 // a booking this close marks the worker as "cita próxima"

export const minutesOfDay = (now = new Date()) => now.getHours() * 60 + now.getMinutes()

const byTime = (a, b) => a.time.localeCompare(b.time)

/**
 * kind: busy | soon | free | off
 * todays: today's appointments of every worker.
 */
export function workerStatus(worker, todays, now = new Date()) {
  const n = minutesOfDay(now)
  const mine = todays.filter((a) => a.workerId === worker.id)

  const current = mine.find((a) => a.status === 'in_progress')
  if (current) {
    const minutes = Math.max(0, Math.round((now.getTime() - current.startedAt) / 60000))
    return { kind: 'busy', label: `En servicio · ${minutes} min`, detail: current.serviceName }
  }

  const next = mine
    .filter((a) => a.status === 'confirmed' && timeToMin(a.time) + a.durationMin > n)
    .sort(byTime)[0]
  if (next && timeToMin(next.time) - n <= UPCOMING_MIN) {
    return { kind: 'soon', label: 'Cita próxima', detail: `${next.clientName}, ${formatTime(next.time)}` }
  }

  const { start, end } = worker.schedule
  if (n < timeToMin(start) || n >= timeToMin(end)) {
    return { kind: 'off', label: 'Fuera de turno', detail: `Turno ${formatTime(start)} a ${formatTime(end)}` }
  }
  return { kind: 'free', label: 'Libre', detail: next ? `Próxima cita ${formatTime(next.time)}` : worker.role }
}

// Can reception give this worker a client for this service right now?
export function canAssign(worker, service, todays, now = new Date()) {
  // Custom services (created by the admin for one client) are not tied to the catalog.
  if (!service.custom && !worker.serviceIds.includes(service.id)) return { ok: false, reason: 'No hace este servicio' }
  if (todays.some((a) => a.workerId === worker.id && a.status === 'in_progress')) {
    return { ok: false, reason: 'En servicio' }
  }
  const start = minutesOfDay(now)
  const end = start + service.durationMin
  if (start < timeToMin(worker.schedule.start) || end > timeToMin(worker.schedule.end)) {
    return { ok: false, reason: 'Fuera de su turno' }
  }
  // A booking that overlaps the new service blocks the worker.
  const clash = todays
    .filter((a) => a.workerId === worker.id && a.status === 'confirmed')
    .find((a) => timeToMin(a.time) < end && timeToMin(a.time) + a.durationMin > start)
  if (clash) return { ok: false, reason: `Tiene cita a las ${formatTime(clash.time)}` }
  return { ok: true, reason: 'Disponible' }
}

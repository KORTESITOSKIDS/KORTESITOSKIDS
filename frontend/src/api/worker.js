// Worker panel: own agenda, "Completado", walk-in registration and own stats.
import { countCompleted } from '../lib/periods'
import { minToTime, todayISO } from '../lib/format'
import { copy, db, nextId, persist, wait } from './db'

const byTime = (a, b) => a.time.localeCompare(b.time)

export async function getAgenda({ workerId, date }) {
  await wait()
  return copy(
    db()
      .appointments.filter((a) => a.workerId === workerId && a.date === date && a.status !== 'cancelled')
      .sort(byTime),
  )
}

export async function getWorkerServices(workerId) {
  await wait(100)
  const worker = db().workers.find((w) => w.id === workerId)
  if (!worker) return []
  return copy(db().services.filter((s) => s.active && worker.serviceIds.includes(s.id)))
}

export async function getWorkerStats(workerId) {
  await wait(100)
  return countCompleted(db().appointments.filter((a) => a.workerId === workerId))
}

// The booked client arrived: the worker starts the service (shows as busy on the floor map).
export async function startAppointment(id) {
  await wait()
  const appointment = db().appointments.find((a) => a.id === id)
  if (!appointment) throw new Error('No encontramos esa cita.')
  const busy = db().appointments.some(
    (a) => a.workerId === appointment.workerId && a.status === 'in_progress',
  )
  if (busy) throw new Error('Termina primero el servicio que tienes en curso.')
  appointment.status = 'in_progress'
  appointment.startedAt = Date.now()
  persist()
  return copy(appointment)
}

// Only the worker finishes a service: that replaces the paper ticket.
export async function completeAppointment(id) {
  await wait()
  const appointment = db().appointments.find((a) => a.id === id)
  if (!appointment) throw new Error('No encontramos esa cita.')
  appointment.status = 'completed'
  appointment.priceCharged = appointment.price // price snapshot at completion
  persist()
  return copy(appointment)
}

// Replaces the paper ticket: a client served without a booking.
export async function registerWalkIn({ workerId, serviceId }) {
  await wait()
  const service = db().services.find((s) => s.id === serviceId)
  if (!service) throw new Error('Elige un servicio.')
  const now = new Date()
  const appointment = {
    id: nextId('appointment'),
    date: todayISO(),
    time: minToTime(now.getHours() * 60 + now.getMinutes()),
    workerId,
    serviceId,
    serviceName: service.name,
    durationMin: service.durationMin,
    price: service.price,
    priceCharged: service.price,
    clientName: 'Cliente sin cita',
    clientPhone: '',
    status: 'completed',
    source: 'walk_in',
  }
  db().appointments.push(appointment)
  persist()
  return copy(appointment)
}

// Booking: free slots and appointment creation (guests book with name, WhatsApp and email).
// The real API will also send the confirmation by WhatsApp and by email.
import { getAvailableSlots } from '../lib/slots'
import { copy, db, nextId, persist, wait } from './db'

export async function getSlots({ workerId, serviceId, date }) {
  await wait(150)
  const worker = db().workers.find((w) => w.id === workerId)
  const service = db().services.find((s) => s.id === serviceId)
  if (!worker || !service) return []
  const appointments = db().appointments.filter((a) => a.workerId === workerId)
  return getAvailableSlots({
    date,
    durationMin: service.durationMin,
    schedule: worker.schedule,
    appointments,
  })
}

export async function createAppointment({ workerId, serviceId, date, time, clientName, clientPhone, clientEmail }) {
  await wait(300)
  const free = await getSlots({ workerId, serviceId, date })
  if (!free.includes(time)) {
    throw new Error('Ese horario ya no está disponible. Elige otro.')
  }
  const service = db().services.find((s) => s.id === serviceId)
  const appointment = {
    id: nextId('appointment'),
    date,
    time,
    workerId,
    serviceId,
    serviceName: service.name,
    durationMin: service.durationMin,
    price: service.price,
    priceCharged: null,
    clientName,
    clientPhone,
    clientEmail,
    status: 'confirmed',
    source: 'web',
  }
  db().appointments.push(appointment)
  persist()
  const worker = db().workers.find((w) => w.id === workerId)
  return copy({ ...appointment, workerName: worker.name })
}

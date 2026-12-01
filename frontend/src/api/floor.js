// Floor map: layout of the shop, live status per worker and walk-in assignment from reception.
import { minToTime, todayISO } from '../lib/format'
import { canAssign, minutesOfDay, workerStatus } from '../lib/floor'
import { copy, db, nextId, persist, wait } from './db'

const todays = () => db().appointments.filter((a) => a.date === todayISO())

// Workers added after the layout was drawn get the first free spot.
function withStations(layout, workers) {
  const spots = []
  for (let y = 30; y < 330; y += 160) for (let x = 30; x < 600; x += 260) spots.push({ x, y })
  const stations = layout.stations.filter((s) => workers.some((w) => w.id === s.workerId))
  for (const w of workers) {
    if (stations.some((s) => s.workerId === w.id)) continue
    const free = spots.find((p) => !stations.some((s) => s.x === p.x && s.y === p.y)) ?? { x: 30, y: 30 }
    stations.push({ workerId: w.id, ...free })
  }
  return { ...layout, stations }
}

export async function getFloor() {
  await wait(100)
  const { floor, workers, services } = db()
  const active = workers.filter((w) => w.active)
  const list = todays()
  return copy({
    layout: withStations(floor, active),
    workers: active.map((w) => ({ ...w, status: workerStatus(w, list) })),
    services: services.filter((s) => s.active),
    todays: list,
  })
}

export async function saveFloorLayout(layout) {
  await wait()
  db().floor = copy(layout)
  persist()
}

// Admin-only: a one-off service for one client (e.g. "Corte de puntas"). Not added to the catalog.
function customService({ name, price, durationMin }) {
  if (!name?.trim()) throw new Error('Escribe el nombre del servicio personalizado.')
  if (!(Number(price) > 0)) throw new Error('El precio del servicio personalizado debe ser mayor que cero.')
  if (!(Number(durationMin) > 0)) throw new Error('Elige la duración del servicio personalizado.')
  return { id: null, custom: true, name: name.trim(), price: Number(price), durationMin: Number(durationMin) }
}

// Reception assigns a client who arrived without a booking. Only the worker can finish it.
// Pass serviceId for a catalog service, or custom = { name, price, durationMin }.
export async function assignClient({ workerId, serviceId, custom, clientName, clientPhone }) {
  await wait()
  const worker = db().workers.find((w) => w.id === workerId)
  const service = custom ? customService(custom) : db().services.find((s) => s.id === serviceId)
  if (!worker || !service) throw new Error('Elige el servicio y quién lo atiende.')
  const check = canAssign(worker, service, todays())
  if (!check.ok) throw new Error(`${worker.name} no está disponible: ${check.reason.toLowerCase()}.`)

  const now = new Date()
  const appointment = {
    id: nextId('appointment'),
    date: todayISO(),
    time: minToTime(minutesOfDay(now)),
    workerId,
    serviceId: service.id,
    custom: Boolean(service.custom),
    serviceName: service.name,
    durationMin: service.durationMin,
    price: service.price,
    priceCharged: null,
    clientName: clientName?.trim() || 'Cliente sin cita',
    clientPhone: (clientPhone ?? '').replace(/\D/g, ''),
    clientEmail: '',
    status: 'in_progress',
    source: 'walk_in',
    startedAt: now.getTime(),
  }
  db().appointments.push(appointment)
  persist()
  return copy({ ...appointment, workerName: worker.name })
}

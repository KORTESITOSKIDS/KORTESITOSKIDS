// Admin panel: categories, services, workers and the per-worker summary.
import { countCompleted } from '../lib/periods'
import { ratingSummary } from '../lib/ratings'
import { todayISO } from '../lib/format'
import { copy, db, nextId, persist, wait } from './db'

const required = (value, message) => {
  if (value === undefined || value === null || String(value).trim() === '') throw new Error(message)
}

// ---------- Categories ----------
export async function listCategories() {
  await wait(100)
  return copy([...db().categories].sort((a, b) => a.sort - b.sort))
}

export async function saveCategory({ id, name, image = null, active = true }) {
  await wait()
  required(name, 'Escribe el nombre de la categoría.')
  const list = db().categories
  const data = { name: name.trim(), image, active }
  if (id) Object.assign(list.find((c) => c.id === id), data)
  else list.push({ id: nextId('category'), sort: list.length + 1, ...data })
  persist()
}

// Services of a deleted category are kept, without category.
export async function deleteCategory(id) {
  await wait()
  db().categories = db().categories.filter((c) => c.id !== id)
  db().services.forEach((s) => {
    if (s.categoryId === id) s.categoryId = null
  })
  persist()
}

// ---------- Services ----------
export async function listServices() {
  await wait(100)
  return copy(db().services)
}

export async function saveService({ id, name, categoryId, price, durationMin, image = null, active, workerIds }) {
  await wait()
  required(name, 'Escribe el nombre del servicio.')
  if (!(Number(price) > 0)) throw new Error('El precio debe ser mayor que cero.')
  const data = {
    name: name.trim(),
    categoryId: categoryId || null,
    price: Number(price),
    durationMin: Number(durationMin),
    image,
    active,
  }
  let serviceId = id
  if (id) {
    Object.assign(db().services.find((s) => s.id === id), data)
  } else {
    serviceId = nextId('service')
    db().services.push({ id: serviceId, ...data })
  }
  // Which workers do this service is stored on each worker.
  db().workers.forEach((w) => {
    const has = w.serviceIds.includes(serviceId)
    const should = workerIds.includes(w.id)
    if (should && !has) w.serviceIds.push(serviceId)
    if (!should && has) w.serviceIds = w.serviceIds.filter((sid) => sid !== serviceId)
  })
  persist()
}

// ---------- Workers ----------
export async function listWorkers() {
  await wait(100)
  return copy(db().workers.map((w) => ({ ...w, rating: ratingSummary(db().ratings, w.id) })))
}

export async function saveWorker({ id, name, role, bio = '', photo = null, serviceIds, start, end, active }) {
  await wait()
  required(name, 'Escribe el nombre del trabajador.')
  required(role, 'Escribe el tipo de trabajador.')
  if (start >= end) throw new Error('La hora de salida debe ser después de la hora de entrada.')
  const data = {
    name: name.trim(),
    role: role.trim(),
    bio: bio.trim().slice(0, 160),
    photo,
    serviceIds: [...serviceIds],
    schedule: { days: [0, 1, 2, 3, 4, 5, 6], start, end },
    active,
  }
  if (id) Object.assign(db().workers.find((w) => w.id === id), data)
  else db().workers.push({ id: nextId('worker'), ...data })
  persist()
}

// ---------- Summary ----------
export async function getSummary() {
  await wait()
  const { appointments, workers } = db()
  const today = todayISO()
  const todays = appointments.filter((a) => a.date === today)
  const workerName = (id) => workers.find((w) => w.id === id)?.name ?? ''
  return copy({
    // Replaces the paper tickets: every service completed today, newest first.
    servicesToday: todays
      .filter((a) => a.status === 'completed')
      .sort((a, b) => b.time.localeCompare(a.time))
      .map((a) => ({ ...a, workerName: workerName(a.workerId) })),
    completedToday: todays.filter((a) => a.status === 'completed').length,
    pendingToday: todays.filter((a) => a.status === 'confirmed').length,
    activeWorkers: workers.filter((w) => w.active).length,
    workers: workers.map((w) => ({
      id: w.id,
      name: w.name,
      role: w.role,
      ...countCompleted(appointments.filter((a) => a.workerId === w.id), today),
    })),
  })
}

// ---------- Clients ----------
// Clients don't register: the list is built from bookings, grouped by WhatsApp number.
// Walk-ins without a phone are not clients in this list.
export async function listClients() {
  await wait()
  const { appointments, workers } = db()
  const today = todayISO()
  const workerName = (id) => workers.find((w) => w.id === id)?.name ?? ''
  const byPhone = new Map()

  for (const a of appointments) {
    const phone = (a.clientPhone || '').replace(/\D/g, '')
    if (!phone) continue
    if (!byPhone.has(phone)) byPhone.set(phone, { phone, appointments: [] })
    byPhone.get(phone).appointments.push({ ...a, workerName: workerName(a.workerId) })
  }

  const clients = [...byPhone.values()].map((c) => {
    const list = c.appointments.sort((x, y) => (y.date + y.time).localeCompare(x.date + x.time)) // newest first
    const done = list.filter((a) => a.status === 'completed')
    const upcoming = list.filter((a) => a.status === 'confirmed' && a.date >= today)
    return {
      phone: c.phone,
      name: list[0].clientName, // most recent name used
      email: list.find((a) => a.clientEmail)?.clientEmail ?? '',
      visits: done.length,
      lastVisit: done[0]?.date ?? null,
      nextAppointment: upcoming.at(-1) ?? null, // soonest upcoming
      lastActivity: list[0].date,
      appointments: list,
    }
  })
  return copy(clients.sort((x, y) => y.lastActivity.localeCompare(x.lastActivity) || x.name.localeCompare(y.name)))
}

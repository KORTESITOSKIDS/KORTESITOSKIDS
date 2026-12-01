// In-memory "database" for the prototype. It is seeded from src/data/*.json
// and persisted in localStorage so the demo keeps its state across reloads.
// Disposable: the real backend replaces this whole file.
import appointmentsSeed from '../data/appointments.json'
import business from '../data/business.json'
import categories from '../data/categories.json'
import floor from '../data/floor.json'
import ratings from '../data/ratings.json'
import services from '../data/services.json'
import testimonials from '../data/testimonials.json'
import workers from '../data/workers.json'
import { todayISO } from '../lib/format'

const STORAGE_KEY = 'kk-demo-db-v8' // bump when the seed JSON changes
const clone = (value) => JSON.parse(JSON.stringify(value))

function seed() {
  const serviceById = Object.fromEntries(services.map((s) => [s.id, s]))
  const appointments = appointmentsSeed.map((a, index) => {
    const service = serviceById[a.serviceId]
    return {
      id: index + 1,
      date: todayISO(a.dayOffset),
      time: a.time,
      workerId: a.workerId,
      serviceId: a.serviceId,
      serviceName: service.name,
      durationMin: service.durationMin,
      price: service.price,
      priceCharged: a.status === 'completed' ? service.price : null,
      clientName: a.clientName,
      clientPhone: a.clientPhone,
      clientEmail: a.clientEmail ?? '',
      status: a.status,
      source: a.source,
    }
  })
  return {
    seededOn: todayISO(),
    business: clone(business),
    categories: clone(categories),
    services: clone(services),
    workers: clone(workers),
    floor: clone(floor),
    ratings: ratings.map(({ dayOffset, ...r }) => ({ ...r, date: todayISO(dayOffset) })),
    appointments,
    testimonials: clone(testimonials),
    nextId: { service: 100, category: 100, worker: 100, appointment: 1000 },
  }
}

function load() {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY))
    // Seed dates are relative to "today": reseed on a new day so the agenda is never stale.
    if (saved?.seededOn === todayISO()) return saved
  } catch {
    // Corrupted or unavailable storage: fall back to the seed.
  }
  return seed()
}

let state = load()

export const db = () => state

export function persist() {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state))
  } catch {
    // Storage may be full or blocked; the demo still works in memory.
  }
}

export function resetDemo() {
  state = seed()
  persist()
}

// Another tab changed the demo data (e.g. a worker tapped "Completado"): reload it.
// The real app will get this from the server instead.
export function onExternalChange(callback) {
  const handler = (event) => {
    if (event.key !== STORAGE_KEY || !event.newValue) return
    state = JSON.parse(event.newValue)
    callback()
  }
  window.addEventListener('storage', handler)
  return () => window.removeEventListener('storage', handler)
}

export const nextId = (kind) => state.nextId[kind]++
export const wait = (ms = 200) => new Promise((resolve) => setTimeout(resolve, ms))
export const copy = clone

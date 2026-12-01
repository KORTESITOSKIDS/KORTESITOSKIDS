// Public catalog: business info, categories, services and workers.
// Each function mimics a server response: async and returns plain data.
import { ratingSummary } from '../lib/ratings'
import { copy, db, wait } from './db'

export async function getBusiness() {
  await wait()
  return copy(db().business)
}

// Synchronous read for small UI helpers (e.g. a link inside a chat bubble).
export const getBusinessSync = () => copy(db().business)

export async function getTestimonials() {
  await wait()
  return copy(db().testimonials.filter((t) => t.visible))
}

// Only categories that have at least one active service are public.
export async function getCategories() {
  await wait()
  const { categories, services } = db()
  const used = new Set(services.filter((s) => s.active).map((s) => s.categoryId))
  return copy(
    categories
      .filter((c) => c.active && used.has(c.id))
      .sort((a, b) => a.sort - b.sort),
  )
}

// categoryId omitted -> all active services, with or without category.
export async function getServices({ categoryId } = {}) {
  await wait()
  const list = db().services.filter((s) => s.active)
  return copy(categoryId ? list.filter((s) => s.categoryId === categoryId) : list)
}

// Public view of a worker: profile and rating summary.
const withRating = (w) => ({ ...w, rating: ratingSummary(db().ratings, w.id) })

// serviceId omitted -> all active workers; otherwise only those who do it.
export async function getWorkers({ serviceId } = {}) {
  await wait()
  const list = db().workers.filter((w) => w.active)
  return copy((serviceId ? list.filter((w) => w.serviceIds.includes(serviceId)) : list).map(withRating))
}

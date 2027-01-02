import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as bookingService from '@/services/bookingService'
import { toCatalogService } from '@/stores/service'

// The step the flow goes back to when the server turns down that choice.
const STEP_OF = { service: 1, worker: 2, starts_at: 3 }

const emptyDraft = () => ({ name: '', email: '', phone_country_id: null, phone: '', terms: false })

const toWorker = ({ worker_type, ...worker }) => ({ ...worker, role: worker_type.name })
const toDay = ({ special_reason, ...day }) => ({ ...day, specialReason: special_reason })
const toSlot = ({ starts_at, ends_at, state, hold_expires_at }) => ({
  startsAt: starts_at, endsAt: ends_at, state, holdExpiresAt: hold_expires_at,
})
const toAppointment = ({ service, worker, starts_at, price, client_name, reminder_at }) => ({
  serviceName: service.name, workerName: worker.name, startsAt: starts_at, price, clientName: client_name, reminderAt: reminder_at,
})

// One list of the flow with its loading and error; an older answer never replaces a newer one.
function useList(query, select) {
  const items = ref(null)
  const loading = ref(false)
  const error = ref('')
  let request = 0

  async function load(...args) {
    const current = ++request
    loading.value = true
    error.value = ''
    try {
      const { data } = await query(...args)
      if (current === request) items.value = select(data)
    } catch (cause) {
      if (current === request) error.value = cause.message
    } finally {
      if (current === request) loading.value = false
    }
    return current === request && !error.value
  }

  function clear() {
    request += 1
    items.value = null
    loading.value = false
    error.value = ''
  }

  return { items, loading, error, load, clear }
}

// 1 service, 2 worker, 3 day and time, 4 client data, 5 confirmation.
export const useBookingStore = defineStore('booking', () => {
  const step = ref(1)
  const service = ref(null)
  const worker = ref(null)
  const date = ref(null)
  const slot = ref(null)
  const draft = ref(emptyDraft())
  const result = ref(null)

  const services = useList(bookingService.getBookingServices, (data) => data.map(toCatalogService))
  const workers = useList(bookingService.getBookingWorkers, (data) => data.map(toWorker))
  const days = useList(bookingService.getBookingDays, (data) => data.map(toDay))
  const slots = useList(bookingService.getBookingSlots, (data) => data.slots.map(toSlot))

  let choice = 0
  let releasing = null

  function reset() {
    choice += 1
    step.value = 1
    service.value = worker.value = date.value = slot.value = result.value = null
    draft.value = emptyDraft()
    for (const list of [services, workers, days, slots]) list.clear()
  }

  async function releaseQuietly() {
    try {
      await bookingService.releaseHold()
    } catch {
      // The hold ends on its own when its 10 minutes pass.
    }
  }

  async function release() {
    slot.value = null
    releasing = releaseQuietly()
    await releasing
  }

  // Every visit starts from zero and lets go of the last hold; true if the link's service can't be booked.
  async function start(slug = null) {
    reset()
    if (slug) step.value = 2
    const [, missing] = await Promise.all([release(), slug ? openService(slug) : false])
    return missing
  }

  // A service's link opens at the worker step; if the client already went back, the answer changes nothing.
  async function openService(slug) {
    const current = choice
    await loadServices()
    if (current !== choice) return false
    service.value = services.items.value?.find((item) => item.slug === slug) ?? null
    if (!service.value) step.value = 1
    return !service.value && !services.error.value
  }

  async function leave() {
    choice += 1
    if (slot.value) await release()
  }

  async function loadServices() {
    if (!(await services.load())) return
    if (service.value && !services.items.value.some(({ slug }) => slug === service.value.slug)) service.value = null
  }

  async function loadWorkers() {
    if (!(await workers.load(service.value.slug))) return
    if (worker.value && !workers.items.value.some(({ id }) => id === worker.value.id)) worker.value = null
  }

  // Keeps the chosen day while it still has times; otherwise the first one that does.
  async function loadDays() {
    if (!(await days.load(service.value.slug, worker.value.id))) return
    const open = days.items.value.filter((day) => !day.reason)
    if (open.some((day) => day.date === date.value)) return
    date.value = open[0]?.date ?? null
    slots.clear()
  }

  const loadSlots = () => (date.value ? slots.load(service.value.slug, worker.value.id, date.value) : slots.clear())

  // Another service or worker makes the later lists belong to someone else.
  function pickService(picked) {
    choice += 1
    if (picked.slug !== service.value?.slug) {
      worker.value = date.value = null
      for (const list of [workers, days, slots]) list.clear()
    }
    service.value = picked
    step.value = 2
  }

  function pickWorker(picked) {
    choice += 1
    if (picked.id !== worker.value?.id) {
      date.value = null
      for (const list of [days, slots]) list.clear()
    }
    worker.value = picked
    step.value = 3
  }

  // A day without times only shows why, so there is nothing to ask for.
  async function pickDate(day) {
    if (day.date === date.value) return
    date.value = day.date
    slots.clear()
    if (!day.reason) await loadSlots()
  }

  // Waits for a pending release, so it can't wipe the new hold; a late answer is let go.
  async function hold(startsAt) {
    const current = ++choice
    await releasing
    try {
      const { data, message } = await bookingService.holdSlot({
        service: service.value.slug, worker: worker.value.id, starts_at: startsAt,
      })
      if (current !== choice) return await release()
      slot.value = toSlot({ ...data, state: 'held' })
      step.value = 4
      return message
    } catch (cause) {
      if (current === choice) throw cause
      return null
    }
  }

  async function confirm() {
    const { data, message } = await bookingService.confirmAppointment(draft.value)
    choice += 1
    result.value = toAppointment(data)
    slot.value = null
    step.value = 5
    return message
  }

  // Back to the first step the server turned down, keeping the other choices and the client's data.
  function recover(cause) {
    const steps = Object.keys(cause.fields ?? {}).map((field) => STEP_OF[field]).filter(Boolean)
    if (cause.status === 409) steps.push(3)
    if (!steps.length) return null
    choice += 1
    slot.value = null
    step.value = Math.min(...steps)
    return step.value
  }

  async function back() {
    if (step.value < 2 || step.value > 4) return
    choice += 1
    step.value -= 1
    if (step.value === 3) await release()
  }

  return {
    step, service, worker, date, slot, draft, result,
    services: services.items, servicesLoading: services.loading, servicesError: services.error,
    workers: workers.items, workersLoading: workers.loading, workersError: workers.error,
    days: days.items, daysLoading: days.loading, daysError: days.error,
    slots: slots.items, slotsLoading: slots.loading, slotsError: slots.error,
    start, leave, loadServices, loadWorkers, loadDays, loadSlots,
    pickService, pickWorker, pickDate, hold, confirm, recover, back,
  }
})

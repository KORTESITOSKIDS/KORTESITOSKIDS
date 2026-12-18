import { defineStore } from 'pinia'
import { createAppointment } from '@/services/bookingService'

const initial = () => ({ step: 1, service: null, worker: null, date: null, time: null, result: null })

// Booking flow state: 1 service, 2 worker, 3 date and time, 4 client data, 5 confirmation.
export const useBookingStore = defineStore('booking', {
  state: initial,
  actions: {
    reset() {
      Object.assign(this, initial())
    },
    pickService(service) {
      Object.assign(this, { service, worker: null, date: null, time: null, step: 2 })
    },
    pickWorker(worker) {
      Object.assign(this, { worker, date: null, time: null, step: 3 })
    },
    pickSlot(date, time) {
      Object.assign(this, { date, time, step: 4 })
    },
    back() {
      if (this.step > 1 && this.step < 5) this.step -= 1
    },
    async confirm({ clientName, clientPhone, clientEmail }) {
      this.result = await createAppointment({
        workerId: this.worker.id,
        serviceSlug: this.service.slug,
        date: this.date,
        time: this.time,
        clientName,
        clientPhone,
        clientEmail,
      })
      this.step = 5
    },
  },
})

import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as businessService from '@/services/businessService'

// Another admin changed or removed it, or the day passed: the screen needs the current data.
export const isStaleChange = (cause) => [404, 409].includes(cause?.status) || (cause?.status === 422 && !cause.fields)

const byDate = (a, b) => a.date.localeCompare(b.date)

export const useBusinessStore = defineStore('business', () => {
  const business = ref(null)
  const hidden = ref(false)
  const loading = ref(false)
  const error = ref('')
  const editable = ref(null)
  const editLoading = ref(false)
  const editError = ref('')
  const testimonials = ref([])
  let request = null
  let editRequest = null
  let localChanges = 0

  async function fetchBusiness() {
    loading.value = true
    error.value = ''
    try {
      const { data } = await businessService.getBusiness()
      business.value = data
    } catch (cause) {
      // 404: the admin hid the business information from the public.
      if (cause.status === 404) hidden.value = true
      else error.value = cause.message
    } finally {
      loading.value = false
      request = null
    }
  }

  async function load() {
    if (business.value || hidden.value) return

    request ??= fetchBusiness()
    await request
  }

  async function fetchEditable() {
    editLoading.value = true
    editError.value = ''
    try {
      const { data } = await businessService.getManagedBusiness()
      editable.value = data
    } catch (cause) {
      editError.value = cause.message
    } finally {
      editLoading.value = false
      editRequest = null
    }
  }

  // Asked once per session, like the public data; save() keeps it up to date.
  async function loadEditable() {
    if (editable.value) return

    editRequest ??= fetchEditable()
    await editRequest
  }

  // Asks again keeping the screen; an answer older than a local change is dropped.
  async function refreshEditable() {
    const before = localChanges
    try {
      const { data } = await businessService.getManagedBusiness()
      if (before === localChanges) editable.value = data
    } catch {
      // Keeps what is on screen; the next save warns again.
    }
  }

  // Placeholder until RQ-19 brings the Google reviews.
  async function loadTestimonials() {
    testimonials.value = await businessService.getTestimonials()
  }

  async function save(payload) {
    const { data, message } = await businessService.updateBusiness(payload)
    localChanges += 1
    editable.value = data
    business.value = data.is_visible ? data : null
    hidden.value = !data.is_visible
    return message
  }

  // RQ-05: after a schedule change the web asks for its own data again, so it never shows what only the panel sees.
  async function changeSchedule(send, apply) {
    try {
      const { data, message } = await send()
      localChanges += 1
      apply(data)
      business.value = null
      hidden.value = false
      return message
    } catch (cause) {
      if (isStaleChange(cause)) await refreshEditable()
      throw cause
    }
  }

  function putSpecialDate(day) {
    const others = editable.value.special_dates.filter((entry) => entry.id !== day.id)
    editable.value.special_dates = [...others, day].sort(byDate)
  }

  const saveHours = (hours, expectedUpdatedAt) =>
    changeSchedule(() => businessService.saveHours(hours, expectedUpdatedAt), (data) => (editable.value = data))

  const saveSpecialDate = (day, current = null) =>
    changeSchedule(
      () => (current ? businessService.updateSpecialDate(current.id, day, current.updated_at) : businessService.createSpecialDate(day)),
      putSpecialDate,
    )

  const removeSpecialDate = (id) =>
    changeSchedule(
      () => businessService.deleteSpecialDate(id),
      () => (editable.value.special_dates = editable.value.special_dates.filter((entry) => entry.id !== id)),
    )

  return {
    business, hidden, loading, error, editable, editLoading, editError, testimonials,
    load, loadEditable, loadTestimonials, save, saveHours, saveSpecialDate, removeSpecialDate,
  }
})

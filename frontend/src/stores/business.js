import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as businessService from '@/services/businessService'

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

  // Placeholder until RQ-19 brings the Google reviews.
  async function loadTestimonials() {
    testimonials.value = await businessService.getTestimonials()
  }

  async function save(payload) {
    const { data, message } = await businessService.updateBusiness(payload)
    editable.value = data
    business.value = data.is_visible ? data : null
    hidden.value = !data.is_visible
    return message
  }

  return {
    business, hidden, loading, error, editable, editLoading, editError, testimonials,
    load, loadEditable, loadTestimonials, save,
  }
})

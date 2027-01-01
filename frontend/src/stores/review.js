import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as reviewService from '@/services/reviewService'

// Google's rating and reviews, kept only in memory while the tab is open: one call per visit.
export const useReviewStore = defineStore('review', () => {
  const place = ref(null)
  const loading = ref(false)
  const error = ref('')
  let request = null

  async function fetchReviews() {
    loading.value = true
    error.value = ''
    try {
      const { data } = await reviewService.getReviews()
      place.value = data
    } catch (cause) {
      error.value = cause.message
    } finally {
      loading.value = false
      request = null
    }
  }

  async function load() {
    if (place.value) return

    request ??= fetchReviews()
    await request
  }

  // The admin changed the Place ID or the visibility: the next visit to the section asks again.
  function forget() {
    place.value = null
    error.value = ''
  }

  return { place, loading, error, load, forget }
})

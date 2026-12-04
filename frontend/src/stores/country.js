import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as countryService from '@/services/countryService'

const DEFAULT_ISO_CODE = 'CO'

export const useCountryStore = defineStore('country', () => {
  const countries = ref([])
  const loading = ref(false)
  const error = ref('')
  const defaultCountry = computed(
    () => countries.value.find((country) => country.iso_code === DEFAULT_ISO_CODE) ?? countries.value[0] ?? null,
  )

  async function load() {
    if (countries.value.length || loading.value) return

    loading.value = true
    error.value = ''
    try {
      const { data } = await countryService.getCountries()
      countries.value = data
    } catch (cause) {
      error.value = cause.message
    } finally {
      loading.value = false
    }
  }

  return { countries, loading, error, defaultCountry, load }
})

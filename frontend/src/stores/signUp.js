import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as authService from '@/services/authService'
import { useSessionStore } from '@/stores/session'

const FIELD_STEPS = { email: 1, password: 1, password_confirmation: 1, name: 2, phone_country_id: 2, phone: 2 }

const emptyDraft = () => ({
  email: '',
  password: '',
  password_confirmation: '',
  name: '',
  phone_country_id: null,
  phone: '',
  terms: false,
})

const normalizeEmail = (email) => email.trim().toLowerCase()

// The draft lives only in memory: it is never saved in the browser.
export const useSignUpStore = defineStore('signUp', () => {
  const draft = ref(emptyDraft())
  const errors = ref({})
  const checkedEmail = ref('')

  const reachedStep = computed(() => {
    if (!checkedEmail.value || checkedEmail.value !== normalizeEmail(draft.value.email)) return 1
    if (!draft.value.name.trim() || !draft.value.phone) return 2
    return 3
  })

  const errorStep = computed(() => Math.min(3, ...Object.keys(errors.value).map((field) => FIELD_STEPS[field] ?? 3)))

  function setErrors(fields) {
    errors.value = fields ?? {}
    if (errors.value.email) checkedEmail.value = ''
  }

  function addErrors(fields) {
    errors.value = { ...errors.value, ...fields }
  }

  function clearErrors(...fields) {
    fields.forEach((field) => delete errors.value[field])
  }

  // Skips the request when this email was already confirmed as available.
  async function checkEmail() {
    const email = normalizeEmail(draft.value.email)
    if (email === checkedEmail.value) return

    try {
      await authService.checkEmail(email)
      checkedEmail.value = email
    } catch (error) {
      setErrors(error.fields)
      throw error
    }
  }

  async function submit() {
    try {
      return await useSessionStore().register({ ...draft.value, email: normalizeEmail(draft.value.email) })
    } catch (error) {
      setErrors(error.fields)
      throw error
    }
  }

  function reset() {
    draft.value = emptyDraft()
    errors.value = {}
    checkedEmail.value = ''
  }

  return { draft, errors, reachedStep, errorStep, addErrors, clearErrors, checkEmail, submit, reset }
})

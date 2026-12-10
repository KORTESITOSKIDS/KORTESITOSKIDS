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
  const google = ref(null)

  const email = computed(() => google.value?.email ?? normalizeEmail(draft.value.email))

  const reachedStep = computed(() => {
    const methodDone = google.value || (checkedEmail.value && checkedEmail.value === normalizeEmail(draft.value.email))
    if (!methodDone) return 1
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

  // Choosing the email path drops a previous Google identity.
  async function checkEmail() {
    google.value = null
    const normalized = normalizeEmail(draft.value.email)
    if (normalized === checkedEmail.value) return

    try {
      await authService.checkEmail(normalized)
      checkedEmail.value = normalized
    } catch (error) {
      setErrors(error.fields)
      throw error
    }
  }

  async function startWithGoogle(credential) {
    const { data } = await authService.startGoogleRegistration(credential)
    google.value = data.registration
    if (!draft.value.name.trim()) draft.value.name = data.registration.name
  }

  async function submit() {
    const session = useSessionStore()
    try {
      if (!google.value) return await session.register({ ...draft.value, email: email.value })

      const { name, phone_country_id, phone, terms } = draft.value
      return await session.registerWithGoogle({ name, phone_country_id, phone, terms })
    } catch (error) {
      // 404: the Google identity expired on the server, so step 1 starts again.
      if (google.value && error.status === 404) google.value = null
      setErrors(error.fields)
      throw error
    }
  }

  function reset() {
    draft.value = emptyDraft()
    errors.value = {}
    checkedEmail.value = ''
    google.value = null
  }

  return {
    draft,
    errors,
    google,
    email,
    reachedStep,
    errorStep,
    addErrors,
    clearErrors,
    checkEmail,
    startWithGoogle,
    submit,
    reset,
  }
})

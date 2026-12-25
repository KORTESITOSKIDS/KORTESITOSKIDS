import { ref } from 'vue'

export function useCachedQuery(request, {
  initialValue = () => [],
  select = (response) => response.data,
  errorMessage = (cause) => cause.message,
} = {}) {
  const data = ref(initialValue())
  const loaded = ref(false)
  const loading = ref(false)
  const error = ref('')
  let pending = null
  let validation = null

  function load(key) {
    if (pending && Object.is(pending.key, key)) return pending.promise

    const current = {
      key,
      etag: validation && Object.is(validation.key, key) ? validation.etag : null,
    }
    pending = current
    loading.value = true
    error.value = ''
    current.promise = execute(current)
    return current.promise
  }

  async function execute(current) {
    try {
      const response = await request(current.key, current.etag)
      if (pending !== current) return pending?.promise

      if (response.notModified) {
        validation = { key: current.key, etag: response.etag ?? current.etag }
        return
      }

      const next = select(response)
      if (!loaded.value || JSON.stringify(next) !== JSON.stringify(data.value)) {
        data.value = next
      }
      loaded.value = true
      validation = response.etag ? { key: current.key, etag: response.etag } : null
    } catch (cause) {
      if (pending !== current) return pending?.promise
      error.value = errorMessage(cause)
    } finally {
      if (pending === current) {
        pending = null
        loading.value = false
      }
    }
  }

  function invalidate({ clear = false, refreshPending = false } = {}) {
    const previous = pending
    pending = null
    validation = null
    loading.value = false
    error.value = ''
    if (clear) {
      data.value = initialValue()
      loaded.value = false
    }
    if (refreshPending && previous) return load(previous.key)
  }

  return { data, loaded, loading, error, load, invalidate }
}

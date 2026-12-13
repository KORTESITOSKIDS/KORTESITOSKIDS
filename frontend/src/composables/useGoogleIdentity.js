import { readonly, ref } from 'vue'

const clientId = import.meta.env.VITE_GOOGLE_CLIENT_ID?.trim() ?? ''
const available = ref(Boolean(clientId))
let loading
let onCredential = null

function injectScript() {
  return new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = 'https://accounts.google.com/gsi/client'
    script.async = true
    script.onload = resolve
    script.onerror = () => {
      script.remove()
      reject(new Error('Google Identity Services failed to load.'))
    }
    document.head.append(script)
  })
}

async function initialize() {
  if (!window.google?.accounts?.id) await injectScript()

  const identity = window.google.accounts.id
  identity.initialize({
    client_id: clientId,
    callback: ({ credential }) => credential && onCredential?.(credential),
  })
  return identity
}

// Google allows a single initialize per page, so every button shares it.
async function load() {
  loading ??= initialize()
  try {
    return await loading
  } catch (error) {
    loading = undefined
    available.value = false
    throw error
  }
}

// The button on screen receives the credential; the returned function stops listening.
function listen(callback) {
  onCredential = callback
  return () => {
    if (onCredential === callback) onCredential = null
  }
}

export function useGoogleIdentity() {
  return { available: readonly(available), load, listen }
}

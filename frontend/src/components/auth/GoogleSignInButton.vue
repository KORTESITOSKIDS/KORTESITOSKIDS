<script>
let scriptReady

function loadGoogleIdentity() {
  if (window.google?.accounts?.id) return Promise.resolve(window.google.accounts.id)

  scriptReady ??= new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = 'https://accounts.google.com/gsi/client'
    script.async = true
    script.onload = () => resolve(window.google?.accounts?.id)
    script.onerror = () => {
      script.remove()
      reject(new Error('Google Identity Services failed to load.'))
    }
    document.head.append(script)
  }).catch((error) => {
    scriptReady = undefined
    throw error
  })

  return scriptReady
}

const BUTTON_TIMEOUT_MS = 4000

// Google draws the button in its own iframe: keep the skeleton until that iframe loads.
function buttonLoaded(container) {
  return new Promise((resolve) => {
    let observer
    const done = () => {
      clearTimeout(timer)
      observer?.disconnect()
      resolve()
    }
    const timer = setTimeout(done, BUTTON_TIMEOUT_MS)
    const watch = (frame) => frame.addEventListener('load', done, { once: true })
    const frame = container.querySelector('iframe')
    if (frame) return watch(frame)

    observer = new MutationObserver(() => {
      const added = container.querySelector('iframe')
      if (!added) return
      observer.disconnect()
      watch(added)
    })
    observer.observe(container, { childList: true, subtree: true })
  })
}
</script>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue'

const emit = defineEmits(['credential'])
const button = ref(null)
const clientId = import.meta.env.VITE_GOOGLE_CLIENT_ID?.trim()
const loading = ref(Boolean(clientId))
const status = ref(clientId ? '' : 'El acceso con Google aún no está disponible.')
let observer

onMounted(async () => {
  if (!clientId) return

  try {
    const googleIdentity = await loadGoogleIdentity()
    if (!button.value) return

    googleIdentity.initialize({
      client_id: clientId,
      callback: ({ credential }) => {
        if (button.value && credential) emit('credential', credential)
      },
    })

    const render = () => {
      const width = Math.min(Math.floor(button.value.clientWidth), 400)
      if (!width) return

      button.value.replaceChildren()
      googleIdentity.renderButton(button.value, {
        type: 'standard',
        theme: 'outline',
        size: 'large',
        shape: 'pill',
        text: 'continue_with',
        locale: 'es',
        width,
      })
    }

    render()
    await buttonLoaded(button.value)
    loading.value = false
    if (!button.value) return

    let lastWidth = button.value.clientWidth
    observer = new ResizeObserver(() => {
      if (!button.value || lastWidth === button.value.clientWidth) return
      lastWidth = button.value.clientWidth
      render()
    })
    observer.observe(button.value)
  } catch {
    loading.value = false
    status.value = 'No se pudo cargar el acceso con Google.'
  }
})

onUnmounted(() => observer?.disconnect())
</script>

<template>
  <div class="relative flex min-h-10 w-full items-center justify-center">
    <div
      ref="button"
      class="flex w-full justify-center transition-opacity duration-200 motion-reduce:transition-none"
      :class="loading ? 'opacity-0' : 'opacity-100'"
    ></div>
    <div
      v-if="loading"
      role="status"
      class="absolute inset-0 mx-auto max-w-100 rounded-full bg-primary-soft motion-safe:animate-pulse"
    >
      <span class="sr-only">Cargando acceso con Google…</span>
    </div>
    <p v-else-if="status" role="status" class="absolute inset-0 flex items-center justify-center text-center text-sm text-ink-soft">
      {{ status }}
    </p>
  </div>
</template>

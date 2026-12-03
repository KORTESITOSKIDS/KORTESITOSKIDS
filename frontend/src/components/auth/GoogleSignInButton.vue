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
</script>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue'

const emit = defineEmits(['credential'])
const button = ref(null)
const clientId = import.meta.env.VITE_GOOGLE_CLIENT_ID?.trim()
const status = ref(clientId ? 'Cargando acceso con Google…' : 'El acceso con Google aún no está disponible.')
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
      status.value = ''
    }

    render()
    let lastWidth = button.value.clientWidth
    observer = new ResizeObserver(() => {
      if (!button.value || lastWidth === button.value.clientWidth) return
      lastWidth = button.value.clientWidth
      render()
    })
    observer.observe(button.value)
  } catch {
    status.value = 'No se pudo cargar el acceso con Google.'
  }
})

onUnmounted(() => observer?.disconnect())
</script>

<template>
  <div>
    <div ref="button" class="flex w-full justify-center"></div>
    <p v-if="status" role="status" class="text-center text-sm text-ink-soft">{{ status }}</p>
  </div>
</template>

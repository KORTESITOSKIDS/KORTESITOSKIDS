<script>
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
import { useGoogleIdentity } from '@/composables/useGoogleIdentity'
import { useToast } from '@/composables/useToast'

defineProps({ busy: { type: Boolean, default: false } })

const emit = defineEmits(['credential'])
const google = useGoogleIdentity()
const toast = useToast()
const button = ref(null)
const loading = ref(true)
let observer
let stopListening

onMounted(async () => {
  stopListening = google.listen((credential) => emit('credential', credential))

  try {
    const googleIdentity = await google.load()
    if (!button.value) return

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
    toast.error('No se pudo cargar el acceso con Google. Usa tu correo.')
  }
})

onUnmounted(() => {
  observer?.disconnect()
  stopListening?.()
})
</script>

<template>
  <div class="relative flex min-h-10 w-full items-center justify-center" :class="{ 'pointer-events-none': busy }">
    <div
      ref="button"
      class="flex w-full justify-center transition-opacity duration-200 motion-reduce:transition-none"
      :class="loading || busy ? 'opacity-0' : 'opacity-100'"
    ></div>
    <div
      v-if="loading"
      role="status"
      class="absolute inset-0 mx-auto max-w-100 rounded-full bg-primary-soft motion-safe:animate-pulse"
    >
      <span class="sr-only">Cargando acceso con Google…</span>
    </div>
    <p
      v-else-if="busy"
      role="status"
      class="absolute inset-0 mx-auto flex max-w-100 items-center justify-center rounded-full border border-border bg-surface text-sm font-medium text-ink"
    >
      Conectando con Google…
    </p>
  </div>
</template>

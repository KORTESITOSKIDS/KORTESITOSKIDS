<script setup>
import { computed, h, onBeforeUnmount, ref } from 'vue'
import { Toaster } from 'vue-sonner'
import 'vue-sonner/style.css'
import { PhCheckCircle, PhCircleNotch, PhInfo, PhWarning, PhWarningCircle } from '@phosphor-icons/vue'

const icon = (component, props = {}) => () => h(component, { size: 22, weight: 'fill', 'aria-hidden': 'true', ...props })

const icons = {
  success: icon(PhCheckCircle),
  error: icon(PhWarningCircle),
  info: icon(PhInfo, { class: 'text-sky' }),
  warning: icon(PhWarning, { class: 'text-orange' }),
  loading: icon(PhCircleNotch, { weight: 'bold', class: 'text-primary motion-safe:animate-spin' }),
}

const toastOptions = {
  unstyled: true,
  classes: {
    toast: 'flex w-full items-center gap-3 rounded-md border px-4 py-3 font-sans shadow-sm',
    title: 'text-base font-medium',
    description: 'text-sm',
    icon: 'flex shrink-0',
    actionButton: 'ms-auto shrink-0 min-h-10 rounded-pill bg-surface px-4 text-sm font-bold text-ink',
    default: 'border-border bg-surface text-ink',
    success: 'border-success/30 bg-success-bg text-success',
    error: 'border-error/30 bg-error-bg text-error',
    info: 'border-sky bg-surface text-ink',
    warning: 'border-orange bg-surface text-ink',
    loading: 'border-border bg-surface text-ink',
  },
}

// Phones show toasts on top: the on-screen keyboard covers the bottom of the screen.
const desktopQuery = window.matchMedia('(min-width: 768px)')
const isDesktop = ref(desktopQuery.matches)
const updateLayout = (event) => (isDesktop.value = event.matches)
desktopQuery.addEventListener('change', updateLayout)
onBeforeUnmount(() => desktopQuery.removeEventListener('change', updateLayout))

const position = computed(() => (isDesktop.value ? 'bottom-right' : 'top-center'))
// Rendered outside #app, so toasts keep working while a BottomSheet makes the app inert.
</script>

<template>
  <Teleport to="body">
    <Toaster
      :position="position"
      :mobile-offset="{ top: 'calc(0.75rem + env(safe-area-inset-top))' }"
      :icons="icons"
      :toast-options="toastOptions"
      :visible-toasts="3"
    />
  </Teleport>
</template>

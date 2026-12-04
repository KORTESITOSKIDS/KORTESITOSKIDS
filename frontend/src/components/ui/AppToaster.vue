<script setup>
import { h } from 'vue'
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
    default: 'border-border bg-surface text-ink',
    success: 'border-success/30 bg-success-bg text-success',
    error: 'border-error/30 bg-error-bg text-error',
    info: 'border-sky bg-surface text-ink',
    warning: 'border-orange bg-surface text-ink',
    loading: 'border-border bg-surface text-ink',
  },
}
</script>

<template>
  <Toaster
    position="bottom-right"
    :mobile-offset="{ bottom: 'calc(5rem + env(safe-area-inset-bottom))' }"
    :icons="icons"
    :toast-options="toastOptions"
    :visible-toasts="3"
  />
</template>

<script setup>
// Shown where the business data failed to load; the toast comes from the footer, once per attempt.
import { useBusinessStore } from '@/stores/business'
import AppButton from '@/components/ui/controls/AppButton.vue'

const businessStore = useBusinessStore()
</script>

<template>
  <div class="flex flex-wrap items-center gap-3">
    <p class="text-ink-soft">No pudimos cargar la información del negocio.</p>
    <AppButton variant="secondary" @click="businessStore.load()">Reintentar</AppButton>
  </div>
</template>

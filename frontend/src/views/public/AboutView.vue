<script setup>
import { storeToRefs } from 'pinia'
import { onMounted } from 'vue'
import { useBusinessStore } from '@/stores/business'
import AboutIntro from '@/components/business/AboutIntro.vue'
import AboutLocation from '@/components/business/AboutLocation.vue'
import AboutMissionVision from '@/components/business/AboutMissionVision.vue'
import AboutTeam from '@/components/workers/AboutTeam.vue'
import AppButton from '@/components/ui/AppButton.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'

const businessStore = useBusinessStore()
const { loading, error, hidden } = storeToRefs(businessStore)

onMounted(businessStore.load)
</script>

<template>
  <AboutIntro />

  <section v-if="loading || error || hidden" class="mx-auto max-w-6xl px-4 pt-6 lg:px-8">
    <p v-if="loading" role="status" class="text-ink-soft">Cargando la información del negocio…</p>
    <div v-else-if="error" class="space-y-3">
      <ErrorMessage :message="error" />
      <AppButton variant="secondary" @click="businessStore.load()">Reintentar</AppButton>
    </div>
    <p v-else class="rounded-md bg-primary-soft p-5 text-ink">
      La información del negocio no está disponible en este momento.
    </p>
  </section>

  <AboutMissionVision />
  <AboutTeam />
  <AboutLocation />
</template>

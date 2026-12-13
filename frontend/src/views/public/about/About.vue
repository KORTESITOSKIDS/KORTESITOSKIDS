<script setup>
import { storeToRefs } from 'pinia'
import { onMounted } from 'vue'
import { useBusinessStore } from '@/stores/business'
import AboutIntro from '@/components/business/about/AboutIntro.vue'
import AboutLocation from '@/components/business/about/AboutLocation.vue'
import AboutMissionVision from '@/components/business/about/AboutMissionVision.vue'
import AboutSkeleton from '@/components/business/about/AboutSkeleton.vue'
import BusinessLoadError from '@/components/business/shared/BusinessLoadError.vue'
import AboutTeam from '@/components/workers/AboutTeam.vue'

const businessStore = useBusinessStore()
const { loading, error, hidden } = storeToRefs(businessStore)

onMounted(businessStore.load)
</script>

<template>
  <AboutIntro />

  <AboutSkeleton v-if="loading" part="cards" />
  <section v-else-if="error || hidden" class="mx-auto max-w-6xl px-4 pt-6 lg:px-8">
    <BusinessLoadError v-if="error" />
    <p v-else class="text-ink-soft">La información del negocio no está disponible en este momento.</p>
  </section>

  <AboutMissionVision />
  <AboutTeam />
  <AboutSkeleton v-if="loading" part="location" />
  <AboutLocation />
</template>

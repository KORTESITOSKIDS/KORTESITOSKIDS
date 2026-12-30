<script setup>
// Home (Pasarela), in the order of the design. Known faces (RQ-07.1), the team (RQ-05 and RQ-16)
// and the Google reviews (RQ-19) join it with their tickets.
import { onMounted } from 'vue'
import { useBusinessStore } from '@/stores/business'
import HomeHero from '@/components/public/home/HomeHero.vue'
import HomeInfoBar from '@/components/public/home/HomeInfoBar.vue'
import HomeSteps from '@/components/public/home/HomeSteps.vue'
import CategoryCarousel from '@/components/public/categories/CategoryCarousel.vue'
import FeaturedServices from '@/components/public/services/FeaturedServices.vue'

const businessStore = useBusinessStore()

onMounted(() => businessStore.load())
</script>

<template>
  <HomeHero />
  <HomeInfoBar />
  <FeaturedServices />
  <CategoryCarousel />
  <HomeSteps />
</template>

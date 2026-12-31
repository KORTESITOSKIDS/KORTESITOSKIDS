<script setup>
// Home in the order of the design; known faces, team and reviews join with their tickets.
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

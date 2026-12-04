<script setup>
import { onMounted, ref } from 'vue'
import { getBusiness } from '@/services/businessService'

const business = ref(null)
onMounted(async () => {
  business.value = await getBusiness()
})
</script>

<template>
  <section class="mx-auto max-w-6xl px-4 pt-10 lg:px-8 lg:pt-16">
    <span class="inline-block rounded-pill bg-yellow px-4 py-1 text-sm font-medium text-ink">Sobre nosotros</span>
    <h1 class="mt-4 max-w-3xl text-3xl lg:text-5xl">
      Un lugar <span class="text-primary">alegre</span> para cortarse el pelo
    </h1>
    <p v-if="business" class="mt-4 max-w-2xl text-lg text-ink-soft">{{ business.about }}</p>
  </section>
</template>

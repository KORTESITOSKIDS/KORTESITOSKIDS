<script setup>
// Placeholder with the size of the mission and vision cards, or of the "Cómo llegar" card.
defineProps({
  part: { type: String, required: true, validator: (value) => ['cards', 'location'].includes(value) },
})
</script>

<template>
  <section v-if="part === 'cards'" role="status" class="mx-auto grid max-w-6xl gap-4 px-4 py-10 md:grid-cols-2 lg:px-8 lg:py-16">
    <span class="sr-only">Cargando la información del negocio…</span>
    <div v-for="n in 2" :key="n" aria-hidden="true" class="h-72 rounded-lg bg-primary-soft motion-safe:animate-pulse" />
  </section>

  <section v-else aria-hidden="true" class="mx-auto max-w-6xl px-4 pb-12 lg:px-8 lg:pb-16">
    <div class="h-144 rounded-lg bg-primary-soft motion-safe:animate-pulse lg:h-96" />
  </section>
</template>

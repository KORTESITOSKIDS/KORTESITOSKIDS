<script setup>
import BotChat from '@/components/public/bot/BotChat.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
</script>

<template>
  <section class="mx-auto max-w-xl space-y-6 px-4 py-8 lg:py-12">
    <PageTitle title="Asistente de WhatsApp" subtitle="Simulación: responde con los precios y datos que el administrador tiene en el sistema." />
    <BotChat />
  </section>
</template>

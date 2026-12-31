<script setup>
// «¿Dudas?»: dark band that sends the visitor to WhatsApp. The illustration of the design goes on the right.
import { PhWhatsappLogo } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { onMounted } from 'vue'
import { useBusinessStore } from '@/stores/business'

const businessStore = useBusinessStore()
const { business } = storeToRefs(businessStore)

onMounted(() => businessStore.load())
</script>

<template>
  <section v-if="business?.whatsapp_url" class="on-dark bg-dark text-on-dark" aria-labelledby="help-title">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-14 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:px-8 lg:py-20">
      <div class="space-y-5">
        <p class="text-sm font-medium tracking-[0.2em] text-on-dark-soft uppercase">¿Dudas?</p>
        <h2 id="help-title" class="text-3xl leading-tight lg:text-4xl">
          ¿No sabes cuál elegir? <span class="text-accent">Te ayudamos.</span>
        </h2>
        <p class="max-w-md text-lg text-on-dark-soft">Escríbenos por WhatsApp con la edad y lo que buscas, y te recomendamos el servicio.</p>
        <a
          :href="business.whatsapp_url"
          target="_blank"
          rel="noopener noreferrer"
          class="flex min-h-13 w-full items-center justify-center gap-2 rounded-pill bg-on-dark px-6 text-lg font-bold text-ink hover:bg-surface sm:inline-flex sm:w-auto"
        >
          <PhWhatsappLogo :size="22" class="text-whatsapp" aria-hidden="true" /> Escribir por WhatsApp
        </a>
      </div>
      <!-- Space kept for the illustration of the design, until its file arrives. -->
      <div class="hidden aspect-[5/4] rounded-t-pill rounded-b-lg bg-lavender lg:block" aria-hidden="true" />
    </div>
  </section>
</template>

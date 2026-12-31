<script setup>
// Public footer (Pasarela): dark, logo and social icons, links, visit details and copyright.
import { PhClock, PhFacebookLogo, PhInstagramLogo, PhMapPin, PhPhone, PhTiktokLogo, PhWhatsappLogo } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { currentYear } from '@/lib/dateTime'
import { formatPhone } from '@/lib/format'
import { useBusinessStore } from '@/stores/business'
import { useToast } from '@/composables/useToast'
import BusinessHours from '@/components/shared/BusinessHours.vue'
import BrandMark from '@/components/layout/brand/BrandMark.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'

const businessStore = useBusinessStore()
const { business, error } = storeToRefs(businessStore)
const toast = useToast()
const year = currentYear()

// «Asistente» comes back with the bot (RQ-08).
const links = [
  { to: '/', label: 'Inicio' },
  { to: '/services', label: 'Servicios' },
  { to: '/about', label: 'Nosotros' },
  { to: '/book', label: 'Reservar' },
]

const socials = computed(() => {
  if (!business.value) return []

  const { whatsapp_url, instagram_url, tiktok_url, facebook_url } = business.value
  return [
    { icon: PhWhatsappLogo, label: 'WhatsApp', url: whatsapp_url, tone: 'text-whatsapp' },
    { icon: PhInstagramLogo, label: 'Instagram', url: instagram_url },
    { icon: PhTiktokLogo, label: 'TikTok', url: tiktok_url },
    { icon: PhFacebookLogo, label: 'Facebook', url: facebook_url },
  ].filter((social) => social.url)
})

// The footer is on every public page, so it is the one that warns about a failed load.
watch(error, (message) => message && toast.error(message))

onMounted(businessStore.load)
</script>

<template>
  <footer class="on-dark bg-dark text-on-dark">
    <div class="mx-auto max-w-6xl px-4 py-10 lg:px-8 lg:py-14">
      <!-- Phones: logo and socials, then the links in two columns. Desktop: logo, links and socials in one row. -->
      <div class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-x-3 gap-y-6 lg:grid-cols-[1fr_auto_1fr]">
        <RouterLink to="/" aria-label="Kortesitos Kids, ir al inicio" class="inline-flex min-h-12 w-fit items-center">
          <BrandMark size="md" on-dark />
        </RouterLink>

        <nav aria-label="Enlaces del pie de página" class="col-span-2 row-start-2 lg:col-span-1 lg:col-start-2 lg:row-start-1">
          <ul class="grid grid-cols-2 gap-x-6 lg:flex lg:gap-x-8">
            <li v-for="link in links" :key="link.to">
              <RouterLink :to="link.to" class="inline-flex min-h-12 items-center text-lg hover:text-accent lg:text-base">
                {{ link.label }}
              </RouterLink>
            </li>
          </ul>
        </nav>

        <ul v-if="socials.length" class="flex flex-wrap justify-end gap-1.5 justify-self-end lg:col-start-3 lg:row-start-1">
          <li v-for="social in socials" :key="social.label">
            <a
              :href="social.url"
              target="_blank"
              rel="noopener noreferrer"
              :aria-label="`${social.label} de Kortesitos Kids`"
              :title="social.label"
              class="grid size-12 place-items-center rounded-full border border-dark-border transition-colors hover:bg-dark-surface"
            >
              <component :is="social.icon" :size="24" :class="social.tone" aria-hidden="true" />
            </a>
          </li>
        </ul>
      </div>

      <AppButton v-if="error" variant="secondary" class="mt-8 w-fit" @click="businessStore.load()">Reintentar</AppButton>

      <ul v-else-if="business" class="mt-8 grid gap-6 border-t border-dark-border pt-8 sm:grid-cols-2 lg:grid-cols-3">
        <li class="flex gap-3">
          <PhMapPin :size="22" class="mt-0.5 shrink-0 text-on-dark-soft" aria-hidden="true" />
          <div>
            <p class="font-bold">Dirección</p>
            <p class="text-on-dark-soft">{{ business.address }}</p>
          </div>
        </li>
        <li class="flex gap-3">
          <PhClock :size="22" class="mt-0.5 shrink-0 text-on-dark-soft" aria-hidden="true" />
          <div>
            <p class="font-bold">Horario</p>
            <BusinessHours inline :hours="business.hours" :special-dates="business.special_dates" class="text-on-dark-soft" />
          </div>
        </li>
        <li class="flex gap-3">
          <PhPhone :size="22" class="mt-0.5 shrink-0 text-on-dark-soft" aria-hidden="true" />
          <div class="space-y-3">
            <div>
              <p class="font-bold">Teléfono</p>
              <a :href="business.phone_url" class="text-on-dark-soft hover:text-on-dark">
                <span class="sr-only">Llamar al </span>{{ formatPhone(business.phone.number) }}
              </a>
            </div>
            <div v-if="business.whatsapp_url">
              <p class="font-bold">WhatsApp</p>
              <a :href="business.whatsapp_url" target="_blank" rel="noopener noreferrer" class="text-on-dark-soft hover:text-on-dark">
                <span class="sr-only">Escribir por WhatsApp al </span>{{ formatPhone(business.whatsapp.number) }}
              </a>
            </div>
          </div>
        </li>
      </ul>

      <p class="mt-8 border-t border-dark-border pt-6 text-sm text-on-dark-soft">© {{ year }} Kortesitos Kids. Todos los derechos reservados.</p>
    </div>
  </footer>
</template>

<script setup>
// Public footer: links and social icons on top, visit details in the middle, copyright at the bottom.
import { PhFacebookLogo, PhInstagramLogo, PhMapPin, PhPhone, PhTiktokLogo, PhWhatsappLogo } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { currentYear } from '@/lib/dateTime'
import { fullPhone } from '@/lib/phone'
import { useBusinessStore } from '@/stores/business'
import { useToast } from '@/composables/useToast'
import BusinessHours from '@/components/shared/BusinessHours.vue'
import BusinessLoadError from '@/components/shared/BusinessLoadError.vue'
import BrandMark from '@/components/layout/brand/BrandMark.vue'
import StripeDivider from '@/components/layout/brand/StripeDivider.vue'

const businessStore = useBusinessStore()
const { business, error } = storeToRefs(businessStore)
const toast = useToast()
const year = currentYear()

const links = [
  { to: '/', label: 'Inicio' },
  { to: '/services', label: 'Servicios' },
  { to: '/about', label: 'Nosotros' },
  { to: '/book', label: 'Reservar' },
  { to: '/bot', label: 'Asistente' },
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
  <footer class="bg-surface text-ink">
    <StripeDivider />

    <div class="mx-auto max-w-6xl space-y-8 px-4 py-10 lg:px-8 lg:py-12">
      <!-- Mobile: centered column. Tablet: logo and socials, links centered below. Desktop: one row. -->
      <div class="grid justify-items-center gap-6 sm:grid-cols-[1fr_auto] sm:items-center sm:justify-items-stretch lg:flex lg:justify-between lg:gap-10">
        <RouterLink to="/" aria-label="Kortesitos Kids, ir al inicio" class="inline-flex min-h-12 items-center sm:justify-self-start">
          <BrandMark size="md" />
        </RouterLink>

        <nav aria-label="Enlaces del pie de página" class="order-3 sm:col-span-2 lg:order-2">
          <ul class="flex flex-wrap justify-center gap-x-6 sm:gap-x-8">
            <li v-for="link in links" :key="link.to">
              <RouterLink :to="link.to" class="inline-flex min-h-12 items-center font-medium hover:text-primary-hover">
                {{ link.label }}
              </RouterLink>
            </li>
          </ul>
        </nav>

        <ul v-if="socials.length" class="order-2 flex gap-1 sm:justify-self-end lg:order-3">
          <li v-for="social in socials" :key="social.label">
            <a
              :href="social.url"
              target="_blank"
              rel="noopener noreferrer"
              :aria-label="`${social.label} de Kortesitos Kids`"
              :title="social.label"
              class="grid size-12 place-items-center rounded-full transition-colors hover:bg-primary-soft hover:text-primary-hover"
            >
              <component :is="social.icon" :size="24" :class="social.tone" aria-hidden="true" />
            </a>
          </li>
        </ul>
      </div>

      <div v-if="error" class="flex justify-center border-t border-border pt-8 sm:justify-start">
        <BusinessLoadError />
      </div>

      <div v-else-if="business" class="grid justify-items-center gap-8 border-t border-border pt-8 sm:grid-cols-2 sm:justify-items-start sm:gap-14">
        <ul class="space-y-3">
          <li class="flex items-start gap-2">
            <PhMapPin :size="20" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />
            {{ business.address }}
          </li>
          <li>
            <a :href="business.phone_url" class="inline-flex min-h-12 items-center gap-2 font-medium hover:text-primary-hover">
              <PhPhone :size="20" class="shrink-0 text-primary" aria-hidden="true" />
              <span><span class="sr-only">Llamar al </span>{{ fullPhone(business.phone) }}</span>
            </a>
          </li>
        </ul>
        <BusinessHours :hours="business.hours" :special-dates="business.special_dates" />
      </div>

      <p class="border-t border-border pt-6 text-center text-sm text-ink-soft sm:text-left">
        © {{ year }} Kortesitos Kids. Todos los derechos reservados.
      </p>
    </div>
  </footer>
</template>

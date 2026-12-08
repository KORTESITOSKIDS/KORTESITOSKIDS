<script setup>
import {
  PhArrowUpRight,
  PhFacebookLogo,
  PhInstagramLogo,
  PhMapPin,
  PhTiktokLogo,
  PhWhatsappLogo,
} from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useBusinessStore } from '@/stores/business'
import BusinessHours from '@/components/business/BusinessHours.vue'
import BrandLogo from '@/components/layout/BrandLogo.vue'
import BrandWordmark from '@/components/layout/BrandWordmark.vue'
import StripeDivider from '@/components/layout/StripeDivider.vue'

const businessStore = useBusinessStore()
const { business } = storeToRefs(businessStore)
const year = new Date().getFullYear()

const links = [
  { to: '/', label: 'Inicio' },
  { to: '/services', label: 'Servicios' },
  { to: '/about', label: 'Nosotros' },
  { to: '/book', label: 'Reservar' },
  { to: '/bot', label: 'Asistente de WhatsApp' },
  { to: '/login', label: 'Acceso del equipo' },
]

const contacts = computed(() => {
  if (!business.value) return []

  const { whatsapp, whatsapp_url, instagram, instagram_url, tiktok, tiktok_url, facebook_url } = business.value
  return [
    { icon: PhWhatsappLogo, label: `+${whatsapp}`, url: whatsapp_url },
    instagram && { icon: PhInstagramLogo, label: `@${instagram}`, url: instagram_url },
    tiktok && { icon: PhTiktokLogo, label: `@${tiktok}`, url: tiktok_url },
    facebook_url && { icon: PhFacebookLogo, label: 'Facebook', url: facebook_url },
  ].filter(Boolean)
})

onMounted(businessStore.load)
</script>

<template>
  <footer class="overflow-hidden bg-surface text-ink">
    <StripeDivider />

    <div class="mx-auto max-w-6xl px-4 pt-12 lg:px-8 lg:pt-16">
      <div class="grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div class="col-span-2 space-y-3 lg:col-span-1">
          <BrandLogo />
        </div>

        <div v-if="business" class="col-span-2 lg:col-span-1">
          <h2 class="mb-2 text-sm font-medium text-ink-soft">Visítanos</h2>
          <ul>
            <li class="flex min-h-12 items-center gap-2">
              <PhMapPin :size="20" class="shrink-0 text-primary" aria-hidden="true" />{{ business.address }}
            </li>
            <li class="py-3">
              <BusinessHours :hours="business.hours" />
            </li>
          </ul>
        </div>

        <div v-if="business">
          <h2 class="mb-2 text-sm font-medium text-ink-soft">Contacto</h2>
          <ul>
            <li v-for="item in contacts" :key="item.label">
              <component
                :is="item.url ? 'a' : 'span'"
                :href="item.url || undefined"
                :target="item.url ? '_blank' : undefined"
                :rel="item.url ? 'noopener noreferrer' : undefined"
                class="inline-flex min-h-12 items-center gap-2"
                :class="item.url ? 'hover:text-primary-hover' : ''"
              >
                <component :is="item.icon" :size="20" class="shrink-0 text-primary" aria-hidden="true" />
                {{ item.label }}
                <PhArrowUpRight v-if="item.url" :size="16" aria-hidden="true" />
              </component>
            </li>
          </ul>
        </div>

        <div>
          <h2 class="mb-2 text-sm font-medium text-ink-soft">Enlaces</h2>
          <ul>
            <li v-for="link in links" :key="link.to">
              <RouterLink :to="link.to" class="inline-flex min-h-12 items-center hover:text-primary-hover">
                {{ link.label }}
              </RouterLink>
            </li>
          </ul>
        </div>
      </div>

      <p class="mt-10 border-t border-border py-6 text-sm text-ink-soft">
        © {{ year }} Kortesitos Kids. Todos los derechos reservados.
      </p>

      <BrandWordmark />
    </div>
  </footer>
</template>

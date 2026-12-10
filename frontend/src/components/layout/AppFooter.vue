<script setup>
// Global footer: white like the storefront sign, with the multicolor name at the bottom.
// Contact info comes from the business data (same source the bot will use).
import { PhArrowUpRight, PhClock, PhInstagramLogo, PhMapPin, PhWhatsappLogo } from '@phosphor-icons/vue'
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getBusiness } from '@/services/businessService'
import { currentYear } from '@/lib/dateTime'
import BrandLogo from '@/components/layout/BrandLogo.vue'
import BrandWordmark from '@/components/layout/BrandWordmark.vue'
import StripeDivider from '@/components/layout/StripeDivider.vue'

const business = ref(null)
const year = currentYear()

const links = [
  { to: '/', label: 'Inicio' },
  { to: '/services', label: 'Servicios' },
  { to: '/about', label: 'Nosotros' },
  { to: '/book', label: 'Reservar' },
  { to: '/bot', label: 'Asistente de WhatsApp' },
  { to: '/login', label: 'Acceso del equipo' },
]

// External links only render as links when the business data has a real URL.
const contacts = computed(() =>
  business.value
    ? [
        { icon: PhWhatsappLogo, label: business.value.whatsapp, url: business.value.whatsappUrl },
        { icon: PhInstagramLogo, label: business.value.instagram, url: business.value.instagramUrl },
      ]
    : [],
)

onMounted(async () => {
  business.value = await getBusiness()
})
</script>

<template>
  <footer class="overflow-hidden bg-surface text-ink">
    <StripeDivider />

    <div class="mx-auto max-w-6xl px-4 pt-12 lg:px-8 lg:pt-16">
      <div class="grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div class="col-span-2 space-y-3 lg:col-span-1">
          <BrandLogo />
          <p v-if="business" class="max-w-xs text-ink-soft">{{ business.tagline }}</p>
        </div>

        <div v-if="business" class="col-span-2 lg:col-span-1">
          <h2 class="mb-2 text-sm font-medium text-ink-soft">Visítanos</h2>
          <ul>
            <li class="flex min-h-12 items-center gap-2">
              <PhMapPin :size="20" class="shrink-0 text-primary" aria-hidden="true" />{{ business.address }}
            </li>
            <li class="flex min-h-12 items-center gap-2">
              <PhClock :size="20" class="shrink-0 text-primary" aria-hidden="true" />{{ business.hours }}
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

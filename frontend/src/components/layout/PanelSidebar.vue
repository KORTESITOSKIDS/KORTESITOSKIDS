<script setup>
// Desktop sidebar for the worker and admin panels.
import { PhSignOut } from '@phosphor-icons/vue'
import { RouterLink, useRoute } from 'vue-router'
import { isActive } from '@/router/navigation'
import BrandLogo from '@/components/layout/BrandLogo.vue'

defineProps({
  items: { type: Array, required: true },
  userName: { type: String, required: true },
})
const emit = defineEmits(['logout'])
const route = useRoute()
</script>

<template>
  <aside class="fixed inset-y-0 left-0 hidden w-64 flex-col border-r border-border bg-surface p-4 lg:flex">
    <RouterLink to="/" class="mb-6 px-2 text-ink" aria-label="Ir al sitio público">
      <BrandLogo />
    </RouterLink>
    <nav aria-label="Panel" class="flex-1">
      <ul class="space-y-1">
        <li v-for="item in items" :key="item.to">
          <RouterLink
            :to="item.to"
            class="flex min-h-12 items-center gap-3 rounded-pill px-4 font-medium transition-colors"
            :class="isActive(route.path, item) ? 'bg-primary-soft text-primary-hover' : 'text-ink-soft hover:bg-bg'"
            :aria-current="isActive(route.path, item) ? 'page' : undefined"
          >
            <component :is="item.icon" :size="22" :weight="isActive(route.path, item) ? 'fill' : 'regular'" aria-hidden="true" />
            {{ item.label }}
          </RouterLink>
        </li>
      </ul>
    </nav>
    <div class="border-t border-border pt-4">
      <p class="px-2 text-sm text-ink-soft">Sesión de</p>
      <p class="px-2 font-semibold">{{ userName }}</p>
      <button type="button" class="mt-2 flex min-h-12 w-full items-center gap-2 rounded-pill px-4 font-medium text-ink-soft hover:bg-bg" @click="emit('logout')">
        <PhSignOut :size="20" aria-hidden="true" /> Salir
      </button>
    </div>
  </aside>
</template>

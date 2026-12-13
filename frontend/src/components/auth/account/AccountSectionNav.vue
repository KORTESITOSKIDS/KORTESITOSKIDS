<script setup>
import { PhLockSimple, PhUser } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  current: { type: String, required: true },
  hasPassword: { type: Boolean, default: true },
})

const sections = computed(() => [
  { id: 'details', label: 'Mis datos', icon: PhUser, query: {} },
  {
    id: 'password',
    label: props.hasPassword ? 'Contraseña' : 'Crear contraseña',
    icon: PhLockSimple,
    query: { section: 'password' },
  },
])
</script>

<template>
  <nav aria-label="Mi cuenta">
    <ul class="flex gap-2 lg:flex-col lg:gap-1">
      <li v-for="section in sections" :key="section.id" class="flex-1 lg:flex-none">
        <RouterLink
          :to="{ query: section.query }"
          replace
          class="flex min-h-12 items-center justify-center gap-2 rounded-pill px-4 font-medium transition-colors lg:justify-start"
          :class="current === section.id ? 'bg-primary-soft text-primary-hover' : 'text-ink-soft hover:bg-bg'"
          :aria-current="current === section.id ? 'page' : undefined"
        >
          <component
            :is="section.icon"
            :size="20"
            :weight="current === section.id ? 'fill' : 'regular'"
            aria-hidden="true"
          />
          {{ section.label }}
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>

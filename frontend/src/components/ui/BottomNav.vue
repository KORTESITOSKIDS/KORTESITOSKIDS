<script setup>
// Mobile tab bar (hidden on desktop). Active tab uses the "fill" icon variant.
// Items marked desktopOnly live only in the desktop sidebar (max 5 tabs on phones).
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { isActive } from '../../router/navigation'

const props = defineProps({ items: { type: Array, required: true } })
const tabs = computed(() => props.items.filter((item) => !item.desktopOnly))
const route = useRoute()
</script>

<template>
  <nav
    class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden"
    aria-label="Principal"
  >
    <ul class="mx-auto flex max-w-xl">
      <li v-for="item in tabs" :key="item.to" class="flex-1">
        <RouterLink
          :to="item.to"
          class="flex min-h-16 flex-col items-center justify-center gap-0.5 text-xs font-medium"
          :class="isActive(route.path, item) ? 'text-primary' : 'text-ink-soft'"
          :aria-current="isActive(route.path, item) ? 'page' : undefined"
        >
          <component :is="item.icon" :size="24" :weight="isActive(route.path, item) ? 'fill' : 'regular'" aria-hidden="true" />
          {{ item.label }}
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>

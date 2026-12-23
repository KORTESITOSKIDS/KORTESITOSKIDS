<script setup>
// Tabs between sibling pages: each tab is a link with its own address.
import { RouterLink } from 'vue-router'

defineProps({
  tabs: { type: Array, required: true },
  label: { type: String, required: true },
})
</script>

<template>
  <nav :aria-label="label" class="flex shrink-0 gap-1 overflow-x-auto overflow-y-hidden shadow-[inset_0_-1px_0_var(--color-border)]">
    <RouterLink v-for="tab in tabs" :key="tab.label" v-slot="{ href, navigate, isActive }" :to="tab.to" custom>
      <a
        :href="href"
        :aria-current="isActive ? 'page' : undefined"
        class="relative inline-flex min-h-13 shrink-0 items-center justify-center gap-2 rounded-t-sm px-4 transition-colors focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ink max-sm:flex-1 max-sm:px-2 sm:text-lg"
        :class="isActive
          ? 'font-semibold text-primary after:absolute after:inset-x-2.5 after:bottom-0 after:h-1 after:rounded-t-pill after:bg-primary'
          : 'font-medium text-ink-soft hover:bg-primary-soft hover:text-ink'"
        @click="navigate"
      >
        <component :is="tab.icon" v-if="tab.icon" :size="20" aria-hidden="true" />
        {{ tab.label }}
        <span
          v-if="tab.count != null"
          class="rounded-pill px-2 text-xs font-semibold"
          :class="isActive ? 'bg-primary text-surface' : 'bg-primary-soft text-primary-hover'"
        >
          {{ tab.count }}
        </span>
      </a>
    </RouterLink>
  </nav>
</template>

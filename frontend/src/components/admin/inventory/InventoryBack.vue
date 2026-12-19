<script setup>
import { PhCaretLeft } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
</script>

<template>
  <RouterLink :to="{ name: 'admin-inventory' }" class="inline-flex min-h-12 items-center gap-2 rounded-pill border border-border bg-surface px-5 font-medium hover:bg-primary-soft">
    <PhCaretLeft :size="18" weight="bold" aria-hidden="true" /> Inventario
  </RouterLink>
</template>

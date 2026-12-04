<script setup>
// Mobile top bar for the panels (the sidebar replaces it on desktop).
import { PhSignOut } from '@phosphor-icons/vue'
import BrandLogo from '@/components/layout/BrandLogo.vue'
import StripeDivider from '@/components/layout/StripeDivider.vue'

defineProps({ userName: { type: String, required: true } })
const emit = defineEmits(['logout'])
</script>

<template>
  <header class="sticky top-0 z-30 lg:hidden">
    <div class="flex h-16 items-center justify-between bg-primary px-4 text-white">
      <BrandLogo inverted />
      <div class="flex items-center gap-1">
        <span class="text-sm font-medium">{{ userName }}</span>
        <button type="button" class="grid size-12 place-items-center rounded-full hover:bg-primary-hover" aria-label="Salir" @click="emit('logout')">
          <PhSignOut :size="22" aria-hidden="true" />
        </button>
      </div>
    </div>
    <StripeDivider />
  </header>
</template>

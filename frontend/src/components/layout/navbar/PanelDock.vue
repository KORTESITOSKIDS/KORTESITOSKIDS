<script setup>
// Desktop floating dock for the admin panel (hidden on mobile/tablet where BottomNav is shown).
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { isActive } from '@/router/navigation'
import Dock from '@/components/ui/navigation/Dock.vue'

const props = defineProps({ items: { type: Array, required: true } })
const route = useRoute()
const current = computed(() => props.items.findIndex((item) => isActive(route.path, item)))
</script>

<template>
  <div class="pointer-events-none fixed inset-x-0 bottom-3 z-30 hidden justify-center lg:flex">
    <Dock :items="items" :current="current" />
  </div>
</template>

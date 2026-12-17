<script setup>
// Mobile tab bar: picks the tabs and the active one; TabBar draws it.
// Items marked desktopOnly live only in the desktop sidebar (max 5 tabs on phones).
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { isActive } from '@/router/navigation'
import TabBar from '@/components/ui/navigation/TabBar.vue'

const props = defineProps({ items: { type: Array, required: true } })
const route = useRoute()
const tabs = computed(() => props.items.filter((item) => !item.desktopOnly))
const current = computed(() => tabs.value.findIndex((item) => isActive(route.path, item)))
</script>

<template>
  <TabBar :items="tabs" :current="current" class="lg:hidden" />
</template>

<script setup>
import { PhCaretRight, PhDotsThree } from '@phosphor-icons/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import TabBar from '@/components/ui/navigation/TabBar.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useIsDesktop } from '@/composables/useIsDesktop'
import { isActive } from '@/router/navigation'

const MAX_TABS = 5

const props = defineProps({ items: { type: Array, required: true } })
const route = useRoute()
const isDesktop = useIsDesktop()
const moreOpen = ref(false)
const moreItems = computed(() => props.items.length > MAX_TABS ? props.items.slice(MAX_TABS - 1) : [])
const tabs = computed(() => moreItems.value.length
  ? [...props.items.slice(0, MAX_TABS - 1), { label: 'Más', icon: PhDotsThree, expanded: moreOpen.value }]
  : props.items)
const current = computed(() => {
  if (moreItems.value.some((item) => isActive(route.path, item))) return tabs.value.length - 1
  return tabs.value.findIndex((item) => isActive(route.path, item))
})

watch([() => route.fullPath, isDesktop], () => { moreOpen.value = false })
</script>

<template>
  <TabBar :items="tabs" :current="current" class="lg:hidden" @action="moreOpen = true" />
  <BottomSheet v-if="moreItems.length" v-model:open="moreOpen" title="Más secciones">
    <nav aria-label="Otras secciones" class="grid gap-1">
      <RouterLink
        v-for="item in moreItems"
        :key="item.to"
        :to="item.to"
        :aria-current="isActive(route.path, item) ? 'page' : undefined"
        class="flex min-h-12 items-center gap-3 rounded-sm px-3 text-base font-medium text-ink transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ink"
        :class="isActive(route.path, item) ? 'bg-primary-soft' : 'hover:bg-sand'"
        @click="moreOpen = false"
      >
        <component :is="item.icon" :size="20" aria-hidden="true" />
        <span class="flex-1">{{ item.label }}</span>
        <PhCaretRight :size="16" class="text-ink-soft" aria-hidden="true" />
      </RouterLink>
    </nav>
  </BottomSheet>
</template>

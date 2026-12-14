<script setup>
// Accessible tabs: the parent renders each panel with id `${idPrefix}-panel-${key}`.
import { nextTick, ref } from 'vue'

const props = defineProps({
  tabs: { type: Array, required: true },
  idPrefix: { type: String, required: true },
  label: { type: String, required: true },
})

const active = defineModel({ type: String, required: true })
const buttons = ref([])

const KEYS = { ArrowRight: 1, ArrowLeft: -1 }

async function onKeydown(event, index) {
  const last = props.tabs.length - 1
  let next = null
  if (event.key in KEYS) next = (index + KEYS[event.key] + props.tabs.length) % props.tabs.length
  if (event.key === 'Home') next = 0
  if (event.key === 'End') next = last
  if (next === null) return

  event.preventDefault()
  active.value = props.tabs[next].key
  await nextTick()
  buttons.value[next]?.focus()
}
</script>

<template>
  <div role="tablist" :aria-label="label" class="flex gap-1 overflow-x-auto overflow-y-hidden shadow-[inset_0_-1px_0_var(--color-border)]">
    <button
      v-for="(tab, index) in tabs"
      :id="`${idPrefix}-tab-${tab.key}`"
      :key="tab.key"
      ref="buttons"
      type="button"
      role="tab"
      :aria-selected="tab.key === active"
      :aria-controls="`${idPrefix}-panel-${tab.key}`"
      :tabindex="tab.key === active ? 0 : -1"
      class="min-h-12 shrink-0 border-b-3 px-4 font-medium transition-colors focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ink"
      :class="tab.key === active ? 'border-primary text-primary' : 'border-transparent text-ink-soft hover:text-ink'"
      @click="active = tab.key"
      @keydown="onKeydown($event, index)"
    >
      <span v-if="tab.shortLabel" class="lg:hidden">{{ tab.shortLabel }}</span>
      <span :class="{ 'hidden lg:inline': tab.shortLabel }">{{ tab.label }}</span>
    </button>
  </div>
</template>

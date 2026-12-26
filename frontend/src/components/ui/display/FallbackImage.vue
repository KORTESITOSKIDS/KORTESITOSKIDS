<script setup>
import { computed, ref, watch } from 'vue'

// Shows the first image that loads; empty entries are skipped.
const props = defineProps({
  sources: { type: Array, required: true },
})

const emit = defineEmits(['exhausted'])
const candidates = computed(() => [...new Set(props.sources.filter(Boolean))])
const index = ref(0)
const current = computed(() => candidates.value[index.value] ?? null)

watch(() => candidates.value.join('\n'), () => {
  index.value = 0
  if (!current.value) emit('exhausted')
}, { immediate: true })

function next() {
  index.value += 1
  if (!current.value) emit('exhausted')
}
</script>

<template>
  <img v-if="current" :src="current" alt="" @error="next" />
</template>

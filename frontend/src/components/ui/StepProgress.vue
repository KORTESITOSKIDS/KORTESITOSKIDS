<script setup>
defineProps({
  current: { type: Number, required: true },
  total: { type: Number, required: true },
})
</script>

<template>
  <div class="space-y-2">
    <p class="text-sm font-medium text-ink-soft">Paso {{ current }} de {{ total }}</p>
    <div class="grid gap-1.5" :style="{ gridTemplateColumns: `repeat(${total}, minmax(0, 1fr))` }" aria-hidden="true">
      <span
        v-for="step in total"
        :key="step"
        class="h-1.5 rounded-pill transition-colors duration-300 motion-reduce:transition-none"
        :class="step <= current ? 'bg-primary' : 'bg-border'"
      />
    </div>
  </div>
</template>

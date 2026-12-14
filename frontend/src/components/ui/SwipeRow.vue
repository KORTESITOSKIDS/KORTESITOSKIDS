<script setup>
// Adapted from SwipeRow by Vue Bits (MIT + Commons Clause, © David Haz).
import { animate, motion, useMotionValue, useReducedMotion } from 'motion-v'
import { computed, ref } from 'vue'

const ACTION_WIDTH = 56

const props = defineProps({
  actions: { type: Array, default: () => [] }, // { id, label, icon, tone? }
})

const emit = defineEmits(['action'])
const reducedMotion = useReducedMotion()
const x = useMotionValue(0)
const open = ref(false)

const trayWidth = computed(() => props.actions.length * ACTION_WIDTH)

function snapTo(target) {
  open.value = target < 0
  if (reducedMotion.value) {
    x.jump(target)
    return
  }
  animate(x, target, { type: 'spring', stiffness: 320, damping: 30 })
}

function onDragEnd(_, info) {
  const shouldOpen = info.offset.x < -ACTION_WIDTH * 0.7 || info.velocity.x < -300
  snapTo(shouldOpen && trayWidth.value > 0 ? -trayWidth.value : 0)
}

function trigger(id) {
  snapTo(0)
  emit('action', id)
}

const toneClass = (tone) =>
  tone === 'danger'
    ? 'bg-error-bg text-error hover:bg-error/15'
    : 'bg-primary-soft text-primary-hover hover:bg-primary/15'
</script>

<template>
  <div class="relative overflow-hidden rounded-md border border-border bg-surface">
    <div
      v-if="actions.length"
      class="absolute inset-y-0 right-0 flex items-center gap-1 pr-2 lg:hidden"
      aria-hidden="true"
    >
      <button
        v-for="action in actions"
        :key="action.id"
        type="button"
        tabindex="-1"
        class="grid size-12 place-items-center rounded-full transition-colors"
        :class="toneClass(action.tone)"
        @click="trigger(action.id)"
      >
        <component :is="action.icon" :size="20" aria-hidden="true" />
      </button>
    </div>

    <motion.div
      :drag="actions.length && !reducedMotion ? 'x' : false"
      :drag-constraints="{ left: -trayWidth, right: 0 }"
      :drag-elastic="0.1"
      :style="{ x }"
      class="relative flex items-center gap-3 bg-surface p-3 sm:p-4"
      @drag-end="onDragEnd"
    >
      <div class="min-w-0 flex-1">
        <slot />
      </div>

      <!-- Always reachable via mouse and keyboard without requiring touch swipe. -->
      <div v-if="actions.length" class="shrink-0 items-center gap-1.5" :class="reducedMotion ? 'flex' : 'hidden lg:flex'">
        <button
          v-for="action in actions"
          :key="action.id"
          type="button"
          class="grid size-12 place-items-center rounded-full transition-colors"
          :class="toneClass(action.tone)"
          :aria-label="action.label"
          :title="action.label"
          @click="trigger(action.id)"
        >
          <component :is="action.icon" :size="20" aria-hidden="true" />
        </button>
      </div>
    </motion.div>
  </div>
</template>

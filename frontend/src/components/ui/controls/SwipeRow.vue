<script setup>
// Adapted from SwipeRow by Vue Bits (MIT + Commons Clause, © David Haz).
import { animate, motion, useMotionValue, useReducedMotion } from 'motion-v'
import { computed, ref } from 'vue'

const props = defineProps({
  actions: { type: Array, default: () => [] }, // { id, label, icon, tone? }
  actionWidth: { type: Number, default: 56 },
  swipeRatio: { type: Number, default: 0.7 },
  velocityThreshold: { type: Number, default: 300 },
  elastic: { type: Number, default: 0.1 },
  disabled: { type: Boolean, default: false },
  unread: { type: Boolean, default: false },
})

const emit = defineEmits(['action', 'open-change'])
const reducedMotion = useReducedMotion()
const x = useMotionValue(0)
const open = ref(false)

const trayWidth = computed(() => props.actions.length * props.actionWidth)
const canDrag = computed(() => !props.disabled && props.actions.length > 0 && !reducedMotion.value)

function snapTo(target) {
  const next = target < 0
  if (open.value !== next) emit('open-change', next)
  open.value = next

  if (reducedMotion.value) {
    x.jump(target)
    return
  }
  animate(x, target, { type: 'spring', stiffness: 320, damping: 30 })
}

function onDragEnd(_, info) {
  const shouldOpen = info.offset.x < -props.actionWidth * props.swipeRatio || info.velocity.x < -props.velocityThreshold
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
  <div
    class="relative overflow-hidden rounded-md border transition-colors"
    :class="unread ? 'border-primary/25 bg-bg' : 'border-border bg-surface'"
  >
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
      :drag="canDrag ? 'x' : false"
      :drag-constraints="{ left: -trayWidth, right: 0 }"
      :drag-elastic="elastic"
      :style="{ x }"
      class="relative flex items-center gap-3 p-3 sm:p-3.5"
      :class="unread ? 'bg-bg' : 'bg-surface'"
      @drag-end="onDragEnd"
    >
      <div class="min-w-0 flex-1">
        <slot />
      </div>

      <!-- Always reachable via mouse and keyboard without requiring touch swipe. -->
      <div v-if="actions.length" class="shrink-0 items-center gap-1.5" :class="reducedMotion || disabled ? 'flex' : 'hidden lg:flex'">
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

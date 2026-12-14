<script setup>
import { motion, useTransform } from 'motion-v'
import { ref, watch } from 'vue'

const RISE = 8
const SINK_FADE = 0.6

const props = defineProps({
  mv: { type: Object, required: true },
  drop: { type: Object, required: true },
  char: { type: String, default: '' },
  active: { type: Boolean, default: false },
  sink: { type: Number, default: 0 },
})

const clamp01 = (value) => Math.min(1, Math.max(0, value))
const shown = ref(props.char)

watch(
  () => props.char,
  (char) => {
    if (char && char !== shown.value) shown.value = char
  },
)

const fill = useTransform(props.mv, (t) => `scale(${Math.max(t, 0)})`)
const lift = useTransform(
  [props.mv, props.drop],
  ([t, d]) => `translateY(${(1 - t) * RISE + Math.max(d, 0) * props.sink}px)`,
)
const ink = useTransform([props.mv, props.drop], ([t, d]) => clamp01(t) * (1 - clamp01(d / SINK_FADE)))
</script>

<template>
  <span
    data-slot
    :data-active="active ? '' : undefined"
    aria-hidden="true"
    class="relative h-14 w-12 min-w-0 shrink overflow-hidden rounded-sm bg-surface shadow-[inset_0_0_0_1px_var(--color-field-border)] transition-[box-shadow,background-color] duration-200 select-none data-[active]:shadow-[inset_0_0_0_2px_var(--color-primary)] in-data-[status=error]:bg-error-bg in-data-[status=error]:shadow-[inset_0_0_0_2px_var(--color-error)] in-data-[status=error]:data-[active]:shadow-[inset_0_0_0_2px_var(--color-error)]"
  >
    <motion.span
      class="absolute inset-0 origin-center rounded-[inherit] bg-primary transition-colors duration-200 in-data-[status=error]:bg-error"
      :style="{ transform: fill }"
    />
    <motion.span
      v-if="shown"
      class="absolute inset-0 z-[2] grid place-items-center text-2xl leading-none font-bold text-surface tabular-nums motion-reduce:transform-none!"
      :style="{ transform: lift, opacity: ink }"
    >
      {{ shown }}
    </motion.span>
  </span>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { formatCountdown, nowTimestamp, secondsUntil } from '@/lib/dateTime'

const props = defineProps({
  availableAt: { type: Number, required: true },
  limitReached: { type: Boolean, default: false },
  sending: { type: Boolean, default: false },
  label: { type: String, default: 'Reenviar código' },
  limitMessage: { type: String, default: 'Hoy ya no podemos enviarte más códigos. Inténtalo mañana.' },
})

const emit = defineEmits(['resend'])
const now = ref(nowTimestamp())
let timer

onMounted(() => {
  timer = setInterval(() => {
    now.value = nowTimestamp()
  }, 1000)
})

onUnmounted(() => clearInterval(timer))

const secondsLeft = computed(() => secondsUntil(props.availableAt, now.value))
const countdown = computed(() => formatCountdown(secondsLeft.value))
</script>

<template>
  <p class="flex min-h-12 flex-wrap items-center gap-x-1">
    <template v-if="limitReached">{{ limitMessage }}</template>
    <template v-else>
      ¿No te llegó?
      <span v-if="secondsLeft > 0" class="tabular-nums">{{ label }} en {{ countdown }}</span>
      <button
        v-else
        type="button"
        class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline disabled:opacity-60"
        :disabled="sending"
        @click="emit('resend')"
      >
        {{ sending ? 'Enviando…' : label }}
      </button>
    </template>
  </p>
</template>

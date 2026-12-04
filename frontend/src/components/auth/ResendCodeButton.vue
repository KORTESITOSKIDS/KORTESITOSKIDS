<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
  availableAt: { type: Number, required: true },
  limitReached: { type: Boolean, default: false },
  sending: { type: Boolean, default: false },
})

const emit = defineEmits(['resend'])
const now = ref(Date.now())
let timer

onMounted(() => {
  timer = setInterval(() => {
    now.value = Date.now()
  }, 1000)
})

onUnmounted(() => clearInterval(timer))

const secondsLeft = computed(() => Math.max(0, Math.ceil((props.availableAt - now.value) / 1000)))
const countdown = computed(() => {
  const seconds = secondsLeft.value
  return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`
})
</script>

<template>
  <p class="flex min-h-12 flex-wrap items-center gap-x-1">
    <template v-if="limitReached">Hoy ya no podemos enviarte más códigos. Inténtalo mañana.</template>
    <template v-else>
      ¿No te llegó?
      <span v-if="secondsLeft > 0" class="tabular-nums">Reenviar código en {{ countdown }}</span>
      <button
        v-else
        type="button"
        class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline disabled:opacity-60"
        :disabled="sending"
        @click="emit('resend')"
      >
        {{ sending ? 'Enviando…' : 'Reenviar código' }}
      </button>
    </template>
  </p>
</template>

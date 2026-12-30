<script setup>
// Shared user avatar: shows photo from Google/profile or falls back to the initial from lib/text.
import { computed, ref, watch } from 'vue'
import { avatarOf, initial } from '@/lib/text'
import { useSessionStore } from '@/stores/session'

const props = defineProps({
  user: { type: Object, default: undefined },
  size: { type: String, default: 'md' }, // xs | sm | md | lg | xl | 2xl
  muted: { type: Boolean, default: false }, // deactivated accounts
})

const session = useSessionStore()
const imageFailed = ref(false)
const person = computed(() => (props.user === undefined ? session.user : props.user))
const photo = computed(() => avatarOf(person.value))
const letter = computed(() => initial(person.value?.name) || 'U')
const sizes = {
  xs: 'size-6 text-xs',
  sm: 'size-10 text-base',
  md: 'size-12 text-lg',
  lg: 'size-16 text-2xl',
  xl: 'size-20 text-2xl sm:size-24 sm:text-3xl',
  '2xl': 'size-28 text-3xl sm:size-32',
}

// Without a photo the initial gets a brand color picked from the name, so a person keeps it on every screen.
const TONES = [
  'bg-primary-soft text-primary-hover',
  'bg-yellow text-ink',
  'bg-aqua text-ink',
  'bg-sky text-ink',
  'bg-lime text-ink',
  'bg-orange text-ink',
]
const tone = computed(() => {
  if (props.muted) return 'bg-border text-ink-soft'
  let sum = 0
  for (const char of person.value?.name ?? '') sum = (sum * 31 + char.codePointAt(0)) % 9973
  return TONES[sum % TONES.length]
})

watch(photo, () => {
  imageFailed.value = false
})
</script>

<template>
  <span
    class="grid shrink-0 place-items-center overflow-hidden rounded-full font-bold"
    :class="[sizes[size], tone]"
  >
    <img
      v-if="photo && !imageFailed"
      :src="photo"
      :alt="`Foto de ${person?.name ?? 'usuario'}`"
      referrerpolicy="no-referrer"
      class="size-full object-cover"
      @error="imageFailed = true"
    />
    <span v-else aria-hidden="true">{{ letter }}</span>
  </span>
</template>

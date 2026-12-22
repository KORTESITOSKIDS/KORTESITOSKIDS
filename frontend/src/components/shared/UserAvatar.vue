<script setup>
// Shared user avatar: shows photo from Google/profile or falls back to the initial from lib/text.
import { computed, ref, watch } from 'vue'
import { avatarOf, initial } from '@/lib/text'
import { useSessionStore } from '@/stores/session'

const props = defineProps({
  user: { type: Object, default: undefined },
  size: { type: String, default: 'md' }, // xs | sm | md | lg | xl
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
}

watch(photo, () => {
  imageFailed.value = false
})
</script>

<template>
  <span
    class="grid shrink-0 place-items-center overflow-hidden rounded-full bg-primary-soft font-bold text-primary-hover"
    :class="sizes[size]"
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

<script setup>
// Accessible dialog: closes with Escape or the close button; scroll stays inside it.
import { PhX } from '@phosphor-icons/vue'
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'

defineProps({ title: { type: String, required: true } })
const emit = defineEmits(['close'])
const panel = ref(null)

const onKey = (e) => e.key === 'Escape' && emit('close')

onMounted(async () => {
  document.addEventListener('keydown', onKey)
  await nextTick()
  panel.value?.querySelector('input, select, textarea, button')?.focus()
})
onBeforeUnmount(() => document.removeEventListener('keydown', onKey))
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-ink/50 sm:items-center sm:p-4" @click.self="emit('close')">
      <div
        ref="panel"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
        data-lenis-prevent
        class="max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-lg bg-surface p-5 sm:rounded-lg sm:p-6"
      >
        <div class="mb-4 flex items-center justify-between gap-4">
          <h2 class="text-xl">{{ title }}</h2>
          <button type="button" class="grid size-12 place-items-center rounded-full hover:bg-primary-soft" aria-label="Cerrar" @click="emit('close')">
            <PhX :size="24" aria-hidden="true" />
          </button>
        </div>
        <slot />
      </div>
    </div>
  </Teleport>
</template>

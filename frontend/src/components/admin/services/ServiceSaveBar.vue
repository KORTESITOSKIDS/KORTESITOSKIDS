<script setup>
defineProps({
  dirty: Boolean,
  busy: Boolean,
  saveDisabled: Boolean,
  saveLabel: { type: String, required: true },
})
const emit = defineEmits(['cancel'])
</script>

<template>
  <div class="glass-panel fixed inset-x-3 bottom-[calc(5.75rem+env(safe-area-inset-bottom))] z-20 mx-auto flex max-w-md items-center gap-1 rounded-lg border border-border py-2 pr-2 pl-4 lg:hidden">
    <p role="status" class="flex min-w-0 flex-1 items-center gap-1.5 text-sm leading-tight font-medium" :class="dirty ? 'text-primary-hover' : 'text-ink-soft'">
      <span v-if="dirty" class="size-2 shrink-0 rounded-pill bg-primary" aria-hidden="true" />
      {{ dirty ? 'Cambios sin guardar' : 'Sin cambios' }}
    </p>
    <button
      type="button"
      class="min-h-12 rounded-pill px-3.5 font-semibold text-primary-hover hover:bg-primary-soft disabled:opacity-60"
      :disabled="busy"
      @click="emit('cancel')"
    >
      Cancelar
    </button>
    <button
      type="submit"
      class="min-h-12 rounded-pill bg-primary px-5 font-bold text-surface hover:bg-primary-hover disabled:opacity-60"
      :disabled="busy || saveDisabled"
    >
      {{ saveLabel }}
    </button>
  </div>
</template>

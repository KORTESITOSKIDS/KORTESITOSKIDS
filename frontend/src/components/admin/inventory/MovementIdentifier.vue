<script setup>
import { PhCopy } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  id: { type: String, required: true },
  full: { type: Boolean, default: false },
})
const toast = useToast()

async function copy() {
  try {
    await navigator.clipboard.writeText(props.id)
    toast.success('UUID copiado.')
  } catch {
    toast.error('No se pudo copiar el UUID. Puedes abrir el movimiento y seleccionarlo.')
  }
}
</script>

<template>
  <div class="flex min-w-0 items-center gap-1">
    <RouterLink
      :to="{ name: 'admin-inventory-movements', query: { movement_id: id } }"
      :title="id"
      :aria-label="`Ver movimiento ${id}`"
      class="inline-flex min-h-12 min-w-0 items-center gap-1 text-sm text-primary-hover hover:underline"
    >
      <span class="shrink-0 font-medium">ID</span>
      <span class="wrap-anywhere tabular-nums" :class="{ 'hidden lg:inline': !full }">{{ id }}</span>
      <span v-if="!full" class="tabular-nums lg:hidden">{{ id.slice(0, 4) }}…{{ id.slice(-8) }}</span>
    </RouterLink>
    <button
      type="button"
      class="grid size-12 shrink-0 place-items-center rounded-pill text-primary-hover hover:bg-primary-soft"
      :aria-label="`Copiar UUID ${id}`"
      title="Copiar UUID"
      @click="copy"
    >
      <PhCopy :size="18" aria-hidden="true" />
    </button>
  </div>
</template>

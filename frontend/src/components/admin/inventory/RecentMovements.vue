<script setup>
import { storeToRefs } from 'pinia'
import { computed, watch } from 'vue'
import { RouterLink } from 'vue-router'
import MovementRows from '@/components/admin/inventory/MovementRows.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { movements, movementsVersion, movementsError: error } = storeToRefs(store)
const toast = useToast()
const latest = computed(() => movements.value[store.movementsKey('', 1)]?.items.slice(0, 5) ?? null)
const load = () => store.loadMovements()

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})

// The store answers from its copy unless there is a new movement.
watch(movementsVersion, load, { immediate: true })
</script>

<template>
  <section class="rounded-md border border-border bg-surface p-4 sm:p-5" aria-labelledby="recent-movements-title">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
      <h2 id="recent-movements-title" class="text-xl">Últimos movimientos</h2>
      <p class="text-sm text-ink-soft">Solo el administrador registra entradas, salidas y ajustes.</p>
    </div>

    <AppButton v-if="error && !latest" variant="secondary" class="mt-4" @click="load">Reintentar</AppButton>
    <div v-else-if="!latest" role="status" class="mt-4 space-y-2">
      <span class="sr-only">Cargando movimientos…</span>
      <span v-for="row in 5" :key="row" aria-hidden="true" class="block h-14 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <p v-else-if="!latest.length" class="py-6 text-center text-ink-soft">Aún no hay movimientos.</p>
    <template v-else>
      <MovementRows class="mt-2" :movements="latest" show-product />
      <RouterLink :to="{ name: 'admin-inventory-history' }" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline">Ver todo el historial</RouterLink>
    </template>
  </section>
</template>

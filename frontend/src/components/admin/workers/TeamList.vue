<script setup>
import { PhCaretRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { useWorkerStore } from '@/stores/worker'
import { useToast } from '@/composables/useToast'
import { roleLabel } from '@/lib/team'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TeamStatusBadge from '@/components/admin/workers/TeamStatusBadge.vue'

const workerStore = useWorkerStore()
const { team, teamLoading, teamError } = storeToRefs(workerStore)
const toast = useToast()

const firstLoad = computed(() => teamLoading.value && !team.value.length)
const failed = computed(() => Boolean(teamError.value) && !team.value.length)

function load() {
  workerStore.loadTeam()
}

watch(teamError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})
onMounted(load)
</script>

<template>
  <section aria-labelledby="team-title" class="space-y-3">
    <h2 id="team-title" class="sr-only">Personas del equipo</h2>

    <ul v-if="firstLoad" class="space-y-2" role="status">
      <li v-for="row in 4" :key="row" class="flex items-center gap-3 rounded-md border border-border bg-surface p-3 sm:p-4">
        <span class="size-12 shrink-0 rounded-full bg-primary-soft motion-safe:animate-pulse" />
        <span class="min-w-0 flex-1 space-y-2">
          <span class="block h-5 w-40 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <span class="block h-4 w-56 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </span>
      </li>
      <li class="sr-only">Cargando el equipo</li>
    </ul>

    <div v-else-if="failed" class="flex flex-wrap items-center gap-3 rounded-md bg-surface p-6">
      <p class="text-ink-soft">No pudimos cargar el equipo.</p>
      <AppButton variant="secondary" @click="load">Reintentar</AppButton>
    </div>

    <p v-else-if="!team.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      Todavía no hay nadie en el equipo. Toca «Invitar» para sumar a la primera persona.
    </p>

    <ul v-else class="space-y-2" :aria-busy="teamLoading">
      <li v-for="person in team" :key="person.id">
        <RouterLink
          :to="{ name: 'admin-worker', params: { id: person.id } }"
          class="flex items-center gap-3 rounded-md border border-border bg-surface p-3 transition-colors hover:border-primary focus-visible:outline-2 focus-visible:outline-primary sm:p-4"
        >
          <UserAvatar :user="person" size="md" />
          <span class="min-w-0 flex-1">
            <span class="block truncate text-lg font-semibold">{{ person.name }}</span>
            <span class="block truncate text-sm text-ink-soft">{{ person.email }}</span>
            <span class="mt-1 flex flex-wrap items-center gap-2">
              <span class="text-sm font-medium">{{ roleLabel(person) }}</span>
              <TeamStatusBadge :status="person.status" />
            </span>
          </span>
          <PhCaretRight :size="20" class="shrink-0 text-ink-soft" aria-hidden="true" />
        </RouterLink>
      </li>
    </ul>
  </section>
</template>

<script setup>
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useWorkerStore } from '@/stores/worker'
import { useToast } from '@/composables/useToast'
import { filterFromQuery, filterQuery, filterTeam, groupTeam, teamFilterChips } from '@/lib/team'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TeamFilters from '@/components/admin/workers/TeamFilters.vue'
import TeamSection from '@/components/admin/workers/TeamSection.vue'

const workerStore = useWorkerStore()
const { team, teamLoading, teamError } = storeToRefs(workerStore)
const toast = useToast()

const route = useRoute()
const router = useRouter()

const firstLoad = computed(() => teamLoading.value && !team.value.length)
const failed = computed(() => Boolean(teamError.value) && !team.value.length)

// The filters live in the address, so they are still there when coming back from a person.
const search = ref(typeof route.query.search === 'string' ? route.query.search : '')
const filter = ref(filterFromQuery(route.query))
const showInactive = ref(false)

const chips = computed(() => teamFilterChips(team.value, search.value))
const visible = computed(() => filterTeam(team.value, { search: search.value, filter: filter.value }))
const sections = computed(() => groupTeam(visible.value))
const countLabel = computed(() => `${visible.value.length} ${visible.value.length === 1 ? 'persona' : 'personas'}`)

// «Desactivados» starts folded, unless it is all the filters found.
const folds = (section) => section.key === 'inactive' && sections.value.length > 1

watch(chips, (list) => {
  if (team.value.length && !list.some((chip) => chip.value === filter.value)) filter.value = ''
})
watch([search, filter], () => {
  router.replace({
    query: { ...route.query, search: search.value.trim() || undefined, ...filterQuery(filter.value) },
  })
})

function clearFilters() {
  search.value = ''
  filter.value = ''
}

function load() {
  workerStore.loadTeam()
}

watch(teamError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})
onMounted(load)
</script>

<template>
  <section aria-labelledby="team-title" class="space-y-4">
    <h2 id="team-title" class="sr-only">Personas del equipo</h2>

    <div v-if="firstLoad" role="status" class="space-y-3">
      <span class="sr-only">Cargando el equipo</span>
      <span class="block h-6 w-32 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      <ul
        class="divide-y divide-border overflow-hidden rounded-md border border-border bg-surface md:grid md:grid-cols-2 md:gap-4 md:divide-y-0 md:overflow-visible md:rounded-none md:border-0 md:bg-transparent lg:grid-cols-3"
      >
        <li
          v-for="row in 6"
          :key="row"
          class="flex items-center gap-3 p-3 md:gap-4 md:rounded-md md:border md:border-border md:bg-surface md:p-4"
        >
          <span class="size-12 shrink-0 rounded-full bg-primary-soft motion-safe:animate-pulse" />
          <span class="min-w-0 flex-1 space-y-2">
            <span class="block h-5 w-36 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <span class="block h-4 w-24 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          </span>
        </li>
      </ul>
    </div>

    <div v-else-if="failed" class="flex flex-wrap items-center gap-3 rounded-md bg-surface p-6">
      <p class="text-ink-soft">No pudimos cargar el equipo.</p>
      <AppButton variant="secondary" @click="load">Reintentar</AppButton>
    </div>

    <p v-else-if="!team.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      Todavía no hay nadie en el equipo. Toca «Invitar» para sumar a la primera persona.
    </p>

    <template v-else>
      <TeamFilters v-model:search="search" v-model:filter="filter" :chips="chips" />

      <p class="sr-only" aria-live="polite">{{ countLabel }}</p>

      <div v-if="!visible.length" class="space-y-3 rounded-md bg-surface p-6 text-center">
        <p class="text-ink-soft">Nadie coincide con estos filtros.</p>
        <AppButton variant="secondary" @click="clearFilters">Quitar filtros</AppButton>
      </div>

      <div v-else class="space-y-6" :aria-busy="teamLoading">
        <TeamSection
          v-for="section in sections"
          :key="section.key"
          :section-key="section.key"
          :title="section.title"
          :people="section.people"
          :collapsible="folds(section)"
          :open="!folds(section) || showInactive"
          @toggle="showInactive = !showInactive"
        />
      </div>
    </template>
  </section>
</template>

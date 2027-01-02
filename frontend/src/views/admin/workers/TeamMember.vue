<script setup>
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useWorkerStore } from '@/stores/worker'
import { useToast } from '@/composables/useToast'
import { isInvited } from '@/lib/team'
import TeamMemberAccess from '@/components/admin/workers/TeamMemberAccess.vue'
import TeamMemberDetails from '@/components/admin/workers/TeamMemberDetails.vue'
import TeamMemberEditSheet from '@/components/admin/workers/TeamMemberEditSheet.vue'
import TeamMemberInvitation from '@/components/admin/workers/TeamMemberInvitation.vue'
import TeamMemberSchedule from '@/components/admin/workers/TeamMemberSchedule.vue'
import PhotoSheet from '@/components/shared/PhotoSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import AppTabs from '@/components/ui/navigation/AppTabs.vue'
import Breadcrumbs from '@/components/ui/navigation/Breadcrumbs.vue'

// Workers also have their week; admins don't attend clients, so their page has no tabs.
const TABS = [
  { key: 'details', label: 'Datos' },
  { key: 'schedule', label: 'Horario' },
]

const props = defineProps({
  id: { type: String, required: true },
})

const route = useRoute()
const router = useRouter()
const toast = useToast()
const workerStore = useWorkerStore()
const { member, memberLoading, memberError } = storeToRefs(workerStore)
const editing = ref(false)
const choosingPhoto = ref(false)

const person = computed(() => (member.value?.id === props.id ? member.value : null))
const hasSchedule = computed(() => person.value?.role === 'worker')
// The open tab lives in the URL (?tab=schedule).
const activeTab = computed({
  get: () => (hasSchedule.value && route.query.tab === 'schedule' ? 'schedule' : 'details'),
  set: (tab) => router.replace({ query: { ...route.query, tab } }),
})
const breadcrumbs = computed(() => [
  { label: 'Administración', to: { name: 'admin-summary' } },
  { label: 'Equipo', to: { name: 'admin-workers' } },
  { label: person.value?.name ?? 'Persona' },
])

function load() {
  workerStore.loadMember(props.id)
}

function loadPhoto() {
  return workerStore.loadMemberPhoto(props.id)
}

function savePhoto(image, onUploadProgress) {
  return workerStore.saveMemberPhoto(props.id, image, onUploadProgress)
}

function goToTeam() {
  router.push({ name: 'admin-workers' })
}

watch(memberError, (message) => {
  if (message) toast.error(message)
})
watch(() => props.id, load, { immediate: true })
</script>

<template>
  <div class="space-y-4">
    <div>
      <PageTitle :title="person?.name ?? 'Persona del equipo'" />
      <Breadcrumbs :items="breadcrumbs" />
    </div>

    <div v-if="memberLoading && !person" class="grid gap-4 lg:grid-cols-[2fr_1fr]" role="status">
      <div class="h-96 rounded-md bg-sand motion-safe:animate-pulse" />
      <div class="h-56 rounded-md bg-sand motion-safe:animate-pulse" />
      <span class="sr-only">Cargando los datos de la persona</span>
    </div>

    <div v-else-if="!person" class="flex flex-wrap gap-2">
      <AppButton variant="secondary" @click="goToTeam">Volver al equipo</AppButton>
      <AppButton @click="load">Reintentar</AppButton>
    </div>

    <template v-else>
      <AppTabs v-if="hasSchedule" v-model="activeTab" :tabs="TABS" id-prefix="member" :label="`Página de ${person.name}`" />
      <div
        v-show="activeTab === 'details'"
        id="member-panel-details"
        :role="hasSchedule ? 'tabpanel' : undefined"
        :aria-labelledby="hasSchedule ? 'member-tab-details' : undefined"
        class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]"
      >
        <TeamMemberDetails :person="person" @edit="editing = true" @photo="choosingPhoto = true" />
        <TeamMemberInvitation v-if="isInvited(person)" :person="person" @canceled="goToTeam" />
        <TeamMemberAccess v-else :person="person" />
      </div>
      <div v-if="hasSchedule" v-show="activeTab === 'schedule'" id="member-panel-schedule" role="tabpanel" aria-labelledby="member-tab-schedule">
        <TeamMemberSchedule :person="person" />
      </div>
    </template>

    <TeamMemberEditSheet v-if="person" v-model:open="editing" :person="person" />
    <PhotoSheet v-if="person" v-model:open="choosingPhoto" :title="`Foto de ${person.name}`" :photo="person.avatar" :load="loadPhoto" :save="savePhoto" />
  </div>
</template>

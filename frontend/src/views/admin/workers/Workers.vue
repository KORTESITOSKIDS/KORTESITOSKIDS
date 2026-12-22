<script setup>
import { PhPlus, PhTag } from '@phosphor-icons/vue'
import { ref } from 'vue'
import InviteSheet from '@/components/admin/workers/InviteSheet.vue'
import TeamList from '@/components/admin/workers/TeamList.vue'
import WorkerTypesSheet from '@/components/admin/workers/WorkerTypesSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'

const inviting = ref(false)
const editingTypes = ref(false)
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Equipo" subtitle="Trabajadores, sus servicios y su horario.">
      <div class="flex flex-wrap gap-2">
        <AppButton variant="secondary" @click="editingTypes = true">
          <PhTag :size="20" aria-hidden="true" />
          Tipos
        </AppButton>
        <AppButton @click="inviting = true">
          <PhPlus :size="20" weight="bold" aria-hidden="true" />
          Invitar
        </AppButton>
      </div>
    </PageTitle>
    <TeamList />
    <InviteSheet v-model:open="inviting" />
    <WorkerTypesSheet v-model:open="editingTypes" />
  </div>
</template>

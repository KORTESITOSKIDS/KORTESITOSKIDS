<script setup>
import { PhPlus } from '@phosphor-icons/vue'
import { ref } from 'vue'
import InviteSheet from '@/components/admin/workers/InviteSheet.vue'
import WorkerAdminList from '@/components/admin/workers/WorkerAdminList.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'

const inviting = ref(false)
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Equipo" subtitle="Trabajadores, sus servicios y su horario.">
      <AppButton @click="inviting = true">
        <PhPlus :size="20" weight="bold" aria-hidden="true" />
        Invitar
      </AppButton>
    </PageTitle>
    <WorkerAdminList />
    <InviteSheet v-model:open="inviting" />
  </div>
</template>

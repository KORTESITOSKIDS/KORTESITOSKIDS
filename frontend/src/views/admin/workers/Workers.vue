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
    <!-- The subtitle goes under the row so the buttons fit next to the title on phones. -->
    <div class="space-y-1">
      <PageTitle title="Equipo">
        <div class="flex gap-2">
          <AppButton variant="secondary" class="max-sm:w-13 max-sm:px-0" @click="editingTypes = true">
            <PhTag :size="20" aria-hidden="true" />
            <span class="max-sm:sr-only">Tipos</span>
          </AppButton>
          <AppButton @click="inviting = true">
            <PhPlus :size="20" weight="bold" aria-hidden="true" />
            Invitar
          </AppButton>
        </div>
      </PageTitle>
      <p class="text-ink-soft">Administradores y trabajadores del local.</p>
    </div>
    <TeamList />
    <InviteSheet v-model:open="inviting" />
    <WorkerTypesSheet v-model:open="editingTypes" />
  </div>
</template>

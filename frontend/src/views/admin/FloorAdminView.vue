<script setup>
import { PhFloppyDisk, PhPencilSimpleLine } from '@phosphor-icons/vue'
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { getFloor, onExternalChange, saveFloorLayout } from '../../api'
import AssignPanel from '../../components/floor/AssignPanel.vue'
import FloorLegend from '../../components/floor/FloorLegend.vue'
import FloorMap from '../../components/floor/FloorMap.vue'
import AppButton from '../../components/ui/AppButton.vue'
import PageTitle from '../../components/ui/PageTitle.vue'

const floor = ref(null)
const editing = ref(false)
const draft = ref(null) // layout being edited
const selectedId = ref(null)
const mapKey = ref(0) // remount the canvas to drop unsaved drags

const load = async () => (floor.value = await getFloor())

function startEdit() {
  draft.value = JSON.parse(JSON.stringify(floor.value.layout))
  selectedId.value = null
  editing.value = true
}

function cancelEdit() {
  editing.value = false
  mapKey.value++
}

async function saveEdit() {
  await saveFloorLayout(draft.value)
  editing.value = false
  await load()
}

function moveStation({ workerId, x, y }) {
  Object.assign(draft.value.stations.find((s) => s.workerId === workerId), { x, y })
}

function moveZone({ id, x, y }) {
  Object.assign(draft.value.zones.find((z) => z.id === id), { x, y })
}

// Live: refresh when another tab changes data (a worker finishes) and every 30 s (minutes, upcoming bookings).
let timer = null
let stopSync = null
onMounted(() => {
  load()
  timer = setInterval(() => !editing.value && load(), 30000)
  stopSync = onExternalChange(() => !editing.value && load())
})
onBeforeUnmount(() => {
  clearInterval(timer)
  stopSync?.()
})
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Mapa del local" subtitle="El estado del equipo en vivo. Toca un puesto para asignarle un cliente.">
      <template v-if="floor">
        <AppButton v-if="!editing" variant="secondary" @click="startEdit">
          <PhPencilSimpleLine :size="20" aria-hidden="true" /> Editar plano
        </AppButton>
        <div v-else class="flex gap-2">
          <AppButton variant="secondary" @click="cancelEdit">Cancelar</AppButton>
          <AppButton @click="saveEdit"><PhFloppyDisk :size="20" aria-hidden="true" /> Guardar plano</AppButton>
        </div>
      </template>
    </PageTitle>

    <p v-if="editing" role="status" class="rounded-sm bg-yellow p-3 font-medium text-ink">
      Arrastra los puestos y las zonas a su lugar. Toca "Guardar plano" para conservar los cambios.
    </p>

    <div v-if="floor" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
      <div class="min-w-0 space-y-3">
        <FloorMap
          :key="mapKey"
          :layout="editing ? draft : floor.layout"
          :workers="floor.workers"
          :editing="editing"
          :selected-id="selectedId"
          @select="selectedId = $event"
          @move-station="moveStation"
          @move-zone="moveZone"
        />
        <FloorLegend />
      </div>
      <AssignPanel
        v-if="!editing"
        v-model:selected-id="selectedId"
        :services="floor.services"
        :workers="floor.workers"
        :todays="floor.todays"
        @assigned="load"
      />
    </div>
  </div>
</template>

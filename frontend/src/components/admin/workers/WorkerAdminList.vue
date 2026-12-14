<script setup>
import { PhPencilSimple, PhPlus } from '@phosphor-icons/vue'
import { onMounted, ref } from 'vue'
import { listServices } from '@/services/serviceService'
import { listWorkers } from '@/services/workerService'
import AppButton from '@/components/ui/controls/AppButton.vue'
import StarRating from '@/components/ui/display/StarRating.vue'
import WorkerAvatar from '@/components/shared/WorkerAvatar.vue'
import WorkerForm from '@/components/admin/workers/WorkerForm.vue'

const workers = ref([])
const services = ref([])
const editing = ref(undefined) // undefined = closed, null = new, object = edit

async function load() {
  ;[workers.value, services.value] = await Promise.all([listWorkers(), listServices()])
}

function onSaved() {
  editing.value = undefined
  load()
}

onMounted(load)
</script>

<template>
  <div class="space-y-4">
    <AppButton @click="editing = null"><PhPlus :size="20" weight="bold" aria-hidden="true" /> Nuevo trabajador</AppButton>

    <ul class="grid gap-2 md:grid-cols-2">
      <li v-for="w in workers" :key="w.id" class="flex items-center gap-3 rounded-md border border-border bg-surface p-4">
        <WorkerAvatar :worker="w" size="sm" />
        <div class="min-w-0 flex-1">
          <p class="text-lg font-semibold">
            {{ w.name }}
            <span v-if="!w.active" class="ml-1 rounded-pill bg-bg px-2 py-0.5 text-xs font-medium text-ink-soft">Inactivo</span>
          </p>
          <p class="text-sm text-ink-soft">{{ w.role }} · {{ w.schedule.start }} a {{ w.schedule.end }} · {{ w.serviceIds.length }} servicios</p>
          <StarRating :rating="w.rating" show-always class="mt-1" />
        </div>
        <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover" :aria-label="`Editar ${w.name}`" @click="editing = w">
          <PhPencilSimple :size="20" aria-hidden="true" />
        </button>
      </li>
    </ul>

    <WorkerForm v-if="editing !== undefined" :worker="editing" :services="services" @close="editing = undefined" @saved="onSaved" />
  </div>
</template>

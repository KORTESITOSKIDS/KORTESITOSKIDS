<script setup>
import { PhLock } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted } from 'vue'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import WorkerSelectionSkeleton from '@/components/admin/services/WorkerSelectionSkeleton.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useServiceStore } from '@/stores/service'

const model = defineModel({ type: Array, required: true })
const props = defineProps({
  error: { type: String, default: '' },
  assignedWorkers: { type: Array, default: () => [] },
})

const store = useServiceStore()
const { workerOptions: workers, workersLoaded: loaded, workersLoading: requesting, workersError: loadError } = storeToRefs(store)
const loading = computed(() => requesting.value && !loaded.value)
const toast = useToast()
const options = computed(() => {
  const available = new Set(workers.value.map((worker) => worker.id))
  return [
    ...workers.value,
    ...props.assignedWorkers.filter((worker) => !available.has(worker.id))
      .map((worker) => ({ ...worker, assignable: false })),
  ]
})

async function loadWorkers() {
  await store.loadWorkerOptions()
  if (loadError.value) toast.error(loadError.value)
}

onMounted(loadWorkers)
</script>

<template>
  <fieldset
    class="min-w-0 rounded-md border bg-surface p-4 lg:p-6"
    :class="error ? 'border-error' : 'border-border'"
    :aria-invalid="error ? 'true' : undefined"
    :aria-describedby="error ? 'service-workers-error' : undefined"
    tabindex="-1"
  >
    <legend class="sr-only">Trabajadores que realizan este servicio</legend>
    <div class="mb-4 flex items-center justify-between gap-3">
      <h2 class="text-xl font-medium">Quién lo realiza</h2>
      <span v-if="options.length" class="shrink-0 rounded-pill bg-primary-soft px-2.5 py-0.5 text-sm font-semibold text-primary-hover">{{ model.length }} de {{ options.length }}</span>
    </div>
    <AppButton v-if="loadError" class="mb-3" type="button" variant="secondary" @click="loadWorkers">Reintentar trabajadores</AppButton>
    <WorkerSelectionSkeleton v-if="loading" />
    <p v-else-if="!loadError && !options.length" class="text-ink-soft">Todavía no hay trabajadores disponibles.</p>
    <div v-else-if="options.length" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-1">
      <label
        v-for="worker in options"
        :key="worker.id"
        class="flex min-h-16 cursor-pointer items-center gap-3 rounded-sm border p-3"
        :class="[
          worker.assignable === false ? 'border-dashed' : '',
          model.includes(worker.id) ? 'border-primary bg-primary-soft' : 'border-border bg-surface',
        ]"
      >
        <input
          v-model="model"
          type="checkbox"
          :value="worker.id"
          class="size-5 shrink-0 accent-primary"
        />
        <UserAvatar :user="worker" size="sm" aria-hidden="true" />
        <span class="min-w-0">
          <span class="block wrap-break-word font-medium">{{ worker.name }}</span>
          <span class="block text-sm text-ink-soft">{{ worker.worker_type?.name }}</span>
          <span v-if="worker.assignable === false" class="flex items-center gap-1 text-sm text-ink-soft">
            <PhLock :size="14" class="shrink-0" aria-hidden="true" /> Cuenta inactiva
          </span>
        </span>
      </label>
    </div>
    <span v-if="error" id="service-workers-error" class="sr-only">{{ error }}</span>
  </fieldset>
</template>

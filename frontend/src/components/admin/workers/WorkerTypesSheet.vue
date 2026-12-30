<script setup>
import { PhTag } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useWorkerStore } from '@/stores/worker'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import WorkerTypeRow from '@/components/admin/workers/WorkerTypeRow.vue'

const open = defineModel('open', { type: Boolean, default: false })
const workerStore = useWorkerStore()
const { types, typesLoading, typesError } = storeToRefs(workerStore)
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const name = ref('')
const nameError = ref('')
const adding = ref(false)

const firstLoad = computed(() => typesLoading.value && !types.value.length)
const failed = computed(() => Boolean(typesError.value) && !types.value.length)

// Asked again on open, so the people count is current.
function load() {
  workerStore.loadTypes({ force: true })
}

watch(open, (isOpen) => {
  if (!isOpen) return
  name.value = ''
  nameError.value = ''
  load()
})

watch(typesError, (message) => {
  if (message && open.value) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})

async function add() {
  if (adding.value) return

  const clean = name.value.trim()
  if (!clean) {
    nameError.value = 'Escribe el nombre del tipo.'
    return reportErrors({ name: [nameError.value] }, form.value, { message: nameError.value })
  }

  adding.value = true
  try {
    toast.success(await workerStore.saveType(null, { name: clean }))
    name.value = ''
  } catch (cause) {
    nameError.value = cause.fields?.name?.[0] ?? ''
    if (nameError.value) reportErrors(cause.fields, form.value, { message: cause.message })
    else toast.error(cause.message)
  } finally {
    adding.value = false
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Tipos de trabajador" tall :can-close="!adding">
    <p class="mb-4 text-ink-soft">
      Un tipo apagado no se puede elegir para personas nuevas. Quien ya lo tiene, lo conserva.
    </p>

    <ul v-if="firstLoad" class="space-y-2" role="status">
      <li v-for="row in 3" :key="row" class="h-30 rounded-md bg-primary-soft motion-safe:animate-pulse" />
      <li class="sr-only">Cargando los tipos</li>
    </ul>

    <div v-else-if="failed" class="flex flex-wrap items-center gap-3">
      <p class="text-ink-soft">No pudimos cargar los tipos.</p>
      <AppButton variant="secondary" @click="load">Reintentar</AppButton>
    </div>

    <p v-else-if="!types.length" class="rounded-md bg-primary-soft p-6 text-center">
      Todavía no hay tipos. Escribe el primero abajo.
    </p>

    <ul v-else class="space-y-2">
      <WorkerTypeRow v-for="type in types" :key="type.id" :type="type" />
    </ul>

    <template #footer>
      <form ref="form" class="space-y-3" novalidate @submit.prevent="add">
        <TextField
          id="new-type-name"
          v-model="name"
          label="Nuevo tipo"
          :icon="PhTag"
          :error="nameError"
          placeholder="Por ejemplo, Manicurista"
          maxlength="100"
          autocomplete="off"
          @input="nameError = ''"
        />
        <AppButton block type="submit" :disabled="adding" class="disabled:opacity-60">
          {{ adding ? 'Creando…' : 'Crear tipo' }}
        </AppButton>
      </form>
    </template>
  </BottomSheet>
</template>

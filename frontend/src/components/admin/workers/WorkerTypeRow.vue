<script setup>
import { PhPencilSimple, PhTrash } from '@phosphor-icons/vue'
import { computed, ref, watch } from 'vue'
import { useWorkerStore } from '@/stores/worker'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'

const props = defineProps({
  type: { type: Object, required: true },
})

const workerStore = useWorkerStore()
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const mode = ref('view') // view | rename | delete
const name = ref('')
const nameError = ref('')
const active = ref(props.type.active)
const busy = ref(false)

const people = computed(() => {
  const count = props.type.workers_count ?? 0
  if (!count) return 'Nadie lo tiene'
  return count === 1 ? '1 persona lo tiene' : `${count} personas lo tienen`
})

watch(() => props.type.active, (value) => {
  active.value = value
})

function startRename() {
  name.value = props.type.name
  nameError.value = ''
  mode.value = 'rename'
}

async function run(action) {
  if (busy.value) return false
  busy.value = true
  try {
    toast.success(await action())
    return true
  } catch (cause) {
    nameError.value = cause.fields?.name?.[0] ?? ''
    if (nameError.value) reportErrors(cause.fields, form.value, { message: cause.message })
    else toast.error(cause.message)
    return false
  } finally {
    busy.value = false
  }
}

async function toggle(value) {
  active.value = value
  const saved = await run(() => workerStore.saveType(props.type.id, { name: props.type.name, active: value }))
  if (!saved) active.value = props.type.active
}

async function rename() {
  const clean = name.value.trim()
  if (!clean) {
    nameError.value = 'Escribe el nombre del tipo.'
    return reportErrors({ name: [nameError.value] }, form.value, { message: nameError.value })
  }
  if (await run(() => workerStore.saveType(props.type.id, { name: clean }))) mode.value = 'view'
}

async function remove() {
  if (!(await run(() => workerStore.deleteType(props.type.id)))) mode.value = 'view'
}
</script>

<template>
  <li class="rounded-md border border-border bg-surface p-3" :aria-busy="busy">
    <form v-if="mode === 'rename'" ref="form" class="space-y-3" novalidate @submit.prevent="rename">
      <TextField
        :id="`type-name-${type.id}`"
        v-model="name"
        label="Nombre del tipo"
        :error="nameError"
        maxlength="100"
        autocomplete="off"
        @input="nameError = ''"
      />
      <div class="flex flex-wrap justify-end gap-2">
        <AppButton variant="secondary" :disabled="busy" @click="mode = 'view'">Cancelar</AppButton>
        <AppButton type="submit" :disabled="busy" class="disabled:opacity-60">{{ busy ? 'Guardando…' : 'Guardar' }}</AppButton>
      </div>
    </form>

    <div v-else-if="mode === 'delete'" class="space-y-3">
      <p>¿Borrar el tipo «{{ type.name }}»?</p>
      <div class="flex flex-wrap justify-end gap-2">
        <AppButton variant="secondary" :disabled="busy" @click="mode = 'view'">No</AppButton>
        <AppButton :disabled="busy" class="disabled:opacity-60" @click="remove">{{ busy ? 'Borrando…' : 'Borrar' }}</AppButton>
      </div>
    </div>

    <div v-else class="space-y-1">
      <ToggleSwitch :model-value="active" :label="type.name" :description="active ? people : `Apagado. ${people}.`" @update:model-value="toggle" />
      <div class="flex flex-wrap gap-2">
        <button
          type="button"
          class="inline-flex min-h-12 items-center gap-1.5 rounded-pill px-3 text-sm font-medium text-primary-hover hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-primary"
          @click="startRename"
        >
          <PhPencilSimple :size="20" aria-hidden="true" />
          Cambiar nombre
        </button>
        <button
          v-if="!type.workers_count"
          type="button"
          class="inline-flex min-h-12 items-center gap-1.5 rounded-pill px-3 text-sm font-medium text-error hover:bg-error-bg focus-visible:outline-2 focus-visible:outline-primary"
          @click="mode = 'delete'"
        >
          <PhTrash :size="20" aria-hidden="true" />
          Borrar
        </button>
      </div>
    </div>
  </li>
</template>

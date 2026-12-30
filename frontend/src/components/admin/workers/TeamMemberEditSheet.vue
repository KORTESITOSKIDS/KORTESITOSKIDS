<script setup>
import { PhUser } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, watch } from 'vue'
import { useWorkerStore } from '@/stores/worker'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { errorSummary, hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import DropdownField from '@/components/ui/forms/DropdownField.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const FIELD_NAMES = { name: 'el nombre', worker_type_id: 'el tipo', bio: 'la descripción' }
const BIO_MAX = 160

const props = defineProps({
  person: { type: Object, required: true },
})

const open = defineModel('open', { type: Boolean, default: false })
const workerStore = useWorkerStore()
const { activeTypes, typesLoading, typesError } = storeToRefs(workerStore)
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const saving = ref(false)
const errors = ref({})
const draft = ref({ name: '', worker_type_id: null, bio: '' })

const isWorker = computed(() => props.person.role === 'worker')
// A turned-off type stays on the list only for whoever already has it.
const typeOptions = computed(() => {
  const options = activeTypes.value.map((type) => ({ value: type.id, label: type.name }))
  const current = props.person.worker_type
  if (current && !options.some((option) => option.value === current.id)) {
    options.unshift({ value: current.id, label: `${current.name} (apagado)` })
  }
  return options
})

function clear(field) {
  delete errors.value[field]
}

watch(open, (isOpen) => {
  if (!isOpen) return
  draft.value = { name: props.person.name, worker_type_id: props.person.worker_type?.id ?? null, bio: props.person.bio ?? '' }
  errors.value = {}
  if (isWorker.value) workerStore.loadTypes()
})

function report(found, message = errorSummary(found, FIELD_NAMES)) {
  return reportErrors(found, form.value, { message })
}

async function save() {
  if (saving.value) return

  const name = draft.value.name.trim()
  errors.value = name ? {} : { name: ['Escribe el nombre.'] }
  if (hasErrors(errors.value)) return report(errors.value)

  saving.value = true
  try {
    const details = isWorker.value
      ? { name, worker_type_id: draft.value.worker_type_id, bio: draft.value.bio.trim() || null }
      : { name }
    toast.success(await workerStore.updateMember(props.person.id, details))
    open.value = false
  } catch (cause) {
    errors.value = cause.fields ?? {}
    if (hasErrors(errors.value)) report(errors.value, cause.message)
    else toast.error(cause.message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Editar datos" :can-close="!saving">
    <form id="member-edit-form" ref="form" class="space-y-4" :aria-busy="saving" novalidate @submit.prevent="save">
      <TextField
        id="member-name"
        v-model="draft.name"
        label="Nombre"
        :icon="PhUser"
        :error="errors.name?.[0]"
        name="name"
        autocomplete="off"
        maxlength="255"
        @input="clear('name')"
      />

      <template v-if="isWorker">
        <div v-if="typesLoading && !activeTypes.length" role="status">
          <span class="field-label">Tipo de trabajador</span>
          <div class="min-h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
          <span class="sr-only">Cargando los tipos de trabajador</span>
        </div>
        <DropdownField
          v-else
          id="member-worker_type_id"
          v-model="draft.worker_type_id"
          label="Tipo de trabajador"
          :options="typeOptions"
          :disabled="Boolean(typesError) && !activeTypes.length"
          :error="errors.worker_type_id?.[0]"
          @update:model-value="clear('worker_type_id')"
        />

        <div>
          <label for="member-bio" class="field-label">Descripción</label>
          <textarea
            id="member-bio"
            v-model="draft.bio"
            class="field resize-y py-3"
            :class="errors.bio ? 'border-error' : 'focus:border-primary'"
            :aria-invalid="errors.bio ? 'true' : undefined"
            :aria-describedby="errors.bio ? 'member-bio-help member-bio-error' : 'member-bio-help'"
            :maxlength="BIO_MAX"
            placeholder="Ej. Especialista en cortes para bebés. Paciente y divertida."
            rows="3"
            @input="clear('bio')"
          />
          <p id="member-bio-help" class="mt-1 flex justify-between gap-3 text-sm text-ink-soft">
            <span>Una frase corta que verán los clientes junto a su foto.</span>
            <span class="shrink-0 tabular-nums">{{ draft.bio.length }}/{{ BIO_MAX }}</span>
          </p>
          <span v-if="errors.bio" id="member-bio-error" class="sr-only">{{ errors.bio[0] }}</span>
        </div>
      </template>

      <p class="text-sm text-ink-soft">El correo no se cambia aquí: es con el que la persona entra a la app.</p>
    </form>

    <template #footer>
      <AppButton block type="submit" form="member-edit-form" :disabled="saving" class="disabled:opacity-60">
        {{ saving ? 'Guardando…' : 'Guardar cambios' }}
      </AppButton>
    </template>
  </BottomSheet>
</template>

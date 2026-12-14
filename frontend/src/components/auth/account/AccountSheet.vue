<script setup>
import { storeToRefs } from 'pinia'
import { computed, ref, useId, watch } from 'vue'
import { onBeforeRouteLeave, onBeforeRouteUpdate } from 'vue-router'
import { useSessionStore } from '@/stores/session'
import { useToast } from '@/composables/useToast'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import AccountDetailsForm from '@/components/auth/account/AccountDetailsForm.vue'
import ChangePasswordForm from '@/components/auth/account/ChangePasswordForm.vue'

const props = defineProps({
  section: { type: String, default: null }, // details | password; null keeps the sheet closed
})

const emit = defineEmits(['close'])

const { user } = storeToRefs(useSessionStore())
const toast = useToast()
const formId = useId()
const shown = ref(props.section ?? 'details')
const state = ref({ dirty: false, saving: false })
let allowClose = false

const open = computed({
  get: () => props.section !== null,
  set: (value) => value || emit('close'),
})
const isDetails = computed(() => shown.value === 'details')
const passwordTitle = computed(() => (user.value.has_password ? 'Cambiar contraseña' : 'Crear contraseña'))
const title = computed(() => (isDetails.value ? 'Mis datos' : passwordTitle.value))
const action = computed(() => (isDetails.value ? 'Guardar cambios' : passwordTitle.value))

watch(
  () => props.section,
  (section) => {
    if (section) return (shown.value = section)
    allowClose = false
    state.value = { dirty: false, saving: false }
  },
)

function warnUnsaved() {
  if (state.value.saving) return
  toast.warning('Tienes cambios sin guardar.', {
    id: 'unsaved-changes',
    action: { label: 'Descartar', onClick: closeAnyway },
  })
}

function closeAnyway() {
  allowClose = true
  emit('close')
}

// Also catches the phone's back gesture.
function guardChanges() {
  if (allowClose || !state.value.dirty) return true
  warnUnsaved()
  return false
}

onBeforeRouteUpdate(guardChanges)
onBeforeRouteLeave(guardChanges)
</script>

<template>
  <BottomSheet v-model:open="open" :title="title" tall :can-close="!state.dirty" @blocked="warnUnsaved">
    <AccountDetailsForm v-if="isDetails" :form-id="formId" @state="state = $event" @saved="closeAnyway" />
    <ChangePasswordForm v-else :form-id="formId" @state="state = $event" @saved="closeAnyway" />

    <template #footer>
      <AppButton block type="submit" :form="formId" :disabled="!state.dirty || state.saving" class="disabled:opacity-45">
        {{ state.saving ? 'Guardando…' : action }}
      </AppButton>
    </template>
  </BottomSheet>
</template>

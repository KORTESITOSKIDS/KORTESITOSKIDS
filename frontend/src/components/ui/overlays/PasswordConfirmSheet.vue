<script setup>
import { computed, ref, useId, watch } from 'vue'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PasswordField from '@/components/ui/forms/PasswordField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const props = defineProps({
  title: { type: String, required: true },
  message: { type: String, default: '' },
  icon: { type: [Object, Function], default: null },
  confirmLabel: { type: String, required: true },
  busyLabel: { type: String, required: true },
  reason: { type: String, required: true }, // completes «Te la pedimos para …»
  action: { type: Function, required: true }, // receives the password and resolves to the success message
})

const open = defineModel('open', { type: Boolean, default: false })
const { reportErrors } = useFormErrors()
const toast = useToast()
const formId = useId()
const form = ref(null)
const sending = ref(false)
const password = ref('')
const errors = ref({})

const asked = computed(() => `Escribe tu contraseña para ${props.reason}.`)

watch(open, (isOpen) => {
  if (!isOpen) return
  password.value = ''
  errors.value = {}
})

async function send() {
  if (sending.value) return

  errors.value = password.value ? {} : { current_password: [asked.value] }
  if (hasErrors(errors.value)) return reportErrors(errors.value, form.value)

  sending.value = true
  try {
    toast.success(await props.action(password.value))
    open.value = false
  } catch (cause) {
    const found = cause.fields?.current_password
    errors.value = found ? { current_password: found } : {}
    if (found) reportErrors(errors.value, form.value, { message: cause.message })
    else toast.error(cause.message)
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" :title="title" :icon="icon" :dismissible="!sending">
    <form :id="formId" ref="form" class="space-y-4" :aria-busy="sending" novalidate @submit.prevent="send">
      <p v-if="message" class="text-center text-ink-soft">{{ message }}</p>
      <PasswordField
        :id="`${formId}-password`"
        v-model="password"
        label="Tu contraseña"
        name="current_password"
        autocomplete="current-password"
        :hint="`Te la pedimos para ${reason}.`"
        :error="errors.current_password?.[0]"
        @update:model-value="errors = {}"
      />
    </form>

    <template #footer>
      <div class="flex flex-col gap-2 lg:flex-row-reverse">
        <AppButton block type="submit" :form="formId" :disabled="sending" class="disabled:opacity-60">
          {{ sending ? busyLabel : confirmLabel }}
        </AppButton>
        <AppButton block variant="secondary" :disabled="sending" class="disabled:opacity-60" @click="open = false">
          Cancelar
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>

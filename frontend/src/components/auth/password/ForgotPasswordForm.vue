<script setup>
import { PhEnvelopeSimple } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref } from 'vue'
import { usePasswordResetStore } from '@/stores/passwordReset'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { formatDurationSeconds } from '@/lib/dateTime'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import ResendCodeButton from '@/components/auth/shared/ResendCodeButton.vue'

const passwordReset = usePasswordResetStore()
const { email: sentTo, availableAt, limitReached, expiresIn } = storeToRefs(passwordReset)
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const email = ref(sentTo.value)
const sending = ref(false)
const fieldErrors = ref({})

const expiresLabel = computed(() => formatDurationSeconds(expiresIn.value))

function validate() {
  const found = {}

  if (!email.value.trim()) found.email = ['Escribe el correo.']
  else if (form.value.elements.namedItem('email').validity.typeMismatch) {
    found.email = ['Escribe un correo electrónico válido.']
  }

  return found
}

async function send(address) {
  sending.value = true
  try {
    toast.success(await passwordReset.requestLink(address))
  } catch (cause) {
    fieldErrors.value = cause.fields ?? {}
    if (hasErrors(fieldErrors.value) && form.value) {
      reportErrors(fieldErrors.value, form.value, { message: cause.message })
    } else toast.error(cause.message)
  } finally {
    sending.value = false
  }
}

async function submit() {
  if (sending.value) return

  fieldErrors.value = validate()
  if (hasErrors(fieldErrors.value)) return reportErrors(fieldErrors.value, form.value)

  await send(email.value.trim().toLowerCase())
}

function useAnotherEmail() {
  passwordReset.reset()
  email.value = ''
}
</script>

<template>
  <div v-if="sentTo" class="space-y-6">
    <div class="space-y-2 text-ink-soft">
      <p>
        Si hay una cuenta con
        <strong class="font-bold break-all text-ink">{{ sentTo }}</strong>,
        te llegará un enlace para crear una contraseña nueva.
      </p>
      <p>El enlace vence en {{ expiresLabel }} y sirve una sola vez.</p>
      <p class="text-sm">Revisa también la carpeta de spam o promociones.</p>
    </div>

    <div class="border-t border-border pt-2 text-sm text-ink-soft">
      <ResendCodeButton
        :available-at="availableAt"
        :limit-reached="limitReached"
        :sending="sending"
        label="Enviar otro enlace"
        limit-message="Hoy ya no podemos enviarte más enlaces. Inténtalo mañana."
        @resend="send(sentTo)"
      />
      <p>
        ¿Correo equivocado?
        <button
          type="button"
          class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline"
          @click="useAnotherEmail"
        >
          Usar otro correo
        </button>
      </p>
    </div>
  </div>

  <form v-else ref="form" class="space-y-4" :aria-busy="sending" novalidate @submit.prevent="submit">
    <TextField
      id="forgot-email"
      v-model="email"
      label="Correo electrónico"
      :icon="PhEnvelopeSimple"
      :error="fieldErrors.email?.[0]"
      type="email"
      name="email"
      autocomplete="username"
      inputmode="email"
      enterkeyhint="send"
      placeholder="tucorreo@ejemplo.com"
      maxlength="255"
      required
      @input="delete fieldErrors.email"
    />

    <AppButton block type="submit" :disabled="sending" class="disabled:opacity-60">
      {{ sending ? 'Enviando…' : 'Enviar enlace' }}
    </AppButton>
  </form>
</template>

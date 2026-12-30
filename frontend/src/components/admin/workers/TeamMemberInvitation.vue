<script setup>
import { PhPaperPlaneTilt, PhWarningCircle, PhXCircle } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import { useWorkerStore } from '@/stores/worker'
import { useToast } from '@/composables/useToast'
import { formatDateTime } from '@/lib/dateTime'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'

const props = defineProps({
  person: { type: Object, required: true },
})

const emit = defineEmits(['canceled'])
const workerStore = useWorkerStore()
const toast = useToast()
const busy = ref('') // resend | cancel
const confirming = ref(false)

const invitation = computed(() => props.person.invitation)
const expired = computed(() => props.person.status === 'expired')
const cancelMessage = computed(() =>
  invitation.value.client_account
    ? 'El enlace deja de servir. Su cuenta de cliente se conserva.'
    : 'El enlace deja de servir y se borra la cuenta pendiente. Si el correo estaba mal, puedes invitar a la persona otra vez.',
)

async function run(action, work) {
  if (busy.value) return
  busy.value = action
  try {
    toast.success(await work())
    return true
  } catch (cause) {
    toast.error(cause.message)
    return false
  } finally {
    busy.value = ''
  }
}

function resend() {
  run('resend', () => workerStore.resendInvitation(props.person))
}

async function cancel() {
  const done = await run('cancel', () => workerStore.cancelInvitation(props.person))
  confirming.value = false
  if (done) emit('canceled')
}
</script>

<template>
  <section aria-labelledby="member-invitation-title" class="space-y-4 rounded-md border border-border bg-surface p-4 sm:p-6">
    <h2 id="member-invitation-title" class="text-lg font-semibold">Invitación</h2>

    <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
      <div>
        <dt class="text-sm text-ink-soft">{{ expired ? 'Venció' : 'Vence' }}</dt>
        <dd class="font-medium" :class="{ 'text-error': expired }">{{ formatDateTime(invitation.expires_at) }}</dd>
      </div>
      <div>
        <dt class="text-sm text-ink-soft">Último envío</dt>
        <dd class="font-medium">{{ formatDateTime(invitation.last_sent_at) }}</dd>
      </div>
    </dl>

    <p v-if="expired" class="flex items-start gap-2 rounded-sm bg-error-bg p-3 text-sm text-error">
      <PhWarningCircle :size="20" weight="fill" class="shrink-0" aria-hidden="true" />
      El enlace ya no sirve. Reenvía la invitación para mandar uno nuevo.
    </p>

    <p v-if="invitation.client_account" class="rounded-sm bg-primary-soft p-3 text-sm">
      Su correo ya era de un cliente: seguirá como cliente hasta que acepte.
    </p>

    <div class="flex flex-col gap-2">
      <AppButton block :disabled="Boolean(busy)" class="disabled:opacity-60" @click="resend">
        <PhPaperPlaneTilt :size="20" aria-hidden="true" />
        {{ busy === 'resend' ? 'Reenviando…' : 'Reenviar invitación' }}
      </AppButton>
      <AppButton block variant="secondary" :disabled="Boolean(busy)" class="disabled:opacity-60" @click="confirming = true">
        Cancelar invitación
      </AppButton>
    </div>

    <ConfirmSheet
      v-model:open="confirming"
      title="¿Cancelar la invitación?"
      :message="cancelMessage"
      :icon="PhXCircle"
      confirm-label="Cancelar invitación"
      busy-label="Cancelando…"
      :busy="busy === 'cancel'"
      @confirm="cancel"
    />
  </section>
</template>

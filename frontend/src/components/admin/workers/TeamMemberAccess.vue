<script setup>
import { PhProhibit } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import { useSessionStore } from '@/stores/session'
import { useWorkerStore } from '@/stores/worker'
import { useToast } from '@/composables/useToast'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'

const props = defineProps({
  person: { type: Object, required: true },
})

const session = useSessionStore()
const workerStore = useWorkerStore()
const toast = useToast()
const busy = ref(false)
const confirming = ref(false)

const active = computed(() => props.person.status === 'active')
const isMe = computed(() => session.user?.id === props.person.id)

async function setActive(value) {
  if (busy.value) return
  busy.value = true
  try {
    toast.success(await workerStore.setMemberStatus(props.person.id, value))
    confirming.value = false
  } catch (cause) {
    toast.error(cause.message)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <section aria-labelledby="member-access-title" class="space-y-4 rounded-md border border-border bg-surface p-4 sm:p-6">
    <h2 id="member-access-title" class="text-lg font-semibold">Acceso a la app</h2>

    <template v-if="active">
      <p>Entra con su correo y su contraseña.</p>
      <p v-if="isMe" class="text-sm text-ink-soft">Esta es tu cuenta: no puedes desactivarla.</p>
      <AppButton v-else block variant="secondary" @click="confirming = true">Desactivar cuenta</AppButton>
    </template>

    <template v-else>
      <p>No puede entrar ni aparece en las reservas. Su historial se conserva.</p>
      <AppButton block :disabled="busy" class="disabled:opacity-60" @click="setActive(true)">
        {{ busy ? 'Reactivando…' : 'Reactivar cuenta' }}
      </AppButton>
    </template>

    <ConfirmSheet
      v-model:open="confirming"
      :title="`¿Desactivar la cuenta de ${person.name}?`"
      message="Ya no podrá entrar ni aparecerá en las reservas. Su historial se conserva y puedes reactivar la cuenta cuando quieras."
      :icon="PhProhibit"
      confirm-label="Desactivar"
      busy-label="Desactivando…"
      :busy="busy"
      @confirm="setActive(false)"
    />
  </section>
</template>

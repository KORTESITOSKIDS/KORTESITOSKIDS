<script setup>
import { PhProhibit, PhUserCheck } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import { useSessionStore } from '@/stores/session'
import { useWorkerStore } from '@/stores/worker'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PasswordConfirmSheet from '@/components/ui/overlays/PasswordConfirmSheet.vue'

const props = defineProps({
  person: { type: Object, required: true },
})

const session = useSessionStore()
const workerStore = useWorkerStore()
const deactivating = ref(false)
const reactivating = ref(false)

const active = computed(() => props.person.status === 'active')
const isMe = computed(() => session.user?.id === props.person.id)
const comesBackAs = computed(() =>
  props.person.role === 'admin'
    ? 'Volverá a entrar al panel como administrador.'
    : 'Volverá a entrar a la app y a aparecer en las reservas.',
)

const setStatus = (value) => (password) => workerStore.setMemberStatus(props.person.id, value, password)
</script>

<template>
  <section aria-labelledby="member-access-title" class="space-y-4 rounded-md border border-border bg-surface p-4 sm:p-6">
    <h2 id="member-access-title" class="text-lg font-semibold">Acceso a la app</h2>

    <template v-if="active">
      <p>Entra con su correo y su contraseña.</p>
      <p v-if="isMe" class="text-sm text-ink-soft">Esta es tu cuenta: no puedes desactivarla.</p>
      <AppButton v-else block variant="secondary" @click="deactivating = true">Desactivar cuenta</AppButton>
    </template>

    <template v-else>
      <p>No puede entrar ni aparece en las reservas. Su historial se conserva.</p>
      <AppButton block @click="reactivating = true">Reactivar cuenta</AppButton>
    </template>

    <PasswordConfirmSheet
      v-model:open="deactivating"
      :title="`¿Desactivar la cuenta de ${person.name}?`"
      message="Ya no podrá entrar ni aparecerá en las reservas. Su historial se conserva y puedes reactivar la cuenta cuando quieras."
      :icon="PhProhibit"
      confirm-label="Desactivar"
      busy-label="Desactivando…"
      reason="desactivar una cuenta"
      :action="setStatus(false)"
    />

    <PasswordConfirmSheet
      v-model:open="reactivating"
      :title="`¿Reactivar la cuenta de ${person.name}?`"
      :message="comesBackAs"
      :icon="PhUserCheck"
      confirm-label="Reactivar"
      busy-label="Reactivando…"
      reason="reactivar una cuenta"
      :action="setStatus(true)"
    />
  </section>
</template>

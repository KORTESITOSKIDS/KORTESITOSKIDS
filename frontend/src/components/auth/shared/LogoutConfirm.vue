<script setup>
import { PhSignOut } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { useSessionStore } from '@/stores/session'
import { useToast } from '@/composables/useToast'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'

const open = defineModel('open', { type: Boolean, default: false })
const session = useSessionStore()
const { loggingOut } = storeToRefs(session)
const toast = useToast()

async function logout() {
  if (loggingOut.value) return

  try {
    await session.logout()
  } catch (error) {
    toast.error(error.message)
  }
}
</script>

<template>
  <ConfirmSheet
    v-model:open="open"
    :icon="PhSignOut"
    title="¿Cerrar sesión?"
    message="Tendrás que volver a ingresar para usar tu cuenta."
    confirm-label="Cerrar sesión"
    busy-label="Cerrando sesión…"
    :busy="loggingOut"
    @confirm="logout"
  />
</template>

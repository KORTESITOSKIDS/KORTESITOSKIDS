<script setup>
import { PhSignOut } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'
import { useLoadingScreen } from '@/composables/useLoadingScreen'
import { useToast } from '@/composables/useToast'
import { useSessionStore } from '@/stores/session'

const open = defineModel('open', { type: Boolean, default: false })
const session = useSessionStore()
const { loggingOut } = storeToRefs(session)
const toast = useToast()
const loadingScreen = useLoadingScreen()

async function logout() {
  if (loggingOut.value) return

  open.value = false
  loadingScreen.show({ title: 'Cerrando sesión…', subtitle: 'Volviendo al sitio principal' })
  try {
    await session.logout({ beforeReload: loadingScreen.shown })
  } catch (error) {
    loadingScreen.hide()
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

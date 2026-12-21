<script setup>
import { storeToRefs } from 'pinia'
import { computed, onBeforeUnmount, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useInvitationStore } from '@/stores/invitation'
import { useToast } from '@/composables/useToast'
import AppButton from '@/components/ui/controls/AppButton.vue'
import InvitationForm from '@/components/auth/invitation/InvitationForm.vue'
import InvitationSummary from '@/components/auth/invitation/InvitationSummary.vue'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const invitationStore = useInvitationStore()
const { invitation, error } = storeToRefs(invitationStore)
// The code stays in memory only, so it does not remain in the address bar or the history.
const code = typeof route.query.code === 'string' ? route.query.code : ''

const linkUnusable = computed(() => !code || error.value?.status === 422)
const intro = computed(() => {
  if (linkUnusable.value) return 'Pide al administrador un enlace nuevo o, si ya creaste tu cuenta, inicia sesión.'
  if (!invitation.value) return ''
  return invitation.value.client_account
    ? 'Entrarás al panel con la misma cuenta con la que reservas.'
    : 'Crea tu cuenta para entrar al panel.'
})

async function load() {
  await invitationStore.check(code)
  if (!error.value) return

  const retry = { label: 'Reintentar', onClick: load }
  toast.error(error.value.message, error.value.status === 422 ? undefined : { action: retry })
}

onMounted(() => {
  if (!code) return toast.error('El enlace no está completo. Pide al administrador que te lo reenvíe.')

  router.replace({ name: 'invitation' })
  load()
})

onBeforeUnmount(() => invitationStore.reset())
</script>

<template>
  <section class="space-y-8" aria-labelledby="invitation-title">
    <div class="space-y-2">
      <h1 id="invitation-title" class="text-2xl text-ink lg:text-3xl">Únete al equipo</h1>
      <p v-if="intro" class="text-ink-soft">{{ intro }}</p>
    </div>

    <AppButton v-if="linkUnusable" block :to="{ name: 'login' }">Iniciar sesión</AppButton>

    <AppButton v-else-if="error" block variant="secondary" @click="load">Reintentar</AppButton>

    <div v-else-if="invitation" class="space-y-6">
      <InvitationSummary :invitation="invitation" />
      <InvitationForm :code="code" :invitation="invitation" />
    </div>

    <div v-else role="status" class="space-y-6">
      <div class="space-y-3 rounded-md bg-surface p-4">
        <div v-for="n in 4" :key="n" class="h-6 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      </div>
      <div class="space-y-4">
        <div v-for="n in 3" :key="n" class="h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <div class="h-13 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      </div>
      <span class="sr-only">Cargando la invitación</span>
    </div>
  </section>
</template>

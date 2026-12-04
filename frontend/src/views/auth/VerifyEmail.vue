<script setup>
import { onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import { useSessionStore } from '@/stores/session'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import VerifyEmailForm from '@/components/auth/VerifyEmailForm.vue'

const session = useSessionStore()
const { verification, verificationLoading, verificationError } = storeToRefs(session)
const router = useRouter()

onMounted(async () => {
  await session.loadVerification()
  if (!verification.value && !verificationError.value) router.replace({ name: 'login' })
})
</script>

<template>
  <section class="space-y-8" aria-labelledby="verify-title">
    <div class="space-y-2">
      <h1 id="verify-title" class="text-2xl text-ink lg:text-3xl">Verifica tu correo</h1>
      <p v-if="verification" class="text-ink-soft">
        Enviamos un código de 6 dígitos a
        <strong class="block font-bold break-all text-ink">{{ verification.email }}</strong>
      </p>
      <div v-else-if="!verificationError" role="status">
        <span class="sr-only">Cargando…</span>
        <span class="block h-6 py-0.5"><span class="block h-full w-64 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" /></span>
        <span class="block h-6 py-0.5"><span class="block h-full w-44 rounded-pill bg-primary-soft motion-safe:animate-pulse" /></span>
      </div>
    </div>

    <ErrorMessage :message="verificationError" />

    <VerifyEmailForm v-if="verification" />
    <div v-else-if="!verificationError" class="space-y-6" aria-hidden="true">
      <div class="flex gap-2">
        <span v-for="n in 6" :key="n" class="h-14 w-12 min-w-0 shrink rounded-sm bg-primary-soft motion-safe:animate-pulse" />
      </div>
      <span class="block h-5 w-72 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
    </div>
  </section>
</template>

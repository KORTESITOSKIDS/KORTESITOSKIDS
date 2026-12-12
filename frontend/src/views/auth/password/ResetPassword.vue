<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from '@/composables/useToast'
import ResetPasswordForm from '@/components/auth/password/ResetPasswordForm.vue'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const token = typeof route.query.token === 'string' ? route.query.token : ''
const email = typeof route.query.email === 'string' ? route.query.email : ''
const ready = ref(false)

// The token stays in memory only, so it does not remain in the address bar or the history.
onMounted(() => {
  if (!token || !email) {
    toast.error('El enlace no está completo. Pide uno nuevo.')
    return router.replace({ name: 'forgot-password' })
  }

  router.replace({ name: 'reset-password' })
  ready.value = true
})
</script>

<template>
  <section class="space-y-8" aria-labelledby="reset-title">
    <div class="space-y-2">
      <h1 id="reset-title" class="text-2xl text-ink lg:text-3xl">Crea tu contraseña nueva</h1>
      <p v-if="ready" class="text-ink-soft">
        Para la cuenta
        <strong class="block font-bold break-all text-ink">{{ email }}</strong>
      </p>
    </div>

    <ResetPasswordForm v-if="ready" :token="token" :email="email" />
  </section>
</template>

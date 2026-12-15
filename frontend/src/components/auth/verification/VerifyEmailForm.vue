<script setup>
import { ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import { useSessionStore } from '@/stores/session'
import { useLoadingScreen } from '@/composables/useLoadingScreen'
import { useToast } from '@/composables/useToast'
import { routeAfterAuth } from '@/lib/authRedirect'
import CodeSlots from '@/components/ui/forms/CodeSlots.vue'
import ResendCodeButton from '@/components/auth/shared/ResendCodeButton.vue'

const SUCCESS_PAUSE_MS = 700

const session = useSessionStore()
const { verification } = storeToRefs(session)
const toast = useToast()
const loadingScreen = useLoadingScreen()
const route = useRoute()
const router = useRouter()
const status = ref('idle')
const resending = ref(false)
const slotsKey = ref(0)

async function verify(code) {
  status.value = 'pending'
  try {
    const message = await session.verifyEmail(code)
    status.value = 'success'
    toast.success(message)
    await new Promise((resolve) => setTimeout(resolve, SUCCESS_PAUSE_MS))
    await loadingScreen.withRole(session.user, () =>
      router.replace(routeAfterAuth(session.user, route.query.returnTo, router)),
    )
  } catch (cause) {
    status.value = 'error'
    toast.error(cause.fields?.code?.[0] ?? cause.message)
  }
}

function onChange(code) {
  if (code && status.value === 'error') status.value = 'idle'
}

async function resend() {
  resending.value = true
  try {
    const message = await session.resendVerificationCode()
    toast.success(message)
    status.value = 'idle'
    slotsKey.value += 1
  } catch (cause) {
    toast.error(cause.message)
  } finally {
    resending.value = false
  }
}
</script>

<template>
  <div class="space-y-6">
    <div>
      <CodeSlots :key="slotsKey" :status="status" auto-focus @change="onChange" @complete="verify" />
      <p aria-live="polite" class="mt-2 min-h-12 text-sm font-medium text-ink-soft">
        {{ status === 'pending' ? 'Verificando…' : '' }}
      </p>
      <p class="text-sm text-ink-soft">Revisa también la carpeta de spam o promociones.</p>
    </div>

    <div class="border-t border-border pt-2 text-sm text-ink-soft">
      <ResendCodeButton
        :available-at="verification.resendAvailableAt"
        :limit-reached="verification.limitReached"
        :sending="resending"
        @resend="resend"
      />
      <p>
        ¿Correo equivocado?
        <RouterLink
          :to="{ name: 'register' }"
          class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline"
        >
          Usar otro correo
        </RouterLink>
      </p>
    </div>
  </div>
</template>

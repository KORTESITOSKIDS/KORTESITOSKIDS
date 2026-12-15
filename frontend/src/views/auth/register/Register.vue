<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import { useSessionStore } from '@/stores/session'
import { useSignUpStore } from '@/stores/signUp'
import { scrollToTop } from '@/composables/useLenis'
import { useLoadingScreen } from '@/composables/useLoadingScreen'
import { routeAfterAuth } from '@/lib/authRedirect'
import StepProgress from '@/components/ui/display/StepProgress.vue'
import SignUpConsentStep from '@/components/auth/register/SignUpConsentStep.vue'
import SignUpDetailsStep from '@/components/auth/register/SignUpDetailsStep.vue'
import SignUpMethodStep from '@/components/auth/register/SignUpMethodStep.vue'

const STEPS = { 1: SignUpMethodStep, 2: SignUpDetailsStep, 3: SignUpConsentStep }
const TOTAL_STEPS = Object.keys(STEPS).length

const session = useSessionStore()
const signUp = useSignUpStore()
const loadingScreen = useLoadingScreen()
const route = useRoute()
const router = useRouter()
const stage = ref(null)
const direction = ref('forward')

const step = computed(() => (STEPS[route.query.step] ? Number(route.query.step) : 1))
const baseQuery = computed(() => Object.fromEntries(Object.entries(route.query).filter(([key]) => key !== 'step')))
const stepRoute = (value) => ({
  name: 'register',
  query: value > 1 ? { ...baseQuery.value, step: String(value) } : baseQuery.value,
})

const offset = computed(() => (direction.value === 'forward' ? 'translate-x-3' : '-translate-x-3'))
const leaveOffset = computed(() => (direction.value === 'forward' ? '-translate-x-3' : 'translate-x-3'))

// A step can only open once the previous ones are complete (e.g. after a reload).
watch(
  step,
  (value, previous) => {
    direction.value = value >= (previous ?? value) ? 'forward' : 'back'
    if (value > signUp.reachedStep) router.replace(stepRoute(signUp.reachedStep))
  },
  { immediate: true },
)

onBeforeRouteLeave(() => signUp.reset())

function goTo(value) {
  router.push(stepRoute(value))
}

// The browser history already holds the previous step when the person came from it.
function back() {
  const previous = stepRoute(step.value - 1)
  if (window.history.state?.back === router.resolve(previous).fullPath) router.back()
  else router.replace(previous)
}

async function fix(value) {
  if (value === step.value) return focusStep()
  direction.value = 'back'
  await router.replace(stepRoute(value))
}

async function finish(needsVerification) {
  if (needsVerification) {
    await router.replace({ name: 'verify-email', query: baseQuery.value })
    return
  }

  await loadingScreen.withRole(session.user, () =>
    router.replace(routeAfterAuth(session.user, route.query.returnTo, router)),
  )
}

async function focusStep() {
  await nextTick()
  const target = stage.value?.querySelector('[aria-invalid="true"]') ?? stage.value?.querySelector('h1')
  target?.focus({ preventScroll: true })
}
</script>

<template>
  <div class="space-y-6">
    <StepProgress :current="step" :total="TOTAL_STEPS" />

    <div ref="stage">
      <Transition
        mode="out-in"
        enter-active-class="transition duration-200 ease-sheet motion-reduce:transition-none"
        :enter-from-class="`opacity-0 ${offset}`"
        leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
        :leave-to-class="`opacity-0 ${leaveOffset}`"
        @after-leave="scrollToTop"
        @after-enter="focusStep"
      >
        <component
          :is="STEPS[step]"
          :key="step"
          @next="goTo(step + 1)"
          @back="back"
          @login="router.push({ name: 'login', query: baseQuery })"
          @created="finish"
          @fix="fix"
        />
      </Transition>
    </div>

    <p v-if="step === 1" class="border-t border-border pt-4 text-sm text-ink-soft">
      ¿Ya tienes cuenta?
      <RouterLink
        :to="{ name: 'login', query: baseQuery }"
        class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline"
      >
        Inicia sesión
      </RouterLink>
    </p>
  </div>
</template>

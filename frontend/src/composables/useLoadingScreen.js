import { readonly, ref } from 'vue'

const DEFAULT_MIN_MS = 450

const ROLE_COPY = {
  admin: {
    title: 'Preparando tu panel administrativo…',
    subtitle: 'Cargando resumen y herramientas del local',
  },
  worker: {
    title: 'Preparando tu agenda de hoy…',
    subtitle: 'Sincronizando tus turnos y citas',
  },
  client: {
    title: 'Entrando a tu cuenta…',
    subtitle: 'Cargando tus datos',
  },
}

const open = ref(false)
const title = ref('Cargando Kortesitos Kids…')
const subtitle = ref('')

let cycleId = 0
let minTimer = null
let resolveMin = null
let minPromise = Promise.resolve()

function prefersReducedMotion() {
  return typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
}

function settleMinTimer() {
  clearTimeout(minTimer)
  minTimer = null
  resolveMin?.()
  resolveMin = null
}

export function roleLoadingCopy(role) {
  return ROLE_COPY[role] ?? { title: 'Cargando…', subtitle: '' }
}

export function useLoadingScreen() {
  function show(options = {}, { minMs = DEFAULT_MIN_MS } = {}) {
    cycleId += 1
    settleMinTimer()

    title.value = options.title ?? 'Cargando Kortesitos Kids…'
    subtitle.value = options.subtitle ?? ''
    open.value = true

    const waitMs = prefersReducedMotion() ? 0 : minMs
    minPromise =
      waitMs > 0
        ? new Promise((resolve) => {
            resolveMin = resolve
            minTimer = setTimeout(() => {
              resolveMin = null
              minTimer = null
              resolve()
            }, waitMs)
          })
        : Promise.resolve()
  }

  function showForRole(role, overrides = {}) {
    show({ ...roleLoadingCopy(role), ...overrides })
  }

  async function hide({ immediate = false } = {}) {
    const targetCycle = cycleId
    if (immediate) {
      settleMinTimer()
      open.value = false
      return
    }

    await minPromise
    if (targetCycle === cycleId) open.value = false
  }

  async function withLoading(options, task, opts) {
    show(options, opts)
    try {
      return await task()
    } finally {
      await hide()
    }
  }

  function withRole(userOrRole, task, opts) {
    const role = typeof userOrRole === 'string' ? userOrRole : userOrRole?.role
    return withLoading(roleLoadingCopy(role), task, opts)
  }

  // Resolves once the screen has stayed its minimum time (right away with reduced motion).
  const shown = () => minPromise

  return {
    open: readonly(open),
    title: readonly(title),
    subtitle: readonly(subtitle),
    show,
    shown,
    showForRole,
    hide,
    withLoading,
    withRole,
  }
}

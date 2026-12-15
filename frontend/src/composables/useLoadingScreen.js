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
    subtitle: 'Cargando tus datos y reservas',
  },
}

const open = ref(false)
const title = ref('Cargando Kortesitos Kids…')
const subtitle = ref('')
const variant = ref('primary')

function prefersReducedMotion() {
  return typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
}

export function roleLoadingCopy(role) {
  return ROLE_COPY[role] ?? { title: 'Cargando…', subtitle: '' }
}

export function useLoadingScreen() {
  function show(options = {}) {
    title.value = options.title ?? 'Cargando Kortesitos Kids…'
    subtitle.value = options.subtitle ?? ''
    variant.value = options.variant ?? 'primary'
    open.value = true
  }

  function showForRole(role, overrides = {}) {
    show({ ...roleLoadingCopy(role), ...overrides })
  }

  function hide() {
    open.value = false
  }

  async function withLoading(options, task, { minMs = DEFAULT_MIN_MS } = {}) {
    show(options)
    const waitMs = prefersReducedMotion() ? 0 : minMs
    const pause = waitMs > 0 ? new Promise((resolve) => setTimeout(resolve, waitMs)) : Promise.resolve()

    try {
      const [result] = await Promise.all([task(), pause])
      return result
    } finally {
      hide()
    }
  }

  function withRole(userOrRole, task, opts) {
    const role = typeof userOrRole === 'string' ? userOrRole : userOrRole?.role
    return withLoading(roleLoadingCopy(role), task, opts)
  }

  return {
    open: readonly(open),
    title: readonly(title),
    subtitle: readonly(subtitle),
    variant: readonly(variant),
    show,
    showForRole,
    hide,
    withLoading,
    withRole,
  }
}

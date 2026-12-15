import { createRouter, createWebHistory } from 'vue-router'
import { scrollToTop } from '@/composables/useLenis'
import { roleLoadingCopy, useLoadingScreen } from '@/composables/useLoadingScreen'
import { homeRoute } from '@/lib/authRedirect'
import { useSessionStore } from '@/stores/session'

const ZONE_TRANSITION_MS = 420

const routes = [
  {
    path: '/',
    component: () => import('@/layouts/PublicLayout.vue'),
    children: [
      { path: '', name: 'home', component: () => import('@/views/public/home/Home.vue') },
      { path: 'services', name: 'services', component: () => import('@/views/public/services/Services.vue') },
      { path: 'about', name: 'about', component: () => import('@/views/public/about/About.vue') },
      { path: 'book', name: 'book', component: () => import('@/views/public/booking/Booking.vue') },
      { path: 'bot', name: 'bot', component: () => import('@/views/public/bot/Bot.vue') },
      { path: 'privacy', name: 'privacy', component: () => import('@/views/public/privacy/Privacy.vue') },
      { path: 'account', name: 'account', component: () => import('@/views/auth/account/Account.vue'), meta: { role: 'client' } },
    ],
  },
  {
    path: '/',
    component: () => import('@/layouts/AuthLayout.vue'),
    meta: { guestOnly: true },
    children: [
      { path: 'login', name: 'login', component: () => import('@/views/auth/login/Login.vue') },
      { path: 'register', name: 'register', component: () => import('@/views/auth/register/Register.vue') },
      { path: 'verify-email', name: 'verify-email', component: () => import('@/views/auth/verification/VerifyEmail.vue') },
      { path: 'forgot-password', name: 'forgot-password', component: () => import('@/views/auth/password/ForgotPassword.vue') },
      { path: 'reset-password', name: 'reset-password', component: () => import('@/views/auth/password/ResetPassword.vue') },
    ],
  },
  {
    path: '/worker',
    component: () => import('@/layouts/PanelLayout.vue'),
    meta: { role: 'worker' },
    children: [{ path: '', name: 'worker-agenda', component: () => import('@/views/worker/agenda/Agenda.vue') }],
  },
  {
    path: '/admin',
    component: () => import('@/layouts/PanelLayout.vue'),
    meta: { role: 'admin' },
    children: [
      { path: '', name: 'admin-summary', component: () => import('@/views/admin/summary/Summary.vue') },
      { path: 'floor', name: 'admin-floor', component: () => import('@/views/admin/floor/Floor.vue') },
      { path: 'services', name: 'admin-services', component: () => import('@/views/admin/services/Services.vue') },
      {
        path: 'categories',
        name: 'admin-categories',
        component: () => import('@/views/admin/categories/Categories.vue'),
        children: [
          { path: 'new', name: 'admin-category-create', component: () => import('@/components/admin/categories/CategorySheet.vue') },
          { path: 'edit/:id', name: 'admin-category-edit', component: () => import('@/components/admin/categories/CategorySheet.vue'), props: true },
        ],
      },
      { path: 'workers', name: 'admin-workers', component: () => import('@/views/admin/workers/Workers.vue') },
      { path: 'clients', name: 'admin-clients', component: () => import('@/views/admin/clients/Clients.vue') },
      { path: 'business', name: 'admin-business', component: () => import('@/views/admin/business/Business.vue') },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    component: () => import('@/layouts/PublicLayout.vue'),
    children: [{ path: '', name: 'not-found', component: () => import('@/views/public/not-found/NotFound.vue') }],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => false,
})

let initialSessionChecked = false
let zoneTransitionStartedAt = 0
let zoneHideTimer = null

const isPanelRoute = (route) => route.matched.some((record) => record.meta?.role === 'admin' || record.meta?.role === 'worker')
const isPublicRoute = (route) =>
  route.matched.length > 0 && !route.matched.some((record) => record.meta?.guestOnly) && !isPanelRoute(route)
const prefersReducedMotion = () =>
  typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

function startZoneTransition(loadingScreen, options) {
  clearTimeout(zoneHideTimer)
  zoneTransitionStartedAt = Date.now()
  loadingScreen.show(options)
}

router.beforeEach(async (to, from) => {
  const session = useSessionStore()
  const restoration = session.restore()
  const loadingScreen = useLoadingScreen()

  clearTimeout(zoneHideTimer)

  if (!to.meta.guestOnly && !to.meta.role) {
    initialSessionChecked = true
    if (isPanelRoute(from) && isPublicRoute(to) && !loadingScreen.open.value) {
      startZoneTransition(loadingScreen, {
        title: 'Volviendo al sitio público…',
        subtitle: 'Cargando vista principal',
      })
    }
    return true
  }

  const showInitialRestore = !initialSessionChecked && Boolean(to.meta.role) && !session.user
  if (showInitialRestore) loadingScreen.showForRole(to.meta.role)

  try {
    await restoration
  } finally {
    initialSessionChecked = true
    if (showInitialRestore) loadingScreen.hide()
  }

  if (to.meta.guestOnly) return session.user ? homeRoute(session.user) : true
  if (session.user?.role === to.meta.role) {
    if (isPublicRoute(from) && isPanelRoute(to) && !loadingScreen.open.value) {
      startZoneTransition(loadingScreen, roleLoadingCopy(to.meta.role))
    }
    return true
  }
  if (session.user) return homeRoute(session.user)

  return { name: 'login', query: { returnTo: to.fullPath } }
})

router.afterEach((to, from, failure) => {
  if (zoneTransitionStartedAt) {
    const elapsed = Date.now() - zoneTransitionStartedAt
    const remaining = failure || prefersReducedMotion() ? 0 : Math.max(0, ZONE_TRANSITION_MS - elapsed)
    zoneTransitionStartedAt = 0
    if (remaining === 0) useLoadingScreen().hide()
    else zoneHideTimer = setTimeout(() => useLoadingScreen().hide(), remaining)
  }

  if (failure) return

  const staysInCategories = [to, from].every((route) => route.matched.some(({ name }) => name === 'admin-categories'))
  if (!staysInCategories) scrollToTop()
})

router.onError(() => {
  zoneTransitionStartedAt = 0
  clearTimeout(zoneHideTimer)
  useLoadingScreen().hide()
})

export default router

import { createRouter, createWebHistory } from 'vue-router'
import { scrollToTop } from '@/composables/useLenis'
import { roleLoadingCopy, useLoadingScreen } from '@/composables/useLoadingScreen'
import { homeRoute } from '@/lib/authRedirect'
import { useSessionStore } from '@/stores/session'

const routes = [
  {
    path: '/',
    component: () => import('@/layouts/PublicLayout.vue'),
    children: [
      { path: '', name: 'home', component: () => import('@/views/public/home/Home.vue') },
      {
        path: 'services',
        name: 'services',
        component: () => import('@/views/public/services/Services.vue'),
        meta: { keepsScrollOnFilter: true },
      },
      {
        path: 'services/:slug',
        name: 'service',
        component: () => import('@/views/public/services/Service.vue'),
        props: true,
        meta: { bookingBar: true },
      },
      { path: 'categories/:slug', name: 'category', component: () => import('@/views/public/categories/Category.vue'), props: true },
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
  // Not guest-only: a client with an open session can accept its invitation too.
  {
    path: '/',
    component: () => import('@/layouts/AuthLayout.vue'),
    children: [{ path: 'invitation', name: 'invitation', component: () => import('@/views/auth/invitation/Invitation.vue') }],
  },
  {
    path: '/worker',
    component: () => import('@/layouts/PanelLayout.vue'),
    meta: { role: 'worker' },
    children: [
      { path: '', name: 'worker-agenda', component: () => import('@/views/worker/agenda/Agenda.vue') },
      { path: 'schedule', name: 'worker-schedule', component: () => import('@/views/worker/schedule/Schedule.vue') },
      { path: 'account', name: 'worker-account', component: () => import('@/views/auth/account/Account.vue') },
    ],
  },
  {
    path: '/admin',
    component: () => import('@/layouts/PanelLayout.vue'),
    meta: { role: 'admin' },
    children: [
      { path: '', name: 'admin-summary', component: () => import('@/views/admin/summary/Summary.vue') },
      { path: 'floor', name: 'admin-floor', component: () => import('@/views/admin/floor/Floor.vue') },
      {
        path: 'services',
        name: 'admin-services',
        component: () => import('@/views/admin/services/Services.vue'),
        meta: { fitViewport: true, fullWidth: true },
      },
      { path: 'services/new', name: 'admin-service-create', component: () => import('@/views/admin/services/ManageService.vue') },
      { path: 'services/edit/:reference', name: 'admin-service-edit', component: () => import('@/views/admin/services/ManageService.vue'), props: true },
      {
        path: 'services/categories',
        name: 'admin-categories',
        component: () => import('@/views/admin/categories/Categories.vue'),
        meta: { fitViewport: true, fullWidth: true },
        children: [
          { path: 'new', name: 'admin-category-create', component: () => import('@/components/admin/categories/CategorySheet.vue') },
          { path: 'edit/:slug', name: 'admin-category-edit', component: () => import('@/components/admin/categories/CategorySheet.vue'), props: true },
        ],
      },
      { path: 'categories/:rest(.*)*', redirect: { name: 'admin-categories' } },
      { path: 'workers', name: 'admin-workers', component: () => import('@/views/admin/workers/Workers.vue') },
      { path: 'workers/:id', name: 'admin-worker', component: () => import('@/views/admin/workers/TeamMember.vue'), props: true },
      { path: 'clients', name: 'admin-clients', component: () => import('@/views/admin/clients/Clients.vue') },
      { path: 'business', name: 'admin-business', component: () => import('@/views/admin/business/Business.vue') },
      { path: 'account', name: 'admin-account', component: () => import('@/views/auth/account/Account.vue') },
      {
        path: 'inventory',
        component: () => import('@/views/admin/inventory/Inventory.vue'),
        meta: { fullWidth: true },
        children: [
          { path: '', redirect: { name: 'admin-inventory-stats' } },
          { path: 'products', name: 'admin-inventory', component: () => import('@/views/admin/inventory/InventoryProducts.vue') },
          { path: 'movements', name: 'admin-inventory-movements', component: () => import('@/views/admin/inventory/InventoryMovements.vue'), meta: { fitViewport: 'desktop' } },
          { path: 'categories', name: 'admin-inventory-categories', component: () => import('@/views/admin/inventory/InventoryCategories.vue'), meta: { fitViewport: true } },
          { path: 'stats', name: 'admin-inventory-stats', component: () => import('@/views/admin/inventory/InventoryStats.vue') },
          { path: 'history', redirect: { name: 'admin-inventory-movements' } },
          { path: 'report', redirect: { name: 'admin-inventory-stats' } },
        ],
      },
      {
        path: 'inventory/:sku(PRD-\\d{8})',
        name: 'admin-inventory-product',
        component: () => import('@/views/admin/inventory/InventoryProduct.vue'),
        meta: { fullWidth: true },
        props: true,
      },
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
let zoneTransitionActive = false

const isPanelRoute = (route) => route.matched.some((record) => record.meta?.role === 'admin' || record.meta?.role === 'worker')
const isPublicRoute = (route) =>
  route.matched.length > 0 && !route.matched.some((record) => record.meta?.guestOnly) && !isPanelRoute(route)

function startZoneTransition(loadingScreen, options) {
  zoneTransitionActive = true
  loadingScreen.show(options)
}

function flushZoneTransition(loadingScreen, immediate = false) {
  if (!zoneTransitionActive) return
  zoneTransitionActive = false
  void loadingScreen.hide({ immediate })
}

router.beforeEach(async (to, from) => {
  const session = useSessionStore()
  const restoration = session.restore()
  const loadingScreen = useLoadingScreen()

  if (!to.meta.guestOnly && !to.meta.role) {
    initialSessionChecked = true
    if (isPanelRoute(from) && isPublicRoute(to)) {
      startZoneTransition(loadingScreen, {
        title: 'Volviendo al sitio público…',
        subtitle: 'Cargando vista principal',
      })
    } else {
      flushZoneTransition(loadingScreen)
    }
    return true
  }

  const showInitialRestore = !initialSessionChecked && Boolean(to.meta.role) && !session.user
  if (showInitialRestore) loadingScreen.showForRole(to.meta.role)

  try {
    await restoration
  } finally {
    initialSessionChecked = true
    if (showInitialRestore) {
      void loadingScreen.hide({ immediate: session.user?.role !== to.meta.role })
    }
  }

  if (to.meta.guestOnly) {
    flushZoneTransition(loadingScreen, true)
    return session.user ? homeRoute(session.user) : true
  }
  if (session.user?.role === to.meta.role) {
    if (isPublicRoute(from) && isPanelRoute(to)) {
      startZoneTransition(loadingScreen, roleLoadingCopy(to.meta.role))
    } else {
      flushZoneTransition(loadingScreen)
    }
    return true
  }

  flushZoneTransition(loadingScreen, true)
  if (session.user) return homeRoute(session.user)

  return { name: 'login', query: { returnTo: to.fullPath } }
})

router.afterEach((to, from, failure) => {
  flushZoneTransition(useLoadingScreen(), Boolean(failure))

  if (failure) return

  const staysInCategories = [to, from].every((route) => route.matched.some(({ name }) => name === 'admin-categories'))
  // Choosing a filter only changes the query: the page stays where it was.
  const filters = to.path === from.path && to.meta.keepsScrollOnFilter
  if (!staysInCategories && !filters) scrollToTop()
})

router.onError(() => flushZoneTransition(useLoadingScreen(), true))

export default router

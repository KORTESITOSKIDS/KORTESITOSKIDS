import { createRouter, createWebHistory } from 'vue-router'
import { scrollToTop } from '@/composables/useLenis'
import { homeRoute } from '@/lib/authRedirect'
import { useSessionStore } from '@/stores/session'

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

router.beforeEach(async (to) => {
  const session = useSessionStore()
  const restoration = session.restore()

  if (!to.meta.guestOnly && !to.meta.role) return true

  await restoration

  if (to.meta.guestOnly) return session.user ? homeRoute(session.user) : true
  if (session.user?.role === to.meta.role) return true
  if (session.user) return homeRoute(session.user)

  return { name: 'login', query: { returnTo: to.fullPath } }
})

router.afterEach((to, from, failure) => {
  if (failure) return

  const staysInCategories = [to, from].every((route) => route.matched.some(({ name }) => name === 'admin-categories'))
  if (!staysInCategories) scrollToTop()
})

export default router

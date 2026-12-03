import { createRouter, createWebHistory } from 'vue-router'
import { scrollToTop } from '@/composables/useLenis'
import { useSessionStore } from '@/stores/session'

const routes = [
  {
    path: '/',
    component: () => import('@/layouts/PublicLayout.vue'),
    children: [
      { path: '', name: 'home', component: () => import('@/views/public/HomeView.vue') },
      { path: 'services', name: 'services', component: () => import('@/views/public/ServicesView.vue') },
      { path: 'about', name: 'about', component: () => import('@/views/public/AboutView.vue') },
      { path: 'book', name: 'book', component: () => import('@/views/public/BookingView.vue') },
      { path: 'login', name: 'login', component: () => import('@/views/auth/Login.vue') },
      { path: 'register', name: 'register', component: () => import('@/views/auth/Register.vue') },
      { path: 'bot', name: 'bot', component: () => import('@/views/public/BotView.vue') },
    ],
  },
  {
    path: '/worker',
    component: () => import('@/layouts/PanelLayout.vue'),
    meta: { role: 'worker' },
    children: [{ path: '', name: 'worker-agenda', component: () => import('@/views/worker/AgendaView.vue') }],
  },
  {
    path: '/admin',
    component: () => import('@/layouts/PanelLayout.vue'),
    meta: { role: 'admin' },
    children: [
      { path: '', name: 'admin-summary', component: () => import('@/views/admin/SummaryView.vue') },
      { path: 'floor', name: 'admin-floor', component: () => import('@/views/admin/FloorAdminView.vue') },
      { path: 'services', name: 'admin-services', component: () => import('@/views/admin/ServicesAdminView.vue') },
      { path: 'categories', name: 'admin-categories', component: () => import('@/views/admin/CategoriesAdminView.vue') },
      { path: 'workers', name: 'admin-workers', component: () => import('@/views/admin/WorkersAdminView.vue') },
      { path: 'clients', name: 'admin-clients', component: () => import('@/views/admin/ClientsAdminView.vue') },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    component: () => import('@/layouts/PublicLayout.vue'),
    children: [{ path: '', name: 'not-found', component: () => import('@/views/public/NotFoundView.vue') }],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => false, // scrolling is handled by Lenis below
})

router.beforeEach(async (to) => {
  const session = useSessionStore()
  const restoration = session.restore()

  if (to.meta.role || to.name === 'login') await restoration
  if (!to.meta.role || session.user?.role === to.meta.role) return true

  return { name: 'login' }
})

router.afterEach(() => scrollToTop())

export default router

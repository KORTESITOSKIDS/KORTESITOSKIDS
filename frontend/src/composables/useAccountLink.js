import { PhSignIn, PhSquaresFour, PhUserCircle } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useSessionStore } from '@/stores/session'

// Where the account button leads: the staff panel, the client's account or the login.
export function useAccountLink() {
  const route = useRoute()
  const session = useSessionStore()

  return computed(() => {
    if (session.isAdmin) return { to: '/admin', label: 'Mi panel', icon: PhSquaresFour }
    if (session.isWorker) return { to: '/worker', label: 'Mi panel', icon: PhSquaresFour }
    if (session.user) return { to: '/account', label: 'Mi cuenta', icon: PhUserCircle }

    const query = route.name === 'login' ? route.query : { returnTo: route.fullPath }
    return { to: { name: 'login', query }, label: 'Ingresar', icon: PhSignIn }
  })
}

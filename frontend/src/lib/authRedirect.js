export function homeRoute(user) {
  if (user?.role === 'admin') return { name: 'admin-summary' }
  if (user?.role === 'worker') return { name: 'worker-agenda' }
  return { name: 'home' }
}

export function routeAfterAuth(user, returnTo, router) {
  if (typeof returnTo === 'string' && returnTo.startsWith('/') && !returnTo.startsWith('//')) {
    const target = router.resolve(returnTo)
    const allowed =
      target.name &&
      target.name !== 'not-found' &&
      !target.meta.guestOnly &&
      (!target.meta.role || target.meta.role === user?.role)

    if (allowed) return target.fullPath
  }

  return homeRoute(user)
}

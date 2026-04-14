export default defineNuxtRouteMiddleware((to) => {
  const role = useCookie('role')

  if (!role.value) {
    return navigateTo('/login')
  }

  if (to.path.startsWith('/admin') && role.value !== 'admin') {
    return navigateTo('/login')
  }

  if (to.path.startsWith('/kepsek') && role.value !== 'kepsek') {
    return navigateTo('/login')
  }

  if (to.path.startsWith('/wakepsek') && role.value !== 'wakepsek') {
    return navigateTo('/login')
  }
})
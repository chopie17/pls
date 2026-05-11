<script setup>
const token = useCookie('token')
const role = useCookie('role')

if (!token.value) {
  navigateTo('/login')
} else {
  const routeByRole = {
    admin: '/admin/dashboard',
    kepsek: '/kepsek/dashboard',
    wakepsek: '/wakepsek',
    user: '/user'
  }

  navigateTo(routeByRole[role.value] || '/login')
}
</script>
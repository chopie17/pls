<script setup>
const token = useCookie('token')

if (!token.value) {
  navigateTo('/login')
} else {
  navigateTo('/kepsek/dashboard')
}
</script>
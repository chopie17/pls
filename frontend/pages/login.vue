<script setup>
definePageMeta({ layout: false })

const config = useRuntimeConfig()

const email = ref('')
const password = ref('')
const errorMsg = ref('')
const loading = ref(false)

const login = async () => {
  loading.value = true
  errorMsg.value = ''

  try {
    const res = await $fetch(`${config.public.apiBase}/login`, {
      method: 'POST',
      body: {
        email: email.value,
        password: password.value
      }
    })

    const token = useCookie('token', {
      maxAge: 60 * 60 * 24,
      sameSite: 'lax'
    })

    const role = useCookie('role')
    const userId = useCookie('userId') // tambahin buat nyimpen ID user

    token.value = res.token
    role.value = res.user.role
    userId.value = res.user.id // simpan ID user

    // 🔥 TAMBAHKAN ROLE ORTU DI MAPPING
    const routeByRole = {
      admin: '/admin/dashboard',
      kepsek: '/kepsek/dashboard',
      wakepsek: '/wakepsek',
      user: '/user',     // ganti ke /user/dashboard
      ortu: '/ortu',      // TAMBAHKAN INI! 🔥
      guru: '/guru',      // TAMBAHKAN INI! 🔥
    }

    const redirectPath = routeByRole[res.user.role] || '/login'
    navigateTo(redirectPath)

  } catch (e) {
    console.error('Login error:', e)
    errorMsg.value = e?.data?.message || 'Login gagal'
  }

  loading.value = false
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-900 text-white">
    <div class="w-full max-w-md p-8 bg-slate-800 rounded-2xl shadow">
      
      <h1 class="text-2xl font-bold mb-6 text-center">Login Sistem Surat</h1>

      <div v-if="errorMsg" class="mb-4 p-3 bg-red-500/20 border border-red-500 rounded text-red-400 text-sm text-center">
        {{ errorMsg }}
      </div>

      <div class="space-y-4">
        <input
          v-model="email"
          type="email"
          placeholder="Email"
          class="w-full p-3 rounded bg-slate-700 outline-none focus:ring-2 focus:ring-blue-500"
        />

        <input
          v-model="password"
          type="password"
          placeholder="Password"
          class="w-full p-3 rounded bg-slate-700 outline-none focus:ring-2 focus:ring-blue-500"
          @keyup.enter="login"
        />

        <button
          @click="login"
          :disabled="loading"
          class="w-full bg-blue-600 hover:bg-blue-500 p-3 rounded font-semibold transition disabled:opacity-50"
        >
          {{ loading ? 'Loading...' : 'Login' }}
        </button>
      </div>

    </div>
  </div>
</template>
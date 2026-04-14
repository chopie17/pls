<script setup>
definePageMeta({
  layout: false
})

const router = useRouter()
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

    // 🔥 SIMPAN COOKIE (FIX)
    const token = useCookie('token', {
      maxAge: 60 * 60 * 24,
      sameSite: 'lax'
    })

    const role = useCookie('role')

    token.value = res.token
    role.value = res.user.role

    console.log('TOKEN SET:', token.value)

    // 🔥 PAKSA REFRESH (INI KUNCI NYA)
    window.location.href = '/kepsek/dashboard'

  } catch (e) {
    errorMsg.value = e?.data?.message || 'Login gagal'
  }

  loading.value = false
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-900 text-white">
    
    <div class="w-full max-w-md p-8 bg-slate-800 rounded-2xl shadow">
      
      <h1 class="text-2xl font-bold mb-6 text-center">Login Sistem Surat</h1>

      <div class="space-y-4">
        
        <input
          v-model="email"
          type="email"
          placeholder="Email"
          class="w-full p-3 rounded bg-slate-700 outline-none"
        />

        <input
          v-model="password"
          type="password"
          placeholder="Password"
          class="w-full p-3 rounded bg-slate-700 outline-none"
        />

        <button
          @click="login"
          :disabled="loading"
          class="w-full bg-blue-600 hover:bg-blue-500 p-3 rounded font-semibold"
        >
          {{ loading ? 'Loading...' : 'Login' }}
        </button>

        <p v-if="errorMsg" class="text-red-400 text-sm text-center">
          {{ errorMsg }}
        </p>

      </div>

    </div>

  </div>
</template>
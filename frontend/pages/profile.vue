<script setup>
import { computed, ref } from 'vue'

const config = useRuntimeConfig()
const token = useCookie('token')

const newPassword = ref('')
const confirmPassword = ref('')
const loading = ref(true)
const errorMsg = ref('')

// 🔥 FETCH PROFILE (SUDAH AUTH)
const { data: user, error, refresh } = await useFetch(`${config.public.apiBase}/profile`, {
  headers: {
    Authorization: `Bearer ${token.value}`
  }
})

loading.value = false

const profile = computed(() => user.value || {
  name: 'Unknown',
  email: '-',
  role: '-',
  created_at: new Date().toISOString()
})

const username = computed(() => {
  if (!profile.value?.name) return 'user'
  return profile.value.name.toLowerCase().replace(/\s+/g, '_')
})

// 🔥 UPDATE PASSWORD
const savePassword = async () => {
  errorMsg.value = ''

  if (newPassword.value !== confirmPassword.value) {
    errorMsg.value = 'Password tidak sama'
    return
  }

  if (newPassword.value.length < 6) {
    errorMsg.value = 'Password minimal 6 karakter'
    return
  }

  const { error } = await useFetch(`${config.public.apiBase}/update-password`, {
    method: 'POST',
    headers: {
      Authorization: `Bearer ${token.value}`
    },
    body: {
      password: newPassword.value
    }
  })

  if (error.value) {
    errorMsg.value = 'Gagal update password'
  } else {
    alert('Password berhasil diubah')
    newPassword.value = ''
    confirmPassword.value = ''
  }
}
</script>

<template>
  <div class="space-y-6">
    <h1 class="text-3xl font-semibold">Profile Pegawai</h1>

    <div v-if="loading">Loading...</div>

    <div v-else class="grid gap-6 lg:grid-cols-[320px_1fr]">

      <!-- CARD PROFILE -->
      <div class="rounded-3xl border border-slate-700 bg-slate-950 p-6">
        <div class="flex flex-col items-center gap-4 text-center">
          <div class="h-32 w-32 rounded-full bg-slate-800"></div>
          <div>
            <h2 class="text-xl font-semibold">{{ profile.name }}</h2>
            <p class="text-sm text-slate-400 capitalize">{{ profile.role }}</p>
          </div>
        </div>
      </div>

      <!-- INFO -->
      <div class="space-y-6">

        <section class="rounded-3xl border border-slate-700 bg-slate-950 p-6">
          <h2 class="text-xl font-semibold mb-4">Informasi Akun</h2>

          <div class="grid gap-4">
            <input readonly :value="profile.email" class="input" />
            <input readonly :value="username" class="input" />
            <input readonly :value="new Date(profile.created_at).toLocaleDateString('id-ID')" class="input" />
          </div>
        </section>

        <!-- PASSWORD -->
        <section class="rounded-3xl border border-slate-700 bg-slate-950 p-6">
          <h2 class="text-xl font-semibold mb-4">Ubah Password</h2>

          <div class="grid gap-4">
            <input type="password" v-model="newPassword" placeholder="Password Baru" class="input" />
            <input type="password" v-model="confirmPassword" placeholder="Konfirmasi Password" class="input" />

            <p class="text-red-400 text-sm" v-if="errorMsg">{{ errorMsg }}</p>

            <button @click="savePassword" class="btn">
              Simpan Password
            </button>
          </div>
        </section>

      </div>
    </div>
  </div>
</template>

<style>
.input {
  @apply w-full rounded-xl bg-slate-900 border border-slate-700 px-4 py-3 text-white;
}
.btn {
  @apply bg-blue-600 hover:bg-blue-500 text-white py-2 rounded-xl;
}
</style>
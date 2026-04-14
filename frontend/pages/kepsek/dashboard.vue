<script setup>
definePageMeta({
  middleware: ['auth', 'role']
})

const { $api } = useNuxtApp()

const stats = ref({
  masuk: 0,
  keluar: 0,
  pending: 0,
  approved: 0
})

const loading = ref(true)

const fetchData = async () => {
  try {
    const suratMasuk = await $api('/surat?jenis=masuk')
    const suratKeluar = await $api('/surat?jenis=keluar')
    const approvals = await $api('/approval')

    stats.value.masuk = suratMasuk.length
    stats.value.keluar = suratKeluar.length
    stats.value.pending = approvals.filter(a => a.status === 'pending').length
    stats.value.approved = approvals.filter(a => a.status === 'approved').length

  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

onMounted(fetchData)
</script>

<template>
  <div class="space-y-6">
    <h1 class="text-3xl font-semibold">Dashboard Kepsek</h1>

    <div v-if="loading">Loading...</div>

    <div v-else class="grid grid-cols-2 md:grid-cols-4 gap-4">

      <div class="p-5 bg-slate-800 rounded-2xl text-white">
        <p class="text-sm text-slate-400">Surat Masuk</p>
        <h2 class="text-2xl font-bold">{{ stats.masuk }}</h2>
      </div>

      <div class="p-5 bg-slate-800 rounded-2xl text-white">
        <p class="text-sm text-slate-400">Surat Keluar</p>
        <h2 class="text-2xl font-bold">{{ stats.keluar }}</h2>
      </div>

      <div class="p-5 bg-yellow-600 rounded-2xl text-white">
        <p class="text-sm">Pending Approval</p>
        <h2 class="text-2xl font-bold">{{ stats.pending }}</h2>
      </div>

      <div class="p-5 bg-green-600 rounded-2xl text-white">
        <p class="text-sm">Disetujui</p>
        <h2 class="text-2xl font-bold">{{ stats.approved }}</h2>
      </div>

    </div>
  </div>
</template>
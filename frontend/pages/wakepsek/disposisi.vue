<template>
  <div class="page-card p-5">
    <div class="mb-5">
      <h1 class="text-lg font-semibold text-black">Disposisi Surat Keluar</h1>
      <p class="mt-1 text-xs text-slate-400">Disposisi surat keluar yang menunggu persetujuan Wakepsek</p>
    </div>

    <!-- Filter Section -->
    <div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-3">
      <div>
        <label class="field-label">Tanggal Awal</label>
        <input v-model="filterTanggalAwal" type="date" class="field-input" />
      </div>
      <div>
        <label class="field-label">Tanggal Akhir</label>
        <input v-model="filterTanggalAkhir" type="date" class="field-input" />
      </div>
      <div>
        <label class="field-label">Kategori</label>
        <select v-model.number="kategoriFilter" class="field-input">
          <option :value="null">Semua</option>
          <option v-for="k in safeKategoriList" :key="k.id" :value="k.id">{{ k.nama }}</option>
        </select>
      </div>
    </div>

    <div v-if="pending" class="text-sm text-slate-500">Memuat data disposisi...</div>
    <div v-else-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">
      Gagal memuat data disposisi.
    </div>

    <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
      <table class="w-full min-w-[900px] text-sm text-slate-900">
        <thead class="bg-slate-100 text-[11px] font-medium text-slate-900">
          <tr>
            <th class="p-3 text-left">#</th>
            <th class="text-left">Perihal</th>
            <th class="text-left">Nomor Surat</th>
            <th class="text-left">Kategori</th>
            <th class="text-left">Status</th>
            <th class="text-left">Tanggal</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(item, i) in filteredData"
            :key="item.id"
            class="border-b border-slate-200 bg-white text-[12px] last:border-b-0 hover:bg-slate-50"
          >
            <td class="p-3">{{ i + 1 }}</td>
            <td class="max-w-[200px] break-words">{{ item.perihal || '-' }}</td>
            <td>{{ item.nomor_surat || '-' }}</td>
            <td>{{ item.kategori?.nama || '-' }}</td>
            <td>
              <!-- ✅ DIUBAH: Tampilkan status yang lebih jelas -->
              <span 
                class="status-pill" 
                :class="{
                  'status-waiting': item.status === 'menunggu',
                  'status-approved': item.status === 'disetujui_wakepsek' || item.status === 'disetujui',
                  'status-rejected': item.status === 'ditolak'
                }"
              >
                {{ getStatusText(item.status) }}
              </span>
            </td>
            <td>{{ formatTanggal(item.tanggal_dibuat) }}</td>
            <td>
              <div class="flex justify-center gap-2 py-2">
                <!-- ✅ DIUBAH: Button Setuju hanya muncul jika status masih 'menunggu' -->
                <button 
                  v-if="item.status === 'menunggu'"
                  class="table-action bg-[#22c55e]" 
                  :disabled="loading" 
                  @click="approve(item)"
                >
                  {{ loading && currentId === item.id ? '...' : 'Setuju' }}
                </button>
                
                <!-- ✅ DIUBAH: Button Tidak Setuju hanya muncul jika status masih 'menunggu' -->
                <button 
                  v-if="item.status === 'menunggu'"
                  class="table-action bg-[#ef4444]" 
                  :disabled="loading" 
                  @click="reject(item)"
                >
                  {{ loading && currentId === item.id ? '...' : 'Tidak Setuju' }}
                </button>
                
                <!-- ✅ TAMBAH: Jika sudah diproses, tampilkan pesan -->
                <span v-if="item.status !== 'menunggu'" class="text-xs text-slate-400">
                  {{ item.status === 'disetujui_wakepsek' ? 'Sudah disetujui, menunggu Kepsek' : '' }}
                  {{ item.status === 'disetujui' ? 'Sudah disetujui Kepsek' : '' }}
                  {{ item.status === 'ditolak' ? 'Sudah ditolak' : '' }}
                </span>
              </div>
            </td>
          </tr>
          <tr v-if="!filteredData.length">
            <td colspan="7" class="p-6 text-center text-sm text-slate-400">
              Tidak ada surat keluar yang perlu disposisi.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

definePageMeta({ 
  middleware: ['auth', 'role'],
  layout: 'default'
})

const config = useRuntimeConfig()
const token = useCookie('token')

const kategoriFilter = ref(null)
const filterTanggalAwal = ref('')
const filterTanggalAkhir = ref('')
const loading = ref(false)
const currentId = ref(null)

const { data, pending, error, refresh } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { 
    jenis: 'keluar',
    view: 'all'
  },
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const { data: kategoriList } = await useFetch(`${config.public.apiBase}/kategori`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const safeKategoriList = computed(() => Array.isArray(kategoriList.value) ? kategoriList.value : [])

// ✅ TAMBAH: Function untuk mendapatkan teks status
const getStatusText = (status) => {
  switch(status) {
    case 'menunggu':
      return 'Menunggu Persetujuan Wakepsek'
    case 'disetujui_wakepsek':
      return 'Disetujui Wakepsek (Menunggu Kepsek)'
    case 'disetujui':
      return 'Disetujui Kepsek'
    case 'ditolak':
      return 'Ditolak'
    default:
      return status || '-'
  }
}

const filteredData = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  
  return items
    .filter(item => {
      // 🔥 Tampilkan surat dengan status:
      // - menunggu (belum diproses)
      // - disetujui_wakepsek (sudah disetujui, untuk info)
      // - disetujui (sudah final)
      // - ditolak (sudah ditolak)
      return (
        item.status === 'menunggu' ||
        item.status === 'disetujui_wakepsek' ||
        item.status === 'disetujui' ||
        item.status === 'ditolak'
      )
    })
    .filter(item => {
      const tanggalItem = item?.tanggal_dibuat || ''
      const matchAwal = !filterTanggalAwal.value || tanggalItem >= filterTanggalAwal.value
      const matchAkhir = !filterTanggalAkhir.value || tanggalItem <= filterTanggalAkhir.value
      const matchKategori = !kategoriFilter.value || item.kategori_id === kategoriFilter.value
      return matchAwal && matchAkhir && matchKategori
    })
})

const approve = async (item) => {
  // ✅ TAMBAH: Cegah approve jika status bukan 'menunggu'
  if (item.status !== 'menunggu') {
    window.alert('Surat sudah diproses sebelumnya!')
    return
  }
  
  if (!window.confirm(`Setujui surat "${item.perihal}"?`)) return
  
  loading.value = true
  currentId.value = item.id
  
  try {
    await $fetch(`${config.public.apiBase}/surat/${item.id}/approve`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` }
    })
    await refresh()
    window.alert('Surat berhasil disetujui dan akan diteruskan ke Kepsek')
  } catch (err) {
    window.alert(err?.data?.message || 'Gagal menyetujui')
  } finally {
    loading.value = false
    currentId.value = null
  }
}

const reject = async (item) => {
  // ✅ TAMBAH: Cegah reject jika status bukan 'menunggu'
  if (item.status !== 'menunggu') {
    window.alert('Surat sudah diproses sebelumnya!')
    return
  }
  
  const reason = window.prompt('Alasan penolakan:')
  if (!reason) return
  
  if (!window.confirm(`Tolak surat "${item.perihal}"?`)) return
  
  loading.value = true
  currentId.value = item.id
  
  try {
    await $fetch(`${config.public.apiBase}/surat/${item.id}/reject`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: { catatan: reason }
    })
    await refresh()
    window.alert('Surat ditolak')
  } catch (err) {
    window.alert(err?.data?.message || 'Gagal menolak')
  } finally {
    loading.value = false
    currentId.value = null
  }
}

const formatTanggal = (tanggal) => {
  if (!tanggal) return '-'
  const [year, month, day] = tanggal.split('-')
  return `${day}/${month}/${year}`
}
</script>

<style scoped>
.page-card { background: #ffffff; border-radius: 12px; border: 1px solid #e5e7eb; }
.field-label { display: block; margin-bottom: 6px; font-size: 12px; color: #6b7280; font-weight: 500; }
.field-input { width: 100%; height: 38px; border-radius: 8px; border: 1px solid #e5e7eb; background: #ffffff; padding: 0 12px; font-size: 13px; }
.field-input:focus { outline: none; border-color: #3b82f6; }
.status-pill { display: inline-flex; align-items: center; justify-content: center; min-width: 190px; border-radius: 6px; padding: 4px 8px; font-size: 11px; font-weight: 600; }
.status-waiting { background: rgba(59, 130, 246, 0.18); color: #1e40af; }
.status-approved { background: rgba(34, 197, 94, 0.18); color: #166534; }
.status-rejected { background: rgba(239, 68, 68, 0.18); color: #991b1b; }
.table-action { border-radius: 6px; padding: 6px 12px; font-size: 11px; color: white; border: none; cursor: pointer; transition: opacity 0.2s; }
.table-action:hover:not(:disabled) { opacity: 0.8; }
.table-action:disabled { cursor: not-allowed; opacity: 0.5; }
</style>
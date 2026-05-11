<template>
  <div class="page-card p-5">
    <div class="mb-5">
      <h1 class="text-lg font-semibold text-black">Surat Keluar</h1>
      <p class="mt-1 text-xs text-slate-400">
        Daftar surat keluar yang sudah disetujui Wakepsek
      </p>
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
          <option :value="null">Semua Kategori</option>
          <option v-for="k in safeKategoriList" :key="k.id" :value="k.id">{{ k.nama }}</option>
        </select>
      </div>
    </div>

    <div v-if="pending" class="text-sm text-slate-500">Memuat data surat...</div>
    <div v-else-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-600">
      Gagal memuat data surat.
    </div>

    <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
      <table class="w-full min-w-[900px] text-sm text-slate-900">
        <thead class="bg-slate-100 text-[11px] font-medium text-slate-900">
          <tr>
            <th class="p-3 text-left">#</th>
            <th class="text-left">Perihal Surat</th>
            <th class="text-left">Nomor Surat</th>
            <th class="text-left">Kategori</th>
            <th class="text-left">Status</th>
            <th class="text-left">Tanggal Dibuat</th>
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
            <td class="max-w-[250px] break-words">{{ item.perihal || '-' }}</td>
            <td>{{ item.nomor_surat || '-' }}</td>
            <td>{{ item.kategori?.nama || '-' }}</td>
            <td>
              <span :class="getStatusClass(item)">
                {{ getStatusText(item) }}
              </span>
             </td>
            <td>{{ formatTanggal(item.tanggal_dibuat) }}</td>
            <td>
              <div class="flex justify-center gap-2">
                <!-- Tombol Setuju: disable kalau sudah approved atau sudah direject -->
                <button 
                  class="table-action approve-btn" 
                  :disabled="loading || isApproved(item) || isRejected(item)" 
                  @click="approve(item)"
                >
                  {{ loading && currentId === item.id ? '...' : '✅ Setuju' }}
                </button>
                <!-- Tombol Tidak Setuju: disable kalau sudah approved atau sudah direject -->
                <button 
                  class="table-action reject-btn" 
                  :disabled="loading || isApproved(item) || isRejected(item)" 
                  @click="reject(item)"
                >
                  {{ loading && currentId === item.id ? '...' : '❌ Tidak Setuju' }}
                </button>
              </div>
              <div v-if="item.catatan_penolakan" class="mt-1 text-center text-[10px] text-red-500">
                Alasan: {{ item.catatan_penolakan }}
              </div>
             </td>
           </tr>
          <tr v-if="!filteredData.length">
            <td colspan="7" class="p-6 text-center text-sm text-slate-400">
              Tidak ada surat keluar yang perlu diproses.
             </td>
           </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

definePageMeta({ middleware: ['auth', 'role'] })

const config = useRuntimeConfig()
const token = useCookie('token')

const kategoriFilter = ref(null)
const filterTanggalAwal = ref('')
const filterTanggalAkhir = ref('')
const loading = ref(false)
const currentId = ref(null)

const { data, pending, error, refresh } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { jenis: 'keluar' },
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const { data: kategoriList } = await useFetch(`${config.public.apiBase}/kategori`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const safeKategoriList = computed(() => Array.isArray(kategoriList.value) ? kategoriList.value : [])

// Helper functions untuk status
const isApproved = (item) => item.status === 'disetujui'
const isRejected = (item) => item.status === 'ditolak'
const isWaitingForKepsek = (item) => item.status === 'disetujui_wakepsek'

const getStatusText = (item) => {
  if (isApproved(item)) return '✅ Disetujui'
  if (isRejected(item)) return '❌ Ditolak'
  return '⏳ Menunggu Persetujuan Kepsek'
}

const getStatusClass = (item) => {
  if (isApproved(item)) return 'status-pill status-approved'
  if (isRejected(item)) return 'status-pill status-rejected'
  return 'status-pill status-waiting'
}

// 🔥 FILTER: 
// - Tampilkan yang 'disetujui_wakepsek' (belum diproses)
// - Tampilkan yang 'disetujui' (sudah approve) TETAP MUNCUL
// - Yang 'ditolak' TIDAK ditampilkan (langsung ilang)
const filteredData = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  
  return items
    .filter(item => {
      // 🔥 TIDAK MENAMPILKAN YANG DITOLAK
      if (item.status === 'ditolak') return false
      // Tampilkan yang statusnya 'disetujui_wakepsek' ATAU 'disetujui'
      return item.status === 'disetujui_wakepsek' || item.status === 'disetujui'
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
  // Kalau udah approved atau rejected, jangan proses
  if (isApproved(item)) {
    window.alert('Surat ini sudah disetujui sebelumnya')
    return
  }
  if (isRejected(item)) {
    window.alert('Surat ini sudah ditolak, tidak bisa disetujui')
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
    window.alert('Surat berhasil disetujui')
  } catch (err) {
    window.alert(err?.data?.message || 'Gagal menyetujui surat')
  } finally {
    loading.value = false
    currentId.value = null
  }
}

const reject = async (item) => {
  // Kalau udah approved atau udah rejected, jangan proses
  if (isApproved(item)) {
    window.alert('Surat ini sudah disetujui, tidak bisa ditolak')
    return
  }
  if (isRejected(item)) {
    window.alert('Surat ini sudah ditolak sebelumnya')
    return
  }
  
  const reason = window.prompt('Alasan penolakan:')
  if (!reason || reason.trim() === '') {
    window.alert('Alasan penolakan harus diisi!')
    return
  }
  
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
    window.alert(err?.data?.message || 'Gagal menolak surat')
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
.status-approved { background: rgba(34, 197, 94, 0.18); color: #166534; }
.status-waiting { background: rgba(245, 158, 11, 0.18); color: #92400e; }
.status-rejected { background: rgba(239, 68, 68, 0.18); color: #991b1b; }

.table-action { border-radius: 6px; padding: 6px 12px; font-size: 11px; font-weight: 500; border: none; cursor: pointer; transition: all 0.2s ease; }
.table-action:disabled { cursor: not-allowed; opacity: 0.5; }
.approve-btn { background: #22c55e; color: white; }
.approve-btn:hover:not(:disabled) { background: #16a34a; }
.reject-btn { background: #ef4444; color: white; }
.reject-btn:hover:not(:disabled) { background: #dc2626; }
</style>
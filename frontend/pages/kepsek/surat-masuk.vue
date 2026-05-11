<template>
  <div>
    <div class="page-card p-5">
      <div class="mb-5 flex items-start justify-between gap-4">
        <div>
          <h1 class="text-lg font-semibold text-black">Surat Masuk</h1>
          <p class="mt-1 text-xs text-slate-400">
            Menampilkan data Surat Masuk (Menunggu & Disetujui)
          </p>
        </div>
      </div>

      <div v-if="hasDataError" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg">
        <p class="text-sm text-red-600">
          ⚠️ Gagal memuat data master. Pastikan Anda sudah login dan koneksi internet stabil.
        </p>
      </div>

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
            <option v-for="k in safeKategoriList" :key="k.id" :value="k.id">
              {{ k.nama }}
            </option>
          </select>
        </div>
      </div>

      <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="w-full min-w-[900px] text-sm text-slate-900">
          <thead class="bg-slate-100 text-[11px] font-medium text-slate-900">
            <tr>
              <th class="p-3 text-left">#</th>
              <th class="text-left">Perihal Surat (Keterangan)</th>
              <th class="text-left">Nomor Surat</th>
              <th class="text-left">Kategori</th>
              <th class="text-left">Ditujukan Kepada</th>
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
              <td>{{ item.perihal }}</td>
              <td>{{ item.nomor_surat }}</td>
              <td>{{ item.kategori?.nama || item.kategori }}</td>
              <td>{{ item.tujuan?.nama || item.ditujukan_kepada }}</td>
              <td>
                <span
                  :class="{
                    'status-pill status-approved': item.status === 'disetujui',
                    'status-pill status-waiting': item.status === 'menunggu'
                  }"
                >
                  {{ item.status === 'disetujui' ? 'Disetujui' : 'Menunggu' }}
                </span>
              </td>
              <td>{{ formatTanggal(item.tanggal_dibuat) }}</td>
              <td>
                <div class="flex justify-center gap-2 py-2">
                  <!-- Tombol Approve -->
                  <button
                    class="table-action bg-[#22c55e]"
                    :class="{ 'table-action-disabled': !isPending(item) }"
                    :disabled="!isPending(item)"
                    @click="approve(item)"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M14 9V5a3 3 0 00-6 0v4H5a2 2 0 00-2 2v6a2 2 0 002 2h9a2 2 0 001.8-1.1l3-6A2 2 0 0017 9h-3z" />
                    </svg>
                  </button>

                  <!-- Tombol Reject -->
                  <button
                    class="table-action bg-[#ef4444]"
                    :class="{ 'table-action-disabled': !isPending(item) }"
                    :disabled="!isPending(item)"
                    @click="reject(item)"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M10 15v4a3 3 0 006 0v-4h3a2 2 0 002-2V7a2 2 0 00-2-2H10a2 2 0 00-1.8 1.1l-3 6A2 2 0 007 15h3z" />
                    </svg>
                  </button>

                  <!-- Tombol Print (hanya untuk yang sudah disetujui) - PRINT PDF LANGSUNG -->
                  <button
                    class="table-action bg-[#3b82f6]"
                    :class="{ 'table-action-disabled': !isApproved(item) }"
                    :disabled="!isApproved(item)"
                    @click="printSurat(item)"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M6 9V4h12v5M6 18h12v-5H6v5zm-2-5h16a2 2 0 002-2v-2a2 2 0 00-2-2H4a2 2 0 00-2 2v2a2 2 0 002 2z" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="!filteredData.length">
              <td colspan="8" class="p-6 text-center text-sm text-slate-400">
                Tidak ada data surat masuk.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-4 flex justify-center gap-2">
      <button class="pagination-btn" type="button">‹</button>
      <button class="pagination-active" type="button">1</button>
      <button class="pagination-btn" type="button">›</button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

definePageMeta({
  middleware: ['auth', 'role']
})

const config = useRuntimeConfig()
const token = useCookie('token')

// Helper untuk mendapatkan URL storage yang benar
const getStorageUrl = (path) => {
  if (!path) return null
  // Hapus /api dari base URL dan tambahkan /storage
  const baseUrl = config.public.apiBase.replace('/api', '')
  return `${baseUrl}/storage/${path}`
}

// State filters
const kategoriFilter = ref(null)
const filterTanggalAwal = ref('')
const filterTanggalAkhir = ref('')

// Fetch surat (jenis masuk)
const { data, refresh } = await useFetch(`${config.public.apiBase}/surat`, {
  query: {
    jenis: 'masuk'
  },
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

// Fetch kategori & tujuan
const { data: kategoriList, error: kategoriError } = await useFetch(`${config.public.apiBase}/kategori`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})
const { data: tujuanList } = await useFetch(`${config.public.apiBase}/tujuan`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const safeKategoriList = computed(() => Array.isArray(kategoriList.value) ? kategoriList.value : [])
const safeTujuanList = computed(() => Array.isArray(tujuanList.value) ? tujuanList.value : [])
const hasDataError = computed(() => kategoriError.value)

// Helper functions
const formatTanggal = (dateStr) => {
  if (!dateStr) return '-'
  const [year, month, day] = dateStr.split('-')
  return `${day}/${month}/${year}`
}

const isPending = (item) => item.status === 'menunggu'
const isApproved = (item) => item.status === 'disetujui'

// Filter data: tampilkan yang statusnya 'menunggu' ATAU 'disetujui'
const filteredData = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  
  return items.filter((item) => {
    // Hanya tampilkan yang menunggu atau disetujui
    if (item.status !== 'menunggu' && item.status !== 'disetujui') return false
    
    const tanggalItem = item?.tanggal_dibuat || ''
    const matchAwal = !filterTanggalAwal.value || tanggalItem >= filterTanggalAwal.value
    const matchAkhir = !filterTanggalAkhir.value || tanggalItem <= filterTanggalAkhir.value
    const matchKategori = !kategoriFilter.value || item.kategori_id === kategoriFilter.value
    
    return matchAwal && matchAkhir && matchKategori
  })
})

// Approve surat
const approve = async (item) => {
  if (!isPending(item)) return
  
  const confirmed = window.confirm(`Setujui surat "${item.perihal}"?`)
  if (!confirmed) return
  
  try {
    await $fetch(`${config.public.apiBase}/surat/${item.id}/approve`, {
      method: 'POST',
      headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
      timeout: 10000
    })
    await refresh()
    alert(`Surat "${item.perihal}" berhasil disetujui!`)
  } catch (error) {
    console.error('Approve error:', error)
    window.alert(error?.data?.message || error?.message || 'Gagal menyetujui surat.')
  }
}

// Reject surat
const reject = async (item) => {
  if (!isPending(item)) return
  
  const confirmed = window.confirm(`Tolak surat "${item.perihal}"?`)
  if (!confirmed) return
  
  try {
    await $fetch(`${config.public.apiBase}/surat/${item.id}/reject`, {
      method: 'POST',
      headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
      timeout: 10000
    })
    await refresh()
    alert(`Surat "${item.perihal}" telah ditolak.`)
  } catch (error) {
    console.error('Reject error:', error)
    window.alert(error?.data?.message || error?.message || 'Gagal menolak surat.')
  }
}

// 🔥 PRINT SURAT - PRINT FILE PDF LANGSUNG (SAMA KAYA ADMIN)
const printSurat = (item) => {
  if (!isApproved(item)) return
  
  // Cek apakah ada file
  if (!item.file) {
    window.alert('Tidak ada file yang dilampirkan untuk surat ini.')
    return
  }
  
  // 🔥 PAKAI HELPER getStorageUrl
  const fileUrl = getStorageUrl(item.file)
  const fileExt = item.file.split('.').pop().toLowerCase()
  
  console.log('File path from DB:', item.file)
  console.log('Full URL:', fileUrl)
  
  // Kalau PDF, langsung buka dan print
  if (fileExt === 'pdf') {
    const printWindow = window.open(fileUrl, '_blank')
    if (printWindow) {
      printWindow.onload = () => {
        setTimeout(() => {
          printWindow.print()
        }, 500)
      }
    } else {
      window.alert('Popup diblokir browser. Izinkan popup untuk mencetak.')
    }
    return
  }
  
  // Kalau BUKAN PDF, kasih tau dan tawarkan download
  const confirmDownload = confirm(`File ${fileExt.toUpperCase()} bukan PDF.\nFungsi print saat ini hanya support file PDF.\n\nDownload file untuk dibuka manual?`)
  if (confirmDownload) {
    const link = document.createElement('a')
    link.href = fileUrl
    link.download = item.file.split('/').pop()
    link.click()
  }
}
</script>

<style scoped>
.page-card {
  background: #ffffff;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
}

.field-label {
  display: block;
  margin-bottom: 6px;
  font-size: 12px;
  color: #6b7280;
  font-weight: 500;
}

.field-input {
  width: 100%;
  height: 38px;
  border-radius: 8px;
  border: 1px solid #fce4ca;
  background: #fffaf5;
  padding: 0 12px;
  font-size: 13px;
  color: #111827;
}

.field-input:focus {
  outline: none;
  border-color: #f59e0b;
  box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.2);
}

.status-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 86px;
  border-radius: 6px;
  padding: 4px 8px;
  font-size: 11px;
  font-weight: 600;
}

.status-approved {
  background: rgba(34, 197, 94, 0.18);
  color: #166534;
}

.status-waiting {
  background: rgba(245, 158, 11, 0.18);
  color: #92400e;
}

.table-action {
  border-radius: 6px;
  padding: 4px 10px;
  font-size: 11px;
  color: white;
  border: none;
  cursor: pointer;
  transition: opacity 0.2s;
}

.table-action:hover:not(:disabled) {
  opacity: 0.85;
}

.table-action-disabled {
  cursor: not-allowed;
  opacity: 0.5;
}

.pagination-btn,
.pagination-active {
  height: 32px;
  min-width: 32px;
  border-radius: 6px;
  padding: 0 10px;
  font-size: 13px;
  border: none;
  cursor: pointer;
}

.pagination-btn {
  background: #f3f4f6;
  color: #374151;
}

.pagination-active {
  background: #2563eb;
  color: white;
}
</style>
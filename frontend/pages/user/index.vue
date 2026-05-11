<template>
  <div class="min-h-screen bg-white p-8">
    <div class="max-w-5xl mx-auto">
      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Selamat datang {{ userName }}</h1>
        <p class="text-gray-500 text-sm mt-1">Silahkan melihat berbagai macam surat yang telah dikeluarkan oleh Sekolah SMK Negeri 71</p>
      </div>

      <!-- Cards Grid (2 Card) - Sesuai gambar -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
        <!-- Card Surat Diterima -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-md transition">
          <div class="flex items-start justify-between">
            <div>
              <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mb-3">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
              </div>
              <p class="text-gray-500 text-sm">Surat Yang Diterima</p>
              <p class="text-5xl font-bold text-gray-800 mt-1">{{ totalSurat }}</p>
              <p class="text-gray-400 text-xs mt-2">Olah untuk selanjutnya</p>
            </div>
            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center">
              <span class="text-xs text-gray-400">📊</span>
            </div>
          </div>
        </div>

        <!-- Card Surat Belum Terbaca -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-md transition">
          <div class="flex items-start justify-between">
            <div>
              <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center mb-3">
                <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
              </div>
              <p class="text-gray-500 text-sm">Surat Yang Belum Terbaca</p>
              <p class="text-5xl font-bold text-gray-800 mt-1">{{ totalBelumDibaca }}</p>
              <p class="text-gray-400 text-xs mt-2">Klik untuk membaca</p>
            </div>
            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center">
              <span class="text-xs text-gray-400">🔔</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Diagram Batang Vertikal -->
      <div class="bg-white border border-gray-200 rounded-2xl p-6 mb-10">
        <h3 class="text-md font-semibold text-gray-800 mb-6">📊 Diagram Surat yang telah masuk (Dalam 1 Bulan)</h3>
        
        <div class="relative h-80">
          <!-- Y-Axis Labels -->
          <div class="absolute -left-10 h-full flex flex-col justify-between text-xs text-gray-400">
            <span>14</span>
            <span>12</span>
            <span>10</span>
            <span>8</span>
            <span>6</span>
            <span>4</span>
            <span>2</span>
            <span>0</span>
          </div>
          
          <!-- Bars -->
          <div class="ml-8 h-full flex items-end justify-around gap-4">
            <div v-for="item in chartData" :key="item.label" class="flex flex-col items-center gap-2 w-full">
              <div class="relative w-full flex justify-center">
                <div 
                  class="w-12 rounded-t-lg transition-all duration-500"
                  :style="{ 
                    height: `${(item.value / maxValue) * 200}px`,
                    backgroundColor: item.color,
                    minHeight: '4px'
                  }"
                >
                  <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-xs font-medium text-gray-600">
                    {{ item.value }}
                  </span>
                </div>
              </div>
              <div class="text-xs text-gray-600 font-medium mt-2">{{ item.label }}</div>
            </div>
          </div>
        </div>
        
        <div class="ml-8 mt-3 text-center text-xs text-gray-400">X-Axis: Kategori Surat</div>
        
        <div class="flex flex-wrap justify-center gap-6 mt-8 pt-4 border-t border-gray-100">
          <div v-for="item in chartData" :key="item.label" class="flex items-center gap-2">
            <div class="w-3 h-3 rounded" :style="{ backgroundColor: item.color }"></div>
            <span class="text-xs text-gray-600">{{ item.label }}</span>
          </div>
        </div>
      </div>

      <!-- Rinyat Surat -->
      <div class="mb-4">
        <h2 class="text-md font-semibold text-gray-800">Riwayat Surat</h2>
        <p class="text-xs text-gray-400">Menampilkan maklumat &amp; surat per kalangan</p>
      </div>

      <!-- List Surat -->
      <div class="space-y-3">
        <div 
          v-for="item in suratList" 
          :key="item.id" 
          class="border rounded-xl p-4 hover:shadow-md transition cursor-pointer"
          :class="{
            'bg-white border-gray-200': item.is_read,
            'bg-blue-50/50 border-blue-300 shadow-sm': !item.is_read
          }"
          @click="bacaSurat(item)"
        >
          <div class="flex items-center justify-between">
            <div class="flex-1">
              <div class="flex items-center gap-2">
                <h3 class="font-semibold text-gray-800 text-sm">{{ item.perihal || 'Surat' }}</h3>
                <div v-if="!item.is_read" class="w-2 h-2 bg-blue-500 rounded-full animate-pulse"></div>
                <span v-if="!item.is_read" class="text-[9px] font-medium text-blue-600 bg-blue-100 px-1.5 py-0.5 rounded-full">Baru</span>
              </div>
              <p class="text-xs text-gray-400 mt-1">
                {{ formatTanggal(item.tanggal_dibuat) }} - Surat: {{ item.nomor_surat || '-' }}
              </p>
            </div>
            <span 
              class="px-2 py-1 rounded-full text-[10px] font-medium ml-3 whitespace-nowrap"
              :class="{
                'bg-green-100 text-green-700': item.status === 'disetujui',
                'bg-yellow-100 text-yellow-700': item.status === 'menunggu' || item.status === 'disetujui_wakepsek',
                'bg-red-100 text-red-700': item.status === 'ditolak'
              }"
            >
              {{ getStatusLabel(item.status) }}
            </span>
          </div>
        </div>

        <div v-if="suratList.length === 0" class="bg-white border border-gray-200 rounded-xl p-12 text-center">
          <span class="text-5xl mb-2 block">📭</span>
          <p class="text-gray-400 text-sm">Belum ada surat yang diterima</p>
        </div>
      </div>
    </div>

    <!-- Modal Baca Surat -->
    <div v-if="showModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" @click.self="closeModal">
      <div class="bg-white rounded-xl max-w-4xl w-full max-h-[90vh] overflow-hidden shadow-2xl">
        <div class="flex justify-between items-center p-4 border-b bg-gray-50">
          <h3 class="font-semibold text-gray-800">{{ selectedSurat?.perihal }}</h3>
          <button @click="closeModal" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
        </div>
        <div class="p-5 overflow-y-auto max-h-[calc(90vh-120px)]">
          <div class="mb-5 grid grid-cols-2 gap-4 text-sm bg-gray-50 p-4 rounded-lg">
            <div><span class="text-gray-500">Nomor Surat:</span> {{ selectedSurat?.nomor_surat }}</div>
            <div><span class="text-gray-500">Tanggal:</span> {{ formatTanggal(selectedSurat?.tanggal_dibuat) }}</div>
            <div><span class="text-gray-500">Kategori:</span> {{ selectedSurat?.kategori?.nama || '-' }}</div>
            <div><span class="text-gray-500">Status:</span> {{ getStatusLabel(selectedSurat?.status) }}</div>
          </div>
          <div v-if="selectedSurat?.file" class="mt-4">
            <iframe :src="getStorageUrl(selectedSurat.file)" class="w-full h-96 rounded-lg border" frameborder="0"></iframe>
          </div>
          <div v-else class="mt-4 p-10 bg-gray-100 rounded-lg text-center">
            <span class="text-gray-400">📄 Tidak ada file</span>
          </div>
        </div>
        <div class="p-4 border-t bg-gray-50 flex justify-end">
          <button @click="closeModal" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition">
            Tutup
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })

const config = useRuntimeConfig()
const token = useCookie('token')
const role = useCookie('role')

const suratList = ref([])
const userName = ref('')
const currentUserId = ref(null) 
const showModal = ref(false)
const selectedSurat = ref(null)

const getStorageUrl = (path) => {
  if (!path) return '#'
  const baseUrl = config.public.apiBase.replace('/api', '')
  return `${baseUrl}/storage/${path}`
}

const fetchProfile = async () => {
  try {
    const res = await $fetch(`${config.public.apiBase}/profile`, {
      headers: { Authorization: `Bearer ${token.value}` }
    })
    currentUserId.value = res.id  // ← ini yang hilang
    userName.value = res.name || (
      role.value === 'ortu' ? 'Orang Tua' :
      role.value === 'guru' ? 'Guru' : 'Siswa'
    )
  } catch (error) {
    userName.value = 'Pengguna'
  }
}

const fetchSurat = async () => {
  try {
    const res = await $fetch(`${config.public.apiBase}/surat`, {
      headers: { Authorization: `Bearer ${token.value}` }
    })
    const surats = Array.isArray(res) ? res : []

    if (role.value === 'ortu') {
      suratList.value = surats.filter(item => {
        // Exclude surat masuk khusus guru
        if (item.jenis === 'masuk' && item.tujuan_type === 'khusus') return false
        const suratMasukDisetujui = item.jenis === 'masuk' && item.status === 'disetujui'
        const suratKeluar = item.jenis === 'keluar' && [3, 4].includes(item.tujuan_id) && item.status === 'disetujui'
        return suratMasukDisetujui || suratKeluar
      })
    } else if (role.value === 'user') {
      suratList.value = surats.filter(item => {
        // Exclude surat masuk khusus guru
        if (item.jenis === 'masuk' && item.tujuan_type === 'khusus') return false
        const suratMasukDisetujui = item.jenis === 'masuk' && item.status === 'disetujui'
        const suratKeluar = item.jenis === 'keluar' && item.tujuan_id === 3 && item.status === 'disetujui'
        return suratMasukDisetujui || suratKeluar
      })
    } else if (role.value === 'guru') {
      suratList.value = surats.filter(item =>
        // Surat masuk khusus yang memang untuk guru ini
        (item.jenis === 'masuk' && item.tujuan_type === 'khusus' && item.guru_id === currentUserId.value) ||
        // Surat keluar yang disetujui
        (item.jenis === 'keluar' && item.status === 'disetujui')
      )
    } else {
      suratList.value = surats.filter(item =>
        item.status === 'disetujui' && !(item.jenis === 'masuk' && item.tujuan_type === 'khusus')
      )
    }

    suratList.value.sort((a, b) => {
      if (!a.is_read && b.is_read) return -1
      if (a.is_read && !b.is_read) return 1
      return 0
    })
  } catch (error) {
    console.error('Fetch surat error:', error)
    suratList.value = []
  }
}

const markAsRead = async (id) => {
  try {
    const res = await $fetch(`${config.public.apiBase}/surat/${id}/mark-read`, {
      method: 'PUT',
      headers: { Authorization: `Bearer ${token.value}` }
    })
    
    if (res.success) {
      // Update local state
      const surat = suratList.value.find(s => s.id === id)
      if (surat && !surat.is_read) {
        surat.is_read = true
      }
    }
  } catch (error) {
    console.error('Mark as read error:', error)
  }
}

const totalSurat = computed(() => suratList.value.length)
const totalBelumDibaca = computed(() => suratList.value.filter(s => !s.is_read).length)

const chartData = computed(() => {
  const counts = {
    'Penggunaan': suratList.value.filter(s => s.kategori?.nama?.toLowerCase().includes('pengumuman') || s.kategori?.nama?.toLowerCase().includes('penggunaan')).length,
    'Informasi': suratList.value.filter(s => s.kategori?.nama?.toLowerCase().includes('informasi')).length,
    'Mutasi': suratList.value.filter(s => s.kategori?.nama?.toLowerCase().includes('mutasi')).length,
    'Undangan': suratList.value.filter(s => s.kategori?.nama?.toLowerCase().includes('undangan')).length
  }
  
  return [
    { label: 'Penggunaan', value: counts['Penggunaan'], color: '#3b82f6' },
    { label: 'Informasi', value: counts['Informasi'], color: '#10b981' },
    { label: 'Mutasi', value: counts['Mutasi'], color: '#f59e0b' },
    { label: 'Undangan', value: counts['Undangan'], color: '#8b5cf6' }
  ]
})

const maxValue = computed(() => {
  const values = chartData.value.map(d => d.value)
  const max = Math.max(...values, 1)
  return max > 10 ? max : 10
})

const getStatusLabel = (status) => {
  if (status === 'disetujui') return 'Disetujui'
  if (status === 'disetujui_wakepsek') return 'Menunggu Kepsek'
  if (status === 'ditolak') return 'Ditolak'
  return 'Menunggu'
}

const formatTanggal = (dateStr) => {
  if (!dateStr) return '-'
  const parts = dateStr.split('-')
  if (parts.length === 3) {
    return `${parts[2]}/${parts[1]}/${parts[0]}`
  }
  return dateStr
}

const bacaSurat = async (item) => {
  selectedSurat.value = item
  showModal.value = true
  
  if (!item.is_read) {
    await markAsRead(item.id)
    item.is_read = true
  }
}

const closeModal = () => {
  showModal.value = false
  selectedSurat.value = null
}

onMounted(async () => {
  await fetchProfile()
  await fetchSurat()
})
</script>
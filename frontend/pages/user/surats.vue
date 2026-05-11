<template>
  <div class="min-h-screen bg-slate-50 p-6">
    <div class="max-w-6xl mx-auto">
      <!-- Header -->
      <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-800">{{ role === 'ortu' ? 'Orang Tua' : 'Siswa' }}</h1>
        <p class="text-slate-500 text-xs mt-1">Selamat datang {{ userName }}</p>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
          <p class="text-xs text-slate-500">Total Surat</p>
          <p class="text-2xl font-bold text-slate-800">{{ totalSurat }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100">
          <p class="text-xs text-slate-500">Belum Terbaca</p>
          <p class="text-2xl font-bold text-orange-500">{{ totalBelumDibaca }}</p>
        </div>
      </div>

      <!-- Card Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div 
          v-for="item in suratList" 
          :key="item.id" 
          class="group bg-white rounded-xl shadow-sm border overflow-hidden hover:shadow-md transition-all duration-300 cursor-pointer"
          :class="{
            'border-slate-100': item.is_read,
            'border-blue-300 bg-blue-50/20': !item.is_read
          }"
          @click="bukaSurat(item)"
        >
          <!-- Category Badge -->
          <div class="relative">
            <div class="absolute top-0 left-0 z-10">
              <span 
                class="inline-block px-2.5 py-1 text-[9px] font-semibold rounded-br-lg"
                :class="{
                  'bg-blue-500 text-white': item.kategori?.nama === 'Surat Informasi',
                  'bg-purple-500 text-white': item.kategori?.nama === 'Surat Undangan',
                  'bg-orange-500 text-white': item.kategori?.nama === 'Surat Pengumuman',
                  'bg-green-500 text-white': item.kategori?.nama === 'Surat Mutasi',
                  'bg-gray-500 text-white': !item.kategori?.nama
                }"
              >
                {{ item.kategori?.nama || 'Umum' }}
              </span>
            </div>
            
            <div class="pt-4 px-3 pb-2 bg-gradient-to-r from-slate-50 to-white">
              <div class="flex justify-end items-center gap-2">
                <div v-if="!item.is_read" class="w-2 h-2 bg-blue-500 rounded-full animate-pulse"></div>
                <span 
                  class="px-2 py-0.5 rounded-full text-[9px] font-medium"
                  :class="{
                    'bg-green-100 text-green-700': item.status === 'disetujui',
                    'bg-yellow-100 text-yellow-700': item.status === 'menunggu' || item.status === 'disetujui_wakepsek',
                    'bg-red-100 text-red-700': item.status === 'ditolak'
                  }"
                >
                  {{ getStatusLabel(item.status) }}
                </span>
              </div>
              <h3 class="font-medium text-slate-800 text-sm mt-1 line-clamp-1">{{ item.perihal || 'Surat' }}</h3>
              <p class="text-[9px] text-slate-400">No. {{ item.nomor_surat || '-' }}</p>
            </div>
          </div>

          <!-- Preview PDF -->
          <div class="border-t border-slate-100">
            <div v-if="item.file" class="relative" @click.stop>
              <iframe 
                :src="getStorageUrl(item.file)" 
                class="w-full h-48 bg-slate-100 pointer-events-none"
                frameborder="0"
              ></iframe>
              <div class="absolute bottom-2 right-2">
                <a 
                  :href="getStorageUrl(item.file)" 
                  target="_blank" 
                  class="bg-black/50 hover:bg-black/70 text-white text-[9px] px-2 py-1 rounded transition"
                  @click="perbesarSurat(item, $event)"
                >
                  🔍 Perbesar
                </a>
              </div>
            </div>
            <div v-else class="h-32 bg-slate-100 flex items-center justify-center">
              <span class="text-xs text-slate-400">📄 Tidak ada file</span>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-if="suratList.length === 0" class="col-span-full">
          <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-8 text-center">
            <span class="text-4xl mb-2 block">📭</span>
            <p class="text-slate-400 text-sm">Belum ada surat yang diterima</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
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
const showModal = ref(false)
const selectedSurat = ref(null)

const getStorageUrl = (path) => {
  if (!path) return '#'
  const baseUrl = config.public.apiBase.replace('/api', '')
  return `${baseUrl}/storage/${path}`
}

const markAsRead = async (id) => {
  try {
    const res = await $fetch(`${config.public.apiBase}/surat/${id}/mark-read`, {
      method: 'PUT',
      headers: { Authorization: `Bearer ${token.value}` }
    })
    
    if (res.success) {
      await fetchSurat()
    }
    
    return res.success
  } catch (error) {
    console.error('Mark as read error:', error)
    return false
  }
}

const bukaSurat = async (item) => {
  selectedSurat.value = item
  showModal.value = true
  
  if (!item.is_read) {
    await markAsRead(item.id)
  }
}

const perbesarSurat = async (item, event) => {
  event.stopPropagation()
  window.open(getStorageUrl(item.file), '_blank')
  
  if (!item.is_read) {
    await markAsRead(item.id)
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
        const suratMasukDisetujui = item.jenis === 'masuk' && item.status === 'disetujui'
        const suratKeluarUntukOrtu = item.jenis === 'keluar' && item.tujuan_id === 4
        return suratMasukDisetujui || suratKeluarUntukOrtu
      })
    } else if (role.value === 'user') {
      suratList.value = surats.filter(item => {
        const suratMasukDisetujui = item.jenis === 'masuk' && item.status === 'disetujui'
        const suratKeluarUntukUser = item.jenis === 'keluar' && item.tujuan_id === 3
        return suratMasukDisetujui || suratKeluarUntukUser
      })
    } else {
      suratList.value = surats
    }
    
    // Urutkan: yang belum dibaca di atas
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

const fetchProfile = async () => {
  try {
    const res = await $fetch(`${config.public.apiBase}/profile`, {
      headers: { Authorization: `Bearer ${token.value}` }
    })
    userName.value = res.name || (role.value === 'ortu' ? 'Orang Tua' : 'Siswa')
  } catch (error) {
    userName.value = role.value === 'ortu' ? 'Orang Tua' : 'Siswa'
  }
}

const totalSurat = computed(() => suratList.value.length)
const totalBelumDibaca = computed(() => suratList.value.filter(s => !s.is_read).length)

const getStatusLabel = (status) => {
  if (status === 'disetujui') return 'Disetujui'
  if (status === 'disetujui_wakepsek') return 'Menunggu Kepsek'
  if (status === 'ditolak') return 'Ditolak'
  return 'Menunggu'
}

const formatTanggal = (dateStr) => {
  if (!dateStr) return '-'
  const [year, month, day] = dateStr.split('-')
  return `${day}/${month}/${year}`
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

<style scoped>
.line-clamp-1 {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
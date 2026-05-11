<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'

const config = useRuntimeConfig()
const token = useCookie('token')
const role = useCookie('role')

const show = ref(false)
const notifications = ref([])
const loading = ref(false)

let intervalId = null

// Helper buat ngecek tanggal masih dalam 1 hari
const isTodayOrWithinOneDay = (dateStr) => {
  if (!dateStr) return true
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  
  const tgl = new Date(dateStr)
  tgl.setHours(0, 0, 0, 0)
  
  const diffTime = today - tgl
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24))
  
  return diffDays <= 1 // dalam 1 hari terakhir
}

// 🔥 FETCH NOTIF berdasarkan ROLE
const fetchNotif = async () => {
  loading.value = true
  try {
    const res = await $fetch(`${config.public.apiBase}/surat`, {
      headers: { Authorization: `Bearer ${token.value}` }
    })

    const allSurat = Array.isArray(res) ? res : []
    let filtered = []

    // ==================== ADMIN ====================
    if (role.value === 'admin') {
      filtered = allSurat.filter(item => {
        const isWaiting = item.status === 'menunggu' || item.status === 'disetujui_wakepsek'
        return isWaiting && isTodayOrWithinOneDay(item.tanggal_dibuat)
      })
    } 
    
    // ==================== KEPSEK ====================
    else if (role.value === 'kepsek') {
      filtered = allSurat.filter(item => {
        // Surat masuk yang menunggu persetujuan kepsek
        if (item.jenis === 'masuk' && item.status === 'menunggu' && isTodayOrWithinOneDay(item.tanggal_dibuat)) return true
        // Surat keluar yang sudah disetujui wakepsek, menunggu kepsek
        if (item.jenis === 'keluar' && item.status === 'disetujui_wakepsek' && isTodayOrWithinOneDay(item.tanggal_dibuat)) return true
        return false
      })
    } 
    
    // ==================== WAKEPSEK ====================
    else if (role.value === 'wakepsek') {
      filtered = allSurat.filter(item => {
        // Hanya surat keluar yang statusnya menunggu (belum di-approve)
        return item.jenis === 'keluar' && item.status === 'menunggu' && isTodayOrWithinOneDay(item.tanggal_dibuat)
      })
    }
    
    // ==================== ORTU (Wali Murid) ====================
    else if (role.value === 'ortu') {
      // ORTU liat surat keluar yang ditujukan ke ORTU (tujuan_id = 4)
      filtered = allSurat.filter(item => {
        if (item.jenis === 'masuk' && item.tujuan_type === 'khusus') return false
        return item.jenis === 'keluar' && item.tujuan_id === 4 && isTodayOrWithinOneDay(item.tanggal_dibuat)
      })
    }
    
    // ==================== USER (Siswa) ====================
    else if (role.value === 'user') {
      // USER liat surat keluar yang ditujukan ke SISWA (tujuan_id = 3)
      filtered = allSurat.filter(item => {
        if (item.jenis === 'masuk' && item.tujuan_type === 'khusus') return false
        return item.jenis === 'keluar' && item.tujuan_id === 3 && isTodayOrWithinOneDay(item.tanggal_dibuat)
      })
    }

    // Di fetchNotif(), tambah setelah case user:
    else if (role.value === 'guru') {
      filtered = allSurat.filter(item => {
        return item.jenis === 'masuk'
          && item.tujuan_type === 'khusus'
          && isTodayOrWithinOneDay(item.tanggal_dibuat)
      })
    }

    notifications.value = filtered
  } catch (e) {
    console.error('Notif error:', e)
    notifications.value = []
  } finally {
    loading.value = false
  }
}

// 🔥 FORMAT TEXT NOTIF berdasarkan ROLE
const formatNotif = (item) => {
  switch (role.value) {
    case 'admin':
      if (item.jenis === 'keluar') {
        return `📤 Surat keluar "${item.perihal}" menunggu persetujuan Wakepsek`
      }
      return `📥 Surat masuk "${item.perihal}" menunggu persetujuan Kepsek`
    
    case 'kepsek':
      if (item.jenis === 'keluar') {
        return `📤 Surat keluar "${item.perihal}" menunggu persetujuan Anda (telah disetujui Wakepsek)`
      }
      return `📥 Surat masuk "${item.perihal}" menunggu persetujuan Anda`
    
    case 'wakepsek':
      return `📤 Surat keluar "${item.perihal}" menunggu persetujuan Anda`
    
    case 'ortu':
      return `📩 Surat untuk Anda: "${item.perihal}"`
    
    case 'user':
      return `📩 Surat untuk Anda: "${item.perihal}"`

    // Di formatNotif(), tambah case guru:
    case 'guru':
      return `📩 Surat masuk untuk Anda: "${item.perihal}"`
    
    default:
      return `${item.jenis === 'keluar' ? 'Surat keluar' : 'Surat masuk'} "${item.perihal}" perlu perhatian`
  }
}

// 🔥 PATH berdasarkan role
const getDetailPath = (item) => {
  const rolePath = role.value
  
  switch (rolePath) {
    case 'admin':
      return item.jenis === 'masuk' ? '/admin/surat-masuk' : '/admin/surat-keluar'
    case 'kepsek':
      return item.jenis === 'masuk' ? '/kepsek/surat-masuk' : '/kepsek/surat-keluar'
    case 'wakepsek':
      return '/wakepsek/surat-keluar'
    case 'ortu':
      return '/ortu/surats'
    case 'user':
      return '/user/surats'

    case 'guru':
      return '/guru/surats'
    
    default:
      return '/'
  }
}

// 🔥 JUMLAH NOTIF UNREAD
const unreadCount = computed(() => notifications.value.length)

// 🔥 KLIK NOTIF -> BUKA HALAMAN
const handleClick = (item) => {
  const path = getDetailPath(item)
  show.value = false
  navigateTo(path)
}

// 🔥 TOGGLE DROPDOWN
const toggleDropdown = () => {
  show.value = !show.value
  if (show.value) fetchNotif()
}

// 🔥 CLICK OUTSIDE
const closeDropdown = () => {
  show.value = false
}

const handleClickOutside = (event) => {
  const dropdown = document.querySelector('.notification-dropdown')
  if (dropdown && !dropdown.contains(event.target)) {
    closeDropdown()
  }
}

// Lifecycle
onMounted(() => {
  fetchNotif()
  intervalId = setInterval(fetchNotif, 30000) // refresh tiap 30 detik
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  if (intervalId) clearInterval(intervalId)
  document.removeEventListener('click', handleClickOutside)
})
</script>

<template>
  <div class="relative notification-dropdown">
    <!-- ICON NOTIF -->
    <button
      @click.stop="toggleDropdown"
      class="relative flex items-center justify-center w-8 h-8 rounded-full hover:bg-slate-100 transition"
    >
      <span class="text-base">🔔</span>
      <span
        v-if="unreadCount > 0"
        class="absolute -top-0.5 -right-0.5 bg-red-500 text-white text-[9px] font-bold rounded-full min-w-[16px] h-4 px-1 flex items-center justify-center"
      >
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </button>

    <!-- DROPDOWN NOTIF -->
    <div
      v-if="show"
      class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-slate-200 z-50 overflow-hidden"
      @click.stop
    >
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50">
        <h3 class="text-sm font-semibold text-slate-800">Notifikasi</h3>
        <p class="text-[10px] text-slate-400">
          <span v-if="role === 'ortu'">Surat untuk anak Anda</span>
          <span v-else-if="role === 'user'">Surat untuk Anda</span>
          <span v-else>Surat yang perlu persetujuan</span>
        </p>
      </div>

      <div class="max-h-96 overflow-y-auto">
        <!-- Loading -->
        <div v-if="loading" class="p-4 text-center text-xs text-slate-400">
          <div class="animate-pulse">Loading...</div>
        </div>

        <!-- No Data -->
        <div v-else-if="notifications.length === 0" class="p-6 text-center">
          <span class="text-2xl mb-2 block">🔕</span>
          <p class="text-xs text-slate-400">Tidak ada notifikasi</p>
        </div>

        <!-- List Notif -->
        <div
          v-else
          v-for="item in notifications"
          :key="item.id"
          class="p-3 border-b border-slate-100 hover:bg-slate-50 cursor-pointer transition"
          @click="handleClick(item)"
        >
          <div class="flex items-start gap-2">
            <span class="text-sm">{{ item.jenis === 'masuk' ? '📥' : '📤' }}</span>
            <div class="flex-1">
              <p class="text-xs font-medium text-slate-800 line-clamp-2">{{ item.perihal }}</p>
              <p class="text-[10px] text-slate-500 mt-1">{{ formatNotif(item) }}</p>
              <p class="text-[9px] text-slate-400 mt-0.5">
                {{ new Date(item.tanggal_dibuat).toLocaleDateString('id-ID') }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer Refresh -->
      <div class="px-3 py-2 border-t border-slate-100 bg-slate-50 text-center">
        <button
          @click="fetchNotif"
          class="text-[10px] text-blue-500 hover:text-blue-600 transition"
        >
          ↻ Refresh
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
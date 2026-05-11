<script setup>
import { ref, onMounted } from 'vue'

const config = useRuntimeConfig()
const token = useCookie('token')
const role = useCookie('role')
const openSurat = ref(true)

// 🔥 SAMA PERSIS KAYA DI PROFILE.VUE
const profileData = ref({
  name: '',
  email: '',
  role: '',
  foto: ''
})

const loading = ref(true)

// 🔥 FETCH PROFILE (SAMA PERSIS)
const { data: user, error } = await useFetch(`${config.public.apiBase}/profile`, {
  headers: {
    Authorization: `Bearer ${token.value}`
  }
})

// Initialize profile data (SAMA PERSIS)
onMounted(() => {
  if (user.value) {
    profileData.value = {
      name: user.value.name || '',
      email: user.value.email || '',
      role: user.value.role || '',
      foto: user.value.foto || ''
    }
  }
  loading.value = false
})

// Fungsi buat dapetin inisial (SAMA KAYA DI PROFILE.VUE)
const getInitial = () => {
  if (profileData.value.name) {
    return profileData.value.name.charAt(0).toUpperCase()
  }
  return 'U'
}

// Get foto URL (SAMA KAYA DI PROFILE.VUE)
const fotoUrl = computed(() => {
  if (!profileData.value.foto) return ''
  const baseUrl = config.public.apiBase?.replace('/api', '') || 'http://localhost:8000'
  return `${baseUrl}/storage/${profileData.value.foto}`
})

const logout = () => {
  const token = useCookie('token')
  const role = useCookie('role')
  token.value = null
  role.value = null
  navigateTo('/login')
}

// Menu berdasarkan role
const menuConfig = {
  admin: [
    { label: '📊 Dashboard', to: '/admin/dashboard' },
    { 
      label: '📂 Surat Menyurat', 
      submenu: [
        { label: '📥 Surat Masuk', to: '/admin/surat-masuk' },
        { label: '📤 Surat Keluar', to: '/admin/surat-keluar' }
      ]
    },
    { label: '📄 Laporan', to: '/admin/laporan' }
  ],
  kepsek: [
    { label: '📊 Dashboard', to: '/kepsek/dashboard' },
    { 
      label: '📂 Surat Menyurat', 
      submenu: [
        { label: '📥 Surat Masuk', to: '/kepsek/surat-masuk' },
        { label: '📤 Surat Keluar', to: '/kepsek/surat-keluar' }
      ]
    },
    { label: '📄 Laporan', to: '/kepsek/laporan' }
  ],
  wakepsek: [
    { label: '📊 Dashboard', to: '/wakepsek' },
    { label: '🗂 Disposisi', to: '/wakepsek/disposisi' },
    { label: '📤 Surat Departemen', to: '/wakepsek/surat_departemen' },
    { label: '📄 Laporan', to: '/wakepsek/laporan' }
  ],
  ortu: [
    { label: '📊 Dashboard', to: '/ortu' },
    { label: '📂 Surats', to: '/ortu/surats' }
  ],
  user: [
    { label: '📊 Dashboard', to: '/user' },
    { label: '📂 Surats', to: '/user/surats' }
  ],
  guru: [
    { label: '📊 Dashboard', to: '/guru' },
    { label: '📂 Surats', to: '/guru/surats' }
  ]
}


const dashboardLink = computed(() => {
  const links = {
    admin: '/admin/dashboard',
    kepsek: '/kepsek/dashboard',
    wakepsek: '/wakepsek',
    user: '/user',
    guru: '/guru', // ← tambah
    ortu: '/ortu' 
  }
  return links[role.value] || '/'
})

const hasSubmenu = (item) => item.submenu && item.submenu.length > 0
</script>

<template>
  <div class="min-h-screen bg-slate-100 text-slate-900">

    <!-- NAVBAR -->
    <header class="fixed top-0 left-0 right-0 z-50 flex items-center justify-between px-4 py-1.5 bg-white border-b border-slate-200 shadow-sm">
      
      <NuxtLink :to="dashboardLink" class="text-xs font-semibold tracking-wide text-slate-900 hover:text-blue-600">
        Sistem Informasi Terpadu
      </NuxtLink>

      <div class="flex items-center gap-3 text-slate-600">

        <NotificationDropdown />

        <!-- PROFILE LINK - SAMA PERSIS KAYA DI PROFILE.VUE -->
        <NuxtLink
          to="/profile"
          class="flex items-center gap-1.5 hover:bg-slate-100 px-1.5 py-0.5 rounded-lg transition border border-slate-200"
        >
          <!-- AVATAR - SAMA PERSIS -->
          <div class="w-5 h-5 rounded-full overflow-hidden bg-gradient-to-br from-blue-400 to-indigo-500 flex items-center justify-center">
            <img
              v-if="fotoUrl"
              :src="fotoUrl"
              class="w-full h-full object-cover"
              @error="profileData.foto = ''"
            />
            <span v-else class="text-[10px] font-bold text-white">
              {{ getInitial() }}
            </span>
          </div>
          
          <div class="text-[10px]">
            <div class="font-medium capitalize">{{ profileData.name || role }}</div>
            <div class="text-slate-500 text-[9px]">{{ role === 'admin' ? 'Administrator' : role }}</div>
          </div>
        </NuxtLink>

      </div>
    </header>

    <!-- SIDEBAR -->
    <aside class="fixed top-[34px] left-0 w-48 h-[calc(100vh-34px)] bg-white border-r border-slate-200 flex flex-col">
      <nav class="flex-1 px-2 py-3 space-y-0.5 text-xs text-slate-600">
        <template v-for="(item, index) in menuConfig[role]" :key="index">
          
          <button 
            v-if="hasSubmenu(item)"
            @click="openSurat = !openSurat"
            class="menu w-full flex justify-between items-center text-xs"
          >
            <span class="flex items-center gap-1.5">
              <span class="text-sm">{{ item.label.split(' ')[0] }}</span>
              <span>{{ item.label.split(' ').slice(1).join(' ') }}</span>
            </span>
            <span :class="openSurat ? 'rotate-180' : ''" class="transition text-[10px]">⌄</span>
          </button>

          <transition v-if="hasSubmenu(item)" name="fade">
            <div v-show="openSurat" class="ml-5 space-y-0.5 mt-0.5">
              <NuxtLink 
                v-for="(submenu, subindex) in item.submenu"
                :key="subindex"
                :to="submenu.to"
                class="submenu"
                active-class="active-sub"
              >
                {{ submenu.label }}
              </NuxtLink>
            </div>
          </transition>

          <NuxtLink 
            v-else
            :to="item.to" 
            class="menu" 
            active-class="active"
          >
            <span class="text-sm mr-1.5">{{ item.label.split(' ')[0] }}</span>
            <span>{{ item.label.split(' ').slice(1).join(' ') }}</span>
          </NuxtLink>

        </template>
      </nav>

      <div class="px-2 py-2 border-t border-slate-200">
        <button 
          @click="logout"
          class="w-full px-2 py-1 bg-red-600 hover:bg-red-700 text-white rounded-lg font-semibold text-[11px] transition"
        >
          🚪 Logout
        </button>
      </div>

      <div class="p-2 text-[9px] text-slate-500 border-t border-slate-200 text-center">
        © 2026 Sistem Surat
      </div>
    </aside>

    <main class="ml-48 top-[34px] relative min-h-[calc(100vh-34px)] overflow-y-auto p-4 bg-slate-50">
      <slot />
    </main>

  </div>
</template>

<style>
.menu {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 8px;
  border-radius: 6px;
  transition: 0.2s;
  color: #334155;
  text-align: left;
  width: 100%;
  font-size: 11px;
}

.menu:hover {
  background: #f8fafc;
  color: #0f172a;
}

.active {
  background: #fef3c7;
  color: #92400e;
}

.submenu {
  display: block;
  padding: 5px 8px;
  border-radius: 5px;
  font-size: 10px;
  color: #9ca3af;
  transition: 0.2s;
  text-decoration: none;
}

.submenu:hover {
  background: #f8fafc;
  color: #0f172a;
}

.active-sub {
  background: #fef3c7;
  color: #92400e;
}

.fade-enter-active,
.fade-leave-active {
  transition: all 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: translateY(-5px);
}
</style>  
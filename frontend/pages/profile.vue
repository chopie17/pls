<script setup>
import { computed, ref, onMounted } from 'vue'

const config = useRuntimeConfig()
const token = useCookie('token')

// Profile data
const profileData = ref({
  name: '',
  email: '',
  date_of_birth: '',
  role: '',
  foto: null,
  foto_url: ''
})

const newPassword = ref('')
const confirmPassword = ref('')
const loading = ref(true)
const errorMsg = ref('')
const successMsg = ref('')
const editingField = ref(null)
const editValue = ref('')

// Upload foto
const uploadingFoto = ref(false)
const fotoInput = ref(null)

// 🔥 FETCH PROFILE
const { data: user, error, refresh } = await useFetch(`${config.public.apiBase}/profile`, {
  headers: {
    Authorization: `Bearer ${token.value}`
  }
})

// Initialize profile data
onMounted(() => {
  if (user.value) {
    profileData.value = {
      name: user.value.name || '',
      email: user.value.email || '',
      date_of_birth: user.value.date_of_birth ? user.value.date_of_birth.split('T')[0] : '',
      role: user.value.role || '',
      foto: user.value.foto || null,
      foto_url: user.value.foto ? `${config.public.apiBase?.replace('/api', '') || ''}/storage/${user.value.foto}` : ''
    }
  }
  loading.value = false
})

const username = computed(() => {
  if (!profileData.value?.name) return 'user'
  return profileData.value.name.toLowerCase().replace(/\s+/g, '_')
})

// 🔥 UPDATE PROFILE FIELD
const startEdit = (field, currentValue) => {
  editingField.value = field
  editValue.value = currentValue || ''
}

const saveEdit = async (field) => {
  errorMsg.value = ''
  successMsg.value = ''
  
  const updateData = {}
  updateData[field] = editValue.value
  
  const { error, data } = await useFetch(`${config.public.apiBase}/profile`, {
    method: 'PUT',
    headers: {
      Authorization: `Bearer ${token.value}`,
      'Content-Type': 'application/json'
    },
    body: updateData
  })
  
  if (error.value) {
    errorMsg.value = `Gagal update ${field}`
  } else {
    profileData.value[field] = editValue.value
    successMsg.value = `${field} berhasil diupdate`
    editingField.value = null
    setTimeout(() => {
      successMsg.value = ''
    }, 3000)
  }
}

const cancelEdit = () => {
  editingField.value = null
  editValue.value = ''
}

// 📸 UPLOAD FOTO
const triggerFileInput = () => {
  fotoInput.value?.click()
}

const handleFotoChange = async (event) => {
  const file = event.target.files[0]
  if (!file) return
  
  // Validasi
  if (!file.type.startsWith('image/')) {
    errorMsg.value = 'File harus gambar'
    return
  }
  
  if (file.size > 2 * 1024 * 1024) {
    errorMsg.value = 'Ukuran maksimal 2MB'
    return
  }
  
  uploadingFoto.value = true
  errorMsg.value = ''
  
  const formData = new FormData()
  formData.append('foto', file)
  
  try {
    const response = await fetch(`${config.public.apiBase}/upload-foto`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token.value}`
      },
      body: formData
    })
    
    const result = await response.json()
    
    if (response.ok) {
      profileData.value.foto_url = result.foto_url
      profileData.value.foto = result.foto_url.split('/storage/')[1]
      successMsg.value = 'Foto berhasil diupload'
      setTimeout(() => {
        successMsg.value = ''
      }, 3000)
    } else {
      errorMsg.value = result.message || 'Gagal upload foto'
    }
  } catch (err) {
    errorMsg.value = 'Gagal upload foto'
  } finally {
    uploadingFoto.value = false
    fotoInput.value.value = ''
  }
}

const hapusFoto = async () => {
  if (!confirm('Yakin hapus foto profile?')) return
  
  uploadingFoto.value = true
  
  try {
    const response = await fetch(`${config.public.apiBase}/hapus-foto`, {
      method: 'DELETE',
      headers: {
        Authorization: `Bearer ${token.value}`
      }
    })
    
    if (response.ok) {
      profileData.value.foto_url = ''
      profileData.value.foto = null
      successMsg.value = 'Foto berhasil dihapus'
      setTimeout(() => {
        successMsg.value = ''
      }, 3000)
    } else {
      errorMsg.value = 'Gagal hapus foto'
    }
  } catch (err) {
    errorMsg.value = 'Gagal hapus foto'
  } finally {
    uploadingFoto.value = false
  }
}

// 🔥 UPDATE PASSWORD
const savePassword = async () => {
  errorMsg.value = ''
  successMsg.value = ''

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
    successMsg.value = 'Password berhasil diubah'
    newPassword.value = ''
    confirmPassword.value = ''
    setTimeout(() => {
      successMsg.value = ''
    }, 3000)
  }
}
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-50 p-6">
    <div class="max-w-6xl mx-auto space-y-6">
      <h1 class="text-3xl font-bold text-gray-800">Profile</h1>

      <!-- Loading -->
      <div v-if="loading" class="flex justify-center items-center h-64">
        <div class="text-gray-600">Loading...</div>
      </div>

      <div v-else class="grid gap-6 lg:grid-cols-[340px_1fr]">

        <!-- CARD PROFILE dengan FOTO -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
          <div class="flex flex-col items-center gap-4 text-center">
            <div class="relative group">
              <!-- Avatar / Foto -->
              <div class="h-32 w-32 rounded-full overflow-hidden bg-gradient-to-br from-blue-400 to-indigo-500 flex items-center justify-center">
                <img 
                  v-if="profileData.foto_url" 
                  :src="profileData.foto_url" 
                  class="h-full w-full object-cover"
                  @error="profileData.foto_url = ''"
                />
                <span v-else class="text-4xl font-bold text-white">
                  {{ profileData.name ? profileData.name.charAt(0).toUpperCase() : 'U' }}
                </span>
              </div>
              
              <!-- Upload Button -->
              <button 
                @click="triggerFileInput"
                :disabled="uploadingFoto"
                class="absolute bottom-0 right-0 bg-white rounded-full p-2 shadow-md border border-gray-200 hover:bg-gray-50 transition"
              >
                <svg v-if="!uploadingFoto" class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <div v-else class="w-4 h-4 border-2 border-gray-600 border-t-transparent rounded-full animate-spin"></div>
              </button>
              
              <!-- Hapus Foto Button -->
              <button 
                v-if="profileData.foto_url"
                @click="hapusFoto"
                class="absolute -top-2 -right-2 bg-red-500 rounded-full p-1 shadow-md hover:bg-red-600 transition"
              >
                <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
              </button>
              
              <input 
                ref="fotoInput"
                type="file"
                accept="image/jpeg,image/png,image/jpg"
                class="hidden"
                @change="handleFotoChange"
              />
            </div>
            
            <div>
              <h2 class="text-2xl font-bold text-gray-800">{{ profileData.name }}</h2>
              <p class="text-sm text-gray-500 capitalize mt-1">{{ profileData.role }}</p>
            </div>
          </div>
        </div>

        <!-- INFO SECTION (sama seperti sebelumnya) -->
        <div class="space-y-6">

          <!-- Informasi Akun -->
          <div class="bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Informasi Akun</h2>

            <!-- Success Message -->
            <div v-if="successMsg" class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm">
              {{ successMsg }}
            </div>

            <!-- Error Message -->
            <div v-if="errorMsg" class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
              {{ errorMsg }}
            </div>

            <div class="space-y-4">
              <!-- Name Field -->
              <div class="border-b border-gray-200 pb-3">
                <label class="text-xs font-semibold text-gray-500 uppercase">Nama Lengkap</label>
                <div v-if="editingField === 'name'" class="mt-2 flex gap-2">
                  <input 
                    v-model="editValue" 
                    type="text" 
                    class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    placeholder="Nama lengkap"
                  />
                  <button @click="saveEdit('name')" class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                    Save
                  </button>
                  <button @click="cancelEdit" class="px-3 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                    Cancel
                  </button>
                </div>
                <div v-else class="mt-1 flex justify-between items-center">
                  <p class="text-gray-800">{{ profileData.name || '-' }}</p>
                  <button @click="startEdit('name', profileData.name)" class="text-blue-600 hover:text-blue-700 text-sm">
                    Edit
                  </button>
                </div>
              </div>

              <!-- Email Field -->
              <div class="border-b border-gray-200 pb-3">
                <label class="text-xs font-semibold text-gray-500 uppercase">Email</label>
                <div v-if="editingField === 'email'" class="mt-2 flex gap-2">
                  <input 
                    v-model="editValue" 
                    type="email" 
                    class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    placeholder="Email"
                  />
                  <button @click="saveEdit('email')" class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                    Save
                  </button>
                  <button @click="cancelEdit" class="px-3 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                    Cancel
                  </button>
                </div>
                <div v-else class="mt-1 flex justify-between items-center">
                  <p class="text-gray-800">{{ profileData.email || '-' }}</p>
                  <button @click="startEdit('email', profileData.email)" class="text-blue-600 hover:text-blue-700 text-sm">
                    Edit
                  </button>
                </div>
              </div>

              <!-- Date of Birth Field -->
              <div class="border-b border-gray-200 pb-3">
                <label class="text-xs font-semibold text-gray-500 uppercase">Tanggal Lahir</label>
                <div v-if="editingField === 'date_of_birth'" class="mt-2 flex gap-2">
                  <input 
                    v-model="editValue" 
                    type="date" 
                    class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                  />
                  <button @click="saveEdit('date_of_birth')" class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                    Save
                  </button>
                  <button @click="cancelEdit" class="px-3 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                    Cancel
                  </button>
                </div>
                <div v-else class="mt-1 flex justify-between items-center">
                  <p class="text-gray-800">
                    {{ profileData.date_of_birth ? new Date(profileData.date_of_birth).toLocaleDateString('id-ID') : '-' }}
                  </p>
                  <button @click="startEdit('date_of_birth', profileData.date_of_birth)" class="text-blue-600 hover:text-blue-700 text-sm">
                    Edit
                  </button>
                </div>
              </div>

              <!-- Username (Read-only) -->
              <div class="pb-3">
                <label class="text-xs font-semibold text-gray-500 uppercase">Username</label>
                <div class="mt-1">
                  <p class="text-gray-800">{{ username }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Ubah Password (sama) -->
          <div class="bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Ubah Password</h2>

            <div class="space-y-4">
              <div>
                <label class="text-sm font-medium text-gray-700 mb-1 block">Password Baru</label>
                <input 
                  type="password" 
                  v-model="newPassword" 
                  placeholder="Minimal 6 karakter" 
                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>
              
              <div>
                <label class="text-sm font-medium text-gray-700 mb-1 block">Konfirmasi Password</label>
                <input 
                  type="password" 
                  v-model="confirmPassword" 
                  placeholder="Ulangi password baru" 
                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>

              <button 
                @click="savePassword" 
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 rounded-lg transition duration-200"
              >
                Simpan Password
              </button>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</template>
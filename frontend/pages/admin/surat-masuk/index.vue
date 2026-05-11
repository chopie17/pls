<script setup>
import { ref, computed, watch } from 'vue'

const config = useRuntimeConfig()
const token = useCookie('token')
const role = useCookie('role')

if (!token.value) {
  await navigateTo('/login')
}

const getStorageUrl = (path) => {
  if (!path) return null
  const baseUrl = config.public.apiBase.replace('/api', '')
  return `${baseUrl}/storage/${path}`
}

const kategoriFilter = ref(null)
const filterTanggalAwal = ref('')
const filterTanggalAkhir = ref('')
const showModal = ref(false)
const selectedFileName = ref('Tidak ada file yang dipilih')
const isSubmitting = ref(false)
const submitError = ref('')
const isEditMode = ref(false)
const editingId = ref(null)
const fileInput = ref(null)

const today = () => {
  const d = new Date()
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${d.getFullYear()}-${month}-${day}`
}

const formatNomorSurat = (value) => String(value).padStart(3, '0')

const form = ref({
  nomor_surat: '',
  perihal: '',
  kategori_id: null,
  tanggal_dibuat: today(),
  file: null,
  tujuan_type: 'general',
  guru_id: null,
})

// Fetch surat masuk
const { data, refresh } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { jenis: 'masuk' },
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
})

// Fetch kategori
const { data: kategoriList, error: kategoriError } = await useFetch(`${config.public.apiBase}/kategori`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const { data: guruList } = await useFetch(`${config.public.apiBase}/guru`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const safeGuruList = computed(() => Array.isArray(guruList.value) ? guruList.value : [])

const safeKategoriList = computed(() => Array.isArray(kategoriList.value) ? kategoriList.value : [])
const hasDataError = computed(() => kategoriError.value)

// 🔥 FILTER UNTUK SURAT MASUK (SEMUA ROLE BISA LIAT)
const filteredData = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  
  return items.filter((item) => {
    const tanggalItem = item?.tanggal_dibuat || ''
    const matchAwal = !filterTanggalAwal.value || tanggalItem >= filterTanggalAwal.value
    const matchAkhir = !filterTanggalAkhir.value || tanggalItem <= filterTanggalAkhir.value
    const matchKategori = !kategoriFilter.value || item.kategori_id === kategoriFilter.value
    
    // 🔥 ADMIN, KEPSEK, WAKEPSEK bisa liat SEMUA status
    // 🔥 USER, ORTU cuma liat yang sudah disetujui
    const internalRoles = ['admin', 'kepsek', 'wakepsek']
    
    if (internalRoles.includes(role.value)) {
      return matchAwal && matchAkhir && matchKategori
    } else {
      return matchAwal && matchAkhir && matchKategori && item.status === 'disetujui'
    }
  })
})

const nextNomorSurat = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  const maxNomor = items.reduce((max, item) => {
    const current = Number.parseInt(item?.nomor_surat, 10)
    return Number.isNaN(current) ? max : Math.max(max, current)
  }, 0)
  return formatNomorSurat(maxNomor + 1)
})

const resetForm = () => {
  form.value = {
    nomor_surat: nextNomorSurat.value,
    perihal: '',
    kategori_id: null,
    tanggal_dibuat: today(),
    file: null,
    tujuan_type: 'general', // ← tambah
    guru_id: null,  
  }
  selectedFileName.value = 'Tidak ada file yang dipilih'
  submitError.value = ''
  isEditMode.value = false
  editingId.value = null
}

const triggerFileInput = () => {
  fileInput.value?.click()
}

const openModal = () => {
  resetForm()
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
}

const openEditModal = (item) => {
  if (item.status === 'disetujui') return
  submitError.value = ''
  isEditMode.value = true
  editingId.value = item.id
  form.value = {
    nomor_surat: item.nomor_surat || '',
    perihal: item.perihal || '',
    kategori_id: item.kategori_id ?? item.kategori?.id ?? null,
    tanggal_dibuat: item.tanggal_dibuat || today(),
    file: null
  }
  selectedFileName.value = 'Tidak ada file yang dipilih'
  showModal.value = true
}

const isApproved = (item) => item.status === 'disetujui'
const canEdit = (item) => item.status !== 'disetujui' && role.value === 'admin'
const canDelete = (item) => item.status !== 'disetujui' && role.value === 'admin'

const handleFileChange = (event) => {
  const file = event.target.files?.[0] || null
  form.value.file = file
  selectedFileName.value = file ? file.name : 'Tidak ada file yang dipilih'
}

const submit = async () => {
  if (isSubmitting.value) return
  submitError.value = ''
  isSubmitting.value = true

  const formData = new FormData()
  formData.append('nomor_surat', String(form.value.nomor_surat || nextNomorSurat.value))
  formData.append('perihal', form.value.perihal)
  if (form.value.kategori_id !== null && form.value.kategori_id !== '') {
    formData.append('kategori_id', String(form.value.kategori_id))
  }
  formData.append('tanggal_dibuat', form.value.tanggal_dibuat)
  formData.append('jenis', 'masuk')
  // SURAT MASUK TIDAK PAKAI TUJUAN_ID (NULL)
  formData.append('tujuan_id', '')
  if (form.value.file) {
    formData.append('file', form.value.file)
  }
  formData.append('tujuan_type', form.value.tujuan_type || 'general')
if (form.value.tujuan_type === 'khusus' && form.value.guru_id) {
  formData.append('guru_id', form.value.guru_id)
  console.log('tujuan_type:', form.value.tujuan_type)
  console.log('guru_id:', form.value.guru_id)
  console.log('formData tujuan_type:', formData.get('tujuan_type'))
}

  try {
    if (isEditMode.value) {
      await $fetch(`${config.public.apiBase}/surat/${editingId.value}`, {
        method: 'PUT',
        headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
        body: {
          nomor_surat: String(form.value.nomor_surat || nextNomorSurat.value),
          perihal: form.value.perihal,
          kategori_id: form.value.kategori_id,
          tujuan_id: null,
          tanggal_dibuat: form.value.tanggal_dibuat,
          jenis: 'masuk'
        },
        timeout: 10000
      })
    } else {
      await $fetch(`${config.public.apiBase}/surat`, {
        method: 'POST',
        headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
        body: formData,
        timeout: 10000
      })
    }
    closeModal()
    resetForm()
    await refresh()
  } catch (error) {
    console.error('Submit error:', error)
    submitError.value = error?.data?.message || error?.message || 'Gagal menyimpan surat.'
  } finally {
    isSubmitting.value = false
  }
}

const removeSurat = async (item) => {
  if (!canDelete(item)) return
  const confirmed = window.confirm(`Hapus surat "${item.perihal}"?`)
  if (!confirmed) return
  try {
    await $fetch(`${config.public.apiBase}/surat/${item.id}`, {
      method: 'DELETE',
      headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
      timeout: 10000
    })
    await refresh()
  } catch (error) {
    window.alert(error?.data?.message || error?.message || 'Gagal menghapus surat.')
  }
}

const printSurat = (item) => {
  if (!isApproved(item)) return
  
  if (!item.file) {
    window.alert('Tidak ada file yang dilampirkan untuk surat ini.')
    return
  }
  
  const fileUrl = getStorageUrl(item.file)
  const fileExt = item.file.split('.').pop().toLowerCase()
  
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
  
  const confirmDownload = confirm(`File ${fileExt.toUpperCase()} bukan PDF.\nFungsi print saat ini hanya support file PDF.\n\nDownload file untuk dibuka manual?`)
  if (confirmDownload) {
    const link = document.createElement('a')
    link.href = fileUrl
    link.download = item.file.split('/').pop()
    link.click()
  }
}

const formatTanggal = (dateStr) => {
  if (!dateStr) return '-'
  const [year, month, day] = dateStr.split('-')
  return `${day}/${month}/${year}`
}

watch(nextNomorSurat, (value) => {
  if (!showModal.value || !form.value.nomor_surat) {
    form.value.nomor_surat = value
  }
}, { immediate: true })
</script>

<template>
  <div>
    <div class="page-card p-5">
      <div class="mb-5 flex items-start justify-between gap-4">
        <div>
          <h1 class="text-lg font-semibold text-black">Surat Masuk</h1>
          <p class="mt-1 text-xs text-slate-400">
            Surat dari luar sekolah (instansi, dinas, dll)
          </p>
        </div>

        <button
          v-if="role === 'admin'"
          @click="openModal"
          class="btn-primary inline-flex items-center justify-center"
          type="button"
        >
          + Tambah Surat
        </button>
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
              <th class="text-left">Perihal Surat</th>
              <th class="text-left">Nomor Surat</th>
              <th class="text-left">Kategori</th>
              <th class="text-left">Tujuan</th>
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
              <td>
                <span v-if="item.tujuan_type === 'khusus'" class="text-xs text-purple-600 font-medium">
                  Guru: {{ item.guru?.name || item.guru_id }}
                </span>
                <span v-else class="text-xs text-blue-600 font-medium">General</span>
              </td>
              <td>
                <span
                  :class="{
                    'status-pill status-approved': item.status === 'disetujui',
                    'status-pill status-waiting': item.status === 'menunggu',
                    'status-pill status-rejected': item.status === 'ditolak'
                  }"
                >
                  {{ item.status === 'menunggu' ? 'Menunggu Persetujuan' : item.status }}
                </span>
              </td>
              <td>{{ formatTanggal(item.tanggal_dibuat) }}</td>
              <td>
                <div class="flex justify-center gap-2 py-2">
                  <button
                    v-if="role === 'admin'"
                    class="table-action bg-[#3559b7]"
                    :class="{ 'table-action-disabled': !canEdit(item) }"
                    :disabled="!canEdit(item)"
                    @click="openEditModal(item)"
                  >
                    Edit
                  </button>
                  <button
                    class="table-action bg-[#42506c]"
                    :class="{ 'table-action-disabled': !isApproved(item) }"
                    :disabled="!isApproved(item)"
                    @click="printSurat(item)"
                  >
                    Print
                  </button>
                  <button
                    v-if="role === 'admin'"
                    class="table-action bg-[#8b3748]"
                    :class="{ 'table-action-disabled': !canDelete(item) }"
                    :disabled="!canDelete(item)"
                    @click="removeSurat(item)"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="!filteredData.length">
              <td colspan="7" class="p-6 text-center text-sm text-slate-400">
                Belum ada data surat masuk.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MODAL -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal-small">
        <div class="modal-small-header">
          <h3>{{ isEditMode ? 'Edit Surat' : 'Tambah Surat Masuk' }}</h3>
          <button @click="closeModal" class="modal-small-close">×</button>
        </div>

        <div class="modal-small-body">
          <div class="form-field">
            <label>Nomor Surat</label>
            <input v-model="form.nomor_surat" type="text" readonly />
          </div>

          <div class="form-field">
            <label>Perihal Surat</label>
            <input v-model="form.perihal" placeholder="Judul/Perihal Surat" />
          </div>

          <div class="form-row">
            <div class="form-field">
              <label>Pilih Kategori</label>
              <select v-model.number="form.kategori_id">
                <option :value="null">Pilih Kategori</option>
                <option v-for="k in safeKategoriList" :key="k.id" :value="k.id">{{ k.nama }}</option>
              </select>
            </div>
            <div class="form-field">
              <label>Tanggal Dibuat</label>
              <input v-model="form.tanggal_dibuat" type="date" />
            </div>
          </div>

          <!-- Tipe Tujuan -->
          <div class="form-field">
            <label>Tujuan Surat</label>
            <div class="flex gap-4 mt-1">
              <label class="flex items-center gap-2 text-sm">
                <input type="radio" v-model="form.tujuan_type" value="general" /> General (ke Kepsek)
              </label>
              <label class="flex items-center gap-2 text-sm">
                <input type="radio" v-model="form.tujuan_type" value="khusus" /> Khusus (ke Guru)
              </label>
            </div>
          </div>

          <!-- Pilih Guru (muncul kalau khusus) -->
          <div class="form-field" v-if="form.tujuan_type === 'khusus'">
            <label>Pilih Guru yang Dituju</label>
            <select v-model.number="form.guru_id">
              <option :value="null">Pilih Guru</option>
              <option v-for="g in guruList" :key="g.id" :value="g.id">
                {{ g.name }} {{ g.jabatan ? `- ${g.jabatan}` : '' }}
              </option>
            </select>
          </div>

          <div class="form-field">
            <label>Pilih File</label>
            <div class="file-picker-small">
              <button type="button" class="file-picker-small-btn" @click="triggerFileInput">Pilih file</button>
              <span class="file-picker-small-name">{{ selectedFileName }}</span>
              <input ref="fileInput" type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx" @change="handleFileChange" />
            </div>
            <p class="file-hint">Format yang didukung: PDF, JPG, PNG, DOCX, XLSX</p>
          </div>

          <p v-if="submitError" class="error-text">{{ submitError }}</p>
        </div>

        <div class="modal-small-footer">
          <button @click="closeModal" class="btn-cancel">Batal</button>
          <button @click="submit" :disabled="isSubmitting" class="btn-submit">
            {{ isSubmitting ? 'Menyimpan...' : (isEditMode ? 'Simpan' : 'Buat') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* style sama seperti sebelumnya */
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

.btn-primary {
  height: 36px;
  border-radius: 8px;
  background: #2563eb;
  padding: 0 16px;
  font-size: 13px;
  color: white;
  border: none;
  cursor: pointer;
}

.btn-primary:hover {
  background: #1d4ed8;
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

.status-rejected {
  background: rgba(239, 68, 68, 0.18);
  color: #991b1b;
}

.table-action {
  border-radius: 6px;
  padding: 4px 10px;
  font-size: 11px;
  color: white;
  border: none;
  cursor: pointer;
}

.table-action-disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-small {
  width: 400px;
  max-width: 90%;
  background: white;
  border-radius: 16px;
  overflow: hidden;
}

.modal-small-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 18px;
  border-bottom: 1px solid #e5e7eb;
  background: #f8fafc;
}

.modal-small-header h3 {
  font-size: 15px;
  font-weight: 600;
  margin: 0;
}

.modal-small-close {
  background: none;
  border: none;
  font-size: 22px;
  cursor: pointer;
}

.modal-small-body {
  padding: 18px;
}

.form-field {
  margin-bottom: 14px;
}

.form-field label {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 5px;
}

.form-field input,
.form-field select {
  width: 100%;
  padding: 7px 10px;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  font-size: 12px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.file-picker-small {
  display: flex;
  align-items: center;
  gap: 8px;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  background: #fffbeb;
  overflow: hidden;
}

.file-picker-small-btn {
  background: #fcd34d;
  border: none;
  padding: 7px 14px;
  font-size: 11px;
  font-weight: 500;
  cursor: pointer;
  white-space: nowrap;
}

.file-picker-small-name {
  flex: 1;
  font-size: 11px;
  color: #6b7280;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.file-hint {
  font-size: 9px;
  color: #9ca3af;
  margin-top: 4px;
}

.error-text {
  font-size: 11px;
  color: #ef4444;
  margin-top: 8px;
}

.hidden {
  display: none;
}

.modal-small-footer {
  display: flex;
  gap: 10px;
  padding: 14px 18px;
  border-top: 1px solid #e5e7eb;
  background: #f8fafc;
}

.btn-cancel,
.btn-submit {
  flex: 1;
  padding: 8px;
  border-radius: 30px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  text-align: center;
}

.btn-cancel {
  background: white;
  border: 1px solid #e5e7eb;
  color: #374151;
}

.btn-submit {
  background: #2563eb;
  border: none;
  color: white;
}

.btn-submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
</style>
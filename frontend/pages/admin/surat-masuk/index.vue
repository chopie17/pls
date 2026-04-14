<template>
  <div>
    <div class="page-card p-5">
      <div class="mb-5 flex items-start justify-between gap-4">
        <div>
          <h1 class="text-lg font-semibold text-black">Surat Masuk</h1>
          <p class="mt-1 text-xs text-slate-400">
            Untuk melihat/menambahkan data Surat Masuk
          </p>
        </div>

        <button
          @click="openModal"
          class="btn-primary inline-flex items-center justify-center"
          type="button"
        >
          + Tambah Surat
        </button>
      </div>

      <div v-if="hasDataError" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg">
        <p class="text-sm text-red-600">
          ⚠️ Gagal memuat data master. Pastikan Anda sudah login dan koneksi internet stabil.
        </p>
      </div>

      <div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-4">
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

        <div>
          <label class="field-label">Ditujukan Kepada</label>
          <select v-model.number="tujuanFilter" class="field-input">
            <option :value="null">Semua</option>
            <option v-for="t in safeTujuanList" :key="t.id" :value="t.id">
              {{ t.nama }}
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
                    'status-pill status-waiting': item.status === 'menunggu',
                    'status-pill status-rejected': item.status === 'ditolak'
                  }"
                >
                  {{ item.status }}
                </span>
              </td>
              <td>{{ formatTanggal(item.tanggal_dibuat) }}</td>
              <td>
                <div class="flex justify-center gap-2 py-2">
                  <button
                    class="table-action bg-[#3559b7]"
                    :class="{ 'table-action-disabled': isApproved(item) }"
                    :disabled="isApproved(item)"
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
                    class="table-action bg-[#8b3748]"
                    :class="{ 'table-action-disabled': isApproved(item) }"
                    :disabled="isApproved(item)"
                    @click="removeSurat(item)"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="!filteredData.length">
              <td colspan="8" class="p-6 text-center text-sm text-slate-400">
                Belum ada data surat masuk.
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

    <!-- MODAL KECIL -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal-small">
        <div class="modal-small-header">
          <h3>{{ isEditMode ? 'Edit Surat' : 'Buat Surat' }}</h3>
          <button @click="closeModal" class="modal-small-close">×</button>
        </div>

        <div class="modal-small-body">
          <div class="form-field">
            <label>Nomor Surat</label>
            <input v-model="form.nomor_surat" type="text" readonly />
          </div>

          <div class="form-field">
            <label>Perihal Surat</label>
            <input v-model="form.perihal" placeholder="Judul" />
          </div>

          <div class="form-field">
            <label>Ditunjukan Kepada</label>
            <select v-model.number="form.tujuan_id">
              <option :value="null">Tujuan</option>
              <option v-for="t in safeTujuanList" :key="t.id" :value="t.id">{{ t.nama }}</option>
            </select>
          </div>

          <div class="form-row">
            <div class="form-field">
              <label>Pilih Kategori</label>
              <select v-model.number="form.kategori_id">
                <option :value="null">Kategori</option>
                <option v-for="k in safeKategoriList" :key="k.id" :value="k.id">{{ k.nama }}</option>
              </select>
            </div>
            <div class="form-field">
              <label>Tanggal Dibuat</label>
              <input v-model="form.tanggal_dibuat" type="date" />
            </div>
          </div>

          <div class="form-field">
            <label>Pilih File</label>
            <div class="file-picker-small">
              <button type="button" class="file-picker-small-btn" @click="triggerFileInput">Pilih file</button>
              <span class="file-picker-small-name">{{ selectedFileName }}</span>
              <input ref="fileInput" type="file" class="hidden" @change="handleFileChange" />
            </div>
            <p class="file-hint">Format .jpg/.jpeg/.png/.pdf/.docx/.xlsx</p>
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

<script setup>
import { ref, computed, watch } from 'vue'

const config = useRuntimeConfig()
const token = useCookie('token')

// Redirect to login if not authenticated
if (!token.value) {
  await navigateTo('/login')
}

const kategoriFilter = ref(null)
const tujuanFilter = ref(null)
const filterTanggalAwal = ref('')
const filterTanggalAkhir = ref('')

const showModal = ref(false)
const selectedFileName = ref('Tidak ada file yang dipilih')
const isSubmitting = ref(false)
const submitError = ref('')
const isEditMode = ref(false)
const editingId = ref(null)
const fileInput = ref(null)

const formatTanggal = (dateStr) => {
  if (!dateStr) return '-'
  const [year, month, day] = dateStr.split('-')
  return `${day}/${month}/${year}`
}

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
  tujuan_id: null,
  tanggal_dibuat: today(),
  file: null
})

const { data, refresh } = await useFetch(`${config.public.apiBase}/surat`, {
  query: {
    jenis: 'masuk',
    kategori_id: kategoriFilter,
    tujuan_id: tujuanFilter
  },
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {},
  watch: [kategoriFilter, tujuanFilter]
})

const { data: kategoriList, error: kategoriError } = await useFetch(`${config.public.apiBase}/kategori`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})
const { data: tujuanList, error: tujuanError } = await useFetch(`${config.public.apiBase}/tujuan`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const safeKategoriList = computed(() => Array.isArray(kategoriList.value) ? kategoriList.value : [])
const safeTujuanList = computed(() => Array.isArray(tujuanList.value) ? tujuanList.value : [])

const hasDataError = computed(() => kategoriError.value || tujuanError.value)

// Debug logging
watch(kategoriList, (newVal) => {
  console.log('Kategori list updated:', newVal)
}, { immediate: true })

watch(tujuanList, (newVal) => {
  console.log('Tujuan list updated:', newVal)
}, { immediate: true })

watch([kategoriError, tujuanError], ([katErr, tujErr]) => {
  if (katErr) console.error('Kategori error:', katErr)
  if (tujErr) console.error('Tujuan error:', tujErr)
})

const filteredData = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  return items.filter((item) => {
    const tanggalItem = item?.tanggal_dibuat || ''
    const matchAwal = !filterTanggalAwal.value || tanggalItem >= filterTanggalAwal.value
    const matchAkhir = !filterTanggalAkhir.value || tanggalItem <= filterTanggalAkhir.value
    return matchAwal && matchAkhir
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
    tujuan_id: null,
    tanggal_dibuat: today(),
    file: null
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
    tujuan_id: item.tujuan_id ?? item.tujuan?.id ?? null,
    tanggal_dibuat: item.tanggal_dibuat || today(),
    file: null
  }
  selectedFileName.value = 'Tidak ada file yang dipilih'
  showModal.value = true
}

const isApproved = (item) => item.status === 'disetujui'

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
  if (form.value.tujuan_id !== null && form.value.tujuan_id !== '') {
    formData.append('tujuan_id', String(form.value.tujuan_id))
  }
  formData.append('tanggal_dibuat', form.value.tanggal_dibuat)
  formData.append('jenis', 'masuk')
  if (form.value.file) {
    formData.append('file', form.value.file)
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
          tujuan_id: form.value.tujuan_id,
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
    submitError.value = error?.data?.message || error?.message || 'Gagal menyimpan surat.'
  } finally {
    isSubmitting.value = false
  }
}

const removeSurat = async (item) => {
  if (isApproved(item)) return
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
  const printWindow = window.open('', '_blank', 'width=900,height=700')
  if (!printWindow) {
    window.alert('Popup diblokir browser.')
    return
  }
  const kategoriNama = item.kategori?.nama || item.kategori || '-'
  const tujuanNama = item.tujuan?.nama || item.ditujukan_kepada || '-'
  printWindow.document.write(`
    <html>
      <head><title>Cetak Surat ${item.nomor_surat || ''}</title>
      <style>
        body { font-family: Arial, sans-serif; padding: 40px; }
        h1 { font-size: 20px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px 0; border-bottom: 1px solid #ddd; }
        td:first-child { width: 150px; font-weight: bold; }
      </style>
      </head>
      <body>
        <h1>Surat Masuk</h1>
        <table>
          <tr><td>Nomor Surat</td><td>: ${item.nomor_surat || '-'}</td></tr>
          <tr><td>Perihal</td><td>: ${item.perihal || '-'}</td></tr>
          <tr><td>Kategori</td><td>: ${kategoriNama}</td>
          <tr><td>Tujuan</td><td>: ${tujuanNama}</td>
          <tr><td>Status</td><td>: ${item.status || '-'}</td>
          <tr><td>Tanggal Dibuat</td><td>: ${formatTanggal(item.tanggal_dibuat)}</td>
        </table>
      </body>
    </html>
  `)
  printWindow.document.close()
  printWindow.print()
}

watch(nextNomorSurat, (value) => {
  if (!showModal.value || !form.value.nomor_surat) {
    form.value.nomor_surat = value
  }
}, { immediate: true })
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

/* STATUS BADGE - SOFT COLORS (SAMA SEPERTI SURAT KELUAR) */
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

.table-action:disabled {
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

/* MODAL KECIL */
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
  width: 420px;
  max-width: 90%;
  background: white;
  border-radius: 20px;
  box-shadow: 0 20px 35px -8px rgba(0, 0, 0, 0.2);
  overflow: hidden;
}

.modal-small-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  border-bottom: 1px solid #e5e7eb;
}

.modal-small-header h3 {
  font-size: 16px;
  font-weight: 600;
  margin: 0;
  color: #111827;
}

.modal-small-close {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #9ca3af;
  padding: 0;
  line-height: 1;
}

.modal-small-close:hover {
  color: #374151;
}

.modal-small-body {
  padding: 20px;
}

.form-field {
  margin-bottom: 16px;
}

.form-field label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 6px;
}

.form-field input,
.form-field select {
  width: 100%;
  padding: 8px 12px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  font-size: 13px;
  background: white;
}

.form-field input:focus,
.form-field select:focus {
  outline: none;
  border-color: #f59e0b;
  box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.2);
}

.form-field input[readonly] {
  background: #f9fafb;
  color: #6b7280;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.file-picker-small {
  display: flex;
  align-items: center;
  gap: 10px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #fffbeb;
  overflow: hidden;
}

.file-picker-small-btn {
  background: #fcd34d;
  border: none;
  padding: 8px 16px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  white-space: nowrap;
}

.file-picker-small-name {
  flex: 1;
  font-size: 12px;
  color: #6b7280;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.file-hint {
  font-size: 10px;
  color: #9ca3af;
  margin-top: 4px;
}

.error-text {
  font-size: 12px;
  color: #ef4444;
  margin-top: 8px;
}

.hidden {
  display: none;
}

.modal-small-footer {
  display: flex;
  gap: 12px;
  padding: 16px 20px;
  border-top: 1px solid #e5e7eb;
}

.btn-cancel,
.btn-submit {
  flex: 1;
  padding: 10px;
  border-radius: 40px;
  font-size: 13px;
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

@media (max-width: 480px) {
  .modal-small {
    width: 95%;
  }
  
  .form-row {
    grid-template-columns: 1fr;
    gap: 0;
  }
}
</style>
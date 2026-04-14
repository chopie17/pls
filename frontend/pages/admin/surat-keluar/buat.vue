<script setup>
import { computed, ref, watchEffect } from 'vue'
import { useRouter, useRoute } from 'vue-router'

const router = useRouter()
const route = useRoute()
const config = useRuntimeConfig()
const { data: kategoriList } = await useFetch(`${config.public.apiBase}/kategori`)
const { data: suratData } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { jenis: 'keluar' }
})

const selectedKategoriId = computed(() => {
  const id = route.query.kategori
  return id ? Number(id) : null
})

const today = () => {
  const d = new Date()
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${d.getFullYear()}-${month}-${day}`
}

const nextNomorSurat = computed(() => {
  const items = Array.isArray(suratData.value) ? suratData.value : []
  const maxNomor = items.reduce((max, item) => {
    const current = Number.parseInt(item?.nomor_surat, 10)
    return Number.isNaN(current) ? max : Math.max(max, current)
  }, 0)
  return String(maxNomor + 1).padStart(3, '0')
})

const undanganKategori = computed(() =>
  (kategoriList.value || []).find((item) =>
    String(item.nama).toLowerCase().includes('undangan')
  ) || null
)

const selectedKategori = computed(() =>
  (kategoriList.value || []).find(
    (item) => item.id === selectedKategoriId.value
  ) || undanganKategori.value
)

const selectedFileName = ref('Tidak ada file yang dipilih')
const isSubmitting = ref(false)
const submitError = ref('')

const form = ref({
  nomor_surat: nextNomorSurat.value,
  tanggal_dibuat: today(),
  perihal: '',
  nama_acara: '',
  hari: '',
  waktu: '',
  tanggal_acara: today(),
  agenda: '',
  penerima: '',
  penyelenggara: '',
  tempat: '',
  penandatangan: '',
  jenis_ttd: 'basah',
  file: null,
  kategori_id: null
})

watchEffect(() => {
  if (!form.value.nomor_surat) {
    form.value.nomor_surat = nextNomorSurat.value
  }

  const selectedId = selectedKategoriId.value
  if (selectedId) {
    form.value.kategori_id = selectedId
  } else if (undanganKategori.value && !form.value.kategori_id) {
    form.value.kategori_id = undanganKategori.value.id
  }
})

const handleFileChange = (event) => {
  const file = event.target.files?.[0] ?? null
  form.value.file = file
  selectedFileName.value = file ? file.name : 'Tidak ada file yang dipilih'
}

const goBack = () => {
  router.push('/surat-keluar')
}

const submit = async () => {
  if (isSubmitting.value) return

  isSubmitting.value = true
  submitError.value = ''

  try {
    const formData = new FormData()
    formData.append('nomor_surat', String(form.value.nomor_surat || nextNomorSurat.value))
    formData.append('tanggal_dibuat', form.value.tanggal_dibuat)
    formData.append('perihal', form.value.perihal || form.value.nama_acara)
    formData.append('jenis', 'keluar')

    if (form.value.kategori_id) {
      formData.append('kategori_id', String(form.value.kategori_id))
    }

    if (form.value.file) {
      formData.append('file', form.value.file)
    }

    formData.append('nama_acara', form.value.nama_acara)
    formData.append('hari', form.value.hari)
    formData.append('waktu', form.value.waktu)
    formData.append('tanggal_acara', form.value.tanggal_acara)
    formData.append('agenda', form.value.agenda)
    formData.append('penerima', form.value.penerima)
    formData.append('penyelenggara', form.value.penyelenggara)
    formData.append('tempat', form.value.tempat)
    formData.append('penandatangan', form.value.penandatangan)
    formData.append('jenis_ttd', form.value.jenis_ttd)

    await $fetch(`${config.public.apiBase}/surat`, {
      method: 'POST',
      body: formData,
      timeout: 10000
    })

    router.push('/surat-keluar')
  } catch (error) {
    submitError.value = error?.data?.message || error?.message || 'Gagal menyimpan surat undangan.'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Buat Surat Undangan</h1>
        <p class="page-subtitle">Isi data surat undangan secara lengkap dan simpan ke database.</p>
      </div>
    </div>

    <div class="card-container">
      <div class="form-grid form-grid--2">
        <div>
          <label class="field-label">Nomor Surat</label>
          <input readonly v-model="form.nomor_surat" class="field-input" />
        </div>

        <div>
          <label class="field-label">Tanggal Dibuat</label>
          <div class="input-with-icon">
            <input v-model="form.tanggal_dibuat" type="date" class="field-input" />
            <span class="input-icon">📅</span>
          </div>
        </div>
      </div>

      <div class="form-grid form-grid--2">
        <div>
          <label class="field-label">Perihal Surat</label>
          <input v-model="form.perihal" placeholder="Judul/Keterangan" class="field-input" />
        </div>

        <div>
          <label class="field-label">Nama Acara</label>
          <input v-model="form.nama_acara" placeholder="Judul Surat" class="field-input" />
        </div>
      </div>

      <div class="form-grid form-grid--2">
        <div>
          <label class="field-label">Hari</label>
          <input v-model="form.hari" placeholder="Hari Pelaksanaan" class="field-input" />
        </div>

        <div>
          <label class="field-label">Waktu</label>
          <input v-model="form.waktu" placeholder="08:00" class="field-input" />
        </div>
      </div>

      <div class="form-grid form-grid--2">
        <div>
          <label class="field-label">Tanggal Acara</label>
          <div class="input-with-icon">
            <input v-model="form.tanggal_acara" type="date" class="field-input" />
            <span class="input-icon">📅</span>
          </div>
        </div>

        <div>
          <label class="field-label">Agenda</label>
          <input v-model="form.agenda" placeholder="Agenda Kegiatan" class="field-input" />
        </div>
      </div>

      <div class="form-grid form-grid--2">
        <div>
          <label class="field-label">Penerima</label>
          <input v-model="form.penerima" placeholder="Nama Lengkap" class="field-input" />
        </div>

        <div>
          <label class="field-label">Penyelenggara</label>
          <input v-model="form.penyelenggara" placeholder="Nama Lengkap" class="field-input" />
        </div>
      </div>

      <div class="form-grid form-grid--2">
        <div>
          <label class="field-label">Tempat</label>
          <input v-model="form.tempat" placeholder="Lokasi Acara" class="field-input" />
        </div>

        <div>
          <label class="field-label">Ditandatangani Oleh</label>
          <select v-model="form.penandatangan" class="field-input">
            <option value="">Nama - Jabatan</option>
            <option value="Kepala Sekolah">Kepala Sekolah</option>
            <option value="Wakil Kepala Sekolah">Wakil Kepala Sekolah</option>
            <option value="Kepala Tata Usaha">Kepala Tata Usaha</option>
          </select>
        </div>
      </div>

      <div>
        <label class="field-label">File Lampiran</label>
        <label class="file-picker">
          <span class="file-picker__button">Pilih file</span>
          <span class="file-picker__name">{{ selectedFileName }}</span>
          <input type="file" class="hidden" @change="handleFileChange" />
        </label>
        <p class="field-hint">Format: jpg/jpeg/png/pdf/docx/xlsx</p>
      </div>

      <div class="field-hint">Pilih TTD</div>
      <div class="radio-group">
        <label class="radio-option">
          <input v-model="form.jenis_ttd" type="radio" value="basah" />
          <span>Basah</span>
        </label>
        <label class="radio-option">
          <input v-model="form.jenis_ttd" type="radio" value="digital" />
          <span>Digital</span>
        </label>
      </div>

      <p v-if="submitError" class="form-error">{{ submitError }}</p>

      <div class="form-actions">
        <button @click="goBack" type="button" class="button-secondary">Kembali</button>
        <button @click="submit" type="button" class="button-primary" :disabled="isSubmitting">
          {{ isSubmitting ? 'Menyimpan...' : 'Buat' }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page-container {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.page-header {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.page-title {
  font-size: 24px;
  font-weight: 700;
  color: #f8fafc;
}

.page-subtitle {
  font-size: 13px;
  color: #94a3b8;
}

.card-container {
  background: #0f172a;
  border: 1px solid #1f2937;
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 20px 40px rgba(15, 23, 42, 0.35);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
  margin-bottom: 18px;
}

.form-grid--2 {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.field-label {
  display: block;
  margin-bottom: 8px;
  font-size: 12px;
  font-weight: 600;
  color: #cbd5e1;
}

.field-input {
  width: 100%;
  height: 44px;
  border-radius: 14px;
  border: 1px solid #334155;
  background: #14213d;
  color: #f8fafc;
  padding: 0 14px;
  font-size: 13px;
}

.field-input:focus {
  outline: none;
  border-color: #3b82f6;
}

.input-with-icon {
  position: relative;
}

.input-icon {
  position: absolute;
  right: 14px;
  top: 50%;
  transform: translateY(-50%);
  pointer-events: none;
  font-size: 14px;
}

.file-picker {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  border-radius: 14px;
  border: 1px solid #334155;
  background: #14213d;
  padding: 12px 14px;
  cursor: pointer;
}

.file-picker__button {
  font-size: 12px;
  font-weight: 600;
  color: #f8fafc;
}

.file-picker__name {
  flex: 1;
  font-size: 12px;
  color: #94a3b8;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.field-hint {
  margin-top: 6px;
  font-size: 11px;
  color: #94a3b8;
}

.radio-group {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.radio-option {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-radius: 12px;
  border: 1px solid #334155;
  background: #14213d;
  cursor: pointer;
  font-size: 13px;
  color: #f8fafc;
}

.radio-option input {
  accent-color: #3b82f6;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  flex-wrap: wrap;
}

.button-primary,
.button-secondary {
  min-width: 130px;
  border-radius: 12px;
  padding: 12px 18px;
  font-size: 13px;
  font-weight: 700;
  border: none;
  cursor: pointer;
}

.button-primary {
  background: #2563eb;
  color: white;
}

.button-secondary {
  background: #1f2937;
  color: #cbd5e1;
}

.button-primary:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.form-error {
  margin-top: 10px;
  color: #f87171;
  font-size: 12px;
}

@media (max-width: 900px) {
  .form-grid,
  .form-grid--2 {
    grid-template-columns: 1fr;
  }
}
</style>

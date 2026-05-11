<template>
  <div class="max-w-4xl mx-auto">
    <div class="page-card p-6">
      <div class="mb-5">
        <h1 class="text-xl font-semibold">{{ isEditMode ? 'Edit' : 'Buat' }} {{ kategoriNama }}</h1>
        <p class="text-xs text-slate-400">Lengkapi data surat di bawah ini</p>
      </div>

      <form @submit.prevent="submit">
        <!-- ==================== FIELD UMUM SEMUA SURAT ==================== -->
        <div class="grid grid-cols-2 gap-4 mb-4">
          <div>
            <label class="field-label">Nomor Surat</label>
            <input v-model="form.nomor_surat" type="text" class="field-input" readonly />
          </div>
          <div>
            <label class="field-label">Tanggal Dibuat</label>
            <input v-model="form.tanggal_dibuat" type="date" class="field-input" />
          </div>
        </div>

        <div class="mb-4">
          <label class="field-label">Tujuan Surat</label>
          <select v-model.number="form.tujuan_id" class="field-input">
            <option :value="null">Pilih Tujuan</option>
            <option v-for="t in tujuanList" :key="t.id" :value="t.id">{{ t.nama }}</option>
          </select>
        </div>

        <!-- ✅ Bidang dari DB -->
        <div class="mb-4">
          <label class="field-label">Bidang</label>
          <select v-model.number="form.bidang_id" class="field-input">
            <option :value="null">Pilih Bidang</option>
            <option v-for="b in bidangList" :key="b.id" :value="b.id">{{ b.nama }}</option>
          </select>
        </div>

        <!-- ✅ Penandatangan otomatis dari bidang — tampil di sini, berlaku semua jenis surat -->
        <div class="mb-4">
          <label class="field-label">Penandatangan</label>
          <div v-if="isLoadingWakepsek" class="field-input-info text-gray-400">
            Memuat data...
          </div>
          <div v-else-if="!form.bidang_id" class="field-input-info text-gray-400">
            Pilih bidang terlebih dahulu
          </div>
          <div v-else-if="!penandatanganOtomatis" class="field-input-info text-red-400">
            Tidak ada wakepsek di bidang ini
          </div>
          <div v-else class="field-input-info">
          <p class="text-sm font-medium text-gray-800">{{ penandatanganOtomatis.nama }}</p>
          <p class="text-xs text-gray-400 mt-0.5">
            {{ penandatanganOtomatis.jabatan || `Waka Bidang ${penandatanganOtomatis.nama_bidang || ''}` }}
          </p>
        </div>
        </div>

        <!-- ==================== SURAT UNDANGAN ==================== -->
        <template v-if="isUndangan">
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Perihal Surat</label><input v-model="form.perihal" placeholder="Judul/Keterangan" class="field-input" /></div>
            <div><label class="field-label">Nama Acara</label><input v-model="form.nama_acara" placeholder="Judul Surat" class="field-input" /></div>
          </div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Hari</label><input v-model="form.hari" placeholder="Hari Pelaksanaan" class="field-input" /></div>
            <div><label class="field-label">Waktu</label><input v-model="form.waktu" placeholder="08:00" class="field-input" /></div>
          </div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Tanggal Acara</label><input v-model="form.tanggal_acara" type="date" class="field-input" /></div>
            <div><label class="field-label">Penerima</label><input v-model="form.penerima" placeholder="Nama Lengkap" class="field-input" /></div>
          </div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Penyelenggara</label><input v-model="form.penyelenggara" placeholder="Nama Lengkap" class="field-input" /></div>
            <div><label class="field-label">Tempat</label><input v-model="form.tempat" placeholder="Lokasi Acara" class="field-input" /></div>
          </div>
          <div class="mb-4"><label class="field-label">Agenda</label><textarea v-model="form.agenda" rows="4" placeholder="Agenda Kegiatan" class="field-input resize-y"></textarea></div>
        </template>

        <!-- ==================== SURAT INFORMASI / PENGUMUMAN ==================== -->
        <template v-if="isInformasi || isPengumuman">
          <div class="mb-4"><label class="field-label">Perihal Surat</label><input v-model="form.perihal" placeholder="Perihal Surat" class="field-input" /></div>
          <div class="mb-4"><label class="field-label">Tanggal Acara</label><input v-model="form.tanggal_acara" type="date" class="field-input" /></div>
          <div class="mb-4"><label class="field-label">Isi Informasi</label><textarea v-model="form.isi_informasi" rows="6" placeholder="Isi Informasi..." class="field-input resize-y"></textarea></div>
          <div class="mb-4"><label class="field-label">Ditunjukan Untuk</label><select v-model="form.tujuan_id" class="field-input"><option value="">Pilih Tujuan</option><option v-for="t in tujuanList" :key="t.id" :value="t.id">{{ t.nama }}</option></select></div>
          <div class="mb-4"><label class="field-label">Pengirim</label><input v-model="form.penyelenggara" placeholder="Pengirim" class="field-input" /></div>
          <div class="mb-4"><label class="field-label">Tempat</label><input v-model="form.tempat" placeholder="Tempat Acara" class="field-input" /></div>
        </template>

        <!-- ==================== SURAT MUTASI ==================== -->
        <template v-if="isMutasi">
          <div class="mb-4"><label class="field-label">Perihal Surat</label><input v-model="form.perihal" placeholder="Judul/Keterangan" class="field-input" /></div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Nama Pegawai yang Bersangkutan</label><input v-model="form.nama_pegawai" placeholder="Nama Lengkap" class="field-input" /></div>
            <div><label class="field-label">NIP</label><input v-model="form.nip_pegawai" placeholder="NIP Pegawai" class="field-input" /></div>
          </div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Tugas Mengajar Mata Pelajaran Lama</label><input v-model="form.mapel_lama" placeholder="Mata Pelajaran" class="field-input" /></div>
            <div><label class="field-label">Tugas Mengajar Mata Pelajaran Baru</label><input v-model="form.mapel_baru" placeholder="Mata Pelajaran" class="field-input" /></div>
          </div>
          <div class="mb-4"><label class="field-label">Sekolah Tujuan</label><input v-model="form.sekolah_tujuan" placeholder="Nama Sekolah" class="field-input" /></div>
          <div class="mb-4"><label class="field-label">Alamat Sekolah Tujuan</label><textarea v-model="form.alamat_sekolah_tujuan" rows="2" placeholder="Alamat Lengkap Sekolah Tujuan" class="field-input resize-y"></textarea></div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Nomor & Tanggal SK</label><input v-model="form.nomor_sk" placeholder="Nomor SK" class="field-input" /></div>
            <div><label class="field-label">TMT</label><input v-model="form.tmt" type="date" class="field-input" /></div>
          </div>
        </template>

        <!-- ==================== SURAT PERMINTAAN ==================== -->
        <template v-if="isPermintaan">
          <div class="mb-4"><label class="field-label">Perihal Surat</label><input v-model="form.perihal" placeholder="Perihal Permintaan" class="field-input" /></div>
          <div class="mb-4"><label class="field-label">Isi Permintaan</label><textarea v-model="form.isi_pengumuman" rows="5" placeholder="Detail permintaan..." class="field-input resize-y"></textarea></div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Kepada</label><input v-model="form.penerima" placeholder="Kepada" class="field-input" /></div>
            <div><label class="field-label">Pengirim</label><input v-model="form.penyelenggara" placeholder="Pengirim" class="field-input" /></div>
          </div>
        </template>

        <!-- ==================== SURAT PEMBERITAHUAN ==================== -->
        <template v-if="isPemberitahuan">
          <div class="mb-4"><label class="field-label">Perihal Pemberitahuan</label><input v-model="form.perihal" placeholder="Perihal" class="field-input" /></div>
          <div class="mb-4"><label class="field-label">Isi Pemberitahuan</label><textarea v-model="form.isi_pengumuman" rows="5" placeholder="Isi pemberitahuan..." class="field-input resize-y"></textarea></div>
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div><label class="field-label">Kepada</label><input v-model="form.penerima" placeholder="Kepada" class="field-input" /></div>
            <div><label class="field-label">Tanggal Berlaku</label><input v-model="form.tanggal_acara" type="date" class="field-input" /></div>
          </div>
        </template>

        <!-- ==================== SURAT LAPORAN ==================== -->
        <template v-if="isLaporan">
          <div class="mb-4"><label class="field-label">Judul Laporan</label><input v-model="form.judul_pengumuman" placeholder="Judul Laporan" class="field-input" /></div>
          <div class="mb-4"><label class="field-label">Perihal</label><input v-model="form.perihal" placeholder="Perihal Laporan" class="field-input" /></div>
          <div class="mb-4"><label class="field-label">Isi Laporan</label><textarea v-model="form.isi_pengumuman" rows="5" placeholder="Isi laporan..." class="field-input resize-y"></textarea></div>
        </template>

        <!-- ==================== PILIH TTD (UNTUK SEMUA SURAT) ==================== -->
        <div class="mb-4">
          <label class="field-label">Pilih TTD</label>
          <div class="flex gap-4 mt-2">
            <label class="flex items-center gap-2"><input v-model="form.jenis_ttd" type="radio" value="basah" /> Basah</label>
            <label class="flex items-center gap-2"><input v-model="form.jenis_ttd" type="radio" value="digital" /> Digital</label>
          </div>
        </div>

        <p v-if="submitError" class="text-red-500 text-sm mb-4">{{ submitError }}</p>

        <div class="flex justify-end gap-3">
          <button type="button" @click="goBack" class="btn-secondary">Kembali</button>
          <button type="submit" :disabled="isSubmitting" class="btn-primary">{{ isSubmitting ? 'Menyimpan...' : (isEditMode ? 'Update' : 'Buat Surat') }}</button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'

const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const token = useCookie('token')

const isEditMode = computed(() => !!route.query.edit)
const editId = computed(() => route.query.edit)
const kategoriId = computed(() => parseInt(route.query.kategori) || 2)
const tujuanIdFromQuery = computed(() => parseInt(route.query.tujuan_id) || null)

const { data: kategoriList } = await useFetch(`${config.public.apiBase}/kategori`, {
  headers: { Authorization: `Bearer ${token.value}` }
})
const { data: tujuanList } = await useFetch(`${config.public.apiBase}/tujuan`, {
  headers: { Authorization: `Bearer ${token.value}` }
})
const { data: suratList } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { jenis: 'keluar' },
  headers: { Authorization: `Bearer ${token.value}` }
})
const { data: bidangList } = await useFetch(`${config.public.apiBase}/bidang`, {
  headers: { Authorization: `Bearer ${token.value}` }
})

const { data: editData } = isEditMode.value
  ? await useFetch(`${config.public.apiBase}/surat/${editId.value}`, {
      headers: { Authorization: `Bearer ${token.value}` }
    })
  : { data: ref(null) }

const kategoriSaatIni = computed(() => (kategoriList.value || []).find(k => k.id === kategoriId.value))
const kategoriNama = computed(() => kategoriSaatIni.value?.nama?.toLowerCase() || '')
const isUndangan = computed(() => kategoriNama.value.includes('undangan'))
const isInformasi = computed(() => kategoriNama.value.includes('informasi'))
const isPengumuman = computed(() => kategoriNama.value.includes('pengumuman'))
const isMutasi = computed(() => kategoriNama.value.includes('mutasi'))
const isPermintaan = computed(() => kategoriNama.value.includes('permintaan'))
const isPemberitahuan = computed(() => kategoriNama.value.includes('pemberitahuan'))
const isLaporan = computed(() => kategoriNama.value.includes('laporan'))

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`
}

const nextNomorSurat = computed(() => {
  const items = Array.isArray(suratList.value) ? suratList.value : []
  const maxNomor = items.reduce((max, item) => {
    const current = parseInt(item?.nomor_surat, 10)
    return isNaN(current) ? max : Math.max(max, current)
  }, 0)
  return String(maxNomor + 1).padStart(3, '0')
})

const form = ref({
  nomor_surat: '',
  tanggal_dibuat: today(),
  perihal: '',
  kategori_id: kategoriId.value,
  tujuan_id: tujuanIdFromQuery.value,
  penandatangan: '',
  nama_acara: '',
  hari: '',
  waktu: '',
  tanggal_acara: today(),
  agenda: '',
  penerima: '',
  penyelenggara: '',
  tempat: '',
  judul_pengumuman: '',
  isi_pengumuman: '',
  isi_informasi: '',
  tanggal_mulai: today(),
  tanggal_selesai: '',
  jenis_ttd: 'basah',
  file: null,
  nama_pegawai: '',
  nip_pegawai: '',
  mapel_lama: '',
  mapel_baru: '',
  sekolah_tujuan: '',
  alamat_sekolah_tujuan: '',
  nomor_sk: '',
  tmt: '',
  bidang_id: null,
})

// ==================== WAKEPSEK ====================
const wakepsekList = ref([])
const isLoadingWakepsek = ref(false)

// Wakepsek yang cocok dengan bidang yang dipilih
const penandatanganOtomatis = computed(() => {
  if (!form.value.bidang_id || wakepsekList.value.length === 0) return null
  return wakepsekList.value.find(w => w.bidang_id === form.value.bidang_id) || null
})

// Saat bidang berubah, update form.penandatangan otomatis
watch(penandatanganOtomatis, (wakepsek) => {
  // Di edit mode, skip kalau penandatangan sudah ada dari DB
  if (isEditMode.value && form.value.penandatangan) return
  
  if (wakepsek) {
    const jabatan = wakepsek.jabatan || `Waka Bidang ${wakepsek.nama_bidang || ''}`
    const nip = wakepsek.nip || '-'
    form.value.penandatangan = `${wakepsek.nama} - ${jabatan}||${nip}`
  } else {
    form.value.penandatangan = ''
  }
}, { immediate: true })

const fetchAllWakepsek = async () => {
  isLoadingWakepsek.value = true
  try {
    const response = await $fetch(`${config.public.apiBase}/wakepsek`, {
      headers: { Authorization: `Bearer ${token.value}` }
    })
    wakepsekList.value = response
  } catch (error) {
    console.error('Gagal fetch wakepsek:', error)
    wakepsekList.value = []
  } finally {
    isLoadingWakepsek.value = false
  }
}

fetchAllWakepsek()

// ==================== EDIT MODE ====================
if (isEditMode.value && editData.value) {
  form.value = {
    nomor_surat: editData.value.nomor_surat || '',
    tanggal_dibuat: editData.value.tanggal_dibuat || today(),
    perihal: editData.value.perihal || '',
    kategori_id: editData.value.kategori_id || kategoriId.value,
    tujuan_id: editData.value.tujuan_id || null,
    penandatangan: editData.value.penandatangan || '',
    nama_acara: editData.value.nama_acara || '',
    hari: editData.value.hari || '',
    waktu: editData.value.waktu || '',
    tanggal_acara: editData.value.tanggal_acara || today(),
    agenda: editData.value.agenda || '',
    penerima: editData.value.penerima || '',
    penyelenggara: editData.value.penyelenggara || '',
    tempat: editData.value.tempat || '',
    judul_pengumuman: editData.value.judul_pengumuman || '',
    isi_pengumuman: editData.value.isi_pengumuman || '',
    isi_informasi: editData.value.isi_informasi || '',
    tanggal_mulai: editData.value.tanggal_mulai || today(),
    tanggal_selesai: editData.value.tanggal_selesai || '',
    jenis_ttd: editData.value.jenis_ttd || 'basah',
    file: null,
    nama_pegawai: editData.value.nama_pegawai || '',
    nip_pegawai: editData.value.nip_pegawai || '',
    mapel_lama: editData.value.mapel_lama || '',
    mapel_baru: editData.value.mapel_baru || '',
    sekolah_tujuan: editData.value.sekolah_tujuan || '',
    alamat_sekolah_tujuan: editData.value.alamat_sekolah_tujuan || '',
    nomor_sk: editData.value.nomor_sk || '',
    tmt: editData.value.tmt || '',
    bidang_id: editData.value.bidang_id || null,
  }
}

// ==================== SUBMIT ====================
const isSubmitting = ref(false)
const submitError = ref('')

const goBack = () => router.push('/admin/surat-keluar')

const submit = async () => {
  if (isSubmitting.value) return
  isSubmitting.value = true
  submitError.value = ''

  if (!form.value.tujuan_id) {
    submitError.value = 'Tujuan surat wajib dipilih.'
    isSubmitting.value = false
    return
  }

  if (!form.value.penandatangan) {
    submitError.value = 'Pilih bidang terlebih dahulu untuk menentukan penandatangan.'
    isSubmitting.value = false
    return
  }

  const formData = new FormData()
  formData.append('nomor_surat', form.value.nomor_surat || nextNomorSurat.value)
  formData.append('tanggal_dibuat', form.value.tanggal_dibuat)
  formData.append('perihal', form.value.perihal || form.value.judul_pengumuman || form.value.nama_acara)
  formData.append('jenis', 'keluar')
  formData.append('kategori_id', kategoriId.value)
  formData.append('jenis_ttd', form.value.jenis_ttd)
  formData.append('penandatangan', form.value.penandatangan)

  if (form.value.tujuan_id) formData.append('tujuan_id', form.value.tujuan_id)
  if (form.value.bidang_id) formData.append('bidang_id', form.value.bidang_id)
  if (form.value.isi_informasi) formData.append('isi_informasi', form.value.isi_informasi)

  if (form.value.nama_pegawai) formData.append('nama_pegawai', form.value.nama_pegawai)
  if (form.value.nip_pegawai) formData.append('nip_pegawai', form.value.nip_pegawai)
  if (form.value.mapel_lama) formData.append('mapel_lama', form.value.mapel_lama)
  if (form.value.mapel_baru) formData.append('mapel_baru', form.value.mapel_baru)
  if (form.value.sekolah_tujuan) formData.append('sekolah_tujuan', form.value.sekolah_tujuan)
  if (form.value.alamat_sekolah_tujuan) formData.append('alamat_sekolah_tujuan', form.value.alamat_sekolah_tujuan)
  if (form.value.nomor_sk) formData.append('nomor_sk', form.value.nomor_sk)
  if (form.value.tmt) formData.append('tmt', form.value.tmt)

  const fields = ['nama_acara', 'hari', 'waktu', 'tanggal_acara', 'agenda', 'penerima', 'penyelenggara', 'tempat', 'judul_pengumuman', 'isi_pengumuman', 'tanggal_mulai', 'tanggal_selesai']
  fields.forEach(field => {
    if (form.value[field]) formData.append(field, form.value[field])
  })

  try {
    if (isEditMode.value) {
      await $fetch(`${config.public.apiBase}/surat/${editId.value}`, {
        method: 'PUT',
        body: Object.fromEntries(formData),
        headers: { Authorization: `Bearer ${token.value}` },
        timeout: 15000
      })
    } else {
      await $fetch(`${config.public.apiBase}/surat`, {
        method: 'POST',
        body: formData,
        headers: { Authorization: `Bearer ${token.value}` },
        timeout: 15000
      })
    }
    router.push('/admin/surat-keluar')
  } catch (error) {
    submitError.value = error?.data?.message || 'Gagal menyimpan surat.'
  } finally {
    isSubmitting.value = false
  }
}

onMounted(() => {
  if (!isEditMode.value && !form.value.nomor_surat) {
    form.value.nomor_surat = nextNomorSurat.value
  }
  if (!isEditMode.value && tujuanIdFromQuery.value && !form.value.tujuan_id) {
    form.value.tujuan_id = tujuanIdFromQuery.value
  }
})
</script>

<style scoped>
.page-card{background:white;border-radius:16px;border:1px solid #e5e7eb;padding:24px}
.field-label{display:block;margin-bottom:6px;font-size:12px;font-weight:500;color:#374151}
.field-input{width:100%;border-radius:8px;border:1px solid #e5e7eb;padding:10px 12px;font-size:13px}
.field-input:focus{outline:none;border-color:#2563eb}
.field-input[readonly]{background:#f3f4f6;color:#6b7280}
.field-input-info{width:100%;border-radius:8px;border:1px solid #e5e7eb;padding:10px 12px;font-size:13px;background:#f9fafb;min-height:44px}
.btn-primary{background:#2563eb;color:white;border:none;padding:10px 24px;border-radius:8px;cursor:pointer}
.btn-secondary{background:#9ca3af;color:white;border:none;padding:10px 24px;border-radius:8px;cursor:pointer}
.resize-y{resize:vertical}
</style>
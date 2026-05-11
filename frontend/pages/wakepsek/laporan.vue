<template>
  <div class="laporan-page">
    <div class="page-head-card">
      <div>
        <h1 class="page-title">Laporan Surat Menyurat</h1>
        <p class="page-subtitle">Berikut rincian laporan surat menyurat yang telah dilakukan</p>
      </div>
    </div>

    <div class="summary-grid">
      <div class="summary-card">
        <span class="summary-label">Total Surat Disetujui</span>
        <span class="summary-value">{{ totalDiterima }}</span>
        <span class="summary-foot">Dapat dilihat dan dicetak</span>
      </div>

      <div class="summary-card">
        <span class="summary-label">Total Surat Ditolak</span>
        <span class="summary-value">{{ totalTidakDiterima }}</span>
        <span class="summary-foot">Tidak bisa dicetak</span>
      </div>

      <div class="summary-card">
        <span class="summary-label">Total Surat Diproses</span>
        <span class="summary-value">{{ totalDiproses }}</span>
        <span class="summary-foot">Menunggu persetujuan</span>
      </div>
    </div>

    <div class="report-card">
      <div class="report-card-header">
        <div class="report-card-title">
          <h2>Filter Laporan</h2>
        </div>

        <div class="report-toolbar">
          <div class="filter-row">
            <div>
              <label class="field-label">Tahun</label>
              <select v-model="selectedYear" class="field-input">
                <option v-for="year in yearOptions" :key="year" :value="year">{{ year }}</option>
              </select>
            </div>

            <div>
              <label class="field-label">Bulan</label>
              <select v-model="selectedMonth" class="field-input">
                <option v-for="month in monthOptions" :key="month.value" :value="month.value">
                  {{ month.label }}
                </option>
              </select>
            </div>

            <div class="reset-wrap">
              <button @click="resetFilter" class="reset-btn" type="button">Reset</button>
            </div>
          </div>

          <div class="action-row">
            <button @click="printReport" class="action-btn action-btn--blue" type="button">
              🖨️ Print Laporan
            </button>
            <button @click="exportPdf" class="action-btn action-btn--red" type="button">
              📄 Export PDF
            </button>
            <button @click="exportExcel" class="action-btn action-btn--green" type="button">
              📊 Export Excel
            </button>
          </div>
        </div>
      </div>

      <div class="table-wrap">
        <table class="report-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Perihal Surat (Keterangan)</th>
              <th>Nomor Surat</th>
              <th>Kategori</th>
              <th>Jenis Surat</th>
              <th>Status</th>
              <th>Tanggal Dibuat</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, index) in reportRows" :key="item.id">
              <td class="p-3">{{ index + 1 }}</td>
              <td>{{ item.perihal || '-' }}</td>
              <td>{{ item.nomor_surat || '-' }}</td>
              <td>{{ getKategoriName(item) }}</td>
              <td>{{ item.jenis === 'keluar' ? 'Surat Keluar' : 'Surat Masuk' }}</td>
              <td>
                <span :class="['status-pill', getStatusClass(item.status)]">
                  {{ getStatusLabel(item.status) }}
                </span>
              </td>
              <td>{{ formatTanggal(item.tanggal_dibuat) }}</td>
              <td>
                <div class="row-actions">
                  <button class="row-btn row-btn--blue" @click="viewSurat(item)" type="button">View</button>
                  <button class="row-btn row-btn--orange" :class="{ 'row-btn--disabled': !isApproved(item) }" :disabled="!isApproved(item)" @click="printRow(item)" type="button">Print</button>
                </div>
              </td>
            </tr>
            <tr v-if="!reportRows.length">
              <td colspan="8" class="empty-state">Tidak ada data laporan untuk filter ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MODAL PREVIEW -->
    <div v-if="showPreview" class="modal-overlay" @click.self="closePreview">
      <div class="preview-card">
        <div class="preview-header">
          <div>
            <h3>{{ previewTitle }}</h3>
            <p class="preview-subtitle">{{ previewSubtitle }}</p>
          </div>
          <button @click="closePreview" class="modal-close" type="button">×</button>
        </div>
        <div class="preview-body">
          <div v-if="previewHtml" v-html="previewHtml"></div>
          <div v-else-if="previewUrl">
            <iframe :src="previewUrl" class="preview-frame" title="Preview"></iframe>
          </div>
          <div v-else>Tidak ada preview</div>
        </div>
        <div class="preview-footer">
          <button @click="closePreview" class="btn-secondary" type="button">Tutup</button>
          <button v-if="currentItem && isApproved(currentItem)" @click="printCurrent" class="btn-primary" type="button">Print</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
// NO IMPORT - semua auto-import di Nuxt 3

definePageMeta({ middleware: ['auth', 'role'] })

const config = useRuntimeConfig()
const token = useCookie('token')

// State
const selectedYear = ref(String(new Date().getFullYear()))
const selectedMonth = ref(String(new Date().getMonth() + 1).padStart(2, '0'))
const showPreview = ref(false)
const currentItem = ref(null)
const previewHtml = ref('')
const previewUrl = ref('')

// Data options
const monthOptions = [
  { label: 'Januari', value: '01' }, { label: 'Februari', value: '02' },
  { label: 'Maret', value: '03' }, { label: 'April', value: '04' },
  { label: 'Mei', value: '05' }, { label: 'Juni', value: '06' },
  { label: 'Juli', value: '07' }, { label: 'Agustus', value: '08' },
  { label: 'September', value: '09' }, { label: 'Oktober', value: '10' },
  { label: 'November', value: '11' }, { label: 'Desember', value: '12' }
]

const yearOptions = computed(() => {
  const currentYear = new Date().getFullYear()
  return Array.from({ length: 6 }, (_, index) => String(currentYear - index))
})

// Fetch data
// Fetch data - TAMBAHKAN query parameter
// Fetch data
const { data } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { 
    jenis: 'keluar',
    view: 'rekap'
  },
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

// Computed
const reportRows = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  return items.filter((item) => {
    const rawDate = String(item?.tanggal_dibuat || '')
    const [year = '', month = ''] = rawDate.split('T')[0].split('-')
    return (!selectedYear.value || year === selectedYear.value) && 
           (!selectedMonth.value || month === selectedMonth.value)
  })
})

const approvedRows = computed(() => reportRows.value.filter((item) => item?.status === 'disetujui'))
const totalDiterima = computed(() => approvedRows.value.length)
const totalTidakDiterima = computed(() => reportRows.value.filter((item) => item?.status === 'ditolak').length)
const totalDiproses = computed(() => reportRows.value.filter((item) => item?.status === 'menunggu' || item?.status === 'disetujui_wakepsek').length)

// Helper functions
const resetFilter = () => {
  selectedYear.value = String(new Date().getFullYear())
  selectedMonth.value = String(new Date().getMonth() + 1).padStart(2, '0')
}

const isApproved = (item) => item?.status === 'disetujui'

const getStatusLabel = (status) => {
  if (status === 'disetujui') return 'Disetujui'
  if (status === 'disetujui_wakepsek') return 'Menunggu Kepsek'
  if (status === 'ditolak') return 'Ditolak'
  return 'Menunggu'
}

const getStatusClass = (status) => {
  if (status === 'disetujui') return 'status-approved'
  if (status === 'disetujui_wakepsek') return 'status-waiting'
  if (status === 'ditolak') return 'status-rejected'
  return 'status-pending'
}

const getKategoriName = (item) => item?.kategori?.nama || item?.kategori || '-'

const formatTanggal = (dateStr) => {
  if (!dateStr) return '-'
  const raw = String(dateStr).split('T')[0]
  const [year = '', month = '', day = ''] = raw.split('-')
  return `${day}/${month}/${year}`
}

// Format untuk HTML
const formatTanggalIndonesia = (dateStr) => {
  if (!dateStr) return '-'
  const date = new Date(dateStr)
  const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
  return `${date.getDate()} ${bulan[date.getMonth()]} ${date.getFullYear()}`
}

const formatHari = (dateStr) => {
  if (!dateStr) return '-'
  const date = new Date(dateStr)
  const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
  return hari[date.getDay()]
}

// Parse penandatangan
const parsePenandatangan = (raw) => {
  if (!raw) return { nama: '-', jabatan: '-', nip: '-' }
  if (raw.includes('||')) {
    const [namaJabatan, nip] = raw.split('||')
    const dashIdx = namaJabatan.indexOf(' - ')
    if (dashIdx !== -1) {
      return {
        nama: namaJabatan.substring(0, dashIdx).trim(),
        jabatan: namaJabatan.substring(dashIdx + 3).trim(),
        nip: nip?.trim() || '-'
      }
    }
    return { nama: namaJabatan.trim(), jabatan: '-', nip: nip?.trim() || '-' }
  }
  const dashIdx = raw.indexOf(' - ')
  if (dashIdx !== -1) {
    return { nama: raw.substring(0, dashIdx).trim(), jabatan: raw.substring(dashIdx + 3).trim(), nip: '-' }
  }
  return { nama: raw.trim(), jabatan: '-', nip: '-' }
}

// Generate HTML sederhana (versi minimal agar tidak error)
// ========== GENERATE HTML SURAT (LENGKAP - SAMA DENGAN SURAT KELUAR) ==========

const generateSuratInformasiHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const tglAcara = item.tanggal_acara ? formatTanggalIndonesia(item.tanggal_acara) : '-'
  const hariAcara = item.tanggal_acara ? formatHari(item.tanggal_acara) : '-'
  const hariTtd = formatHari(item.tanggal_dibuat)
  const { nama: namaPenandatangan, jabatan: jabatanPenandatangan, nip: nipPenandatangan } = parsePenandatangan(item.penandatangan)

  return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>${item.perihal} - SMKN 71 Jakarta</title>
  <style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: "Times New Roman", Times, serif; font-size: 12pt; background: #fff; color: #000; }
    .page { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 1.5cm 2cm 2cm 2cm; background: white; }
    .kop-wrapper { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 6px; }
    .kop-logo { width: 80px; height: 80px; flex-shrink: 0; object-fit: contain; }
    .kop-text { flex: 1; text-align: center; }
    .kop-text .prov { font-size: 11pt; font-weight: normal; }
    .kop-text .dinas { font-size: 11pt; font-weight: normal; }
    .kop-text .sekolah { font-size: 15pt; font-weight: bold; text-transform: uppercase; }
    .kop-text .bidang { font-size: 10pt; margin-top: 2px; }
    .kop-text .alamat { font-size: 9.5pt; margin-top: 2px; }
    .kop-text .kontak { font-size: 9pt; margin-top: 1px; }
    .kodepos-row { display: flex; justify-content: flex-end; font-size: 9pt; margin-bottom: 3px; }
    .garis-tebal { border: none; border-top: 4px solid #000; margin: 0; }
    .garis-tipis { border: none; border-top: 1.5px solid #000; margin: 2px 0 0 0; }
    .judul-surat { text-align: center; margin-top: 20px; }
    .judul-perihal { font-size: 14pt; font-weight: bold; text-decoration: underline; }
    .judul-nomor { font-size: 11pt; margin-top: 4px; }
    .meta-surat { display: flex; justify-content: space-between; margin-top: 16px; font-size: 11pt; }
    .isi { margin-top: 20px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; }
    .detail { margin-top: 12px; margin-left: 2cm; font-size: 11pt; }
    .penutup { margin-top: 12px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; }
    .ttd-row { display: flex; justify-content: space-between; margin-top: 28px; font-size: 11pt; }
    .ttd-box { width: 45%; text-align: center; line-height: 1.5; }
    .ttd-space { height: 70px; }
    .ttd-nama { font-weight: bold; text-decoration: underline; }
  </style>
</head>
<body>
<div class="page">
  <div class="kop-wrapper">
    <img src="${baseUrl}/storage/logo.png" class="kop-logo" onerror="this.style.display='none'">
    <div class="kop-text">
      <div class="prov">PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</div>
      <div class="dinas">DINAS PENDIDIKAN</div>
      <div class="sekolah">SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</div>
      <div class="bidang">BIDANG KEAHLIAN : 1. PENGEMBANGAN PERANGKAT LUNAK DAN GIM <br> 2. SENI DAN INDUSTRI KREATIF</div>
      <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
      <div class="kontak">E-mail : smkn71jakarta@gmail.com &nbsp;&nbsp; Website : https://smkn71jakarta.sch.id</div>
    </div>
  </div>
  <div class="kodepos-row">Kode Pos : 13910</div>
  <hr class="garis-tebal"><hr class="garis-tipis">

  <div class="judul-surat">
    <div class="judul-perihal">${item.perihal || 'Surat Informasi'}</div>
    <div class="judul-nomor">Nomor Surat : ${item.nomor_surat}</div>
  </div>

  <div class="meta-surat">
    <div class="meta-kiri">${item.penyelenggara || '-'}</div>
    <div class="meta-kanan">${tglSurat}</div>
  </div>

  <div class="isi">${item.isi_informasi || item.isi_pengumuman || '-'}</div>

  ${item.tanggal_acara ? `
  <div class="detail">
    <table style="border: none;">
      <tr><td style="width:90px">Hari/Tanggal</td><td style="width:10px">:</td><td>${hariAcara}, ${tglAcara}</td>
      <tr><td>Tempat</td><td>:</td><td>${item.tempat || '-'}</td>
    </table>
  </div>
  ` : ''}

  <div class="penutup">
    Sehubungan dengan hal tersebut, kami mengharapkan kehadiran dan partisipasi aktif dari
    seluruh warga sekolah. Demikian surat informasi ini disampaikan. Atas perhatiannya kami ucapkan terima kasih.
  </div>

  <div class="ttd-row">
    <div class="ttd-box">
      <div>Mengetahui,</div>
      <div>Kepala SMK Negeri 71 Jakarta</div>
      <div class="ttd-space"></div>
      <div class="ttd-nama">Drs. Lambas Pakpahan, MM</div>
      <div>NIP. 12345678901</div>
    </div>
    <div class="ttd-box">
      <div>${hariTtd}, ${tglSurat}</div>
      <div>${jabatanPenandatangan}</div>
      <div class="ttd-space"></div>
      <div class="ttd-nama">${namaPenandatangan}</div>
      <div>NIP. ${nipPenandatangan}</div>
    </div>
  </div>
</div>
</body>
</html>`
}

const generateSuratUndanganHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const tglAcara = item.tanggal_acara ? formatTanggalIndonesia(item.tanggal_acara) : '-'
  const hariAcara = item.tanggal_acara ? formatHari(item.tanggal_acara) : '-'
  const hariTtd = formatHari(item.tanggal_dibuat)
  const { nama: namaPenandatangan, jabatan: jabatanPenandatangan, nip: nipPenandatangan } = parsePenandatangan(item.penandatangan)

  return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Undangan - ${item.nomor_surat}</title>
  <style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: "Times New Roman", Times, serif; font-size: 12pt; background: #fff; color: #000; }
    .page { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 1.5cm 2cm 2cm 2cm; background: white; }
    .kop-wrapper { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 6px; }
    .kop-logo { width: 80px; height: 80px; flex-shrink: 0; object-fit: contain; }
    .kop-text { flex: 1; text-align: center; }
    .kop-text .prov { font-size: 11pt; font-weight: normal; }
    .kop-text .dinas { font-size: 11pt; font-weight: normal; }
    .kop-text .sekolah { font-size: 15pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
    .kop-text .bidang { font-size: 10pt; margin-top: 2px; }
    .kop-text .alamat { font-size: 9.5pt; margin-top: 2px; }
    .kop-text .kontak { font-size: 9pt; margin-top: 1px; }
    .kodepos-row { display: flex; justify-content: flex-end; font-size: 9pt; margin-bottom: 3px; }
    .garis-tebal { border: none; border-top: 4px solid #000; margin: 0; }
    .garis-tipis { border: none; border-top: 1.5px solid #000; margin: 2px 0 0 0; }
    .meta-surat { display: flex; justify-content: space-between; margin-top: 16px; font-size: 11pt; }
    .meta-kiri table { border-collapse: collapse; }
    .meta-kiri td { padding: 1px 0; vertical-align: top; }
    .meta-kiri td:first-child { width: 130px; }
    .meta-kiri td:nth-child(2) { padding-right: 6px; }
    .meta-kanan { text-align: right; font-size: 11pt; }
    .kepada-wrapper { display: flex; justify-content: flex-end; margin-top: 14px; font-size: 11pt; }
    .kepada-box { text-align: left; min-width: 220px; }
    .kepada-box p { margin: 0; line-height: 1.6; }
    .isi { margin-top: 20px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; }
    .detail { margin-top: 12px; margin-left: 2cm; font-size: 11pt; }
    .detail table { border-collapse: collapse; }
    .detail td { padding: 2px 10px 2px 0; vertical-align: top; }
    .detail td:first-child { width: 90px; }
    .penutup { margin-top: 12px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; }
    .ttd-row { display: flex; justify-content: space-between; margin-top: 28px; font-size: 11pt; }
    .ttd-box { width: 45%; text-align: center; line-height: 1.5; }
    .ttd-space { height: 70px; }
    .ttd-nama { font-weight: bold; text-decoration: underline; }
  </style>
</head>
<body>
  <div class="page">
    <div class="kop-wrapper">
      <img src="${baseUrl}/storage/logo.png" class="kop-logo" alt="Logo" onerror="this.style.display='none'">
      <div class="kop-text">
        <div class="prov">PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</div>
        <div class="dinas">DINAS PENDIDIKAN</div>
        <div class="sekolah">SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</div>
        <div class="bidang">BIDANG KEAHLIAN : 1. PENGEMBANGAN PERANGKAT LUNAK DAN GIM <br> 2. SENI DAN INDUSTRI KREATIF</div>
        <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
        <div class="kontak">E-mail : smkn71jakarta@gmail.com &nbsp;&nbsp; Website : https://smkn71jakarta.sch.id</div>
      </div>
    </div>
    <div class="kodepos-row">Kode Pos : 13910</div>
    <hr class="garis-tebal"><hr class="garis-tipis">

    <div class="meta-surat">
      <div class="meta-kiri">
        <table>
          <tr><td>Penyelenggara</td><td>:</td><td>${item.penyelenggara || '-'}</td>
          <tr><td>Sifat Surat</td><td>:</td><td>Penting</td>
          <tr><td>Nomor Surat</td><td>:</td><td>${item.nomor_surat || '-'}</td>
          <tr><td>Perihal</td><td>:</td><td>${item.perihal || item.nama_acara || '-'}</td>
        </table>
      </div>
      <div class="meta-kanan">${tglSurat}</div>
    </div>

    <div class="kepada-wrapper">
      <div class="kepada-box">
        <p>Kepada</p>
        <p>Yth. ${item.penerima || 'Bapak/Ibu Orang Tua/Wali'}</p>
        <p>Peserta Didik</p>
        <p>di Tempat</p>
      </div>
    </div>

    <div class="isi">
      Sehubungan dengan ${item.perihal || 'kegiatan yang akan dilaksanakan'}, Kepala Sekolah Menengah Kejuruan (SMK) Negeri 71 Jakarta mengundang Bapak/Ibu untuk mengikuti kegiatan yang akan dilaksanakan pada:
    </div>

    <div class="detail">
      <table>
        <tr><td>Hari/Tanggal</td><td>:</td><td>${hariAcara}, ${tglAcara}</td>
        <tr><td>Pukul</td><td>:</td><td>${item.waktu || '08.00'} WIB</td>
        <tr><td>Tempat</td><td>:</td><td>${item.tempat || 'Aula SMK Negeri 71 Jakarta'}</td>
        <tr><td>Agenda</td><td>:</td><td>${item.agenda || item.perihal || '-'}</td>
      </table>
    </div>

    <div class="penutup">
      Demikian surat undangan ini disampaikan. Diharapkan untuk hadir tepat waktu. Atas perhatiannya kami ucapkan terima kasih.
    </div>

    <div class="ttd-row">
      <div class="ttd-box">
        <div>Mengetahui,</div>
        <div>Kepala SMK Negeri 71 Jakarta</div>
        <div class="ttd-space"></div>
        <div class="ttd-nama">Drs. Lambas Pakpahan, MM</div>
        <div>NIP. 12345678901</div>
      </div>
      <div class="ttd-box">
        <div>${hariTtd}, ${tglSurat}</div>
        <div>${jabatanPenandatangan}</div>
        <div class="ttd-space"></div>
        <div class="ttd-nama">${namaPenandatangan}</div>
        <div>NIP. ${nipPenandatangan}</div>
      </div>
    </div>
  </div>
</body>
</html>`
}

const generateSuratPengumumanHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const tglAcara = item.tanggal_acara ? formatTanggalIndonesia(item.tanggal_acara) : '-'
  const hariAcara = item.tanggal_acara ? formatHari(item.tanggal_acara) : '-'
  const hariTtd = formatHari(item.tanggal_dibuat)
  const { nama: namaPenandatangan, jabatan: jabatanPenandatangan, nip: nipPenandatangan } = parsePenandatangan(item.penandatangan)
  const isiPengumuman = item.isi_pengumuman || item.isi_informasi || '-'

  return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Pengumuman - ${item.nomor_surat}</title>
  <style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: "Times New Roman", Times, serif; font-size: 12pt; background: #fff; color: #000; }
    .page { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 1.5cm 2cm 2cm 2cm; background: white; }
    .kop-wrapper { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 6px; }
    .kop-logo { width: 80px; height: 80px; flex-shrink: 0; object-fit: contain; }
    .kop-text { flex: 1; text-align: center; }
    .kop-text .prov { font-size: 11pt; }
    .kop-text .dinas { font-size: 11pt; }
    .kop-text .sekolah { font-size: 15pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
    .kop-text .bidang { font-size: 10pt; margin-top: 2px; }
    .kop-text .alamat { font-size: 9.5pt; margin-top: 2px; }
    .kop-text .kontak { font-size: 9pt; margin-top: 1px; }
    .kodepos-row { display: flex; justify-content: flex-end; font-size: 9pt; margin-bottom: 3px; }
    .garis-tebal { border: none; border-top: 4px solid #000; margin: 0; }
    .garis-tipis { border: none; border-top: 1.5px solid #000; margin: 2px 0 0 0; }
    .judul-pengumuman { text-align: center; margin-top: 20px; margin-bottom: 20px; }
    .judul-pengumuman h2 { font-size: 16pt; font-weight: bold; text-transform: uppercase; }
    .meta-surat { display: flex; justify-content: space-between; margin-top: 16px; font-size: 11pt; }
    .kepada-wrapper { display: flex; justify-content: flex-end; margin-top: 14px; font-size: 11pt; }
    .kepada-box { text-align: left; min-width: 220px; }
    .isi { margin-top: 20px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; }
    .detail { margin-top: 12px; margin-left: 2cm; font-size: 11pt; }
    .penutup { margin-top: 12px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; }
    .ttd-row { display: flex; justify-content: space-between; margin-top: 28px; font-size: 11pt; }
    .ttd-box { width: 45%; text-align: center; line-height: 1.5; }
    .ttd-space { height: 70px; }
    .ttd-nama { font-weight: bold; text-decoration: underline; }
  </style>
</head>
<body>
  <div class="page">
    <div class="kop-wrapper">
      <img src="${baseUrl}/storage/logo.png" class="kop-logo" alt="Logo" onerror="this.style.display='none'">
      <div class="kop-text">
        <div class="prov">PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</div>
        <div class="dinas">DINAS PENDIDIKAN</div>
        <div class="sekolah">SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</div>
        <div class="bidang">BIDANG KEAHLIAN : 1. PENGEMBANGAN PERANGKAT LUNAK DAN GIM <br> 2. SENI DAN INDUSTRI KREATIF</div>
        <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
        <div class="kontak">E-mail : smkn71jakarta@gmail.com &nbsp;&nbsp; Website : https://smkn71jakarta.sch.id</div>
      </div>
    </div>
    <div class="kodepos-row">Kode Pos : 13910</div>
    <hr class="garis-tebal"><hr class="garis-tipis">

    <div class="judul-pengumuman"><h2>PENGUMUMAN</h2></div>

    <div class="meta-surat">
      <div>Nomor Surat : ${item.nomor_surat || '-'}</div>
      <div>${tglSurat}</div>
    </div>

    <div class="kepada-wrapper">
      <div class="kepada-box">
        <p>Kepada Yth.</p>
        <p>${item.penerima || 'Seluruh warga sekolah'}</p>
        <p>di Tempat</p>
      </div>
    </div>

    <div class="isi">${isiPengumuman.replace(/\n/g, '<br>')}</div>

    ${item.tanggal_acara ? `
    <div class="detail">
      <table><td><td>Hari/Tanggal</td><td>:</td><td>${hariAcara}, ${tglAcara}</td></tr>
      <tr><td>Tempat</td><td>:</td><td>${item.tempat || '-'}</td></tr>
      </table>
    </div>
    ` : ''}

    <div class="penutup">${item.agenda || 'Demikian pengumuman ini disampaikan. Atas perhatiannya kami ucapkan terima kasih.'}</div>

    <div class="ttd-row">
      <div class="ttd-box">
        <div>Mengetahui,</div>
        <div>Kepala SMK Negeri 71 Jakarta</div>
        <div class="ttd-space"></div>
        <div class="ttd-nama">Drs. Lambas Pakpahan, MM</div>
        <div>NIP. 12345678901</div>
      </div>
      <div class="ttd-box">
        <div>${hariTtd}, ${tglSurat}</div>
        <div>${jabatanPenandatangan}</div>
        <div class="ttd-space"></div>
        <div class="ttd-nama">${namaPenandatangan}</div>
        <div>NIP. ${nipPenandatangan}</div>
      </div>
    </div>
  </div>
</body>
</html>`
}

const generateSuratMutasiHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const hariTtd = formatHari(item.tanggal_dibuat)
  const { nama: namaPenandatangan, jabatan: jabatanPenandatangan, nip: nipPenandatangan } = parsePenandatangan(item.penandatangan)

  return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Surat Keputusan Mutasi - SMKN 71 Jakarta</title>
  <style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: "Times New Roman", Times, serif; font-size: 12pt; background: #fff; color: #000; }
    .page { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 1.5cm 2cm 2cm 2cm; background: white; }
    .kop-wrapper { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 4px; }
    .kop-logo { width: 80px; height: 80px; flex-shrink: 0; object-fit: contain; }
    .kop-text { flex: 1; text-align: center; }
    .kop-text .prov { font-size: 11pt; }
    .kop-text .dinas { font-size: 11pt; }
    .kop-text .sekolah { font-size: 16pt; font-weight: bold; text-transform: uppercase; }
    .kop-text .alamat { font-size: 9.5pt; margin-top: 2px; }
    .kop-text .kontak { font-size: 9pt; margin-top: 1px; }
    .kodepos-row { display: flex; justify-content: flex-end; font-size: 9pt; margin-bottom: 3px; }
    .garis-tebal { border: none; border-top: 4px solid #000; }
    .garis-tipis { border: none; border-top: 1.5px solid #000; margin: 2px 0 0 0; }
    .judul-wrapper { text-align: center; margin-top: 22px; margin-bottom: 4px; }
    .judul-wrapper .judul-utama { font-size: 13pt; font-weight: bold; text-decoration: underline; }
    .judul-wrapper .judul-sub { font-size: 13pt; font-weight: bold; text-decoration: underline; }
    .judul-wrapper .nomor-surat { font-size: 11pt; margin-top: 4px; }
    .section { margin-top: 16px; font-size: 11pt; }
    .section-label { font-weight: bold; margin-bottom: 4px; }
    .section-items { margin-left: 1.2cm; }
    .section-items p { margin-bottom: 4px; line-height: 1.6; text-align: justify; }
    .menetapkan { margin-top: 16px; font-size: 11pt; }
    .menetapkan .label { font-weight: bold; }
    .identitas { margin-top: 6px; margin-left: 1.2cm; font-size: 11pt; }
    .paragraf { margin-top: 12px; font-size: 11pt; text-align: justify; line-height: 1.65; }
    .penutup { margin-top: 12px; font-size: 11pt; text-align: justify; line-height: 1.65; }
    .ttd-row { display: flex; justify-content: space-between; margin-top: 30px; font-size: 11pt; }
    .ttd-box { width: 45%; text-align: center; line-height: 1.5; }
    .ttd-space { height: 70px; }
    .ttd-nama { font-weight: bold; text-decoration: underline; }
  </style>
</head>
<body>
  <div class="page">
    <div class="kop-wrapper">
      <img src="${baseUrl}/storage/logo.png" class="kop-logo" alt="Logo" onerror="this.style.display='none'">
      <div class="kop-text">
        <div class="prov">PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</div>
        <div class="dinas">DINAS PENDIDIKAN</div>
        <div class="sekolah">SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</div>
        <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
        <div class="kontak">E-mail : smkn71jakarta@gmail.com &nbsp;&nbsp; Website : https://smkn71jakarta.sch.id</div>
      </div>
    </div>
    <div class="kodepos-row">Kode Pos : 13930</div>
    <hr class="garis-tebal"><hr class="garis-tipis">

    <div class="judul-wrapper">
      <div class="judul-utama">SURAT KEPUTUSAN</div>
      <div class="judul-sub">KEPALA SMK NEGERI 71 JAKARTA</div>
      <div class="nomor-surat">Nomor Surat : ${item.nomor_surat || '-'}</div>
    </div>

    <div class="section">
      <div class="section-label">Menimbang :</div>
      <div class="section-items">
        <p>a. Bahwa dalam rangka meningkatkan efektivitas dan pemerataan tenaga pendidik di lingkungan sekolah;</p>
        <p>b. Bahwa berdasarkan pertimbangan, perlu dilakukan mutasi tugas mengajar;</p>
      </div>
    </div>

    <div class="section">
      <div class="section-label">Mengingat :</div>
      <div class="section-items">
        <p>a. Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional;</p>
        <p>b. Peraturan pemerintah yang berlaku terkait tenaga pendidik;</p>
        <p>c. Ketentuan dan kebijakan yang berlaku di lingkungan sekolah;</p>
      </div>
    </div>

    <div class="section"><div class="section-label">dalam menetapkan bahwa:</div></div>

    <div class="menetapkan">
      <div class="label">Menetapkan :</div>
      <div class="identitas">
        <div>Nama : ${item.nama_pegawai || '-'}</div>
        <div style="margin-top: 4px;">NIP : ${item.nip_pegawai || '-'}</div>
      </div>
    </div>

    <div class="paragraf">
      Yang bersangkutan, sebelumnya mengampu mata pelajaran ${item.mapel_lama || '-'} di SMK Negeri 71 Jakarta,
      dipindahkan tugasnya menjadi guru mata pelajaran ${item.mapel_baru || '-'} di ${item.sekolah_tujuan || '-'}.
    </div>

    <div class="paragraf">
      Mutasi ini mulai berlaku terhitung sejak tanggal ${item.tmt ? formatTanggalIndonesia(item.tmt) : '-'}.
    </div>

    <div class="paragraf">
      Kepada yang bersangkutan agar melaksanakan tugas dengan penuh tanggung jawab dan menjaga profesionalisme sebagai tenaga pendidik.
    </div>

    <div class="penutup">Demikian surat keputusan ini dibuat untuk dilaksanakan dengan sebaik-baiknya.</div>

    <div class="ttd-row">
      <div class="ttd-box">
        <div>Mengetahui,</div>
        <div>Kepala SMK Negeri 71 Jakarta</div>
        <div class="ttd-space"></div>
        <div class="ttd-nama">Drs. Lambas Pakpahan, MM</div>
        <div>NIP. 12345678901</div>
      </div>
      <div class="ttd-box">
        <div>${hariTtd}, ${tglSurat}</div>
        <div>${jabatanPenandatangan}</div>
        <div class="ttd-space"></div>
        <div class="ttd-nama">${namaPenandatangan}</div>
        <div>NIP. ${nipPenandatangan}</div>
      </div>
    </div>
  </div>
</body>
</html>`
}

const generateSuratDefaultHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const hariTtd = formatHari(item.tanggal_dibuat)
  const { nama: namaPenandatangan, jabatan: jabatanPenandatangan, nip: nipPenandatangan } = parsePenandatangan(item.penandatangan)

  return `<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Surat - ${item.nomor_surat || ''}</title>
<style>
  @page { size: A4; margin: 2cm; }
  body { font-family: 'Times New Roman', serif; font-size: 12pt; line-height: 1.5; }
  .kop { text-align: center; margin-bottom: 20px; }
  .kop h1 { font-size: 14pt; text-transform: uppercase; }
  .garis-tebal { border-top: 3px solid #000; margin: 5px 0 2px; }
  .garis-tipis { border-top: 1px solid #000; margin: 0 0 10px; }
  .isi { text-align: justify; margin: 20px 0; white-space: pre-wrap; }
  .ttd-row { display: flex; justify-content: space-between; margin-top: 60px; }
  .ttd-box { width: 45%; text-align: center; }
  .ttd-space { height: 70px; }
  .ttd-nama { font-weight: bold; text-decoration: underline; }
</style>
</head>
<body>
<div class="kop">
  <div>PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</div>
  <div>DINAS PENDIDIKAN</div>
  <h1>SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</h1>
  <div>Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
</div>
<div class="garis-tebal"></div><div class="garis-tipis"></div>
<div class="isi">
  <p><strong>Nomor:</strong> ${item.nomor_surat || '-'}</p>
  <p><strong>Perihal:</strong> ${item.perihal || '-'}</p>
  <p>${(item.isi_informasi || item.isi_pengumuman || item.agenda || '-').replace(/\n/g, '<br>')}</p>
</div>
<div class="ttd-row">
  <div class="ttd-box">
    <div>Mengetahui,</div>
    <div>Kepala SMK Negeri 71 Jakarta</div>
    <div class="ttd-space"></div>
    <div class="ttd-nama">Drs. Lambas Pakpahan, MM</div>
    <div>NIP. 12345678901</div>
  </div>
  <div class="ttd-box">
    <div>${hariTtd}, ${tglSurat}</div>
    <div>${jabatanPenandatangan}</div>
    <div class="ttd-space"></div>
    <div class="ttd-nama">${namaPenandatangan}</div>
    <div>NIP. ${nipPenandatangan}</div>
  </div>
</div>
</body>
</html>`
}

// Generate HTML berdasarkan kategori
const generateSuratHtml = (item) => {
  const kategoriNama = String(getKategoriName(item)).toLowerCase()
  if (kategoriNama.includes('informasi')) return generateSuratInformasiHtml(item)
  if (kategoriNama.includes('pengumuman')) return generateSuratPengumumanHtml(item)
  if (kategoriNama.includes('undangan')) return generateSuratUndanganHtml(item)
  if (kategoriNama.includes('mutasi')) return generateSuratMutasiHtml(item)
  return generateSuratDefaultHtml(item)
}

// View surat
const viewSurat = (item) => {
  currentItem.value = item
  previewHtml.value = ''
  previewUrl.value = ''
  
  if (item.jenis === 'masuk') {
    if (item.file) {
      const baseUrl = config.public.apiBase.replace('/api', '')
      previewUrl.value = `${baseUrl}/storage/${item.file}`
    }
  } else {
    previewHtml.value = generateSuratHtml(item)
  }
  showPreview.value = true
}

const closePreview = () => {
  showPreview.value = false
  currentItem.value = null
  previewHtml.value = ''
  previewUrl.value = ''
}

const printRow = (item) => {
  if (!isApproved(item)) {
    alert('Hanya surat yang sudah disetujui yang dapat dicetak.')
    return
  }
  
  if (item.jenis === 'masuk' && item.file) {
    const baseUrl = config.public.apiBase.replace('/api', '')
    const fileUrl = `${baseUrl}/storage/${item.file}`
    window.open(fileUrl, '_blank')
    return
  }
  
  const printWindow = window.open('', '_blank', 'width=1100,height=800')
  if (printWindow) {
    printWindow.document.write(generateSuratHtml(item))
    printWindow.document.close()
    printWindow.focus()
    setTimeout(() => printWindow.print(), 500)
  } else {
    alert('Popup diblokir browser. Izinkan popup untuk mencetak.')
  }
}

const printCurrent = () => {
  if (currentItem.value && isApproved(currentItem.value)) {
    printRow(currentItem.value)
    closePreview()
  }
}

// Print laporan
const printReport = () => {
  const bulanNama = monthOptions.find(m => m.value === selectedMonth.value)?.label || selectedMonth.value
  const rowsHtml = approvedRows.value.map((item, idx) => `
    <tr>
      <td style="border:1px solid #000;padding:8px">${idx + 1}</td>
      <td style="border:1px solid #000;padding:8px">${item.perihal || '-'}</td>
      <td style="border:1px solid #000;padding:8px">${item.nomor_surat || '-'}</td>
      <td style="border:1px solid #000;padding:8px">${getKategoriName(item)}</td>
      <td style="border:1px solid #000;padding:8px">${item.jenis === 'keluar' ? 'Surat Keluar' : 'Surat Masuk'}</td>
      <td style="border:1px solid #000;padding:8px">${getStatusLabel(item.status)}</td>
      <td style="border:1px solid #000;padding:8px">${formatTanggal(item.tanggal_dibuat)}</td>
    </tr>
  `).join('')

  const html = `<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Laporan Surat</title>
<style>
  @page { size: A4; margin: 2cm; }
  body { font-family: 'Times New Roman', serif; font-size: 12pt; }
  h3 { text-align: center; }
  table { width: 100%; border-collapse: collapse; margin-top: 20px; }
  th, td { border: 1px solid #000; padding: 8px; text-align: left; }
  th { background: #f0f0f0; }
</style>
</head>
<body>
<h3>LAPORAN SURAT MENYURAT</h3>
<p style="text-align:center">Periode: ${bulanNama} ${selectedYear.value}</p>
<p>✓ Total Disetujui: ${totalDiterima.value}</p>
<p>✗ Total Ditolak: ${totalTidakDiterima.value}</p>
<p>⟳ Total Diproses: ${totalDiproses.value}</p>
<h4>Detail Surat Disetujui:</h4>
<table><thead><tr><th>No</th><th>Perihal</th><th>Nomor</th><th>Kategori</th><th>Jenis</th><th>Status</th><th>Tanggal</th></tr></thead><tbody>${rowsHtml}</tbody></table>
<div style="margin-top:50px;text-align:right">
  <p>Jakarta, ${formatTanggalIndonesia(new Date().toISOString())}</p>
  <p>Kepala SMK Negeri 71 Jakarta,</p>
  <div style="margin-top:40px"></div>
  <p><strong>Drs. Lambas Pakpahan, MM</strong></p>
  <p>NIP. 12345678901</p>
</div>
</body>
</html>`

  const printWindow = window.open('', '_blank', 'width=1100,height=800')
  if (printWindow) {
    printWindow.document.write(html)
    printWindow.document.close()
    printWindow.focus()
    setTimeout(() => printWindow.print(), 500)
  } else {
    alert('Popup diblokir browser.')
  }
}

const exportPdf = () => printReport()
const exportExcel = () => {
  if (!approvedRows.value.length) {
    alert('Tidak ada data untuk diekspor.')
    return
  }
  const headers = ['No', 'Perihal', 'Nomor Surat', 'Kategori', 'Jenis', 'Status', 'Tanggal']
  const rows = approvedRows.value.map((item, idx) => [
    idx + 1, item.perihal || '-', item.nomor_surat || '-', getKategoriName(item),
    item.jenis === 'keluar' ? 'Surat Keluar' : 'Surat Masuk', getStatusLabel(item.status), formatTanggal(item.tanggal_dibuat)
  ])
  const csv = [headers, ...rows].map(row => row.map(cell => `"${String(cell).replace(/"/g, '""')}"`).join(',')).join('\n')
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv' })
  const link = document.createElement('a')
  link.href = URL.createObjectURL(blob)
  link.download = `laporan-${selectedYear.value}-${selectedMonth.value}.csv`
  link.click()
  URL.revokeObjectURL(link.href)
}

const previewTitle = computed(() => currentItem.value ? (currentItem.value.jenis === 'masuk' ? 'Preview Surat Masuk' : 'Preview Surat Keluar') : 'Preview')
const previewSubtitle = computed(() => currentItem.value ? (currentItem.value.jenis === 'masuk' ? 'Preview file surat masuk' : 'Preview surat keluar') : '')
</script>

<style scoped>
.laporan-page { display: flex; flex-direction: column; gap: 18px; }
.page-head-card { border-radius: 16px; background: #ffffff; border: 1px solid #e2e8f0; padding: 20px 24px; }
.page-title { font-size: 18px; font-weight: 700; color: #0f172a; margin: 0; }
.page-subtitle { margin-top: 6px; font-size: 12px; color: #64748b; }
.summary-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
.summary-card { background: #ffffff; border: 1px solid #f7d4b5; border-radius: 16px; padding: 18px 16px; }
.summary-label { display: block; font-size: 12px; color: #64748b; margin-bottom: 10px; }
.summary-value { display: block; font-size: 34px; font-weight: 700; color: #0f172a; }
.summary-foot { display: block; margin-top: 8px; font-size: 11px; color: #94a3b8; }
.report-card { border-radius: 16px; background: #ffffff; overflow: hidden; border: 1px solid #e2e8f0; }
.report-card-header { padding: 22px 24px; border-bottom: 1px solid #f5e7cd; }
.report-card-title h2 { margin: 0; font-size: 16px; font-weight: 700; color: #0f172a; }
.report-toolbar { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; margin-top: 16px; }
.filter-row { display: grid; grid-template-columns: 100px 140px 100px; gap: 10px; align-items: end; }
.action-row { display: flex; gap: 10px; }
.field-label { display: block; margin-bottom: 6px; font-size: 11px; color: #334155; }
.field-input { width: 100%; height: 36px; border-radius: 10px; border: 1px solid #cbd5e1; background: #f8fafc; padding: 0 12px; font-size: 12px; }
.reset-btn { width: 100%; height: 36px; border-radius: 10px; background: #f59e0b; color: #0f172a; font-size: 12px; font-weight: 700; border: none; cursor: pointer; }
.action-btn { height: 36px; border-radius: 8px; padding: 0 16px; font-size: 12px; font-weight: 600; color: white; border: none; cursor: pointer; }
.action-btn--blue { background: #2563eb; }
.action-btn--red { background: #dc2626; }
.action-btn--green { background: #16a34a; }
.table-wrap { overflow-x: auto; }
.report-table { width: 100%; min-width: 900px; border-collapse: collapse; }
.report-table th, .report-table td { padding: 12px 14px; border-bottom: 1px solid #f2e7da; font-size: 12px; text-align: left; }
.report-table th { background: #fff7ed; color: #475569; font-weight: 700; }
.row-actions { display: flex; gap: 8px; }
.row-btn { min-width: 72px; height: 32px; border-radius: 8px; border: none; padding: 0 12px; font-size: 11px; font-weight: 700; color: white; cursor: pointer; }
.row-btn--blue { background: #3559b7; }
.row-btn--orange { background: #42506c; }
.row-btn--disabled { cursor: not-allowed; opacity: 0.5; }
.status-pill { display: inline-flex; align-items: center; justify-content: center; min-width: 92px; border-radius: 6px; padding: 4px 8px; font-size: 10px; font-weight: 600; }
.status-approved { background: rgba(34,197,94,0.18); color: #166534; }
.status-waiting { background: rgba(245,158,11,0.18); color: #92400e; }
.status-rejected { background: rgba(239,68,68,0.18); color: #991b1b; }
.status-pending { background: rgba(148,163,184,0.18); color: #475569; }
.empty-state { text-align: center; padding: 16px 0; color: #64748b; }
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 20px; }
.preview-card { width: 860px; max-width: 95%; max-height: 90vh; background: white; border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; }
.preview-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid #e5e7eb; background: #f8fafc; }
.preview-header h3 { margin: 0; font-size: 16px; }
.modal-close { border: none; background: transparent; font-size: 24px; cursor: pointer; }
.preview-body { flex: 1; overflow-y: auto; padding: 20px; }
.preview-frame { width: 100%; min-height: 500px; border: 1px solid #e5e7eb; border-radius: 8px; }
.preview-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 20px; border-top: 1px solid #e5e7eb; }
.btn-primary { background: #2563eb; color: white; border: none; padding: 8px 20px; border-radius: 8px; cursor: pointer; }
.btn-secondary { background: #9ca3af; color: white; border: none; padding: 8px 20px; border-radius: 8px; cursor: pointer; }
.text-center { text-align: center; }
@media (max-width: 900px) {
  .summary-grid, .filter-row { grid-template-columns: 1fr; }
}
</style>
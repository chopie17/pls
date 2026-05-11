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

          <!-- Preview - LANGSUNG TAMPIL -->
          <div class="border-t border-slate-100">
            <!-- Surat Masuk: file PDF -->
            <div v-if="item.file && item.jenis === 'masuk'" class="relative" @click.stop>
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
            <!-- Surat Keluar: generate HTML langsung -->
            <div v-else-if="item.jenis === 'keluar'" class="relative bg-slate-100 h-48 overflow-hidden" @click.stop>
              <iframe 
                :srcdoc="generateSuratHtml(item)" 
                class="w-full h-full bg-white border-0"
                frameborder="0"
                sandbox="allow-same-origin allow-scripts allow-popups"
              ></iframe>
              <div class="absolute bottom-2 right-2">
                <button 
                  @click="bukaSurat(item)"
                  class="bg-black/50 hover:bg-black/70 text-white text-[9px] px-2 py-1 rounded transition"
                >
                  🔍 Preview
                </button>
              </div>
            </div>
            <div v-else class="h-32 bg-slate-100 flex items-center justify-center">
              <span class="text-xs text-slate-400">📄 Tidak ada preview</span>
            </div>
          </div>
        </div>

        <div v-if="suratList.length === 0" class="col-span-full">
          <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-8 text-center">
            <span class="text-4xl mb-2 block">📭</span>
            <p class="text-slate-400 text-sm">Belum ada surat yang diterima</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Preview -->
    <div v-if="showModal" class="modal-overlay" @click.self="closePreview">
      <div class="preview-card">
        <div class="preview-header">
          <h3>Preview Surat</h3>
          <button @click="closePreview" class="modal-close">×</button>
        </div>
        <div class="preview-body" v-html="generateSuratHtml(selectedSurat)"></div>
        <div class="preview-footer">
          <button @click="printSuratKeluar(selectedSurat)" class="btn-primary">🖨️ Print</button>
          <button @click="closePreview" class="btn-secondary">Tutup</button>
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

// ==================== FORMAT TANGGAL ====================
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

// ==================== GENERATE HTML SURAT INFORMASI ====================
const generateSuratInformasiHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const tglAcara = item.tanggal_acara ? formatTanggalIndonesia(item.tanggal_acara) : '-'
  const hariAcara = item.tanggal_acara ? formatHari(item.tanggal_acara) : '-'
  
  const penandatanganText = item.penandatangan || 'Kepala Sekolah'
  const bagianPenandatangan = penandatanganText.split(' - ')
  const namaPenandatangan = bagianPenandatangan[0] || penandatanganText
  const jabatanPenandatangan = bagianPenandatangan[1] || 'Kepala Sekolah'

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
    .meta-kiri td:first-child { width: 130px; }
    .isi { margin-top: 20px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; }
    .detail { margin-top: 12px; margin-left: 2cm; font-size: 11pt; }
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
    <div class="meta-kiri">
      <table style="border: none;">
        <tr><td style="width:130px">Penyelenggara</td><td style="width:6px">:</td><td>${item.penyelenggara || '-'}</td>
        <tr><td style="width:130px">Pengirim</td><td style="width:6px">:</td><td>${item.penyelenggara || '-'}</td>
      </table>
    </div>
    <div class="meta-kanan">${tglSurat}</div>
  </div>

  <div class="isi">${item.isi_informasi || item.isi_pengumuman || '-'}</div>

  ${item.tanggal_acara ? `
  <div class="detail">
    <table style="border: none;">
      <tr><td style="width:90px">Hari/Tanggal</td><td style="width:10px">:</td><td>${hariAcara}, ${tglAcara}</td>
      <tr><td style="width:90px">Tempat</td><td style="width:10px">:</td><td>${item.tempat || '-'}</td>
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
      <div>${formatHari(item.tanggal_dibuat)}, ${tglSurat}</div>
      <div>${jabatanPenandatangan}</div>
      <div class="ttd-space"></div>
      <div class="ttd-nama">${namaPenandatangan}</div>
      <div>NIP. -</div>
    </div>
  </div>
</div>
</body>
</html>`
}

// ==================== GENERATE HTML SURAT UNDANGAN ====================
const generateSuratUndanganHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const tglAcara = item.tanggal_acara ? formatTanggalIndonesia(item.tanggal_acara) : '-'
  const hariAcara = item.tanggal_acara ? formatHari(item.tanggal_acara) : '-'
  const hariTtd = formatHari(item.tanggal_dibuat)

  const penandatanganText = item.penandatangan || 'Kepala Sekolah'
  const bagianPenandatangan = penandatanganText.split(' - ')
  const namaPenandatangan = bagianPenandatangan[0] || penandatanganText
  const jabatanPenandatangan = bagianPenandatangan[1] || 'Kepala Sekolah'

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
    .meta-surat { display: flex; justify-content: space-between; margin-top: 16px; margin-bottom: 0; font-size: 11pt; }
    .meta-kiri td:first-child { width: 130px; }
    .kepada-wrapper { display: flex; justify-content: flex-end; margin-top: 14px; font-size: 11pt; }
    .kepada-box { text-align: left; min-width: 220px; }
    .isi { margin-top: 20px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; }
    .detail { margin-top: 12px; margin-left: 2cm; font-size: 11pt; }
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

  <div class="meta-surat">
    <div class="meta-kiri">
      <table style="border: none;">
        <tr><td style="width:130px">Penyelenggara</td><td style="width:6px">:</td><td>${item.penyelenggara || '-'}</td>
        </td>
       </table>
    </div>
    <div class="meta-kanan">${tglSurat}</div>
  </div>

  <div class="kepada-wrapper">
    <div class="kepada-box">
      <p>Kepada</p>
      <p>Yth. ${item.penerima || 'Bapak/Ibu Orang Tua/Wali'}</p>
      <p>di Tempat</p>
    </div>
  </div>

  <div class="isi">
    Sehubungan dengan ${item.perihal || 'kegiatan yang akan dilaksanakan'}, Kepala Sekolah Menengah Kejuruan (SMK) Negeri 71 Jakarta mengundang Bapak/Ibu untuk mengikuti kegiatan yang akan dilaksanakan pada:
  </div>

  <div class="detail">
    <table style="border: none;">
      <tr><td style="width:90px">Hari/Tanggal</td><td style="width:10px">:</td><td>${hariAcara}, ${tglAcara}</td>
      <tr><td style="width:90px">Tempat</td><td style="width:10px">:</td><td>${item.tempat || '-'}</td>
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
      <div>NIP. -</div>
    </div>
  </div>
</div>
</body>
</html>`
}

// ==================== GENERATE HTML SURAT PENGUMUMAN ====================
const generateSuratPengumumanHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const hariTtd = formatHari(item.tanggal_dibuat)

  const penandatanganText = item.penandatangan || 'Kepala Sekolah'
  const bagianPenandatangan = penandatanganText.split(' - ')
  const namaPenandatangan = bagianPenandatangan[0] || penandatanganText
  const jabatanPenandatangan = bagianPenandatangan[1] || 'Kepala Sekolah'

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
    .kop-text .prov { font-size: 11pt; font-weight: normal; }
    .kop-text .dinas { font-size: 11pt; font-weight: normal; }
    .kop-text .sekolah { font-size: 15pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
    .kop-text .bidang { font-size: 10pt; margin-top: 2px; }
    .kop-text .alamat { font-size: 9.5pt; margin-top: 2px; }
    .kop-text .kontak { font-size: 9pt; margin-top: 1px; }
    .kodepos-row { display: flex; justify-content: flex-end; font-size: 9pt; margin-bottom: 3px; }
    .garis-tebal { border: none; border-top: 4px solid #000; margin: 0; }
    .garis-tipis { border: none; border-top: 1.5px solid #000; margin: 2px 0 0 0; }
    .judul-pengumuman { text-align: center; margin: 20px 0; }
    .judul-pengumuman h2 { font-size: 16pt; font-weight: bold; text-transform: uppercase; }
    .meta-surat { display: flex; justify-content: space-between; margin-top: 16px; font-size: 11pt; }
    .meta-kiri td:first-child { width: 130px; }
    .kepada-wrapper { display: flex; justify-content: flex-end; margin-top: 14px; font-size: 11pt; }
    .kepada-box { text-align: left; min-width: 220px; }
    .isi { margin-top: 20px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; line-height: 1.65; white-space: pre-wrap; }
    .penutup { margin-top: 12px; text-align: justify; text-indent: 1.5cm; font-size: 11pt; }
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

  <div class="judul-pengumuman">
    <h2>PENGUMUMAN</h2>
  </div>

  <div class="meta-surat">
    <div class="meta-kiri">
      <table style="border: none;">
        <tr><td style="width:130px">Nomor Surat</td><td style="width:6px">:</td><td>${item.nomor_surat || '-'}</td>
      </table>
    </div>
    <div class="meta-kanan">${tglSurat}</div>
  </div>

  <div class="kepada-wrapper">
    <div class="kepada-box">
      <p>Kepada Yth.</p>
      <p>${item.penerima || 'Seluruh warga sekolah'}</p>
      <p>di Tempat</p>
    </div>
  </div>

  <div class="isi">${isiPengumuman.replace(/\n/g, '<br>')}</div>

  <div class="penutup">
    Demikian pengumuman ini disampaikan. Atas perhatiannya kami ucapkan terima kasih.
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
      <div>NIP. -</div>
    </div>
  </div>
</div>
</body>
</html>`
}

// ==================== GENERATE HTML SURAT MUTASI ====================
const generateSuratMutasiHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const hariTtd = formatHari(item.tanggal_dibuat)

  const penandatanganText = item.penandatangan || 'Kepala Sekolah'
  const bagianPenandatangan = penandatanganText.split(' - ')
  const namaPenandatangan = bagianPenandatangan[0] || penandatanganText
  const jabatanPenandatangan = bagianPenandatangan[1] || 'Kepala Sekolah'

  return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Surat Mutasi - ${item.nomor_surat}</title>
  <style>
    @page { size: A4; margin: 2cm; }
    body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; }
    .kop { text-align: center; margin-bottom: 20px; }
    .garis-tebal { border-top: 3px solid #000; margin: 5px 0 2px 0; }
    .garis-tipis { border-top: 1px solid #000; margin: 0 0 10px 0; }
    .judul { text-align: center; font-weight: bold; text-decoration: underline; margin: 20px 0; }
    .detail-mutasi { margin-top: 20px; }
    .detail-mutasi td { padding: 6px 0; }
    .detail-mutasi td:first-child { width: 200px; font-weight: bold; }
    .isi { text-align: justify; margin-top: 20px; }
    .ttd-row { display: flex; justify-content: space-between; margin-top: 40px; }
    .ttd-box { width: 45%; text-align: center; }
    .ttd-space { height: 70px; }
    .ttd-nama { font-weight: bold; text-decoration: underline; }
  </style>
</head>
<body>
<div class="kop">
  <h1>SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</h1>
  <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
</div>
<div class="garis-tebal"></div>
<div class="garis-tipis"></div>
<div class="judul">SURAT MUTASI PEGAWAI</div>
<div class="detail-mutasi">
  <table>
    <tr><td style="width:200px">Perihal</td><td>: ${item.perihal || '-'}</td></tr>
    <tr><td>Nama Pegawai</td><td>: ${item.nama_pegawai || '-'}</td></tr>
    <tr><td>NIP</td><td>: ${item.nip_pegawai || '-'}</td></tr>
    <tr><td>Mapel Lama</td><td>: ${item.mapel_lama || '-'}</td></tr>
    <tr><td>Mapel Baru</td><td>: ${item.mapel_baru || '-'}</td></tr>
    <tr><td>Sekolah Tujuan</td><td>: ${item.sekolah_tujuan || '-'}</td></tr>
    <tr><td>Alamat Sekolah</td><td>: ${item.alamat_sekolah_tujuan || '-'}</td></tr>
    <tr><td>Nomor SK</td><td>: ${item.nomor_sk || '-'}</td></tr>
    <tr><td>TMT</td><td>: ${item.tmt ? formatTanggalIndonesia(item.tmt) : '-'}</td></tr>
  </table>
</div>
<div class="isi"><strong>Alasan Mutasi:</strong> ${item.isi_pengumuman || '-'}</div>
<div class="ttd-row">
  <div class="ttd-box"><div>Mengetahui,</div><div>Kepala SMK Negeri 71 Jakarta</div><div class="ttd-space"></div><div class="ttd-nama">Drs. Lambas Pakpahan, MM</div><div>NIP. 12345678901</div></div>
  <div class="ttd-box"><div>${hariTtd}, ${tglSurat}</div><div>${jabatanPenandatangan}</div><div class="ttd-space"></div><div class="ttd-nama">${namaPenandatangan}</div><div>NIP. -</div></div>
</div>
</body>
</html>`
}

// ==================== GENERATE HTML SURAT DEFAULT ====================
const generateSuratDefaultHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)

  return `<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Surat - ${item.nomor_surat}</title>
<style>
  @page { size: A4; margin: 2cm; }
  body { font-family: 'Times New Roman', serif; font-size: 12pt; line-height: 1.5; }
  .kop { text-align: center; margin-bottom: 20px; }
  .garis-tebal { border-top: 3px solid #000; margin: 5px 0 2px 0; }
  .garis-tipis { border-top: 1px solid #000; margin: 0 0 10px 0; }
  .isi { text-align: justify; margin: 20px 0; white-space: pre-wrap; }
</style>
</head>
<body>
<div class="kop">
  <h1>SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</h1>
  <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
</div>
<div class="garis-tebal"></div>
<div class="garis-tipis"></div>
<div class="isi">
  <p>Nomor: ${item.nomor_surat}</p>
  <p>Perihal: ${item.perihal}</p>
  <p>Isi: ${item.isi_informasi || item.isi_pengumuman || item.agenda || '-'}</p>
</div>
<div class="footer">Jakarta, ${tglSurat}<br>${item.penandatangan || 'Kepala Sekolah'}</div>
</body>
</html>`
}

const generateSuratHtml = (item) => {
  const kategoriNama = item.kategori?.nama?.toLowerCase() || ''
  
  if (kategoriNama.includes('informasi')) {
    return generateSuratInformasiHtml(item)
  } else if (kategoriNama.includes('undangan')) {
    return generateSuratUndanganHtml(item)
  } else if (kategoriNama.includes('pengumuman')) {
    return generateSuratPengumumanHtml(item)
  } else if (kategoriNama.includes('mutasi')) {
    return generateSuratMutasiHtml(item)
  } else {
    return generateSuratDefaultHtml(item)
  }
}

const printSuratKeluar = (item) => {
  const printWindow = window.open('', '_blank', 'width=900,height=700')
  if (printWindow) {
    printWindow.document.write(generateSuratHtml(item))
    printWindow.document.close()
    printWindow.focus()
    setTimeout(() => printWindow.print(), 500)
  } else {
    alert('Popup diblokir browser. Izinkan popup untuk mencetak.')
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
        const suratKeluarUntukSiswa = item.jenis === 'keluar' && item.tujuan_id === 3
        return suratMasukDisetujui || suratKeluarUntukOrtu || suratKeluarUntukSiswa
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

const closePreview = () => {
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

/* Preview Modal */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 50;
  padding: 20px;
}

.preview-card {
  width: 800px;
  max-width: 90vw;
  max-height: 90vh;
  background: white;
  border-radius: 16px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  box-shadow: 0 30px 80px rgba(15, 23, 42, 0.08);
}

.preview-header {
  padding: 16px 20px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #f8fafc;
}

.preview-header h3 {
  font-size: 16px;
  font-weight: 700;
  margin: 0;
  color: #0f172a;
}

.modal-close {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #94a3b8;
  line-height: 1;
}

.modal-close:hover {
  color: #374151;
}

.preview-body {
  flex: 1;
  overflow-y: auto;
  padding: 20px;
  background: white;
}

.preview-footer {
  padding: 16px 20px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  background: #f8fafc;
}

.btn-primary {
  background: #2563eb;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
}

.btn-primary:hover {
  background: #1d4ed8;
}

.btn-secondary {
  background: #9ca3af;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
}

.btn-secondary:hover {
  background: #6b7280;
}
</style>
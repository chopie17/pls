<template>
  <div class="min-h-screen bg-white p-8">
    <div class="max-w-5xl mx-auto">
      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Selamat datang {{ userName }}</h1>
        <p class="text-gray-500 text-sm mt-1">Silahkan melihat berbagai macam surat yang telah dikeluarkan oleh Sekolah SMK Negeri 71</p>
      </div>

      <!-- Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm">
          <div class="flex items-start justify-between">
            <div>
              <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mb-3">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
              </div>
              <p class="text-gray-500 text-sm">Surat Yang Diterima</p>
              <p class="text-5xl font-bold text-gray-800 mt-1">{{ totalSurat }}</p>
              <p class="text-gray-400 text-xs mt-2">Olah untuk selanjutnya</p>
            </div>
            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center">
              <span class="text-xs text-gray-400">📊</span>
            </div>
          </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm">
          <div class="flex items-start justify-between">
            <div>
              <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center mb-3">
                <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
              </div>
              <p class="text-gray-500 text-sm">Surat Yang Belum Terbaca</p>
              <p class="text-5xl font-bold text-gray-800 mt-1">{{ totalBelumDibaca }}</p>
              <p class="text-gray-400 text-xs mt-2">Klik untuk membaca</p>
            </div>
            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center">
              <span class="text-xs text-gray-400">🔔</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Diagram -->
      <div class="bg-white border border-gray-200 rounded-2xl p-6 mb-10">
        <h3 class="text-md font-semibold text-gray-800 mb-6">📊 Diagram Surat yang telah masuk (Dalam 1 Bulan)</h3>
        
        <div class="relative h-80">
          <div class="absolute -left-10 h-full flex flex-col justify-between text-xs text-gray-400">
            <span>14</span><span>12</span><span>10</span><span>8</span>
            <span>6</span><span>4</span><span>2</span><span>0</span>
          </div>
          
          <div class="ml-8 h-full flex items-end justify-around gap-4">
            <div v-for="item in chartData" :key="item.label" class="flex flex-col items-center gap-2 w-full">
              <div class="relative w-full flex justify-center">
                <div 
                  class="w-12 rounded-t-lg transition-all duration-500"
                  :style="{ 
                    height: `${(item.value / maxValue) * 200}px`,
                    backgroundColor: item.color,
                    minHeight: '4px'
                  }"
                >
                  <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-xs font-medium text-gray-600">
                    {{ item.value }}
                  </span>
                </div>
              </div>
              <div class="text-xs text-gray-600 font-medium mt-2">{{ item.label }}</div>
            </div>
          </div>
        </div>
        
        <div class="ml-8 mt-3 text-center text-xs text-gray-400">X-Axis: Kategori Surat</div>
        
        <div class="flex flex-wrap justify-center gap-6 mt-8 pt-4 border-t border-gray-100">
          <div v-for="item in chartData" :key="item.label" class="flex items-center gap-2">
            <div class="w-3 h-3 rounded" :style="{ backgroundColor: item.color }"></div>
            <span class="text-xs text-gray-600">{{ item.label }}</span>
          </div>
        </div>
      </div>

      <!-- Rinyat Surat -->
      <div class="mb-4">
        <h2 class="text-md font-semibold text-gray-800">Riwayat Surat</h2>
        <p class="text-xs text-gray-400">Menampilkan maklumat &amp; surat per kalangan</p>
      </div>

      <!-- List Surat -->
      <div class="space-y-3">
        <div 
          v-for="item in suratList" 
          :key="item.id" 
          class="border rounded-xl p-4 hover:shadow-md transition cursor-pointer"
          :class="{
            'bg-white border-gray-200': item.is_read,
            'bg-blue-50/50 border-blue-300 shadow-sm': !item.is_read
          }"
          @click="bacaSurat(item)"
        >
          <div class="flex items-center justify-between">
            <div class="flex-1">
              <div class="flex items-center gap-2">
                <h3 class="font-semibold text-gray-800 text-sm">{{ item.perihal || 'Surat' }}</h3>
                <div v-if="!item.is_read" class="w-2 h-2 bg-blue-500 rounded-full animate-pulse"></div>
                <span v-if="!item.is_read" class="text-[9px] font-medium text-blue-600 bg-blue-100 px-1.5 py-0.5 rounded-full">Baru</span>
              </div>
              <p class="text-xs text-gray-400 mt-1">
                {{ formatTanggal(item.tanggal_dibuat) }} - Surat: {{ item.nomor_surat || '-' }}
              </p>
            </div>
            <span 
              class="px-2 py-1 rounded-full text-[10px] font-medium ml-3 whitespace-nowrap"
              :class="{
                'bg-green-100 text-green-700': item.status === 'disetujui',
                'bg-yellow-100 text-yellow-700': item.status === 'menunggu' || item.status === 'disetujui_wakepsek',
                'bg-red-100 text-red-700': item.status === 'ditolak'
              }"
            >
              {{ getStatusLabel(item.status) }}
            </span>
          </div>
        </div>

        <div v-if="suratList.length === 0" class="bg-white border border-gray-200 rounded-xl p-12 text-center">
          <span class="text-5xl mb-2 block">📭</span>
          <p class="text-gray-400 text-sm">Belum ada surat yang diterima</p>
        </div>
      </div>
    </div>

    <!-- Modal Baca Surat -->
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
          
          <!-- 🔥 SURAT MASUK: tampilin file PDF -->
          <div v-if="selectedSurat?.jenis === 'masuk' && selectedSurat?.file" class="mt-4">
            <iframe :src="getStorageUrl(selectedSurat.file)" class="w-full h-96 rounded-lg border" frameborder="0"></iframe>
          </div>
          
          <!-- 🔥 SURAT KELUAR: preview HTML langsung (kaya di surat-keluar.vue) -->
          <div v-else-if="selectedSurat?.jenis === 'keluar'" class="mt-4">
            <div class="preview-body" v-html="generateSuratHtml(selectedSurat)"></div>
            <div class="mt-4 flex justify-end gap-3 pt-4 border-t">
              <button 
                @click="printSuratKeluar(selectedSurat)"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition"
              >
                🖨️ Cetak Surat
              </button>
            </div>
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
const currentUserId = ref(null) 
const showModal = ref(false)
const selectedSurat = ref(null)

const getStorageUrl = (path) => {
  if (!path) return '#'
  const baseUrl = config.public.apiBase.replace('/api', '')
  return `${baseUrl}/storage/${path}`
}

// ==================== GENERATE HTML SAMA KAYA DI SURAT-KELUAR.VUE ====================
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
<html>
<head>
<meta charset="UTF-8">
<title>${item.perihal}</title>
<style>
  @page { size: A4; margin: 2cm; }
  body { font-family: "Times New Roman", serif; font-size: 12pt; line-height: 1.6; margin: 0; }
  .kop-wrapper { position: relative; margin-bottom: 10px; }
  .logo { position: absolute; left: 0; top: 0; width: 80px; }
  .kop { text-align: center; margin-bottom: 10px; padding-left: 100px; }
  .kop h1 { font-size: 14pt; margin: 2px 0; text-transform: uppercase; }
  .kop h2 { font-size: 12pt; margin: 0; font-weight: normal; }
  .alamat { font-size: 10pt; margin-top: 3px; }
  .garis-tebal { border-top: 3px solid black; margin-top: 5px; }
  .garis-tipis { border-top: 1px solid black; margin-bottom: 20px; }
  .judul { text-align: center; font-weight: bold; text-decoration: underline; margin: 20px 0 5px; }
  .nomor { text-align: center; margin-bottom: 20px; }
  .isi { text-align: justify; text-indent: 1.5cm; margin-bottom: 15px; }
  .detail { margin-left: 1cm; margin-bottom: 15px; }
  .detail td { padding: 4px 10px 4px 0; }
  .detail td:first-child { width: 120px; font-weight: bold; }
  .ttd-row { display: flex; justify-content: space-between; margin-top: 80px; gap: 20px; }
  .ttd-box { width: 45%; text-align: center; }
  .ttd-space { height: 70px; }
  .ttd-line { border-bottom: 1px solid black; width: 200px; margin: 0 auto 5px; }
</style>
</head>
<body>
  <div class="kop-wrapper">
    <img src="${baseUrl}/storage/logo.png" class="logo" onerror="this.style.display='none'">
    <div class="kop">
      <h1>PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</h1>
      <h2>DINAS PENDIDIKAN</h2>
      <h1>SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</h1>
      <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
    </div>
  </div>
  <div class="garis-tebal"></div>
  <div class="garis-tipis"></div>
  <div class="judul">${item.perihal}</div>
  <div class="nomor">Nomor Surat : ${item.nomor_surat}</div>
  <div class="isi">${item.isi_informasi || item.isi_pengumuman || '-'}</div>
  <div class="detail">
    <table>
      <tr><td style="width:120px;font-weight:bold">Hari/Tanggal</td><td>: ${hariAcara}, ${tglAcara}</td>
      <tr><td style="width:120px;font-weight:bold">Tempat</td><td>: ${item.tempat || '-'}</td>
    </table>
  </div>
  <div class="ttd-row">
    <div class="ttd-box">
      <div>Mengetahui,</div>
      <div>Kepala SMK Negeri 71 Jakarta</div>
      <div class="ttd-space"></div>
      <div class="ttd-line"></div>
      <div><b>Drs. Lambas Pakpahan, MM</b></div>
      <div>NIP. 12345678901</div>
    </div>
    <div class="ttd-box">
      <div>Jakarta, ${tglSurat}</div>
      <div>${jabatanPenandatangan}</div>
      <div class="ttd-space"></div>
      <div class="ttd-line"></div>
      <div><b>${namaPenandatangan}</b></div>
      <div>NIP. -</div>
    </div>
  </div>
</body>
</html>`
}

const generateSuratUndanganHtml = (item) => {
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const tglAcara = item.tanggal_acara ? formatTanggalIndonesia(item.tanggal_acara) : '-'
  const hariAcara = item.tanggal_acara ? formatHari(item.tanggal_acara) : '-'
  const hariTtd = formatHari(item.tanggal_dibuat)

  return `<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Undangan - ${item.nomor_surat}</title>
<style>
  @page { size: A4; margin: 1.5cm; }
  body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; margin: 0; padding: 0; }
  .kop { text-align: center; margin-bottom: 15px; }
  .kop h1 { font-size: 14pt; margin: 3px 0; text-transform: uppercase; }
  .kop h2 { font-size: 12pt; margin: 0; font-weight: normal; }
  .garis-tebal { border-top: 3px solid #000; margin: 5px 0 2px 0; }
  .garis-tipis { border-top: 1px solid #000; margin: 0 0 15px 0; }
  .info-surat { margin: 20px 0 15px 0; }
  .info-surat td:first-child { width: 130px; font-weight: bold; }
  .tujuan p { margin: 0; }
  .isi, .penutup { text-align: justify; text-indent: 1.5cm; margin: 20px 0; }
  .ttd-row { display: flex; justify-content: space-between; margin-top: 70px; }
  .ttd-kiri, .ttd-kanan { text-align: center; width: 45%; }
  .ttd-line { border-bottom: 1px solid #000; width: 220px; margin: 30px auto 8px auto; }
  .clearfix { clear: both; }
</style>
</head>
<body>
  <div class="kop">
    <h1>PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</h1>
    <h2>DINAS PENDIDIKAN</h2>
    <h1>SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</h1>
    <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
  </div>
  <div class="garis-tebal"></div>
  <div class="garis-tipis"></div>
  <div class="info-surat">
    <table>
      <td>Nomor</td><td>: ${item.nomor_surat}/SMK.71/${new Date().getFullYear()}</td>
      <td>Perihal</td><td>: ${item.perihal || item.nama_acara}</td>
    </table>
  </div>
  <div class="tujuan"><p>Kepada Yth.</p><p>${item.penerima || 'Bapak/Ibu Orang Tua/Wali Peserta Didik'}</p><p>di Tempat</p></div>
  <div class="isi">Sehubungan dengan ${item.perihal || 'kegiatan yang akan dilaksanakan'}, Kepala Sekolah Menengah Kejuruan (SMK) Negeri 71 Jakarta mengundang Bapak/Ibu untuk mengikuti kegiatan yang akan dilaksanakan pada:</div>
  <div class="detail-acara">
    <table>
      <td>Hari/Tanggal</td><td>: ${hariAcara}, ${tglAcara}</td>
      <td>Pukul</td><td>: ${item.waktu || '08.00'} WIB - Selesai</td>
      <td>Tempat</td><td>: ${item.tempat || 'Aula SMK Negeri 71 Jakarta'}</td>
      <td>Agenda</td><td>: ${item.agenda || item.perihal}</td>
    </table>
  </div>
  <div class="penutup">Demikian surat undangan ini disampaikan. Diharapkan untuk hadir tepat waktu. Atas perhatiannya kami ucapkan terima kasih.</div>
  <div class="ttd-row">
    <div class="ttd-kiri"><div>Mengetahui,</div><div>Kepala SMK Negeri 71 Jakarta</div><div class="ttd-line"></div><div><strong>Drs. Lambas Pakpahan, MM</strong></div></div>
    <div class="ttd-kanan"><div>${hariTtd}, ${tglSurat}</div><div>${item.penyelenggara || 'Kepala Sekolah'}</div><div class="ttd-line"></div><div><strong>${item.penandatangan || 'Drs. Lambas Pakpahan, MM'}</strong></div></div>
  </div>
  <div class="clearfix"></div>
</body>
</html>`
}

const generateSuratDefaultHtml = (item) => {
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
  .isi { text-align: justify; margin: 20px 0; }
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
  if (kategoriNama.includes('informasi') || kategoriNama.includes('pengumuman')) {
    return generateSuratInformasiHtml(item)
  } else if (kategoriNama.includes('undangan')) {
    return generateSuratUndanganHtml(item)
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
    currentUserId.value = res.id  // ← ini yang hilang
    userName.value = res.name || (
      role.value === 'ortu' ? 'Orang Tua' :
      role.value === 'guru' ? 'Guru' : 'Siswa'
    )
  } catch (error) {
    userName.value = 'Pengguna'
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
        // Exclude surat masuk khusus guru
        if (item.jenis === 'masuk' && item.tujuan_type === 'khusus') return false
        const suratMasukDisetujui = item.jenis === 'masuk' && item.status === 'disetujui'
        const suratKeluar = item.jenis === 'keluar' && [3, 4].includes(item.tujuan_id) && item.status === 'disetujui'
        return suratMasukDisetujui || suratKeluar
      })
    } else if (role.value === 'user') {
      suratList.value = surats.filter(item => {
        // Exclude surat masuk khusus guru
        if (item.jenis === 'masuk' && item.tujuan_type === 'khusus') return false
        const suratMasukDisetujui = item.jenis === 'masuk' && item.status === 'disetujui'
        const suratKeluar = item.jenis === 'keluar' && item.tujuan_id === 3 && item.status === 'disetujui'
        return suratMasukDisetujui || suratKeluar
      })
    } else if (role.value === 'guru') {
      suratList.value = surats.filter(item =>
        // Surat masuk khusus yang memang untuk guru ini
        (item.jenis === 'masuk' && item.tujuan_type === 'khusus' && item.guru_id === currentUserId.value) ||
        // Surat keluar yang disetujui
        (item.jenis === 'keluar' && item.status === 'disetujui')
      )
    } else {
      suratList.value = surats.filter(item =>
        item.status === 'disetujui' && !(item.jenis === 'masuk' && item.tujuan_type === 'khusus')
      )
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
      const surat = suratList.value.find(s => s.id === id)
      if (surat && !surat.is_read) {
        surat.is_read = true
      }
    }
  } catch (error) {
    console.error('Mark as read error:', error)
  }
}

const totalSurat = computed(() => suratList.value.length)
const totalBelumDibaca = computed(() => suratList.value.filter(s => !s.is_read).length)

const chartData = computed(() => {
  const counts = {
    'Penggunaan': suratList.value.filter(s => s.kategori?.nama?.toLowerCase().includes('pengumuman') || s.kategori?.nama?.toLowerCase().includes('penggunaan')).length,
    'Informasi': suratList.value.filter(s => s.kategori?.nama?.toLowerCase().includes('informasi')).length,
    'Mutasi': suratList.value.filter(s => s.kategori?.nama?.toLowerCase().includes('mutasi')).length,
    'Undangan': suratList.value.filter(s => s.kategori?.nama?.toLowerCase().includes('undangan')).length
  }
  
  return [
    { label: 'Penggunaan', value: counts['Penggunaan'], color: '#3b82f6' },
    { label: 'Informasi', value: counts['Informasi'], color: '#10b981' },
    { label: 'Mutasi', value: counts['Mutasi'], color: '#f59e0b' },
    { label: 'Undangan', value: counts['Undangan'], color: '#8b5cf6' }
  ]
})

const maxValue = computed(() => {
  const values = chartData.value.map(d => d.value)
  const max = Math.max(...values, 1)
  return max > 10 ? max : 10
})

const getStatusLabel = (status) => {
  if (status === 'disetujui') return 'Disetujui'
  if (status === 'disetujui_wakepsek') return 'Menunggu Kepsek'
  if (status === 'ditolak') return 'Ditolak'
  return 'Menunggu'
}

const formatTanggal = (dateStr) => {
  if (!dateStr) return '-'
  const parts = dateStr.split('-')
  if (parts.length === 3) {
    return `${parts[2]}/${parts[1]}/${parts[0]}`
  }
  return dateStr
}

const bacaSurat = async (item) => {
  selectedSurat.value = item
  showModal.value = true
  
  if (!item.is_read) {
    await markAsRead(item.id)
    item.is_read = true
  }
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
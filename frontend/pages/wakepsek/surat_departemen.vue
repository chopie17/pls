<template>
  <div class="surat-page">
    <div class="surat-card">
      <div class="card-header">
        <div class="header-title">
          <h1>Surat Keluar</h1>
          <p>Berikut rincian validasi surat keluar yang ada.</p>
        </div>
      </div>

      <!-- Filter Grid -->
      <div class="filter-grid">
        <div class="filter-item">
          <label>Tanggal Awal</label>
          <input v-model="tanggalAwal" type="date" class="filter-input" />
        </div>
        <div class="filter-item">
          <label>Tanggal Akhir</label>
          <input v-model="tanggalAkhir" type="date" class="filter-input" />
        </div>
        <div class="filter-item">
          <label>Kategori</label>
          <select v-model="kategoriFilter" class="filter-input">
            <option value="all">Semua Kategori</option>
            <option v-for="k in kategoriOptions" :key="k" :value="k">{{ k }}</option>
          </select>
        </div>
        <!-- ✅ Filter Bidang dari DB -->
        <div class="filter-item">
          <label>Waka Bidang</label>
          <select v-model="bidangFilter" class="filter-input">
            <option value="all">Semua Bidang</option>
            <option v-for="b in bidangList" :key="b.id" :value="b.id">{{ b.nama }}</option>
          </select>
        </div>
      </div>

      <!-- State -->
      <div v-if="pending" class="state-info">Memuat data surat...</div>
      <div v-else-if="error" class="state-error">Gagal memuat data surat.</div>

      <!-- Table -->
      <div v-else class="table-container">
        <table class="surat-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Perihal Surat (Keterangan)</th>
              <th>Nomor Surat</th>
              <th>Kategori</th>
              <th>Bidang</th>
              <th>Status</th>
              <th>Tanggal Dibuat</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, i) in paginatedSurat" :key="item.id">
              <td class="col-number">{{ rowNumber(i) }}</td>
              <td class="col-perihal">{{ item.perihal || '-' }}</td>
              <td class="col-nomor">{{ item.nomor_surat || '-' }}</td>
              <td class="col-kategori">{{ item.kategori?.nama || '-' }}</td>
              <td class="col-bidang">{{ getBidangNama(item.bidang_id) }}</td>
              <td class="col-status">
                <span class="status-badge" :class="statusBadgeClass(item.status)">
                  {{ statusLabel(item.status) }}
                </span>
              </td>
              <td class="col-tanggal">{{ item.tanggal_dibuat || '-' }}</td>
              <td class="col-actions">
                <div class="action-buttons">
                  <button class="action-icon preview" title="Preview" @click="openPreview(item)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                      <circle cx="12" cy="12" r="3"/>
                    </svg>
                  </button>
                  <button
                    class="action-icon print"
                    title="Print"
                    :disabled="item.status !== 'disetujui'"
                    @click="printSurat(item)"
                  >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M6 9V3h12v6M6 21h12v-6H6zM21 9H3v6h3v-2h12v2h3z"/>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!paginatedSurat.length">
              <td colspan="8" class="empty-row">Tidak ada data surat keluar.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pagination -->
    <div class="pagination-wrapper">
      <button class="page-btn" :disabled="currentPage === 1" @click="currentPage -= 1">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M15 18l-6-6 6-6"/>
        </svg>
      </button>
      <span class="page-current">{{ currentPage }}</span>
      <button class="page-btn" :disabled="currentPage >= totalPages" @click="currentPage += 1">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M9 18l6-6-6-6"/>
        </svg>
      </button>
    </div>

    <!-- Preview Modal -->
    <div v-if="showPreview" class="modal-overlay preview-overlay" @click.self="closePreview">
      <div class="preview-card">
        <div class="preview-header">
          <h3>Preview Surat</h3>
          <button @click="closePreview" class="modal-close">×</button>
        </div>
        <div class="preview-body" v-html="previewHtml"></div>
        <div class="preview-footer">
          <button class="btn-primary" :disabled="currentItem?.status !== 'disetujui'" @click="printPreview">Print</button>
          <button class="btn-secondary" @click="closePreview">Tutup</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'

definePageMeta({ middleware: ['auth', 'role'] })

const config = useRuntimeConfig()
const token = useCookie('token')

const showPreview = ref(false)
const previewHtml = ref('')
const currentItem = ref(null)

// ✅ Fetch surat keluar semua (rekap)
const { data, pending, error } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { jenis: 'keluar', view: 'rekap' },
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

// ✅ Fetch bidang dari DB
const { data: bidangRaw } = await useFetch(`${config.public.apiBase}/bidang`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const bidangList = computed(() => Array.isArray(bidangRaw.value) ? bidangRaw.value : [])

// ✅ Helper: ambil nama bidang dari id
const getBidangNama = (bidangId) => {
  if (!bidangId) return '-'
  const found = bidangList.value.find(b => b.id === bidangId)
  return found ? found.nama : '-'
}

const tanggalAwal = ref('')
const tanggalAkhir = ref('')
const kategoriFilter = ref('all')
const bidangFilter = ref('all') // ✅ ganti wakaFilter → bidangFilter
const currentPage = ref(1)
const perPage = 8

const allSurat = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  return [...items].sort((a, b) => (b?.tanggal_dibuat || '').localeCompare(a?.tanggal_dibuat || ''))
})

const kategoriOptions = computed(() => {
  const set = new Set()
  allSurat.value.forEach(item => { if (item?.kategori?.nama) set.add(item.kategori.nama) })
  return [...set]
})

const filteredSurat = computed(() => {
  return allSurat.value.filter(item => {
    const tanggal = item?.tanggal_dibuat || ''
    const matchAwal = !tanggalAwal.value || tanggal >= tanggalAwal.value
    const matchAkhir = !tanggalAkhir.value || tanggal <= tanggalAkhir.value
    const matchKategori = kategoriFilter.value === 'all' || item?.kategori?.nama === kategoriFilter.value
    // ✅ filter berdasarkan bidang_id surat, bukan tujuan
    const matchBidang = bidangFilter.value === 'all' || item?.bidang_id === bidangFilter.value
    return matchAwal && matchAkhir && matchKategori && matchBidang
  })
})

const totalPages = computed(() => {
  const total = Math.ceil(filteredSurat.value.length / perPage)
  return total > 0 ? total : 1
})

const paginatedSurat = computed(() => {
  const start = (currentPage.value - 1) * perPage
  return filteredSurat.value.slice(start, start + perPage)
})

const rowNumber = (i) => (currentPage.value - 1) * perPage + i + 1

watch([tanggalAwal, tanggalAkhir, kategoriFilter, bidangFilter], () => {
  currentPage.value = 1
})

watch(totalPages, (page) => {
  if (currentPage.value > page) currentPage.value = page
})

// ✅ Parse penandatangan format baru "Nama - Jabatan||NIP"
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
    return {
      nama: raw.substring(0, dashIdx).trim(),
      jabatan: raw.substring(dashIdx + 3).trim(),
      nip: '-'
    }
  }
  return { nama: raw.trim(), jabatan: '-', nip: '-' }
}

const statusLabel = (status) => {
  if (status === 'disetujui') return 'Disetujui'
  if (status === 'disetujui_wakepsek') return 'Menunggu Kepsek'
  if (status === 'ditolak') return 'Ditolak'
  return 'Menunggu'
}

const statusBadgeClass = (status) => {
  if (status === 'disetujui') return 'badge-success'
  if (status === 'disetujui_wakepsek') return 'badge-warning'
  if (status === 'ditolak') return 'badge-danger'
  return 'badge-pending'
}

const formatTanggalIndonesia = (dateStr) => {
  if (!dateStr) return '-'
  const date = new Date(dateStr)
  const bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']
  return `${date.getDate()} ${bulan[date.getMonth()]} ${date.getFullYear()}`
}

const formatHari = (dateStr) => {
  if (!dateStr) return '-'
  const hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu']
  return hari[new Date(dateStr).getDay()]
}

// ==================== GENERATE HTML ====================
const generateSuratInformasiHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const tglAcara = item.tanggal_acara ? formatTanggalIndonesia(item.tanggal_acara) : '-'
  const hariAcara = item.tanggal_acara ? formatHari(item.tanggal_acara) : '-'
  const hariTtd = formatHari(item.tanggal_dibuat)
  const { nama, jabatan, nip } = parsePenandatangan(item.penandatangan)

  return `<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>${item.perihal}</title>
<style>
  @page{size:A4;margin:0}*{box-sizing:border-box;margin:0;padding:0}
  body{font-family:"Times New Roman",serif;font-size:12pt;color:#000}
  .page{width:210mm;min-height:297mm;margin:0 auto;padding:1.5cm 2cm 2cm}
  .kop-wrapper{display:flex;align-items:flex-start;gap:14px;margin-bottom:6px}
  .kop-logo{width:80px;height:80px;flex-shrink:0;object-fit:contain}
  .kop-text{flex:1;text-align:center}
  .kop-text .prov{font-size:11pt}.kop-text .sekolah{font-size:15pt;font-weight:bold;text-transform:uppercase}
  .kop-text .bidang{font-size:10pt;margin-top:2px}.kop-text .alamat{font-size:9.5pt;margin-top:2px}.kop-text .kontak{font-size:9pt;margin-top:1px}
  .kodepos-row{display:flex;justify-content:flex-end;font-size:9pt;margin-bottom:3px}
  .garis-tebal{border:none;border-top:4px solid #000;margin:0}.garis-tipis{border:none;border-top:1.5px solid #000;margin:2px 0 0}
  .judul-surat{text-align:center;margin-top:20px}.judul-perihal{font-size:14pt;font-weight:bold;text-decoration:underline}.judul-nomor{font-size:11pt;margin-top:4px}
  .meta-surat{display:flex;justify-content:space-between;margin-top:16px;font-size:11pt}
  .isi{margin-top:20px;text-align:justify;text-indent:1.5cm;font-size:11pt;line-height:1.65}
  .detail{margin-top:12px;margin-left:2cm;font-size:11pt}
  .penutup{margin-top:12px;text-align:justify;text-indent:1.5cm;font-size:11pt;line-height:1.65}
  .ttd-row{display:flex;justify-content:space-between;margin-top:28px;font-size:11pt}
  .ttd-box{width:45%;text-align:center;line-height:1.5}.ttd-space{height:70px}
  .ttd-nama{font-weight:bold;text-decoration:underline}
</style></head><body><div class="page">
  <div class="kop-wrapper">
    <img src="${baseUrl}/storage/logo.png" class="kop-logo" onerror="this.style.display='none'">
    <div class="kop-text">
      <div class="prov">PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</div>
      <div class="prov">DINAS PENDIDIKAN</div>
      <div class="sekolah">SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</div>
      <div class="bidang">BIDANG KEAHLIAN : 1. PENGEMBANGAN PERANGKAT LUNAK DAN GIM <br> 2. SENI DAN INDUSTRI KREATIF</div>
      <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
      <div class="kontak">E-mail : smkn71jakarta@gmail.com &nbsp;&nbsp; Website : https://smkn71jakarta.sch.id</div>
    </div>
  </div>
  <div class="kodepos-row">Kode Pos : 13910</div>
  <hr class="garis-tebal"><hr class="garis-tipis">
  <div class="judul-surat">
    <div class="judul-perihal">${item.perihal||'Surat Informasi'}</div>
    <div class="judul-nomor">Nomor Surat : ${item.nomor_surat}</div>
  </div>
  <div class="meta-surat">
    <div><table style="border:none"><tr><td style="width:130px">Penyelenggara</td><td style="width:6px">:</td><td>${item.penyelenggara||'-'}</td></tr></table></div>
    <div>${tglSurat}</div>
  </div>
  <div class="isi">${item.isi_informasi||item.isi_pengumuman||'-'}</div>
  ${item.tanggal_acara?`<div class="detail"><table style="border:none">
    <tr><td style="width:90px">Hari/Tanggal</td><td style="width:10px">:</td><td>${hariAcara}, ${tglAcara}</td></tr>
    <tr><td>Tempat</td><td>:</td><td>${item.tempat||'-'}</td></tr>
  </table></div>`:''}
  <div class="penutup">Sehubungan dengan hal tersebut, kami mengharapkan kehadiran dan partisipasi aktif dari seluruh warga sekolah. Demikian surat informasi ini disampaikan. Atas perhatiannya kami ucapkan terima kasih.</div>
  <div class="ttd-row">
    <div class="ttd-box"><div>Mengetahui,</div><div>Kepala SMK Negeri 71 Jakarta</div><div class="ttd-space"></div><div class="ttd-nama">Drs. Lambas Pakpahan, MM</div><div>NIP. 12345678901</div></div>
    <div class="ttd-box"><div>${hariTtd}, ${tglSurat}</div><div>${jabatan}</div><div class="ttd-space"></div><div class="ttd-nama">${nama}</div><div>NIP. ${nip}</div></div>
  </div>
</div></body></html>`
}

const generateSuratUndanganHtml = (item) => {
  const baseUrl = config.public.apiBase.replace('/api', '')
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const tglAcara = item.tanggal_acara ? formatTanggalIndonesia(item.tanggal_acara) : '-'
  const hariAcara = item.tanggal_acara ? formatHari(item.tanggal_acara) : '-'
  const hariTtd = formatHari(item.tanggal_dibuat)
  const { nama, jabatan, nip } = parsePenandatangan(item.penandatangan)

  return `<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Undangan - ${item.nomor_surat}</title>
<style>
  @page{size:A4;margin:0}*{box-sizing:border-box;margin:0;padding:0}
  body{font-family:"Times New Roman",serif;font-size:12pt;color:#000}
  .page{width:210mm;min-height:297mm;margin:0 auto;padding:1.5cm 2cm 2cm}
  .kop-wrapper{display:flex;align-items:flex-start;gap:14px;margin-bottom:6px}
  .kop-logo{width:80px;height:80px;flex-shrink:0;object-fit:contain}
  .kop-text{flex:1;text-align:center}
  .kop-text .prov{font-size:11pt}.kop-text .sekolah{font-size:15pt;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px}
  .kop-text .bidang{font-size:10pt;margin-top:2px}.kop-text .alamat{font-size:9.5pt;margin-top:2px}.kop-text .kontak{font-size:9pt;margin-top:1px}
  .kodepos-row{display:flex;justify-content:flex-end;font-size:9pt;margin-bottom:3px}
  .garis-tebal{border:none;border-top:4px solid #000;margin:0}.garis-tipis{border:none;border-top:1.5px solid #000;margin:2px 0 0}
  .meta-surat{display:flex;justify-content:space-between;margin-top:16px;font-size:11pt}
  .meta-kiri table{border-collapse:collapse}.meta-kiri td{padding:1px 0;vertical-align:top}
  .meta-kiri td:first-child{width:130px}.meta-kanan{text-align:right}
  .kepada-wrapper{display:flex;justify-content:flex-end;margin-top:14px;font-size:11pt}
  .kepada-box{text-align:left;min-width:220px}.kepada-box p{margin:0;line-height:1.6}
  .isi{margin-top:20px;text-align:justify;text-indent:1.5cm;font-size:11pt;line-height:1.65}
  .detail{margin-top:12px;margin-left:2cm;font-size:11pt}.detail table{border-collapse:collapse}
  .detail td{padding:2px 10px 2px 0;vertical-align:top}.detail td:first-child{width:90px}
  .penutup{margin-top:12px;text-align:justify;text-indent:1.5cm;font-size:11pt;line-height:1.65}
  .ttd-row{display:flex;justify-content:space-between;margin-top:28px;font-size:11pt}
  .ttd-box{width:45%;text-align:center;line-height:1.5}.ttd-space{height:70px}
  .ttd-nama{font-weight:bold;text-decoration:underline}
</style></head><body><div class="page">
  <div class="kop-wrapper">
    <img src="${baseUrl}/storage/logo.png" class="kop-logo" onerror="this.style.display='none'">
    <div class="kop-text">
      <div class="prov">PEMERINTAH PROVINSI DAERAH KHUSUS IBUKOTA JAKARTA</div>
      <div class="prov">DINAS PENDIDIKAN</div>
      <div class="sekolah">SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</div>
      <div class="bidang">BIDANG KEAHLIAN : 1. PENGEMBANGAN PERANGKAT LUNAK DAN GIM <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; 2. SENI DAN INDUSTRI KREATIF</div>
      <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
      <div class="kontak">E-mail : smkn71jakarta@gmail.com &nbsp;&nbsp; Website : https://smkn71jakarta.sch.id</div>
    </div>
  </div>
  <div class="kodepos-row">Kode Pos : 13910</div>
  <hr class="garis-tebal"><hr class="garis-tipis">
  <div class="meta-surat">
    <div class="meta-kiri"><table>
      <tr><td>Penyelenggara</td><td>:</td><td>${item.penyelenggara||'-'}</td></tr>
      <tr><td>Sifat Surat</td><td>:</td><td>Penting</td></tr>
      <tr><td>Nomor Surat</td><td>:</td><td>${item.nomor_surat||'-'}</td></tr>
      <tr><td>Perihal</td><td>:</td><td>${item.perihal||item.nama_acara||'-'}</td></tr>
    </table></div>
    <div class="meta-kanan">${tglSurat}</div>
  </div>
  <div class="kepada-wrapper"><div class="kepada-box">
    <p>Kepada</p><p>Yth. ${item.penerima||'Bapak/Ibu Orang Tua/Wali'}</p><p>Peserta Didik</p><p>di Tempat</p>
  </div></div>
  <div class="isi">Sehubungan dengan ${item.perihal||'kegiatan yang akan dilaksanakan'}, Kepala Sekolah Menengah Kejuruan (SMK) Negeri 71 Jakarta mengundang Bapak/Ibu untuk mengikuti kegiatan yang akan dilaksanakan pada:</div>
  <div class="detail"><table>
    <tr><td>Hari/Tanggal</td><td>: ${hariAcara}, ${tglAcara}</td></tr>
    <tr><td>Pukul</td><td>: ${item.waktu||'08.00'} WIB</td></tr>
    <tr><td>Tempat</td><td>: ${item.tempat||'Aula SMK Negeri 71 Jakarta'}</td></tr>
    <tr><td>Agenda</td><td>: ${item.agenda||item.perihal||'-'}</td></tr>
  </table></div>
  <div class="penutup">Demikian surat undangan ini disampaikan. Diharapkan untuk hadir tepat waktu. Atas perhatiannya kami ucapkan terima kasih.</div>
  <div class="ttd-row">
    <div class="ttd-box"><div>Mengetahui,</div><div>Kepala SMK Negeri 71 Jakarta</div><div class="ttd-space"></div><div class="ttd-nama">Drs. Lambas Pakpahan, MM</div><div>NIP. 12345678901</div></div>
    <div class="ttd-box"><div>${hariTtd}, ${tglSurat}</div><div>${jabatan}</div><div class="ttd-space"></div><div class="ttd-nama">${nama}</div><div>NIP. ${nip}</div></div>
  </div>
</div></body></html>`
}

const generateSuratDefaultHtml = (item) => {
  const tglSurat = formatTanggalIndonesia(item.tanggal_dibuat)
  const { nama, jabatan, nip } = parsePenandatangan(item.penandatangan)
  return `<!DOCTYPE html><html><head><title>Surat - ${item.nomor_surat}</title>
<style>@page{size:A4;margin:2cm}body{font-family:'Times New Roman',serif;font-size:12pt;line-height:1.5}
.kop{text-align:center;margin-bottom:20px}.garis-tebal{border-top:3px solid #000;margin:5px 0 2px}
.garis-tipis{border-top:1px solid #000;margin:0 0 10px}.isi{text-align:justify;margin:20px 0}
.ttd-row{display:flex;justify-content:space-between;margin-top:60px}
.ttd-box{width:45%;text-align:center}.ttd-space{height:70px}
.ttd-nama{font-weight:bold;text-decoration:underline}</style></head><body>
<div class="kop"><h1>SEKOLAH MENENGAH KEJURUAN NEGERI 71 JAKARTA</h1>
<div>Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div></div>
<div class="garis-tebal"></div><div class="garis-tipis"></div>
<div class="isi"><p>Nomor: ${item.nomor_surat}</p><p>Perihal: ${item.perihal}</p>
<p>${item.isi_informasi||item.isi_pengumuman||item.agenda||'-'}</p></div>
<div class="ttd-row">
  <div class="ttd-box"><div>Mengetahui,</div><div>Kepala SMK Negeri 71 Jakarta</div><div class="ttd-space"></div><div class="ttd-nama">Drs. Lambas Pakpahan, MM</div><div>NIP. 12345678901</div></div>
  <div class="ttd-box"><div>Jakarta, ${tglSurat}</div><div>${jabatan}</div><div class="ttd-space"></div><div class="ttd-nama">${nama}</div><div>NIP. ${nip}</div></div>
</div></body></html>`
}

const buildPreviewHtml = (item) => {
  const k = item?.kategori?.nama?.toLowerCase() || ''
  if (k.includes('undangan')) return generateSuratUndanganHtml(item)
  if (k.includes('informasi') || k.includes('pengumuman')) return generateSuratInformasiHtml(item)
  return generateSuratDefaultHtml(item)
}

const openPreview = (item) => {
  currentItem.value = item
  previewHtml.value = buildPreviewHtml(item)
  showPreview.value = true
}

const closePreview = () => {
  showPreview.value = false
  previewHtml.value = ''
  currentItem.value = null
}

const printSurat = (item) => {
  if (item.status !== 'disetujui') return
  currentItem.value = item
  previewHtml.value = buildPreviewHtml(item)
  doPrint()
}

const printPreview = () => {
  if (currentItem.value?.status !== 'disetujui') return
  doPrint()
}

const doPrint = () => {
  const win = window.open('', '_blank')
  win.document.write(previewHtml.value)
  win.document.close()
  win.onload = () => setTimeout(() => win.print(), 500)
}
</script>

<style scoped>
.surat-page { padding: 16px; }
.surat-card { background: white; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); border: 1px solid #f0f0f0; overflow: hidden; }
.card-header { padding: 20px 24px; border-bottom: 1px solid #f0f0f0; background: linear-gradient(135deg, #fafafa 0%, white 100%); }
.header-title h1 { margin: 0 0 4px; font-size: 18px; font-weight: 600; color: #1f2937; }
.header-title p { margin: 0; font-size: 12px; color: #9ca3af; }
.filter-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; padding: 20px 24px; background: #fafafa; border-bottom: 1px solid #f0f0f0; }
.filter-item label { display: block; margin-bottom: 6px; font-size: 11px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; }
.filter-input { width: 100%; padding: 10px 14px; background: white; border: 1px solid #e5e7eb; border-radius: 12px; font-size: 13px; color: #1f2937; transition: all 0.2s ease; }
.filter-input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
.state-info { margin: 16px 24px; padding: 12px 16px; border-radius: 12px; font-size: 13px; background: #eff6ff; color: #2563eb; }
.state-error { margin: 16px 24px; padding: 12px 16px; border-radius: 12px; font-size: 13px; background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
.table-container { padding: 0 24px 20px; overflow-x: auto; }
.surat-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.surat-table thead th { text-align: left; padding: 14px 12px; background: #f8fafc; font-weight: 600; font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
.surat-table tbody td { padding: 14px 12px; border-bottom: 1px solid #f0f0f0; color: #334155; }
.surat-table tbody tr:hover { background: #fafafa; }
.text-center { text-align: center !important; }
.col-number { width: 40px; color: #9ca3af; font-weight: 500; }
.col-perihal { font-weight: 500; }
.col-bidang { font-size: 12px; color: #6b7280; }
.status-badge { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 30px; font-size: 11px; font-weight: 600; white-space: nowrap; }
.badge-success { background: #ecfdf5; color: #059669; }
.badge-warning { background: #fffbeb; color: #d97706; }
.badge-danger { background: #fef2f2; color: #dc2626; }
.badge-pending { background: #f3f4f6; color: #6b7280; }
.action-buttons { display: flex; justify-content: center; gap: 8px; }
.action-icon { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; border: none; cursor: pointer; transition: all 0.2s ease; }
.action-icon.preview { background: #eff6ff; color: #3b82f6; }
.action-icon.preview:hover { background: #3b82f6; color: white; transform: scale(1.05); }
.action-icon.print { background: #fef3c7; color: #d97706; }
.action-icon.print:hover:not(:disabled) { background: #d97706; color: white; transform: scale(1.05); }
.action-icon:disabled { opacity: 0.4; cursor: not-allowed; transform: none !important; }
.empty-row { text-align: center; padding: 40px !important; color: #9ca3af; }
.pagination-wrapper { display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 20px; padding-bottom: 8px; }
.page-btn { width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e5e7eb; background: white; cursor: pointer; transition: all 0.2s ease; color: #64748b; display: inline-flex; align-items: center; justify-content: center; }
.page-btn:hover:not(:disabled) { background: #f1f5f9; border-color: #cbd5e1; }
.page-btn:disabled { opacity: 0.4; cursor: not-allowed; }
.page-current { width: 36px; height: 36px; border-radius: 10px; background: #3b82f6; color: white; display: inline-flex; align-items: center; justify-content: center; font-weight: 600; font-size: 14px; }
.modal-overlay { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); z-index: 50; padding: 20px; }
.modal-close { border: none; background: transparent; color: #0f172a; font-size: 24px; line-height: 1; cursor: pointer; }
.preview-overlay .preview-card { width: 800px; max-width: 90vw; max-height: 90vh; background: white; border-radius: 24px; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); animation: modalFadeIn 0.2s ease; }
@keyframes modalFadeIn { from{opacity:0;transform:scale(0.95)}to{opacity:1;transform:scale(1)} }
.preview-header { padding: 16px 20px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #fafafa, white); }
.preview-header h3 { margin: 0; font-size: 16px; font-weight: 600; color: #1f2937; }
.preview-body { flex: 1; overflow-y: auto; padding: 24px; background: white; }
.preview-footer { padding: 16px 20px; border-top: 1px solid #e5e7eb; display: flex; gap: 12px; justify-content: flex-end; background: #fafafa; }
.btn-primary { padding: 8px 20px; border-radius: 40px; background: linear-gradient(135deg, #3b82f6, #2563eb); font-size: 12px; font-weight: 500; color: white; border: none; cursor: pointer; transition: all 0.2s ease; }
.btn-primary:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
.btn-primary:disabled { opacity: 0.45; cursor: not-allowed; transform: none; }
.btn-secondary { padding: 8px 20px; border-radius: 40px; background: #f3f4f6; font-size: 12px; font-weight: 500; color: #6b7280; border: none; cursor: pointer; }
.btn-secondary:hover { background: #e5e7eb; }
@media (max-width: 1024px) { .filter-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px) { .surat-page { padding: 12px; } .filter-grid { grid-template-columns: 1fr; gap: 12px; padding: 16px; } .table-container { padding: 0 16px 16px; } }
</style>
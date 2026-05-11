<template>
  <div>
    <div class="page-card p-5">
      <div class="mb-5 flex items-start justify-between gap-4">
        <div>
          <h1 class="text-lg font-semibold text-black">Surat Keluar</h1>
          <p class="mt-1 text-xs text-slate-400">
            Untuk melihat/menambahkan data Surat Keluar
          </p>
        </div>

        <button
          @click="openModal"
          class="btn-primary inline-flex items-center justify-center"
          type="button"
        >
          + Buat Surat
        </button>
      </div>

      <div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div>
          <label class="field-label">Tanggal Awal</label>
          <input v-model="tanggalAwal" type="date" class="field-input" />
        </div>

        <div>
          <label class="field-label">Tanggal Akhir</label>
          <input v-model="tanggalAkhir" type="date" class="field-input" />
        </div>

        <div>
          <label class="field-label">Kategori</label>
          <select v-model.number="kategoriFilter" class="field-input">
            <option :value="null">Kategori</option>
            <option v-for="k in kategoriList" :key="k.id" :value="k.id">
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
              <th class="text-left">Perihal Surat (Keterangan)</th>
              <th class="text-left">Nomor Surat</th>
              <th class="text-left">Kategori</th>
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
                <span
                  :class="{
                    'status-pill status-approved': item.status === 'disetujui',
                    'status-pill status-waiting': item.status === 'menunggu' || item.status === 'disetujui_wakepsek',
                    'status-pill status-rejected': item.status === 'ditolak'
                  }"
                >
                  {{ item.status === 'disetujui_wakepsek' ? 'menunggu_kepsek' : item.status }}
                </span>
              </td>
              <td>{{ item.tanggal_dibuat }}</td>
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
              <td colspan="7" class="p-6 text-center text-sm text-slate-400">
                Belum ada data surat keluar.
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

    <!-- MODAL PILIH KATEGORI -->
    <div v-if="showKategoriModal" class="modal-overlay">
      <div class="kategori-modal-card">
        <div class="kategori-modal-header">
          <div>
            <h2 class="kategori-modal-title">Buat Surat</h2>
            <p class="kategori-modal-subtitle">Pilih kategori lalu lanjutkan ke halaman buat.</p>
          </div>
          <button @click="closeKategoriModal" class="modal-close" type="button">×</button>
        </div>

        <div class="kategori-modal-body">
          <label class="modal-label">Pilih Kategori</label>
          <select v-model.number="selectedKategori" class="modal-input">
            <option :value="null">Kategori</option>
            <option v-for="k in kategoriList" :key="k.id" :value="k.id">
              {{ k.nama }}
            </option>
          </select>

          <label class="modal-label mt-3">Tujuan Surat</label>
          <select v-model.number="selectedTujuanId" class="modal-input">
            <option v-for="t in tujuanList" :key="t.id" :value="t.id">{{ t.nama }}</option>
          </select>

          <div class="kategori-modal-actions">
            <button @click="closeKategoriModal" class="modal-secondary" type="button">Batal</button>
            <button
              @click="goToCreate"
              class="modal-submit"
              :class="{ 'modal-submit--disabled': !selectedKategori }"
              type="button"
            >
              Buat
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL PREVIEW PRINT -->
    <div v-if="showPreview" class="modal-overlay preview-overlay" @click.self="closePreview">
      <div class="preview-card">
        <div class="preview-header">
          <h3>Preview Surat</h3>
          <button @click="closePreview" class="modal-close">×</button>
        </div>
        <div class="preview-body" v-html="previewHtml"></div>
        <div class="preview-footer">
          <button @click="printPreview" class="btn-primary">🖨️ Print</button>
          <button @click="closePreview" class="btn-secondary">Tutup</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'

const config = useRuntimeConfig()
const token = useCookie('token')
const router = useRouter()

const kategoriFilter = ref(null)
const tanggalAwal = ref('')
const tanggalAkhir = ref('')
const showKategoriModal = ref(false)
const selectedKategori = ref(null)
const selectedTujuanId = ref(2)
const showPreview = ref(false)
const previewHtml = ref('')

const { data: suratData, refresh } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { jenis: 'keluar', kategori_id: kategoriFilter },
  headers: { Authorization: `Bearer ${token.value}` },
  watch: [kategoriFilter]
})

const { data: kategoriList } = await useFetch(`${config.public.apiBase}/kategori`, {
  headers: { Authorization: `Bearer ${token.value}` }
})

const { data: tujuanList } = await useFetch(`${config.public.apiBase}/tujuan`, {
  headers: { Authorization: `Bearer ${token.value}` }
})

const filteredData = computed(() => {
  const items = Array.isArray(suratData.value) ? suratData.value : []
  return items.filter((item) => {
    const tanggalItem = item?.tanggal_dibuat || ''
    const matchAwal = !tanggalAwal.value || tanggalItem >= tanggalAwal.value
    const matchAkhir = !tanggalAkhir.value || tanggalItem <= tanggalAkhir.value
    return matchAwal && matchAkhir
  })
})

const isApproved = (item) => item.status === 'disetujui'

const openModal = () => {
  selectedKategori.value = null
  selectedTujuanId.value = 2
  showKategoriModal.value = true
}

const closeKategoriModal = () => {
  showKategoriModal.value = false
}

const goToCreate = () => {
  if (!selectedKategori.value) return
  router.push({
    path: '/admin/surat-keluar/buat',
    query: {
      kategori: selectedKategori.value,
      tujuan_id: selectedTujuanId.value
    }
  })
}

const openEditModal = (item) => {
  if (item.status === 'disetujui') return
  router.push({
    path: '/admin/surat-keluar/buat',
    query: {
      edit: item.id,
      kategori: item.kategori_id
    }
  })
}

const removeSurat = async (item) => {
  if (isApproved(item)) return
  if (!confirm(`Hapus surat "${item.perihal}"?`)) return
  await $fetch(`${config.public.apiBase}/surat/${item.id}`, {
    method: 'DELETE',
    headers: { Authorization: `Bearer ${token.value}` }
  })
  await refresh()
}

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

// ✅ HELPER: Parse penandatangan dari format "Nama - Jabatan||NIP"
// Mendukung format lama "Nama - Jabatan" dan format baru "Nama - Jabatan||NIP"
const parsePenandatangan = (raw) => {
  if (!raw) return { nama: '-', jabatan: '-', nip: '-' }

  // Format baru: "Nama - Jabatan||NIP"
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

  // Format lama: "Nama - Jabatan"
  const dashIdx = raw.indexOf(' - ')
  if (dashIdx !== -1) {
    return {
      nama: raw.substring(0, dashIdx).trim(),
      jabatan: raw.substring(dashIdx + 3).trim(),
      nip: '-'
    }
  }

  // Tidak ada separator sama sekali
  return { nama: raw.trim(), jabatan: '-', nip: '-' }
}

// ==================== GENERATE HTML SURAT INFORMASI ====================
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
    <div class="meta-kiri">
      <table style="border: none;">
        <tr><td style="width:130px">Penyelenggara</td><td style="width:6px">:</td><td>${item.penyelenggara || '-'}</td></tr>
        <tr><td>Pengirim</td><td>:</td><td>${item.penyelenggara || '-'}</td></tr>
      </table>
    </div>
    <div class="meta-kanan">${tglSurat}</div>
  </div>

  <div class="isi">${item.isi_informasi || item.isi_pengumuman || '-'}</div>

  ${item.tanggal_acara ? `
  <div class="detail">
    <table style="border: none;">
      <tr><td style="width:90px">Hari/Tanggal</td><td style="width:10px">:</td><td>${hariAcara}, ${tglAcara}</td></tr>
      <tr><td>Tempat</td><td>:</td><td>${item.tempat || '-'}</td></tr>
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

// ==================== GENERATE HTML SURAT UNDANGAN ====================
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
    .ttd-nip { font-weight: normal; }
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
        <div class="bidang">BIDANG KEAHLIAN : 1. PENGEMBANGAN PERANGKAT LUNAK DAN GIM <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; 2. SENI DAN INDUSTRI KREATIF</div>
        <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
        <div class="kontak">E-mail : smkn71jakarta@gmail.com &nbsp;&nbsp; Website : https://smkn71jakarta.sch.id</div>
      </div>
    </div>
    <div class="kodepos-row">Kode Pos : 13910</div>
    <hr class="garis-tebal"><hr class="garis-tipis">

    <div class="meta-surat">
      <div class="meta-kiri">
        <table>
          <tr><td>Penyelenggara</td><td>:</td><td>${item.penyelenggara || '-'}</td></tr>
          <tr><td>Sifat Surat</td><td>:</td><td>Penting</td></tr>
          <tr><td>Nomor Surat</td><td>:</td><td>${item.nomor_surat || '-'}</td></tr>
          <tr><td>Perihal</td><td>:</td><td>${item.perihal || item.nama_acara || '-'}</td></tr>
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
        <tr><td>Hari/Tanggal</td><td>: ${hariAcara}, ${tglAcara}</td></tr>
        <tr><td>Pukul</td><td>: ${item.waktu || '08.00'} WIB</td></tr>
        <tr><td>Tempat</td><td>: ${item.tempat || 'Aula SMK Negeri 71 Jakarta'}</td></tr>
        <tr><td>Agenda</td><td>: ${item.agenda || item.perihal || '-'}</td></tr>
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
        <div class="ttd-nip">NIP. 12345678901</div>
      </div>
      <div class="ttd-box">
        <div>${hariTtd}, ${tglSurat}</div>
        <div>${jabatanPenandatangan}</div>
        <div class="ttd-space"></div>
        <div class="ttd-nama">${namaPenandatangan}</div>
        <div class="ttd-nip">NIP. ${nipPenandatangan}</div>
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
    .ttd-nip { font-weight: normal; }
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
        <div class="bidang">BIDANG KEAHLIAN : 1. PENGEMBANGAN PERANGKAT LUNAK DAN GIM <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; 2. SENI DAN INDUSTRI KREATIF</div>
        <div class="alamat">Jl. Radjiman Widyodiningrat Pulo Jahe, Cakung, Jakarta Timur</div>
        <div class="kontak">E-mail : smkn71jakarta@gmail.com &nbsp;&nbsp; Website : https://smkn71jakarta.sch.id</div>
      </div>
    </div>
    <div class="kodepos-row">Kode Pos : 13910</div>
    <hr class="garis-tebal"><hr class="garis-tipis">

    <div class="judul-pengumuman"><h2>PENGUMUMAN</h2></div>

    <div class="meta-surat">
      <div class="meta-kiri">
        <table>
          <tr><td>Nomor Surat</td><td>:</td><td>${item.nomor_surat || '-'}</td></tr>
          <tr><td>Perihal</td><td>:</td><td>${item.perihal || '-'}</td></tr>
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

    ${item.tanggal_acara ? `
    <div class="detail">
      <table style="border: none;">
        <tr><td style="width:90px">Hari/Tanggal</td><td style="width:10px">:</td><td>${hariAcara}, ${tglAcara}</td></tr>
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
        <div class="ttd-nip">NIP. 12345678901</div>
      </div>
      <div class="ttd-box">
        <div>${hariTtd}, ${tglSurat}</div>
        <div>${jabatanPenandatangan}</div>
        <div class="ttd-space"></div>
        <div class="ttd-nama">${namaPenandatangan}</div>
        <div class="ttd-nip">NIP. ${nipPenandatangan}</div>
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
    .kop-text .sekolah { font-size: 16pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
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
        <p>b. Bahwa berdasarkan ${item.isi_pengumuman || 'pertimbangan mutasi'}, perlu dilakukan mutasi tugas mengajar;</p>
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
      dipindahkan tugasnya menjadi guru mata pelajaran ${item.mapel_baru || '-'} di ${item.sekolah_tujuan || '-'}, yang beralamat
      di ${item.alamat_sekolah_tujuan || '-'}.
    </div>

    <div class="paragraf">
      Mutasi ini mulai berlaku terhitung sejak tanggal ${item.tmt ? formatTanggalIndonesia(item.tmt) : '-'}, berdasarkan Surat Keputusan Nomor ${item.nomor_sk || '-'}.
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

const printSurat = async (item) => {
  if (!isApproved(item)) {
    alert('Surat belum disetujui!')
    return
  }
  
  if (item.file && item.file.toLowerCase().endsWith('.pdf')) {
    const fileUrl = `${config.public.apiBase.replace('/api', '')}/storage/${item.file}`
    window.open(fileUrl, '_blank')
    return
  }
  
  const kategoriNama = item.kategori?.nama?.toLowerCase() || ''
  let html = ''
  
  if (kategoriNama.includes('undangan')) {
    html = generateSuratUndanganHtml(item)
  } else if (kategoriNama.includes('pengumuman')) {
    html = generateSuratPengumumanHtml(item)
  } else if (kategoriNama.includes('informasi')) {
    html = generateSuratInformasiHtml(item)
  } else if (kategoriNama.includes('mutasi')) {
    html = generateSuratMutasiHtml(item)
  } else {
    alert('Template surat untuk kategori ini belum tersedia.')
    return
  }
  
  previewHtml.value = html
  showPreview.value = true
}

const closePreview = () => {
  showPreview.value = false
  previewHtml.value = ''
}

const printPreview = () => {
  const printWin = window.open('', '_blank')
  printWin.document.write(previewHtml.value)
  printWin.document.close()
  printWin.onload = () => {
    setTimeout(() => { printWin.print() }, 500)
  }
}
</script>

<style scoped>
.field-label { display: block; margin-bottom: 6px; font-size: 12px; color: #000000; }
.field-input { width: 100%; height: 38px; border-radius: 8px; border: 1px solid #fde8d2; background: #fffaf3; padding: 0 12px; font-size: 12px; color: #000000; }
.field-input:focus { outline: none; border-color: #4b6bc7; }
.btn-primary { height: 36px; border-radius: 8px; background: #2563eb; padding: 0 14px; font-size: 12px; color: #f8fafc; border: none; cursor: pointer; }
.btn-primary:hover { background: #1d4ed8; }
.btn-secondary { height: 36px; border-radius: 8px; background: #9ca3af; padding: 0 14px; font-size: 12px; color: white; border: none; cursor: pointer; }
.modal-overlay { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.55); z-index: 50; padding: 20px; }
.kategori-modal-card { width: 100%; max-width: 420px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 24px; box-shadow: 0 30px 80px rgba(15,23,42,0.08); overflow: hidden; }
.kategori-modal-header { display: flex; align-items: center; justify-content: space-between; padding: 18px 20px 12px; border-bottom: 1px solid #e2e8f0; }
.kategori-modal-title { font-size: 16px; font-weight: 700; color: #0f172a; }
.kategori-modal-subtitle { margin-top: 4px; font-size: 12px; color: #94a3b8; }
.kategori-modal-body { display: flex; flex-direction: column; gap: 16px; padding: 18px 20px 22px; }
.kategori-modal-actions { display: flex; justify-content: flex-end; gap: 12px; }
.modal-submit--disabled { opacity: 0.5; cursor: not-allowed; }
.modal-label { display: block; margin-bottom: 7px; font-size: 11px; font-weight: 600; color: #374151; }
.modal-input { width: 100%; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a; font-size: 12px; height: 40px; padding: 0 12px; }
.modal-secondary, .modal-submit { min-width: 96px; height: 36px; border-radius: 8px; padding: 0 16px; font-size: 12px; font-weight: 600; border: none; cursor: pointer; }
.modal-secondary { background: #e5e7eb; color: #374151; }
.modal-submit { background: #2563eb; color: white; }
.modal-close { border: none; background: transparent; color: #0f172a; font-size: 24px; line-height: 1; cursor: pointer; }
.status-pill { display: inline-flex; align-items: center; justify-content: center; min-width: 86px; border-radius: 6px; padding: 4px 8px; font-size: 10px; font-weight: 600; }
.status-approved { background: rgba(34,197,94,0.22); color: #166534; }
.status-waiting { background: rgba(250,204,21,0.18); color: #92400e; }
.status-rejected { background: rgba(248,113,113,0.18); color: #991b1b; }
.table-action { border-radius: 6px; padding: 5px 9px; font-size: 11px; color: white; border: none; cursor: pointer; }
.table-action:disabled { cursor: not-allowed; opacity: 0.5; }
.pagination-btn, .pagination-active { height: 30px; min-width: 30px; border-radius: 6px; padding: 0 10px; font-size: 12px; border: none; cursor: pointer; }
.pagination-btn { background: #e5e7eb; color: #374151; }
.pagination-active { background: #2563eb; color: white; }
.preview-overlay .preview-card { width: 800px; max-width: 90vw; max-height: 90vh; background: white; border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; }
.preview-header { padding: 16px 20px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; }
.preview-body { flex: 1; overflow-y: auto; padding: 20px; background: white; }
.preview-footer { padding: 16px 20px; border-top: 1px solid #e5e7eb; display: flex; gap: 12px; justify-content: flex-end; }
</style>
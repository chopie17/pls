<script setup>
import { ref, computed, watch } from 'vue'
import { useRouter } from 'vue-router'

const config = useRuntimeConfig()
const kategori = ref(null)
const tanggalAwal = ref('')
const tanggalAkhir = ref('')
const router = useRouter()

const showKategoriModal = ref(false)
const showFormView = ref(false)
const isSubmitting = ref(false)
const submitError = ref('')
const isEditMode = ref(false)
const editingId = ref(null)
const selectedFileName = ref('Tidak ada file yang dipilih')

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
  judul_pengumuman: '',
  penandatangan: '',
  isi_pengumuman: '',
  tanggal_mulai: today(),
  tanggal_selesai: '',
  jenis_ttd: 'basah',
  file: null
})

const { data, refresh } = await useFetch(`${config.public.apiBase}/surat`, {
  query: {
    jenis: 'keluar',
    kategori_id: kategori
  },
  watch: [kategori]
})

const { data: kategoriList } = await useFetch(`${config.public.apiBase}/kategori`)

const nextNomorSurat = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []
  const maxNomor = items.reduce((max, item) => {
    const current = Number.parseInt(item?.nomor_surat, 10)
    return Number.isNaN(current) ? max : Math.max(max, current)
  }, 0)

  return formatNomorSurat(maxNomor + 1)
})

const filteredData = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []

  return items.filter((item) => {
    const tanggalItem = item?.tanggal_dibuat || ''
    const matchAwal = !tanggalAwal.value || tanggalItem >= tanggalAwal.value
    const matchAkhir = !tanggalAkhir.value || tanggalItem <= tanggalAkhir.value
    return matchAwal && matchAkhir
  })
})

const kategoriAktif = computed(() =>
  (kategoriList.value || []).find((item) => item.id === form.value.kategori_id) || null
)

const namaKategoriAktif = computed(() => kategoriAktif.value?.nama?.toLowerCase?.() || '')
const isKategoriDipilih = computed(() => form.value.kategori_id !== null && form.value.kategori_id !== '')
const isPengumuman = computed(() => namaKategoriAktif.value.includes('pengumuman'))
const modalTitle = computed(() => {
  if (!isKategoriDipilih.value) {
    return isEditMode.value ? 'Edit Surat' : 'Pilih Kategori Surat'
  }

  return isPengumuman.value
    ? `${isEditMode.value ? 'Edit' : 'Buat'} Surat Pengumuman`
    : `${isEditMode.value ? 'Edit' : 'Buat'} Surat Keluar`
})

const resetForm = () => {
  form.value = {
    nomor_surat: nextNomorSurat.value,
    perihal: '',
    kategori_id: null,
    tanggal_dibuat: today(),
    judul_pengumuman: '',
    penandatangan: '',
    isi_pengumuman: '',
    tanggal_mulai: today(),
    tanggal_selesai: '',
    jenis_ttd: 'basah',
    file: null
  }
  isEditMode.value = false
  editingId.value = null
  submitError.value = ''
  selectedFileName.value = 'Tidak ada file yang dipilih'
}

const goToCreate = () => {
  if (!kategori.value) {
    window.alert('Pilih kategori surat terlebih dahulu.')
    return
  }

  router.push({
    path: '/surat-keluar/buat',
    query: {
      kategori: String(kategori.value)
    }
  })
}

const openModal = () => {
  resetForm()
  showKategoriModal.value = true
}

const closeKategoriModal = () => {
  showKategoriModal.value = false
}

const openFormView = () => {
  if (!isKategoriDipilih.value) {
    return
  }

  submitError.value = ''
  showKategoriModal.value = false
  showFormView.value = true
}

const closeFormView = () => {
  showFormView.value = false
}

const backToKategori = () => {
  if (isEditMode.value) {
    closeFormView()
    resetForm()
    return
  }

  showFormView.value = false
  showKategoriModal.value = true
}

const openEditModal = (item) => {
  if (item.status === 'disetujui') {
    return
  }

  isEditMode.value = true
  editingId.value = item.id
  submitError.value = ''
  form.value = {
    nomor_surat: item.nomor_surat || '',
    perihal: item.perihal || '',
    kategori_id: item.kategori_id ?? item.kategori?.id ?? null,
    tanggal_dibuat: item.tanggal_dibuat || today(),
    judul_pengumuman: item.judul_pengumuman || item.perihal || '',
    penandatangan: item.penandatangan || '',
    isi_pengumuman: item.isi_pengumuman || '',
    tanggal_mulai: item.tanggal_mulai || item.tanggal_dibuat || today(),
    tanggal_selesai: item.tanggal_selesai || '',
    jenis_ttd: item.jenis_ttd || 'basah',
    file: null
  }
  selectedFileName.value = 'Tidak ada file yang dipilih'
  showKategoriModal.value = false
  showFormView.value = true
}

const handleFileChange = (event) => {
  const file = event.target.files?.[0] || null
  form.value.file = file
  selectedFileName.value = file ? file.name : 'Tidak ada file yang dipilih'
}

const isApproved = (item) => item.status === 'disetujui'

const getCompiledPerihal = () => {
  if (isPengumuman.value) {
    return form.value.judul_pengumuman || form.value.perihal
  }

  return form.value.perihal
}

const submit = async () => {
  if (isSubmitting.value || !isKategoriDipilih.value) {
    return
  }

  isSubmitting.value = true
  submitError.value = ''
  const compiledPerihal = getCompiledPerihal()

  const formData = new FormData()
  formData.append('nomor_surat', String(form.value.nomor_surat || nextNomorSurat.value))
  formData.append('perihal', compiledPerihal)
  formData.append('tanggal_dibuat', form.value.tanggal_dibuat)
  formData.append('jenis', 'keluar')

  if (form.value.kategori_id !== null && form.value.kategori_id !== '') {
    formData.append('kategori_id', String(form.value.kategori_id))
  }

  // Field tambahan untuk surat pengumuman
  if (isPengumuman.value) {
    if (form.value.judul_pengumuman) {
      formData.append('judul_pengumuman', form.value.judul_pengumuman)
    }
    if (form.value.isi_pengumuman) {
      formData.append('isi_pengumuman', form.value.isi_pengumuman)
    }
    if (form.value.penandatangan) {
      formData.append('penandatangan', form.value.penandatangan)
    }
    if (form.value.tanggal_mulai) {
      formData.append('tanggal_mulai', form.value.tanggal_mulai)
    }
    if (form.value.tanggal_selesai) {
      formData.append('tanggal_selesai', form.value.tanggal_selesai)
    }
    if (form.value.jenis_ttd) {
      formData.append('jenis_ttd', form.value.jenis_ttd)
    }
  }

  if (form.value.file) {
    formData.append('file', form.value.file)
  }

  try {
    if (isEditMode.value) {
      await $fetch(`${config.public.apiBase}/surat/${editingId.value}`, {
        method: 'PUT',
        body: {
          nomor_surat: String(form.value.nomor_surat || nextNomorSurat.value),
          perihal: compiledPerihal,
          kategori_id: form.value.kategori_id,
          tanggal_dibuat: form.value.tanggal_dibuat,
          jenis: 'keluar',
          // Field tambahan untuk surat pengumuman
          ...(isPengumuman.value && {
            judul_pengumuman: form.value.judul_pengumuman,
            isi_pengumuman: form.value.isi_pengumuman,
            penandatangan: form.value.penandatangan,
            tanggal_mulai: form.value.tanggal_mulai,
            tanggal_selesai: form.value.tanggal_selesai,
            jenis_ttd: form.value.jenis_ttd
          })
        },
        timeout: 10000
      })
    } else {
      await $fetch(`${config.public.apiBase}/surat`, {
        method: 'POST',
        body: formData,
        timeout: 10000
      })
    }

    closeFormView()
    resetForm()
    await refresh()
  } catch (error) {
    submitError.value =
      error?.data?.message ||
      error?.message ||
      'Gagal menyimpan surat keluar.'
  } finally {
    isSubmitting.value = false
  }
}

const removeSurat = async (item) => {
  if (isApproved(item)) {
    return
  }

  const confirmed = window.confirm(`Hapus surat "${item.perihal}"?`)
  if (!confirmed) {
    return
  }

  try {
    await $fetch(`${config.public.apiBase}/surat/${item.id}`, {
      method: 'DELETE',
      timeout: 10000
    })
    await refresh()
  } catch (error) {
    window.alert(error?.data?.message || error?.message || 'Gagal menghapus surat.')
  }
}

const printSurat = async (item) => {
  if (!isApproved(item)) {
    return
  }

  const printWindow = window.open('', '_blank', 'width=900,height=700')
  if (!printWindow) {
    window.alert('Popup diblokir browser. Izinkan popup untuk mencetak surat.')
    return
  }

  // Jika ada file Word, coba convert ke HTML
  if (item.file && (item.file.toLowerCase().endsWith('.docx') || item.file.toLowerCase().endsWith('.doc'))) {
    try {
      // Load mammoth.js dari CDN
      await new Promise((resolve, reject) => {
        const script = document.createElement('script')
        script.src = 'https://unpkg.com/mammoth@1.6.0/mammoth.browser.min.js'
        script.onload = resolve
        script.onerror = reject
        document.head.appendChild(script)
      })

      // Download file Word
      const response = await fetch(`${config.public.apiBase.replace('/api', '')}/storage/${item.file}`)
      if (!response.ok) {
        throw new Error('Gagal download file')
      }
      const arrayBuffer = await response.arrayBuffer()

      // Convert DOCX ke HTML
      const result = await window.mammoth.convertToHtml({ arrayBuffer })
      const htmlContent = result.value

      printWindow.document.write(`
        <html>
          <head>
            <title>Cetak Surat ${item.nomor_surat || ''}</title>
            <style>
              @page {
                size: A4;
                margin: 2cm;
              }
              body {
                font-family: 'Times New Roman', Times, serif;
                font-size: 12pt;
                line-height: 1.5;
                color: #000;
                margin: 0;
                padding: 0;
              }
              .word-content {
                margin: 0;
                padding: 0;
              }
              .word-content * {
                max-width: 100%;
              }
              @media print {
                body { print-color-adjust: exact; }
              }
            </style>
          </head>
          <body>
            <div class="word-content">
              ${htmlContent}
            </div>
          </body>
        </html>
      `)
    } catch (error) {
      console.error('Error converting Word file:', error)
      // Fallback ke template default jika gagal convert
      const kategoriNama = item.kategori?.nama || item.kategori || '-'

      printWindow.document.write(`
        <html>
          <head>
            <title>Cetak Surat ${item.nomor_surat || ''}</title>
            <style>
              @page {
                size: A4;
                margin: 2cm;
              }
              body {
                font-family: 'Times New Roman', Times, serif;
                font-size: 12pt;
                line-height: 1.5;
                color: #000;
                margin: 0;
                padding: 0;
              }
              .header {
                text-align: center;
                margin-bottom: 2cm;
              }
              .header h1 {
                font-size: 18pt;
                font-weight: bold;
                margin: 0;
                text-transform: uppercase;
              }
              .header p {
                margin: 5pt 0;
                font-size: 11pt;
              }
              .content {
                margin: 1cm 0;
              }
              .surat-info {
                margin-bottom: 1cm;
              }
              .surat-info table {
                width: 100%;
                border: none;
              }
              .surat-info td {
                padding: 5pt 0;
                vertical-align: top;
              }
              .surat-info td:first-child {
                width: 150pt;
                font-weight: bold;
              }
              .isi-surat {
                text-align: justify;
                margin: 1cm 0;
                text-indent: 2cm;
              }
              .footer {
                margin-top: 2cm;
                text-align: right;
              }
              .ttd {
                margin-top: 1cm;
                text-align: center;
              }
              .ttd-line {
                border-bottom: 1px solid #000;
                width: 200pt;
                margin: 0 auto 5pt;
              }
              @media print {
                body { print-color-adjust: exact; }
              }
            </style>
          </head>
          <body>
            <div class="header">
              <h1>PEMERINTAH KABUPATEN [NAMA KABUPATEN]</h1>
              <p>DINAS [NAMA DINAS]</p>
              <p>Jl. [ALAMAT] Telp. [NOMOR TELEPON]</p>
              <p>[KOTA] - [KODE POS]</p>
            </div>

            <div class="surat-info">
              <table>
                <tr>
                  <td>Nomor</td>
                  <td>: ${item.nomor_surat || '-'}</td>
                </tr>
                <tr>
                  <td>Lampiran</td>
                  <td>: -</td>
                </tr>
                <tr>
                  <td>Perihal</td>
                  <td>: ${item.perihal || '-'}</td>
                </tr>
                <tr>
                  <td>Kepada</td>
                  <td>: Yth. [PENERIMA]</td>
                </tr>
                <tr>
                  <td>Dari</td>
                  <td>: Kepala Dinas [NAMA DINAS]</td>
                </tr>
              </table>
            </div>

            <div class="content">
              <p class="isi-surat">
                Dengan hormat,<br><br>
                Sehubungan dengan ${item.perihal || 'surat keluar'}, dengan ini kami sampaikan bahwa surat tersebut telah disetujui dan dapat diproses lebih lanjut.
              </p>

              <p class="isi-surat">
                Demikian surat ini dibuat untuk dapat dipergunakan sebagaimana mestinya.
              </p>
            </div>

            <div class="footer">
              <p>[KOTA], ${new Date(item.tanggal_dibuat || Date.now()).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}</p>
              <p>Kepala Dinas [NAMA DINAS]</p>
            </div>

            <div class="ttd">
              <div class="ttd-line"></div>
              <p>[NAMA KEPALA DINAS]</p>
              <p>NIP. [NOMOR NIP]</p>
            </div>
          </body>
        </html>
      `)
    }
  } else {
    // Template default untuk surat tanpa file Word
    const kategoriNama = item.kategori?.nama || item.kategori || '-'

    printWindow.document.write(`
      <html>
        <head>
          <title>Cetak Surat ${item.nomor_surat || ''}</title>
          <style>
            @page {
              size: A4;
              margin: 2cm;
            }
            body {
              font-family: 'Times New Roman', Times, serif;
              font-size: 12pt;
              line-height: 1.5;
              color: #000;
              margin: 0;
              padding: 0;
            }
            .header {
              text-align: center;
              margin-bottom: 2cm;
            }
            .header h1 {
              font-size: 18pt;
              font-weight: bold;
              margin: 0;
              text-transform: uppercase;
            }
            .header p {
              margin: 5pt 0;
              font-size: 11pt;
            }
            .content {
              margin: 1cm 0;
            }
            .surat-info {
              margin-bottom: 1cm;
            }
            .surat-info table {
              width: 100%;
              border: none;
            }
            .surat-info td {
              padding: 5pt 0;
              vertical-align: top;
            }
            .surat-info td:first-child {
              width: 150pt;
              font-weight: bold;
            }
            .isi-surat {
              text-align: justify;
              margin: 1cm 0;
              text-indent: 2cm;
            }
            .footer {
              margin-top: 2cm;
              text-align: right;
            }
            .ttd {
              margin-top: 1cm;
              text-align: center;
            }
            .ttd-line {
              border-bottom: 1px solid #000;
              width: 200pt;
              margin: 0 auto 5pt;
            }
            @media print {
              body { print-color-adjust: exact; }
            }
          </style>
        </head>
        <body>
          <div class="header">
            <h1>PEMERINTAH KABUPATEN [NAMA KABUPATEN]</h1>
            <p>DINAS [NAMA DINAS]</p>
            <p>Jl. [ALAMAT] Telp. [NOMOR TELEPON]</p>
            <p>[KOTA] - [KODE POS]</p>
          </div>

          <div class="surat-info">
            <table>
              <tr>
                <td>Nomor</td>
                <td>: ${item.nomor_surat || '-'}</td>
              </tr>
              <tr>
                <td>Lampiran</td>
                <td>: -</td>
              </tr>
              <tr>
                <td>Perihal</td>
                <td>: ${item.perihal || '-'}</td>
              </tr>
              <tr>
                <td>Kepada</td>
                <td>: Yth. [PENERIMA]</td>
              </tr>
              <tr>
                <td>Dari</td>
                <td>: Kepala Dinas [NAMA DINAS]</td>
              </tr>
            </table>
          </div>

          <div class="content">
            <p class="isi-surat">
              Dengan hormat,<br><br>
              Sehubungan dengan ${item.perihal || 'surat keluar'}, dengan ini kami sampaikan bahwa surat tersebut telah disetujui dan dapat diproses lebih lanjut.
            </p>

            <p class="isi-surat">
              Demikian surat ini dibuat untuk dapat dipergunakan sebagaimana mestinya.
            </p>
          </div>

          <div class="footer">
            <p>[KOTA], ${new Date(item.tanggal_dibuat || Date.now()).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}</p>
            <p>Kepala Dinas [NAMA DINAS]</p>
          </div>

          <div class="ttd">
            <div class="ttd-line"></div>
            <p>[NAMA KEPALA DINAS]</p>
            <p>NIP. [NOMOR NIP]</p>
          </div>
        </body>
      </html>
    `)
  }

  printWindow.document.close()
  printWindow.focus()
  printWindow.print()
}

watch(
  nextNomorSurat,
  (value) => {
    if (!showFormView.value || !form.value.nomor_surat) {
      form.value.nomor_surat = value
    }
  },
  { immediate: true }
)

watch(
  () => form.value.judul_pengumuman,
  (value) => {
    if (isPengumuman.value) {
      form.value.perihal = value
    }
  }
)
</script>

<template>
  <div>
    <template v-if="!showFormView">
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
          <select v-model.number="kategori" class="field-input">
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
                    'status-pill status-waiting': item.status === 'menunggu',
                    'status-pill status-rejected': item.status === 'ditolak'
                  }"
                >
                  {{ item.status }}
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

    <div v-if="showKategoriModal" class="modal-overlay">
      <div class="kategori-modal-card">
        <div class="kategori-modal-header">
          <div>
            <h2 class="kategori-modal-title">Buat Surat</h2>
            <p class="kategori-modal-subtitle">Pilih kategori lalu lanjutkan ke halaman buat.</p>
          </div>
          <button @click="closeKategoriModal" class="modal-close" type="button" aria-label="Tutup modal">×</button>
        </div>

        <div class="kategori-modal-body">
          <label class="modal-label">Pilih Kategori</label>
          <select v-model.number="kategori" class="modal-input">
            <option :value="null">Kategori</option>
            <option v-for="k in kategoriList" :key="k.id" :value="k.id">
              {{ k.nama }}
            </option>
          </select>

          <div class="kategori-modal-actions">
            <button @click="closeKategoriModal" class="modal-secondary" type="button">Batal</button>
            <button
              @click="goToCreate"
              class="modal-submit"
              :class="{ 'modal-submit--disabled': !kategori }"
              type="button"
            >
              Buat
            </button>
          </div>
        </div>
      </div>
    </div>
    </template>

    <div v-if="showFormView" class="surat-form-view">
      <div class="surat-form-header">
        <div>
          <h2 class="surat-form-title">{{ modalTitle }}</h2>
          <p class="surat-form-subtitle">Lengkapi data surat sebelum disimpan.</p>
        </div>
      </div>

      <div class="form-grid form-grid--single">
        <div>
          <label class="modal-label">Nomor Surat</label>
          <input v-model="form.nomor_surat" class="modal-input" placeholder="---" readonly />
        </div>
      </div>

      <div class="form-grid">
        <div>
          <label class="modal-label">Perihal Surat</label>
          <input
            v-model="form.perihal"
            :placeholder="isPengumuman ? 'Judul/Keterangan' : 'Masukkan perihal surat'"
            class="modal-input"
          />
        </div>

        <div>
          <label class="modal-label">Tanggal Dibuat</label>
          <div class="input-with-icon">
            <input v-model="form.tanggal_dibuat" type="date" class="modal-input" />
            <span class="input-icon">&#128197;</span>
          </div>
        </div>
      </div>

      <template v-if="isPengumuman">
        <div class="form-grid">
          <div>
            <label class="modal-label">Ditandatangani Oleh</label>
            <select v-model="form.penandatangan" class="modal-input">
              <option value="">Nama - Jabatan</option>
              <option value="Kepala Sekolah">Kepala Sekolah</option>
              <option value="Wakil Kepala Sekolah">Wakil Kepala Sekolah</option>
              <option value="Kepala Tata Usaha">Kepala Tata Usaha</option>
            </select>
          </div>

          <div>
            <label class="modal-label">Judul Pengumuman</label>
            <input
              v-model="form.judul_pengumuman"
              placeholder="Judul Surat"
              class="modal-input"
            />
          </div>
        </div>

        <div class="form-grid form-grid--single">
          <div>
            <label class="modal-label">Isi Pengumuman</label>
            <textarea
              v-model="form.isi_pengumuman"
              class="modal-textarea"
              placeholder="Isi Surat"
            />
          </div>
        </div>

        <div class="form-grid">
          <div>
            <label class="modal-label">Tanggal Mulai</label>
            <div class="input-with-icon">
              <input v-model="form.tanggal_mulai" type="date" class="modal-input" />
              <span class="input-icon">&#128197;</span>
            </div>
          </div>

          <div>
            <label class="modal-label">Tanggal Selesai</label>
            <div class="input-with-icon">
              <input v-model="form.tanggal_selesai" type="date" class="modal-input" />
              <span class="input-icon">&#128197;</span>
            </div>
          </div>
        </div>

        <div>
          <label class="modal-label">Pilih TTD</label>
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
        </div>
      </template>

      <div>
        <label class="modal-label">File Lampiran</label>
        <label class="file-picker">
          <span class="file-picker__button">Pilih file</span>
          <span class="file-picker__name">{{ selectedFileName }}</span>
          <input type="file" class="hidden" @change="handleFileChange" />
        </label>
        <p class="modal-hint">Format: jpg/jpeg/png/pdf/docx/xlsx</p>
      </div>

      <p v-if="submitError" class="modal-error">{{ submitError }}</p>

      <div class="modal-actions">
        <button @click="backToKategori" class="modal-secondary" type="button">
          Kembali
        </button>
        <button @click="submit" class="modal-submit" :disabled="isSubmitting" type="button">
          {{ isSubmitting ? 'Menyimpan...' : (isEditMode ? 'Simpan' : 'Buat') }}
        </button>
      </div>
    </div>

  </div>
</template>

<style scoped>
.field-label {
  display: block;
  margin-bottom: 6px;
  font-size: 12px;
  color: #000000;
}

.field-input {
  width: 100%;
  height: 38px;
  border-radius: 8px;
  border: 1px solid #fde8d2;
  background: #fffaf3;
  padding: 0 12px;
  font-size: 12px;
  color: #000000;
}

.field-input:focus {
  outline: none;
  border-color: #4b6bc7;
}

.btn-primary {
  height: 36px;
  border-radius: 8px;
  background: #2563eb;
  padding: 0 14px;
  font-size: 12px;
  color: #f8fafc;
}

.btn-primary:hover {
  background: #1d4ed8;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.55);
  z-index: 50;
  padding: 20px;
}

.kategori-modal-card {
  width: 100%;
  max-width: 420px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 24px;
  box-shadow: 0 30px 80px rgba(15, 23, 42, 0.08);
  overflow: hidden;
}

.kategori-modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px 20px 12px;
  border-bottom: 1px solid #e2e8f0;
}

.kategori-modal-title {
  font-size: 16px;
  font-weight: 700;
  color: #0f172a;
}

.kategori-modal-subtitle {
  margin-top: 4px;
  font-size: 12px;
  color: #94a3b8;
}

.kategori-modal-body {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 18px 20px 22px;
}

.kategori-modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.modal-submit--disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 86px;
  border-radius: 6px;
  padding: 4px 8px;
  font-size: 10px;
  font-weight: 600;
}

.status-approved {
  background: rgba(34, 197, 94, 0.22);
  color: #166534;
}

.status-waiting {
  background: rgba(250, 204, 21, 0.18);
  color: #92400e;
}

.status-rejected {
  background: rgba(248, 113, 113, 0.18);
  color: #991b1b;
}

.table-action {
  border-radius: 6px;
  padding: 5px 9px;
  font-size: 11px;
  color: white;
}

.table-action:disabled {
  cursor: not-allowed;
}

.table-action-disabled {
  opacity: 0.45;
}

.pagination-btn,
.pagination-active {
  height: 30px;
  min-width: 30px;
  border-radius: 6px;
  padding: 0 10px;
  font-size: 12px;
}

.pagination-btn {
  background: #1d2740;
  color: #cbd5e1;
}

.pagination-active {
  background: #314a87;
  color: white;
}

.surat-form-view {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.surat-form-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
}

.surat-form-title {
  font-size: 20px;
  font-weight: 700;
  color: #f8fafc;
}

.surat-form-subtitle {
  margin-top: 4px;
  font-size: 12px;
  color: #8fa4cc;
}

.kategori-modal-card {
  width: 100%;
  max-width: 425px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  box-shadow: 0 24px 80px rgba(15, 23, 42, 0.08);
}

.kategori-modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 14px 12px;
  border-bottom: 1px solid rgba(55, 65, 81, 0.55);
}

.kategori-modal-title {
  font-size: 13px;
  font-weight: 600;
  color: #0f172a;
}

.modal-close {
  border: none;
  background: transparent;
  color: #0f172a;
  font-size: 24px;
  line-height: 1;
  cursor: pointer;
}

.kategori-modal-body {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 12px 14px 14px;
}

.kategori-modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.form-grid--single {
  grid-template-columns: minmax(0, 1fr);
}

.modal-label {
  display: block;
  margin-bottom: 7px;
  font-size: 11px;
  font-weight: 600;
  color: #d1d5db;
}

.modal-input,
.modal-textarea {
  width: 100%;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
  color: #0f172a;
  font-size: 12px;
}

.modal-input {
  height: 40px;
  padding: 0 12px;
}

.modal-textarea {
  min-height: 88px;
  resize: vertical;
  padding: 12px;
}

.modal-input:focus,
.modal-textarea:focus {
  outline: none;
  border-color: #334a78;
  box-shadow: 0 0 0 1px rgba(71, 85, 105, 0.35);
}

.input-with-icon {
  position: relative;
}

.input-icon {
  position: absolute;
  top: 50%;
  right: 12px;
  transform: translateY(-50%);
  font-size: 14px;
  color: #94a3b8;
  pointer-events: none;
}

.file-picker {
  display: flex;
  align-items: center;
  overflow: hidden;
  height: 40px;
  border-radius: 8px;
  border: 1px solid #24314f;
  background: #18233d;
  cursor: pointer;
}

.file-picker__button {
  display: inline-flex;
  align-items: center;
  height: 100%;
  padding: 0 14px;
  background: #233252;
  color: #f8fafc;
  font-size: 12px;
}

.file-picker__name {
  flex: 1;
  min-width: 0;
  padding: 0 12px;
  font-size: 12px;
  color: #cbd5e1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.radio-group {
  display: flex;
  gap: 18px;
  padding-top: 2px;
}

.radio-option {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: #e2e8f0;
}

.modal-hint {
  margin-top: 7px;
  font-size: 10px;
  color: #94a3b8;
}

.modal-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 4px;
}

.modal-secondary,
.modal-submit {
  min-width: 96px;
  height: 36px;
  border-radius: 8px;
  padding: 0 16px;
  font-size: 12px;
  font-weight: 600;
}

.modal-secondary {
  background: #2a3652;
  color: #f8fafc;
}

.modal-submit {
  background: #101a31;
  color: #f8fafc;
}

.modal-submit--auto {
  width: auto;
}

.modal-submit:disabled {
  cursor: wait;
  opacity: 0.75;
}

.modal-error {
  font-size: 11px;
  color: #fca5a5;
}

@media (max-width: 768px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .modal-actions {
    flex-direction: column-reverse;
    align-items: stretch;
  }

  .modal-secondary,
  .modal-submit {
    width: 100%;
  }

  .kategori-modal-actions {
    flex-direction: column-reverse;
  }
}
</style>

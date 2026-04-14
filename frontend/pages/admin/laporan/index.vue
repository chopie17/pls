<script setup>
import { useRuntimeConfig } from '#imports'

const config = useRuntimeConfig()
const selectedYear = ref(String(new Date().getFullYear()))
const selectedMonth = ref(String(new Date().getMonth() + 1).padStart(2, '0'))

const monthOptions = [
  { label: 'Januari', value: '01' },
  { label: 'Februari', value: '02' },
  { label: 'Maret', value: '03' },
  { label: 'April', value: '04' },
  { label: 'Mei', value: '05' },
  { label: 'Juni', value: '06' },
  { label: 'Juli', value: '07' },
  { label: 'Agustus', value: '08' },
  { label: 'September', value: '09' },
  { label: 'Oktober', value: '10' },
  { label: 'November', value: '11' },
  { label: 'Desember', value: '12' }
]

const yearOptions = computed(() => {
  const currentYear = new Date().getFullYear()
  return Array.from({ length: 6 }, (_, index) => String(currentYear - index))
})

const { data, refresh } = await useFetch(`${config.public.apiBase}/surat`)

const reportRows = computed(() => {
  const items = Array.isArray(data.value) ? data.value : []

  return items.filter((item) => {
    const rawDate = item?.tanggal_dibuat || ''
    const [year = '', month = ''] = rawDate.split('-')

    const matchYear = !selectedYear.value || year === selectedYear.value
    const matchMonth = !selectedMonth.value || month === selectedMonth.value

    return matchYear && matchMonth
  })
})

const totalDiterima = computed(
  () => reportRows.value.filter((item) => item.status === 'disetujui').length
)

const totalTidakDiterima = computed(
  () => reportRows.value.filter((item) => item.status === 'ditolak').length
)

const totalDiproses = computed(
  () => reportRows.value.filter((item) => item.status === 'menunggu').length
)

const resetFilter = () => {
  selectedYear.value = String(new Date().getFullYear())
  selectedMonth.value = String(new Date().getMonth() + 1).padStart(2, '0')
}

const buildReportHtml = (title) => {
  const rowsHtml = reportRows.value.length
    ? reportRows.value.map((item, index) => `
        <tr>
          <td>${index + 1}</td>
          <td>${item.perihal || '-'}</td>
          <td>${item.nomor_surat || '-'}</td>
          <td>${item.kategori?.nama || item.kategori || '-'}</td>
          <td>${item.jenis || '-'}</td>
          <td>${item.tanggal_dibuat || '-'}</td>
          <td>${item.status || '-'}</td>
        </tr>
      `).join('')
    : '<tr><td colspan="7">Tidak ada data laporan.</td></tr>'

  return `
    <html>
      <head>
        <title>${title}</title>
        <style>
          body { font-family: Arial, sans-serif; padding: 24px; color: #0f172a; }
          h1 { margin: 0 0 8px; font-size: 24px; }
          p { margin: 0 0 24px; color: #475569; }
          .stats { display: flex; gap: 16px; margin-bottom: 24px; }
          .stat { flex: 1; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px; }
          .stat strong { display: block; margin-top: 8px; font-size: 22px; }
          table { width: 100%; border-collapse: collapse; }
          th, td { border: 1px solid #cbd5e1; padding: 10px; font-size: 12px; text-align: left; }
          th { background: #e2e8f0; }
        </style>
      </head>
      <body>
        <h1>Laporan Surat Menyurat</h1>
        <p>Periode ${selectedMonth.value || '--'}/${selectedYear.value || '----'}</p>
        <div class="stats">
          <div class="stat">Total Surat Yang diterima<strong>${totalDiterima.value}</strong></div>
          <div class="stat">Total Surat Yang tidak diterima<strong>${totalTidakDiterima.value}</strong></div>
          <div class="stat">Total Surat Yang Masih Dalam Proses<strong>${totalDiproses.value}</strong></div>
        </div>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Perihal Surat (Keterangan)</th>
              <th>Nomor Surat</th>
              <th>Kategori</th>
              <th>Jenis Surat</th>
              <th>Tanggal Dibuat</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>
      </body>
    </html>
  `
}

const printReport = () => {
  const printWindow = window.open('', '_blank', 'width=1100,height=800')
  if (!printWindow) {
    window.alert('Popup diblokir browser. Izinkan popup untuk mencetak laporan.')
    return
  }

  printWindow.document.write(buildReportHtml('Print Laporan Surat Menyurat'))
  printWindow.document.close()
  printWindow.focus()
  printWindow.print()
}

const exportPdf = () => {
  const pdfWindow = window.open('', '_blank', 'width=1100,height=800')
  if (!pdfWindow) {
    window.alert('Popup diblokir browser. Izinkan popup untuk export PDF.')
    return
  }

  pdfWindow.document.write(buildReportHtml('Export PDF Laporan Surat Menyurat'))
  pdfWindow.document.close()
  pdfWindow.focus()
  pdfWindow.print()
}

const exportExcel = () => {
  const header = [
    '#',
    'Perihal Surat (Keterangan)',
    'Nomor Surat',
    'Kategori',
    'Jenis Surat',
    'Tanggal Dibuat',
    'Status'
  ]

  const rows = reportRows.value.map((item, index) => [
    index + 1,
    item.perihal || '-',
    item.nomor_surat || '-',
    item.kategori?.nama || item.kategori || '-',
    item.jenis || '-',
    item.tanggal_dibuat || '-',
    item.status || '-'
  ])

  const csvContent = [header, ...rows]
    .map((row) => row.map((cell) => `"${String(cell).replaceAll('"', '""')}"`).join(','))
    .join('\n')

  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `laporan-surat-${selectedYear.value}-${selectedMonth.value || 'semua'}.csv`
  link.click()
  URL.revokeObjectURL(url)
}

const printRow = (item) => {
  const printWindow = window.open('', '_blank', 'width=900,height=700')
  if (!printWindow) {
    window.alert('Popup diblokir browser. Izinkan popup untuk mencetak surat.')
    return
  }

  printWindow.document.write(`
    <html>
      <head>
        <title>Surat ${item.nomor_surat || ''}</title>
        <style>
          body { font-family: Arial, sans-serif; padding: 32px; color: #0f172a; }
          h1 { margin: 0 0 24px; font-size: 24px; }
          table { width: 100%; border-collapse: collapse; }
          td { padding: 10px 0; border-bottom: 1px solid #cbd5e1; }
          td:first-child { width: 180px; font-weight: 700; }
        </style>
      </head>
      <body>
        <h1>Detail Surat</h1>
        <table>
          <tr><td>Perihal</td><td>${item.perihal || '-'}</td></tr>
          <tr><td>Nomor Surat</td><td>${item.nomor_surat || '-'}</td></tr>
          <tr><td>Kategori</td><td>${item.kategori?.nama || item.kategori || '-'}</td></tr>
          <tr><td>Jenis Surat</td><td>${item.jenis || '-'}</td></tr>
          <tr><td>Tanggal Dibuat</td><td>${item.tanggal_dibuat || '-'}</td></tr>
          <tr><td>Status</td><td>${item.status || '-'}</td></tr>
        </table>
      </body>
    </html>
  `)
  printWindow.document.close()
  printWindow.focus()
  printWindow.print()
}

const removeRow = async (item) => {
  const confirmed = window.confirm(`Hapus surat "${item.perihal}" dari laporan?`)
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
    window.alert(error?.data?.message || error?.message || 'Gagal menghapus data surat.')
  }
}
</script>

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
        <span class="summary-label">Total Surat Yang diterima</span>
        <span class="summary-value">{{ totalDiterima }}</span>
        <span class="summary-foot">Keseluruhan</span>
      </div>

      <div class="summary-card">
        <span class="summary-label">Total Surat Yang tidak diterima</span>
        <span class="summary-value">{{ totalTidakDiterima }}</span>
        <span class="summary-foot">Keseluruhan</span>
      </div>

      <div class="summary-card">
        <span class="summary-label">Total Surat Yang Masih Dalam Proses</span>
        <span class="summary-value">{{ totalDiproses }}</span>
        <span class="summary-foot">Keseluruhan</span>
      </div>
    </div>

    <div class="report-card">
      <div class="report-card-header">
        <div class="report-card-title">
          <h2>Filter dan Aksi</h2>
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
                <option v-for="month in monthOptions" :key="month.value" :value="month.value">{{ month.label }}</option>
              </select>
            </div>

            <div class="reset-wrap">
              <button @click="resetFilter" class="reset-btn" type="button">Reset</button>
            </div>
          </div>

          <div class="action-row">
            <button @click="printReport" class="action-btn action-btn--blue" type="button">Print</button>
            <button @click="exportPdf" class="action-btn action-btn--red" type="button">Export PDF</button>
            <button @click="exportExcel" class="action-btn action-btn--green" type="button">Export Excel</button>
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
              <th>Tanggal Dibuat</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, index) in reportRows" :key="item.id">
              <td>{{ index + 1 }}</td>
              <td>{{ item.perihal }}</td>
              <td>{{ item.nomor_surat }}</td>
              <td>{{ item.kategori?.nama || item.kategori }}</td>
              <td>{{ item.jenis === 'keluar' ? 'Surat Keluar' : 'Surat Masuk' }}</td>
              <td>{{ item.tanggal_dibuat }}</td>
              <td>
                <div class="row-actions">
                  <button @click="printRow(item)" class="icon-button icon-button--orange" type="button" aria-label="Print Surat">🖨</button>
                  <button @click="removeRow(item)" class="icon-button icon-button--slate" type="button" aria-label="Hapus Surat">🗑</button>
                </div>
              </td>
            </tr>

            <tr v-if="!reportRows.length">
              <td colspan="7" class="empty-state">Tidak ada data laporan untuk filter ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="pagination-row">
      <button class="pagination-btn" type="button">‹</button>
      <button class="pagination-active" type="button">1</button>
      <button class="pagination-btn" type="button">›</button>
    </div>
  </div>
</template>

<style scoped>
.laporan-page {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.page-head-card {
  border-radius: 16px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
  padding: 20px 24px;
}

.page-title {
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
  margin: 0;
}

.page-subtitle {
  margin-top: 6px;
  font-size: 12px;
  color: #64748b;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}

.summary-card {
  background: #ffffff;
  border: 1px solid #f7d4b5;
  border-radius: 16px;
  padding: 18px 16px;
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
}

.summary-label {
  display: block;
  font-size: 12px;
  color: #64748b;
  margin-bottom: 10px;
}

.summary-value {
  display: block;
  font-size: 34px;
  font-weight: 700;
  color: #0f172a;
}

.summary-foot {
  display: block;
  margin-top: 8px;
  font-size: 11px;
  color: #94a3b8;
}

.report-card {
  border-radius: 16px;
  background: #ffffff;
  overflow: hidden;
  border: 1px solid #e2e8f0;
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
}

.report-card-header {
  display: flex;
  flex-direction: column;
  gap: 18px;
  padding: 22px 24px;
}

.report-card-title h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
  color: #0f172a;
}

.report-toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: flex-end;
  justify-content: space-between;
}

.filter-row {
  display: grid;
  grid-template-columns: 100px 140px 100px;
  gap: 10px;
  align-items: end;
}

.field-label {
  display: block;
  margin-bottom: 6px;
  font-size: 11px;
  color: #334155;
}

.field-input {
  width: 100%;
  height: 36px;
  border-radius: 10px;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
  padding: 0 12px;
  font-size: 12px;
  color: #0f172a;
}

.field-input:focus {
  outline: none;
  border-color: #f59e0b;
  box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15);
}

.reset-wrap {
  display: flex;
  align-items: flex-end;
}

.reset-btn {
  width: 100%;
  height: 36px;
  border-radius: 10px;
  background: #f59e0b;
  color: #0f172a;
  font-size: 12px;
  font-weight: 700;
  border: none;
}

.action-row {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.action-btn {
  height: 34px;
  border-radius: 10px;
  padding: 0 18px;
  font-size: 12px;
  font-weight: 700;
  color: #ffffff;
  border: none;
}

.action-btn--blue {
  background: #2563eb;
}

.action-btn--red {
  background: #ef4444;
}

.action-btn--green {
  background: #16a34a;
}

.table-wrap {
  overflow-x: auto;
  border-top: 1px solid #f5e7cd;
  background: #fffaf3;
}

.report-table {
  width: 100%;
  min-width: 930px;
  border-collapse: collapse;
  color: #334155;
}

.report-table thead {
  background: #fff7ed;
}

.report-table th,
.report-table td {
  padding: 12px 14px;
  border-bottom: 1px solid #f2e7da;
  font-size: 12px;
  text-align: left;
}

.report-table th {
  color: #475569;
  font-weight: 700;
}

.row-actions {
  display: flex;
  gap: 8px;
}

.icon-button {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  border: none;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  cursor: pointer;
}

.icon-button--orange {
  background: #f59e0b;
  color: #0f172a;
}

.icon-button--slate {
  background: #f1f5f9;
  color: #475569;
}

.empty-state {
  text-align: center;
  padding: 16px 0;
  color: #64748b;
}

.pagination-row {
  display: flex;
  justify-content: center;
  gap: 8px;
  margin-top: 16px;
}

.pagination-btn,
.pagination-active {
  min-width: 32px;
  height: 32px;
  border-radius: 8px;
  font-size: 12px;
  border: none;
}

.pagination-btn {
  background: #ffffff;
  color: #334155;
  border: 1px solid #e2e8f0;
}

.pagination-active {
  background: #f59e0b;
  color: #0f172a;
}

@media (max-width: 900px) {
  .summary-grid,
  .filter-row {
    grid-template-columns: 1fr;
  }
}

.row-actions {
  display: flex;
  gap: 8px;
}

.row-btn {
  border-radius: 4px;
  padding: 4px 8px;
  font-size: 11px;
  color: white;
}

.row-btn--slate {
  background: #475569;
}

.row-btn--red {
  background: #dc2626;
}

.empty-state {
  text-align: center;
  color: #94a3b8;
}

.pagination-row {
  display: flex;
  justify-content: center;
  gap: 8px;
  margin-top: 12px;
}

.pagination-btn,
.pagination-active {
  min-width: 28px;
  height: 28px;
  border-radius: 6px;
  font-size: 12px;
}

.pagination-btn {
  background: #f8fafc;
  color: #0f172a;
  border: 1px solid #e2e8f0;
}

.pagination-active {
  background: #2563eb;
  color: white;
}

@media (max-width: 900px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }

  .filter-grid {
    grid-template-columns: 1fr;
  }
}
</style>

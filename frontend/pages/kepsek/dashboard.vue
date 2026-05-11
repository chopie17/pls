<template>
  <div class="dashboard-container">
    <!-- Header -->
    <div class="dashboard-header">
      <div>
        <h1 class="dashboard-title">Dashboard</h1>
        <p class="dashboard-subtitle">Ringkasan surat masuk & keluar serta data sekolah</p>
      </div>
    </div>

    <!-- Statistik Cards -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-icon green">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
            <polyline points="22 4 12 14.01 9 11.01"/>
          </svg>
        </div>
        <div class="stat-info">
          <p class="stat-label">Total Surat Yang diterima</p>
          <p class="stat-value green">{{ stats.approved }}</p>
          <p class="stat-foot">Keseluruhan</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon red">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/>
            <line x1="18" y1="6" x2="6" y2="18"/>
          </svg>
        </div>
        <div class="stat-info">
          <p class="stat-label">Total Surat Yang tidak diterima</p>
          <p class="stat-value red">{{ stats.rejected }}</p>
          <p class="stat-foot">Keseluruhan</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon orange">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/>
            <polyline points="12 6 12 12 16 14"/>
          </svg>
        </div>
        <div class="stat-info">
          <p class="stat-label">Total Surat Yang Masih Dalam Proses</p>
          <p class="stat-value orange">{{ stats.pending }}</p>
          <p class="stat-foot">Keseluruhan</p>
        </div>
      </div>
    </div>

    <!-- Diagram 1: SURAT KELUAR vs SURAT MASUK (Donut) -->
    <div class="diagram-card">
      <div class="diagram-header">
        <h2 class="diagram-title">Surat Menyurat dalam diagram lingkaran (Selama 1 Bulan)</h2>
        <p class="diagram-subtitle">Surat Menyurat</p>
      </div>

      <!-- Filter Bulan & Tahun untuk Diagram Utama -->
      <div class="filter-wrapper">
        <select v-model="selectedYear" class="filter-select">
          <option v-for="year in availableYears" :key="year" :value="year">{{ year }}</option>
        </select>
        <select v-model="selectedMonth" class="filter-select">
          <option v-for="month in months" :key="month.value" :value="month.value">{{ month.label }}</option>
        </select>
      </div>

      <div class="diagram-content">
        <div class="donut-wrapper">
          <svg width="280" height="280" viewBox="0 0 280 280">
            <circle cx="140" cy="140" r="100" fill="none" stroke="#e2e8f0" stroke-width="32" />
            <circle 
              cx="140" cy="140" r="100" 
              fill="none" 
              stroke="#10b981" 
              stroke-width="32"
              :stroke-dasharray="circumference"
              :stroke-dashoffset="keluarOffset"
              transform="rotate(-90 140 140)"
            />
            <circle 
              cx="140" cy="140" r="100" 
              fill="none" 
              stroke="#f59e0b" 
              stroke-width="32"
              :stroke-dasharray="circumference"
              :stroke-dashoffset="masukOffset"
              transform="rotate(-90 140 140)"
            />
            <text x="140" y="130" text-anchor="middle" fill="#1e293b" font-size="14" font-weight="bold">Surat Menyurat</text>
            <text x="140" y="148" text-anchor="middle" fill="#94a3b8" font-size="10">Dikirim rincian</text>
            <text x="140" y="162" text-anchor="middle" fill="#94a3b8" font-size="10">dalam 30 hari</text>
          </svg>
        </div>

        <div class="legend-wrapper">
          <div class="legend-item">
            <span class="legend-dot" style="background: #10b981"></span>
            <span class="legend-label">Surat Keluar</span>
            <span class="legend-value">{{ filteredSuratKeluarCount }}</span>
          </div>
          <div class="legend-item">
            <span class="legend-dot" style="background: #f59e0b"></span>
            <span class="legend-label">Surat Masuk</span>
            <span class="legend-value">{{ filteredSuratMasukCount }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Rincian Cards dengan Donut Kecil + Filter -->
    <div class="rincian-row">
      <!-- Rincian Surat Keluar Yang Diterima -->
      <div class="rincian-card">
        <div class="rincian-header">
          <h3>Rincian Surat Keluar Yang Diterima</h3>
          <div class="year-dropdown" @click="toggleRincianDropdown('diterima')">
            <span>{{ selectedRincianYear }} - {{ getMonthLabel(selectedRincianMonth) }}</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <polyline points="6 9 12 15 18 9"/>
            </svg>
          </div>
        </div>
        <!-- Dropdown untuk rincian -->
        <div v-if="openRincianDropdown === 'diterima'" class="rincian-dropdown">
          <select v-model="selectedRincianYear" @change="closeDropdown">
            <option v-for="year in availableYears" :key="year" :value="year">{{ year }}</option>
          </select>
          <select v-model="selectedRincianMonth" @change="closeDropdown">
            <option v-for="month in months" :key="month.value" :value="month.value">{{ month.label }}</option>
          </select>
        </div>
        
        <div class="rincian-chart">
          <svg width="160" height="160" viewBox="0 0 160 160">
            <circle cx="80" cy="80" r="60" fill="none" stroke="#e2e8f0" stroke-width="18" />
            <circle 
              cx="80" cy="80" r="60" 
              fill="none" 
              stroke="#10b981" 
              stroke-width="18"
              :stroke-dasharray="rincianCirc"
              :stroke-dashoffset="diterimaOffset"
              transform="rotate(-90 80 80)"
            />
            <text x="80" y="85" text-anchor="middle" fill="#1e293b" font-size="20" font-weight="bold">{{ suratKeluarDiterimaFiltered }}</text>
            <text x="80" y="100" text-anchor="middle" fill="#94a3b8" font-size="9">Surat</text>
          </svg>
          <div class="rincian-legend">
            <div class="legend-item-small">
              <span class="legend-dot" style="background: #10b981"></span>
              <span>Diterima</span>
              <span class="value">{{ suratKeluarDiterimaFiltered }}</span>
            </div>
            <div class="legend-item-small">
              <span class="legend-dot" style="background: #e2e8f0"></span>
              <span>Sisa</span>
              <span class="value">{{ suratKeluarDiterimaSisaFiltered }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Rincian Surat Keluar Yang Tidak Diterima -->
      <div class="rincian-card">
        <div class="rincian-header">
          <h3>Rincian Surat Keluar Yang Tidak Diterima</h3>
          <div class="year-dropdown" @click="toggleRincianDropdown('ditolak')">
            <span>{{ selectedRincianYearTolak }} - {{ getMonthLabel(selectedRincianMonthTolak) }}</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <polyline points="6 9 12 15 18 9"/>
            </svg>
          </div>
        </div>
        <!-- Dropdown untuk rincian -->
        <div v-if="openRincianDropdown === 'ditolak'" class="rincian-dropdown">
          <select v-model="selectedRincianYearTolak" @change="closeDropdown">
            <option v-for="year in availableYears" :key="year" :value="year">{{ year }}</option>
          </select>
          <select v-model="selectedRincianMonthTolak" @change="closeDropdown">
            <option v-for="month in months" :key="month.value" :value="month.value">{{ month.label }}</option>
          </select>
        </div>
        
        <div class="rincian-chart">
          <svg width="160" height="160" viewBox="0 0 160 160">
            <circle cx="80" cy="80" r="60" fill="none" stroke="#e2e8f0" stroke-width="18" />
            <circle 
              cx="80" cy="80" r="60" 
              fill="none" 
              stroke="#ef4444" 
              stroke-width="18"
              :stroke-dasharray="rincianCirc"
              :stroke-dashoffset="ditolakOffset"
              transform="rotate(-90 80 80)"
            />
            <text x="80" y="85" text-anchor="middle" fill="#1e293b" font-size="20" font-weight="bold">{{ suratKeluarDitolakFiltered }}</text>
            <text x="80" y="100" text-anchor="middle" fill="#94a3b8" font-size="9">Surat</text>
          </svg>
          <div class="rincian-legend">
            <div class="legend-item-small">
              <span class="legend-dot" style="background: #ef4444"></span>
              <span>Ditolak</span>
              <span class="value">{{ suratKeluarDitolakFiltered }}</span>
            </div>
            <div class="legend-item-small">
              <span class="legend-dot" style="background: #e2e8f0"></span>
              <span>Sisa</span>
              <span class="value">{{ suratKeluarDitolakSisaFiltered }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Identitas -->
    <div class="identitas-row">
      <div class="identitas-card">
        <div class="identitas-header">
          <h3>Identitas Pegawai</h3>
          <span class="badge">Profile</span>
        </div>
        <div class="identitas-body">
          <div class="avatar-placeholder">
            <img 
              v-if="profile?.foto" 
              :src="`${config.public.apiBase.replace('/api', '')}/storage/${profile.foto}`" 
              class="avatar-img"
            />
            <svg v-else width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="#3b82f6">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
              <circle cx="12" cy="7" r="4"/>
            </svg>
          </div>
          <div class="info-grid">
            <div class="info-item"><span class="label">Nama Lengkap</span><span class="value">{{ profile?.name || '-' }}</span></div>
            <div class="info-item"><span class="label">Jenis Kelamin</span><span class="value">{{ profile?.jenis_kelamin || '-' }}</span></div>
            <div class="info-item"><span class="label">NIP</span><span class="value">{{ profile?.nip || '-' }}</span></div>
            <div class="info-item"><span class="label">Jabatan</span><span class="value">{{ profile?.jabatan || 'Kepala Sekolah' }}</span></div>
            <div class="info-item"><span class="label">No Telp</span><span class="value">{{ profile?.no_telp || '-' }}</span></div>
            <div class="info-item"><span class="label">Agama</span><span class="value">{{ profile?.agama || '-' }}</span></div>
          </div>
        </div>
      </div>

      <div class="identitas-card">
        <div class="identitas-header">
          <h3>Identitas Sekolah</h3>
          <span class="badge">Institusi</span>
        </div>
        <div class="identitas-body">
          <div class="info-grid two-column">
            <div class="info-item"><span class="label">Nama Sekolah</span><span class="value">{{ sekolah.nama }}</span></div>
            <div class="info-item"><span class="label">NPSN</span><span class="value">{{ sekolah.npsn }}</span></div>
            <div class="info-item"><span class="label">Kecamatan</span><span class="value">{{ sekolah.kecamatan }}</span></div>
            <div class="info-item"><span class="label">Kota/Kab</span><span class="value">{{ sekolah.kota }}</span></div>
            <div class="info-item"><span class="label">Email</span><span class="value">{{ sekolah.email }}</span></div>
            <div class="info-item"><span class="label">Website</span><span class="value">{{ sekolah.website }}</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'

definePageMeta({
  middleware: ['auth', 'role']
})

const config = useRuntimeConfig()
const token = useCookie('token')

const profile = ref(null)
const suratData = ref([])

// Filter states untuk diagram utama
const selectedYear = ref(new Date().getFullYear())
const selectedMonth = ref(new Date().getMonth())

// Filter states untuk rincian diterima
const selectedRincianYear = ref(new Date().getFullYear())
const selectedRincianMonth = ref(new Date().getMonth())
const selectedRincianYearTolak = ref(new Date().getFullYear())
const selectedRincianMonthTolak = ref(new Date().getMonth())
const openRincianDropdown = ref(null)

// Data months
const months = [
  { value: 0, label: 'Januari' },
  { value: 1, label: 'Februari' },
  { value: 2, label: 'Maret' },
  { value: 3, label: 'April' },
  { value: 4, label: 'Mei' },
  { value: 5, label: 'Juni' },
  { value: 6, label: 'Juli' },
  { value: 7, label: 'Agustus' },
  { value: 8, label: 'September' },
  { value: 9, label: 'Oktober' },
  { value: 10, label: 'November' },
  { value: 11, label: 'Desember' }
]

// Available years dari data
const availableYears = computed(() => {
  const surats = suratData.value || []
  const years = new Set()
  surats.forEach(s => {
    if (s.tanggal_dibuat) {
      years.add(new Date(s.tanggal_dibuat).getFullYear())
    }
  })
  return Array.from(years).sort((a, b) => b - a)
})

// Helper function
const getMonthLabel = (value) => {
  return months.find(m => m.value === value)?.label || ''
}

const toggleRincianDropdown = (type) => {
  openRincianDropdown.value = openRincianDropdown.value === type ? null : type
}

const closeDropdown = () => {
  openRincianDropdown.value = null
}

// Fetch data
const fetchData = async () => {
  try {
    const [profileRes, suratsRes] = await Promise.all([
      $fetch(`${config.public.apiBase}/profile`, {
        headers: { Authorization: `Bearer ${token.value}` }
      }),
      $fetch(`${config.public.apiBase}/surat`, {
        headers: { Authorization: `Bearer ${token.value}` }
      })
    ])
    profile.value = profileRes
    suratData.value = suratsRes
  } catch (error) {
    console.error('Error:', error)
  }
}

// Filter surat berdasarkan bulan & tahun
const filteredSuratByMonthYear = (surat, year, month) => {
  const tanggal = new Date(surat.tanggal_dibuat)
  return tanggal.getFullYear() === year && tanggal.getMonth() === month
}

// Data untuk diagram utama (dengan filter)
const filteredSuratKeluarCount = computed(() => {
  const surats = suratData.value || []
  return surats.filter(s => 
    s.jenis === 'keluar' && 
    s.status === 'disetujui' &&
    filteredSuratByMonthYear(s, selectedYear.value, selectedMonth.value)
  ).length
})

const filteredSuratMasukCount = computed(() => {
  const surats = suratData.value || []
  return surats.filter(s => 
    s.jenis === 'masuk' && 
    s.status === 'disetujui' &&
    filteredSuratByMonthYear(s, selectedYear.value, selectedMonth.value)
  ).length
})

const totalFilteredSurat = computed(() => filteredSuratKeluarCount.value + filteredSuratMasukCount.value || 1)

// Perhitungan donut utama
const circumference = 2 * Math.PI * 100

const keluarOffset = computed(() => {
  const percentage = (filteredSuratKeluarCount.value / totalFilteredSurat.value) * 100
  return circumference - (circumference * percentage / 100)
})

const masukOffset = computed(() => {
  const keluarPercentage = (filteredSuratKeluarCount.value / totalFilteredSurat.value) * 100
  const masukPercentage = (filteredSuratMasukCount.value / totalFilteredSurat.value) * 100
  return circumference - (circumference * (keluarPercentage + masukPercentage) / 100)
})

// Statistik untuk kartu (semua data, tanpa filter)
const stats = computed(() => {
  const surats = suratData.value || []
  const approved = surats.filter(s => s.status === 'disetujui').length
  const rejected = surats.filter(s => s.status === 'ditolak').length
  const pending = surats.filter(s => s.status === 'menunggu' || s.status === 'disetujui_wakepsek').length
  return { approved, rejected, pending }
})

// Rincian Surat Keluar Diterima (dengan filter bulan & tahun)
const suratKeluarDiterimaFiltered = computed(() => {
  const surats = suratData.value || []
  return surats.filter(s => 
    s.jenis === 'keluar' && 
    s.status === 'disetujui' &&
    filteredSuratByMonthYear(s, selectedRincianYear.value, selectedRincianMonth.value)
  ).length
})

const suratKeluarTotalFiltered = computed(() => {
  const surats = suratData.value || []
  return surats.filter(s => 
    s.jenis === 'keluar' &&
    filteredSuratByMonthYear(s, selectedRincianYear.value, selectedRincianMonth.value)
  ).length
})

const suratKeluarDiterimaSisaFiltered = computed(() => {
  return suratKeluarTotalFiltered.value - suratKeluarDiterimaFiltered.value
})

// Rincian Surat Keluar Ditolak (dengan filter bulan & tahun)
const suratKeluarDitolakFiltered = computed(() => {
  const surats = suratData.value || []
  return surats.filter(s => 
    s.jenis === 'keluar' && 
    s.status === 'ditolak' &&
    filteredSuratByMonthYear(s, selectedRincianYearTolak.value, selectedRincianMonthTolak.value)
  ).length
})

const suratKeluarTotalTolakFiltered = computed(() => {
  const surats = suratData.value || []
  return surats.filter(s => 
    s.jenis === 'keluar' &&
    filteredSuratByMonthYear(s, selectedRincianYearTolak.value, selectedRincianMonthTolak.value)
  ).length
})

const suratKeluarDitolakSisaFiltered = computed(() => {
  return suratKeluarTotalTolakFiltered.value - suratKeluarDitolakFiltered.value
})

// Perhitungan donut kecil
const rincianCirc = 2 * Math.PI * 60

const diterimaOffset = computed(() => {
  const total = suratKeluarDiterimaFiltered.value + suratKeluarDiterimaSisaFiltered.value || 1
  const percentage = (suratKeluarDiterimaFiltered.value / total) * 100
  return rincianCirc - (rincianCirc * percentage / 100)
})

const ditolakOffset = computed(() => {
  const total = suratKeluarDitolakFiltered.value + suratKeluarDitolakSisaFiltered.value || 1
  const percentage = (suratKeluarDitolakFiltered.value / total) * 100
  return rincianCirc - (rincianCirc * percentage / 100)
})

// Data sekolah
const sekolah = {
  nama: 'SMK Negeri 71 Jakarta',
  npsn: '69993322',
  kecamatan: 'Kecamatan Cakung',
  kota: 'Jakarta Timur',
  email: 'smkn71cakungjakarta@gmail.com',
  website: 'https://smkn71jakarta.sch.id'
}

onMounted(() => {
  fetchData()
})
</script>

<style scoped>
.dashboard-container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 24px;
  background: #f1f5f9;
  min-height: 100vh;
}

.dashboard-header {
  margin-bottom: 28px;
}

.dashboard-title {
  font-size: 26px;
  font-weight: 700;
  color: #0f172a;
  margin: 0 0 4px 0;
}

.dashboard-subtitle {
  font-size: 13px;
  color: #64748b;
  margin: 0;
}

/* Stats Row */
.stats-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  margin-bottom: 28px;
}

.stat-card {
  background: white;
  border-radius: 24px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 16px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  border: 1px solid #e2e8f0;
}

.stat-icon {
  width: 52px;
  height: 52px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.stat-icon.green { background: #e8f5e9; color: #2e7d32; }
.stat-icon.red { background: #ffebee; color: #c62828; }
.stat-icon.orange { background: #fff3e0; color: #ed6c02; }

.stat-info {
  flex: 1;
}

.stat-label {
  font-size: 12px;
  color: #64748b;
  margin: 0 0 4px 0;
}

.stat-value {
  font-size: 32px;
  font-weight: 700;
  margin: 0;
  line-height: 1.2;
}

.stat-value.green { color: #2e7d32; }
.stat-value.red { color: #c62828; }
.stat-value.orange { color: #ed6c02; }

.stat-foot {
  font-size: 10px;
  color: #94a3b8;
  margin: 4px 0 0 0;
}

/* Diagram Card */
.diagram-card {
  background: white;
  border-radius: 24px;
  padding: 24px;
  margin-bottom: 28px;
  border: 1px solid #e2e8f0;
}

.diagram-header {
  margin-bottom: 16px;
}

.diagram-title {
  font-size: 16px;
  font-weight: 600;
  color: #0f172a;
  margin: 0 0 4px 0;
}

.diagram-subtitle {
  font-size: 12px;
  color: #94a3b8;
  margin: 0;
}

.filter-wrapper {
  display: flex;
  gap: 12px;
  margin-bottom: 24px;
}

.filter-select {
  padding: 8px 16px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  font-size: 13px;
  background: white;
  cursor: pointer;
}

.diagram-content {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 48px;
}

.donut-wrapper {
  display: flex;
  justify-content: center;
}

.legend-wrapper {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 160px;
}

.legend-item {
  display: flex;
  align-items: center;
  gap: 12px;
}

.legend-dot {
  width: 14px;
  height: 14px;
  border-radius: 4px;
}

.legend-label {
  font-size: 13px;
  color: #334155;
  flex: 1;
}

.legend-value {
  font-size: 16px;
  font-weight: 700;
  color: #0f172a;
}

/* Rincian Row */
.rincian-row {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
  margin-bottom: 28px;
}

.rincian-card {
  background: white;
  border-radius: 24px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  position: relative;
}

.rincian-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.rincian-header h3 {
  font-size: 14px;
  font-weight: 600;
  color: #0f172a;
  margin: 0;
}

.year-dropdown {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: #64748b;
  cursor: pointer;
  background: #f1f5f9;
  padding: 6px 12px;
  border-radius: 20px;
}

.rincian-dropdown {
  position: absolute;
  top: 70px;
  right: 20px;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 12px;
  display: flex;
  gap: 8px;
  z-index: 10;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.rincian-dropdown select {
  padding: 6px 10px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 12px;
}

.rincian-chart {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 20px;
}

.rincian-legend {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.legend-item-small {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: #334155;
}

.legend-item-small .value {
  font-weight: 600;
  margin-left: auto;
}

/* Identitas Row */
.identitas-row {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
}

.identitas-card {
  background: white;
  border-radius: 24px;
  overflow: hidden;
  border: 1px solid #e2e8f0;
}

.identitas-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  border-bottom: 1px solid #f1f5f9;
  background: #fafcff;
}

.identitas-header h3 {
  font-size: 15px;
  font-weight: 600;
  color: #0f172a;
  margin: 0;
}

.badge {
  background: #f1f5f9;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 10px;
  font-weight: 500;
  color: #64748b;
}

.identitas-body {
  padding: 20px;
}

.avatar-placeholder {
  display: flex;
  justify-content: center;
  margin-bottom: 20px;
}

.avatar-img {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  object-fit: cover;
}

.avatar-placeholder svg {
  width: 80px;
  height: 80px;
  background: #e0f2fe;
  border-radius: 50%;
  padding: 20px;
}

.info-grid {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.info-grid.two-column {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px 20px;
}

.info-item {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 12px;
}

.info-item .label {
  font-size: 11px;
  font-weight: 600;
  color: #94a3b8;
  text-transform: uppercase;
  min-width: 100px;
}

.info-item .value {
  font-size: 13px;
  font-weight: 500;
  color: #1e293b;
  text-align: right;
  word-break: break-word;
}

/* Responsive */
@media (max-width: 900px) {
  .stats-row {
    grid-template-columns: 1fr;
  }
  
  .rincian-row {
    grid-template-columns: 1fr;
  }
  
  .identitas-row {
    grid-template-columns: 1fr;
  }
  
  .info-item {
    flex-direction: column;
    gap: 4px;
  }
  
  .info-item .value {
    text-align: left;
  }
}
</style>
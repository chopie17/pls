<template>
  <div class="dashboard-page">
    <!-- Summary Cards -->
    <div class="summary-grid">
      <div class="summary-card summary-card-primary">
        <div class="summary-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M22 11.08V12C21.9988 14.1564 21.3005 16.2547 20.0093 17.9818C18.7182 19.709 16.9033 20.9725 14.8354 21.5839C12.7674 22.1953 10.5573 22.1219 8.53447 21.3746C6.51168 20.6273 4.78465 19.2461 3.61096 17.4371C2.43727 15.628 1.87979 13.4881 2.02168 11.3363C2.16356 9.18455 2.99721 7.13631 4.39828 5.49706C5.79935 3.85781 7.69279 2.71537 9.79619 2.24013C11.8996 1.7649 14.1003 1.98232 16.07 2.85999" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M22 4L12 14.01L9 11.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div class="summary-content">
          <p class="summary-label">Surat Diterima</p>
          <p class="summary-value">{{ totalDiterima }}</p>
          <p class="summary-foot">Surat telah disetujui</p>
        </div>
      </div>

      <div class="summary-card summary-card-warning">
        <div class="summary-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 8V12M12 16H12.01M3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12Z" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          </svg>
        </div>
        <div class="summary-content">
          <p class="summary-label">Surat Diproses</p>
          <p class="summary-value">{{ totalDiproses }}</p>
          <p class="summary-foot">Menunggu persetujuan</p>
        </div>
      </div>

      <div class="summary-card summary-card-danger">
        <div class="summary-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          </svg>
        </div>
        <div class="summary-content">
          <p class="summary-label">Surat Ditolak</p>
          <p class="summary-value">{{ totalTidakDiterima }}</p>
          <p class="summary-foot">Surat tidak disetujui</p>
        </div>
      </div>
    </div>

    <!-- Identity Section -->
    <div class="identity-grid">
      <!-- Identitas Pegawai (dari database) -->
      <section class="identity-card">
        <div class="card-header">
          <h2>Identitas Pegawai</h2>
          <div class="card-badge">Profile</div>
        </div>
        
        <div class="photo-wrap">
          <div class="photo-box">
            <img 
              v-if="userData?.foto" 
              :src="`${config.public.apiBase.replace('/api', '')}/storage/${userData.foto}`" 
              class="photo-image"
              alt="Foto Profil"
            />
            <svg v-else width="40" height="40" viewBox="0 0 24 24" fill="none" class="photo-placeholder">
              <path d="M20 21V19C20 16.8 18.2 15 16 15H8C5.8 15 4 16.8 4 19V21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
              <circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="1.5"/>
            </svg>
          </div>
        </div>

        <div class="identity-content" v-if="userData">
          <div class="identity-col">
            <div class="info-item">
              <span class="info-label">Nama Lengkap</span>
              <span class="info-value">{{ userData.name || '-' }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">Jenis Kelamin</span>
              <span class="info-value">{{ userData.jenis_kelamin || '-' }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">NIP</span>
              <span class="info-value">{{ userData.nip || '-' }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">No Telepon</span>
              <span class="info-value">{{ userData.no_telp || '-' }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">Jabatan</span>
              <span class="info-value">{{ userData.jabatan || '-' }}</span>
            </div>
          </div>
          <div class="identity-col">
            <div class="info-item">
              <span class="info-label">Alamat</span>
              <span class="info-value">{{ userData.alamat || '-' }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">Tempat/Tgl Lahir</span>
              <span class="info-value">{{ formatTempatLahir(userData.tempat_lahir, userData.date_of_birth) }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">Agama</span>
              <span class="info-value">{{ userData.agama || '-' }}</span>
            </div>
            <div class="info-item">
              <span class="info-label">Bidang</span>
              <span class="info-value">{{ userData.bidang_nama || '-' }}</span>
            </div>
          </div>
        </div>
        <div v-else class="identity-content">
          <div class="info-item">
            <span class="info-value">Memuat data...</span>
          </div>
        </div>
      </section>

      <!-- Identitas Sekolah -->
      <section class="identity-card">
        <div class="card-header">
          <h2>Identitas Sekolah</h2>
          <div class="card-badge">Institusi</div>
        </div>
        
        <div class="school-grid">
          <div class="info-item">
            <span class="info-label">Nama Sekolah</span>
            <span class="info-value">{{ sekolah.nama }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">NPSN</span>
            <span class="info-value">{{ sekolah.npsn }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Kecamatan</span>
            <span class="info-value">{{ sekolah.kecamatan }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Email</span>
            <span class="info-value">{{ sekolah.email }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Provinsi</span>
            <span class="info-value">{{ sekolah.provinsi }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Website</span>
            <span class="info-value">{{ sekolah.website }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Alamat</span>
            <span class="info-value">{{ sekolah.alamat }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Kota/Kab</span>
            <span class="info-value">{{ sekolah.kota }}</span>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

definePageMeta({
  middleware: ['auth', 'role']
})

const config = useRuntimeConfig()
const token = useCookie('token')

// ✅ AMBIL DATA USER YANG LOGIN (LENGKAP)
const { data: userData } = await useFetch(`${config.public.apiBase}/profile`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

// ✅ AMBIL SURAT KELUAR - FILTER OTOMATIS DARI BACKEND BERDASARKAN bidang_id user
const { data: suratData } = await useFetch(`${config.public.apiBase}/surat`, {
  query: { 
    jenis: 'keluar',
    view: 'rekap'  // 👈 ini akan memfilter berdasarkan bidang_id user di backend
  },
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

// Format tanggal lahir
const formatTempatLahir = (tempat, tanggal) => {
  if (!tempat && !tanggal) return '-'
  if (!tanggal) return tempat || '-'
  const date = new Date(tanggal)
  const formattedDate = `${date.getDate()}/${date.getMonth() + 1}/${date.getFullYear()}`
  if (!tempat) return formattedDate
  return `${tempat}, ${formattedDate}`
}

const suratKeluar = computed(() => (Array.isArray(suratData.value) ? suratData.value : []))

// ✅ HITUNG BERDASARKAN STATUS (SUDAH FILTER BIDANG DARI BACKEND)
const totalDiterima = computed(() => suratKeluar.value.filter((item) => item.status === 'disetujui').length)

const totalTidakDiterima = computed(() => suratKeluar.value.filter((item) => item.status === 'ditolak').length)

const totalDiproses = computed(() => suratKeluar.value.filter((item) => item.status === 'menunggu' || item.status === 'disetujui_wakepsek').length)

// Data Sekolah
const sekolah = {
  nama: 'SMK Negeri 71 Jakarta',
  npsn: '69993322',
  kecamatan: 'Kecamatan Cakung',
  email: 'smkn71cakungjakarta@gmail.com',
  provinsi: 'DKI Jakarta',
  website: 'https://smkn71jakarta.sch.id/',
  alamat: 'Jl. Radjiman Widyodiningrat Pulo Jahe RT 12 RW 14',
  kota: 'Kota Jakarta Timur'
}
</script>

<style scoped>
.dashboard-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 8px;
}

/* ========== SUMMARY CARDS ========== */
.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.summary-card {
  position: relative;
  display: flex;
  align-items: center;
  gap: 16px;
  background: linear-gradient(135deg, #ffffff 0%, #fafafa 100%);
  border: none;
  border-radius: 20px;
  padding: 20px 24px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  overflow: hidden;
}

.summary-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
}

.summary-card-primary::before {
  background: linear-gradient(90deg, #10b981, #34d399);
}

.summary-card-warning::before {
  background: linear-gradient(90deg, #f59e0b, #fbbf24);
}

.summary-card-danger::before {
  background: linear-gradient(90deg, #ef4444, #f87171);
}

.summary-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
}

.summary-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  border-radius: 16px;
  transition: all 0.3s ease;
}

.summary-card-primary .summary-icon {
  background: rgba(16, 185, 129, 0.12);
  color: #10b981;
}

.summary-card-warning .summary-icon {
  background: rgba(245, 158, 11, 0.12);
  color: #f59e0b;
}

.summary-card-danger .summary-icon {
  background: rgba(239, 68, 68, 0.12);
  color: #ef4444;
}

.summary-content {
  flex: 1;
}

.summary-label {
  margin: 0 0 4px 0;
  font-size: 13px;
  font-weight: 500;
  color: #6b7280;
  letter-spacing: 0.3px;
}

.summary-value {
  margin: 0 0 6px 0;
  font-size: 36px;
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.5px;
}

.summary-card-primary .summary-value {
  color: #065f46;
}

.summary-card-warning .summary-value {
  color: #b45309;
}

.summary-card-danger .summary-value {
  color: #991b1b;
}

.summary-foot {
  margin: 0;
  font-size: 11px;
  color: #9ca3af;
}

/* ========== IDENTITY CARDS ========== */
.identity-grid {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 20px;
  align-items: start;
}

.identity-card {
  background: #ffffff;
  border-radius: 20px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  overflow: hidden;
  transition: all 0.3s ease;
}

.identity-card:hover {
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 18px 20px;
  border-bottom: 1px solid #f0f0f0;
  background: linear-gradient(135deg, #fafafa 0%, #ffffff 100%);
}

.card-header h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
  letter-spacing: 0.3px;
}

.card-badge {
  background: #f3f4f6;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 10px;
  font-weight: 600;
  color: #6b7280;
}

/* Photo */
.photo-wrap {
  display: flex;
  justify-content: center;
  padding: 24px 0 16px;
}

.photo-box {
  width: 96px;
  height: 96px;
  border-radius: 50%;
  background: linear-gradient(135deg, #e0f2fe, #bae6fd);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(14, 165, 233, 0.2);
}

.photo-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.photo-placeholder {
  width: 48px;
  height: 48px;
  color: #0284c7;
}

/* Info Items */
.identity-content {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px 24px;
  padding: 0 20px 24px;
}

.school-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px 20px;
  padding: 20px;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.info-label {
  font-size: 10px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #9ca3af;
}

.info-value {
  font-size: 13px;
  font-weight: 500;
  color: #1f2937;
  line-height: 1.4;
  word-break: break-word;
}

/* Responsive */
@media (max-width: 1200px) {
  .summary-grid {
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
  }
  
  .summary-card {
    padding: 16px 20px;
  }
  
  .summary-value {
    font-size: 28px;
  }
}

@media (max-width: 768px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }
  
  .identity-grid {
    grid-template-columns: 1fr;
  }
  
  .identity-content,
  .school-grid {
    grid-template-columns: 1fr;
    gap: 12px;
  }
  
  .card-header {
    padding: 14px 16px;
  }
}

/* Animations */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.summary-card,
.identity-card {
  animation: fadeInUp 0.4s ease forwards;
}

.summary-card:nth-child(1) { animation-delay: 0.05s; }
.summary-card:nth-child(2) { animation-delay: 0.1s; }
.summary-card:nth-child(3) { animation-delay: 0.15s; }
.identity-card:nth-child(1) { animation-delay: 0.2s; }
.identity-card:nth-child(2) { animation-delay: 0.25s; }
</style>
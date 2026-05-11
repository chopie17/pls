<script setup>
import { ref, computed, onMounted } from 'vue'

definePageMeta({
  middleware: 'auth'
})

const config = useRuntimeConfig()
const token = useCookie('token')

// State untuk data user profile
const profile = ref(null)
const isLoading = ref(true)

// Fetch data dari API
const { data: suratData, refresh: refreshSurat } = await useFetch(`${config.public.apiBase}/surat`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

const { data: kategoriData } = await useFetch(`${config.public.apiBase}/kategori`, {
  headers: token.value ? { Authorization: `Bearer ${token.value}` } : {}
})

// Fetch profile data untuk admin
const fetchProfile = async () => {
  try {
    const response = await $fetch(`${config.public.apiBase}/profile`, {
      headers: { Authorization: `Bearer ${token.value}` }
    })
    profile.value = response
  } catch (error) {
    console.error('Error fetching profile:', error)
  } finally {
    isLoading.value = false
  }
}

// Panggil fetch profile
fetchProfile()

const colors = ['#FF6B35', '#FF4D8C', '#8B5CF6', '#06B6D4', '#00C853', '#F59E0B', '#EC4899', '#3B82F6']

const years = computed(() => {
  const surats = suratData.value || []
  const yearSet = new Set(surats.map(item => new Date(item.tanggal_dibuat).getFullYear()))
  return Array.from(yearSet).sort((a, b) => b - a)
})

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

const selectedYear = ref(new Date().getFullYear())
const selectedMonth = ref(new Date().getMonth())

const chartJenisData = computed(() => {
  const surats = suratData.value || []
  const masuk = surats.filter(s => s.jenis === 'masuk').length
  const keluar = surats.filter(s => s.jenis === 'keluar').length

  return [
    { nama: 'Surat Masuk', jumlah: masuk },
    { nama: 'Surat Keluar', jumlah: keluar }
  ].filter(item => item.jumlah > 0)
})

const chartKategoriKeluar = computed(() => {
  const surats = suratData.value || []
  const kategoris = kategoriData.value || []
  const filtered = surats.filter(s => {
    const tanggal = new Date(s.tanggal_dibuat)
    return s.jenis === 'keluar' && tanggal.getFullYear() === selectedYear.value && tanggal.getMonth() === selectedMonth.value
  })

  return kategoris
    .map(k => ({
      nama: k.nama,
      jumlah: filtered.filter(s => s.kategori_id === k.id).length
    }))
    .filter(item => item.jumlah > 0)
})

const suratKeluarBulanIni = computed(() => {
  const surats = suratData.value || []
  return surats
    .filter(s => {
      const tanggal = new Date(s.tanggal_dibuat)
      return s.jenis === 'keluar' && tanggal.getFullYear() === selectedYear.value && tanggal.getMonth() === selectedMonth.value
    })
    .sort((a, b) => new Date(b.tanggal_dibuat) - new Date(a.tanggal_dibuat))
})

const chartWidth = 300
const chartHeight = 300
const radius = 90
const innerRadius = 58
const centerX = chartWidth / 2
const centerY = chartHeight / 2

const generateDonutPaths = (data) => {
  const total = data.reduce((sum, item) => sum + item.jumlah, 0)
  let startAngle = -Math.PI / 2
  const paths = []

  data.forEach((item, index) => {
    const sliceAngle = total > 0 ? (item.jumlah / total) * 2 * Math.PI : 0
    const endAngle = startAngle + sliceAngle

    const x1 = centerX + radius * Math.cos(startAngle)
    const y1 = centerY + radius * Math.sin(startAngle)
    const x2 = centerX + radius * Math.cos(endAngle)
    const y2 = centerY + radius * Math.sin(endAngle)
    const x3 = centerX + innerRadius * Math.cos(endAngle)
    const y3 = centerY + innerRadius * Math.sin(endAngle)
    const x4 = centerX + innerRadius * Math.cos(startAngle)
    const y4 = centerY + innerRadius * Math.sin(startAngle)
    const largeArc = sliceAngle > Math.PI ? 1 : 0

    paths.push({
      path: `M ${x1} ${y1} A ${radius} ${radius} 0 ${largeArc} 1 ${x2} ${y2} L ${x3} ${y3} A ${innerRadius} ${innerRadius} 0 ${largeArc} 0 ${x4} ${y4} Z`,
      color: colors[index % colors.length],
      label: item.nama,
      value: item.jumlah
    })

    startAngle = endAngle
  })

  return paths
}

const donutJenisPaths = computed(() => generateDonutPaths(chartJenisData.value))
const donutKategoriPaths = computed(() => generateDonutPaths(chartKategoriKeluar.value))

const formatMonthLabel = (value) => months.find(item => item.value === value)?.label || ''

// Format tanggal lahir
const formatTempatLahir = (tempat, tanggal) => {
  if (!tempat && !tanggal) return '-'
  if (!tanggal) return tempat || '-'
  const date = new Date(tanggal)
  const formattedDate = `${date.getDate()}/${date.getMonth() + 1}/${date.getFullYear()}`
  if (!tempat) return formattedDate
  return `${tempat}, ${formattedDate}`
}

// Data sekolah (bisa juga dari API jika ada endpoint sekolah)
const sekolah = {
  nama: 'SMK Negeri 71 Jakarta',
  npsn: '69993322',
  kecamatan: 'Kecamatan Cakung',
  kota: 'Jakarta Timur',
  email: 'smkn71cakungjakarta@gmail.com',
  website: 'https://smkn71jakarta.sch.id',
  provinsi: 'DKI Jakarta',
  alamat: 'Jl. Radjiman Widyodiningrat Pulo Jahe RT 12 RW 14'
}
</script>

<template>
  <div class="p-6 bg-slate-50 min-h-screen">
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 mb-6">
      <div class="flex flex-col lg:flex-row lg:justify-between gap-4 mb-6">
        <div>
          <h1 class="text-2xl font-semibold text-slate-900">Dashboard</h1>
          <p class="text-sm text-slate-500">Ringkasan surat masuk & keluar serta data sekolah</p>
        </div>
      </div>

      <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6">
        <h2 class="text-base font-semibold text-slate-900 mb-6">Surat Menyurat dalam diagram lingkaran (Selama 1 Bulan)</h2>
        <div class="flex flex-col items-center gap-6">
          <svg :width="chartWidth" :height="chartHeight" class="mx-auto">
            <g v-for="item in donutJenisPaths" :key="item.label">
              <path :d="item.path" :fill="item.color" stroke="white" stroke-width="2" />
            </g>
            <circle :cx="centerX" :cy="centerY" :r="innerRadius - 8" fill="white" />
            <text x="150" y="138" text-anchor="middle" fill="#0f172a" class="font-semibold text-lg">Surat Menyurat</text>
            <text x="150" y="158" text-anchor="middle" fill="#64748b" class="text-xs">Dikirim rincian dalam 30 hari</text>
          </svg>

          <div class="flex flex-wrap justify-center gap-4">
            <div v-for="(item, index) in chartJenisData" :key="item.nama" class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-full" :style="{ backgroundColor: colors[index % colors.length] }"></span>
              <span class="text-sm text-slate-700">{{ item.nama }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
      <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
          <div>
            <h3 class="text-lg font-semibold text-slate-900">Rincian Surat Keluar dalam diagram lingkaran</h3>
            <p class="text-sm text-slate-500">Detail berdasarkan kategori surat keluar</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <select v-model="selectedYear" class="border border-slate-300 rounded-xl px-4 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-300">
              <option v-for="year in years" :key="year" :value="year">{{ year }}</option>
            </select>
            <select v-model="selectedMonth" class="border border-slate-300 rounded-xl px-4 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-300">
              <option v-for="month in months" :key="month.value" :value="month.value">{{ month.label }}</option>
            </select>
          </div>
        </div>

        <div class="flex justify-center mb-6">
          <svg :width="chartWidth * 0.8" :height="chartHeight * 0.8">
            <g v-for="item in donutKategoriPaths" :key="item.label">
              <path :d="item.path" :fill="item.color" stroke="white" stroke-width="2" />
            </g>
            <circle :cx="centerX" :cy="centerY" :r="innerRadius - 8" fill="white" />
            <text :x="centerX" :y="centerY - 8" text-anchor="middle" fill="#0f172a" class="font-semibold text-base">
              {{ chartKategoriKeluar.length ? 'Surat Menyurat' : 'Tidak ada data' }}
            </text>
            <text :x="centerX" :y="centerY + 12" text-anchor="middle" fill="#64748b" class="text-[10px]">
              {{ chartKategoriKeluar.length ? 'Dikirim rincian dalam 30 hari' : `${formatMonthLabel(selectedMonth)} ${selectedYear}` }}
            </text>
          </svg>
        </div>

        <div v-if="chartKategoriKeluar.length > 0" class="grid grid-cols-2 gap-3">
          <div v-for="(item, index) in chartKategoriKeluar" :key="item.nama" class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: colors[index % colors.length] }"></span>
            <span class="text-sm text-slate-700">{{ item.nama }}</span>
          </div>
        </div>
        <div v-else class="text-center text-sm text-slate-500">
          Tidak ada surat keluar untuk bulan ini.
        </div>
      </div>

      <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
        <div class="mb-5">
          <h3 class="text-lg font-semibold text-slate-900">Daftar Surat Keluar dalam sebulan</h3>
          <p class="text-sm text-slate-500">Surat keluar pada bulan yang dipilih</p>
        </div>

        <div class="space-y-4 max-h-[27rem] overflow-y-auto pr-2">
          <div v-if="suratKeluarBulanIni.length === 0" class="text-center py-10 text-sm text-slate-500">
            Tidak ada surat keluar bulan ini
          </div>
          <div v-for="item in suratKeluarBulanIni" :key="item.id" class="rounded-2xl border border-slate-200 p-4 bg-slate-50">
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="text-sm font-semibold text-slate-900">{{ item.perihal }}</p>
                <p class="text-xs text-slate-500 mt-1">{{ new Date(item.tanggal_dibuat).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) }}</p>
              </div>
              <span class="text-xs font-semibold text-slate-700">{{ item.kategori?.nama || 'Kategori' }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
      <!-- Identitas Pegawai (dinamis dari API) -->
      <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
        <h3 class="text-lg font-semibold text-slate-900 mb-4">Identitas Pegawai</h3>
        <div class="grid grid-cols-1 gap-4">
          <div class="rounded-[32px] bg-gradient-to-r from-orange-400 via-pink-500 to-purple-500 h-36 flex items-center justify-center text-white">
            <div class="text-center">
              <p class="text-xs uppercase tracking-[0.2em]">Foto Pegawai</p>
              <img 
                v-if="profile?.foto" 
                :src="`${config.public.apiBase.replace('/api', '')}/storage/${profile.foto}`" 
                class="w-20 h-20 rounded-full object-cover mx-auto mt-2 border-2 border-white"
              />
              <p v-else class="text-5xl mt-3">👤</p>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4 text-sm text-slate-700">
            <div class="space-y-2">
              <div class="flex justify-between"><span class="text-slate-500">Nama Lengkap</span><span class="font-medium">{{ profile?.name || '-' }}</span></div>
              <div class="flex justify-between"><span class="text-slate-500">Jenis Kelamin</span><span class="font-medium">{{ profile?.jenis_kelamin || '-' }}</span></div>
              <div class="flex justify-between"><span class="text-slate-500">NIP</span><span class="font-medium">{{ profile?.nip || '-' }}</span></div>
              <div class="flex justify-between"><span class="text-slate-500">No Telp</span><span class="font-medium">{{ profile?.no_telp || '-' }}</span></div>
            </div>
            <div class="space-y-2">
              <div class="flex justify-between"><span class="text-slate-500">Jabatan</span><span class="font-medium">{{ profile?.jabatan || '-' }}</span></div>
              <div class="flex justify-between"><span class="text-slate-500">Agama</span><span class="font-medium">{{ profile?.agama || '-' }}</span></div>
              <div class="flex justify-between"><span class="text-slate-500">Email</span><span class="font-medium">{{ profile?.email || '-' }}</span></div>
              <div class="flex justify-between"><span class="text-slate-500">Tempat/Tgl Lahir</span><span class="font-medium">{{ formatTempatLahir(profile?.tempat_lahir, profile?.date_of_birth) }}</span></div>
            </div>
          </div>
          <div v-if="profile?.alamat" class="mt-2 pt-2 border-t border-slate-100">
            <div class="flex justify-between"><span class="text-slate-500">Alamat</span><span class="font-medium text-right">{{ profile.alamat }}</span></div>
          </div>
        </div>
      </div>

      <!-- Identitas Sekolah -->
      <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
        <h3 class="text-lg font-semibold text-slate-900 mb-4">Identitas Sekolah</h3>
        <div class="space-y-3 text-sm text-slate-700">
          <div class="flex justify-between"><span class="text-slate-500">Nama Sekolah</span><span class="font-medium text-right">{{ sekolah.nama }}</span></div>
          <div class="flex justify-between"><span class="text-slate-500">NPSN</span><span class="font-medium text-right">{{ sekolah.npsn }}</span></div>
          <div class="flex justify-between"><span class="text-slate-500">Kecamatan</span><span class="font-medium text-right">{{ sekolah.kecamatan }}</span></div>
          <div class="flex justify-between"><span class="text-slate-500">Kota/Kabupaten</span><span class="font-medium text-right">{{ sekolah.kota }}</span></div>
          <div class="flex justify-between"><span class="text-slate-500">Provinsi</span><span class="font-medium text-right">{{ sekolah.provinsi }}</span></div>
          <div class="flex justify-between"><span class="text-slate-500">Email</span><span class="font-medium text-right">{{ sekolah.email }}</span></div>
          <div class="flex justify-between"><span class="text-slate-500">Website</span><span class="font-medium text-right">{{ sekolah.website }}</span></div>
          <div class="flex justify-between"><span class="text-slate-500">Alamat</span><span class="font-medium text-right">{{ sekolah.alamat }}</span></div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
::-webkit-scrollbar {
  width: 6px;
}

::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 3px;
}

::-webkit-scrollbar-thumb {
  background: #ccc;
  border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
  background: #999;
}
</style>
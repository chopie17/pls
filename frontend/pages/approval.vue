<script setup>
import { ref, computed, onMounted } from 'vue'

const router = useRouter()
const token = useCookie('token')
const config = useRuntimeConfig()

const approvals = ref([])
const loading = ref(true)

// 🔥 cek login aman
onMounted(() => {
  if (!token.value) {
    router.push('/login')
  } else {
    fetchApproval()
  }
})

// 🔥 FETCH
const fetchApproval = async () => {
  loading.value = true
  try {
    const data = await $fetch(`${config.public.apiBase}/approval`, {
      headers: {
        Authorization: `Bearer ${token.value}`,
        Accept: 'application/json'
      }
    })
    approvals.value = Array.isArray(data) ? data : []
  } catch (error) {
    console.error('Error fetching approval:', error)
    approvals.value = []
  } finally {
    loading.value = false
  }
}

// 🔥 FILTER
const pendingList = computed(() =>
  approvals.value.filter(a => a.status === 'pending')
)

// 🔥 APPROVE
const approve = async (id) => {
  try {
    await $fetch(`${config.public.apiBase}/surat/${id}/approve`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token.value}`,
        Accept: 'application/json'
      }
    })
    await fetchApproval()
  } catch (error) {
    console.error('Error approving:', error)
    alert(error?.data?.message || 'Gagal approve surat')
  }
}

// 🔥 REJECT
const reject = async (id) => {
  const reason = prompt('Alasan penolakan:')
  if (!reason) return

  try {
    await $fetch(`${config.public.apiBase}/surat/${id}/reject`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token.value}`,
        Accept: 'application/json'
      },
      body: { catatan: reason }
    })
    await fetchApproval()
  } catch (error) {
    console.error('Error rejecting:', error)
    alert(error?.data?.message || 'Gagal reject surat')
  }
}

// 🔥 WARNA
const statusColor = (status) => {
  if (status === 'pending') return 'text-yellow-400'
  if (status === 'approved') return 'text-green-400'
  if (status.includes('ditolak')) return 'text-red-400'
  return 'text-gray-400'
}
</script>

<template>
  <div class="space-y-6">
    <h1 class="text-3xl font-semibold">Approval Surat</h1>

    <div v-if="loading">Loading...</div>

    <div v-if="!loading && pendingList.length === 0" class="text-slate-400">
      Tidak ada surat untuk di-approve
    </div>

    <div class="grid gap-4">

      <div 
        v-for="item in pendingList" 
        :key="item.id"
        class="p-5 rounded-2xl border border-slate-700 bg-slate-900"
      >
        <h2 class="text-lg font-semibold">
          {{ item.surat?.perihal }}
        </h2>

        <p class="text-sm">
          Status:
          <span :class="statusColor(item.status)">
            {{ item.status }}
          </span>
        </p>

        <p class="text-sm text-slate-400">
          Nomor: {{ item.surat?.nomor_surat }}
        </p>

        <!-- 🔥 BUTTON -->
        <div class="flex gap-2 mt-4">
          <button 
            @click="approve(item.surat_id)"
            class="bg-green-600 hover:bg-green-500 px-4 py-2 rounded-xl text-white"
          >
            Approve
          </button>

          <button 
            @click="reject(item.surat_id)"
            class="bg-red-600 hover:bg-red-500 px-4 py-2 rounded-xl text-white"
          >
            Reject
          </button>
        </div>

      </div>

    </div>
  </div>
</template>
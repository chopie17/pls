<script setup>
definePageMeta({
  middleware: ['auth', 'role']
})

const { $api } = useNuxtApp()
const data = ref([])

const fetchData = async () => {
  data.value = await $api('/approval')
}

onMounted(fetchData)

const approve = async (id) => {
  await $api(`/surat/${id}/approve`, { method: 'POST' })
  fetchData()
}

const reject = async (id) => {
  const reason = prompt('Alasan:')
  if (!reason) return

  await $api(`/surat/${id}/reject`, {
    method: 'POST',
    body: { catatan: reason }
  })

  fetchData()
}
</script>

<template>
  <div>
    <h1>Approval Kepsek</h1>

    <div v-for="item in data" :key="item.id">
      {{ item.surat?.perihal }}

      <button @click="approve(item.surat_id)">Approve</button>
      <button @click="reject(item.surat_id)">Reject</button>
    </div>
  </div>
</template>
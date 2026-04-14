<script setup>
definePageMeta({
  middleware: ['auth', 'role']
})

const { $api } = useNuxtApp()
const data = ref([])

onMounted(async () => {
  data.value = await $api('/surat?jenis=masuk')
})
</script>

<template>
  <div>
    <h1>Surat Masuk Kepsek</h1>

    <div v-for="item in data" :key="item.id">
      {{ item.perihal }} - {{ item.tujuans?.nama }}
    </div>
  </div>
</template>
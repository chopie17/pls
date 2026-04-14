<script setup>
import { ref } from 'vue'

const openSurat = ref(true)
</script>

<template>
  <div class="min-h-screen bg-slate-100 text-slate-900">

    <!-- 🔥 NAVBAR (FIXED) -->
    <header class="fixed top-0 left-0 right-0 z-50 flex items-center justify-between px-6 py-3 bg-white border-b border-slate-200 shadow-sm">
      
      <!-- KIRI -->
      <h1 class="text-sm font-semibold tracking-wide text-slate-900">
        Sistem Informasi Terpadu
      </h1>

      <!-- KANAN -->
      <div class="flex items-center gap-5 text-slate-600">

        <!-- NOTIF -->
        <button class="relative hover:text-slate-900 transition">
          🔔
          <span class="absolute -top-1 -right-1 bg-red-500 text-[10px] px-1 rounded-full">
            2
          </span>
        </button>

        <!-- PROFILE -->
        <NuxtLink
          to="/profile"
          class="flex items-center gap-2 hover:bg-slate-100 px-2 py-1 rounded-lg transition border border-slate-200"
        >
          <img
            class="w-8 h-8 rounded-full border border-gray-600"
            src="https://i.pravatar.cc/150?u=profile"
            alt="Profile"
          />
          <div class="text-xs">
            <div class="font-medium">Admin</div>
            <div class="text-slate-500">Super Admin</div>
          </div>
        </NuxtLink>

      </div>
    </header>

    <!-- 🔥 SIDEBAR (FIXED) -->
    <aside class="fixed top-[56px] left-0 w-64 h-[calc(100vh-56px)] bg-white border-r border-slate-200 flex flex-col">

      <nav class="flex-1 px-4 py-6 space-y-2 text-sm text-slate-600">

        <!-- DASHBOARD -->
        <NuxtLink to="admin/dashboard" class="menu" active-class="active">
          📊 Dashboard
        </NuxtLink>

        <!-- DROPDOWN -->
        <button 
          @click="openSurat = !openSurat"
          class="menu w-full flex justify-between items-center"
        >
          <span class="flex items-center gap-2">
            📂 Surat Menyurat
          </span>

          <span 
            :class="openSurat ? 'rotate-180' : ''"
            class="transition"
          >
            ⌄
          </span>
        </button>

        <!-- ISI DROPDOWN -->
        <transition name="fade">
          <div v-show="openSurat" class="ml-6 space-y-1">

            <NuxtLink 
              to="/admin/surat-masuk" 
              class="submenu"
              active-class="active-sub"
            >
              📥 Surat Masuk
            </NuxtLink>

            <NuxtLink 
              to="/admin/surat-keluar" 
              class="submenu"
              active-class="active-sub"
            >
              📤 Surat Keluar
            </NuxtLink>

          </div>
        </transition>

        <!-- LAPORAN -->
        <NuxtLink to="/laporan" class="menu" active-class="active">
          📄 Laporan
        </NuxtLink>

      </nav>

      <!-- FOOTER -->
      <div class="p-4 text-xs text-slate-500 border-t border-slate-200">
        © 2026 Sistem Surat
      </div>

    </aside>

    <!-- 🔥 CONTENT (SCROLLABLE) -->
    <main class="ml-64 mt-[56px] min-h-[calc(100vh-56px)] overflow-y-auto p-6 bg-slate-50">
      <slot />
    </main>

  </div>
</template>

<style>
/* GLOBAL PAGE THEME */
.page-card,
.report-card,
.kategori-modal-card,
.modal-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
}

.page-head,
.page-header,
.toolbar-title,
.surat-form-header {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
}

.page-title,
.page-subtitle,
.heading-title,
.surat-form-title {
  color: #0f172a;
}

.page-subtitle,
.text-muted,
.summary-label,
.summary-foot,
.modal-label,
.field-label {
  color: #64748b;
}

.btn-primary,
.action-btn,
.modal-submit,
.modal-secondary,
.table-action,
.pagination-btn,
.pagination-active,
.row-btn,
.reset-btn {
  transition: background 0.2s ease, color 0.2s ease;
}

.btn-primary {
  background: #2563eb;
  color: #ffffff;
}

.btn-primary:hover {
  background: #1d4ed8;
}

.field-input,
.modal-input,
.modal-textarea,
.input,
.select-input {
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  color: #0f172a;
}

.field-input:focus,
.modal-input:focus,
.input:focus,
.select-input:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 1px rgba(37, 99, 235, 0.12);
}

/* MENU */
.menu {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 8px;
  transition: 0.2s;
  color: #334155;
}

.menu:hover {
  background: #f8fafc;
  color: #0f172a;
}

.active {
  background: #fef3c7;
  color: #92400e;
}

/* SUBMENU */
.submenu {
  display: block;
  padding: 8px 12px;
  border-radius: 6px;
  font-size: 13px;
  color: #9ca3af;
  transition: 0.2s;
}

.submenu:hover {
  background: #f8fafc;
  color: #0f172a;
}

.active-sub {
  background: #fef3c7;
  color: #92400e;
}

/* ANIMASI */
.fade-enter-active,
.fade-leave-active {
  transition: all 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: translateY(-5px);
}
</style>
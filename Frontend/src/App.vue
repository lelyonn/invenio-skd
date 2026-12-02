<script setup>
import { computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useAuth } from './services/auth'
import { closeSidebar } from './services/ui'
import Sidebar from './components/Sidebar.vue'
import Navbar from './components/Navbar.vue'
import GlobalDialog from './components/GlobalDialog.vue'
import GlobalToast from './components/GlobalToast.vue'
import TwoFactorModal from './components/TwoFactorModal.vue'

const route = useRoute()
const { isAuthenticated } = useAuth()

const isLoginPage = computed(() => route.name === 'login')

// Otomatis tutup sidebar mobile saat pindah halaman
watch(() => route.path, () => {
  closeSidebar()
})
</script>

<template>
  <!-- Modal Dialog & Toast Global -->
  <GlobalDialog />
  <GlobalToast />

  <!-- 1. Halaman Login Khusus (Tanpa Shell) -->
  <div v-if="isLoginPage">
    <router-view />
  </div>

  <!-- 2. Shell Staf Terautentikasi (Sidebar + Top Navbar) -->
  <div v-else-if="isAuthenticated" class="d-flex min-vh-100 position-relative">
    <TwoFactorModal />
    <Sidebar />
    <div class="flex-grow-1 d-flex flex-column overflow-hidden min-vh-100 w-100" style="min-width: 0;">
      <Navbar />
      <main class="flex-grow-1 overflow-y-auto bg-slate-50 p-3 p-md-4">
        <router-view />
      </main>
    </div>
  </div>

  <!-- 3. Shell Tamu / Kru (Header Minimalis Elegan) -->
  <div v-else class="min-vh-100 d-flex flex-column" style="background-color: #f8fafc;">
    <!-- Top Header Publik -->
    <header class="bg-white border-bottom sticky-top" style="border-color: #e2e8f0; height: 64px;">
      <div class="container-xl h-100 d-flex align-items-center justify-content-between px-3 px-md-4">
        <router-link to="/items" class="d-flex align-items-center gap-2 gap-sm-3 text-decoration-none">
          <div class="rounded-3 d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0" 
               style="width: 36px; height: 36px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);">
            <i class="bi bi-box-seam-fill" style="font-size: 1.1rem;"></i>
          </div>
          <span class="fw-bold text-dark" style="font-size: 1.15rem; letter-spacing: -0.02em;">Invenio</span>
        </router-link>

        <div class="d-flex align-items-center gap-2">
          <router-link to="/items" class="btn btn-sm btn-light-subtle d-inline-flex align-items-center gap-1.5" active-class="active">
            <i class="bi bi-box-seam"></i>
            <span class="d-none d-sm-inline">Peminjaman Alat</span>
            <span class="d-inline d-sm-none">Pinjam</span>
          </router-link>

          <router-link to="/login" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-shield-lock-fill"></i>
            <span>Portal Staf</span>
          </router-link>
        </div>
      </div>
    </header>

    <!-- Main Content Publik -->
    <main class="flex-grow-1 py-3 py-md-4">
      <div class="container-xl px-3 px-md-4">
        <router-view />
      </div>
    </main>

    <!-- Footer Publik Ringkas -->
    <footer class="border-top py-3 text-center text-secondary small bg-white" style="font-size: 12px; border-color: #e2e8f0;">
      <div class="container-xl">
        <span>&copy; {{ new Date().getFullYear() }} Invenio &bull; Sistem Inventaris Peralatan Siaran</span>
      </div>
    </footer>
  </div>
</template>

<style>
#app {
  min-height: 100vh;
}
</style>

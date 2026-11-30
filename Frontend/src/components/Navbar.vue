<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '../services/auth'
import { toggleSidebar, openTwoFactorModal } from '../services/ui'

const route = useRoute()
const router = useRouter()
const { user, isAdmin, isTwoFactorEnabled, roleLabel, logout } = useAuth()

const currentRouteTitle = computed(() => {
  switch (route.name) {
    case 'dashboard': return 'Dashboard'
    case 'items': return 'Katalog Alat'
    case 'loans': return 'Peminjaman'
    case 'categories': return 'Kategori'
    case 'reports': return 'Laporan'
    default: return 'Dashboard'
  }
})

async function handleLogout() {
  await logout()
  router.push('/login')
}
</script>

<template>
  <header class="navbar navbar-expand-lg navbar-light bg-white border-bottom px-3 px-md-4 sticky-top" style="height: 64px; border-color: #e2e8f0; z-index: 990;">
    <div class="container-fluid p-0 d-flex align-items-center justify-content-between">
      <!-- Left: Mobile Hamburger & Brand OR Desktop Breadcrumbs -->
      <div class="d-flex align-items-center gap-2">
        <!-- Mobile Hamburger Button -->
        <button 
          type="button" 
          class="btn btn-sm btn-light border text-dark d-lg-none d-inline-flex align-items-center justify-content-center p-1.5"
          style="width: 36px; height: 36px;"
          @click="toggleSidebar"
          aria-label="Buka menu navigasi"
        >
          <i class="bi bi-list fs-5"></i>
        </button>

        <!-- Mobile Brand Logo -->
        <div class="d-flex align-items-center gap-2 d-lg-none">
          <div class="rounded-2 d-flex align-items-center justify-content-center text-white flex-shrink-0" 
               style="width: 30px; height: 30px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);">
            <i class="bi bi-box-seam-fill" style="font-size: 0.9rem;"></i>
          </div>
          <span class="fw-bold text-dark small" style="letter-spacing: -0.01em;">Invenio</span>
        </div>

        <!-- Desktop Breadcrumb Context -->
        <div class="d-none d-lg-flex align-items-center gap-2">
          <span class="text-secondary small fw-normal">Menu</span>
          <span class="text-secondary small opacity-50">/</span>
          <span class="text-dark small fw-semibold">{{ currentRouteTitle }}</span>
        </div>
      </div>

      <!-- Right: User Profile & Action -->
      <div class="d-flex align-items-center gap-2 gap-sm-3">
        <!-- Current Route Badge on Mobile -->
        <span class="badge bg-light text-secondary border d-inline-block d-lg-none fw-medium" style="font-size: 11px;">
          {{ currentRouteTitle }}
        </span>

        <!-- Role Status Pill -->
        <span 
          class="status-pill d-none d-sm-inline-flex"
          :class="isAdmin ? 'status-pill-disetujui' : 'status-pill-selesai'"
        >
          <span class="dot"></span>
          <span>{{ roleLabel }}</span>
        </span>

        <div class="vr mx-0 d-none d-sm-block" style="height: 18px; color: #cbd5e1;"></div>

        <!-- Tombol Keamanan 2FA -->
        <button
          type="button"
          class="btn btn-sm py-1 px-2 px-sm-2.5 d-flex align-items-center gap-1.5"
          :class="isTwoFactorEnabled ? 'btn-outline-success' : 'btn-outline-primary'"
          @click="openTwoFactorModal"
          title="Pengaturan Keamanan 2FA"
        >
          <i class="bi" :class="isTwoFactorEnabled ? 'bi-shield-check' : 'bi-shield-lock'"></i>
          <span class="d-none d-md-inline">Keamanan 2FA</span>
        </button>

        <!-- Tombol Keluar Minimalis -->
        <button 
          type="button" 
          class="btn btn-sm btn-outline-secondary py-1 px-2 px-sm-2.5 d-flex align-items-center gap-1.5"
          @click="handleLogout"
          title="Keluar dari sesi"
        >
          <i class="bi bi-box-arrow-right"></i>
          <span class="d-none d-sm-inline">Keluar</span>
        </button>
      </div>
    </div>
  </header>
</template>

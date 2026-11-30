<script setup>
import { useAuth } from '../services/auth'
import { isSidebarOpen, closeSidebar, openTwoFactorModal } from '../services/ui'

const { user, roleLabel, isTwoFactorEnabled } = useAuth()

function handleOpenTwoFactor() {
  closeSidebar()
  openTwoFactorModal()
}
</script>

<template>
  <!-- Mobile Backdrop Overlay -->
  <div 
    v-if="isSidebarOpen" 
    class="sidebar-backdrop d-lg-none" 
    @click="closeSidebar"
  ></div>

  <!-- Main Sidebar Navigation -->
  <aside class="sidebar" :class="{ 'is-open': isSidebarOpen }">
    <!-- Brand Header -->
    <div class="d-flex align-items-center px-4 border-bottom" style="height: 64px; border-color: #1e293b; flex-shrink: 0;">
      <div class="rounded-3 d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0" 
           style="width: 36px; height: 36px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); margin-right: 14px;">
        <i class="bi bi-box-seam-fill" style="font-size: 1.1rem;"></i>
      </div>
      <span class="text-white fw-bold" style="font-size: 1.15rem; letter-spacing: -0.02em;">Invenio</span>

      <!-- Mobile Close Button -->
      <button 
        type="button" 
        class="btn btn-sm text-slate-400 d-lg-none ms-auto p-1 lh-1 border-0" 
        style="background: transparent;"
        @click="closeSidebar" 
        aria-label="Tutup menu navigasi"
      >
        <i class="bi bi-x-lg fs-5"></i>
      </button>
    </div>

    <!-- Navigation Menu -->
    <div class="p-3 sidebar-menu-scroll">
      <div class="text-uppercase fw-bold mb-2 px-2" style="font-size: 0.6875rem; letter-spacing: 0.08em; color: #64748b;">
        Menu
      </div>
      <nav class="nav flex-column gap-1 mb-4">
        <router-link to="/dashboard" class="nav-link" active-class="active" @click="closeSidebar">
          <i class="bi bi-grid-1x2"></i>
          <span>Dashboard</span>
        </router-link>

        <router-link to="/items" class="nav-link" active-class="active" @click="closeSidebar">
          <i class="bi bi-boxes"></i>
          <span>Katalog Alat</span>
        </router-link>

        <router-link to="/loans" class="nav-link" active-class="active" @click="closeSidebar">
          <i class="bi bi-arrow-left-right"></i>
          <span>Peminjaman</span>
        </router-link>
      </nav>

      <!-- Menu Kelola / Administrasi -->
      <div class="text-uppercase fw-bold mb-2 px-2" style="font-size: 0.6875rem; letter-spacing: 0.08em; color: #64748b;">
        Kelola
      </div>
      <nav class="nav flex-column gap-1">
        <router-link to="/categories" class="nav-link" active-class="active" @click="closeSidebar">
          <i class="bi bi-tags"></i>
          <span>Kategori</span>
        </router-link>

        <router-link to="/reports" class="nav-link" active-class="active" @click="closeSidebar">
          <i class="bi bi-file-earmark-bar-graph"></i>
          <span>Laporan</span>
        </router-link>

        <button
          type="button"
          class="nav-link w-100 border-0 bg-transparent text-start"
          @click="handleOpenTwoFactor"
        >
          <i class="bi bi-shield-lock"></i>
          <span>Keamanan 2FA</span>
          <span
            class="ms-auto badge rounded-pill"
            :class="isTwoFactorEnabled ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'"
            style="font-size: 0.625rem;"
          >
            {{ isTwoFactorEnabled ? 'Aktif' : 'Off' }}
          </span>
        </button>
      </nav>
    </div>

    <!-- Footer Identitas Staf -->
    <div class="sidebar-footer">
      <div class="sidebar-user-card">
        <!-- Shape Bundar Avatar -->
        <div class="sidebar-user-avatar">
          {{ (user?.nama || 'U').charAt(0).toUpperCase() }}
        </div>
        <!-- Tulisan Administrator & Jabatan -->
        <div class="sidebar-user-info">
          <div class="sidebar-user-name">
            {{ user?.nama || 'Administrator' }}
          </div>
          <div class="sidebar-user-role">
            <span class="sidebar-status-dot"></span>
            <span>{{ roleLabel }}</span>
          </div>
        </div>
      </div>
    </div>
  </aside>
</template>

<style scoped>
/* Mobile Drawer Backdrop */
.sidebar-backdrop {
  position: fixed;
  inset: 0;
  background-color: rgba(15, 23, 42, 0.65);
  backdrop-filter: blur(4px);
  z-index: 1040;
  animation: fadeIn 0.2s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

/* Sidebar Responsive Styles */
.sidebar {
  width: 250px;
  background-color: #0f172a;
  color: #94a3b8;
  height: 100vh;
  max-height: 100vh;
  position: sticky;
  top: 0;
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  z-index: 1000;
  box-sizing: border-box;
}

/* Responsive Drawer Behavior for Screens < 992px */
@media (max-width: 991.98px) {
  .sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    width: 270px;
    max-width: 85vw;
    height: 100vh;
    z-index: 1050;
    transform: translateX(-100%);
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease;
  }

  .sidebar.is-open {
    transform: translateX(0);
    box-shadow: 0 0 35px rgba(0, 0, 0, 0.5);
  }
}

.sidebar-menu-scroll {
  flex: 1 1 0%;
  min-height: 0;
  overflow-y: auto;
}

.sidebar .nav-link {
  color: #94a3b8;
  font-weight: 500;
  font-size: 0.8125rem;
  padding: 0.55rem 0.875rem;
  border-radius: 0.5rem;
  display: flex;
  align-items: center;
  gap: 0.625rem;
  transition: all 0.15s ease-in-out;
}

.sidebar .nav-link:hover {
  color: #ffffff;
  background-color: #1e293b;
}

.sidebar .nav-link.active {
  color: #ffffff;
  background-color: rgba(79, 70, 229, 0.2);
  border: 1px solid rgba(99, 102, 241, 0.35);
  font-weight: 600;
}

.sidebar .nav-link.active i {
  color: #818cf8;
}

.sidebar-footer {
  padding: 14px 16px;
  border-top: 1px solid #1e293b;
  margin-top: auto;
  flex-shrink: 0;
  box-sizing: border-box;
}

.sidebar-user-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 10px 14px;
  background-color: rgba(30, 41, 59, 0.7);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 10px;
  box-sizing: border-box;
  width: 100%;
}

.sidebar-user-avatar {
  width: 38px;
  height: 38px;
  min-width: 38px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
  font-weight: 700;
  font-size: 13px;
  background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
  flex-shrink: 0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
}

.sidebar-user-info {
  overflow: hidden;
  flex: 1 1 0%;
  min-width: 0;
}

.sidebar-user-name {
  color: #ffffff;
  font-weight: 600;
  font-size: 13.5px;
  line-height: 1.25;
  letter-spacing: -0.01em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sidebar-user-role {
  color: #94a3b8;
  font-size: 11px;
  margin-top: 3px;
  display: flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sidebar-status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background-color: #34d399;
  flex-shrink: 0;
  display: inline-block;
}
</style>

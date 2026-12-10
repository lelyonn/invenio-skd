import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '../services/auth'
import api from '../api/axios'

import LoginView from '../views/LoginView.vue'
import DashboardView from '../views/DashboardView.vue'
import ItemsView from '../views/ItemsView.vue'
import LoansView from '../views/LoansView.vue'
import CategoriesView from '../views/CategoriesView.vue'
import ReportsView from '../views/ReportsView.vue'
import DecoyNotFoundView from '../views/DecoyNotFoundView.vue'

const DECOY_PATHS = [
  // CMS & Admin Panels
  '/wp-admin',
  '/wp-login.php',
  '/wp-config.php',
  '/xmlrpc.php',
  '/admin-panel',
  '/administrator',
  '/admin/login',
  '/cpanel',
  // Database & Admin Tools
  '/phpmyadmin',
  '/pma',
  '/adminer.php',
  '/dbadmin',
  // Config, Secrets, Git & Backups
  '/.env',
  '/.env.backup',
  '/.git/config',
  '/config.php',
  '/phpinfo.php',
  '/backup.sql',
  '/backup.zip',
  '/dump.sql',
  '/database.sql',
  // Laravel / API / Debug Recon
  '/telescope',
  '/horizon',
  '/actuator/env',
  '/debug/env',
  '/admin/users',
  '/swagger.json',
  '/debug/env',
  '/uasSKD/',
  '/graphql'
]

const routes = [
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { guestOnly: true }
  },
  {
    path: '/',
    redirect: () => {
      const auth = useAuth()
      return auth.isAuthenticated.value ? '/dashboard' : '/items'
    }
  },
  {
    path: '/peminjaman',
    redirect: '/items'
  },
  {
    path: '/katalog',
    redirect: '/items'
  },
  {
    path: '/items',
    name: 'items',
    component: ItemsView,
    meta: { requiresAuth: false } // Terbuka untuk Kru / Tamu Guest & Staf
  },
  {
    path: '/dashboard',
    name: 'dashboard',
    component: DashboardView,
    meta: { requiresAuth: true }
  },
  {
    path: '/loans',
    name: 'loans',
    component: LoansView,
    meta: { requiresAuth: true }
  },
  {
    path: '/categories',
    name: 'categories',
    component: CategoriesView,
    meta: { requiresAuth: true, staffOnly: true }
  },
  {
    path: '/reports',
    name: 'reports',
    component: ReportsView,
    meta: { requiresAuth: true, staffOnly: true }
  },
  ...DECOY_PATHS.map((path) => ({
    path,
    component: DecoyNotFoundView,
    meta: { isDecoy: true }
  })),
  {
    path: '/:pathMatch(.*)*',
    redirect: () => {
      const auth = useAuth()
      return auth.isAuthenticated.value ? '/dashboard' : '/items'
    }
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

// Navigation Guard untuk otentikasi & hak akses per peran (Role-based)
router.beforeEach((to, from, next) => {
  if (to.meta.isDecoy) {
    api.post('/decoy', { target_path: to.fullPath }).catch(() => {})
    return next()
  }

  const auth = useAuth()

  // Jika route butuh login dan user belum login -> arahkan ke halaman peminjaman publik (/items), bukan ke login!
  if (to.meta.requiresAuth && !auth.isAuthenticated.value) {
    return next({ name: 'items' })
  }

  // Jika route khusus tamu (seperti /login) dan user sudah login -> arahkan ke dashboard
  if (to.meta.guestOnly && auth.isAuthenticated.value) {
    return next({ name: 'dashboard' })
  }

  // Jika route khusus staf dan user bukan staf -> arahkan ke items
  if (to.meta.staffOnly && !auth.isStaff.value) {
    return next({ name: 'items' })
  }

  next()
})

export default router

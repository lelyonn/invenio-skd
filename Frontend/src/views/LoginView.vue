<script setup>
import { ref, computed, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../services/auth'

const router = useRouter()
const { loginStaff } = useAuth()

// Form inputs
const email = ref('')
const password = ref('')
const rememberMe = ref(false)

const isLoading = ref(false)
const errorMessage = ref('')
const errors = ref({})

// State untuk Progressive Delay & Account Lockout
const retryAfter = ref(0)
const isLocked = ref(false)
let countdownTimer = null

const formattedCountdown = computed(() => {
  if (retryAfter.value < 60) {
    return `${retryAfter.value} detik`
  }
  const mins = Math.floor(retryAfter.value / 60)
  const secs = retryAfter.value % 60
  return `${mins} menit ${secs.toString().padStart(2, '0')} detik`
})

function startCountdown(seconds) {
  stopCountdown()
  retryAfter.value = seconds

  countdownTimer = setInterval(() => {
    if (retryAfter.value > 1) {
      retryAfter.value -= 1
    } else {
      stopCountdown()
      isLocked.value = false
      errorMessage.value = ''
    }
  }, 1000)
}

function stopCountdown() {
  if (countdownTimer) {
    clearInterval(countdownTimer)
    countdownTimer = null
  }
  retryAfter.value = 0
}

onUnmounted(() => {
  stopCountdown()
})

// Fungsi quick fill untuk kemudahan demo pengujian
function quickFill(role) {
  if (retryAfter.value > 0) return
  errorMessage.value = ''
  errors.value = {}
  password.value = 'password'

  if (role === 'admin') {
    email.value = 'admin@invenio.test'
  } else if (role === 'petugas') {
    email.value = 'petugas@invenio.test'
  }
}

async function handleLogin() {
  if (retryAfter.value > 0) return

  isLoading.value = true
  errorMessage.value = ''
  errors.value = {}

  try {
    await loginStaff(email.value, password.value, rememberMe.value)
    stopCountdown()
    router.push('/dashboard')
  } catch (err) {
    const status = err.response?.status
    const data = err.response?.data || {}

    if (status === 429) {
      isLocked.value = Boolean(data.is_locked)
      errorMessage.value = data.message || 'Terlalu banyak percobaan gagal.'
      if (data.retry_after && data.retry_after > 0) {
        startCountdown(Number(data.retry_after))
      }
    } else if (status === 422) {
      errors.value = data.errors || {}
      errorMessage.value = data.message || 'Data yang dimasukkan tidak valid.'
    } else if (status === 401) {
      errorMessage.value = data.message || 'Kredensial email atau kata sandi tidak cocok.'
    } else {
      errorMessage.value = data.message || 'Gagal terhubung ke server backend.'
    }
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="min-vh-100 d-flex align-items-center justify-content-center py-5 px-3" style="background-color: #0f172a;">
    <div class="w-100" style="max-width: 420px;">
      <!-- Logo & Branding -->
      <div class="text-center mb-4">
        <div class="d-inline-flex text-white rounded-3 p-2.5 shadow-sm mb-2.5" 
             style="width: 44px; height: 44px; align-items: center; justify-content: center; background-color: var(--brand-600);">
          <i class="bi bi-box-seam-fill fs-5"></i>
        </div>
        <h4 class="text-white fw-bold mb-1" style="letter-spacing: -0.02em;">Invenio</h4>
        <p class="text-secondary small mb-0">Sistem Informasi Inventaris</p>
      </div>

      <!-- Card Login -->
      <div class="card border-0 shadow-lg p-3 p-sm-4 bg-white rounded-4">
        <div class="text-center mb-3">
          <span class="status-pill status-pill-dipinjam mb-2">
            <span class="dot"></span> Khusus Staf & Admin Gudang
          </span>
          <p class="text-secondary small mt-1 mb-0" style="font-size: 0.75rem;">
            Kru atau peminjam yang ingin mengajukan alat tidak perlu login. Cukup ajukan langsung melalui katalog.
          </p>
        </div>

        <!-- Alert Error / Lockout Message -->
        <div 
          v-if="errorMessage" 
          class="alert py-2 px-3 small d-flex align-items-start gap-2 mb-3 rounded-3"
          :class="isLocked ? 'alert-danger border-danger' : (retryAfter > 0 ? 'alert-warning' : 'alert-danger')"
        >
          <i class="bi mt-0.5" :class="isLocked ? 'bi-lock-fill' : 'bi-exclamation-circle-fill'"></i>
          <div>
            <div>{{ errorMessage }}</div>
            <div v-if="retryAfter > 0" class="fw-semibold mt-1">
              Tunggu: {{ formattedCountdown }}
            </div>
          </div>
        </div>

        <!-- Form Login Staf -->
        <form @submit.prevent="handleLogin">
          <!-- Input Email Staf -->
          <div class="mb-3">
            <label class="form-label">Email Staf</label>
            <div class="input-group">
              <span class="input-group-text bg-light text-secondary border-end-0">
                <i class="bi bi-envelope"></i>
              </span>
              <input 
                type="email" 
                class="form-control border-start-0" 
                :class="{ 'is-invalid': errors.email }"
                v-model="email" 
                placeholder="nama@invenio.test"
                :disabled="retryAfter > 0"
                required
              />
              <div v-if="errors.email" class="invalid-feedback">{{ errors.email[0] }}</div>
            </div>
          </div>

          <!-- Password Input -->
          <div class="mb-3">
            <label class="form-label">Kata Sandi</label>
            <div class="input-group">
              <span class="input-group-text bg-light text-secondary border-end-0">
                <i class="bi bi-key"></i>
              </span>
              <input 
                type="password" 
                class="form-control border-start-0" 
                :class="{ 'is-invalid': errors.password }"
                v-model="password" 
                placeholder="••••••••"
                :disabled="retryAfter > 0"
                required
              />
              <div v-if="errors.password" class="invalid-feedback">{{ errors.password[0] }}</div>
            </div>
          </div>

          <!-- Checkbox Remember Me -->
          <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="remember" v-model="rememberMe" :disabled="retryAfter > 0">
            <label class="form-check-label text-secondary small" for="remember">
              Ingat sesi di perangkat ini
            </label>
          </div>

          <!-- Tombol Masuk -->
          <button 
            type="submit" 
            class="btn btn-primary w-100 py-2.5 fw-semibold"
            :disabled="isLoading || retryAfter > 0"
          >
            <span v-if="isLoading" class="spinner-border spinner-border-sm me-1"></span>
            <span v-if="retryAfter > 0">Tunggu ({{ formattedCountdown }})</span>
            <span v-else>{{ isLoading ? 'Memverifikasi...' : 'Masuk ke Portal Staf' }}</span>
          </button>
        </form>

        <!-- Akun Demo Cepat -->
        <div class="mt-4 pt-3 border-top text-center">
          <span class="text-secondary small d-block mb-2" style="font-size: 0.75rem;">Akses Uji Coba Cepat:</span>
          <div class="d-flex justify-content-center gap-2 flex-wrap">
            <button 
              type="button" 
              class="btn btn-xs btn-outline-secondary py-1 px-2.5" 
              style="font-size: 0.75rem;" 
              :disabled="retryAfter > 0"
              @click="quickFill('admin')"
            >
              <i class="bi bi-shield-check text-primary me-1"></i> Admin Kantor
            </button>
            <button 
              type="button" 
              class="btn btn-xs btn-outline-secondary py-1 px-2.5" 
              style="font-size: 0.75rem;" 
              :disabled="retryAfter > 0"
              @click="quickFill('petugas')"
            >
              <i class="bi bi-box-seam text-success me-1"></i> Admin Gudang
            </button>
          </div>
        </div>
      </div>

      <!-- Guest catalog link -->
      <div class="text-center mt-3">
        <router-link to="/items" class="text-secondary small text-decoration-none">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog Peralatan
        </router-link>
      </div>
    </div>
  </div>
</template>
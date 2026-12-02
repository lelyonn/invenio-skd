<script setup>
import { ref, watch } from 'vue'
import { useAuth } from '../services/auth'
import { useDialog } from '../services/dialog'
import { isTwoFactorModalOpen, closeTwoFactorModal } from '../services/ui'

const {
  getTwoFactorStatus,
  setupTwoFactor,
  confirmTwoFactor,
  disableTwoFactor,
  setTwoFactorEnabled
} = useAuth()
const dialog = useDialog()

const isLoadingStatus = ref(false)
const isSubmitting = ref(false)
const twoFactorEnabled = ref(false)
const confirmedAt = ref(null)
const recoveryCodesRemaining = ref(0)

// State setup
const setupData = ref(null) // { secret, otpauth_url, qr_svg, qr_data_uri }
const confirmCode = ref('')
const recoveryCodes = ref([])

// State disable
const disablePassword = ref('')
const disableCode = ref('')

const errorMessage = ref('')
const errors = ref({})

function resetForms() {
  setupData.value = null
  confirmCode.value = ''
  recoveryCodes.value = []
  disablePassword.value = ''
  disableCode.value = ''
  errorMessage.value = ''
  errors.value = {}
}

async function loadStatus() {
  isLoadingStatus.value = true
  errorMessage.value = ''
  errors.value = {}

  try {
    const data = await getTwoFactorStatus()
    twoFactorEnabled.value = !!data.two_factor_enabled
    confirmedAt.value = data.two_factor_confirmed_at || null
    recoveryCodesRemaining.value = data.recovery_codes_remaining ?? 0
    setTwoFactorEnabled(twoFactorEnabled.value)
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat status keamanan 2FA.'
  } finally {
    isLoadingStatus.value = false
  }
}

watch(isTwoFactorModalOpen, (opened) => {
  if (opened) {
    resetForms()
    loadStatus()
  }
})

async function handleStartSetup() {
  isSubmitting.value = true
  errorMessage.value = ''
  errors.value = {}

  try {
    setupData.value = await setupTwoFactor()
    confirmCode.value = ''
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal membuat konfigurasi 2FA.'
  } finally {
    isSubmitting.value = false
  }
}

async function handleConfirmSetup() {
  isSubmitting.value = true
  errorMessage.value = ''
  errors.value = {}

  try {
    const data = await confirmTwoFactor(confirmCode.value)
    twoFactorEnabled.value = true
    confirmedAt.value = data.two_factor_confirmed_at || null
    recoveryCodes.value = data.recovery_codes || []
    recoveryCodesRemaining.value = recoveryCodes.value.length
    setupData.value = null
    confirmCode.value = ''
    dialog.toast('Autentikasi dua faktor (2FA) berhasil diaktifkan.', 'success')
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
      errorMessage.value = err.response.data.message || 'Kode OTP tidak valid.'
    } else {
      errorMessage.value = err.response?.data?.message || 'Gagal mengonfirmasi aktivasi 2FA.'
    }
  } finally {
    isSubmitting.value = false
  }
}

async function handleDisable() {
  isSubmitting.value = true
  errorMessage.value = ''
  errors.value = {}

  try {
    await disableTwoFactor(disablePassword.value, disableCode.value)
    twoFactorEnabled.value = false
    confirmedAt.value = null
    recoveryCodesRemaining.value = 0
    resetForms()
    dialog.toast('Autentikasi dua faktor (2FA) berhasil dinonaktifkan.', 'info')
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
      errorMessage.value = err.response.data.message || 'Verifikasi penonaktifan 2FA gagal.'
    } else {
      errorMessage.value = err.response?.data?.message || 'Gagal menonaktifkan 2FA.'
    }
  } finally {
    isSubmitting.value = false
  }
}

async function copyText(text, label) {
  try {
    await navigator.clipboard.writeText(text)
    dialog.toast(`${label} berhasil disalin ke clipboard.`, 'success')
  } catch (err) {
    dialog.toast(`Gagal menyalin ${label.toLowerCase()}. Silakan salin manual.`, 'warning')
  }
}

function handleClose() {
  resetForms()
  closeTwoFactorModal()
}
</script>

<template>
  <div
    v-if="isTwoFactorModalOpen"
    class="modal fade show d-block"
    tabindex="-1"
    style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(5px); z-index: 1060;"
    @click.self="handleClose"
  >
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
        <!-- Header -->
        <div class="modal-header border-bottom px-3 px-sm-4 py-3 bg-white d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center gap-2.5">
            <div class="thumb-box bg-indigo-50 text-primary border border-indigo-100 rounded-3" style="width: 38px; height: 38px;">
              <i class="bi bi-shield-lock-fill"></i>
            </div>
            <div>
              <h6 class="modal-title fw-bold text-dark mb-0">Keamanan 2FA (Google Authenticator)</h6>
              <span class="text-secondary small" style="font-size: 0.75rem;">
                Proteksi akun staf dengan Time-based One-Time Password (TOTP)
              </span>
            </div>
          </div>
          <button type="button" class="btn-close" @click="handleClose" aria-label="Tutup"></button>
        </div>

        <!-- Body -->
        <div class="modal-body px-3 px-sm-4 py-3">
          <!-- Loading State -->
          <div v-if="isLoadingStatus" class="text-center py-4">
            <div class="spinner-border text-primary spinner-border-sm me-2"></div>
            <span class="text-secondary small">Memuat status keamanan 2FA...</span>
          </div>

          <template v-else>
            <!-- Error Alert -->
            <div v-if="errorMessage" class="alert alert-danger py-2 px-3 small d-flex align-items-center gap-2 mb-3 rounded-3">
              <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
              <div>{{ errorMessage }}</div>
            </div>

            <!-- 1. Tampilan Recovery Codes (Sekali setelah konfirmasi berhasil) -->
            <template v-if="recoveryCodes.length > 0">
              <div class="alert alert-warning border-warning-subtle py-2.5 px-3 small rounded-3 mb-3">
                <div class="d-flex align-items-start gap-2">
                  <i class="bi bi-exclamation-triangle-fill text-warning fs-5 flex-shrink-0"></i>
                  <div>
                    <strong class="d-block text-dark mb-1">Simpan Recovery Codes Anda Sekarang!</strong>
                    <span class="text-secondary">
                      Kode cadangan berikut hanya ditampilkan <strong>satu kali</strong>. Simpan di tempat yang aman untuk mengakses akun jika perangkat Google Authenticator Anda hilang.
                    </span>
                  </div>
                </div>
              </div>

              <div class="row g-2 mb-3">
                <div v-for="code in recoveryCodes" :key="code" class="col-6">
                  <div class="bg-slate-50 border rounded-2 py-2 px-2.5 text-center font-monospace fw-bold text-dark small">
                    {{ code }}
                  </div>
                </div>
              </div>

              <div class="d-flex flex-wrap gap-2 justify-content-between">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-primary"
                  @click="copyText(recoveryCodes.join('\n'), 'Semua Recovery Code')"
                >
                  <i class="bi bi-clipboard"></i>
                  <span>Salin Semua Kode</span>
                </button>
                <button
                  type="button"
                  class="btn btn-sm btn-primary px-3"
                  @click="handleClose"
                >
                  <i class="bi bi-check-lg"></i>
                  <span>Saya Sudah Menyimpan</span>
                </button>
              </div>
            </template>

            <!-- 2. Jika 2FA Belum Aktif -->
            <template v-else-if="!twoFactorEnabled">
              <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-slate-50 border mb-3">
                <div>
                  <div class="fw-semibold text-dark small">Status Autentikasi Dua Faktor</div>
                  <div class="text-secondary" style="font-size: 0.75rem;">
                    Tambahkan verifikasi 6 digit OTP saat login portal staf.
                  </div>
                </div>
                <span class="status-pill status-pill-ditolak flex-shrink-0">
                  <span class="dot"></span> Nonaktif
                </span>
              </div>

              <!-- Belum klik Aktifkan -->
              <div v-if="!setupData" class="text-center py-2">
                <p class="text-secondary small mb-3">
                  Anda memerlukan aplikasi <strong>Google Authenticator</strong> atau aplikasi TOTP standar lainnya di ponsel untuk memindai QR Code.
                </p>
                <button
                  type="button"
                  class="btn btn-primary px-4 py-2"
                  :disabled="isSubmitting"
                  @click="handleStartSetup"
                >
                  <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
                  <i v-else class="bi bi-qr-code-scan"></i>
                  <span>{{ isSubmitting ? 'Menyiapkan QR Code...' : 'Aktifkan 2FA' }}</span>
                </button>
              </div>

              <!-- Sudah generate QR Code & menunggu konfirmasi 6 digit -->
              <div v-else>
                <div class="text-center mb-3">
                  <div class="d-inline-block p-2.5 bg-white border rounded-4 shadow-sm mb-2">
                    <img
                      :src="setupData.qr_data_uri"
                      alt="QR Code Google Authenticator"
                      class="d-block"
                      style="width: 196px; height: 196px;"
                    />
                  </div>
                  <div class="text-secondary small" style="font-size: 0.78rem;">
                    Pindai QR Code di atas dengan Google Authenticator, atau masukkan kunci manual berikut:
                  </div>
                </div>

                <!-- Manual Secret Key -->
                <div class="input-group input-group-sm mb-3">
                  <span class="input-group-text bg-light text-secondary fw-semibold">Secret Key</span>
                  <input
                    type="text"
                    class="form-control font-monospace fw-bold text-dark bg-white"
                    :value="setupData.secret"
                    readonly
                  />
                  <button
                    type="button"
                    class="btn btn-outline-secondary"
                    @click="copyText(setupData.secret, 'Secret Key')"
                  >
                    <i class="bi bi-clipboard"></i> Salin
                  </button>
                </div>

                <!-- Form Konfirmasi OTP -->
                <form @submit.prevent="handleConfirmSetup">
                  <div class="mb-3">
                    <label class="form-label">Masukkan Kode OTP 6 Digit untuk Konfirmasi</label>
                    <input
                      type="text"
                      inputmode="numeric"
                      autocomplete="one-time-code"
                      maxlength="6"
                      pattern="\d{6}"
                      class="form-control text-center font-monospace fw-bold"
                      style="letter-spacing: 0.3em; font-size: 1.05rem;"
                      :class="{ 'is-invalid': errors.code }"
                      v-model="confirmCode"
                      placeholder="000000"
                      required
                    />
                    <div v-if="errors.code" class="invalid-feedback">{{ errors.code[0] }}</div>
                  </div>

                  <div class="d-flex justify-content-end gap-2">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-secondary px-3"
                      @click="setupData = null; errorMessage = ''; errors = {}"
                    >
                      Batal
                    </button>
                    <button
                      type="submit"
                      class="btn btn-sm btn-primary px-3"
                      :disabled="isSubmitting"
                    >
                      <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
                      <span>{{ isSubmitting ? 'Mengonfirmasi...' : 'Konfirmasi & Aktifkan' }}</span>
                    </button>
                  </div>
                </form>
              </div>
            </template>

            <!-- 3. Jika 2FA Sudah Aktif -->
            <template v-else>
              <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-emerald-50 border border-emerald-100 mb-3">
                <div>
                  <div class="fw-bold text-dark small">2FA Aktif & Melindungi Akun Anda</div>
                  <div class="text-secondary" style="font-size: 0.75rem;">
                    Sisa Recovery Code cadangan: <strong>{{ recoveryCodesRemaining }} kode</strong>
                  </div>
                </div>
                <span class="status-pill status-pill-tersedia flex-shrink-0">
                  <span class="dot"></span> Aktif
                </span>
              </div>

              <div class="border-top pt-3">
                <h6 class="fw-bold text-dark small mb-1">Nonaktifkan 2FA</h6>
                <p class="text-secondary mb-3" style="font-size: 0.75rem;">
                  Untuk menonaktifkan autentikasi dua faktor, masukkan kata sandi akun Anda beserta kode OTP dari Google Authenticator (atau recovery code).
                </p>

                <form @submit.prevent="handleDisable">
                  <div class="mb-2.5">
                    <label class="form-label">Kata Sandi Saat Ini</label>
                    <input
                      type="password"
                      class="form-control"
                      :class="{ 'is-invalid': errors.password }"
                      v-model="disablePassword"
                      placeholder="Masukkan kata sandi"
                      required
                    />
                    <div v-if="errors.password" class="invalid-feedback">{{ errors.password[0] }}</div>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Kode OTP 6 Digit / Recovery Code</label>
                    <input
                      type="text"
                      autocomplete="off"
                      class="form-control font-monospace"
                      :class="{ 'is-invalid': errors.code }"
                      v-model="disableCode"
                      placeholder="Contoh: 123456 atau XXXX-XXXX"
                      required
                    />
                    <div v-if="errors.code" class="invalid-feedback">{{ errors.code[0] }}</div>
                  </div>

                  <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" @click="handleClose">
                      Tutup
                    </button>
                    <button
                      type="submit"
                      class="btn btn-sm btn-danger px-3"
                      :disabled="isSubmitting"
                    >
                      <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
                      <i v-else class="bi bi-shield-slash"></i>
                      <span>{{ isSubmitting ? 'Memproses...' : 'Nonaktifkan 2FA' }}</span>
                    </button>
                  </div>
                </form>
              </div>
            </template>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>

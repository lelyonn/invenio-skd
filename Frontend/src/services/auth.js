import { ref, computed } from 'vue'
import api from '../api/axios'

// State reaktif global user session
const token = ref(localStorage.getItem('invenio_token') || null)
const user = ref(JSON.parse(localStorage.getItem('invenio_user') || 'null'))

function persistSession(accessToken, userData) {
  token.value = accessToken
  user.value = userData

  localStorage.setItem('invenio_token', accessToken)
  localStorage.setItem('invenio_user', JSON.stringify(userData))
}

export function useAuth() {
  const isAuthenticated = computed(() => !!token.value)
  const isStaff = computed(() => ['admin', 'petugas', 'staff'].includes(user.value?.role))
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isPetugas = computed(() => user.value?.role === 'petugas')
  const isTwoFactorEnabled = computed(() => !!user.value?.two_factor_enabled)

  // Label jabatan untuk UI
  const roleLabel = computed(() => {
    if (isAdmin.value) return 'Admin Kantor'
    if (isPetugas.value) return 'Admin Gudang'
    return 'Staf'
  })

  // Login khusus Staf (Admin Kantor & Admin Gudang) via email + password
  async function loginStaff(email, password, ingatSaya = false, companyWebsite = '') {
    const response = await api.post('/auth/login/staff', {
      email,
      password,
      ingat_saya: ingatSaya,
      company_website: companyWebsite
    })

    const payload = response.data.data

    // Jika akun mengaktifkan 2FA, jangan simpan apa pun ke localStorage terlebih dahulu
    if (payload?.requires_2fa) {
      return payload
    }

    persistSession(payload.token, payload.user)
    return payload
  }

  // Verifikasi tahap kedua login 2FA (TOTP 6 digit atau recovery code)
  async function verifyTwoFactor(challengeToken, code) {
    const response = await api.post('/auth/2fa/verify', {
      challenge_token: challengeToken,
      code
    })

    const payload = response.data.data
    persistSession(payload.token, payload.user)
    return payload
  }

  // Ambil status 2FA terkini dari server
  async function getTwoFactorStatus() {
    const response = await api.get('/auth/2fa/status')
    return response.data.data
  }

  // Mulai setup 2FA: generate secret & QR SVG lokal
  async function setupTwoFactor() {
    const response = await api.post('/auth/2fa/setup')
    return response.data.data
  }

  // Konfirmasi aktivasi 2FA dengan kode OTP 6 digit pertama
  async function confirmTwoFactor(code) {
    const response = await api.post('/auth/2fa/confirm', { code })
    setTwoFactorEnabled(true)
    return response.data.data
  }

  // Nonaktifkan 2FA dengan verifikasi kata sandi + kode OTP / recovery code
  async function disableTwoFactor(password, code) {
    const response = await api.post('/auth/2fa/disable', { password, code })
    setTwoFactorEnabled(false)
    return response.data.data
  }

  function setTwoFactorEnabled(enabled) {
    if (user.value) {
      user.value = { ...user.value, two_factor_enabled: !!enabled }
      localStorage.setItem('invenio_user', JSON.stringify(user.value))
    }
  }

  // Ambil profil user terkini dari API
  async function fetchMe() {
    if (!token.value) return null
    try {
      const response = await api.get('/auth/me')
      user.value = response.data.data?.user ?? response.data.data
      localStorage.setItem('invenio_user', JSON.stringify(user.value))
      return user.value
    } catch (err) {
      logout()
      return null
    }
  }

  // Logout & bersihkan session
  async function logout() {
    try {
      if (token.value) {
        await api.post('/auth/logout')
      }
    } catch (err) {
      // Abaikan error saat proses logout jaringan
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('invenio_token')
      localStorage.removeItem('invenio_user')
    }
  }

  return {
    token,
    user,
    isAuthenticated,
    isStaff,
    isAdmin,
    isPetugas,
    isTwoFactorEnabled,
    roleLabel,
    loginStaff,
    verifyTwoFactor,
    getTwoFactorStatus,
    setupTwoFactor,
    confirmTwoFactor,
    disableTwoFactor,
    setTwoFactorEnabled,
    fetchMe,
    logout
  }
}

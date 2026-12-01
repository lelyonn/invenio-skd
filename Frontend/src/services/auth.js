import { ref, computed } from 'vue'
import api from '../api/axios'

// State reaktif global user session
const token = ref(localStorage.getItem('invenio_token') || null)
const user = ref(JSON.parse(localStorage.getItem('invenio_user') || 'null'))

export function useAuth() {
  const isAuthenticated = computed(() => !!token.value)
  const isStaff = computed(() => ['admin', 'petugas', 'staff'].includes(user.value?.role))
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isPetugas = computed(() => user.value?.role === 'petugas')

  // Label jabatan untuk UI
  const roleLabel = computed(() => {
    if (isAdmin.value) return 'Admin Kantor'
    if (isPetugas.value) return 'Admin Gudang'
    return 'Staf'
  })

  // Login khusus Staf (Admin Kantor & Admin Gudang) via email + password
  async function loginStaff(email, password, ingatSaya = false) {
    const response = await api.post('/auth/login/staff', {
      email,
      password,
      ingat_saya: ingatSaya
    })

    const payload = response.data.data
    token.value = payload.token
    user.value = payload.user

    localStorage.setItem('invenio_token', payload.token)
    localStorage.setItem('invenio_user', JSON.stringify(payload.user))

    return payload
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
    roleLabel,
    loginStaff,
    fetchMe,
    logout
  }
}

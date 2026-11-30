import axios from 'axios'

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  },
  timeout: 15000
})

// Request Interceptor: Otomatis sisipkan Bearer Token Sanctum
apiClient.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('invenio_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

// Response Interceptor: Tangani error global 401 (Sesi berakhir)
apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response && error.response.status === 401) {
      const hadToken = !!localStorage.getItem('invenio_token')
      localStorage.removeItem('invenio_token')
      localStorage.removeItem('invenio_user')

      // Hanya arahkan jika sesi staf berakhir di halaman privat, dan arahkan ke peminjaman publik
      if (hadToken && !['/items', '/katalog', '/peminjaman', '/'].includes(window.location.pathname)) {
        window.location.href = '/items'
      }
    }
    return Promise.reject(error)
  }
)

export default apiClient

<script setup>
import { ref, onMounted } from 'vue'
import { useDialog } from '../services/dialog'
import api from '../api/axios'

const dialog = useDialog()

const categories = ref([])
const isLoading = ref(true)
const errorMessage = ref('')

const showModal = ref(false)
const modalTitle = ref('Tambah Kategori')
const selectedCatId = ref(null)
const namaKategori = ref('')
const isSubmitting = ref(false)
const inputError = ref('')

async function fetchCategories() {
  isLoading.value = true
  errorMessage.value = ''
  try {
    const res = await api.get('/categories')
    categories.value = res.data.data || []
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat kategori.'
  } finally {
    isLoading.value = false
  }
}

function openCreateModal() {
  selectedCatId.value = null
  namaKategori.value = ''
  inputError.value = ''
  modalTitle.value = 'Tambah Kategori Baru'
  showModal.value = true
}

function openEditModal(cat) {
  selectedCatId.value = cat.id
  namaKategori.value = cat.nama
  inputError.value = ''
  modalTitle.value = 'Edit Kategori'
  showModal.value = true
}

async function handleSave() {
  if (!namaKategori.value.trim()) {
    inputError.value = 'Nama kategori wajib diisi.'
    return
  }

  isSubmitting.value = true
  inputError.value = ''

  try {
    if (selectedCatId.value) {
      await api.put(`/categories/${selectedCatId.value}`, { nama: namaKategori.value })
      dialog.toast('Kategori berhasil diperbarui.', 'success')
    } else {
      await api.post('/categories', { nama: namaKategori.value })
      dialog.toast('Kategori baru berhasil ditambahkan.', 'success')
    }
    showModal.value = false
    fetchCategories()
  } catch (err) {
    inputError.value = err.response?.data?.message || 'Gagal menyimpan kategori.'
  } finally {
    isSubmitting.value = false
  }
}

async function deleteCategory(cat) {
  const confirmed = await dialog.confirm({
    title: 'Hapus Kategori Inventaris',
    message: `Apakah Anda yakin ingin menghapus kategori "${cat.nama}"?\n\nPastikan tidak ada peralatan broadcast yang masih terikat dengan kategori ini.`,
    type: 'danger',
    confirmText: 'Ya, Hapus Kategori',
    cancelText: 'Batal'
  })
  if (!confirmed) return

  try {
    await api.delete(`/categories/${cat.id}`)
    dialog.toast(`Kategori "${cat.nama}" berhasil dihapus.`, 'success')
    fetchCategories()
  } catch (err) {
    dialog.alert({
      title: 'Gagal Menghapus Kategori',
      message: err.response?.data?.message || 'Gagal menghapus kategori karena masih terdapat barang terkait.',
      type: 'danger'
    })
  }
}

onMounted(() => {
  fetchCategories()
})
</script>

<template>
  <div class="p-3 p-md-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h4 class="fw-bold text-dark mb-0">Manajemen Kategori Barang</h4>
        <p class="text-secondary small mb-0 mt-1">Kelola klasifikasi inventaris peralatan broadcast station.</p>
      </div>

      <button type="button" class="btn btn-sm btn-primary px-3 py-1.5" @click="openCreateModal">
        <i class="bi bi-plus-circle"></i>
        <span>Tambah Kategori</span>
      </button>
    </div>

    <!-- Alert Error -->
    <div v-if="errorMessage" class="alert alert-danger py-2 px-3 small mb-4 rounded-3 d-flex align-items-center gap-2">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="text-center py-5">
      <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
      <p class="text-muted small mt-2">Memuat daftar kategori...</p>
    </div>

    <!-- Tabel Kategori -->
    <div v-else class="card overflow-hidden" style="max-width: 800px;">
      <div class="table-responsive">
        <table class="table-modern">
          <thead>
            <tr>
              <th style="width: 70px;">No</th>
              <th>Nama Kategori</th>
              <th style="width: 130px;" class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="categories.length === 0">
              <td colspan="3" class="text-center py-4 text-muted small">Belum ada kategori terdaftar.</td>
            </tr>
            <tr v-for="(cat, index) in categories" :key="cat.id">
              <td class="text-secondary small">{{ index + 1 }}</td>
              <td>
                <div class="fw-semibold text-dark">{{ cat.nama }}</div>
                <div class="text-secondary small" style="font-size: 0.75rem;">Kode: {{ cat.kode || 'CAT-' + cat.id }}</div>
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-light-subtle py-1 px-2 me-1" @click="openEditModal(cat)" title="Edit kategori">
                  <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" @click="deleteCategory(cat)" title="Hapus kategori">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Form Kategori -->
    <div v-if="showModal" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(5px); z-index: 1060;">
      <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          
          <div class="modal-header border-bottom px-4 py-3 bg-white d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2.5">
              <div class="thumb-box bg-indigo-50 text-primary border border-indigo-100 rounded-3" style="width: 36px; height: 36px;">
                <i class="bi bi-tags"></i>
              </div>
              <h6 class="modal-title fw-bold text-dark mb-0">{{ modalTitle }}</h6>
            </div>
            <button type="button" class="btn-close" @click="showModal = false" aria-label="Close"></button>
          </div>

          <form @submit.prevent="handleSave">
            <div class="modal-body px-4 py-3.5">
              <div class="mb-2">
                <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                <input 
                  type="text" 
                  class="form-control" 
                  :class="{ 'is-invalid': inputError }"
                  v-model="namaKategori" 
                  placeholder="Contoh: Kamera & Optik, Audio, Lighting"
                  required
                  autofocus
                />
                <div v-if="inputError" class="invalid-feedback">{{ inputError }}</div>
              </div>
            </div>

            <div class="modal-footer border-top px-4 py-3 bg-light d-flex justify-content-end gap-2">
              <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5" @click="showModal = false">Batal</button>
              <button type="submit" class="btn btn-sm btn-primary px-4 py-1.5 fw-semibold" :disabled="isSubmitting">
                <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
                <span>{{ isSubmitting ? 'Menyimpan...' : 'Simpan Kategori' }}</span>
              </button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</template>

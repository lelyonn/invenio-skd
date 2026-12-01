<script setup>
import { ref, onMounted } from 'vue'
import { useAuth } from '../services/auth'
import { useDialog } from '../services/dialog'
import api from '../api/axios'
import Pagination from '../components/Pagination.vue'
import ItemModal from '../components/ItemModal.vue'
import LoanModal from '../components/LoanModal.vue'

const { user, isStaff, isAuthenticated } = useAuth()
const dialog = useDialog()

const items = ref([])
const categories = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0, per_page: 12 })

// Filter & Pencarian
const search = ref('')
const categoryId = ref('')
const statusFilter = ref('')
const kondisiFilter = ref('')

const isLoading = ref(true)
const errorMessage = ref('')

// State Modal
const showItemModal = ref(false)
const selectedItemToEdit = ref(null)

const showLoanModal = ref(false)
const selectedItemToLoan = ref(null)

async function fetchCategories() {
  try {
    const res = await api.get('/categories')
    categories.value = res.data.data || []
  } catch (err) {
    console.error('Gagal memuat kategori:', err)
  }
}

async function fetchItems(page = 1) {
  isLoading.value = true
  errorMessage.value = ''

  try {
    const params = {
      page,
      per_page: 12
    }
    if (search.value) params.search = search.value
    if (categoryId.value) params.category_id = categoryId.value
    if (statusFilter.value) params.status = statusFilter.value
    if (kondisiFilter.value) params.kondisi = kondisiFilter.value

    const res = await api.get('/items', { params })
    items.value = res.data.data || []
    meta.value = res.data.meta || { current_page: 1, last_page: 1, total: 0 }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat daftar barang inventaris.'
  } finally {
    isLoading.value = false
  }
}

function handleSearch() {
  fetchItems(1)
}

function resetFilter() {
  search.value = ''
  categoryId.value = ''
  statusFilter.value = ''
  kondisiFilter.value = ''
  fetchItems(1)
}

function openCreateModal() {
  selectedItemToEdit.value = null
  showItemModal.value = true
}

function openEditModal(item) {
  selectedItemToEdit.value = item
  showItemModal.value = true
}

function openPinjamModal(item = null) {
  selectedItemToLoan.value = item
  showLoanModal.value = true
}

async function deleteItem(item) {
  const confirmed = await dialog.confirm({
    title: 'Hapus Peralatan TV',
    message: `Apakah Anda yakin ingin menghapus "${item.nama}"?\nTindakan ini permanen pada data inventaris.`,
    type: 'danger',
    confirmText: 'Hapus',
    cancelText: 'Batal'
  })
  if (!confirmed) return

  try {
    await api.delete(`/items/${item.id}`)
    dialog.toast(`Barang "${item.nama}" berhasil dihapus.`, 'success')
    fetchItems(meta.value.current_page)
  } catch (err) {
    if (err.response?.status === 403) {
      errorMessage.value = err.response?.data?.message || 'Akses ditolak. Anda tidak memiliki izin untuk menghapus barang.'
    } else {
      dialog.alert({
        title: 'Gagal Menghapus',
        message: err.response?.data?.message || 'Terjadi kesalahan saat menghapus barang.',
        type: 'danger'
      })
    }
  }
}

function getCategoryIcon(kode) {
  switch (kode) {
    case 'CAM': return { icon: 'bi-camera-video', bg: 'bg-indigo-50 text-primary', color: '#4f46e5' }
    case 'AUD': return { icon: 'bi-mic', bg: 'bg-emerald-50 text-success', color: '#10b981' }
    case 'LGT': return { icon: 'bi-lightbulb', bg: 'bg-amber-50 text-warning', color: '#f59e0b' }
    case 'BRD': return { icon: 'bi-broadcast', bg: 'bg-rose-50 text-danger', color: '#f43f5e' }
    case 'IT': return { icon: 'bi-laptop', bg: 'bg-blue-50 text-info', color: '#0ea5e9' }
    default: return { icon: 'bi-box-seam', bg: 'bg-slate-100 text-secondary', color: '#64748b' }
  }
}

onMounted(() => {
  fetchCategories()
  fetchItems()
})
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h4 class="fw-bold text-dark mb-1">Peminjaman & Katalog Alat</h4>
        <p class="text-secondary small mb-0">Daftar inventaris peralatan yang dapat diajukan untuk peminjaman.</p>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <button 
          type="button" 
          class="btn btn-primary"
          @click="openPinjamModal()"
        >
          <i class="bi bi-cart-plus-fill"></i>
          <span>Ajukan Peminjaman</span>
        </button>

        <button 
          v-if="user?.role === 'admin'"
          type="button" 
          class="btn btn-outline-secondary"
          @click="openCreateModal"
        >
          <i class="bi bi-plus-lg"></i>
          <span>Tambah Alat</span>
        </button>
      </div>
    </div>

    <!-- Filter & Search Toolbar Ringkas -->
    <div class="card p-3 mb-4">
      <div class="row g-2 align-items-center">
        <!-- Input Cari -->
        <div class="col-12 col-md-5">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-white border-end-0 text-secondary">
              <i class="bi bi-search"></i>
            </span>
            <input 
              type="text" 
              class="form-control border-start-0" 
              v-model="search" 
              placeholder="Cari nama atau kode peralatan..."
              @keyup.enter="handleSearch"
            />
          </div>
        </div>

        <!-- Filter Kategori -->
        <div class="col-6 col-md-3">
          <select class="form-select form-select-sm" v-model="categoryId" @change="handleSearch">
            <option value="">Semua Kategori</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.nama }} ({{ cat.kode }})
            </option>
          </select>
        </div>

        <!-- Filter Status Ketersediaan -->
        <div class="col-6 col-md-2">
          <select class="form-select form-select-sm" v-model="statusFilter" @change="handleSearch">
            <option value="">Semua Status</option>
            <option value="tersedia">Tersedia</option>
            <option value="dipinjam">Dipinjam</option>
            <option value="perbaikan">Perbaikan</option>
          </select>
        </div>

        <!-- Aksi Filter -->
        <div class="col-12 col-md-2 d-flex gap-1 justify-content-end">
          <button type="button" class="btn btn-sm btn-primary flex-grow-1" @click="handleSearch">
            Filter
          </button>
          <button type="button" class="btn btn-sm btn-light border" @click="resetFilter" title="Reset filter">
            <i class="bi bi-arrow-counterclockwise"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Alert Error -->
    <div v-if="errorMessage" class="alert alert-danger py-2 px-3 small mb-4">
      {{ errorMessage }}
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="text-center py-5">
      <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
      <p class="text-secondary small mt-2">Memuat inventaris peralatan...</p>
    </div>

    <!-- Tabel Data Modern -->
    <div v-else class="card overflow-hidden">
      <div class="table-responsive">
        <table class="table-modern">
          <thead>
            <tr>
              <th style="width: 130px;">Kode Alat</th>
              <th>Nama Peralatan & Lokasi Rak</th>
              <th style="width: 170px;">Kategori</th>
              <th style="width: 130px;">Stok Fisik</th>
              <th style="width: 130px;">Status</th>
              <th style="width: 120px;" class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="items.length === 0">
              <td colspan="6" class="text-center py-5 text-secondary small">
                <i class="bi bi-inbox fs-3 d-block mb-2 text-slate-300"></i>
                Tidak ada perlengkapan yang sesuai dengan filter.
              </td>
            </tr>
            <tr v-for="item in items" :key="item.id">
              <!-- 1. Kode Alat -->
              <td>
                <span class="font-monospace fw-bold small text-primary">{{ item.kode }}</span>
              </td>

              <!-- 2. Nama & Lokasi Rak -->
              <td>
                <div class="d-flex align-items-center gap-2.5">
                  <div 
                    class="thumb-box"
                    :style="`background-color: ${getCategoryIcon(item.category?.kode).color}15; color: ${getCategoryIcon(item.category?.kode).color};`"
                  >
                    <i class="bi" :class="getCategoryIcon(item.category?.kode).icon"></i>
                  </div>
                  <div>
                    <div class="fw-semibold text-dark" style="font-size: 13.5px;">{{ item.nama }}</div>
                    <div class="text-secondary small d-flex align-items-center gap-1" style="font-size: 11px;">
                      <i class="bi bi-geo-alt"></i> {{ item.lokasi || 'Gudang Utama' }}
                      <span class="text-slate-300">&bull;</span>
                      <span :class="item.kondisi === 'baik' ? 'text-success' : 'text-warning'">
                        {{ item.kondisi === 'baik' ? 'Kondisi Baik' : 'Perlu Servis' }}
                      </span>
                    </div>
                  </div>
                </div>
              </td>

              <!-- 3. Kategori -->
              <td>
                <span class="badge bg-light text-secondary border fw-medium px-2 py-1" style="font-size: 11px;">
                  {{ item.category?.nama || '-' }}
                </span>
              </td>

              <!-- 4. Stok Fisik -->
              <td>
                <span class="fw-bold" :class="item.stok_tersedia > 0 ? 'text-success' : 'text-danger'">
                  {{ item.stok_tersedia }}
                </span>
                <span class="text-secondary small"> / {{ item.total_stok }} unit</span>
              </td>

              <!-- 5. Status Pill -->
              <td>
                <span 
                  class="status-pill"
                  :class="{
                    'status-pill-tersedia': item.status === 'tersedia',
                    'status-pill-dipinjam': item.status === 'dipinjam',
                    'status-pill-perbaikan': item.status === 'perbaikan'
                  }"
                >
                  <span class="dot"></span>
                  <span>{{ item.status === 'tersedia' ? 'Tersedia' : (item.status === 'dipinjam' ? 'Dipinjam' : 'Perbaikan') }}</span>
                </span>
              </td>

              <!-- 6. Aksi -->
              <td class="text-end">
                <div class="d-inline-flex align-items-center gap-1">
                  <!-- Tombol Pinjam Kru -->
                  <button 
                    type="button" 
                    class="btn btn-sm btn-outline-primary py-1 px-2.5"
                    style="font-size: 12px;"
                    :disabled="item.stok_tersedia <= 0"
                    @click="openPinjamModal(item)"
                    title="Ajukan pinjam peralatan ini"
                  >
                    <i class="bi bi-cart-plus"></i>
                    <span>Pinjam</span>
                  </button>

                  <!-- Tombol Edit & Hapus Khusus Admin -->
                  <template v-if="user?.role === 'admin'">
                    <button 
                      type="button" 
                      class="btn btn-sm btn-light border py-1 px-2 text-secondary"
                      @click="openEditModal(item)"
                      title="Edit spesifikasi alat"
                    >
                      <i class="bi bi-pencil"></i>
                    </button>
                    <button 
                      type="button" 
                      class="btn btn-sm btn-light border py-1 px-2 text-danger"
                      @click="deleteItem(item)"
                      title="Hapus alat"
                    >
                      <i class="bi bi-trash"></i>
                    </button>
                  </template>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div class="px-4 py-3 border-top">
        <Pagination :meta="meta" @change-page="fetchItems" />
      </div>
    </div>

    <!-- Modals -->
    <ItemModal 
      :show="showItemModal" 
      :item="selectedItemToEdit" 
      :categories="categories"
      @close="showItemModal = false"
      @saved="showItemModal = false; fetchItems(meta.current_page)"
    />

    <LoanModal 
      :show="showLoanModal" 
      :available-items="items"
      :preselected-item="selectedItemToLoan"
      :is-staff="isStaff"
      @close="showLoanModal = false"
      @saved="fetchItems(meta.current_page)"
    />
  </div>
</template>

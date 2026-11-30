<script setup>
import { ref, onMounted } from 'vue'
import { useAuth } from '../services/auth'
import { useDialog } from '../services/dialog'
import api from '../api/axios'
import Pagination from '../components/Pagination.vue'
import LoanModal from '../components/LoanModal.vue'
import ReturnModal from '../components/ReturnModal.vue'

const { isStaff, isAdmin } = useAuth()
const dialog = useDialog()

const loans = ref([])
const availableItems = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0, per_page: 10, ringkasan_tab: {} })

// Filter tab status
const activeStatus = ref('semua')
const search = ref('')

const isLoading = ref(true)
const errorMessage = ref('')

// State Modals
const showLoanModal = ref(false)
const showReturnModal = ref(false)
const selectedLoanToVerify = ref(null)

// Action loading
const actionLoadingId = ref(null)

const statusFilters = [
  { value: 'semua', label: 'Semua' },
  { value: 'diajukan', label: 'Diajukan' },
  { value: 'disetujui', label: 'Disetujui' },
  { value: 'dipinjam', label: 'Dipinjam' },
  { value: 'selesai', label: 'Selesai' },
  { value: 'terlambat', label: 'Terlambat' },
  { value: 'ditolak', label: 'Ditolak' }
]

function getTabCount(val) {
  return meta.value.ringkasan_tab?.[val] ?? null
}

async function fetchAvailableItems() {
  try {
    const res = await api.get('/items', { params: { per_page: 100 } })
    availableItems.value = res.data.data || []
  } catch (err) {
    console.error('Gagal mengambil daftar barang:', err)
  }
}

async function fetchLoans(page = 1) {
  isLoading.value = true
  errorMessage.value = ''

  try {
    const params = {
      page,
      per_page: 10
    }
    if (activeStatus.value && activeStatus.value !== 'semua') {
      params.status = activeStatus.value
    }
    if (search.value) {
      params.search = search.value
    }

    const res = await api.get('/loans', { params })
    loans.value = res.data.data || []
    meta.value = res.data.meta || { current_page: 1, last_page: 1, total: 0, ringkasan_tab: {} }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat daftar peminjaman.'
  } finally {
    isLoading.value = false
  }
}

function selectTab(status) {
  activeStatus.value = status
  fetchLoans(1)
}

function openVerifyModal(loan) {
  selectedLoanToVerify.value = loan
  showReturnModal.value = true
}

// 1. Admin Kantor Setujui Permohonan Kru
async function handleSetujui(loan) {
  const confirmed = await dialog.confirm({
    title: 'Setujui Permohonan Peminjaman',
    message: `Setujui pengajuan ${loan.kode_transaksi || loan.kode} untuk kru ${loan.peminjam_nama || loan.peminjam?.nama} (${loan.peminjam_divisi || 'Liputan'})?`,
    type: 'success',
    confirmText: 'Setujui Permohonan',
    cancelText: 'Batal'
  })
  if (!confirmed) return

  actionLoadingId.value = loan.id
  errorMessage.value = ''

  try {
    const res = await api.post(`/loans/${loan.id}/setujui`)
    dialog.toast(`Permohonan ${loan.kode_transaksi || loan.kode} berhasil disetujui!`, 'success')
    
    const approvalUrl = res.data.surat_approval_url || getSuratApprovalUrl(loan)
    if (approvalUrl) {
      const cetak = await dialog.confirm({
        title: 'Cetak Dokumen 2: Approval Gudang',
        message: 'Permohonan telah disetujui. Ingin langsung membuka Dokumen 2 (Surat Persetujuan & Perintah Pengeluaran Gudang) untuk dicetak & distempel sekarang?',
        type: 'primary',
        confirmText: 'Buka Surat Approval',
        cancelText: 'Nanti'
      })
      if (cetak) {
        window.open(approvalUrl, '_blank')
      }
    }

    fetchLoans(meta.value.current_page)
  } catch (err) {
    dialog.alert({
      title: 'Gagal Menyetujui',
      message: err.response?.data?.message || 'Terjadi kesalahan saat menyetujui permohonan.',
      type: 'danger'
    })
  } finally {
    actionLoadingId.value = null
  }
}

// 2. Admin Kantor Tolak Permohonan Kru
async function handleTolak(loan) {
  const alasan = await dialog.prompt({
    title: 'Tolak Permohonan Peminjaman',
    message: `Alasan penolakan permohonan transaksi ${loan.kode_transaksi || loan.kode}:`,
    defaultValue: 'Jadwal pemakaian alat bentrok dengan siaran langsung utama',
    placeholder: 'Tuliskan alasan resmi penolakan...',
    type: 'danger',
    confirmText: 'Tolak Permohonan',
    cancelText: 'Batal'
  })
  if (!alasan) return

  actionLoadingId.value = loan.id
  errorMessage.value = ''

  try {
    await api.post(`/loans/${loan.id}/tolak`, { alasan })
    dialog.toast(`Permohonan ${loan.kode_transaksi || loan.kode} telah ditolak.`, 'warning')
    fetchLoans(meta.value.current_page)
  } catch (err) {
    dialog.alert({
      title: 'Gagal Menolak',
      message: err.response?.data?.message || 'Terjadi kesalahan saat menolak permohonan.',
      type: 'danger'
    })
  } finally {
    actionLoadingId.value = null
  }
}

// 3. Admin Gudang Serah Terima Fisik Alat (Potong Stok)
async function handleSerahTerima(loan) {
  const confirmed = await dialog.confirm({
    title: 'Serah Terima Fisik Peralatan',
    message: `Konfirmasi serah terima alat transaksi ${loan.kode_transaksi || loan.kode} kepada kru ${loan.peminjam_nama || loan.peminjam?.nama}?\n\nStok fisik di rak gudang akan otomatis dipotong.`,
    type: 'primary',
    confirmText: 'Serahkan Alat',
    cancelText: 'Batal'
  })
  if (!confirmed) return

  actionLoadingId.value = loan.id
  errorMessage.value = ''

  try {
    await api.post(`/loans/${loan.id}/serah-terima`)
    dialog.toast(`Serah terima berhasil dicatat! Status kini 'Sedang Dipinjam' dan stok terpotong.`, 'success')
    fetchLoans(meta.value.current_page)
    fetchAvailableItems()
  } catch (err) {
    dialog.alert({
      title: 'Gagal Serah Terima',
      message: err.response?.data?.message || 'Terjadi kesalahan saat memproses serah terima fisik.',
      type: 'danger'
    })
  } finally {
    actionLoadingId.value = null
  }
}

function onReturnVerified() {
  showReturnModal.value = false
  dialog.toast('Pengembalian barang berhasil diverifikasi! Stok gudang telah dipulihkan.', 'success')
  fetchLoans(meta.value.current_page)
  fetchAvailableItems()
}

// Helper Dokumen Cetak Surat
function getSuratPermohonanUrl(loan) {
  const kode = loan.kode_transaksi || loan.kode
  const base = import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1'
  return `${base}/public/loans/${kode}/surat-permohonan`
}

function getSuratApprovalUrl(loan) {
  const kode = loan.kode_transaksi || loan.kode
  const base = import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1'
  return `${base}/public/loans/${kode}/surat-approval`
}

function formatDate(dateStr) {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric'
  })
}

onMounted(() => {
  fetchAvailableItems()
  fetchLoans()
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h4 class="fw-bold text-dark mb-1">Peminjaman Alat</h4>
        <p class="text-secondary small mb-0">Kelola permohonan pinjam, persetujuan kantor, dan serah terima peralatan.</p>
      </div>

      <button 
        type="button" 
        class="btn btn-primary"
        @click="showLoanModal = true"
      >
        <i class="bi bi-plus-lg"></i>
        <span>Pengajuan Baru</span>
      </button>
    </div>

    <!-- Segmented Navigation Filter & Search Bar -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
      <!-- Segmented Pill Bar -->
      <div class="segmented-nav">
        <button
          v-for="f in statusFilters"
          :key="f.value"
          type="button"
          class="nav-btn"
          :class="{ 'active': activeStatus === f.value }"
          @click="selectTab(f.value)"
        >
          <span>{{ f.label }}</span>
          <span v-if="getTabCount(f.value) !== null" class="pill-count">
            {{ getTabCount(f.value) }}
          </span>
        </button>
      </div>

      <!-- Input Cari -->
      <div class="input-group input-group-sm w-100" style="max-width: 320px;">
        <span class="input-group-text bg-white border-end-0 text-secondary">
          <i class="bi bi-search"></i>
        </span>
        <input 
          type="text" 
          class="form-control border-start-0" 
          v-model="search" 
          placeholder="Cari kode TRX, nama, NIP..."
          @keyup.enter="fetchLoans(1)"
        />
      </div>
    </div>

    <!-- Error Alert -->
    <div v-if="errorMessage" class="alert alert-danger py-2 px-3 small mb-4">
      {{ errorMessage }}
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="text-center py-5">
      <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
      <p class="text-secondary small mt-2">Memuat data transaksi sirkulasi...</p>
    </div>

    <!-- Tabel Data Modern -->
    <div v-else class="card overflow-hidden">
      <div class="table-responsive">
        <table class="table-modern">
          <thead>
            <tr>
              <th style="min-width: 140px;">Kode TRX</th>
              <th>Kru Peminjam</th>
              <th>Peralatan</th>
              <th>Keperluan</th>
              <th style="min-width: 140px;">Jadwal</th>
              <th style="min-width: 120px;" class="text-center">Status</th>
              <th style="min-width: 130px;" class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loans.length === 0">
              <td colspan="7" class="text-center py-5 text-secondary small">
                <i class="bi bi-inbox fs-3 d-block mb-2 text-slate-300"></i>
                Tidak ada data peminjaman untuk status ini.
              </td>
            </tr>
            <tr v-for="loan in loans" :key="loan.id">
              <!-- 1. Kode Transaksi -->
              <td>
                <span class="font-monospace fw-bold small text-primary d-block">{{ loan.kode_transaksi || loan.kode }}</span>
                <span class="text-secondary" style="font-size: 10px;">ID: #{{ loan.id }}</span>
              </td>

              <!-- 2. Identitas Kru -->
              <td>
                <div class="fw-semibold text-dark" style="font-size: 13.5px;">{{ loan.peminjam_nama || loan.peminjam?.nama || '-' }}</div>
                <div class="d-flex align-items-center gap-1.5 mt-0.5">
                  <span class="badge bg-light text-secondary border fw-medium" style="font-size: 10px;">
                    {{ loan.peminjam_nip || loan.peminjam?.nim || '-' }}
                  </span>
                  <span class="text-secondary" style="font-size: 11px;">
                    &bull; {{ loan.peminjam_divisi || loan.peminjam?.divisi || 'Liputan' }}
                  </span>
                </div>
              </td>

              <!-- 3. Peralatan TV Dipinjam -->
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <span 
                    v-for="item in loan.items" 
                    :key="item.id || item.item_id" 
                    class="badge bg-light text-dark border fw-medium"
                    style="font-size: 11px;"
                  >
                    {{ item.nama }} <strong class="text-primary">&times;{{ item.jumlah ?? item.pivot?.jumlah ?? 1 }}</strong>
                  </span>
                </div>
              </td>

              <!-- 4. Keperluan Liputan -->
              <td style="max-width: 220px;">
                <div class="text-truncate small text-dark" :title="loan.keperluan || '-'">
                  {{ loan.keperluan || '-' }}
                </div>
                <div v-if="loan.catatan" class="text-truncate text-secondary fst-italic" style="font-size: 11px;" :title="loan.catatan">
                  <i class="bi bi-chat-left-dots me-1"></i>{{ loan.catatan }}
                </div>
              </td>

              <!-- 5. Jadwal Pinjam -->
              <td class="small" style="font-size: 12px;">
                <div><span class="text-secondary" style="font-size: 10px;">PINJAM:</span> {{ formatDate(loan.tanggal_pinjam) }}</div>
                <div>
                  <span class="text-secondary" style="font-size: 10px;">BATAS:</span> 
                  <span :class="{ 'text-danger fw-bold': loan.status === 'terlambat' }">
                    {{ formatDate(loan.batas_kembali || loan.batas_pengembalian) }}
                  </span>
                </div>
              </td>

              <!-- 6. Status Pill -->
              <td>
                <span 
                  class="status-pill"
                  :class="{
                    'status-pill-diajukan': loan.status === 'diajukan',
                    'status-pill-disetujui': loan.status === 'disetujui',
                    'status-pill-dipinjam': loan.status === 'dipinjam',
                    'status-pill-selesai': loan.status === 'selesai',
                    'status-pill-terlambat': loan.status === 'terlambat',
                    'status-pill-ditolak': loan.status === 'ditolak'
                  }"
                >
                  <span class="dot"></span>
                  <span>{{ loan.status?.toUpperCase() }}</span>
                </span>
              </td>

              <!-- 7. Aksi & Dokumen (Clean & Uncluttered) -->
              <td class="text-end">
                <div class="d-flex align-items-center justify-content-end gap-1">
                  <!-- Aksi Status 'diajukan' (Admin Kantor) -->
                  <template v-if="loan.status === 'diajukan'">
                    <button 
                      type="button" 
                      class="btn btn-sm btn-success py-1 px-2.5"
                      style="font-size: 12px;"
                      :disabled="actionLoadingId === loan.id"
                      @click="handleSetujui(loan)"
                      title="Setujui permohonan kru"
                    >
                      <i class="bi bi-check2"></i>
                      <span>Setujui</span>
                    </button>
                    <button 
                      type="button" 
                      class="btn btn-sm btn-light border py-1 px-2 text-danger"
                      style="font-size: 12px;"
                      :disabled="actionLoadingId === loan.id"
                      @click="handleTolak(loan)"
                      title="Tolak permohonan"
                    >
                      <i class="bi bi-x"></i>
                    </button>
                  </template>

                  <!-- Aksi Status 'disetujui' (Admin Gudang) -->
                  <template v-else-if="loan.status === 'disetujui'">
                    <button 
                      type="button" 
                      class="btn btn-sm btn-primary py-1 px-2.5"
                      style="font-size: 12px;"
                      :disabled="actionLoadingId === loan.id"
                      @click="handleSerahTerima(loan)"
                      title="Serah terima fisik alat ke kru"
                    >
                      <i class="bi bi-box-arrow-up-right"></i>
                      <span>Serahkan</span>
                    </button>
                  </template>

                  <!-- Aksi Status 'dipinjam' / 'terlambat' (Admin Gudang) -->
                  <template v-else-if="loan.status === 'dipinjam' || loan.status === 'terlambat'">
                    <button 
                      type="button" 
                      class="btn btn-sm btn-success py-1 px-2.5"
                      style="font-size: 12px;"
                      @click="openVerifyModal(loan)"
                      title="Verifikasi fisik barang kembali"
                    >
                      <i class="bi bi-shield-check"></i>
                      <span>Kembali</span>
                    </button>
                  </template>

                  <!-- Status Selesai / Ditolak -->
                  <span v-else-if="loan.status === 'selesai'" class="text-success small fw-medium" style="font-size: 12px;">
                    <i class="bi bi-check-all me-0.5"></i> Selesai
                  </span>
                  <span v-else-if="loan.status === 'ditolak'" class="text-secondary small" style="font-size: 12px;">
                    Ditolak
                  </span>

                  <!-- Tombol Cetak Dokumen (Dropdown Ringkas) -->
                  <div class="dropdown">
                    <button 
                      class="btn btn-sm btn-light border py-1 px-2 text-secondary" 
                      type="button" 
                      data-bs-toggle="dropdown" 
                      aria-expanded="false"
                      title="Cetak Dokumen Resmi"
                    >
                      <i class="bi bi-printer"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-1" style="font-size: 12px; min-width: 190px;">
                      <li>
                        <a 
                          class="dropdown-item d-flex align-items-center gap-2 py-1.5" 
                          :href="getSuratPermohonanUrl(loan)" 
                          target="_blank"
                        >
                          <i class="bi bi-file-earmark-text text-primary"></i>
                          <span>Surat Permohonan</span>
                        </a>
                      </li>
                      <li v-if="loan.status !== 'diajukan' && loan.status !== 'ditolak'">
                        <a 
                          class="dropdown-item d-flex align-items-center gap-2 py-1.5" 
                          :href="getSuratApprovalUrl(loan)" 
                          target="_blank"
                        >
                          <i class="bi bi-file-earmark-check text-success"></i>
                          <span>Surat Perintah Gudang</span>
                        </a>
                      </li>
                    </ul>
                  </div>

                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div class="px-4 py-3 border-top">
        <Pagination :meta="meta" @change-page="fetchLoans" />
      </div>
    </div>

    <!-- Modals -->
    <LoanModal 
      :show="showLoanModal" 
      :available-items="availableItems"
      :is-staff="isStaff"
      @close="showLoanModal = false"
      @saved="fetchLoans(1); fetchAvailableItems()"
    />

    <ReturnModal 
      :show="showReturnModal" 
      :loan="selectedLoanToVerify"
      @close="showReturnModal = false"
      @verified="onReturnVerified"
    />
  </div>
</template>

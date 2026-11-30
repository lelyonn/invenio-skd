<script setup>
import { ref, onMounted } from 'vue'
import { useDialog } from '../services/dialog'
import api from '../api/axios'

const dialog = useDialog()
const reportData = ref(null)
const isLoading = ref(true)
const errorMessage = ref('')

async function fetchReports() {
  isLoading.value = true
  errorMessage.value = ''
  try {
    const res = await api.get('/reports')
    reportData.value = res.data.data || null
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat data laporan.'
  } finally {
    isLoading.value = false
  }
}

// Download CSV helper
async function downloadCsv(type) {
  try {
    const res = await api.get(`/export/${type}`, {
      responseType: 'blob'
    })
    const blob = new Blob([res.data], { type: 'text/csv' })
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `invenio_export_${type}_${new Date().toISOString().slice(0, 10)}.csv`
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    window.URL.revokeObjectURL(url)
    dialog.toast(`Berkas CSV data ${type} berhasil diunduh.`, 'success')
  } catch (err) {
    dialog.alert({
      title: 'Gagal Unduh Berkas',
      message: 'Terjadi kendala saat memproses dan mengunduh berkas CSV.',
      type: 'danger'
    })
  }
}

onMounted(() => {
  fetchReports()
})
</script>

<template>
  <div class="p-3 p-md-4">
    <!-- Header & Ekspor Actions -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h4 class="fw-bold text-dark mb-0">Laporan Analitik & Ekspor Data</h4>
        <p class="text-secondary small mb-0 mt-1">Tren sirkulasi bulanan dan unduh berkas data inventaris CSV.</p>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5" @click="downloadCsv('items')">
          <i class="bi bi-file-earmark-spreadsheet text-success"></i>
          <span>Ekspor Barang CSV</span>
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5" @click="downloadCsv('loans')">
          <i class="bi bi-file-earmark-spreadsheet text-success"></i>
          <span>Ekspor Peminjaman CSV</span>
        </button>
      </div>
    </div>

    <!-- Alert Error -->
    <div v-if="errorMessage" class="alert alert-danger py-2 px-3 small mb-4 rounded-3 d-flex align-items-center gap-2">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="text-center py-5">
      <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
      <p class="text-muted small mt-2">Menghitung dan memuat laporan...</p>
    </div>

    <template v-else-if="reportData">
      <div class="row g-4">
        <!-- Distribusi Aset per Kategori -->
        <div class="col-12 col-lg-5">
          <div class="card overflow-hidden h-100">
            <div class="card-header">
              <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-pie-chart text-primary"></i>
                <span>Distribusi Aset per Kategori</span>
              </h6>
            </div>

            <div class="table-responsive">
              <table class="table-modern">
                <thead>
                  <tr>
                    <th>Kategori</th>
                    <th class="text-center" style="width: 100px;">Total Unit</th>
                    <th class="text-center" style="width: 100px;">Tersedia</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="cat in reportData.distribusi_kategori || []" :key="cat.kategori">
                    <td class="fw-semibold text-dark">{{ cat.kategori }}</td>
                    <td class="text-center">
                      <span class="badge bg-light text-secondary border font-monospace">{{ cat.total_aset }}</span>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-emerald-50 text-success border border-emerald-100 font-monospace">{{ cat.total_tersedia }}</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Tren Bulanan Peminjaman vs Pengembalian -->
        <div class="col-12 col-lg-7">
          <div class="card overflow-hidden h-100">
            <div class="card-header">
              <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-graph-up text-primary"></i>
                <span>Tren Transaksi Sirkulasi Bulanan</span>
              </h6>
            </div>

            <div class="table-responsive">
              <table class="table-modern">
                <thead>
                  <tr>
                    <th>Periode Bulan</th>
                    <th class="text-center">Total Pinjam</th>
                    <th class="text-center">Total Kembali</th>
                    <th class="text-end">Rasio Selesai</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="!reportData.tren_bulanan || reportData.tren_bulanan.length === 0">
                    <td colspan="4" class="text-center py-4 text-muted small">Belum ada riwayat transaksi bulanan.</td>
                  </tr>
                  <tr v-for="tren in reportData.tren_bulanan || []" :key="tren.periode">
                    <td class="fw-bold text-dark font-monospace">{{ tren.periode }}</td>
                    <td class="text-center">
                      <span class="badge bg-indigo-50 text-primary border border-indigo-100 font-monospace">{{ tren.total_pinjam }}</span>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-emerald-50 text-success border border-emerald-100 font-monospace">{{ tren.total_kembali }}</span>
                    </td>
                    <td class="text-end">
                      <span class="small fw-semibold text-secondary">
                        {{ tren.total_pinjam > 0 ? Math.round((tren.total_kembali / tren.total_pinjam) * 100) : 0 }}%
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

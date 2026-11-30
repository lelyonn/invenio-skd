<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../services/auth'
import api from '../api/axios'
import StatCard from '../components/StatCard.vue'

const router = useRouter()
const { user, isStaff, roleLabel } = useAuth()

const summary = ref({
  total_aset: 0,
  stok_tersedia: 0,
  stok_dipinjam: 0,
  stok_perbaikan: 0,
  persentase_perubahan: 0,
  transaksi_bulan_ini: 0,
  aktivitas_terbaru: []
})

const isLoading = ref(true)
const errorMessage = ref('')

async function fetchSummary() {
  isLoading.value = true
  errorMessage.value = ''

  try {
    const response = await api.get('/dashboard/summary')
    const data = response.data.data
    summary.value = {
      total_aset: data.total_aset ?? 0,
      stok_tersedia: data.tersedia ?? data.stok_tersedia ?? 0,
      stok_dipinjam: data.sedang_dipinjam ?? data.stok_dipinjam ?? 0,
      stok_perbaikan: data.perlu_perbaikan ?? data.stok_perbaikan ?? 0,
      persentase_perubahan: data.perubahan_bulan_lalu?.persentase ?? data.persentase_perubahan ?? 0,
      transaksi_bulan_ini: data.perubahan_bulan_lalu?.transaksi_bulan_ini ?? data.transaksi_bulan_ini ?? 0,
      aktivitas_terbaru: data.aktivitas_terbaru || []
    }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat ringkasan dashboard.'
  } finally {
    isLoading.value = false
  }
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
  fetchSummary()
})
</script>

<template>
  <div class="p-3 p-md-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h4 class="fw-bold text-dark mb-1">Dashboard</h4>
        <p class="text-secondary small mb-0">
          Ringkasan inventaris peralatan siaran dan status peminjaman terkini.
        </p>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <router-link to="/items" class="btn btn-sm btn-outline-secondary px-3 py-1.5">
          <i class="bi bi-camera-video"></i>
          <span>Katalog Alat</span>
        </router-link>
        <router-link to="/loans" class="btn btn-sm btn-primary px-3 py-1.5">
          <i class="bi bi-arrow-left-right"></i>
          <span>Peminjaman Alat</span>
        </router-link>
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
      <p class="text-muted small mt-2">Memuat data...</p>
    </div>

    <template v-else>
      <!-- Metrik StatCards (Grid 4 Kolom) -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
          <StatCard 
            title="Total Inventaris"
            :value="summary.total_aset"
            subtitle="Unit terdaftar di gudang"
            icon="bi-camera-video"
            icon-bg="bg-indigo-50 text-primary"
          />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <StatCard 
            title="Alat Tersedia"
            :value="summary.stok_tersedia"
            subtitle="Siap dipinjam"
            icon="bi-check-circle"
            icon-bg="bg-emerald-50 text-success"
          />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <StatCard 
            title="Sedang Dipinjam"
            :value="summary.stok_dipinjam"
            subtitle="Di lapangan / studio"
            icon="bi-broadcast"
            icon-bg="bg-amber-50 text-warning"
          />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <StatCard 
            title="Dalam Perbaikan"
            :value="summary.stok_perbaikan"
            subtitle="Jadwal maintenance"
            icon="bi-tools"
            icon-bg="bg-rose-50 text-danger"
          />
        </div>
      </div>

      <!-- Informasi Aktivitas Peminjaman Terbaru -->
      <div class="card overflow-hidden">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h6 class="fw-bold text-dark mb-0">Aktivitas Peminjaman Terkini</h6>
            <span class="text-secondary small" style="font-size: 0.75rem;">Daftar transaksi peminjaman terbaru</span>
          </div>
          <router-link to="/loans" class="btn btn-sm btn-outline-primary py-1 px-3">
            <span>Lihat Semua</span>
            <i class="bi bi-arrow-right ms-1"></i>
          </router-link>
        </div>

        <div class="table-responsive">
          <table class="table-modern">
            <thead>
              <tr>
                <th style="min-width: 140px;">Kode Transaksi</th>
                <th>Kru Peminjam</th>
                <th>Daftar Alat</th>
                <th style="min-width: 120px;">Tgl Pinjam</th>
                <th style="min-width: 120px;">Batas Kembali</th>
                <th class="text-center" style="min-width: 120px;">Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="summary.aktivitas_terbaru.length === 0">
                <td colspan="6" class="text-center py-5 text-muted small">
                  <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                  Belum ada aktivitas transaksi peminjaman.
                </td>
              </tr>
              <tr v-for="loan in summary.aktivitas_terbaru" :key="loan.id">
                <td class="text-nowrap">
                  <span class="font-monospace fw-semibold text-primary small px-2 py-0.5 rounded bg-light border">
                    {{ loan.kode_transaksi || loan.kode }}
                  </span>
                </td>
                <td>
                  <div class="fw-semibold text-dark">{{ loan.peminjam_nama || loan.peminjam?.nama || '-' }}</div>
                  <div class="text-secondary small d-flex align-items-center gap-1.5 mt-0.5" style="font-size: 0.75rem;">
                    <span v-if="loan.peminjam_nip || loan.peminjam?.nim">NIP: {{ loan.peminjam_nip || loan.peminjam?.nim }}</span>
                    <span v-if="loan.peminjam_divisi || loan.peminjam?.divisi" class="text-muted">• {{ loan.peminjam_divisi || loan.peminjam?.divisi }}</span>
                  </div>
                </td>
                <td>
                  <div class="d-flex flex-wrap gap-1">
                    <span v-for="item in loan.items" :key="item.id || item.item_id" class="badge bg-light text-dark border fw-normal" style="font-size: 0.75rem;">
                      {{ item.nama }} ({{ item.jumlah ?? item.pivot?.jumlah ?? 1 }}x)
                    </span>
                  </div>
                </td>
                <td class="small text-secondary text-nowrap">{{ formatDate(loan.tanggal_pinjam) }}</td>
                <td class="small text-secondary text-nowrap">{{ formatDate(loan.batas_kembali) }}</td>
                <td class="text-center text-nowrap">
                  <span class="status-pill" :class="'status-pill-' + (loan.status || 'diajukan')">
                    <span class="dot"></span>
                    {{ loan.status ? loan.status.charAt(0).toUpperCase() + loan.status.slice(1) : '-' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>

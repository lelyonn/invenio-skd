<script setup>
import { ref } from 'vue'
import api from '../api/axios'

const props = defineProps({
  show: { type: Boolean, default: false },
  loan: { type: Object, default: null }
})

const emit = defineEmits(['close', 'verified'])

const hasilPemeriksaan = ref('baik_lengkap')
const catatan = ref('')
const isSubmitting = ref(false)
const errorMessage = ref('')

async function handleVerify() {
  if (!props.loan?.id) return
  isSubmitting.value = true
  errorMessage.value = ''

  try {
    await api.post(`/loans/${props.loan.id}/verifikasi`, {
      hasil_pemeriksaan: hasilPemeriksaan.value,
      catatan: catatan.value || null
    })
    emit('verified')
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memverifikasi pengembalian.'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div v-if="show" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(5px); z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
        
        <!-- Modal Header -->
        <div class="modal-header border-bottom px-3 px-sm-4 py-3 bg-white d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center gap-2.5">
            <div class="thumb-box bg-emerald-50 text-success border border-emerald-100 rounded-3" style="width: 36px; height: 36px;">
              <i class="bi bi-box-seam"></i>
            </div>
            <div>
              <h6 class="modal-title fw-bold text-dark mb-0">Verifikasi Pengembalian Gudang</h6>
              <span class="text-secondary small" style="font-size: 0.75rem;">Pemeriksaan Fisik Peralatan Siaran</span>
            </div>
          </div>
          <button type="button" class="btn-close" @click="emit('close')" aria-label="Close"></button>
        </div>

        <form @submit.prevent="handleVerify">
          <div class="modal-body px-3 px-sm-4 py-3">
            <div v-if="errorMessage" class="alert alert-danger py-2 px-3 small rounded-3 mb-3">{{ errorMessage }}</div>

            <!-- Ringkasan Pinjaman Kru -->
            <div class="card p-3 rounded-3 mb-3 bg-slate-50 border small">
              <div class="d-flex justify-content-between mb-1.5 pb-1 border-bottom">
                <span class="text-secondary">Kode Transaksi:</span>
                <strong class="text-primary font-monospace">{{ loan?.kode_transaksi || loan?.kode || '-' }}</strong>
              </div>
              <div class="d-flex justify-content-between mb-1.5 pb-1 border-bottom">
                <span class="text-secondary">Kru Peminjam:</span>
                <span class="fw-semibold text-dark">{{ loan?.peminjam_nama || loan?.peminjam?.nama || '-' }} ({{ loan?.peminjam_nip || loan?.peminjam?.nim || '-' }})</span>
              </div>
              <div class="d-flex justify-content-between mb-1.5 pb-1 border-bottom">
                <span class="text-secondary">Divisi:</span>
                <span class="text-dark">{{ loan?.peminjam_divisi || loan?.peminjam?.divisi || '-' }}</span>
              </div>
              <div class="d-flex justify-content-between mb-1.5 pb-1 border-bottom">
                <span class="text-secondary">Peralatan:</span>
                <span class="text-dark fw-medium">
                  <span v-for="item in loan?.items" :key="item.id || item.item_id" class="badge bg-light text-dark border me-1 fw-normal">
                    {{ item.nama }} ({{ item.jumlah || item.pivot?.jumlah || 1 }}x)
                  </span>
                </span>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-secondary">Batas Kembali:</span>
                <span class="text-dark">{{ loan?.batas_kembali || loan?.batas_pengembalian || '-' }}</span>
              </div>
            </div>

            <!-- Hasil Pemeriksaan Fisik (Radio Buttons) -->
            <div class="mb-3">
              <label class="form-label">Hasil Pemeriksaan Fisik Alat <span class="text-danger">*</span></label>
              
              <!-- Option Baik -->
              <div 
                class="card p-3 border mb-2 cursor-pointer transition"
                :class="{ 'border-success bg-emerald-50': hasilPemeriksaan === 'baik_lengkap' }"
                @click="hasilPemeriksaan = 'baik_lengkap'"
              >
                <div class="form-check mb-0">
                  <input 
                    class="form-check-input" 
                    type="radio" 
                    name="kondisi" 
                    id="kondisiBaik" 
                    value="baik_lengkap" 
                    v-model="hasilPemeriksaan"
                  />
                  <label class="form-check-label fw-semibold text-dark cursor-pointer" for="kondisiBaik">
                    <i class="bi bi-check-circle-fill text-success me-1"></i>
                    Baik & Lengkap (Stok Gudang Otomatis Dipulihkan)
                  </label>
                  <p class="text-secondary small mb-0 mt-1" style="font-size: 0.75rem;">
                    Semua unit kamera/audio/lighting kembali utuh tanpa cacat. Stok barang di rak gudang akan bertambah otomatis.
                  </p>
                </div>
              </div>

              <!-- Option Rusak -->
              <div 
                class="card p-3 border cursor-pointer transition" 
                :class="{ 'border-danger bg-rose-50': hasilPemeriksaan === 'rusak_hilang' }"
                @click="hasilPemeriksaan = 'rusak_hilang'"
              >
                <div class="form-check mb-0">
                  <input 
                    class="form-check-input" 
                    type="radio" 
                    name="kondisi" 
                    id="kondisiRusak" 
                    value="rusak_hilang" 
                    v-model="hasilPemeriksaan"
                  />
                  <label class="form-check-label fw-semibold text-dark cursor-pointer" for="kondisiRusak">
                    <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>
                    Ada Kerusakan / Kehilangan Aksesoris
                  </label>
                  <p class="text-secondary small mb-0 mt-1" style="font-size: 0.75rem;">
                    Terdapat cacat fisik atau kelengkapan hilang (kabel, baterai, filter). Wajib dicatat di bawah untuk perbaikan.
                  </p>
                </div>
              </div>
            </div>

            <!-- Catatan Pemeriksaan -->
            <div class="mb-2">
              <label class="form-label">Catatan Kondisi Fisik Alat</label>
              <textarea 
                class="form-control" 
                rows="2"
                v-model="catatan" 
                placeholder="Contoh: Body kamera bersih, lensa mulus, baterai 2 unit lengkap..."
              ></textarea>
            </div>
          </div>

          <div class="modal-footer border-top px-3 px-sm-4 py-3 bg-light d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5" @click="emit('close')">
              Batal
            </button>
            <button 
              type="submit" 
              class="btn btn-sm btn-success px-4 py-1.5 fw-semibold"
              :disabled="isSubmitting"
            >
              <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
              <i v-else class="bi bi-check-lg me-1"></i>
              <span>Konfirmasi Pengembalian</span>
            </button>
          </div>
        </form>

      </div>
    </div>
  </div>
</template>

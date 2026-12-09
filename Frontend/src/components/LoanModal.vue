<script setup>
import { ref, computed, watch } from 'vue'
import { useDialog } from '../services/dialog'
import api from '../api/axios'
import MathCaptcha from './MathCaptcha.vue'

const props = defineProps({
  show: { type: Boolean, default: false },
  availableItems: { type: Array, default: () => [] },
  preselectedItem: { type: Object, default: null },
  isStaff: { type: Boolean, default: false }
})

const emit = defineEmits(['close', 'saved'])
const dialog = useDialog()

// Default dates
const todayStr = new Date().toISOString().slice(0, 10)
const defaultReturn = new Date(Date.now() + 2 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10)

const form = ref({
  nip: '',
  nama: '',
  divisi: 'Tim Liputan News',
  keperluan: '',
  tanggal_pinjam: todayStr,
  batas_kembali: defaultReturn,
  selected_item_id: '',
  jumlah: 1,
  catatan: '',
  company_website: ''
})

const divisionOptions = [
  'Tim Liputan News',
  'Tim Produksi Program & Talkshow',
  'Studio & Master Control (MCR)',
  'Departemen Teknik & Transmisi',
  'Dokumentasi & Creative Lab',
  'Divisi Lainnya'
]

const errors = ref({})
const isSubmitting = ref(false)
const submissionSuccess = ref(false)
const createdLoan = ref(null)
const suratPermohonanUrl = ref('')
const captchaRef = ref(null)
const captcha = ref({
  captcha_token: '',
  captcha_answer: ''
})

// Watch preselected item
watch(() => props.preselectedItem, (newVal) => {
  if (newVal) {
    form.value.selected_item_id = newVal.id
    form.value.jumlah = 1
  }
}, { immediate: true })

// Reset state when modal is opened or closed
watch(() => props.show, (newVal) => {
  if (newVal) {
    submissionSuccess.value = false
    createdLoan.value = null
    suratPermohonanUrl.value = ''
    errors.value = {}
    captcha.value = { captcha_token: '', captcha_answer: '' }
    if (!form.value.nip) {
      form.value.tanggal_pinjam = new Date().toISOString().slice(0, 10)
      form.value.batas_kembali = new Date(Date.now() + 2 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10)
    }
  }
})

const selectedItem = computed(() => {
  return props.availableItems.find(i => i.id === Number(form.value.selected_item_id))
})

const maxStock = computed(() => {
  return selectedItem.value ? selectedItem.value.stok_tersedia : 1
})

const isCaptchaFilled = computed(() => {
  return Boolean(captcha.value.captcha_token) && String(captcha.value.captcha_answer).trim() !== ''
})

function quickFillKru() {
  form.value.nip = 'TTV-2041'
  form.value.nama = 'Budi Santoso'
  form.value.divisi = 'Tim Liputan News'
  form.value.keperluan = 'Liputan Breaking News Sidang Tipikor di PN Jakarta'
  form.value.catatan = 'Mohon sertakan baterai cadangan & wireless mic transmitter'
}

async function handleSubmit() {
  errors.value = {}
  isSubmitting.value = true

  const payload = {
    nip: form.value.nip,
    nama: form.value.nama,
    divisi: form.value.divisi,
    keperluan: form.value.keperluan,
    tanggal_pinjam: form.value.tanggal_pinjam,
    batas_kembali: form.value.batas_kembali,
    items: [
      {
        item_id: Number(form.value.selected_item_id),
        jumlah: Number(form.value.jumlah)
      }
    ],
    catatan: form.value.catatan || null,
    captcha_token: captcha.value.captcha_token,
    captcha_answer: Number(captcha.value.captcha_answer),
    company_website: form.value.company_website
  }

  try {
    const res = await api.post('/public/loans', payload)
    createdLoan.value = res.data.data
    suratPermohonanUrl.value = res.data.surat_permohonan_url || res.data.surat_url
    submissionSuccess.value = true
    emit('saved')
  } catch (err) {
    captchaRef.value?.refresh()
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
    } else {
      dialog.alert({
        title: 'Gagal Mengajukan Permohonan',
        message: err.response?.data?.message || 'Terjadi kesalahan saat mengajukan peminjaman alat ke server.',
        type: 'danger'
      })
    }
  } finally {
    isSubmitting.value = false
  }
}

function printSurat() {
  if (suratPermohonanUrl.value) {
    window.open(suratPermohonanUrl.value, '_blank')
  }
}

function handleClose() {
  emit('close')
}
</script>

<template>
  <div v-if="show" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(5px); z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
        
        <!-- ============================================================ -->
        <!-- VIEW 1: SUKSES SUBMISSION -->
        <!-- ============================================================ -->
        <div v-if="submissionSuccess" class="p-4 p-md-5 text-center">
          <div class="d-inline-flex bg-success-subtle text-success rounded-circle p-3 mb-3">
            <i class="bi bi-check-circle-fill fs-1"></i>
          </div>

          <h4 class="fw-bold text-dark mb-1">Permohonan Berhasil Diajukan!</h4>
          <p class="text-secondary small mb-4">
            Pengajuan peminjaman peralatan siaran telah tercatat di sistem dengan rincian berikut:
          </p>

          <div class="card p-3 mb-4 mx-auto text-start bg-slate-50 border" style="max-width: 480px;">
            <div class="d-flex justify-content-between mb-1.5 pb-1 border-bottom">
              <span class="text-secondary small">Kode Transaksi:</span>
              <span class="fw-bold font-monospace text-primary">{{ createdLoan?.kode_transaksi }}</span>
            </div>
            <div class="d-flex justify-content-between mb-1.5 pb-1 border-bottom">
              <span class="text-secondary small">Status Pengajuan:</span>
              <span class="status-pill status-pill-diajukan">
                <span class="dot"></span> Diajukan
              </span>
            </div>
            <div class="d-flex justify-content-between mb-1.5 pb-1 border-bottom">
              <span class="text-secondary small">Kru Peminjam:</span>
              <span class="fw-semibold text-dark small">{{ createdLoan?.peminjam_nama }} ({{ createdLoan?.peminjam_nip }})</span>
            </div>
            <div class="d-flex justify-content-between">
              <span class="text-secondary small">Divisi:</span>
              <span class="text-dark small">{{ createdLoan?.peminjam_divisi }}</span>
            </div>
          </div>

          <!-- Langkah Selanjutnya -->
          <div class="alert alert-info text-start small border-info-subtle mb-4 mx-auto rounded-3" style="max-width: 600px;">
            <div class="fw-bold mb-1 d-flex align-items-center gap-1.5">
              <i class="bi bi-info-circle-fill text-primary"></i>
              <span>Langkah Selanjutnya:</span>
            </div>
            <ol class="mb-0 ps-3 mt-2 text-secondary" style="line-height: 1.6;">
              <li>Cetak <strong>Surat Permohonan Peminjaman</strong> menggunakan tombol di bawah.</li>
              <li>Mintakan tanda tangan persetujuan kepada <strong>Koordinator Liputan / Produser</strong>.</li>
              <li>Serahkan surat ke <strong>Admin Kantor</strong> untuk disetujui.</li>
              <li>Tunjukkan surat yang telah disetujui ke <strong>Admin Gudang</strong> untuk pengambilan alat.</li>
            </ol>
          </div>

          <div class="d-flex justify-content-center gap-2 flex-wrap">
            <button 
              type="button" 
              class="btn btn-primary py-2 px-4 fw-semibold"
              @click="printSurat"
            >
              <i class="bi bi-printer-fill"></i>
              <span>Cetak Surat Permohonan</span>
            </button>

            <button 
              type="button" 
              class="btn btn-outline-secondary py-2 px-3"
              @click="handleClose"
            >
              Tutup
            </button>
          </div>
        </div>

        <!-- ============================================================ -->
        <!-- VIEW 2: FORM PENGAJUAN PINJAM ALAT                           -->
        <!-- ============================================================ -->
        <template v-else>
          <div class="modal-header border-bottom px-3 px-sm-4 py-3 bg-white d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2.5">
              <div class="thumb-box bg-indigo-50 text-primary border border-indigo-100 rounded-3" style="width: 36px; height: 36px;">
                <i class="bi bi-box-seam-fill"></i>
              </div>
              <div>
                <h6 class="modal-title fw-bold text-dark mb-0">Formulir Peminjaman Peralatan</h6>
                <span class="text-secondary small" style="font-size: 0.75rem;">Permohonan pinjam alat untuk siaran atau liputan</span>
              </div>
            </div>
            <button type="button" class="btn-close" @click="handleClose" aria-label="Close"></button>
          </div>

          <form @submit.prevent="handleSubmit">
            <div class="modal-body px-3 px-sm-4 py-3">
              <!-- Quick Fill Info Demo -->
              <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3 p-2.5 bg-indigo-50 border border-indigo-100 rounded-3 small">
                <span class="text-primary fw-medium small"><i class="bi bi-lightbulb me-1"></i> Ingin coba cepat pengisian form?</span>
                <button type="button" class="btn btn-xs btn-outline-primary py-0.5 px-2" style="font-size: 0.75rem;" @click="quickFillKru">
                  Isi Otomatis (Kru Liputan)
                </button>
              </div>

              <!-- Baris Identitas Kru: NIP, Nama, Divisi -->
              <div aria-hidden="true" style="position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden;">
                <label for="loan_company_website">Website Perusahaan</label>
                <input
                  id="loan_company_website"
                  v-model="form.company_website"
                  type="text"
                  name="company_website"
                  tabindex="-1"
                  autocomplete="off"
                />
              </div>
              <div class="row g-3 mb-3">
                <div class="col-md-4">
                  <label class="form-label">NIP / ID Karyawan <span class="text-danger">*</span></label>
                  <input 
                    type="text" 
                    class="form-control" 
                    :class="{ 'is-invalid': errors.nip }"
                    v-model="form.nip" 
                    placeholder="Contoh: TTV-2041"
                    required
                  />
                  <div v-if="errors.nip" class="invalid-feedback">{{ errors.nip[0] }}</div>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Nama Lengkap Kru <span class="text-danger">*</span></label>
                  <input 
                    type="text" 
                    class="form-control" 
                    :class="{ 'is-invalid': errors.nama }"
                    v-model="form.nama" 
                    placeholder="Contoh: Budi Santoso"
                    required
                  />
                  <div v-if="errors.nama" class="invalid-feedback">{{ errors.nama[0] }}</div>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Divisi / Unit Kerja <span class="text-danger">*</span></label>
                  <select 
                    class="form-select" 
                    :class="{ 'is-invalid': errors.divisi }"
                    v-model="form.divisi" 
                    required
                  >
                    <option v-for="opt in divisionOptions" :key="opt" :value="opt">{{ opt }}</option>
                  </select>
                  <div v-if="errors.divisi" class="invalid-feedback">{{ errors.divisi[0] }}</div>
                </div>
              </div>

              <!-- Keperluan Program / Liputan -->
              <div class="mb-3">
                <label class="form-label">Keperluan Program / Liputan <span class="text-danger">*</span></label>
                <textarea 
                  class="form-control" 
                  rows="2"
                  :class="{ 'is-invalid': errors.keperluan }"
                  v-model="form.keperluan" 
                  placeholder="Contoh: Liputan Breaking News Sidang Tipikor di PN Jakarta"
                  required
                ></textarea>
                <div v-if="errors.keperluan" class="invalid-feedback">{{ errors.keperluan[0] }}</div>
              </div>

              <!-- Pilihan Barang Inventaris & Jumlah Unit -->
              <div class="row g-3 mb-3">
                <div class="col-md-8">
                  <label class="form-label">Peralatan Broadcast <span class="text-danger">*</span></label>
                  <select 
                    class="form-select" 
                    :class="{ 'is-invalid': errors['items.0.item_id'] || errors.items }"
                    v-model="form.selected_item_id" 
                    required
                  >
                    <option value="" disabled>-- Pilih Peralatan TV --</option>
                    <option 
                      v-for="item in availableItems" 
                      :key="item.id" 
                      :value="item.id"
                      :disabled="item.stok_tersedia <= 0"
                    >
                      [{{ item.kode }}] {{ item.nama }} — Sisa Gudang: {{ item.stok_tersedia }}
                    </option>
                  </select>
                  <div v-if="errors['items.0.item_id'] || errors.items" class="invalid-feedback">
                    {{ errors['items.0.item_id']?.[0] || errors.items?.[0] }}
                  </div>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Jumlah Unit <span class="text-danger">*</span></label>
                  <input 
                    type="number" 
                    min="1" 
                    :max="maxStock" 
                    class="form-control" 
                    :class="{ 'is-invalid': errors['items.0.jumlah'] }"
                    v-model.number="form.jumlah" 
                    required
                  />
                  <div class="text-secondary small mt-1" style="font-size: 0.7rem;">Maksimal: {{ maxStock }} unit</div>
                  <div v-if="errors['items.0.jumlah']" class="invalid-feedback">{{ errors['items.0.jumlah'][0] }}</div>
                </div>
              </div>

              <!-- Jadwal: Tanggal Pinjam & Batas Kembali -->
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label">Tanggal Mulai Pinjam <span class="text-danger">*</span></label>
                  <input 
                    type="date" 
                    class="form-control" 
                    :class="{ 'is-invalid': errors.tanggal_pinjam }"
                    v-model="form.tanggal_pinjam" 
                    required
                  />
                  <div v-if="errors.tanggal_pinjam" class="invalid-feedback">{{ errors.tanggal_pinjam[0] }}</div>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Batas Waktu Pengembalian <span class="text-danger">*</span></label>
                  <input 
                    type="date" 
                    :min="form.tanggal_pinjam"
                    class="form-control" 
                    :class="{ 'is-invalid': errors.batas_kembali }"
                    v-model="form.batas_kembali" 
                    required
                  />
                  <div v-if="errors.batas_kembali" class="invalid-feedback">{{ errors.batas_kembali[0] }}</div>
                </div>
              </div>

              <!-- Catatan Tambahan -->
              <div class="mb-3">
                <label class="form-label">Catatan Tambahan / Aksesoris (Opsional)</label>
                <input 
                  type="text" 
                  class="form-control" 
                  :class="{ 'is-invalid': errors.catatan }"
                  v-model="form.catatan" 
                  placeholder="Contoh: Mohon sertakan 2 baterai cadangan, charger dock, dan kabel XLR 10m"
                />
                <div v-if="errors.catatan" class="invalid-feedback">{{ errors.catatan[0] }}</div>
              </div>

              <!-- Verifikasi Math Logic CAPTCHA -->
              <MathCaptcha
                ref="captchaRef"
                :error="errors.captcha_answer?.[0] || errors.captcha_token?.[0] || ''"
                :disabled="isSubmitting"
                @update:captcha="captcha = $event"
              />
            </div>

            <!-- Footer Buttons -->
            <div class="modal-footer border-top px-3 px-sm-4 py-3 bg-light d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
              <span class="text-secondary small d-flex align-items-center gap-1" style="font-size: 0.75rem;">
                <i class="bi bi-shield-check text-primary"></i>
                <span>Surat permohonan resmi akan dicetak setelah form diajukan</span>
              </span>

              <div class="d-flex gap-2 w-100 w-sm-auto justify-content-end">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5" @click="handleClose">
                  Batal
                </button>
                <button 
                  type="submit" 
                  class="btn btn-sm btn-primary px-4 py-1.5 fw-semibold"
                  :disabled="isSubmitting || !form.selected_item_id || !isCaptchaFilled"
                >
                  <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
                  <span>{{ isSubmitting ? 'Mengajukan...' : 'Ajukan Permohonan' }}</span>
                </button>
              </div>
            </div>
          </form>
        </template>

      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { useDialog } from '../services/dialog'
import api from '../api/axios'

const props = defineProps({
  show: { type: Boolean, default: false },
  item: { type: Object, default: null },
  categories: { type: Array, default: () => [] }
})

const emit = defineEmits(['close', 'saved'])
const dialog = useDialog()

const form = ref({
  nama: '',
  category_id: '',
  total_stok: 1,
  lokasi: '',
  kondisi: 'baik',
  foto: ''
})

const errors = ref({})
const isSubmitting = ref(false)

watch(() => props.item, (newItem) => {
  if (newItem) {
    form.value = {
      nama: newItem.nama || '',
      category_id: newItem.category_id || '',
      total_stok: newItem.total_stok || 1,
      lokasi: newItem.lokasi || '',
      kondisi: newItem.kondisi || 'baik',
      foto: newItem.foto || ''
    }
  } else {
    form.value = {
      nama: '',
      category_id: props.categories[0]?.id || '',
      total_stok: 1,
      lokasi: '',
      kondisi: 'baik',
      foto: ''
    }
  }
  errors.value = {}
}, { immediate: true })

async function handleSubmit() {
  errors.value = {}
  isSubmitting.value = true

  try {
    if (props.item?.id) {
      await api.put(`/items/${props.item.id}`, form.value)
      dialog.toast(`Data barang "${form.value.nama}" berhasil diperbarui.`, 'success')
    } else {
      await api.post('/items', form.value)
      dialog.toast(`Peralatan baru "${form.value.nama}" berhasil ditambahkan ke inventaris.`, 'success')
    }
    emit('saved')
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
    } else if (err.response?.status !== 403) {
      dialog.alert({
        title: 'Gagal Menyimpan Data',
        message: err.response?.data?.message || 'Terjadi kesalahan saat menyimpan data inventaris.',
        type: 'danger'
      })
    }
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
            <div class="thumb-box bg-indigo-50 text-primary border border-indigo-100 rounded-3" style="width: 36px; height: 36px;">
              <i class="bi bi-camera-video"></i>
            </div>
            <div>
              <h6 class="modal-title fw-bold text-dark mb-0">
                {{ item ? 'Edit Peralatan' : 'Tambah Peralatan Baru' }}
              </h6>
              <span class="text-secondary small" style="font-size: 0.75rem;">Data inventaris logistik peralatan siaran</span>
            </div>
          </div>
          <button type="button" class="btn-close" @click="emit('close')" aria-label="Close"></button>
        </div>

        <form @submit.prevent="handleSubmit">
          <div class="modal-body px-3 px-sm-4 py-3">
            <!-- Nama Barang -->
            <div class="mb-3">
              <label class="form-label">Nama Peralatan <span class="text-danger">*</span></label>
              <input 
                type="text" 
                class="form-control" 
                :class="{ 'is-invalid': errors.nama }"
                v-model="form.nama" 
                placeholder="Contoh: Sony FX6 Cinema Line Camera"
                required
              />
              <div v-if="errors.nama" class="invalid-feedback">{{ errors.nama[0] }}</div>
            </div>

            <!-- Kategori & Total Stok -->
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label">Kategori Broadcast <span class="text-danger">*</span></label>
                <select 
                  class="form-select" 
                  :class="{ 'is-invalid': errors.category_id }"
                  v-model="form.category_id" 
                  required
                >
                  <option value="" disabled>Pilih Kategori</option>
                  <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                    {{ cat.nama }} ({{ cat.kode }})
                  </option>
                </select>
                <div v-if="errors.category_id" class="invalid-feedback">{{ errors.category_id[0] }}</div>
              </div>

              <div class="col-md-6">
                <label class="form-label">Total Unit Gudang <span class="text-danger">*</span></label>
                <input 
                  type="number" 
                  min="1" 
                  class="form-control" 
                  :class="{ 'is-invalid': errors.total_stok }"
                  v-model.number="form.total_stok" 
                  required
                />
                <div v-if="errors.total_stok" class="invalid-feedback">{{ errors.total_stok[0] }}</div>
              </div>
            </div>

            <!-- Lokasi Penempatan -->
            <div class="mb-3">
              <label class="form-label">Lokasi Rak Gudang / Studio <span class="text-danger">*</span></label>
              <input 
                type="text" 
                class="form-control" 
                :class="{ 'is-invalid': errors.lokasi }"
                v-model="form.lokasi" 
                placeholder="Contoh: Gudang Utama (Rak CAM-01)"
                required
              />
              <div v-if="errors.lokasi" class="invalid-feedback">{{ errors.lokasi[0] }}</div>
            </div>

            <!-- Kondisi Fisik -->
            <div class="mb-1">
              <label class="form-label">Kondisi Fisik <span class="text-danger">*</span></label>
              <select 
                class="form-select" 
                :class="{ 'is-invalid': errors.kondisi }"
                v-model="form.kondisi" 
                required
              >
                <option value="baik">Kondisi Baik & Siap Siar</option>
                <option value="rusak_ringan">Rusak Ringan (Perlu Maintenance)</option>
              </select>
              <div v-if="errors.kondisi" class="invalid-feedback">{{ errors.kondisi[0] }}</div>
            </div>
          </div>

          <div class="modal-footer border-top px-3 px-sm-4 py-3 bg-light d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5" @click="emit('close')">
              Batal
            </button>
            <button type="submit" class="btn btn-sm btn-primary px-4 py-1.5 fw-semibold" :disabled="isSubmitting">
              <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
              <span>{{ item ? 'Perbarui Alat' : 'Simpan Alat' }}</span>
            </button>
          </div>
        </form>

      </div>
    </div>
  </div>
</template>

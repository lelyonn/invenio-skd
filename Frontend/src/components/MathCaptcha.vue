<script setup>
import { ref, watch, onMounted } from 'vue'
import api from '../api/axios'

const props = defineProps({
  error: { type: String, default: '' },
  disabled: { type: Boolean, default: false }
})

const emit = defineEmits(['update:captcha'])

const token = ref('')
const imageSvg = ref('')
const answer = ref('')
const isLoading = ref(false)
const loadError = ref('')

function emitValue() {
  emit('update:captcha', {
    captcha_token: token.value,
    captcha_answer: answer.value === '' || answer.value === null ? '' : String(answer.value)
  })
}

async function refresh() {
  isLoading.value = true
  loadError.value = ''
  answer.value = ''
  token.value = ''
  emitValue()

  try {
    const res = await api.get('/public/captcha')
    const data = res.data?.data || {}
    token.value = data.captcha_token || ''
    imageSvg.value = data.image_svg || ''
    emitValue()
  } catch (err) {
    loadError.value = err.response?.data?.message || 'Gagal memuat soal verifikasi.'
  } finally {
    isLoading.value = false
  }
}

watch(answer, () => {
  emitValue()
})

onMounted(() => {
  refresh()
})

defineExpose({ refresh })
</script>

<template>
  <div class="p-3 bg-light border rounded-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <label class="form-label mb-0 fw-semibold small text-dark">
        <i class="bi bi-shield-lock-fill text-primary me-1"></i>
        Verifikasi Keamanan (Hitung Soal) <span class="text-danger">*</span>
      </label>
      <button
        type="button"
        class="btn btn-sm btn-link text-decoration-none p-0 small"
        :disabled="isLoading || disabled"
        @click="refresh"
        title="Muat ulang soal matematika"
      >
        <i class="bi bi-arrow-clockwise me-1"></i>Ganti Soal
      </button>
    </div>

    <div v-if="loadError" class="alert alert-warning py-2 px-3 small mb-2 d-flex justify-content-between align-items-center">
      <span>{{ loadError }}</span>
      <button type="button" class="btn btn-xs btn-outline-warning py-0 px-2" @click="refresh">Coba Lagi</button>
    </div>

    <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
      <div
        class="d-flex align-items-center justify-content-center bg-white border rounded-3 overflow-hidden"
        style="min-width: 180px; height: 50px;"
      >
        <div v-if="isLoading" class="spinner-border spinner-border-sm text-primary" role="status">
          <span class="visually-hidden">Memuat soal...</span>
        </div>
        <img
          v-else-if="imageSvg"
          :src="imageSvg"
          alt="Soal Verifikasi Matematika"
          style="width: 180px; height: 50px; object-fit: contain; user-select: none;"
          draggable="false"
        />
        <span v-else class="text-secondary small px-2">Soal tidak tersedia</span>
      </div>

      <div class="flex-grow-1">
        <input
          type="number"
          inputmode="numeric"
          class="form-control"
          :class="{ 'is-invalid': Boolean(error) }"
          v-model="answer"
          :disabled="isLoading || disabled || !token"
          placeholder="Ketik hasil hitungan..."
          required
        />
        <div v-if="error" class="invalid-feedback d-block">{{ error }}</div>
      </div>
    </div>

    <div class="text-secondary mt-1.5" style="font-size: 0.72rem;">
      Selesaikan hitungan di atas untuk mengaktifkan tombol pengajuan (berlaku 5 menit, sekali pakai).
    </div>
  </div>
</template>

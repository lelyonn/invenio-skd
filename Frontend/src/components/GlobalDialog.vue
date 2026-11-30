<script setup>
import { computed, nextTick, watch, ref } from 'vue'
import { useDialog } from '../services/dialog'

const { dialogState, handleConfirm, handleCancel } = useDialog()
const inputRef = ref(null)

watch(() => dialogState.value.isOpen, (newVal) => {
  if (newVal && dialogState.value.isPrompt) {
    nextTick(() => {
      if (inputRef.value) {
        inputRef.value.focus()
        inputRef.value.select?.()
      }
    })
  }
})

const iconConfig = computed(() => {
  switch (dialogState.value.type) {
    case 'danger':
      return {
        icon: 'bi-exclamation-triangle-fill',
        textColor: 'text-danger',
        bgColor: 'bg-danger-subtle',
        btnClass: 'btn-danger'
      }
    case 'success':
      return {
        icon: 'bi-check-circle-fill',
        textColor: 'text-success',
        bgColor: 'bg-success-subtle',
        btnClass: 'btn-success'
      }
    case 'warning':
      return {
        icon: 'bi-question-circle-fill',
        textColor: 'text-warning',
        bgColor: 'bg-warning-subtle',
        btnClass: 'btn-warning text-dark'
      }
    case 'primary':
    default:
      return {
        icon: 'bi-shield-check',
        textColor: 'text-primary',
        bgColor: 'bg-primary-subtle',
        btnClass: 'btn-primary'
      }
  }
})

function onKeydown(e) {
  if (!dialogState.value.isOpen) return
  if (e.key === 'Escape') {
    handleCancel()
  }
}
</script>

<template>
  <div 
    v-if="dialogState.isOpen" 
    class="modal fade show d-block" 
    tabindex="-1"
    style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(6px); z-index: 1070;"
    @click.self="handleCancel"
    @keydown="onKeydown"
  >
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden animate-scale-up">
        
        <!-- Body Konten Dialog -->
        <div class="p-4 text-center">
          <!-- Icon Bulat Cantik -->
          <div 
            class="d-inline-flex rounded-circle p-3 mb-3 shadow-sm align-items-center justify-content-center"
            :class="iconConfig.bgColor"
            style="width: 64px; height: 64px;"
          >
            <i class="bi fs-2" :class="[iconConfig.icon, iconConfig.textColor]"></i>
          </div>

          <!-- Judul -->
          <h5 class="fw-bold text-dark mb-2">{{ dialogState.title }}</h5>

          <!-- Pesan Deskripsi -->
          <p class="text-secondary small mb-3 text-break" style="white-space: pre-line; line-height: 1.5;">
            {{ dialogState.message }}
          </p>

          <!-- Input jika tipe Prompt -->
          <div v-if="dialogState.isPrompt" class="mb-4 text-start">
            <label class="form-label small fw-semibold text-secondary">Keterangan / Alasan:</label>
            <textarea 
              ref="inputRef"
              class="form-control form-control-sm border-2 rounded-3" 
              rows="3"
              v-model="dialogState.promptValue"
              :placeholder="dialogState.placeholder"
              @keydown.enter.ctrl.prevent="handleConfirm()"
            ></textarea>
            <span class="text-muted" style="font-size: 11px;">Tekan Ctrl + Enter atau klik tombol untuk mengirim</span>
          </div>

          <!-- Tombol Aksi -->
          <div class="d-flex justify-content-center gap-2 pt-2">
            <button 
              v-if="dialogState.showCancel"
              type="button" 
              class="btn btn-light border text-secondary px-3.5 py-2 fw-medium rounded-3"
              @click="handleCancel"
            >
              {{ dialogState.cancelText || 'Batal' }}
            </button>

            <button 
              type="button" 
              class="btn px-4 py-2 fw-semibold rounded-3 shadow-sm"
              :class="iconConfig.btnClass"
              @click="handleConfirm()"
            >
              {{ dialogState.confirmText || 'Konfirmasi' }}
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<style scoped>
.animate-scale-up {
  animation: modalScaleUp 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes modalScaleUp {
  from {
    opacity: 0;
    transform: scale(0.92);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}
</style>

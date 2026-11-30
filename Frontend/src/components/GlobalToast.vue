<script setup>
import { useDialog } from '../services/dialog'

const { toasts, removeToast } = useDialog()
</script>

<template>
  <div 
    class="toast-container position-fixed top-0 end-0 p-3" 
    style="z-index: 1090; pointer-events: none;"
  >
    <div 
      v-for="t in toasts" 
      :key="t.id"
      class="toast show border-0 shadow-lg rounded-4 mb-2 overflow-hidden animate-slide-in"
      style="pointer-events: auto; min-width: 300px; max-width: 420px; background-color: #ffffff;"
    >
      <div 
        class="d-flex align-items-center p-3 border-start border-4"
        :class="{
          'border-success bg-success-subtle bg-opacity-25': t.type === 'success',
          'border-danger bg-danger-subtle bg-opacity-25': t.type === 'danger',
          'border-warning bg-warning-subtle bg-opacity-25': t.type === 'warning',
          'border-primary bg-primary-subtle bg-opacity-25': t.type === 'info' || t.type === 'primary'
        }"
      >
        <div class="me-2.5 d-flex align-items-center">
          <i 
            v-if="t.type === 'success'" 
            class="bi bi-check-circle-fill text-success fs-5"
          ></i>
          <i 
            v-else-if="t.type === 'danger'" 
            class="bi bi-x-circle-fill text-danger fs-5"
          ></i>
          <i 
            v-else-if="t.type === 'warning'" 
            class="bi bi-exclamation-triangle-fill text-warning fs-5"
          ></i>
          <i 
            v-else 
            class="bi bi-info-circle-fill text-primary fs-5"
          ></i>
        </div>

        <div class="flex-grow-1 small text-dark fw-medium pe-2">
          {{ t.message }}
        </div>

        <button 
          type="button" 
          class="btn-close btn-close-sm ms-auto" 
          @click="removeToast(t.id)"
          aria-label="Close"
        ></button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.animate-slide-in {
  animation: toastSlideIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes toastSlideIn {
  from {
    opacity: 0;
    transform: translateX(30px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}
</style>

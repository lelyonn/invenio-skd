import { ref } from 'vue'

const dialogState = ref({
  isOpen: false,
  title: '',
  message: '',
  type: 'info', // 'success' | 'danger' | 'warning' | 'info' | 'primary'
  isPrompt: false,
  promptValue: '',
  placeholder: '',
  confirmText: 'Konfirmasi',
  cancelText: 'Batal',
  showCancel: true,
  resolve: null
})

const toasts = ref([])

export function useDialog() {
  function confirm({
    title = 'Konfirmasi Tindakan',
    message = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    type = 'warning',
    confirmText = 'Lanjutkan',
    cancelText = 'Batal'
  } = {}) {
    return new Promise((resolve) => {
      dialogState.value = {
        isOpen: true,
        title,
        message,
        type,
        isPrompt: false,
        promptValue: '',
        placeholder: '',
        confirmText,
        cancelText,
        showCancel: true,
        resolve
      }
    })
  }

  function prompt({
    title = 'Masukkan Informasi',
    message = '',
    defaultValue = '',
    placeholder = 'Ketik di sini...',
    type = 'primary',
    confirmText = 'Kirim',
    cancelText = 'Batal'
  } = {}) {
    return new Promise((resolve) => {
      dialogState.value = {
        isOpen: true,
        title,
        message,
        type,
        isPrompt: true,
        promptValue: defaultValue,
        placeholder,
        confirmText,
        cancelText,
        showCancel: true,
        resolve
      }
    })
  }

  function alert({
    title = 'Pemberitahuan',
    message = '',
    type = 'info',
    confirmText = 'Mengerti'
  } = {}) {
    return new Promise((resolve) => {
      dialogState.value = {
        isOpen: true,
        title,
        message,
        type,
        isPrompt: false,
        promptValue: '',
        placeholder: '',
        confirmText,
        cancelText: '',
        showCancel: false,
        resolve: () => resolve(true)
      }
    })
  }

  function toast(message, type = 'success', duration = 3500) {
    const id = Date.now() + Math.random()
    toasts.value.push({ id, message, type })
    setTimeout(() => {
      removeToast(id)
    }, duration)
  }

  function removeToast(id) {
    toasts.value = toasts.value.filter(t => t.id !== id)
  }

  function handleConfirm(val = true) {
    const res = dialogState.value.resolve
    const value = dialogState.value.isPrompt ? dialogState.value.promptValue : val
    dialogState.value.isOpen = false
    if (res) res(value)
  }

  function handleCancel() {
    const res = dialogState.value.resolve
    dialogState.value.isOpen = false
    if (res) res(dialogState.value.isPrompt ? null : false)
  }

  return {
    dialogState,
    toasts,
    confirm,
    prompt,
    alert,
    toast,
    removeToast,
    handleConfirm,
    handleCancel
  }
}

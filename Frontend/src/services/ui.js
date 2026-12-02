import { ref } from 'vue'

// State reaktif mobile sidebar drawer
export const isSidebarOpen = ref(false)

// State reaktif modal pengaturan Keamanan 2FA
export const isTwoFactorModalOpen = ref(false)

export function toggleSidebar() {
  isSidebarOpen.value = !isSidebarOpen.value
}

export function openSidebar() {
  isSidebarOpen.value = true
}

export function closeSidebar() {
  isSidebarOpen.value = false
}

export function openTwoFactorModal() {
  isTwoFactorModalOpen.value = true
}

export function closeTwoFactorModal() {
  isTwoFactorModalOpen.value = false
}

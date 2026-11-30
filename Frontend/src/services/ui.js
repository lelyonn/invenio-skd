import { ref } from 'vue'

// State reaktif mobile sidebar drawer
export const isSidebarOpen = ref(false)

export function toggleSidebar() {
  isSidebarOpen.value = !isSidebarOpen.value
}

export function openSidebar() {
  isSidebarOpen.value = true
}

export function closeSidebar() {
  isSidebarOpen.value = false
}

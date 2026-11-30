<script setup>
defineProps({
  title: { type: String, required: true },
  value: { type: [String, Number], required: true },
  subtitle: { type: String, default: '' },
  icon: { type: String, default: 'bi-box-seam' },
  iconBg: { type: String, default: 'bg-indigo-50 text-primary' }
})
</script>

<template>
  <div class="card h-100 p-3 bg-white">
    <div class="d-flex align-items-center justify-content-between mb-2">
      <span class="text-secondary fw-semibold small" style="font-size: 0.8125rem;">{{ title }}</span>
      <div class="thumb-box rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" :class="iconBg" style="width: 36px; height: 36px; font-size: 1rem;">
        <i class="bi" :class="icon"></i>
      </div>
    </div>
    <div class="fw-bold text-dark mb-1" style="font-size: 1.75rem; line-height: 1.2; font-feature-settings: 'tnum';">
      {{ value }}
    </div>
    <div v-if="subtitle" class="text-secondary small" style="font-size: 0.75rem;">
      {{ subtitle }}
    </div>
  </div>
</template>

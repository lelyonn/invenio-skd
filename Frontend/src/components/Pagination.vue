<script setup>
import { computed } from 'vue'

const props = defineProps({
  meta: {
    type: Object,
    default: () => ({
      current_page: 1,
      last_page: 1,
      total: 0,
      per_page: 15
    })
  }
})

const emit = defineEmits(['change-page'])

const visiblePages = computed(() => {
  const current = props.meta?.current_page || 1
  const last = props.meta?.last_page || 1
  if (last <= 5) {
    return Array.from({ length: last }, (_, i) => i + 1)
  }
  const pages = []
  const start = Math.max(1, current - 2)
  const end = Math.min(last, current + 2)
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  return pages
})

function onPageClick(page) {
  if (page >= 1 && page <= (props.meta?.last_page || 1)) {
    emit('change-page', page)
  }
}
</script>

<template>
  <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3.5 text-secondary small">
    <div class="text-center text-sm-start">
      Menampilkan halaman <strong class="text-dark">{{ meta.current_page || 1 }}</strong> dari <strong class="text-dark">{{ meta.last_page || 1 }}</strong> (Total <strong class="text-dark">{{ meta.total || 0 }}</strong> data)
    </div>

    <nav v-if="meta.last_page > 1" aria-label="Pagination Navigasi">
      <ul class="pagination pagination-sm mb-0 flex-wrap justify-content-center">
        <li class="page-item" :class="{ disabled: meta.current_page <= 1 }">
          <button class="page-link" type="button" @click="onPageClick(meta.current_page - 1)">
            &laquo; Prev
          </button>
        </li>

        <li 
          v-for="p in visiblePages" 
          :key="p" 
          class="page-item"
          :class="{ active: p === meta.current_page }"
        >
          <button class="page-link" type="button" @click="onPageClick(p)">
            {{ p }}
          </button>
        </li>

        <li class="page-item" :class="{ disabled: meta.current_page >= meta.last_page }">
          <button class="page-link" type="button" @click="onPageClick(meta.current_page + 1)">
            Next &raquo;
          </button>
        </li>
      </ul>
    </nav>
  </div>
</template>

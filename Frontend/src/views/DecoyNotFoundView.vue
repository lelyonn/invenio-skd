<template>
  <div class="min-vh-100 d-flex align-items-center justify-content-center bg-light px-3">
    <div class="text-center" style="max-width: 420px;">
      <div class="display-4 fw-bold text-secondary mb-2">404</div>
      <h1 class="h5 fw-semibold text-dark mb-2">Halaman Tidak Ditemukan</h1>
      <p class="text-secondary small mb-4">
        Rute atau sumber daya yang Anda minta tidak tersedia di server ini.
      </p>
      <router-link to="/items" class="btn btn-primary btn-sm px-3">
        Kembali ke Katalog
      </router-link>
    </div>
  </div>
</template>

# Invenio Design System & Reusable Components Guide
**Proyek:** Sistem Informasi Inventaris (Invenio)  
**Tim:** 5 (Inventaris) — Studi Kasus MP (FE & BE)  
**Front-End Designer / Lead:** Muhammad Zaki Nur Rohim (V3425014)  
**Ticket:** `INV-9` (Desain Wireframe & Mockup Figma Dashboard)

---

## 1. Design Tokens: Color Styles

Semua warna menggunakan standar Tailwind CSS & HEX dengan tingkat kontras yang memenuhi accessibility (WCAG AA):

| Token Name | HEX | Tailwind Class | Semantic Usage |
| :--- | :--- | :--- | :--- |
| **Brand Primary** | `#4F46E5` | `bg-brand-600` / `text-brand-600` | Warna identitas utama, tombol aksi primer, active states |
| **Brand Light** | `#EEF2FF` | `bg-brand-50` | Highlight background, badge brand |
| **Slate Dark** | `#0F172A` | `bg-slate-900` | Background sidebar navigasi, high-emphasis text |
| **Canvas Neutral**| `#F8FAFC` | `bg-slate-50` | Background halaman aplikasi |
| **Border Neutral**| `#E2E8F0` | `border-slate-200` | Garis pemisah tabel, kartu, dan input form |
| **Status Tersedia**| `#10B981` | `bg-emerald-500` / `text-emerald-700` | Barang siap dipinjam, transaksi selesai |
| **Status Dipinjam**| `#F59E0B` | `bg-amber-500` / `text-amber-700` | Barang sedang dipakai, active loan |
| **Status Rusak**   | `#EF4444` | `bg-rose-500` / `text-rose-700` | Barang rusak / maintenance, denda, error |

---

## 2. Typography Scale
* **Font Family:** `Plus Jakarta Sans`, sans-serif
* **Display / Page Title:** `20px` (1.25rem) — Bold (`font-bold text-slate-900`)
* **Section Heading:** `16px` (1rem) — Bold (`font-bold text-slate-900`)
* **Body Regular:** `14px` (0.875rem) — Regular (`text-sm text-slate-600`)
* **Caption / Label:** `12px` (0.75rem) — Medium / Semibold (`text-xs font-semibold text-slate-700`)
* **Code / ID Badge:** `12px` (0.75rem) — Monospace Bold (`font-mono font-bold text-brand-700`)
* **Micro Badge:** `10px` (0.625rem) — Semibold (`text-[10px] uppercase tracking-wider`)

---

## 3. Reusable UI Components

### A. Button Variants
```html
<!-- Primary Button -->
<button class="px-4 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-xs font-bold shadow-sm transition">
  + Tambah Barang
</button>

<!-- Secondary / Outline Button -->
<button class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-lg text-xs font-semibold transition">
  Batal
</button>

<!-- Success Action Button -->
<button class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
  Proses Pengembalian
</button>

<!-- Danger Action Button -->
<button class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
  Hapus
</button>
```

### B. Status Badges (Pills)
```html
<!-- Tersedia / Siap Dipinjam -->
<span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
  Tersedia
</span>

<!-- Sedang Dipinjam -->
<span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
  Dipinjam
</span>

<!-- Rusak / Maintenance -->
<span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200">
  Perbaikan
</span>
```

### C. Stat / Metric Card Component
```html
<div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between hover:shadow-md transition">
  <div>
    <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Barang Tersedia</p>
    <h3 class="text-2xl font-bold text-slate-900 mt-1">1,180</h3>
    <span class="inline-block mt-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
      Siap Dipinjam
    </span>
  </div>
  <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
    <i data-lucide="check-circle" class="w-6 h-6"></i>
  </div>
</div>
```

### D. Input Form Control & Validation States
```html
<!-- Default Input -->
<div>
  <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Barang <span class="text-rose-500">*</span></label>
  <input type="text" required placeholder="Masukkan nama..." class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-brand-500 outline-none">
</div>

<!-- Valid State with Checkmark -->
<div class="relative">
  <input type="text" value="INV-EL-0042" class="w-full px-3 py-2 text-xs border border-emerald-400 rounded-lg bg-emerald-50/30 text-emerald-900 outline-none">
  <i data-lucide="check-circle" class="w-4 h-4 absolute right-2.5 top-2 text-emerald-500"></i>
</div>

<!-- Invalid / Error State -->
<div class="relative">
  <input type="text" placeholder="Wajib diisi..." class="w-full px-3 py-2 text-xs border border-rose-400 rounded-lg bg-rose-50/30 text-rose-900 outline-none">
  <span class="text-[10px] text-rose-600 mt-1 block">Field ini tidak boleh kosong!</span>
</div>
```

---

## 4. Modal Dialog Template
```html
<div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-200">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
      <h3 class="font-bold text-slate-900 text-base">Judul Modal Dialog</h3>
      <button class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">✕</button>
    </div>
    <div class="p-6 space-y-4">
      <!-- Form Content -->
    </div>
    <div class="flex items-center justify-end space-x-3 p-4 bg-slate-50 border-t border-slate-100">
      <button class="px-4 py-2 border border-slate-200 text-slate-600 rounded-lg text-xs font-semibold">Batal</button>
      <button class="px-4 py-2 bg-brand-600 text-white rounded-lg text-xs font-bold shadow-md">Simpan</button>
    </div>
  </div>
</div>
```

---

## 5. Implementasi & Penerapan di Proyek
Seluruh komponen dan style tokens di atas telah diterapkan secara konsisten di:
1. **Dashboard Overview** (`view-dashboard`)
2. **Katalog & Stok Barang** (`view-items`)
3. **Peminjaman & Pengembalian** (`view-loans`)
4. **Modal Dialog Tambah Barang, Pinjam, dan Pengembalian Fisik**
5. **Figma Preview:** `https://www.figma.com/design/amduxU6JOZgz40BTO3nmhV`

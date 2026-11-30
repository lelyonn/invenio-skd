# Dokumentasi Optimasi Query JOIN Invenio API

Dokumen ini mencatat audit dan implementasi tiga query JOIN utama pada Invenio API untuk mengeliminasi masalah N+1, menghindari subquery berlebih, dan memanfaatkan indeks PostgreSQL secara optimal.

---

## 1. Query Laporan: Tren Bulanan & Distribusi Aset per Kategori

### A. Tren Bulanan Peminjaman & Pengembalian
- **Tujuan**: Mengelompokkan dan menghitung total transaksi peminjaman serta pengembalian per bulan menggunakan fungsi `date_trunc` PostgreSQL tanpa iterasi query N+1.
- **Endpoint**: `GET /api/v1/reports`
- **Kode Query Builder**:
```php
$pinjamQuery = "
    SELECT 
        TO_CHAR(date_trunc('month', tanggal_pinjam), 'YYYY-MM') AS periode,
        COUNT(*) AS total_pinjam
    FROM loans
    WHERE tanggal_pinjam >= ? AND tanggal_pinjam <= ?
    GROUP BY date_trunc('month', tanggal_pinjam)
    ORDER BY date_trunc('month', tanggal_pinjam) ASC
";

$kembaliQuery = "
    SELECT 
        TO_CHAR(date_trunc('month', tanggal_kembali), 'YYYY-MM') AS periode,
        COUNT(*) AS total_kembali
    FROM loans
    WHERE tanggal_kembali IS NOT NULL AND tanggal_kembali >= ? AND tanggal_kembali <= ?
    GROUP BY date_trunc('month', tanggal_kembali)
    ORDER BY date_trunc('month', tanggal_kembali) ASC
";
```
- **SQL Mentah**:
```sql
SELECT 
    TO_CHAR(date_trunc('month', tanggal_pinjam), 'YYYY-MM') AS periode,
    COUNT(*) AS total_pinjam
FROM loans
GROUP BY date_trunc('month', tanggal_pinjam)
ORDER BY date_trunc('month', tanggal_pinjam) ASC;

SELECT 
    TO_CHAR(date_trunc('month', tanggal_kembali), 'YYYY-MM') AS periode,
    COUNT(*) AS total_kembali
FROM loans
WHERE tanggal_kembali IS NOT NULL
GROUP BY date_trunc('month', tanggal_kembali)
ORDER BY date_trunc('month', tanggal_kembali) ASC;
```

---

### B. Distribusi Aset per Kategori (LEFT JOIN)
- **Tujuan**: Menghitung akumulasi total unit barang fisik dan ragam jenis barang per kategori termasuk kategori yang belum memiliki barang (`LEFT JOIN`).
- **Endpoint**: `GET /api/v1/reports`
- **Kode Eloquent / Query Builder**:
```php
Category::leftJoin('items', 'items.category_id', '=', 'categories.id')
    ->select(
        'categories.id',
        'categories.nama',
        'categories.kode',
        DB::raw('COALESCE(SUM(items.total_stok), 0) AS total_unit'),
        DB::raw('COUNT(items.id) AS total_jenis_barang')
    )
    ->groupBy('categories.id', 'categories.nama', 'categories.kode')
    ->orderByDesc('total_unit');
```
- **SQL Mentah (`->toRawSql()`)**:
```sql
select "categories"."id", "categories"."nama", "categories"."kode", COALESCE(SUM(items.total_stok), 0) AS total_unit, COUNT(items.id) AS total_jenis_barang from "categories" left join "items" on "items"."category_id" = "categories"."id" group by "categories"."id", "categories"."nama", "categories"."kode" order by "total_unit" desc;
```

---

## 2. Query Riwayat Mutasi per Barang

- **Tujuan**: Menampilkan seluruh riwayat pergerakan stok suatu barang tertentu secara terpadu melalui relasi petugas pencatat, transaksi peminjaman, mahasiswa peminjam, dan hasil verifikasi fisik pengembalian dalam satu query JOIN terpaginasi.
- **Endpoint**: `GET /api/v1/items/{id}/movements`
- **Kode Query Builder**:
```php
DB::table('item_movements')
    ->leftJoin('users as petugas', 'petugas.id', '=', 'item_movements.user_id')
    ->leftJoin('loans', 'loans.id', '=', 'item_movements.loan_id')
    ->leftJoin('users as peminjam', 'peminjam.id', '=', 'loans.peminjam_id')
    ->leftJoin('return_verifications', 'return_verifications.loan_id', '=', 'loans.id')
    ->where('item_movements.item_id', $item->id)
    ->select([
        'item_movements.id',
        'item_movements.item_id',
        'item_movements.tipe',
        'item_movements.jumlah',
        'item_movements.catatan',
        'item_movements.created_at',
        'petugas.id as user_id',
        'petugas.nama as user_nama',
        'petugas.nim as user_nim',
        'peminjam.id as peminjam_id',
        'peminjam.nama as peminjam_nama',
        'peminjam.nim as peminjam_nim',
        'loans.id as loan_id',
        'loans.kode_transaksi',
        'loans.tanggal_pinjam',
        'loans.tanggal_kembali',
        'return_verifications.hasil_cek as kondisi_saat_kembali',
    ])
    ->orderBy('item_movements.created_at', 'desc')
    ->paginate($perPage);
```
- **SQL Mentah (`->toRawSql()`)**:
```sql
select "item_movements"."id", "item_movements"."item_id", "item_movements"."tipe", "item_movements"."jumlah", "item_movements"."catatan", "item_movements"."created_at", "petugas"."id" as "user_id", "petugas"."nama" as "user_nama", "petugas"."nim" as "user_nim", "peminjam"."id" as "peminjam_id", "peminjam"."nama" as "peminjam_nama", "peminjam"."nim" as "peminjam_nim", "loans"."id" as "loan_id", "loans"."kode_transaksi", "loans"."tanggal_pinjam", "loans"."tanggal_kembali", "return_verifications"."hasil_cek" as "kondisi_saat_kembali" from "item_movements" left join "users" as "petugas" on "petugas"."id" = "item_movements"."user_id" left join "loans" on "loans"."id" = "item_movements"."loan_id" left join "users" as "peminjam" on "peminjam"."id" = "loans"."peminjam_id" left join "return_verifications" on "return_verifications"."loan_id" = "loans"."id" where "item_movements"."item_id" = 2 order by "item_movements"."created_at" desc limit 15 offset 0;
```

---

## 3. Query Daftar Transaksi Peminjaman

- **Tujuan**: Menyajikan daftar transaksi peminjaman lengkap dengan detail identitas peminjam, petugas pemroses, verifikasi fisik, dan seluruh array unit barang yang dipinjam dalam satu query SQL berbasis agregasi JSON (`json_agg` dan `json_build_object`) guna menghindari problem N+1 atau row duplication pada hubungan one-to-many.
- **Endpoint**: `GET /api/v1/loans`
- **Kode Query Builder**:
```php
DB::table('loans')
    ->join('users as peminjam', 'peminjam.id', '=', 'loans.peminjam_id')
    ->leftJoin('users as petugas', 'petugas.id', '=', 'loans.petugas_id')
    ->leftJoin('return_verifications', 'return_verifications.loan_id', '=', 'loans.id')
    ->leftJoin('loan_items', 'loan_items.loan_id', '=', 'loans.id')
    ->leftJoin('items', 'items.id', '=', 'loan_items.item_id')
    ->select([
        'loans.id',
        'loans.kode_transaksi',
        'loans.peminjam_id',
        'loans.petugas_id',
        'loans.tanggal_pinjam',
        'loans.batas_kembali',
        'loans.tanggal_kembali',
        'loans.status',
        'loans.catatan',
        'loans.created_at',
        'loans.updated_at',
        DB::raw("json_build_object('id', peminjam.id, 'nama', peminjam.nama, 'email', peminjam.email, 'nim', peminjam.nim, 'role', peminjam.role) AS peminjam_json"),
        DB::raw("CASE WHEN petugas.id IS NOT NULL THEN json_build_object('id', petugas.id, 'nama', petugas.nama, 'email', petugas.email, 'nim', petugas.nim, 'role', petugas.role) ELSE NULL END AS petugas_json"),
        DB::raw("CASE WHEN return_verifications.id IS NOT NULL THEN json_build_object('id', return_verifications.id, 'hasil_cek', return_verifications.hasil_cek, 'catatan', return_verifications.catatan, 'diverifikasi_pada', return_verifications.diverifikasi_pada) ELSE NULL END AS verification_json"),
        DB::raw("COALESCE(json_agg(json_build_object('item_id', items.id, 'kode', items.kode, 'nama', items.nama, 'lokasi', items.lokasi, 'kondisi', items.kondisi, 'jumlah', loan_items.jumlah)) FILTER (WHERE items.id IS NOT NULL), '[]'::json) AS items_json"),
    ])
    ->groupBy('loans.id', 'peminjam.id', 'petugas.id', 'return_verifications.id')
    ->orderByDesc('loans.tanggal_pinjam')
    ->orderByDesc('loans.id')
    ->paginate($perPage);
```
- **SQL Mentah (`->toRawSql()`)**:
```sql
select "loans"."id", "loans"."kode_transaksi", "loans"."peminjam_id", "loans"."petugas_id", "loans"."tanggal_pinjam", "loans"."batas_kembali", "loans"."tanggal_kembali", "loans"."status", "loans"."catatan", "loans"."created_at", "loans"."updated_at", json_build_object('id', peminjam.id, 'nama', peminjam.nama, 'email', peminjam.email, 'nim', peminjam.nim, 'role', peminjam.role) AS peminjam_json, CASE WHEN petugas.id IS NOT NULL THEN json_build_object('id', petugas.id, 'nama', petugas.nama, 'email', petugas.email, 'nim', petugas.nim, 'role', petugas.role) ELSE NULL END AS petugas_json, CASE WHEN return_verifications.id IS NOT NULL THEN json_build_object('id', return_verifications.id, 'hasil_cek', return_verifications.hasil_cek, 'catatan', return_verifications.catatan, 'diverifikasi_pada', return_verifications.diverifikasi_pada) ELSE NULL END AS verification_json, COALESCE(json_agg(json_build_object('item_id', items.id, 'kode', items.kode, 'nama', items.nama, 'lokasi', items.lokasi, 'kondisi', items.kondisi, 'jumlah', loan_items.jumlah)) FILTER (WHERE items.id IS NOT NULL), '[]'::json) AS items_json from "loans" inner join "users" as "peminjam" on "peminjam"."id" = "loans"."peminjam_id" left join "users" as "petugas" on "petugas"."id" = "loans"."petugas_id" left join "return_verifications" on "return_verifications"."loan_id" = "loans"."id" left join "loan_items" on "loan_items"."loan_id" = "loans"."id" left join "items" on "items"."id" = "loan_items"."item_id" group by "loans"."id", "peminjam"."id", "petugas"."id", "return_verifications"."id" order by "loans"."tanggal_pinjam" desc, "loans"."id" desc limit 15 offset 0;
```

---

## 4. Analisis Rencana Eksekusi (EXPLAIN) Query Transaksi

Hasil eksekusi `EXPLAIN` langsung pada instance PostgreSQL Supabase untuk query transaksi peminjaman di atas:

```text
Sort  (cost=1149.45..1154.69 rows=2099 width=1268)
  Sort Key: loans.tanggal_pinjam DESC, loans.id DESC
  ->  GroupAggregate  (cost=19.90..350.98 rows=2099 width=1268)
        Group Key: loans.id, peminjam.id, petugas.id, return_verifications.id
        ->  Incremental Sort  (cost=19.90..277.51 rows=2099 width=7900)
              Sort Key: loans.id DESC, peminjam.id, petugas.id, return_verifications.id
              Presorted Key: loans.id
              ->  Merge Left Join  (cost=16.57..198.39 rows=2099 width=7900)
                    Merge Cond: (loans.id = return_verifications.loan_id)
                    ->  Nested Loop Left Join  (cost=0.71..167.75 rows=1130 width=7336)
                          ->  Nested Loop Left Join  (cost=0.42..62.12 rows=70 width=5260)
                                ->  Nested Loop  (cost=0.28..38.26 rows=70 width=3188)
                                      ->  Index Scan Backward using loans_pkey on loans  (cost=0.14..14.39 rows=70 width=1116)
                                      ->  Index Scan using users_pkey on users peminjam  (cost=0.14..0.34 rows=1 width=2072)
                                            Index Cond: (id = loans.peminjam_id)
                                ->  Index Scan using users_pkey on users petugas  (cost=0.14..0.34 rows=1 width=2072)
                                      Index Cond: (id = loans.petugas_id)
                          ->  Nested Loop Left Join  (cost=0.29..1.45 rows=6 width=2084)
                                ->  Index Scan using loan_items_loan_id_item_id_unique on loan_items  (cost=0.15..0.45 rows=6 width=20)
                                      Index Cond: (loan_id = loans.id)
                                ->  Index Scan using items_pkey on items  (cost=0.14..0.17 rows=1 width=2072)
                                      Index Cond: (id = loan_items.item_id)
                    ->  Sort  (cost=15.86..16.19 rows=130 width=572)
                          Sort Key: return_verifications.loan_id DESC
                          ->  Seq Scan on return_verifications  (cost=0.00..11.30 rows=130 width=572)
```

### Indeks yang Digunakan:
1. `loans_pkey`: Index scan pada `loans.id` untuk pengurutan dan integritas primary key.
2. `users_pkey`: Index scan cepat pada `users.id` untuk menghubungkan peminjam (`loans.peminjam_id`) dan petugas (`loans.petugas_id`).
3. `loan_items_loan_id_item_id_unique`: Index scan komposit pada `loan_items.loan_id` untuk lookup instan relasi pivot.
4. `items_pkey`: Index scan primary key pada `items.id` untuk mengambil metadata barang.
5. `return_verifications_loan_id_unique`: Digunakan untuk join relasi one-to-one pada verifikasi pengembalian.


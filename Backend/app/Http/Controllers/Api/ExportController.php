<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Export\FilterExportItemRequest;
use App\Http\Requests\Export\FilterExportLoanRequest;
use App\Http\Requests\Report\FilterReportRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * Ekspor data katalog barang inventaris dalam format CSV dengan dukungan filter.
     */
    public function items(FilterExportItemRequest $request): StreamedResponse
    {
        $filename = 'katalog_barang_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $categoryId = $request->query('category_id');
        $status = $request->query('status');
        $kondisi = $request->query('kondisi');

        return response()->stream(function () use ($categoryId, $status, $kondisi) {
            $handle = fopen('php://output', 'w');
            // Menulis UTF-8 BOM agar Microsoft Excel mengenali karakter dengan tepat
            fputs($handle, "\xEF\xBB\xBF");

            // Header kolom CSV
            fputcsv($handle, [
                'Kode Barang',
                'Nama Barang',
                'Kategori',
                'Total Stok',
                'Stok Tersedia',
                'Stok Perbaikan',
                'Stok Dipinjam',
                'Lokasi',
                'Kondisi',
                'Status',
                'Tanggal Didaftarkan',
            ]);

            $query = Item::with('category');
            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }
            if ($status) {
                $query->where('status', $status);
            }
            if ($kondisi) {
                $query->where('kondisi', $kondisi);
            }

            $query->orderBy('id', 'asc')->chunk(200, function ($items) use ($handle) {
                foreach ($items as $item) {
                    fputcsv($handle, [
                        $item->kode,
                        $item->nama,
                        $item->category?->nama ?? '-',
                        $item->total_stok,
                        $item->stok_tersedia,
                        $item->stok_perbaikan,
                        $item->stok_dipinjam,
                        $item->lokasi,
                        $item->kondisi,
                        $item->status,
                        $item->created_at?->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Ekspor data riwayat transaksi peminjaman dalam format CSV dengan dukungan filter.
     */
    public function loans(FilterExportLoanRequest $request): StreamedResponse
    {
        $user = $request->user();
        $filename = 'transaksi_peminjaman_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $status = $request->query('status');
        $dari = $request->query('tanggal_pinjam_dari');
        $sampai = $request->query('tanggal_pinjam_sampai');

        return response()->stream(function () use ($user, $status, $dari, $sampai) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            // Header kolom CSV
            fputcsv($handle, [
                'Kode Transaksi',
                'Nama Peminjam',
                'NIM',
                'Tanggal Pinjam',
                'Batas Kembali',
                'Tanggal Kembali',
                'Status',
                'Petugas',
                'Barang Dipinjam',
                'Hasil Verifikasi',
                'Catatan',
            ]);

            $query = Loan::with(['peminjam', 'petugas', 'items', 'verification']);

            // Jika peminjam, hanya ekspor transaksinya sendiri
            if ($user->adalahPeminjam()) {
                $query->where('peminjam_id', $user->id);
            }

            if ($status && $status !== 'semua') {
                $query->where('status', $status);
            }
            if ($dari) {
                $query->whereDate('tanggal_pinjam', '>=', $dari);
            }
            if ($sampai) {
                $query->whereDate('tanggal_pinjam', '<=', $sampai);
            }

            $query->orderBy('tanggal_pinjam', 'desc')->chunk(200, function ($loans) use ($handle) {
                foreach ($loans as $loan) {
                    // Gabungkan daftar barang yang dipinjam beserta jumlahnya
                    $daftarBarang = $loan->items->map(function ($it) {
                        return "{$it->nama} ({$it->pivot->jumlah}x)";
                    })->implode(', ');

                    fputcsv($handle, [
                        $loan->kode_transaksi,
                        $loan->peminjam?->nama ?? '-',
                        $loan->peminjam?->nim ?? '-',
                        $loan->tanggal_pinjam?->format('Y-m-d'),
                        $loan->batas_kembali?->format('Y-m-d'),
                        $loan->tanggal_kembali?->format('Y-m-d') ?? '-',
                        $loan->status,
                        $loan->petugas?->nama ?? '-',
                        $daftarBarang,
                        $loan->verification?->hasil_cek ?? '-',
                        $loan->catatan ?? '-',
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Ekspor data rekapitulasi laporan inventaris (distribusi aset & tren peminjaman) dalam format CSV.
     */
    public function reports(FilterReportRequest $request): StreamedResponse
    {
        $filename = 'laporan_rekap_inventaris_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $startDate = $request->getStartDate();
        $endDate = $request->getEndDate();

        return response()->stream(function () use ($startDate, $endDate) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            // Bagian 1: Distribusi Aset per Kategori (LEFT JOIN)
            fputcsv($handle, ['=== DISTRIBUSI ASET PER KATEGORI ===']);
            fputcsv($handle, ['Kode Kategori', 'Nama Kategori', 'Total Unit', 'Persentase (%)']);

            $totalAset = (int) Item::sum('total_stok');
            $categories = Category::leftJoin('items', 'items.category_id', '=', 'categories.id')
                ->select(
                    'categories.kode',
                    'categories.nama',
                    DB::raw('COALESCE(SUM(items.total_stok), 0) AS total_unit')
                )
                ->groupBy('categories.kode', 'categories.nama')
                ->orderByDesc('total_unit')
                ->get();

            foreach ($categories as $cat) {
                $unit = (int) $cat->total_unit;
                $persentase = $totalAset > 0 ? round(($unit / $totalAset) * 100, 2) : 0.0;
                fputcsv($handle, [
                    $cat->kode,
                    $cat->nama,
                    $unit,
                    "{$persentase}%",
                ]);
            }

            fputcsv($handle, []);
            // Bagian 2: Tren Peminjaman & Pengembalian Bulanan
            fputcsv($handle, ['=== TREN TRANSAKSI BULANAN ===']);
            fputcsv($handle, ['Periode Bulan', 'Total Peminjaman', 'Total Pengembalian Selesai']);

            $pinjamQuery = "
                SELECT 
                    TO_CHAR(date_trunc('month', tanggal_pinjam), 'YYYY-MM') AS periode,
                    COUNT(*) AS total_pinjam
                FROM loans
            ";
            $bindings = [];
            $conds = [];
            if ($startDate) {
                $conds[] = "tanggal_pinjam >= ?";
                $bindings[] = $startDate;
            }
            if ($endDate) {
                $conds[] = "tanggal_pinjam <= ?";
                $bindings[] = $endDate;
            }
            if (! empty($conds)) {
                $pinjamQuery .= " WHERE " . implode(" AND ", $conds);
            }
            $pinjamQuery .= " GROUP BY date_trunc('month', tanggal_pinjam) ORDER BY date_trunc('month', tanggal_pinjam) ASC";

            $pinjamData = DB::select($pinjamQuery, $bindings);

            $kembaliQuery = "
                SELECT 
                    TO_CHAR(date_trunc('month', tanggal_kembali), 'YYYY-MM') AS periode,
                    COUNT(*) AS total_kembali
                FROM loans
                WHERE tanggal_kembali IS NOT NULL
            ";
            $kBindings = [];
            $kConds = [];
            if ($startDate) {
                $kConds[] = "tanggal_kembali >= ?";
                $kBindings[] = $startDate;
            }
            if ($endDate) {
                $kConds[] = "tanggal_kembali <= ?";
                $kBindings[] = $endDate;
            }
            if (! empty($kConds)) {
                $kembaliQuery .= " AND " . implode(" AND ", $kConds);
            }
            $kembaliQuery .= " GROUP BY date_trunc('month', tanggal_kembali) ORDER BY date_trunc('month', tanggal_kembali) ASC";

            $kembaliData = DB::select($kembaliQuery, $kBindings);

            $tren = [];
            foreach ($pinjamData as $p) {
                $tren[$p->periode] = ['peminjaman' => (int) $p->total_pinjam, 'pengembalian' => 0];
            }
            foreach ($kembaliData as $k) {
                if (! isset($tren[$k->periode])) {
                    $tren[$k->periode] = ['peminjaman' => 0, 'pengembalian' => (int) $k->total_kembali];
                } else {
                    $tren[$k->periode]['pengembalian'] = (int) $k->total_kembali;
                }
            }
            ksort($tren);

            foreach ($tren as $periode => $val) {
                fputcsv($handle, [
                    $periode,
                    $val['peminjaman'],
                    $val['pengembalian'],
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}

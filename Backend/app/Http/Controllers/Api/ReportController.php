<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\FilterReportRequest;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Tampilkan data laporan komprehensif: tren peminjaman & pengembalian bulanan (menggunakan date_trunc),
     * distribusi aset fisik per kategori dalam persentase, dan statistik barang terpopuler melalui multi-table JOIN.
     */
    public function index(FilterReportRequest $request): JsonResponse
    {
        $startDate = $request->getStartDate();
        $endDate = $request->getEndDate();

        // 1. Query tren peminjaman bulanan
        $isPgsql = DB::getDriverName() === 'pgsql';
        $periodExprPinjam = $isPgsql ? "TO_CHAR(date_trunc('month', tanggal_pinjam), 'YYYY-MM')" : "strftime('%Y-%m', tanggal_pinjam)";
        $groupByPinjam = $isPgsql ? "date_trunc('month', tanggal_pinjam)" : "strftime('%Y-%m', tanggal_pinjam)";

        $pinjamQuery = "
            SELECT 
                {$periodExprPinjam} AS periode,
                COUNT(*) AS total_pinjam
            FROM loans
        ";
        $pinjamBindings = [];
        $conditionsPinjam = [];

        if ($startDate) {
            $conditionsPinjam[] = "tanggal_pinjam >= ?";
            $pinjamBindings[] = $startDate;
        }
        if ($endDate) {
            $conditionsPinjam[] = "tanggal_pinjam <= ?";
            $pinjamBindings[] = $endDate;
        }

        if (! empty($conditionsPinjam)) {
            $pinjamQuery .= " WHERE " . implode(" AND ", $conditionsPinjam);
        }
        $pinjamQuery .= " GROUP BY {$groupByPinjam} ORDER BY {$groupByPinjam} ASC";

        $dataPinjam = DB::select($pinjamQuery, $pinjamBindings);

        // 2. Query tren pengembalian bulanan
        $periodExprKembali = $isPgsql ? "TO_CHAR(date_trunc('month', tanggal_kembali), 'YYYY-MM')" : "strftime('%Y-%m', tanggal_kembali)";
        $groupByKembali = $isPgsql ? "date_trunc('month', tanggal_kembali)" : "strftime('%Y-%m', tanggal_kembali)";

        $kembaliQuery = "
            SELECT 
                {$periodExprKembali} AS periode,
                COUNT(*) AS total_kembali
            FROM loans
            WHERE tanggal_kembali IS NOT NULL
        ";
        $kembaliBindings = [];
        if ($startDate) {
            $kembaliQuery .= " AND tanggal_kembali >= ?";
            $kembaliBindings[] = $startDate;
        }
        if ($endDate) {
            $kembaliQuery .= " AND tanggal_kembali <= ?";
            $kembaliBindings[] = $endDate;
        }
        $kembaliQuery .= " GROUP BY {$groupByKembali} ORDER BY {$groupByKembali} ASC";

        $dataKembali = DB::select($kembaliQuery, $kembaliBindings);

        // Gabungkan tren per periode bulan
        $trenGabungan = [];
        foreach ($dataPinjam as $dp) {
            $trenGabungan[$dp->periode] = [
                'periode' => $dp->periode,
                'peminjaman' => (int) $dp->total_pinjam,
                'pengembalian' => 0,
            ];
        }
        foreach ($dataKembali as $dk) {
            if (! isset($trenGabungan[$dk->periode])) {
                $trenGabungan[$dk->periode] = [
                    'periode' => $dk->periode,
                    'peminjaman' => 0,
                    'pengembalian' => (int) $dk->total_kembali,
                ];
            } else {
                $trenGabungan[$dk->periode]['pengembalian'] = (int) $dk->total_kembali;
            }
        }
        ksort($trenGabungan);

        // 3. Distribusi aset per kategori dalam persen (LEFT JOIN categories -> items)
        $totalAsetKeseluruhan = (int) Item::sum('total_stok');

        $distribusiKategori = Category::leftJoin('items', 'items.category_id', '=', 'categories.id')
            ->select(
                'categories.id',
                'categories.nama',
                'categories.kode',
                DB::raw('COALESCE(SUM(items.total_stok), 0) AS total_unit'),
                DB::raw('COUNT(items.id) AS total_jenis_barang')
            )
            ->groupBy('categories.id', 'categories.nama', 'categories.kode')
            ->orderByDesc('total_unit')
            ->get()
            ->map(function ($cat) use ($totalAsetKeseluruhan) {
                $unit = (int) $cat->total_unit;
                $persentase = $totalAsetKeseluruhan > 0 ? round(($unit / $totalAsetKeseluruhan) * 100, 2) : 0.0;

                return [
                    'kategori_id' => $cat->id,
                    'nama' => $cat->nama,
                    'kode' => $cat->kode,
                    'total_unit' => $unit,
                    'total_jenis_barang' => (int) $cat->total_jenis_barang,
                    'persentase' => $persentase,
                ];
            });

        // 4. Statistik 5 barang paling sering dipinjam menggunakan multi-table INNER JOIN
        // (loan_items -> loans -> items -> categories)
        $topBarangQuery = DB::table('loan_items')
            ->join('loans', 'loans.id', '=', 'loan_items.loan_id')
            ->join('items', 'items.id', '=', 'loan_items.item_id')
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->select(
                'items.id AS item_id',
                'items.kode AS item_kode',
                'items.nama AS item_nama',
                'categories.nama AS kategori_nama',
                DB::raw('SUM(loan_items.jumlah) AS total_unit_dipinjam'),
                DB::raw('COUNT(DISTINCT loans.id) AS total_transaksi')
            );

        if ($startDate) {
            $topBarangQuery->where('loans.tanggal_pinjam', '>=', $startDate);
        }
        if ($endDate) {
            $topBarangQuery->where('loans.tanggal_pinjam', '<=', $endDate);
        }

        $topBarang = $topBarangQuery
            ->groupBy('items.id', 'items.kode', 'items.nama', 'categories.nama')
            ->orderByDesc('total_unit_dipinjam')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                return [
                    'item_id' => $row->item_id,
                    'kode' => $row->item_kode,
                    'nama' => $row->item_nama,
                    'kategori' => $row->kategori_nama,
                    'total_unit_dipinjam' => (int) $row->total_unit_dipinjam,
                    'total_transaksi' => (int) $row->total_transaksi,
                ];
            });

        return $this->successResponse([
            'periode_filter' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'tren_bulanan' => array_values($trenGabungan),
            'distribusi_kategori' => $distribusiKategori,
            'barang_terpopuler' => $topBarang,
            'total_unit_keseluruhan' => $totalAsetKeseluruhan,
        ], 'Laporan tren dan distribusi aset berhasil diambil.');
    }
}

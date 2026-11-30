<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoanResource;
use App\Models\Item;
use App\Models\Loan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Tampilkan ringkasan metrik statistik inventaris dan aktivitas transaksi terbaru.
     */
    public function summary(Request $request): JsonResponse
    {
        // 1. Akumulasi status aset barang
        $totalAset = (int) Item::sum('total_stok');
        $stokTersedia = (int) Item::sum('stok_tersedia');
        $stokPerbaikan = (int) Item::sum('stok_perbaikan');

        // Stok yang sedang dipinjam: SUM(CASE WHEN (total_stok - stok_tersedia - stok_perbaikan) > 0 THEN (total_stok - stok_tersedia - stok_perbaikan) ELSE 0 END)
        $stokDipinjamResult = DB::selectOne("
            SELECT COALESCE(SUM(CASE WHEN (total_stok - stok_tersedia - stok_perbaikan) > 0 THEN (total_stok - stok_tersedia - stok_perbaikan) ELSE 0 END), 0) AS total_dipinjam 
            FROM items
        ");
        $stokDipinjam = (int) ($stokDipinjamResult->total_dipinjam ?? 0);

        // 2. Persentase perubahan peminjaman dibanding bulan sebelumnya
        $now = now();
        $bulanIniStart = $now->copy()->startOfMonth()->toDateString();
        $bulanIniEnd = $now->copy()->endOfMonth()->toDateString();
        $bulanLaluStart = $now->copy()->subMonth()->startOfMonth()->toDateString();
        $bulanLaluEnd = $now->copy()->subMonth()->endOfMonth()->toDateString();

        $transaksiBulanIni = Loan::whereBetween('tanggal_pinjam', [$bulanIniStart, $bulanIniEnd])->count();
        $transaksiBulanLalu = Loan::whereBetween('tanggal_pinjam', [$bulanLaluStart, $bulanLaluEnd])->count();

        // Hitung persentase kenaikan/penurunan
        if ($transaksiBulanLalu > 0) {
            $persentasePerubahan = round((($transaksiBulanIni - $transaksiBulanLalu) / $transaksiBulanLalu) * 100, 2);
        } else {
            $persentasePerubahan = $transaksiBulanIni > 0 ? 100.0 : 0.0;
        }

        // 3. Aktivitas peminjaman terbaru (5 transaksi paling baru)
        $user = $request->user();
        $latestLoansQuery = Loan::with(['peminjam', 'items']);

        // Jika peminjam, batasi aktivitas hanya miliknya
        if ($user->adalahPeminjam()) {
            $latestLoansQuery->where('peminjam_id', $user->id);
        }

        $aktivitasTerbaru = $latestLoansQuery->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $data = [
            'total_aset' => $totalAset,
            'tersedia' => $stokTersedia,
            'sedang_dipinjam' => $stokDipinjam,
            'perlu_perbaikan' => $stokPerbaikan,
            'total_jenis_barang' => Item::count(),
            'perubahan_bulan_lalu' => [
                'transaksi_bulan_ini' => $transaksiBulanIni,
                'transaksi_bulan_lalu' => $transaksiBulanLalu,
                'persentase' => $persentasePerubahan,
            ],
            'aktivitas_terbaru' => LoanResource::collection($aktivitasTerbaru),
        ];

        return $this->successResponse($data, 'Ringkasan dashboard berhasil diambil.');
    }
}


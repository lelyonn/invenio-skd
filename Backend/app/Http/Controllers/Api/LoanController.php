<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Loan\FilterLoanRequest;
use App\Http\Requests\Loan\StoreGuestLoanRequest;
use App\Http\Requests\Loan\StoreLoanRequest;
use App\Http\Requests\Loan\VerifyReturnRequest;
use App\Http\Resources\LoanResource;
use App\Models\Item;
use App\Models\ItemMovement;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Notifikasi;
use App\Models\ReturnVerification;
use App\Services\MathCaptchaService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    /**
     * Tampilkan daftar transaksi peminjaman (Panel Log Admin & Petugas Gudang).
     * Mendukung filter tab status, pencarian serbaguna, dan paginasi standar.
     */
    public function index(FilterLoanRequest $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->toDateString();

        // 1. Akumulasi jumlah per tab status
        $baseQuery = Loan::query();
        if ($user && $user->adalahPeminjam()) {
            $baseQuery->where('peminjam_id', $user->id);
        }

        $totalTerlambat = (clone $baseQuery)->where(function ($q) use ($today) {
            $q->where('status', Loan::STATUS_TERLAMBAT)
                ->orWhere(function ($sub) use ($today) {
                    $sub->where('status', Loan::STATUS_DIPINJAM)
                        ->whereDate('batas_kembali', '<', $today);
                });
        })->count();

        $totalDipinjamAktif = (clone $baseQuery)
            ->where('status', Loan::STATUS_DIPINJAM)
            ->whereDate('batas_kembali', '>=', $today)
            ->count();

        $tabCounts = [
            'semua' => (clone $baseQuery)->count(),
            'diajukan' => (clone $baseQuery)->where('status', Loan::STATUS_DIAJUKAN)->count(),
            'disetujui' => (clone $baseQuery)->where('status', Loan::STATUS_DISETUJUI)->count(),
            'dipinjam' => $totalDipinjamAktif,
            'selesai' => (clone $baseQuery)->where('status', Loan::STATUS_SELESAI)->count(),
            'terlambat' => $totalTerlambat,
            'ditolak' => (clone $baseQuery)->where('status', Loan::STATUS_DITOLAK)->count(),
            'jumlah_terlambat' => $totalTerlambat,
        ];

        // 2. Query Utama dengan Eager Loading
        $query = Loan::with(['peminjam', 'petugas', 'disetujuiOleh', 'items', 'verification.petugas']);

        if ($user && $user->adalahPeminjam()) {
            $query->where('peminjam_id', $user->id);
        }

        // Filter tab status
        $status = $request->query('status');
        if ($status && $status !== 'semua') {
            if ($status === Loan::STATUS_TERLAMBAT) {
                $query->where(function ($q) use ($today) {
                    $q->where('status', Loan::STATUS_TERLAMBAT)
                        ->orWhere(function ($sub) use ($today) {
                            $sub->where('status', Loan::STATUS_DIPINJAM)
                                ->whereDate('batas_kembali', '<', $today);
                        });
                });
            } elseif ($status === Loan::STATUS_DIPINJAM) {
                $query->where('status', Loan::STATUS_DIPINJAM)
                    ->whereDate('batas_kembali', '>=', $today);
            } else {
                $query->where('status', $status);
            }
        }

        // Pencarian (Kode transaksi, NIP, Nama kru/peminjam)
        if ($search = $request->query('search')) {
            $searchTerm = "%{$search}%";
            $query->where(function ($q) use ($searchTerm) {
                $q->where('kode_transaksi', 'like', $searchTerm)
                    ->orWhere('peminjam_nama', 'like', $searchTerm)
                    ->orWhere('peminjam_nip', 'like', $searchTerm)
                    ->orWhere('peminjam_divisi', 'like', $searchTerm)
                    ->orWhereHas('peminjam', function ($sub) use ($searchTerm) {
                        $sub->where('nama', 'like', $searchTerm)
                            ->orWhere('nim', 'like', $searchTerm);
                    });
            });
        }

        // Filter tanggal
        if ($tanggalPinjam = $request->query('tanggal_pinjam')) {
            $query->whereDate('tanggal_pinjam', $tanggalPinjam);
        }
        if ($dari = $request->query('tanggal_pinjam_dari')) {
            $query->whereDate('tanggal_pinjam', '>=', $dari);
        }
        if ($sampai = $request->query('tanggal_pinjam_sampai')) {
            $query->whereDate('tanggal_pinjam', '<=', $sampai);
        }

        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $loans = $query->orderByDesc('tanggal_pinjam')->orderByDesc('id')->paginate($perPage);

        return $this->paginatedResponse(
            $loans,
            LoanResource::collection($loans->getCollection())->resolve(),
            'Daftar transaksi peminjaman berhasil diambil.',
            ['ringkasan_tab' => $tabCounts]
        );
    }

    /**
     * Tampilkan detail lengkap satu transaksi peminjaman.
     */
    public function show(Request $request, Loan $loan): JsonResponse
    {
        $user = $request->user();

        // Otorisasi: Peminjam hanya boleh melihat transaksinya sendiri
        if ($user && $user->adalahPeminjam() && $loan->peminjam_id !== $user->id) {
            return $this->errorResponse(
                'Akses ditolak. Anda hanya diizinkan melihat data transaksi milik Anda sendiri.',
                403
            );
        }

        $loan->load(['peminjam', 'petugas', 'disetujuiOleh', 'items', 'verification.petugas']);

        return $this->successResponse(new LoanResource($loan), 'Detail transaksi berhasil diambil.');
    }

    /**
     * Pengajuan Peminjaman Publik / Kru TV (Guest - Tanpa Login).
     * Transaksi berstatus 'diajukan' dan STOK FISIK BELUM BERKURANG.
     */
    public function storeGuest(StoreGuestLoanRequest $request, MathCaptchaService $captcha): JsonResponse
    {
        if (! $captcha->verify(
            (string) $request->input('captcha_token'),
            $request->input('captcha_answer')
        )) {
            throw ValidationException::withMessages([
                'captcha_answer' => ['Jawaban verifikasi matematika salah atau sudah kedaluwarsa. Silakan hitung soal baru.'],
            ]);
        }

        $tanggalPinjam = $request->input('tanggal_pinjam');
        $batasKembali = $request->input('batas_kembali');
        $rawItems = $request->input('items', []);

        // Konsolidasikan jumlah peminjaman per item_id
        $quantities = [];
        foreach ($rawItems as $it) {
            $itemId = (int) $it['item_id'];
            $qty = (int) $it['jumlah'];
            $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $qty;
        }

        $loan = DB::transaction(function () use ($quantities, $tanggalPinjam, $batasKembali, $request) {
            $itemIds = array_keys($quantities);
            sort($itemIds);

            // Periksa ketersediaan barang di inventaris
            $items = Item::whereIn('id', $itemIds)->get()->keyBy('id');
            foreach ($quantities as $itemId => $qty) {
                $item = $items->get($itemId);
                if (! $item) {
                    throw ValidationException::withMessages([
                        'items' => ["Barang ID {$itemId} tidak ditemukan dalam inventaris."],
                    ]);
                }
                if ($qty > $item->stok_tersedia) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok barang '{$item->nama}' saat ini tidak mencukupi (Tersedia: {$item->stok_tersedia}, Diminta: {$qty})."],
                    ]);
                }
            }

            // Generate kode transaksi
            $kodeTransaksi = Loan::buatKode($tanggalPinjam);

            // Simpan data peminjaman kru tamu (Status: diajukan)
            $newLoan = Loan::create([
                'kode_transaksi' => $kodeTransaksi,
                'peminjam_id' => null,
                'peminjam_nip' => $request->input('nip'),
                'peminjam_nama' => $request->input('nama'),
                'peminjam_divisi' => $request->input('divisi'),
                'keperluan' => $request->input('keperluan'),
                'tanggal_pinjam' => $tanggalPinjam,
                'batas_kembali' => $batasKembali,
                'status' => Loan::STATUS_DIAJUKAN,
                'catatan' => $request->input('catatan'),
            ]);

            // Hubungkan item pinjaman (stok fisik BELUM dikurangi)
            foreach ($quantities as $itemId => $qty) {
                $newLoan->items()->attach($itemId, ['jumlah' => $qty]);
            }

            return $newLoan;
        });

        $loan->load(['items', 'disetujuiOleh', 'petugas']);

        $suratPermohonanUrl = url("/api/v1/public/loans/{$loan->kode_transaksi}/surat-permohonan");

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan peminjaman berhasil diajukan. Silakan cetak surat permohonan dan ajukan ke Admin Kantor untuk disetujui.',
            'data' => (new LoanResource($loan))->resolve(),
            'surat_permohonan_url' => $suratPermohonanUrl,
            'surat_url' => $suratPermohonanUrl,
        ], 201);
    }

    /**
     * Otorisasi Surat oleh Admin Kantor (Role: Admin).
     * Admin memvalidasi surat fisik permohonan, menyetujui di web, dan mencetak surat persetujuan gudang.
     */
    public function setujui(Request $request, Loan $loan): JsonResponse
    {
        if ($loan->status !== Loan::STATUS_DIAJUKAN) {
            return $this->errorResponse(
                "Transaksi tidak dapat disetujui karena berstatus '{$loan->status}'. Hanya status 'diajukan' yang dapat disetujui.",
                422
            );
        }

        $user = $request->user();

        $loan->status = Loan::STATUS_DISETUJUI;
        $loan->disetujui_oleh = $user->id;
        $loan->disetujui_pada = now();
        $loan->save();

        $loan->load(['items', 'disetujuiOleh', 'petugas']);

        $suratApprovalUrl = url("/api/v1/public/loans/{$loan->kode_transaksi}/surat-approval");

        return response()->json([
            'success' => true,
            'message' => 'Permohonan peminjaman berhasil disetujui oleh Admin Kantor. Surat persetujuan & pengeluaran gudang siap dicetak.',
            'data' => (new LoanResource($loan))->resolve(),
            'surat_approval_url' => $suratApprovalUrl,
        ]);
    }

    /**
     * Penolakan Pengajuan oleh Admin Kantor (Role: Admin).
     */
    public function tolak(Request $request, Loan $loan): JsonResponse
    {
        if ($loan->status !== Loan::STATUS_DIAJUKAN && $loan->status !== Loan::STATUS_DISETUJUI) {
            return $this->errorResponse(
                "Transaksi tidak dapat ditolak karena berstatus '{$loan->status}'.",
                422
            );
        }

        $alasan = $request->input('alasan', 'Ditolak oleh Admin Kantor');

        $loan->status = Loan::STATUS_DITOLAK;
        $loan->catatan = $loan->catatan ? "{$loan->catatan} | Alasan Ditolak: {$alasan}" : "Alasan Ditolak: {$alasan}";
        $loan->save();

        return $this->successResponse(
            new LoanResource($loan),
            'Pengajuan peminjaman berhasil ditolak.'
        );
    }

    /**
     * Serah Terima Fisik Barang oleh Admin Gudang (Role: Admin / Petugas Gudang).
     * Menerima sobekan slip gudang dari kru, serahkan fisik alat, dan POTONG STOK FISIK.
     */
    public function serahTerima(Request $request, Loan $loan): JsonResponse
    {
        // Izinkan serah terima jika sudah disetujui (atau langsung dari diajukan jika admin berwenang)
        if (! in_array($loan->status, [Loan::STATUS_DISETUJUI, Loan::STATUS_DIAJUKAN], true)) {
            return $this->errorResponse(
                "Barang tidak dapat diserahterimakan karena status transaksi saat ini '{$loan->status}'.",
                422
            );
        }

        $petugas = $request->user();

        $updatedLoan = DB::transaction(function () use ($loan, $petugas) {
            $lockedLoan = Loan::where('id', $loan->id)->lockForUpdate()->firstOrFail();

            $loanItems = $lockedLoan->loanItems()->get();
            $itemIds = $loanItems->pluck('item_id')->sort()->values()->all();

            $items = Item::whereIn('id', $itemIds)->lockForUpdate()->get()->keyBy('id');

            // 1. Validasi kecukupan stok fisik terkini
            foreach ($loanItems as $li) {
                $item = $items->get($li->item_id);
                if (! $item || $li->jumlah > $item->stok_tersedia) {
                    $namaItem = $item ? $item->nama : "ID {$li->item_id}";
                    throw ValidationException::withMessages([
                        'items' => ["Stok barang '{$namaItem}' di gudang tidak mencukupi untuk diserahterimakan."],
                    ]);
                }
            }

            // 2. Potong stok fisik dan catat mutasi keluar (TIPE_PINJAM)
            foreach ($loanItems as $li) {
                $item = $items->get($li->item_id);
                $qty = (int) $li->jumlah;

                $item->stok_tersedia -= $qty;
                $item->save();

                ItemMovement::create([
                    'item_id' => $item->id,
                    'tipe' => ItemMovement::TIPE_PINJAM,
                    'jumlah' => $qty,
                    'loan_id' => $lockedLoan->id,
                    'user_id' => $petugas->id,
                    'catatan' => "Serah terima barang ke kru ({$lockedLoan->nama_peminjam}) - Transaksi {$lockedLoan->kode_transaksi}",
                ]);
            }

            // 3. Update status transaksi menjadi DIPINJAM
            $lockedLoan->status = Loan::STATUS_DIPINJAM;
            $lockedLoan->petugas_id = $petugas->id;
            $lockedLoan->diserahkan_pada = now();
            if (empty($lockedLoan->disetujui_oleh)) {
                $lockedLoan->disetujui_oleh = $petugas->id;
                $lockedLoan->disetujui_pada = now();
            }
            $lockedLoan->save();

            return $lockedLoan;
        });

        $updatedLoan->load(['peminjam', 'petugas', 'disetujuiOleh', 'items', 'verification']);

        return $this->successResponse(
            new LoanResource($updatedLoan),
            'Fisik alat berhasil diserahterimakan ke kru dan stok inventaris telah berkurang.'
        );
    }

    /**
     * Verifikasi Pengembalian Fisik Barang (Admin Gudang & Admin Kantor).
     * Menerima kembali alat, cek kondisi, dan PULIHKAN STOK FISIK.
     */
    public function verify(VerifyReturnRequest $request, Loan $loan): JsonResponse
    {
        $petugas = $request->user();
        $hasilCek = $request->getHasilPemeriksaan();
        $catatan = $request->input('catatan');

        $updatedLoan = DB::transaction(function () use ($loan, $hasilCek, $catatan, $petugas) {
            $lockedLoan = Loan::where('id', $loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->status === Loan::STATUS_SELESAI || $lockedLoan->verification()->exists()) {
                throw ValidationException::withMessages([
                    'status' => ['Transaksi peminjaman ini sudah selesai diverifikasi sebelumnya.'],
                ]);
            }

            $loanItems = $lockedLoan->loanItems()->get();
            $itemIds = $loanItems->pluck('item_id')->sort()->values()->all();

            $items = Item::whereIn('id', $itemIds)->lockForUpdate()->get()->keyBy('id');

            foreach ($loanItems as $loanItem) {
                $item = $items->get($loanItem->item_id);
                if (! $item) {
                    continue;
                }

                $qty = (int) $loanItem->jumlah;

                if ($hasilCek === ReturnVerification::HASIL_BAIK_LENGKAP) {
                    // Kondisi baik: kembalikan ke stok tersedia
                    $item->stok_tersedia += $qty;
                    $item->save();

                    ItemMovement::create([
                        'item_id' => $item->id,
                        'tipe' => ItemMovement::TIPE_KEMBALI,
                        'jumlah' => $qty,
                        'loan_id' => $lockedLoan->id,
                        'user_id' => $petugas->id,
                        'catatan' => $catatan ? "Pengembalian baik: {$catatan}" : "Pengembalian alat kondisi baik & lengkap",
                    ]);
                } else {
                    // Kondisi rusak: masuk unit perbaikan
                    $item->stok_perbaikan += $qty;
                    $item->kondisi = Item::KONDISI_RUSAK_RINGAN;
                    if ($item->stok_tersedia === 0) {
                        $item->status = Item::STATUS_PERBAIKAN;
                    }
                    $item->save();

                    ItemMovement::create([
                        'item_id' => $item->id,
                        'tipe' => ItemMovement::TIPE_KEMBALI,
                        'jumlah' => $qty,
                        'loan_id' => $lockedLoan->id,
                        'user_id' => $petugas->id,
                        'catatan' => $catatan ? "Pengembalian rusak/hilang: {$catatan}" : "Pengembalian alat rusak/hilang (masuk unit perbaikan)",
                    ]);
                }
            }

            // Simpan verifikasi pengembalian
            ReturnVerification::create([
                'loan_id' => $lockedLoan->id,
                'hasil_cek' => $hasilCek,
                'catatan' => $catatan,
                'petugas_id' => $petugas->id,
                'diverifikasi_pada' => now(),
            ]);

            // Update status menjadi SELESAI
            $lockedLoan->status = Loan::STATUS_SELESAI;
            $lockedLoan->tanggal_kembali = now()->toDateString();
            $lockedLoan->save();

            // Notifikasi (jika peminjam memiliki user account)
            if ($lockedLoan->peminjam_id) {
                $labelHasil = $hasilCek === ReturnVerification::HASIL_BAIK_LENGKAP ? 'Baik & Lengkap' : 'Rusak / Hilang';
                Notifikasi::create([
                    'user_id' => $lockedLoan->peminjam_id,
                    'loan_id' => $lockedLoan->id,
                    'tipe' => Notifikasi::TIPE_PENGEMBALIAN,
                    'judul' => 'Pengembalian Barang Selesai Diverifikasi',
                    'pesan' => "Pengembalian barang untuk transaksi {$lockedLoan->kode_transaksi} telah diverifikasi oleh {$petugas->nama} dengan hasil: {$labelHasil}.",
                ]);
            }

            return $lockedLoan;
        });

        $updatedLoan->load(['peminjam', 'petugas', 'disetujuiOleh', 'items', 'verification.petugas']);

        return $this->successResponse(
            new LoanResource($updatedLoan),
            'Verifikasi pengembalian barang berhasil disimpan dan stok telah diperbarui.'
        );
    }

    /**
     * Render Dokumen 1: Surat Permohonan Peminjaman Aset (Kru TV).
     */
    public function cetakSuratPermohonan(string $kodeTransaksi)
    {
        $loan = Loan::where('kode_transaksi', $kodeTransaksi)
            ->with(['peminjam', 'petugas', 'disetujuiOleh', 'items'])
            ->firstOrFail();

        return view('surat.permohonan', compact('loan'));
    }

    /**
     * Render Dokumen 2: Surat Persetujuan & Pengeluaran Barang Gudang (Admin Kantor).
     */
    public function cetakSuratApproval(string $kodeTransaksi)
    {
        $loan = Loan::where('kode_transaksi', $kodeTransaksi)
            ->with(['peminjam', 'petugas', 'disetujuiOleh', 'items'])
            ->firstOrFail();

        return view('surat.approval', compact('loan'));
    }

    /**
     * Render Template Dokumen Cetak Surat Izin Peminjaman (Backward Compatible).
     */
    public function cetakSurat(string $kodeTransaksi)
    {
        $loan = Loan::where('kode_transaksi', $kodeTransaksi)
            ->with(['peminjam', 'petugas', 'disetujuiOleh', 'items'])
            ->firstOrFail();

        return view('surat.permohonan', compact('loan'));
    }

    /**
     * Backward-compatible store untuk peminjaman internal staf berakun.
     */
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $currentUser = $request->user();
        $targetPeminjam = $request->getTargetPeminjam();
        $tanggalPinjam = $request->getTanggalPinjam();
        $batasKembali = $request->getBatasKembali();
        $rawItems = $request->input('items', []);

        $quantities = [];
        foreach ($rawItems as $it) {
            $itemId = (int) $it['item_id'];
            $qty = (int) $it['jumlah'];
            $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $qty;
        }

        $loan = DB::transaction(function () use ($quantities, $targetPeminjam, $currentUser, $tanggalPinjam, $batasKembali, $request) {
            $itemIds = array_keys($quantities);
            sort($itemIds);

            $lockedItems = Item::whereIn('id', $itemIds)->lockForUpdate()->get()->keyBy('id');
            foreach ($quantities as $itemId => $qty) {
                $item = $lockedItems->get($itemId);
                if (! $item || $qty > $item->stok_tersedia) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok barang tidak mencukupi."],
                    ]);
                }
            }

            $kodeTransaksi = Loan::buatKode($tanggalPinjam);

            $newLoan = Loan::create([
                'kode_transaksi' => $kodeTransaksi,
                'peminjam_id' => $targetPeminjam->id,
                'petugas_id' => $currentUser->adalahStaff() ? $currentUser->id : null,
                'tanggal_pinjam' => $tanggalPinjam,
                'batas_kembali' => $batasKembali,
                'status' => Loan::STATUS_DIPINJAM,
                'catatan' => $request->input('catatan'),
            ]);

            foreach ($quantities as $itemId => $qty) {
                $item = $lockedItems->get($itemId);
                $newLoan->items()->attach($itemId, ['jumlah' => $qty]);
                $item->stok_tersedia -= $qty;
                $item->save();

                ItemMovement::create([
                    'item_id' => $itemId,
                    'tipe' => ItemMovement::TIPE_PINJAM,
                    'jumlah' => $qty,
                    'loan_id' => $newLoan->id,
                    'user_id' => $targetPeminjam->id,
                    'catatan' => "Peminjaman transaksi {$newLoan->kode_transaksi}",
                ]);
            }

            return $newLoan;
        });

        $loan->load(['peminjam', 'petugas', 'disetujuiOleh', 'items', 'verification']);

        return $this->successResponse(new LoanResource($loan), 'Transaksi peminjaman berhasil dibuat.', 201);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Item\FilterItemMovementRequest;
use App\Http\Requests\Item\FilterItemRequest;
use App\Http\Requests\Item\StoreItemRequest;
use App\Http\Requests\Item\UpdateItemRequest;
use App\Http\Resources\ItemMovementResource;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Models\ItemMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemController extends Controller
{
    /**
     * Tampilkan daftar barang inventaris dengan fitur pencarian, filter kategori & status, serta paginasi.
     */
    public function index(FilterItemRequest $request): JsonResponse
    {
        $query = Item::with('category');

        // Pencarian berdasarkan kode barang atau nama barang (case-insensitive ILIKE di PostgreSQL)
        if ($search = $request->query('search')) {
            $searchTerm = "%{$search}%";
            $query->where(function ($q) use ($searchTerm) {
                $q->where('kode', 'ILIKE', $searchTerm)
                    ->orWhere('nama', 'ILIKE', $searchTerm);
            });
        }

        // Filter berdasarkan kategori
        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        // Filter berdasarkan status ketersediaan (tersedia, dipinjam, perbaikan)
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        // Filter berdasarkan kondisi fisik (baik, rusak_ringan)
        if ($kondisi = $request->query('kondisi')) {
            $query->where('kondisi', $kondisi);
        }

        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $items = $query->orderBy('id', 'asc')->paginate($perPage);

        return $this->paginatedResponse($items, ItemResource::collection($items), 'Daftar barang inventaris berhasil diambil.');
    }

    /**
     * Tambahkan barang baru ke inventaris (Hanya Admin dan Petugas).
     * Otomatis membuat kode barang unik, menyamakan stok tersedia dengan stok total, dan mencatat mutasi awal.
     */
    public function store(StoreItemRequest $request): JsonResponse
    {
        $data = $request->validated();

        $item = DB::transaction(function () use ($data, $request) {
            // Pembuatan item: stok_tersedia default disamakan dengan total_stok awal
            $newItem = Item::create([
                'nama' => $data['nama'],
                'category_id' => $data['category_id'],
                'total_stok' => (int) $data['total_stok'],
                'stok_tersedia' => (int) $data['total_stok'],
                'stok_perbaikan' => 0,
                'lokasi' => $data['lokasi'],
                'kondisi' => $data['kondisi'],
                'foto' => $data['foto'] ?? null,
            ]);

            // Catat log mutasi penambahan stok awal di item_movements
            ItemMovement::create([
                'item_id' => $newItem->id,
                'tipe' => ItemMovement::TIPE_TAMBAH_STOK,
                'jumlah' => $newItem->total_stok,
                'loan_id' => null,
                'user_id' => $request->user()->id,
                'catatan' => 'Pencatatan stok awal inventaris',
            ]);

            return $newItem;
        });

        $item->load('category');

        return $this->successResponse(new ItemResource($item), 'Barang inventaris berhasil ditambahkan.', 201);
    }

    /**
     * Tampilkan detail barang beserta informasi ketersediaan stok fisik dan peminjaman.
     */
    public function show(Item $item): JsonResponse
    {
        $item->load('category');

        return $this->successResponse(new ItemResource($item), 'Detail barang berhasil diambil.');
    }

    /**
     * Perbarui informasi barang inventaris (Hanya Admin dan Petugas).
     */
    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        $data = $request->validated();
        $item->update($data);
        $item->load('category');

        return $this->successResponse(new ItemResource($item), 'Data barang berhasil diperbarui.');
    }

    /**
     * Hapus barang inventaris (Hanya Admin dan Petugas).
     * Jika barang memiliki riwayat (loan_items atau item_movements), PostgreSQL FK akan melempar 23503 -> HTTP 409.
     */
    public function destroy(Item $item): JsonResponse
    {
        $item->delete();

        return $this->successResponse(null, 'Barang berhasil dihapus dari inventaris.');
    }

    /**
     * Tampilkan riwayat mutasi / pergerakan stok suatu barang tertentu.
     * Menggunakan query JOIN teroptimasi: item_movements JOIN users, LEFT JOIN loans JOIN users, LEFT JOIN return_verifications.
     */
    public function movements(FilterItemMovementRequest $request, Item $item): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));

        $query = DB::table('item_movements')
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
            ]);

        if ($tipe = $request->query('tipe')) {
            $query->where('item_movements.tipe', $tipe);
        }

        $movements = $query->orderBy('item_movements.created_at', 'desc')->paginate($perPage);

        return $this->paginatedResponse(
            $movements,
            ItemMovementResource::collection($movements),
            'Riwayat mutasi barang berhasil diambil.'
        );
    }
}


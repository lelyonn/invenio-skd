<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\FilterCategoryRequest;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Tampilkan seluruh daftar kategori inventaris dengan dukungan pencarian dan paginasi standar.
     */
    public function index(FilterCategoryRequest $request): JsonResponse
    {
        $query = Category::withCount('items');

        if ($search = $request->query('search')) {
            $searchTerm = "%{$search}%";
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nama', 'ILIKE', $searchTerm)
                    ->orWhere('kode', 'ILIKE', $searchTerm);
            });
        }

        $query->orderBy('nama', 'asc');
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $categories = $query->paginate($perPage);

        return $this->paginatedResponse(
            $categories,
            CategoryResource::collection($categories),
            'Daftar kategori berhasil diambil.'
        );
    }

    /**
     * Simpan data kategori baru (Hanya Admin dan Petugas).
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create([
            'nama' => $request->nama,
            'kode' => strtoupper(trim($request->kode)),
            'urutan_terakhir' => 0,
        ]);

        return $this->successResponse(new CategoryResource($category), 'Kategori berhasil ditambahkan.', 201);
    }

    /**
     * Tampilkan detail satu kategori.
     */
    public function show(Category $category): JsonResponse
    {
        $category->loadCount('items');

        return $this->successResponse(new CategoryResource($category), 'Detail kategori berhasil diambil.');
    }

    /**
     * Perbarui data kategori (Hanya Admin dan Petugas).
     */
    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $data = $request->validated();
        if (isset($data['kode'])) {
            $data['kode'] = strtoupper(trim($data['kode']));
        }

        $category->update($data);

        return $this->successResponse(new CategoryResource($category), 'Kategori berhasil diperbarui.');
    }

    /**
     * Hapus kategori (Hanya Admin dan Petugas).
     * Jika masih ada barang terkait, PostgreSQL FK constraint akan melempar 23503 -> HTTP 409.
     */
    public function destroy(Category $category): JsonResponse
    {
        $category->delete();

        return $this->successResponse(null, 'Kategori berhasil dihapus.');
    }
}


<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\FilterNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Tampilkan daftar notifikasi milik pengguna yang sedang terautentikasi (dengan filter dan paginasi).
     */
    public function index(FilterNotificationRequest $request): JsonResponse
    {
        $user = $request->user();
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));

        // Hitung total notifikasi yang belum dibaca
        $unreadCount = Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_pada')
            ->count();

        $query = Notifikasi::where('user_id', $user->id);

        // Filter status dibaca
        if ($status = $request->query('status')) {
            if ($status === 'belum_dibaca') {
                $query->whereNull('dibaca_pada');
            } elseif ($status === 'sudah_dibaca') {
                $query->whereNotNull('dibaca_pada');
            }
        }

        // Filter tipe notifikasi
        if ($tipe = $request->query('tipe')) {
            $query->where('tipe', $tipe);
        }

        $notifications = $query->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return $this->paginatedResponse(
            $notifications,
            NotificationResource::collection($notifications),
            'Daftar notifikasi berhasil diambil.',
            ['belum_dibaca' => $unreadCount]
        );
    }

    /**
     * Tandai satu notifikasi spesifik sebagai telah dibaca.
     */
    public function markAsRead(Request $request, Notifikasi $notifikasi): JsonResponse
    {
        // Otorisasi kepemilikan notifikasi
        if ($notifikasi->user_id !== $request->user()->id) {
            return $this->errorResponse(
                'Akses ditolak. Anda tidak berhak mengubah status notifikasi ini.',
                403
            );
        }

        if (is_null($notifikasi->dibaca_pada)) {
            $notifikasi->update(['dibaca_pada' => now()]);
        }

        return $this->successResponse(
            new NotificationResource($notifikasi),
            'Notifikasi berhasil ditandai sudah dibaca.'
        );
    }

    /**
     * Tandai seluruh notifikasi yang belum dibaca milik pengguna sebagai telah dibaca.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();

        $updatedCount = Notifikasi::where('user_id', $user->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return $this->successResponse(
            ['jumlah_diperbarui' => $updatedCount],
            'Semua notifikasi berhasil ditandai sudah dibaca.'
        );
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        // 1. Ubah kolom petugas_id pada loans menjadi nullable
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE loans ALTER COLUMN petugas_id DROP NOT NULL;");
            DB::statement("ALTER TABLE notifications DROP CONSTRAINT IF EXISTS check_notifications_tipe;");
            DB::statement("ALTER TABLE notifications ADD CONSTRAINT check_notifications_tipe CHECK (tipe IN ('jatuh_tempo', 'terlambat', 'peminjaman', 'pengembalian'));");
        } else {
            Schema::table('loans', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->unsignedBigInteger('petugas_id')->nullable()->change();
            });
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE notifications DROP CONSTRAINT IF EXISTS check_notifications_tipe;");
            DB::statement("ALTER TABLE notifications ADD CONSTRAINT check_notifications_tipe CHECK (tipe IN ('jatuh_tempo', 'terlambat'));");
            DB::statement("ALTER TABLE loans ALTER COLUMN petugas_id SET NOT NULL;");
        }
    }
};


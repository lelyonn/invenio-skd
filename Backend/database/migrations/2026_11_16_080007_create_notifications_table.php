<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        // Tabel notifikasi sistem untuk pengguna
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('loan_id')->nullable()->constrained('loans')->cascadeOnDelete();
            $table->string('tipe');
            $table->string('judul');
            $table->text('pesan');
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            // Indeks untuk query notifikasi belum dibaca per user
            $table->index(['user_id', 'dibaca_pada']);

            // Unique constraint memastikan scheduler idempoten (tidak menduplikasi notifikasi untuk loan & tipe yang sama)
            $table->unique(['user_id', 'loan_id', 'tipe']);
        });

        // CHECK constraint tipe notifikasi valid
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE notifications ADD CONSTRAINT check_notifications_tipe CHECK (tipe IN ('jatuh_tempo', 'terlambat'));");
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};


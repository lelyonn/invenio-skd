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
        // Tabel verifikasi pengembalian barang
        Schema::create('return_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->unique()->constrained('loans')->restrictOnDelete();
            $table->string('hasil_cek');
            $table->text('catatan')->nullable();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('diverifikasi_pada')->useCurrent();
            $table->timestamps();
        });

        // CHECK constraint hasil verifikasi valid
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE return_verifications ADD CONSTRAINT check_return_verifications_hasil CHECK (hasil_cek IN ('baik_lengkap', 'rusak_hilang'));");
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('return_verifications');
    }
};


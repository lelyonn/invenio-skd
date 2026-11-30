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
        // Buat sequence PostgreSQL untuk penomoran transaksi peminjaman (jika pgsql)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE SEQUENCE IF NOT EXISTS loan_code_seq START 1;");
            DB::statement("ALTER SEQUENCE loan_code_seq RESTART WITH 1;");
        }

        // Tabel peminjaman barang
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi')->unique();
            $table->foreignId('peminjam_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal_pinjam');
            $table->date('batas_kembali');
            $table->date('tanggal_kembali')->nullable();
            $table->string('status');
            $table->text('catatan')->nullable();
            $table->timestamps();

            // Indeks untuk pencarian dan pemantauan jatuh tempo
            $table->index('status');
            $table->index('tanggal_pinjam');
            $table->index('batas_kembali');
            $table->index(['peminjam_id', 'status']);
        });

        // PostgreSQL CHECK constraints
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE loans ADD CONSTRAINT check_loans_status CHECK (status IN ('dipinjam', 'selesai', 'terlambat'));");
            DB::statement("ALTER TABLE loans ADD CONSTRAINT check_loans_dates CHECK (batas_kembali >= tanggal_pinjam);");
            DB::statement("ALTER TABLE loans ADD CONSTRAINT check_loans_completion CHECK ((status = 'selesai') = (tanggal_kembali IS NOT NULL));");
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("DROP SEQUENCE IF EXISTS loan_code_seq;");
        }
    }
};

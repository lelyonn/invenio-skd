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
        // Tabel log pergerakan atau mutasi stok barang
        Schema::create('item_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('tipe');
            $table->integer('jumlah');
            $table->foreignId('loan_id')->nullable()->constrained('loans')->nullOnDelete()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            // Indeks untuk pelacakan riwayat mutasi
            $table->index(['item_id', 'created_at']);
            $table->index('tipe');
        });

        // CHECK constraint jika PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE item_movements ADD CONSTRAINT check_item_movements_tipe CHECK (tipe IN ('pinjam', 'kembali', 'tambah_stok', 'perbaikan'));");
            DB::statement("ALTER TABLE item_movements ADD CONSTRAINT check_item_movements_jumlah CHECK (jumlah > 0);");
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_movements');
    }
};


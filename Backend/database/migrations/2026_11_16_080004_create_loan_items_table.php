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
            // Tabel pivot detail barang pinjaman
            Schema::create('loan_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('items')->restrictOnDelete()->index();
                $table->integer('jumlah');
                $table->timestamps();

                $table->unique(['loan_id', 'item_id']);
            });

            if (DB::getDriverName() === 'pgsql') {
                // CHECK constraint jumlah barang harus lebih dari 0
                DB::statement("ALTER TABLE loan_items ADD CONSTRAINT check_loan_items_jumlah CHECK (jumlah >
                0);");
            }
        }

        /**
         * Batalkan migrasi.
         */
        public function down(): void
        {
            Schema::dropIfExists('loan_items');
        }
    };
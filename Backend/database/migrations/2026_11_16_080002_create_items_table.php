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
            // Tabel barang inventaris
            Schema::create('items', function (Blueprint $table) {
                $table->id();
                $table->string('kode')->unique();
                $table->string('nama')->index();
                $table->foreignId('category_id')->constrained('categories')->restrictOnDelete()->index();
                $table->integer('total_stok');
                $table->integer('stok_tersedia');
                $table->integer('stok_perbaikan')->default(0);
                $table->string('lokasi');
                $table->string('kondisi');
                $table->string('status')->index();
                $table->string('foto')->nullable();
                $table->timestamps();
            });

            if (DB::getDriverName() === 'pgsql') {
                // CHECK constraint untuk validitas kondisi barang
                DB::statement("ALTER TABLE items ADD CONSTRAINT check_items_kondisi CHECK (kondisi IN
                ('baik', 'rusak_ringan'));");

                // CHECK constraint untuk validitas status barang
                DB::statement("ALTER TABLE items ADD CONSTRAINT check_items_status CHECK (status IN
                ('tersedia', 'dipinjam', 'perbaikan'));");

                // CHECK constraint untuk validitas stok
                DB::statement("ALTER TABLE items ADD CONSTRAINT check_items_stok CHECK (total_stok >= 0 AND
                stok_tersedia >= 0 AND stok_perbaikan >= 0 AND (stok_tersedia + stok_perbaikan) <=
                total_stok);");
            }
        }

        /**
         * Batalkan migrasi.
         */
        public function down(): void
        {
            Schema::dropIfExists('items');
        }
    };
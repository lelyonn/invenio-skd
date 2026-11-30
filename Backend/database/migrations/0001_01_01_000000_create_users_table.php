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
            // Tabel users dengan role dan identitas terpisah (email / nim)
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->string('email')->nullable()->unique();
                $table->string('nim')->nullable()->unique();
                $table->string('password');
                $table->string('role')->index();
                $table->rememberToken();
                $table->timestamps();
            });

            if (DB::getDriverName() === 'pgsql') {
                // CHECK constraint: role valid
                DB::statement("ALTER TABLE users ADD CONSTRAINT check_users_role CHECK (role IN ('admin',
                'petugas', 'peminjam'));");

                // CHECK constraint: peminjam wajib memiliki NIM; admin dan petugas wajib memiliki email
                DB::statement("ALTER TABLE users ADD CONSTRAINT check_users_identity CHECK ((role =
                'peminjam' AND nim IS NOT NULL) OR (role IN ('admin', 'petugas') AND email IS NOT NULL));");
            }

            // Tabel token reset password
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        /**
         * Batalkan migrasi.
         */
        public function down(): void
        {
            Schema::dropIfExists('password_reset_tokens');
            Schema::dropIfExists('users');
        }
    };
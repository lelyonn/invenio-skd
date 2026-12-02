<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: pastikan kolom role pada tabel users memiliki default 'staff'
     * dan kompatibel di SQLite maupun PostgreSQL 16.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('staff')->index()->after('password');
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('staff')->change();
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS check_users_role');
            DB::statement("ALTER TABLE users ADD CONSTRAINT check_users_role CHECK (role IN ('admin', 'petugas', 'peminjam', 'staff'))");

            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS check_users_identity');
            DB::statement("ALTER TABLE users ADD CONSTRAINT check_users_identity CHECK ((role = 'peminjam' AND nim IS NOT NULL) OR (role IN ('admin', 'petugas', 'staff') AND email IS NOT NULL))");
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS check_users_role');
            DB::statement("ALTER TABLE users ADD CONSTRAINT check_users_role CHECK (role IN ('admin', 'petugas', 'peminjam'))");

            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS check_users_identity');
            DB::statement("ALTER TABLE users ADD CONSTRAINT check_users_identity CHECK ((role = 'peminjam' AND nim IS NOT NULL) OR (role IN ('admin', 'petugas') AND email IS NOT NULL))");
        }

        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default(null)->change();
            });
        }
    }
};

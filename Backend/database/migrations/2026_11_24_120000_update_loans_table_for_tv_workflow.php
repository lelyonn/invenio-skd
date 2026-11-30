<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi penyesuaian alur kerja TV Station (Guest, Admin Otorisasi, Admin Gudang).
     */
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            // Kolom peminjam guest / kru TV
            $table->string('peminjam_nip', 50)->nullable()->after('peminjam_id');
            $table->string('peminjam_nama', 255)->nullable()->after('peminjam_nip');
            $table->string('peminjam_divisi', 100)->nullable()->after('peminjam_nama');
            $table->text('keperluan')->nullable()->after('peminjam_divisi');

            // Tracking otorisasi admin kantor & serah terima fisik gudang
            $table->foreignId('disetujui_oleh')->nullable()->after('petugas_id')->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable()->after('disetujui_oleh');
            $table->timestamp('diserahkan_pada')->nullable()->after('disetujui_pada');
        });

        // Ubah peminjam_id menjadi nullable agar kru guest tanpa akun user bisa meminjam
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE loans ALTER COLUMN peminjam_id DROP NOT NULL;");

            // Perbarui CHECK constraint status peminjaman agar mendukung lifecycle baru
            DB::statement("ALTER TABLE loans DROP CONSTRAINT IF EXISTS check_loans_status;");
            DB::statement("ALTER TABLE loans ADD CONSTRAINT check_loans_status CHECK (status IN ('diajukan', 'disetujui', 'dipinjam', 'selesai', 'terlambat', 'ditolak'));");
        } else {
            Schema::table('loans', function (Blueprint $table) {
                $table->unsignedBigInteger('peminjam_id')->nullable()->change();
            });
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE loans DROP CONSTRAINT IF EXISTS check_loans_status;");
            DB::statement("ALTER TABLE loans ADD CONSTRAINT check_loans_status CHECK (status IN ('dipinjam', 'selesai', 'terlambat'));");
            DB::statement("ALTER TABLE loans ALTER COLUMN peminjam_id SET NOT NULL;");
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['disetujui_oleh']);
            $table->dropColumn([
                'peminjam_nip',
                'peminjam_nama',
                'peminjam_divisi',
                'keperluan',
                'disetujui_oleh',
                'disetujui_pada',
                'diserahkan_pada',
            ]);
        });
    }
};

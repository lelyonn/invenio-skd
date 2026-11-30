<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Console\Command;

class CheckOverdueLoans extends Command
{
    /**
     * Nama dan signature command di konsol Artisan.
     *
     * @var string
     */
    protected $signature = 'loans:check-overdue';

    /**
     * Deskripsi singkat perintah command.
     *
     * @var string
     */
    protected $description = 'Periksa status peminjaman jatuh tempo dan keterlambatan, perbarui status ke Terlambat, serta kirim notifikasi harian tanpa duplikat.';

    /**
     * Eksekusi perintah command.
     */
    public function handle(): int
    {
        $today = now()->toDateString();
        $this->info("Menjalankan pemeriksaan peminjaman untuk tanggal: {$today}");

        // ---------------------------------------------------------------------
        // 1. Pengingat Jatuh Tempo (Hari H)
        // Kirim notifikasi pengingat ke peminjam yang batas kembalinya hari ini
        // ---------------------------------------------------------------------
        $dueTodayLoans = Loan::with('peminjam')
            ->where('status', Loan::STATUS_DIPINJAM)
            ->whereDate('batas_kembali', $today)
            ->get();

        $dueRemindersCount = 0;
        foreach ($dueTodayLoans as $loan) {
            $created = Notifikasi::firstOrCreate(
                [
                    'user_id' => $loan->peminjam_id,
                    'loan_id' => $loan->id,
                    'tipe' => Notifikasi::TIPE_JATUH_TEMPO,
                ],
                [
                    'judul' => 'Pengingat Jatuh Tempo Hari Ini',
                    'pesan' => "Hari ini adalah batas pengembalian untuk transaksi {$loan->kode_transaksi}. Mohon segera kembalikan barang ke petugas inventaris.",
                ]
            );

            if ($created->wasRecentlyCreated) {
                $dueRemindersCount++;
            }
        }
        $this->line("Pengingat jatuh tempo hari ini terkirim: {$dueRemindersCount}");

        // ---------------------------------------------------------------------
        // 2. Pemberitahuan Keterlambatan
        // Ubah status ke Terlambat untuk pinjaman yang telah melewati batas kembali
        // dan buat notifikasi tanpa duplikat bagi peminjam serta seluruh staf
        // ---------------------------------------------------------------------
        $overdueLoans = Loan::with('peminjam')
            ->whereIn('status', [Loan::STATUS_DIPINJAM, Loan::STATUS_TERLAMBAT])
            ->whereDate('batas_kembali', '<', $today)
            ->get();

        $statusUpdatedCount = 0;
        $overdueNotifPeminjamCount = 0;
        $overdueNotifStaffCount = 0;

        // Ambil daftar seluruh staf (admin dan petugas) untuk pengiriman notifikasi
        $staffUsers = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_PETUGAS])->get();

        foreach ($overdueLoans as $loan) {
            // Ubah status jika masih dipinjam
            if ($loan->status === Loan::STATUS_DIPINJAM) {
                $loan->update(['status' => Loan::STATUS_TERLAMBAT]);
                $statusUpdatedCount++;
            }

            // Notifikasi keterlambatan ke mahasiswa peminjam
            $notifPeminjam = Notifikasi::firstOrCreate(
                [
                    'user_id' => $loan->peminjam_id,
                    'loan_id' => $loan->id,
                    'tipe' => Notifikasi::TIPE_TERLAMBAT,
                ],
                [
                    'judul' => 'Peringatan Keterlambatan Pengembalian',
                    'pesan' => "Transaksi {$loan->kode_transaksi} telah melewati batas pengembalian ({$loan->batas_kembali->format('d/m/Y')}). Segera hubungi petugas inventaris.",
                ]
            );

            if ($notifPeminjam->wasRecentlyCreated) {
                $overdueNotifPeminjamCount++;
            }

            // Notifikasi keterlambatan ke seluruh staf operasional
            foreach ($staffUsers as $staff) {
                $peminjamNama = $loan->peminjam?->nama ?? 'Mahasiswa';
                $peminjamNim = $loan->peminjam?->nim ? " (NIM: {$loan->peminjam->nim})" : '';

                $notifStaff = Notifikasi::firstOrCreate(
                    [
                        'user_id' => $staff->id,
                        'loan_id' => $loan->id,
                        'tipe' => Notifikasi::TIPE_TERLAMBAT,
                    ],
                    [
                        'judul' => "Transaksi Terlambat: {$loan->kode_transaksi}",
                        'pesan' => "Peminjam {$peminjamNama}{$peminjamNim} terlambat mengembalikan barang transaksi {$loan->kode_transaksi} sejak {$loan->batas_kembali->format('d/m/Y')}.",
                    ]
                );

                if ($notifStaff->wasRecentlyCreated) {
                    $overdueNotifStaffCount++;
                }
            }
        }

        $this->line("Transaksi dipinjam diubah ke Terlambat: {$statusUpdatedCount}");
        $this->line("Notifikasi keterlambatan terkirim ke peminjam: {$overdueNotifPeminjamCount}");
        $this->line("Notifikasi keterlambatan terkirim ke staf: {$overdueNotifStaffCount}");

        $this->info("Pemeriksaan peminjaman selesai dengan sukses.");
        return Command::SUCCESS;
    }
}


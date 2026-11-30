<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\ItemMovement;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\ReturnVerification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LoanSeeder extends Seeder
{
    /**
     * Jalankan database seeds untuk data transaksi peminjaman aset TV.
     */
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $petugas = User::where('role', User::ROLE_PETUGAS)->first();

        // Cari aset TV
        $kamera = Item::where('nama', 'like', '%FX6%')->first() ?? Item::first();
        $mic = Item::where('nama', 'like', '%Mic%')->first() ?? Item::first();
        $lighting = Item::where('nama', 'like', '%Light%')->first() ?? Item::first();
        $proyektor = Item::where('nama', 'like', '%Proyektor%')->first() ?? Item::first();
        $kursi = Item::where('nama', 'like', '%Kursi%')->first() ?? Item::first();

        $today = Carbon::today();

        $sampleLoans = [
            // 1. Pengajuan baru kru guest (Status: diajukan - stok belum dipotong)
            [
                'kode_transaksi' => 'TRX-' . $today->format('ymd') . '-001',
                'peminjam_id' => null,
                'peminjam_nip' => 'TTV-2041',
                'peminjam_nama' => 'Budi Santoso',
                'peminjam_divisi' => 'Tim Liputan News',
                'keperluan' => 'Liputan Breaking News Sidang Tipikor di PN Jakarta',
                'item' => $kamera,
                'jumlah' => 1,
                'tanggal_pinjam' => $today->toDateString(),
                'batas_kembali' => $today->copy()->addDays(2)->toDateString(),
                'status' => Loan::STATUS_DIAJUKAN,
                'disetujui_oleh' => null,
                'disetujui_pada' => null,
                'petugas_id' => null,
                'diserahkan_pada' => null,
                'tanggal_kembali' => null,
            ],
            // 2. Disetujui admin kantor (Status: disetujui - slip sobekan sudah diserahkan ke kru)
            [
                'kode_transaksi' => 'TRX-' . $today->format('ymd') . '-002',
                'peminjam_id' => null,
                'peminjam_nip' => 'TTV-1088',
                'peminjam_nama' => 'Rina Kartika',
                'peminjam_divisi' => 'Tim Produksi Program Talkshow',
                'keperluan' => 'Taping Program Malam Episode 45 di Studio 2',
                'item' => $lighting,
                'jumlah' => 1,
                'tanggal_pinjam' => $today->toDateString(),
                'batas_kembali' => $today->copy()->addDays(1)->toDateString(),
                'status' => Loan::STATUS_DISETUJUI,
                'disetujui_oleh' => $admin?->id,
                'disetujui_pada' => $today->copy()->subHours(1),
                'petugas_id' => null,
                'diserahkan_pada' => null,
                'tanggal_kembali' => null,
            ],
            // 3. Sedang dipinjam (Status: dipinjam - alat fisik sudah diserahkan gudang & stok terpotong)
            [
                'kode_transaksi' => 'TRX-' . $today->copy()->subDay()->format('ymd') . '-003',
                'peminjam_id' => null,
                'peminjam_nip' => 'TTV-3012',
                'peminjam_nama' => 'Andi Wijaya',
                'peminjam_divisi' => 'Tim Dokumenter & Kreatif',
                'keperluan' => 'Shooting Dokumenter Sejarah Jakarta Kota',
                'item' => $mic,
                'jumlah' => 1,
                'tanggal_pinjam' => $today->copy()->subDay()->toDateString(),
                'batas_kembali' => $today->copy()->addDays(3)->toDateString(),
                'status' => Loan::STATUS_DIPINJAM,
                'disetujui_oleh' => $admin?->id,
                'disetujui_pada' => $today->copy()->subDay()->subHours(2),
                'petugas_id' => $petugas?->id,
                'diserahkan_pada' => $today->copy()->subDay(),
                'tanggal_kembali' => null,
            ],
            // 4. Selesai dikembalikan (Status: selesai - fisik sudah dicek gudang)
            [
                'kode_transaksi' => 'TRX-' . $today->copy()->subDays(3)->format('ymd') . '-004',
                'peminjam_id' => null,
                'peminjam_nip' => 'TTV-0911',
                'peminjam_nama' => 'Dewi Lestari',
                'peminjam_divisi' => 'Sekretariat Redaksi',
                'keperluan' => 'Rapat Pleno Koordinasi Redaksi Mingguan',
                'item' => $proyektor,
                'jumlah' => 1,
                'tanggal_pinjam' => $today->copy()->subDays(3)->toDateString(),
                'batas_kembali' => $today->copy()->subDay()->toDateString(),
                'status' => Loan::STATUS_SELESAI,
                'disetujui_oleh' => $admin?->id,
                'disetujui_pada' => $today->copy()->subDays(3)->subHour(),
                'petugas_id' => $petugas?->id,
                'diserahkan_pada' => $today->copy()->subDays(3),
                'tanggal_kembali' => $today->copy()->subDay()->toDateString(),
            ],
        ];

        foreach ($sampleLoans as $data) {
            $loan = Loan::create([
                'kode_transaksi' => $data['kode_transaksi'],
                'peminjam_id' => $data['peminjam_id'],
                'peminjam_nip' => $data['peminjam_nip'],
                'peminjam_nama' => $data['peminjam_nama'],
                'peminjam_divisi' => $data['peminjam_divisi'],
                'keperluan' => $data['keperluan'],
                'disetujui_oleh' => $data['disetujui_oleh'],
                'disetujui_pada' => $data['disetujui_pada'],
                'petugas_id' => $data['petugas_id'],
                'diserahkan_pada' => $data['diserahkan_pada'],
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'batas_kembali' => $data['batas_kembali'],
                'tanggal_kembali' => $data['tanggal_kembali'],
                'status' => $data['status'],
                'catatan' => 'Seeded transaction',
            ]);

            // Hubungkan item pinjaman
            LoanItem::create([
                'loan_id' => $loan->id,
                'item_id' => $data['item']->id,
                'jumlah' => $data['jumlah'],
            ]);

            // Jika status dipinjam, potong stok fisik dan catat mutasi
            if ($data['status'] === Loan::STATUS_DIPINJAM) {
                $data['item']->stok_tersedia -= $data['jumlah'];
                $data['item']->save();

                ItemMovement::create([
                    'item_id' => $data['item']->id,
                    'tipe' => ItemMovement::TIPE_PINJAM,
                    'jumlah' => $data['jumlah'],
                    'loan_id' => $loan->id,
                    'user_id' => $petugas?->id,
                    'catatan' => "Serah terima alat transaksi {$loan->kode_transaksi}",
                ]);
            }

            // Jika selesai, buat record verifikasi
            if ($data['status'] === Loan::STATUS_SELESAI) {
                ReturnVerification::create([
                    'loan_id' => $loan->id,
                    'hasil_cek' => ReturnVerification::HASIL_BAIK_LENGKAP,
                    'catatan' => 'Alat kembali lengkap dan berfungsi normal',
                    'petugas_id' => $petugas?->id,
                    'diverifikasi_pada' => $data['tanggal_kembali'],
                ]);
            }
        }
    }
}

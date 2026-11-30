<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Jalankan database seeds untuk data barang inventaris TV & Kantor.
     */
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        // Ambil ID kategori berdasarkan kode
        $categories = Category::pluck('id', 'kode');

        $itemList = [
            [
                'nama' => 'Sony FX6 Cinema Camera',
                'kode_kategori' => 'CAM',
                'total_stok' => 5,
                'stok_tersedia' => 5,
                'stok_perbaikan' => 0,
                'lokasi' => 'Gudang Kamera & Lensa',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'Canon EOS C70 4K',
                'kode_kategori' => 'CAM',
                'total_stok' => 4,
                'stok_tersedia' => 3,
                'stok_perbaikan' => 0,
                'lokasi' => 'Gudang Kamera & Lensa',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'Wireless Mic Sennheiser EW-100 G4',
                'kode_kategori' => 'AUD',
                'total_stok' => 10,
                'stok_tersedia' => 9,
                'stok_perbaikan' => 0,
                'lokasi' => 'Gudang Audio & Mic',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'Rode VideoMic Pro+ Shotgun',
                'kode_kategori' => 'AUD',
                'total_stok' => 6,
                'stok_tersedia' => 6,
                'stok_perbaikan' => 0,
                'lokasi' => 'Gudang Audio & Mic',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'Aputure LS 600d Pro LED Light',
                'kode_kategori' => 'LGT',
                'total_stok' => 8,
                'stok_tersedia' => 7,
                'stok_perbaikan' => 0,
                'lokasi' => 'Gudang Lighting Studio 1',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'Tripod Sachtler Ace XL',
                'kode_kategori' => 'LGT',
                'total_stok' => 12,
                'stok_tersedia' => 12,
                'stok_perbaikan' => 0,
                'lokasi' => 'Gudang Lighting & Grip',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'Blackmagic ATEM Mini Pro Switcher',
                'kode_kategori' => 'BRD',
                'total_stok' => 4,
                'stok_tersedia' => 4,
                'stok_perbaikan' => 0,
                'lokasi' => 'Gudang OB Van & Broadcasting',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'MacBook Pro M3 Max (Editing Lab)',
                'kode_kategori' => 'IT',
                'total_stok' => 8,
                'stok_tersedia' => 8,
                'stok_perbaikan' => 0,
                'lokasi' => 'Lab Editing & Post-Pro',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'Proyektor Epson EB-2250U (Ruang Rapat)',
                'kode_kategori' => 'EL',
                'total_stok' => 6,
                'stok_tersedia' => 5,
                'stok_perbaikan' => 0,
                'lokasi' => 'Ruang Rapat Eksekutif',
                'kondisi' => Item::KONDISI_BAIK,
            ],
            [
                'nama' => 'Kursi Kantor Ergonomis Sihoo M57',
                'kode_kategori' => 'FR',
                'total_stok' => 50,
                'stok_tersedia' => 48,
                'stok_perbaikan' => 0,
                'lokasi' => 'Gudang Logistik Kantor',
                'kondisi' => Item::KONDISI_BAIK,
            ],
        ];

        foreach ($itemList as $data) {
            $item = Item::create([
                'nama' => $data['nama'],
                'category_id' => $categories[$data['kode_kategori']],
                'total_stok' => $data['total_stok'],
                'stok_tersedia' => $data['stok_tersedia'],
                'stok_perbaikan' => $data['stok_perbaikan'],
                'lokasi' => $data['lokasi'],
                'kondisi' => $data['kondisi'],
                'foto' => null,
            ]);

            // Catat mutasi awal stok
            ItemMovement::create([
                'item_id' => $item->id,
                'tipe' => ItemMovement::TIPE_TAMBAH_STOK,
                'jumlah' => $data['total_stok'],
                'user_id' => $admin?->id,
                'catatan' => 'Pencatatan saldo awal aset TV & Kantor',
            ]);
        }
    }
}

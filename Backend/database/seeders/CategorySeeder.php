<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Jalankan database seeds untuk kategori inventaris stasiun TV dan kantor.
     */
    public function run(): void
    {
        $categories = [
            ['nama' => 'Kamera & Optik', 'kode' => 'CAM', 'urutan_terakhir' => 0],
            ['nama' => 'Audio & Mic', 'kode' => 'AUD', 'urutan_terakhir' => 0],
            ['nama' => 'Lighting & Studio Grip', 'kode' => 'LGT', 'urutan_terakhir' => 0],
            ['nama' => 'Broadcasting & Penyiaran', 'kode' => 'BRD', 'urutan_terakhir' => 0],
            ['nama' => 'Komputer & IT Editing', 'kode' => 'IT', 'urutan_terakhir' => 0],
            ['nama' => 'Furniture & Properti Rapat', 'kode' => 'FR', 'urutan_terakhir' => 0],
            ['nama' => 'Elektronik Kantor', 'kode' => 'EL', 'urutan_terakhir' => 0],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}

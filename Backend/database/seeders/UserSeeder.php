<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Jalankan database seeds untuk data awal user.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // Admin
        User::create([
            'nama' => 'Administrator',
            'email' => 'admin@invenio.test',
            'nim' => null,
            'password' => $defaultPassword,
            'role' => User::ROLE_ADMIN,
        ]);

        // Petugas
        User::create([
            'nama' => 'Muhammad Zaki',
            'email' => 'petugas@invenio.test',
            'nim' => null,
            'password' => $defaultPassword,
            'role' => User::ROLE_PETUGAS,
        ]);

        // Staff
        User::create([
            'nama' => 'Staff Operasional',
            'email' => 'staff@invenio.test',
            'nim' => null,
            'password' => $defaultPassword,
            'role' => User::ROLE_STAFF,
        ]);

        // Daftar peminjam mahasiswa
        $peminjamList = [
            ['nama' => 'Aditya Pratama', 'nim' => '2201101024'],
            ['nama' => 'Nadia Putri', 'nim' => '2302101041'],
            ['nama' => 'Rizky Ramadhan', 'nim' => '2203101018'],
            ['nama' => 'Dewi Anggraini', 'nim' => '2301101035'],
            ['nama' => 'Fajar Maulana', 'nim' => '2202101022'],
            ['nama' => 'Dimas Setiawan', 'nim' => '2201101044'],
        ];

        foreach ($peminjamList as $peminjam) {
            User::create([
                'nama' => $peminjam['nama'],
                'email' => null,
                'nim' => $peminjam['nim'],
                'password' => $defaultPassword,
                'role' => User::ROLE_PEMINJAM,
            ]);
        }
    }
}


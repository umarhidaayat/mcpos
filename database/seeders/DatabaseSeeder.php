<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Panggil Seeder Mata Uang
        $this->call([
            CurrencySeeder::class,
        ]);

        // 2. Buat Data Kantor
        $pusat = Branch::create([
            'name' => 'MONEY CHANGER PUSAT',
            'address' => 'Jl. Jenderal Sudirman No. 1, Jakarta',
        ]);

        $cabangBali = Branch::create([
            'name' => 'CABANG KUTA BALI',
            'address' => 'Jl. Legian No. 99, Kuta, Bali',
        ]);

        // 3. Buat Akun ADMIN (Tambahkan username)
        User::create([
            'name' => 'Administrator',
            'username' => 'admin', // <--- INI YANG TADI KURANG
            'email' => 'admin@example.com',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        // 4. Buat Akun KASIR (Tambahkan username)
        $kasir = User::create([
            'name' => 'Kasir Andalan',
            'username' => 'kasir1', // <--- INI JUGA DITAMBAHKAN
            'email' => 'kasir@example.com',
            'role' => 'cashier',
            'password' => Hash::make('password'),
        ]);

        // 5. Hubungkan Kasir ke Kantor
        $kasir->branches()->attach([$pusat->id, $cabangBali->id]);
    }
}
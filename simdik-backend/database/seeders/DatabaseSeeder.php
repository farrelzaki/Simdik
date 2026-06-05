<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TataUsaha;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Ganti create dengan firstOrCreate agar aman dijalankan berulang kali
        TataUsaha::firstOrCreate(
            ['email' => 'admin@simdik.com'],
            [
                'nama'     => 'Admin Utama',
                'password' => Hash::make('password123'),
            ]
        );

        $this->call([
            PendidikSeeder::class,
        ]);
    }
}
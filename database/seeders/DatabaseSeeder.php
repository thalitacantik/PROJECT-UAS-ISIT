<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun pengelola contoh untuk login dashboard (ganti di produksi!)
        User::updateOrCreate(
            ['email' => 'admin@sewa.test'],
            ['name' => 'Pengelola Model', 'password' => Hash::make('sewa12345')]
        );

        $this->call(DemoMetadataSeeder::class);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AplikasiSeeder::class);

        // Akun dan laporan contoh memakai sandi yang diketahui umum, jadi tidak boleh masuk ke server asli.
        if (! app()->isProduction()) {
            $this->call(ContohSeeder::class);
        }
    }
}

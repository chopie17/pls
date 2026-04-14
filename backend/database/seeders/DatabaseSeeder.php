<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Kategori;
use App\Models\Tujuan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create test user
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Create kategori data
        Kategori::create(['nama' => 'Surat Pemberitahuan']);
        Kategori::create(['nama' => 'Surat Undangan']);
        Kategori::create(['nama' => 'Surat Permintaan']);
        Kategori::create(['nama' => 'Pengumuman']);
        Kategori::create(['nama' => 'Laporan']);

        // Create tujuan data
        Tujuan::create(['nama' => 'Kepala Dinas']);
        Tujuan::create(['nama' => 'Bagian Administrasi']);
        Tujuan::create(['nama' => 'Bagian Teknis']);
        Tujuan::create(['nama' => 'Bagian Keuangan']);
        Tujuan::create(['nama' => 'Bagian Hukum']);
    }
}

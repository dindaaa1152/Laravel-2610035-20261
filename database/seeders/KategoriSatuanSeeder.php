<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriSatuanSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $daftarKategori = [
            'Sembako',
            'Minuman',
            'Makanan Ringan',
            'Kebutuhan Rumah',
            'Perawatan Diri',
            'Lainnya',
        ];

        foreach ($daftarKategori as $nama) {
            DB::table('kategori')->updateOrInsert(
                ['nama_kategori' => $nama],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }

        $daftarSatuan = ['pcs', 'kg', 'karung', 'botol', 'dus', 'pak'];

        foreach ($daftarSatuan as $nama) {
            DB::table('satuan')->updateOrInsert(
                ['nama_satuan' => $nama],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}
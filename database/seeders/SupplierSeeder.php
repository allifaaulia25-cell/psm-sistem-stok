<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            ['kode' => 'UJK', 'nama' => 'UJK'],
            ['kode' => 'SP',  'nama' => 'Supracor'],
            ['kode' => 'SRC', 'nama' => 'Renggo'],
        ];

        foreach ($suppliers as $s) {
            DB::table('suppliers')->insertOrIgnore([
                'uuid' => (string) Str::uuid(),
                'kode' => $s['kode'],
                'nama' => $s['nama'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
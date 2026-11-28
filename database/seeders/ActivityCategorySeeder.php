<?php

namespace Database\Seeders;

use App\Models\ActivityCategory;
use Illuminate\Database\Seeder;

class ActivityCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Rapat', 'rapat', 'Rapat rutin dan rapat koordinasi.'],
            ['Kajian', 'kajian', 'Kajian keagamaan dan keilmuan.'],
            ['Pelatihan', 'pelatihan', 'Pelatihan keterampilan dan kepemimpinan.'],
            ['Pendidikan dan kaderisasi', 'pendidikan-dan-kaderisasi', 'Kegiatan pendidikan dan kaderisasi anggota.'],
            ['Bakti sosial', 'bakti-sosial', 'Kegiatan sosial kemasyarakatan.'],
            ['Kegiatan organisasi', 'kegiatan-organisasi', 'Kegiatan umum organisasi.'],
            ['Lainnya', 'lainnya', 'Kegiatan di luar kategori lain.'],
        ];

        foreach ($categories as $index => [$name, $slug, $description]) {
            // firstOrCreate: tidak menimpa perubahan yang sudah dibuat Admin.
            ActivityCategory::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => $description,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }
    }
}
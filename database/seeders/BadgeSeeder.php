<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        // auto_rule hanya contoh skema; BadgeService (Tahap 9) yang menafsirkannya.
        $badges = [
            [
                'name' => 'Kader Aktif',
                'slug' => 'kader-aktif',
                'description' => 'Aktif hadir dalam kegiatan organisasi pada satu bulan.',
                'icon' => 'bi-star-fill',
                'color' => '#10B981',
                'auto_rule' => ['metric' => 'approved_attendances', 'operator' => '>=', 'value' => 5, 'scope' => 'month'],
            ],
            [
                'name' => 'Rajin Mengikuti Kegiatan',
                'slug' => 'rajin-mengikuti-kegiatan',
                'description' => 'Konsisten mengikuti kegiatan sepanjang periode kepengurusan.',
                'icon' => 'bi-trophy-fill',
                'color' => '#F59E0B',
                'auto_rule' => ['metric' => 'approved_attendances', 'operator' => '>=', 'value' => 20, 'scope' => 'period'],
            ],
            [
                'name' => 'Peserta Pelatihan',
                'slug' => 'peserta-pelatihan',
                'description' => 'Pernah mengikuti pelatihan organisasi.',
                'icon' => 'bi-mortarboard-fill',
                'color' => '#7C3AED',
                'auto_rule' => ['metric' => 'approved_attendances_in_category', 'category' => 'pelatihan', 'operator' => '>=', 'value' => 1, 'scope' => 'all'],
            ],
            [
                'name' => 'Kader Terdisiplin',
                'slug' => 'kader-terdisiplin',
                'description' => 'Diberikan manual kepada kader yang disiplin.',
                'icon' => 'bi-shield-check',
                'color' => '#2563EB',
                'auto_rule' => null,
            ],
            [
                'name' => 'Kontributor Terbaik',
                'slug' => 'kontributor-terbaik',
                'description' => 'Diberikan manual atas kontribusi terbaik bagi organisasi.',
                'icon' => 'bi-heart-fill',
                'color' => '#E11D48',
                'auto_rule' => null,
            ],
        ];

        foreach ($badges as $badge) {
            Badge::firstOrCreate(
                ['slug' => $badge['slug']],
                $badge + ['is_active' => true],
            );
        }
    }
}
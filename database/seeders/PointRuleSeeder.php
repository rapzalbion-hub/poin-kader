<?php

namespace Database\Seeders;

use App\Enums\ParticipationRole;
use App\Models\ActivityCategory;
use App\Models\PointRule;
use Illuminate\Database\Seeder;

class PointRuleSeeder extends Seeder
{
    public function run(): void
    {
        // Poin awal sebagai CONTOH. Admin Utama dapat mengubahnya lewat dashboard.
        $participantPoints = [
            'rapat' => 10,
            'kajian' => 15,
            'bakti-sosial' => 20,
            'pelatihan' => 25,
            'pendidikan-dan-kaderisasi' => 25, // asumsi
            'kegiatan-organisasi' => 10,       // asumsi
            'lainnya' => 5,                    // asumsi
        ];

        $roleBonus = [
            ParticipationRole::Peserta->value => null, // memakai nilai per kategori di atas
            ParticipationRole::Panitia->value => 30,
            ParticipationRole::Pemateri->value => 40,
        ];

        foreach ($participantPoints as $slug => $points) {
            $category = ActivityCategory::where('slug', $slug)->first();

            if (! $category) {
                continue;
            }

            foreach ($roleBonus as $role => $fixedPoints) {
                PointRule::firstOrCreate(
                    [
                        'activity_category_id' => $category->id,
                        'participation_role' => $role,
                    ],
                    [
                        'points' => $fixedPoints ?? $points,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
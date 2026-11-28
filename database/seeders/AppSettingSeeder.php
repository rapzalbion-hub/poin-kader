<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['aplikasi', 'app.name', 'POIN KADER'],
            ['aplikasi', 'app.tagline', 'Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader yang Aktif.'],
            ['organisasi', 'org.name', config('poinkader.organization.name')],
            ['organisasi', 'org.location', config('poinkader.organization.location')],
            ['presensi', 'attendance.default_qr_minutes', '30'],
        ];

        foreach ($settings as [$group, $key, $value]) {
            AppSetting::firstOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => $value],
            );
        }
    }
}
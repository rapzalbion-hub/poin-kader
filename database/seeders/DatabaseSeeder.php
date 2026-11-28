<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ActivityCategorySeeder::class,
            PointRuleSeeder::class,
            BadgeSeeder::class,
            AppSettingSeeder::class,
            PeriodSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
<?php

namespace Database\Seeders;

use App\Models\Period;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class PeriodSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('poinkader.period');

        if (blank($config['name']) || blank($config['start_date']) || blank($config['end_date'])) {
            $this->command->warn('Periode kepengurusan dilewati: isi PERIOD_NAME, PERIOD_START_DATE, dan PERIOD_END_DATE di .env sesuai SK.');

            return;
        }

        if (Period::query()->exists()) {
            $this->command->info('Periode kepengurusan sudah ada, dilewati.');

            return;
        }

        $start = Carbon::parse($config['start_date'])->startOfDay();
        $end = Carbon::parse($config['end_date'])->startOfDay();

        if ($end->lte($start)) {
            throw new RuntimeException('PERIOD_END_DATE harus lebih besar dari PERIOD_START_DATE.');
        }

        Period::create([
            'name' => $config['name'],
            'sk_number' => filled($config['sk_number']) ? $config['sk_number'] : null,
            'start_date' => $start,
            'end_date' => $end,
            'is_active' => true,
        ]);
    }
}
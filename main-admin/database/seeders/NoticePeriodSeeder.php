<?php

namespace Database\Seeders;

use App\Models\NoticePeriod;
use Illuminate\Database\Seeder;

class NoticePeriodSeeder extends Seeder
{
    public function run(): void
    {
        $periods = [
            ['name' => 'Immediate Joiner', 'days' => 0, 'status' => 1],
            ['name' => '15 Days or less', 'days' => 15, 'status' => 1],
            ['name' => '1 Month', 'days' => 30, 'status' => 1],
            ['name' => '2 Months', 'days' => 60, 'status' => 1],
            ['name' => '3 Months', 'days' => 90, 'status' => 1],
            ['name' => 'More than 3 Months', 'days' => 120, 'status' => 1],
        ];

        foreach ($periods as $period) {
            NoticePeriod::updateOrCreate(['name' => $period['name']], $period);
        }
    }
}
